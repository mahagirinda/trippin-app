<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FavoriteFolder extends Model
{
    use HasFactory;

    /**
     * Pilihan warna aksen folder yang diizinkan beserta label dan kelas Tailwind.
     *
     * @var array<string, array{label: string, badge: string, dot: string, ring: string}>
     */
    public const COLORS = [
        'emerald' => [
            'label' => 'Hijau Zamrud',
            'badge' => 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30',
            'dot' => 'bg-emerald-500',
            'ring' => 'ring-emerald-500',
        ],
        'rose' => [
            'label' => 'Merah Mawar',
            'badge' => 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30',
            'dot' => 'bg-rose-500',
            'ring' => 'ring-rose-500',
        ],
        'sky' => [
            'label' => 'Biru Langit',
            'badge' => 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/15 dark:text-sky-300 dark:border-sky-500/30',
            'dot' => 'bg-sky-500',
            'ring' => 'ring-sky-500',
        ],
        'amber' => [
            'label' => 'Kuning Amber',
            'badge' => 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30',
            'dot' => 'bg-amber-500',
            'ring' => 'ring-amber-500',
        ],
        'violet' => [
            'label' => 'Ungu Violet',
            'badge' => 'bg-violet-50 text-violet-700 border-violet-200 dark:bg-violet-500/15 dark:text-violet-300 dark:border-violet-500/30',
            'dot' => 'bg-violet-500',
            'ring' => 'ring-violet-500',
        ],
        'slate' => [
            'label' => 'Abu Elegan',
            'badge' => 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-700/60 dark:text-slate-200 dark:border-slate-600',
            'dot' => 'bg-slate-500',
            'ring' => 'ring-slate-500',
        ],
    ];

    protected $fillable = [
        'user_id',
        'name',
        'color',
        'description',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function favorites(): HasMany
    {
        return $this->hasMany(Favorite::class);
    }

    public function badgeClasses(): string
    {
        return self::COLORS[$this->color]['badge'] ?? self::COLORS['emerald']['badge'];
    }

    public function dotClass(): string
    {
        return self::COLORS[$this->color]['dot'] ?? self::COLORS['emerald']['dot'];
    }
}
