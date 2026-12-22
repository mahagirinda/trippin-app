<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Review extends Model
{
    use HasFactory;

    public const MAX_PHOTOS = 3;

    protected $fillable = [
        'user_id',
        'destination_id',
        'rating',
        'comment',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(Destination::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ReviewPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(ReviewVote::class);
    }

    public function getHelpfulCountAttribute(): int
    {
        if (array_key_exists('votes_count', $this->attributes)) {
            return (int) $this->attributes['votes_count'];
        }

        if ($this->relationLoaded('votes')) {
            return $this->votes->count();
        }

        return $this->votes()->count();
    }

    public function isVotedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->relationLoaded('votes')) {
            return $this->votes->contains('user_id', $user->id);
        }

        return $this->votes()->where('user_id', $user->id)->exists();
    }
}
