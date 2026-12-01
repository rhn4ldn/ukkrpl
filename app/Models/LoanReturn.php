<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoanReturn extends Model
{
    /** Denda per hari keterlambatan (rupiah). */
    public const FINE_PER_DAY = 5000;

    protected $table = 'returns';

    protected $fillable = [
        'loan_id', 'return_date', 'condition', 'fine',
        'note', 'status', 'confirmed_by',
    ];

    protected function casts(): array
    {
        return ['return_date' => 'date'];
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    public function conditionLabel(): string
    {
        return Tool::CONDITIONS[$this->condition] ?? $this->condition;
    }

    /** Denda = jumlah hari terlambat x tarif per hari. */
    public static function calculateFine(Loan $loan, Carbon $returnDate): int
    {
        $lateDays = (int) $loan->due_date->copy()->startOfDay()
            ->diffInDays($returnDate->copy()->startOfDay(), false);

        return max(0, $lateDays) * self::FINE_PER_DAY;
    }
}
