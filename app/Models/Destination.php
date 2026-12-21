<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Destination extends Model
{
    use HasFactory, SoftDeletes;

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

    // GALERI MULTI-FOTO: relasi ke banyak foto destinasi, urut berdasarkan sort_order
    public function images(): HasMany
    {
        return $this->hasMany(DestinationImage::class)->orderBy('sort_order');
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function itineraryItems(): HasMany
    {
        return $this->hasMany(ItineraryItem::class);
    }

    // MULTI-FILTER: scope filter multi-kategori, rentang harga, dan rating minimal
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $categories = $filters['category'] ?? [];
        $minPrice = $filters['min_price'] ?? null;
        $maxPrice = $filters['max_price'] ?? null;
        $minRating = $filters['min_rating'] ?? null;

        if (! empty($categories)) {
            $query->whereIn('category', $categories);
        }

        if ($minPrice !== null && $minPrice !== '' && (int) $minPrice > 0) {
            $query->where('price_estimate', '>=', (int) $minPrice);
        }

        if ($maxPrice !== null && $maxPrice !== '') {
            $query->where(function (Builder $q) use ($maxPrice) {
                $q->where('price_estimate', '<=', (int) $maxPrice)
                    ->orWhereNull('price_estimate');
            });
        }

        if ($minRating !== null && $minRating !== '') {
            $query->whereIn('id', Review::query()
                ->select('destination_id')
                ->groupBy('destination_id')
                ->havingRaw('AVG(rating) >= ?', [(int) $minRating]));
        }

        return $query;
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
        if (array_key_exists('reviews_avg_rating', $this->attributes)) {
            return round((float) ($this->attributes['reviews_avg_rating'] ?? 0), 1);
        }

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
