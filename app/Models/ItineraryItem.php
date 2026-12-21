<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property-read int $effective_budget
 */
class ItineraryItem extends Model
{
    use HasFactory;

    /**
     * Daftar kategori anggaran yang tersedia untuk item itinerary.
     *
     * @var array<string, string>
     */
    public const BUDGET_CATEGORIES = [
        'tiket' => 'Tiket & Masuk',
        'transport' => 'Transportasi',
        'akomodasi' => 'Akomodasi',
        'kuliner' => 'Kuliner',
        'lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'itinerary_id',
        'destination_id',
        'day_number',
        'order_in_day',
        'estimated_travel_minutes',
        'custom_budget',
        'budget_category',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'day_number' => 'integer',
            'order_in_day' => 'integer',
            'estimated_travel_minutes' => 'integer',
            'custom_budget' => 'integer',
        ];
    }

    /**
     * Mengembalikan estimasi biaya efektif: custom_budget jika diisi, atau fallback ke price_estimate destinasi.
     */
    public function getEffectiveBudgetAttribute(): int
    {
        if ($this->custom_budget !== null) {
            return (int) $this->custom_budget;
        }

        return (int) ($this->destination?->price_estimate ?? 0);
    }

    public function itinerary(): BelongsTo
    {
        return $this->belongsTo(Itinerary::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }
}
