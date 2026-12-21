<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Destination extends Model
{
    use HasFactory;

    // SORTING DINAMIS: daftar pilihan urutan katalog
    public const SORT_OPTIONS = [
        'terbaru' => 'Terbaru',
        'rating_tertinggi' => 'Rating Tertinggi',
        'harga_termurah' => 'Harga Termurah',
        'harga_termahal' => 'Harga Termahal',
        'paling_diulas' => 'Paling Banyak Diulas',
    ];

    protected $fillable = [
        'name',
        'slug',
        'category',
        'description',
        'location_name',
        'latitude',
        'longitude',
        'price_estimate',
        'opening_hours',
        'cover_image',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'price_estimate' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function itineraryItems(): HasMany
    {
        return $this->hasMany(ItineraryItem::class);
    }

    // SORTING DINAMIS: scope pengurutan katalog
    public function scopeUrutkan(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'rating_tertinggi' => $query->withAvg('reviews', 'rating')
                ->orderByDesc('reviews_avg_rating')
                ->orderByDesc('id'),
            'harga_termurah' => $query->orderBy('price_estimate')->orderByDesc('id'),
            'harga_termahal' => $query->orderByDesc('price_estimate')->orderByDesc('id'),
            'paling_diulas' => $query->withCount('reviews')
                ->orderByDesc('reviews_count')
                ->orderByDesc('id'),
            default => $query->latest(),
        };
    }

    public function getAverageRatingAttribute(): float
    {
        return round((float) ($this->reviews()->avg('rating') ?? 0), 1);
    }

    public function isFavoritedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return $this->favorites()->where('user_id', $user->id)->exists();
    }
}
