<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Loan;
use App\Models\LoanReturn;
use App\Models\Tool;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReturnController extends Controller
{
    /** Admin & petugas melihat semua data, peminjam hanya miliknya. */
    public function index()
    {
        $user = auth()->user();

        $returns = LoanReturn::with(['loan.user', 'loan.tool.category', 'confirmer'])
            ->when($user->hasRole('peminjam'), fn ($q) => $q->whereHas('loan', fn ($l) => $l->where('user_id', $user->id)))
            ->latest('id')
            ->get();

        return view('returns.index', compact('returns'));
    }

    // ---------- Peminjam mengajukan / admin menambah ----------

    public function store(Request $request)
    {
        $user = auth()->user();
        $isAdmin = $user->hasRole('admin');

        $rules = [
            'loan_id' => ['required', 'exists:loans,id'],
            'condition' => ['required', Rule::in(array_keys(Tool::CONDITIONS))],
            'note' => ['nullable', 'string', 'max:500'],
        ];

        if ($isAdmin) {
            $rules['return_date'] = ['required', 'date'];
            $rules['fine'] = ['nullable', 'integer', 'min:0'];
        }

        $data = $request->validate($rules);

        $return = DB::transaction(function () use ($data, $user, $isAdmin) {
            $loan = Loan::lockForUpdate()->findOrFail($data['loan_id']);

            // Peminjam hanya boleh mengembalikan alat miliknya sendiri.
            abort_unless($isAdmin || $loan->user_id === $user->id, 403);

            // Peminjam hanya bisa mengembalikan peminjaman yang sudah aktif.
            // Admin tetap boleh memproses record lama berstatus approved yang
            // masih memegang stok (kompatibilitas data sebelum migrasi).
            $allowed = $isAdmin ? Loan::STOCK_HOLDING_STATUSES : [Loan::BORROWED];
            if (! in_array($loan->status, $allowed, true) || $loan->loanReturn()->exists()) {
                throw ValidationException::withMessages(['loan_id' => 'Peminjaman ini tidak dapat dikembalikan.']);
            }

            if (! $isAdmin) {
                // Pengajuan pengembalian: menunggu konfirmasi petugas.
                return LoanReturn::create([
                    'loan_id' => $loan->id,
                    'return_date' => today(),
                    'condition' => $data['condition'],
                    'note' => $data['note'] ?? null,
                    'status' => 'requested',
                ]);
            }

            // Admin langsung mencatat pengembalian yang sudah dikonfirmasi.
            $return = new LoanReturn(['loan_id' => $loan->id]);
            $this->complete($return, $loan, $data);

            return $return;
        });

        ActivityLog::record($isAdmin ? 'RETURN' : 'RETURN_REQUEST', 'Pengembalian', $this->describe($return));

        return redirect()->route('returns.index')->with('success', $isAdmin
            ? 'Pengembalian berhasil dicatat.'
            : 'Pengajuan pengembalian terkirim, menunggu konfirmasi petugas.');
    }

    // ---------- Admin / petugas: konfirmasi pengembalian ----------

    public function confirm(Request $request, LoanReturn $loanReturn)
    {
        $data = $request->validate([
            'return_date' => ['required', 'date', 'before_or_equal:today'],
            'condition' => ['required', Rule::in(array_keys(Tool::CONDITIONS))],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($loanReturn, $data) {
            $return = LoanReturn::lockForUpdate()->findOrFail($loanReturn->id);

            if ($return->isConfirmed()) {
                throw ValidationException::withMessages(['status' => 'Pengembalian ini sudah dikonfirmasi.']);
            }

            $loan = Loan::lockForUpdate()->findOrFail($return->loan_id);
            if (! $loan->holdsStock()) {
                throw ValidationException::withMessages(['status' => 'Peminjaman ini tidak dapat dikonfirmasi.']);
            }

            $data['note'] = $data['note'] ?? $return->note; // catatan peminjam dipertahankan
            $this->complete($return, $loan, $data);
        });

        ActivityLog::record('RETURN', 'Pengembalian', 'Mengonfirmasi pengembalian ' . $this->describe($loanReturn));

        return back()->with('success', 'Pengembalian dikonfirmasi, stok alat diperbarui.');
    }

    // ---------- Admin: tambah / ubah / hapus ----------

    public function create()
    {
        return view('returns.form', [
            'loanReturn' => null,
            'loans' => Loan::with(['user', 'tool'])
                ->whereIn('status', Loan::STOCK_HOLDING_STATUSES)
                ->whereDoesntHave('loanReturn')
                ->orderBy('id')->get(),
        ]);
    }

    public function edit(LoanReturn $loanReturn)
    {
        return view('returns.form', [
            'loanReturn' => $loanReturn->load(['loan.user', 'loan.tool']),
            'loans' => collect(),
        ]);
    }

    public function update(Request $request, LoanReturn $loanReturn)
    {
        $data = $request->validate([
            'return_date' => ['required', 'date', 'after_or_equal:' . $loanReturn->loan->loan_date->toDateString()],
            'condition' => ['required', Rule::in(array_keys(Tool::CONDITIONS))],
            'fine' => ['required', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $loanReturn->update($data);
        ActivityLog::record('UPDATE', 'Pengembalian', 'Mengubah pengembalian ' . $this->describe($loanReturn));

        return redirect()->route('returns.index')->with('success', 'Data pengembalian berhasil diperbarui.');
    }

    public function destroy(LoanReturn $loanReturn)
    {
        $description = $this->describe($loanReturn);

        DB::transaction(function () use ($loanReturn) {
            $return = LoanReturn::lockForUpdate()->findOrFail($loanReturn->id);

            // Pengembalian yang sudah dikonfirmasi dibatalkan: alat kembali berstatus dipinjam.
            if ($return->isConfirmed()) {
                $loan = Loan::lockForUpdate()->findOrFail($return->loan_id);
                Tool::lockForUpdate()->findOrFail($loan->tool_id)->reserve($loan->quantity);
                $loan->update(['status' => Loan::BORROWED]);
            }

            $return->delete();
        });

        ActivityLog::record('DELETE', 'Pengembalian', "Menghapus pengembalian {$description}");

        return back()->with('success', 'Data pengembalian berhasil dihapus.');
    }

    /** Simpan pengembalian sebagai confirmed, stok bertambah, peminjaman selesai. */
    private function complete(LoanReturn $return, Loan $loan, array $data): void
    {
        $returnDate = Carbon::parse($data['return_date']);

        $return->fill([
            'return_date' => $returnDate,
            'condition' => $data['condition'],
            'note' => $data['note'] ?? null,
            // Denda otomatis dihitung jika admin tidak mengisinya.
            'fine' => $data['fine'] ?? LoanReturn::calculateFine($loan, $returnDate),
            'status' => 'confirmed',
            'confirmed_by' => auth()->id(),
        ])->save();

        // Stok hanya dikembalikan untuk peminjaman yang memang memegang stok,
        // sehingga konfirmasi tidak pernah menambah stok dua kali.
        if ($loan->holdsStock()) {
            Tool::lockForUpdate()->findOrFail($loan->tool_id)->release($loan->quantity);
        }

        $loan->update(['status' => Loan::RETURNED]);
    }

    private function describe(LoanReturn $return): string
    {
        $return->loadMissing('loan.user', 'loan.tool');
        $loan = $return->loan;

        return "peminjaman #{$loan->id} ({$loan->tool->name} x{$loan->quantity}, {$loan->user->name})";
    }
}
