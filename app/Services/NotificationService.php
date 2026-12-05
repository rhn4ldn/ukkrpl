<?php

namespace App\Services;

use App\Models\Loan;
use App\Models\Tool;
use App\Models\User;

class NotificationService
{
    /** Zona waktu acuan "hari ini" untuk notifikasi harian. */
    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * Notifikasi yang relevan untuk pengguna saat ini.
     *
     * - Peminjam: peminjaman miliknya yang jatuh tempo besok atau sudah lewat.
     * - Petugas : semua peminjaman yang jatuh tempo besok atau sudah lewat.
     * - Admin   : idem petugas + alat yang stok total/tersedianya habis.
     *
     * @return array<int, array{type: string, icon: string, title: string, message: string, url: string}>
     */
    public function forUser(User $user): array
    {
        $items = $this->loanReminders($user);

        if ($user->hasRole(User::ROLE_ADMIN)) {
            $items = array_merge($items, $this->emptyStockAlerts());
        }

        return $items;
    }

    /** Apakah notifikasi harian belum ditampilkan pada hari ini (Asia/Jakarta)? */
    public function shouldShowDaily(User $user): bool
    {
        return $user->notification_seen_on === null
            || ! $user->notification_seen_on->isSameDay(today(self::TIMEZONE));
    }

    /** Tandai notifikasi harian sudah ditampilkan hari ini. */
    public function markDailyShown(User $user): void
    {
        $user->forceFill(['notification_seen_on' => today(self::TIMEZONE)->toDateString()])->save();
    }

    /**
     * Peminjaman aktif yang jatuh tempo besok (H-1) atau sudah melewati tenggat.
     *
     * @return array<int, array{type: string, icon: string, title: string, message: string, url: string}>
     */
    private function loanReminders(User $user): array
    {
        $today = today(self::TIMEZONE);
        $tomorrow = $today->copy()->addDay();

        $loans = Loan::with(['tool', 'user'])
            ->whereIn('status', [Loan::APPROVED, Loan::BORROWED])
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<=', $tomorrow->toDateString())
            ->when(
                $user->hasRole(User::ROLE_PEMINJAM),
                fn ($query) => $query->where('user_id', $user->id)
            )
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        return $loans->map(function (Loan $loan) use ($user, $today) {
            $lateDays = max(0, (int) $loan->due_date->copy()->startOfDay()->diffInDays($today, false));
            $isOverdue = $lateDays > 0;

            $tool = "{$loan->tool->name} x{$loan->quantity}";
            $dueDate = $loan->due_date->translatedFormat('d M Y');

            $message = $user->hasRole(User::ROLE_PEMINJAM)
                ? "{$tool} " . ($isOverdue ? "terlambat {$lateDays} hari" : 'jatuh tempo besok') . " ({$dueDate})."
                : "{$loan->user->name} — {$tool} " . ($isOverdue ? "terlambat {$lateDays} hari" : 'jatuh tempo besok') . " ({$dueDate}).";

            return [
                'type' => 'loan',
                'icon' => $isOverdue ? 'warning' : 'schedule',
                'title' => $isOverdue ? 'Peminjaman terlambat' : 'Jatuh tempo besok',
                'message' => $message,
                'url' => route('loans.index'),
            ];
        })->all();
    }

    /**
     * Alat yang stoknya habis: total stok 0 atau stok tersedia 0.
     *
     * @return array<int, array{type: string, icon: string, title: string, message: string, url: string}>
     */
    private function emptyStockAlerts(): array
    {
        return Tool::query()
            ->orderBy('name')
            ->get()
            ->filter(fn (Tool $tool) => $tool->total_stock === 0 || $tool->available_stock === 0)
            ->map(function (Tool $tool) {
                $detail = $tool->total_stock === 0
                    ? 'total stok 0, belum ada unit terdaftar'
                    : "stok tersedia 0 dari {$tool->total_stock} unit";

                return [
                    'type' => 'stock',
                    'icon' => 'error_outline',
                    'title' => 'Stok habis',
                    'message' => "{$tool->name} ({$tool->code}): {$detail}.",
                    'url' => route('tools.index'),
                ];
            })
            ->values()
            ->all();
    }
}
