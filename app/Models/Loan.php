<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Loan extends Model
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const BORROWED = 'borrowed';
    public const RETURNED = 'returned';

    public const STATUSES = [
        self::PENDING => 'Menunggu',
        self::APPROVED => 'Disetujui',
        self::REJECTED => 'Ditolak',
        self::BORROWED => 'Dipinjam',
        self::RETURNED => 'Selesai',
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
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /** Stok alat berkurang selama status approved / borrowed. */
    public function holdsStock(): bool
    {
        return in_array($this->status, [self::APPROVED, self::BORROWED], true);
    }

    /** Peminjaman yang masih berjalan dan sudah melewati rencana pengembalian. */
    public function isOverdue(): bool
    {
        return $this->holdsStock() && $this->due_date->lt(today());
    }
}
