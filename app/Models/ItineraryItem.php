<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItineraryItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'itinerary_id',
        'destination_id',
        'day_number',
        'order_in_day',
        'estimated_travel_minutes',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'day_number' => 'integer',
            'order_in_day' => 'integer',
            'estimated_travel_minutes' => 'integer',
        ];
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
