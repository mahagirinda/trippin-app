@props([
    'src' => null,
    'query' => '',
    'category' => null,
    'location' => null,
    'alt' => 'Destinasi Wisata Indonesia',
    'seed' => null,
    'orientation' => 'landscape',
    'size' => 'large',
    'fallbackEmoji' => null,
    'fallbackGradient' => null,
    'imgClass' => '',
    'creditClass' => '',
    'showCredit' => true,
    'hideFallback' => false,
    'compact' => false,
    'eager' => false,
    'pexelsEnabled' => null,
])

@php
    $isPexelsActive = $pexelsEnabled ?? app(\App\Services\PexelsService::class)->isConfigured();
    $hasStaticSrc = is_string($src) && trim($src) !== '';
    $shouldFetchPexels = ! $hasStaticSrc && $isPexelsActive && trim((string) $query) !== '';

    $resolvedEmoji = $fallbackEmoji ?? match (strtolower((string) $category)) {
        'pantai' => '🏖️',
        'gunung' => '⛰️',
        'budaya' => '🏛️',
        'kuliner' => '🍲',
        default => '🌴',
    };

    $resolvedGradient = $fallbackGradient ?? match (strtolower((string) $category)) {
        'pantai' => 'from-sky-500/25 via-teal-500/20 to-emerald-500/25',
        'gunung' => 'from-indigo-500/25 via-emerald-600/20 to-slate-700/30',
        'budaya' => 'from-amber-500/25 via-orange-500/20 to-emerald-600/20',
        'kuliner' => 'from-rose-500/20 via-amber-500/20 to-orange-500/25',
        default => 'from-emerald-500/20 via-teal-600/20 to-sky-600/25',
    };

    $resolvedKey = $seed ?: ('px-'.substr(md5($query.'|'.$category.'|'.$location.'|'.$orientation), 0, 12));
@endphp

<div
    {{ $attributes->merge(['class' => 'pexels-media-frame relative overflow-hidden bg-slate-200/80 dark:bg-slate-800']) }}
    @if($shouldFetchPexels)
        data-pexels-slot
        data-pexels-key="{{ $resolvedKey }}"
        data-pexels-query="{{ $query }}"
        @if($category) data-pexels-category="{{ $category }}" @endif
        @if($location) data-pexels-location="{{ $location }}" @endif
        data-pexels-orientation="{{ $orientation }}"
        data-pexels-size="{{ $size }}"
        data-pexels-alt="{{ $alt }}"
        @if($eager) data-pexels-eager="1" @endif
        @if($showCredit) data-pexels-credit="1" @endif
    @elseif($hasStaticSrc)
        data-static-media-frame
    @endif
>
    @if($hasStaticSrc)
        <div data-media-loader class="pexels-loading-layer absolute inset-0 z-10 flex flex-col items-center justify-center gap-1.5 pointer-events-none transition-opacity duration-300" aria-hidden="true">
            <span class="pexels-loader-spinner {{ $compact ? 'size-4' : 'size-6' }}"></span>
        </div>
        <img
            src="{{ $src }}"
            alt="{{ $alt }}"
            loading="{{ $eager ? 'eager' : 'lazy' }}"
            decoding="async"
            data-static-img
            class="w-full h-full object-cover opacity-0 transition-all duration-500 ease-out {{ $imgClass }}"
            onload="this.classList.remove('opacity-0'); this.parentElement?.querySelector('[data-media-loader]')?.classList.add('opacity-0', 'hidden');"
            onerror="this.classList.add('hidden'); this.parentElement?.querySelector('[data-media-loader]')?.classList.add('opacity-0', 'hidden'); this.parentElement?.querySelector('[data-pexels-fallback]')?.classList.remove('hidden');"
        >
        @unless($hideFallback)
            <div data-pexels-fallback class="hidden absolute inset-0 w-full h-full bg-gradient-to-br {{ $resolvedGradient }} flex items-center justify-center">
                <span class="{{ $compact ? 'text-xl' : 'text-4xl' }} select-none" aria-hidden="true">{{ $resolvedEmoji }}</span>
            </div>
        @endunless
    @elseif($shouldFetchPexels)
        <div data-pexels-loader class="pexels-loading-layer absolute inset-0 z-10 flex flex-col items-center justify-center gap-2 pointer-events-none transition-opacity duration-500" role="status" aria-label="Memuat gambar {{ $alt }}">
            <span class="pexels-loader-spinner {{ $compact ? 'size-4' : 'size-7' }}"></span>
            @unless($compact)
                <span class="pexels-loader-pill px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wide text-slate-600 dark:text-slate-200 bg-white/80 dark:bg-slate-900/75 backdrop-blur-xs shadow-2xs">
                    Memuat foto...
                </span>
            @endunless
        </div>

        <img
            alt="{{ $alt }}"
            loading="{{ $eager ? 'eager' : 'lazy' }}"
            decoding="async"
            data-pexels-img
            class="hidden w-full h-full object-cover opacity-0 scale-[1.03] transition-all duration-700 ease-out {{ $imgClass }}"
        >

        @unless($hideFallback)
            <div data-pexels-fallback class="hidden absolute inset-0 w-full h-full bg-gradient-to-br {{ $resolvedGradient }} flex items-center justify-center">
                <span class="{{ $compact ? 'text-xl' : 'text-4xl' }} select-none" aria-hidden="true">{{ $resolvedEmoji }}</span>
            </div>
        @endunless

        @if($showCredit && ! $compact)
            <span
                data-pexels-attribution
                class="hidden absolute bottom-2 left-2.5 z-10 max-w-[72%] truncate px-2 py-0.5 rounded-full text-[10px] font-semibold text-white/95 bg-slate-950/55 backdrop-blur-xs pointer-events-none {{ $creditClass }}"
            ></span>
        @endif
    @elseif(! $hideFallback)
        <div class="w-full h-full bg-gradient-to-br {{ $resolvedGradient }} flex items-center justify-center {{ $imgClass }}">
            <span class="{{ $compact ? 'text-xl' : 'text-4xl' }} select-none" aria-hidden="true">{{ $resolvedEmoji }}</span>
        </div>
    @endif

    {{ $slot }}
</div>
