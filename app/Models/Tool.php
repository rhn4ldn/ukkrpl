<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class Tool extends Model
{
    public const CONDITIONS = [
        'baik' => 'Baik',
        'rusak_ringan' => 'Rusak Ringan',
        'rusak_berat' => 'Rusak Berat',
    ];

    /** Foto template untuk alat yang belum memiliki foto sendiri. */
    public const PLACEHOLDER_PHOTO = 'assets/images/tool-placeholder.svg';

    protected $fillable = [
        'category_id', 'code', 'name', 'description',
        'total_stock', 'available_stock', 'condition', 'photo',
    ];

    /** URL foto alat (foto unggahan atau template bawaan). */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->photo
            ? asset('storage/' . $this->photo)
            : asset(self::PLACEHOLDER_PHOTO));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function conditionLabel(): string
    {
        return self::CONDITIONS[$this->condition] ?? $this->condition;
    }

    /** Jumlah alat yang sedang dipinjam (total - tersedia). */
    public function borrowedCount(): int
    {
        return $this->total_stock - $this->available_stock;
    }

    /** Kurangi stok tersedia. Gagal jika stok tidak cukup (stok tidak pernah negatif). */
    public function reserve(int $quantity): void
    {
        if ($quantity > $this->available_stock) {
            throw ValidationException::withMessages([
                'stock' => "Stok {$this->name} tidak mencukupi (tersedia {$this->available_stock}, diminta {$quantity}).",
            ]);
        }

        $this->decrement('available_stock', $quantity);
    }

    /** Kembalikan stok tersedia (tidak melebihi total stok). */
    public function release(int $quantity): void
    {
        $this->update(['available_stock' => min($this->total_stock, $this->available_stock + $quantity)]);
    }
}
