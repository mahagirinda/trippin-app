@extends('layouts.app')

@section('title', 'Destinasi Favorit Saya — Tripin')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-8 space-y-4 sm:space-y-8 lg:space-y-6">
    <!-- Header -->
    <div class="bg-white dark:bg-slate-800 p-4 sm:p-8 lg:p-6 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30 uppercase tracking-wider">
                Koleksi Pribadi
            </span>
            <h1 class="text-xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight mt-2">Destinasi Favorit Saya</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400" aria-live="polite">
                <span id="favoriteCount">{{ $favorites->total() }}</span> destinasi {{ $search !== '' ? 'ditemukan' : 'tersimpan' }}
                @if($favorites->total() > 0)
                    <span class="hidden lg:inline">· Cari berdasarkan nama, lokasi, atau kategori.</span>
                @endif
            </p>
        </div>
        @if($favorites->total() > 0 || $search !== '')
            <form action="{{ route('favorites.index') }}" method="GET" role="search" class="flex gap-2 items-center md:w-2/5">
                <div class="relative min-w-0 grow">
                    <label for="search-favorites" class="sr-only">Cari berdasarkan nama, lokasi, atau kategori</label>
                    <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 size-4 text-slate-500 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
                    <input type="search" name="q" value="{{ $search }}" maxlength="120" id="search-favorites" placeholder="Cari favorit"
                        class="w-full h-11 rounded-2xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 pl-10 pr-3 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-hidden">
                </div>
                <button type="submit" class="h-11 px-5 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition">Cari</button>
            </form>
        @endif
    </div>

    @if($search !== '')
        <div class="flex items-center gap-3 text-sm">
            <span class="truncate">Hasil untuk <strong>“{{ $search }}”</strong></span>
            <a href="{{ route('favorites.index') }}" class="shrink-0 text-emerald-700 dark:text-emerald-400 font-bold hover:underline">Tampilkan semua</a>
        </div>
    @endif

    @if($favorites->isNotEmpty())
        <div class="grid items-start lg:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)] gap-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-4 sm:gap-5 wrap-anywhere">
                @foreach($favorites as $fav)
                    @php $dest = $fav->destination; @endphp
                    @if($dest)
                        <article id="fav-card-{{ $dest->id }}" class="group relative bg-white dark:bg-slate-800 rounded-3xl overflow-hidden border border-slate-200/80 dark:border-slate-700 shadow-xs hover:shadow-md transition-all duration-300 flex flex-col justify-between lg:grid lg:grid-cols-[32%_1fr] lg:grid-rows-[1fr_auto]">
                            <div class="lg:contents">
                                <div class="relative h-36 sm:h-48 lg:h-auto lg:row-span-2 lg:min-h-48 bg-slate-100 dark:bg-slate-700 overflow-hidden">
                                    @if($dest->cover_image)
                                        <img src="{{ asset('storage/' . $dest->cover_image) }}" alt="{{ $dest->name }}" loading="lazy" class="lg:absolute lg:inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                    @else
                                        <div class="w-full h-full bg-gradient-to-br from-rose-500/15 via-emerald-600/15 to-sky-600/25 flex items-center justify-center group-hover:scale-105 transition duration-500">
                                            <span class="text-4xl">
                                                @if($dest->category === 'pantai') 🏖️
                                                @elseif($dest->category === 'gunung') ⛰️
                                                @elseif($dest->category === 'budaya') 🏛️
                                                @elseif($dest->category === 'kuliner') 🍲
                                                @else 🌴
                                                @endif
                                            </span>
                                        </div>
                                    @endif

                                    <div class="absolute top-3.5 left-3.5">
                                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/90 dark:bg-slate-900/85 backdrop-blur-md text-slate-800 dark:text-slate-100 shadow-2xs uppercase tracking-wider">
                                            {{ $dest->category }}
                                        </span>
                                    </div>

                                    <button type="button" data-remove-url="{{ route('favorites.toggle', $dest) }}" onclick="removeFavorite(this)"
                                        class="absolute z-10 top-2 right-3 lg:top-3 p-3 lg:p-2 rounded-full bg-white/90 dark:bg-slate-900/85 backdrop-blur-md text-rose-500 hover:text-rose-700 dark:hover:text-rose-400 shadow-xs transition"
                                        aria-label="Hapus {{ $dest->name }} dari favorit" title="Hapus dari favorit">
                                        <svg class="size-5 lg:size-4 fill-rose-500" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                                        </svg>
                                    </button>
                                </div>

                                <div class="p-4 sm:p-5 space-y-1.5 sm:space-y-2.5">
                                    <div class="flex items-center gap-1 text-xs font-semibold text-slate-500 dark:text-slate-400">
                                        <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        <span>{{ $dest->location_name }}</span>
                                    </div>

                                    <h3 class="font-bold text-slate-900 dark:text-white text-base lg:text-lg group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition line-clamp-2 sm:max-lg:line-clamp-1">
                                        <a href="{{ route('destinations.show', $dest) }}" class="max-lg:after:absolute max-lg:after:inset-0">{{ $dest->name }}</a>
                                    </h3>

                                    <p class="text-sm sm:text-xs text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">
                                        {{ $dest->description }}
                                    </p>
                                </div>
                            </div>

                            <div class="px-4 pb-4 sm:px-5 sm:pb-5">
                                <div class="pt-3 gap-2 flex-wrap border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                                    <span class="text-xs lg:text-sm font-bold text-slate-800 dark:text-slate-100">
                                        {{ $dest->price_estimate ? 'Rp ' . number_format($dest->price_estimate, 0, ',', '.') : 'Gratis' }}
                                    </span>
                                    @if($dest->latitude !== null && $dest->longitude !== null)
                                        <button type="button" data-favorite-pin data-latitude="{{ $dest->latitude }}" data-longitude="{{ $dest->longitude }}"
                                            disabled aria-controls="favorites-map" aria-label="Lihat {{ $dest->name }} di peta"
                                            class="hidden lg:enabled:inline-flex ml-auto items-center gap-1.5 rounded-xl py-2 px-2.5 text-xs font-bold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-500/15 transition">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                            Lihat peta
                                        </button>
                                    @endif
                                    <a href="{{ route('destinations.show', $dest) }}" class="inline-flex min-h-11 lg:min-h-9 items-center px-4 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-emerald-600 dark:hover:bg-emerald-600 hover:text-white text-xs font-bold text-slate-700 dark:text-slate-200 transition">
                                        Buka Detail →
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endif
                @endforeach
                @if($favorites->hasPages())
                    <div class="col-span-full">{{ $favorites->links() }}</div>
                @endif
            </div>

            <aside class="hidden lg:block sticky top-25 space-y-4 bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-5 shadow-xs">
                <h2 class="font-extrabold text-lg text-slate-900 dark:text-white flex items-center gap-2">
                    <svg class="size-5 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15m6-12v15"/></svg>
                    Peta favorit
                </h2>
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 h-[clamp(17rem,100dvh-25rem,26rem)]">
                    <div id="favorites-map" class="w-full h-full z-10" aria-label="Lokasi destinasi favorit"></div>
                    <p id="favorites-map-fallback" class="hidden absolute inset-0 grid place-items-center text-center text-sm p-4">Lokasi favorit belum bisa ditampilkan di peta.</p>
                </div>
                <p id="favorites-map-warning" class="hidden text-xs text-amber-700 dark:text-amber-300">Sebagian peta gagal dimuat. Coba ganti lapisan peta.</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Pilih pin untuk melihat detail destinasi di halaman ini.</p>
            </aside>
        </div>
    @elseif($search !== '')
        <div class="rounded-3xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-800 p-8 text-center space-y-2">
            <h2 class="font-bold">Tidak ada favorit yang cocok</h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">Coba nama, lokasi, atau kategori lain.</p>
        </div>
    @else
        <div class="bg-white dark:bg-slate-800 rounded-3xl px-5 py-8 sm:p-12 text-center border border-slate-200/80 dark:border-slate-700 space-y-4 max-w-md mx-auto">
            <div class="text-4xl">❤️</div>
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">Belum Ada Destinasi Favorit</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                Jelajahi katalog dan tekan tombol hati untuk menyimpan destinasi wisata impian Anda ke daftar favorit ini.
            </p>
            <a href="{{ route('destinations.index') }}" class="inline-block px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition">
                Jelajahi Destinasi Sekarang
            </a>
        </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const mapEl = document.getElementById('favorites-map');
    if (!mapEl) return;

    const desktop = window.matchMedia('(min-width: 64rem)');
    let map;
    function showDesktopMap() {
        if (!desktop.matches) return;
        if (map) {
            map.invalidateSize();
            return;
        }
        map = window.TripinMap.initFavoritesMap({
            mapEl,
            basemaps: @json($basemaps),
            defaultBasemap: @json($defaultBasemap),
        });
    }

    desktop.addEventListener('change', showDesktopMap);
    showDesktopMap();
});

async function removeFavorite(button) {
    button.disabled = true;
    try {
        const response = await fetch(button.dataset.removeUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
        });
        if (!response.ok) throw new Error();

        const data = await response.json();
        if (data.favorited !== false) {
            location.reload();
            return;
        }

        const card = button.closest('article');
        card.dispatchEvent(new Event('favorite-removed'));
        card.remove();
        const count = document.getElementById('favoriteCount');
        count.textContent = Number(count.textContent) - 1;
        if (!document.querySelector('[data-remove-url]')) {
            location.href = @json($favorites->previousPageUrl() ?? $favorites->url(1));
            return;
        }
        window.showToast(data.message, 'success');
    } catch {
        button.disabled = false;
        window.showToast('Gagal menghapus favorit. Coba lagi.', 'error');
    }
}
</script>
@endsection
