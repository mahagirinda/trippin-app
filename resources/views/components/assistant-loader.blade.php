@props([
    'id' => null,
    'title' => 'Trippin Assistant sedang memproses...',
    'subtitle' => 'Menyiapkan hasil terbaik untuk perjalanan Anda.',
    'hidden' => true,
    'compact' => false,
])

<div
    @if($id) id="{{ $id }}" @endif
    role="status"
    aria-live="polite"
    {{ $attributes->merge([
        'class' => ($hidden ? 'hidden ' : '') . 'assistant-loader-shell rounded-2xl ' . ($compact ? 'p-4' : 'p-5 sm:p-6'),
    ]) }}
>
    <div class="assistant-loader-orb assistant-loader-orb--primary" aria-hidden="true"></div>
    <div class="assistant-loader-orb assistant-loader-orb--secondary" aria-hidden="true"></div>

    <div class="relative z-10 flex items-center gap-4">
        <div class="assistant-orbital-spinner" aria-hidden="true">
            <span class="assistant-orbital-ring"></span>
            <span class="assistant-orbital-core"></span>
        </div>

        <div class="min-w-0 flex-1 space-y-1.5">
            <p class="text-xs sm:text-sm font-extrabold text-slate-900 dark:text-white tracking-tight" data-loader-title>
                {{ $title }}
            </p>
            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed" data-loader-subtitle>
                {{ $subtitle }}
            </p>
            @unless($compact)
                <div class="grid grid-cols-3 gap-2 pt-1.5 max-w-sm" aria-hidden="true">
                    <div class="assistant-shimmer-bar col-span-2"></div>
                    <div class="assistant-shimmer-bar" style="animation-delay: 0.3s"></div>
                </div>
            @endunless
        </div>
    </div>
</div>
