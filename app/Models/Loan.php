<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Loan extends Model
{
    public const PENDING = 'pending';

    /**
     * Status lama dari alur sebelum penyerahan alat dihapus.
     *
     * @deprecated Hanya dipertahankan agar data lama tetap aman. Alur baru
     *             langsung mengubah status pending menjadi borrowed.
     */
    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';
    public const BORROWED = 'borrowed';
    public const RETURNED = 'returned';

    /** Status alur baru yang ditampilkan di filter dan formulir. */
    public const STATUSES = [
        self::PENDING => 'Menunggu Persetujuan',
        self::BORROWED => 'Sedang Dipinjam',
        self::REJECTED => 'Ditolak',
        self::RETURNED => 'Selesai',
    ];

    /**
     * Status yang menahan stok alat. `approved` tetap dihitung karena record
     * lama sudah memotong stok saat disetujui, walau statusnya tidak lagi
     * dipakai untuk pengajuan baru.
     */
    public const STOCK_HOLDING_STATUSES = [self::APPROVED, self::BORROWED];

    /** Label status legacy agar riwayat lama tetap terbaca. */
    public const LEGACY_STATUSES = [
        self::APPROVED => 'Disetujui (data lama)',
    ];

    protected $fillable = [
        'user_id', 'tool_id', 'quantity', 'loan_date', 'due_date',
        'status', 'approved_by', 'note',
    ];

    protected function casts(): array
    {
        return [
            'loan_date' => 'date',
            'due_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function loanReturn(): HasOne
    {
        return $this->hasOne(LoanReturn::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status]
            ?? self::LEGACY_STATUSES[$this->status]
            ?? $this->status;
    }

    /** Stok alat berkurang selama status borrowed (atau approved pada data lama). */
    public function holdsStock(): bool
    {
        return in_array($this->status, self::STOCK_HOLDING_STATUSES, true);
    }

    /** Peminjaman yang masih berjalan dan sudah melewati rencana pengembalian. */
    public function isOverdue(): bool
    {
        return $this->holdsStock() && $this->due_date->lt(today());
    }
}
