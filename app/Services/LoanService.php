<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Loan;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Logika domain peminjaman yang dipakai bersama oleh controller (HTTP)
 * dan komponen Livewire (tanpa reload).
 */
class LoanService
{
    public function approve(Loan $loan, User $actor): void
    {
        DB::transaction(function () use ($loan, $actor) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);
            $this->mustBe($loan, Loan::PENDING);

            // Stok dikunci & diperiksa lagi saat disetujui agar tidak melebihi ketersediaan.
            Tool::lockForUpdate()->findOrFail($loan->tool_id)->reserve($loan->quantity);

            $loan->update(['status' => Loan::APPROVED, 'approved_by' => $actor->id]);
        });

        ActivityLog::record('APPROVE', 'Peminjaman', 'Menyetujui peminjaman ' . $this->describe($loan));
    }

    public function reject(Loan $loan, ?string $note, User $actor): void
    {
        DB::transaction(function () use ($loan, $note, $actor) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);
            $this->mustBe($loan, Loan::PENDING);

            $loan->update([
                'status' => Loan::REJECTED,
                'approved_by' => $actor->id,
                'note' => $note ?? $loan->note,
            ]);
        });

        ActivityLog::record('REJECT', 'Peminjaman', 'Menolak peminjaman ' . $this->describe($loan));
    }

    public function handover(Loan $loan, User $actor): void
    {
        DB::transaction(function () use ($loan) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);
            $this->mustBe($loan, Loan::APPROVED);
            $loan->update(['status' => Loan::BORROWED]);
        });

        ActivityLog::record('BORROW', 'Peminjaman', 'Menyerahkan alat untuk peminjaman ' . $this->describe($loan));
    }

    public function delete(Loan $loan, User $actor): void
    {
        $description = $this->describe($loan);

        DB::transaction(function () use ($loan) {
            $loan = Loan::lockForUpdate()->findOrFail($loan->id);

            // Peminjaman yang masih memegang stok: stok dikembalikan dulu.
            if ($loan->holdsStock()) {
                Tool::lockForUpdate()->findOrFail($loan->tool_id)->release($loan->quantity);
            }

            $loan->delete();
        });

        ActivityLog::record('DELETE', 'Peminjaman', "Menghapus peminjaman {$description}");
    }

    private function mustBe(Loan $loan, string $status): void
    {
        if ($loan->status !== $status) {
            throw ValidationException::withMessages([
                'status' => 'Status peminjaman sudah berubah, muat ulang halaman.',
            ]);
        }
    }

    private function describe(Loan $loan): string
    {
        $loan->loadMissing(['user', 'tool']);

        return "#{$loan->id} ({$loan->tool->name} x{$loan->quantity}, {$loan->user->name})";
    }
}
