@extends('layouts.app')

@section('title', 'Katalog Destinasi Wisata — Tripin')

@section('content')
@php
    // MULTI-FILTER: gunakan nilai ternormalisasi dari controller
    $selectedCategories = $selectedCategories ?? [];
    $minPriceValue = $minPriceValue ?? 0;
    $maxPriceValue = $maxPriceValue ?? $maxPrice;
    $minRatingValue = $minRatingValue ?? 0;
    $hasActiveFilter = $hasActiveFilter ?? false;
    $currentSort = $currentSort ?? 'terbaru';
@endphp
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 lg:py-8 space-y-4 lg:space-y-8">
    <!-- Header & Search Bar -->
    <div class="bg-gradient-to-r from-emerald-800 via-teal-900 to-slate-900 rounded-3xl p-4 pt-5 lg:p-12 text-white shadow-xl relative">
        <!-- Ambient Indonesia Tourism Photo Backdrop (clipped cleanly without clipping TomSelect dropdown) -->
        <div class="absolute inset-0 overflow-hidden rounded-3xl pointer-events-none" aria-hidden="true">
            <x-pexels-image
                query="Indonesia tropical island archipelago landscape"
                category="pantai"
                location="Indonesia"
                alt=""
                seed="catalog-header-backdrop"
                size="large"
                :show-credit="false"
                :compact="true"
                :eager="true"
                class="w-full h-full opacity-25 mix-blend-luminosity"
            />
            <div class="absolute inset-0 bg-gradient-to-r from-emerald-950/90 via-teal-950/80 to-slate-950/85"></div>
        </div>

        <div class="relative z-10 max-w-3xl">
            <div class="hidden lg:inline-flex items-center gap-2.5 text-emerald-300 text-xs font-semibold tracking-[0.14em] uppercase mb-3">
                <span class="w-6 h-px bg-emerald-400/80" aria-hidden="true"></span>
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m15.5 8.5-2.2 5.2-5.2 2.2 2.2-5.2z"/>
                </svg>
                <span>Katalog Wisata Indonesia</span>
            </div>
            <h1 class="pr-12 sm:pr-0 text-2xl lg:text-4xl font-extrabold tracking-tight mb-4 sm:mb-3">Katalog Destinasi<span class="hidden sm:inline"> Pilihan</span></h1>
            <p class="hidden lg:block text-slate-300 text-base leading-relaxed mb-6">
                Jelajahi pantai eksotis, puncak gunung menawan, situs warisan budaya, dan petualangan kuliner di seluruh pelosok Indonesia.
            </p>

            <!-- Search Form with Tom Select -->
            <form id="catalogSearchForm" action="{{ route('destinations.index') }}" method="GET" class="lg:pt-4 flex items-center gap-3">
                {{-- MULTI-FILTER: bawa filter aktif saat mencari --}}
                @foreach(request()->except(['q', 'page']) as $key => $value)
                    @if(is_array($value))
                        @foreach($value as $item)
                            @if(is_string($item))
                                <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                            @endif
                        @endforeach
                    @elseif(is_string($value))
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <div class="relative min-w-0 flex-1">
                    <label class="sr-only" for="catalogSearchSelect">Cari destinasi atau kota</label>
                    <select id="catalogSearchSelect" name="q" class="w-full text-slate-900">
                        @if(request('q'))
                            <option value="{{ request('q') }}" selected>{{ request('q') }}</option>
                        @endif
                    </select>
                    <svg class="pointer-events-none absolute top-1/2 right-3 z-10 size-5 -translate-y-1/2 text-slate-500 dark:text-slate-400" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5" stroke-linecap="round"/>
                    </svg>
                </div>
                @if($hasActiveFilter)
                    <a href="{{ route('destinations.index') }}" class="max-sm:absolute max-sm:-top-1.5 max-sm:right-0 max-sm:size-11 sm:min-h-[42px] sm:px-4 sm:py-2 rounded-2xl sm:rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs sm:text-sm font-semibold flex items-center justify-center shrink-0 whitespace-nowrap transition" title="Reset Filter">
                        <svg class="size-5 sm:hidden" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M6 18 18 6"/></svg>
                        <span class="max-sm:sr-only">Reset filter</span>
                    </a>
                @endif
            </form>

            @if($aiEnabled)
                <!-- Pencarian Cerdas Trippin Assistant -->
                <div class="mt-5 pt-5 border-t border-white/15 space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-violet-200 uppercase tracking-wider">
                            Pencarian Cerdas — Trippin Assistant
                        </span>
                        <span id="aiSmartSearchEmptyBadge" class="hidden ai-warning-pill items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-400/20 text-amber-200 border border-amber-400/45">
                            <span class="size-2 rounded-full bg-amber-400 motion-safe:animate-pulse" aria-hidden="true"></span>
                            <span>Isi kolom dulu sebelum bertanya</span>
                        </span>
                    </div>
                    <form id="aiSmartSearchForm" novalidate class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
                        <input type="text" id="aiSmartSearchInput" value="{{ request('ai_q') }}" minlength="3" maxlength="250"
                            aria-describedby="aiSmartSearchWarning"
                            aria-invalid="false"
                            placeholder="Contoh: hotel di Bali, seafood Jimbaran, pantai tenang..."
                            class="flex-1 px-4 py-2.5 rounded-xl bg-white/95 dark:bg-slate-900/95 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 border border-transparent dark:border-slate-700 text-xs sm:text-sm font-medium focus:ring-2 focus:ring-violet-400 outline-hidden transition-all duration-300">
                        <button type="submit" id="aiSmartSearchBtn"
                            class="px-5 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-500 text-white text-xs sm:text-sm font-bold shadow-md transition shrink-0 cursor-pointer">
                            Tanya Trippin Assistant ✨
                        </button>
                    </form>
                    <div id="aiSmartSearchWarning" role="alert" aria-live="polite"
                        class="hidden ai-warning-pill items-center gap-2 px-3.5 py-2 rounded-xl bg-amber-500/20 border border-amber-400/50 text-amber-100 text-xs font-semibold transition-all duration-300">
                        <svg class="w-4 h-4 shrink-0 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86l-7.5 13A1 1 0 003.65 18.5h16.7a1 1 0 00.86-1.5l-7.5-13a1 1 0 00-1.72 0z"/>
                        </svg>
                        <span id="aiSmartSearchWarningText">Isi kolom dulu sebelum bertanya.</span>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if($aiEnabled)
        <!-- Panel Hasil Pencarian Cerdas Trippin Assistant -->
        <div id="aiSmartSearchPanel" class="hidden bg-violet-50/60 dark:bg-slate-800/95 rounded-3xl p-4 sm:p-6 border border-violet-200/80 dark:border-violet-500/30 space-y-4 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold text-violet-700 dark:text-violet-300 uppercase tracking-wider">
                        Hasil Pencarian — Trippin Assistant
                    </span>
                    <p id="aiSmartSearchSummary" class="text-sm font-semibold text-slate-800 dark:text-slate-100"></p>
                </div>
                <button type="button" id="aiSmartSearchClose" class="self-start sm:self-center px-3 py-1.5 rounded-xl bg-white dark:bg-slate-700 border border-slate-200 dark:border-slate-600 text-xs font-bold text-slate-600 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-600 transition">
                    Tutup Hasil
                </button>
            </div>
            <x-assistant-loader id="aiSmartSearchLoader" title="Trippin Assistant sedang mencari lokasi terbaik..." subtitle="Mencocokkan katalog wisata dan peta OpenStreetMap sesuai permintaan Anda." />
            <div id="aiSmartSearchFilters" class="flex flex-wrap gap-2"></div>
            <div id="aiSmartSearchMapWrap" class="hidden rounded-2xl overflow-hidden border border-violet-200/80 dark:border-slate-700 bg-slate-100 dark:bg-slate-900">
                <div class="px-3.5 py-2 bg-white/90 dark:bg-slate-900/90 border-b border-slate-200/80 dark:border-slate-700 flex items-center justify-between text-[11px] font-bold text-slate-600 dark:text-slate-300">
                    <span>Peta Hasil Pencarian (OpenStreetMap &amp; Leaflet)</span>
                    <span id="aiSmartSearchMapCount" class="text-violet-600 dark:text-violet-400"></span>
                </div>
                <div id="aiSmartSearchMap" class="w-full h-56 sm:h-64 z-10"></div>
            </div>
            <div id="aiSmartSearchStatus" class="hidden text-xs font-semibold text-slate-600 dark:text-slate-300"></div>
            <div id="aiSmartSearchResults" class="flex snap-x snap-mandatory overflow-x-auto gap-3.5 pb-2 sm:grid sm:grid-cols-2 lg:grid-cols-3 sm:gap-4 sm:overflow-visible sm:pb-0"></div>
        </div>

        @auth
            <!-- Panel Rekomendasi Personal Trippin Assistant -->
            <div id="catalogAiRecPanel" class="bg-white dark:bg-slate-800 rounded-3xl p-4 sm:p-6 border border-violet-200/70 dark:border-violet-500/30 space-y-4 shadow-xs">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-bold text-violet-600 dark:text-violet-400 uppercase tracking-wider">Rekomendasi Trippin Assistant</span>
                        <p id="catalogAiRecBasis" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"></p>
                    </div>
                </div>
                <x-assistant-loader id="catalogAiRecLoader" :hidden="false" :compact="true" title="Menyiapkan rekomendasi personal..." subtitle="Menyesuaikan pilihan destinasi dengan minat dan rencana Anda." />
                <div id="catalogAiRecGrid" class="hidden flex snap-x snap-mandatory overflow-x-auto gap-3.5 pb-2 md:grid md:grid-cols-3 md:gap-4 md:overflow-visible md:pb-0"></div>
            </div>
        @endauth
    @endif

    <!-- Filter Kategori, Harga, Rating & Pengurutan (Unified Controls Section) -->
    <section aria-label="Filter dan pengurutan katalog" class="space-y-3 sm:space-y-4">
        <!-- Category Filter Pills (MULTI-FILTER: bisa pilih lebih dari satu) -->
        <div class="grid grid-cols-3 sm:grid-cols-6 lg:flex lg:flex-wrap items-center gap-2">
            @foreach($categories as $key => $label)
                @php
                    $params = request()->query();
                    unset($params['page']);

                    if ($key === 'semua') {
                        $isActive = empty($selectedCategories);
                        unset($params['category']);
                    } else {
                        $isActive = in_array($key, $selectedCategories, true);
                        $next = $isActive
                            ? array_values(array_diff($selectedCategories, [$key]))
                            : array_values(array_merge($selectedCategories, [$key]));

                        if (empty($next)) {
                            unset($params['category']);
                        } else {
                            $params['category'] = $next;
                        }
                    }
                @endphp
                <a href="{{ route('destinations.index', $params) }}"
                    aria-current="{{ $isActive ? 'true' : 'false' }}"
                    class="flex min-h-11 lg:min-h-0 items-center justify-center px-2.5 lg:px-4 py-2 rounded-xl text-xs font-bold transition {{ $isActive ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 border border-slate-200/80 dark:border-slate-700 shadow-2xs' }}">
                    <span class="lg:hidden">{{ ucfirst($key) }}</span>
                    <span class="hidden lg:inline">{{ $label }}</span>
                </a>
            @endforeach
        </div>

        <!-- MULTI-FILTER: Panel Harga & Rating -->
        <form id="priceRatingForm" method="GET" action="{{ route('destinations.index') }}"
            class="bg-white dark:bg-slate-800 rounded-2xl sm:rounded-3xl p-4 sm:p-5 border border-slate-200/80 dark:border-slate-700 shadow-xs space-y-4">
            @foreach(request()->except(['min_price', 'max_price', 'min_rating', 'page']) as $key => $value)
                @if(is_array($value))
                    @foreach($value as $item)
                        @if(is_string($item))
                            <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                        @endif
                    @endforeach
                @elseif(is_string($value))
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5 items-end">
                <div class="space-y-1.5">
                    <label for="minPriceRange" class="flex items-center justify-between gap-2 text-xs font-bold text-slate-600 dark:text-slate-300">
                        <span>Harga minimum</span>
                        <span id="minPriceLabel" class="text-emerald-600 dark:text-emerald-400 tabular-nums"></span>
                    </label>
                    <div class="flex items-center h-11 md:h-10 px-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700">
                        <input id="minPriceRange" type="range" name="min_price" min="0" max="{{ $maxPrice }}" step="5000" value="{{ min($minPriceValue, $maxPrice) }}" class="w-full h-2 accent-emerald-600 cursor-pointer">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="maxPriceRange" class="flex items-center justify-between gap-2 text-xs font-bold text-slate-600 dark:text-slate-300">
                        <span>Harga maksimum</span>
                        <span id="maxPriceLabel" class="text-emerald-600 dark:text-emerald-400 tabular-nums"></span>
                    </label>
                    <div class="flex items-center h-11 md:h-10 px-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700">
                        <input id="maxPriceRange" type="range" name="max_price" min="0" max="{{ $maxPrice }}" step="5000" value="{{ min($maxPriceValue, $maxPrice) }}" class="w-full h-2 accent-emerald-600 cursor-pointer">
                    </div>
                </div>

                <div class="space-y-1.5">
                    <label for="minRatingSelect" class="block text-xs font-bold text-slate-600 dark:text-slate-300">Rating minimal</label>
                    <select id="minRatingSelect" name="min_rating"
                        class="w-full h-11 md:h-10 px-3 rounded-xl text-xs font-bold bg-slate-50 dark:bg-slate-900/60 text-slate-700 dark:text-slate-200 border border-slate-200/80 dark:border-slate-700 focus:bg-white dark:focus:bg-slate-900 focus:ring-2 focus:ring-emerald-500 outline-hidden">
                        <option value="">Semua rating</option>
                        @foreach([5, 4, 3, 2, 1] as $star)
                            <option value="{{ $star }}" @selected($minRatingValue === $star)>★ {{ $star }} ke atas</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="pt-3.5 border-t border-slate-100 dark:border-slate-700/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Saring katalog berdasarkan rentang harga tiket dan rating minimal wisatawan.
                </p>
                <div class="flex items-center justify-end gap-2 shrink-0">
                    @php
                        $clearParams = request()->except(['min_price', 'max_price', 'min_rating', 'page']);
                    @endphp
                    <a href="{{ route('destinations.index', $clearParams) }}" class="flex-1 sm:flex-initial inline-flex items-center justify-center min-h-11 md:min-h-9 px-3.5 py-2 rounded-xl border border-slate-200/80 dark:border-slate-700 text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition whitespace-nowrap">
                        Hapus harga &amp; rating
                    </a>
                    <button type="submit" class="flex-1 sm:flex-initial inline-flex items-center justify-center min-h-11 md:min-h-9 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition whitespace-nowrap">
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </form>

        <!-- Ringkasan Hasil & SORTING DINAMIS -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pt-1">
            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                Menampilkan <span class="font-bold text-slate-800 dark:text-slate-100">{{ $destinations->count() }}</span> dari <span class="font-bold text-slate-800 dark:text-slate-100">{{ $destinations->total() }}</span> destinasi
            </p>
            <form method="GET" action="{{ route('destinations.index') }}" class="flex items-center justify-between sm:justify-end gap-2.5">
                @foreach(request()->except(['sort', 'page']) as $key => $value)
                    @if(is_array($value))
                        @foreach($value as $item)
                            @if(is_string($item))
                                <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                            @endif
                        @endforeach
                    @elseif(is_string($value))
                        <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="sortSelect" class="text-xs font-bold text-slate-500 dark:text-slate-400 shrink-0">Urutkan:</label>
                <select id="sortSelect" name="sort" onchange="this.form.submit()"
                    class="flex-1 sm:flex-initial sm:min-w-[180px] h-11 md:h-10 px-3 rounded-xl text-xs font-bold bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200/80 dark:border-slate-700 shadow-2xs focus:ring-2 focus:ring-emerald-500 outline-hidden">
                    @foreach($sortOptions as $key => $label)
                        <option value="{{ $key }}" @selected($currentSort === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </form>
        </div>
    </section>

    <!-- Destinations Grid -->
    @if($destinations->count() > 0)
        <div class="flex snap-x snap-mandatory overflow-x-auto gap-4 pb-2 sm:grid sm:grid-cols-2 lg:grid-cols-3 sm:gap-6 sm:overflow-visible sm:pb-0">
            @foreach($destinations as $dest)
                <div class="w-[84%] shrink-0 snap-start sm:w-auto group relative bg-white dark:bg-slate-800 rounded-3xl overflow-hidden border border-slate-200/80 dark:border-slate-700 shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col justify-between">
                    <div>
                        <!-- Cover Image & Badges -->
                        @php $destImage = $dest->primaryImageUrl(); @endphp
                        <x-pexels-image
                            :src="$destImage"
                            :query="$dest->name"
                            :category="$dest->category"
                            :location="$dest->location_name"
                            :alt="$dest->name"
                            :seed="'catalog-dest-' . $dest->slug"
                            size="medium"
                            class="h-40 sm:h-48"
                            img-class="group-hover:scale-105"
                        >
                            <!-- Category Pill -->
                            <div class="absolute top-3.5 left-3.5 z-10">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/90 dark:bg-slate-900/85 backdrop-blur-md text-slate-800 dark:text-slate-100 shadow-2xs uppercase tracking-wider">
                                    {{ $dest->category }}
                                </span>
                            </div>

                            <!-- Rating Pill -->
                            <div class="absolute top-4 right-16 lg:top-3.5 lg:right-12 z-10 bg-slate-900/85 backdrop-blur-md text-white px-2.5 py-1 rounded-full text-[11px] font-bold flex items-center gap-1">
                                <span class="text-amber-400">★</span>
                                <span>{{ $dest->average_rating > 0 ? $dest->average_rating : 'Baru' }}</span>
                            </div>

                            <!-- Favorite Toggle Button -->
                            @auth
                                <button type="button" onclick="toggleFavorite(this, '{{ $dest->slug }}')"
                                    class="absolute z-10 top-2 right-3 lg:top-3 p-3 lg:p-1.5 rounded-full bg-white/90 dark:bg-slate-900/85 backdrop-blur-md text-slate-600 dark:text-slate-300 hover:text-rose-500 shadow-xs transition"
                                    aria-pressed="{{ in_array($dest->id, $userFavoriteIds) ? 'true' : 'false' }}" title="Simpan ke Favorit">
                                    <svg class="size-5 lg:size-4 {{ in_array($dest->id, $userFavoriteIds) ? 'fill-rose-500 text-rose-500' : 'text-slate-500 dark:text-slate-400' }}" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                                    </svg>
                                </button>
                            @else
                                <a href="{{ route('login') }}" class="absolute z-10 top-2 right-3 lg:top-3 p-3 lg:p-1.5 rounded-full bg-white/90 dark:bg-slate-900/85 backdrop-blur-md text-slate-400 dark:text-slate-300 hover:text-rose-500 shadow-xs transition" title="Masuk untuk menyimpan favorit">
                                    <svg class="size-5 lg:size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                                </a>
                            @endauth
                        </x-pexels-image>

                        <!-- Card Info -->
                        <div class="p-4 sm:p-5 space-y-1.5 sm:space-y-2.5">
                            <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-500 dark:text-slate-400">
                                <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span class="truncate">{{ $dest->location_name }}</span>
                            </div>

                            <h3 class="font-bold text-slate-900 dark:text-white text-base group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition line-clamp-2 sm:line-clamp-1">
                                <a href="{{ route('destinations.show', $dest) }}" class="max-lg:after:absolute max-lg:after:inset-0">{{ $dest->name }}</a>
                            </h3>

                            <p class="text-sm sm:text-xs text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">
                                {{ $dest->description }}
                            </p>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <div class="px-4 pb-4 sm:px-5 sm:pb-5">
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-700 space-y-3">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="text-[11px] text-slate-500 dark:text-slate-400 uppercase font-bold tracking-wider">Tiket Masuk</span>
                                <span class="text-sm font-extrabold text-slate-800 dark:text-slate-100 tabular-nums">
                                    {{ $dest->price_estimate ? 'Rp ' . number_format($dest->price_estimate, 0, ',', '.') : 'Gratis' }}
                                </span>
                            </div>
                            {{-- KOMPARASI: tombol bandingkan + rincian --}}
                            <div class="grid grid-cols-2 gap-2">
                                <button type="button" data-compare-slug="{{ $dest->slug }}" data-compare-name="{{ $dest->name }}" onclick="toggleCompare(this)" aria-pressed="false"
                                    class="compare-btn relative z-10 inline-flex min-h-11 lg:min-h-9 items-center justify-center px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-600 text-xs font-bold text-slate-600 dark:text-slate-300 hover:border-emerald-400 dark:hover:border-emerald-500 aria-pressed:bg-emerald-600 aria-pressed:text-white aria-pressed:border-emerald-600 dark:aria-pressed:bg-emerald-600 dark:aria-pressed:text-white dark:aria-pressed:border-emerald-500 transition whitespace-nowrap">
                                    + Bandingkan
                                </button>
                                <a href="{{ route('destinations.show', $dest) }}" class="relative z-10 inline-flex min-h-11 lg:min-h-9 items-center justify-center px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-emerald-600 dark:hover:bg-emerald-600 hover:text-white text-xs font-bold text-slate-700 dark:text-slate-200 transition whitespace-nowrap">
                                    Rincian →
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="pt-6">
            {{ $destinations->links() }}
        </div>
    @else
        <div class="bg-white dark:bg-slate-800 rounded-3xl px-5 py-8 sm:p-12 text-center border border-slate-200/80 dark:border-slate-700 space-y-4 max-w-md mx-auto">
            <div class="text-4xl">🏝️</div>
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">Tidak ada destinasi ditemukan</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                Coba ubah kata kunci pencarian atau pilih kategori lain untuk melihat destinasi menarik lainnya.
            </p>
            <a href="{{ route('destinations.index') }}" class="inline-block px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition">
                Tampilkan Semua Destinasi
            </a>
        </div>
    @endif

    <!-- Maps Live POI Suggestions Section -->
    @if(!empty($mapSuggestions) && count($mapSuggestions) > 0)
        <div class="bg-gradient-to-br from-slate-900 via-teal-950 to-slate-900 rounded-3xl p-4 sm:p-8 text-white space-y-5 border border-slate-800 shadow-lg">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xl border border-emerald-500/30">🗺️</span>
                    <div>
                        <h3 class="font-black text-lg text-white">Ditemukan dari Peta (Live OpenStreetMap)</h3>
                        <p class="text-xs text-slate-300">Lokasi ini diambil langsung dari peta untuk pencarian "{{ request('q') }}"</p>
                    </div>
                </div>
                <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 self-start sm:self-center">
                    {{ count($mapSuggestions) }} Lokasi Tersedia
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($mapSuggestions as $item)
                    <div class="group bg-white/10 backdrop-blur-md rounded-2xl overflow-hidden border border-white/10 flex flex-col justify-between hover:bg-white/15 transition">
                        <x-pexels-image
                            :query="$item['name']"
                            :category="$item['category']"
                            :location="$item['location_name']"
                            :alt="$item['name']"
                            :seed="'osm-poi-' . md5($item['name'] . $item['latitude'] . $item['longitude'])"
                            size="medium"
                            class="h-32"
                            img-class="group-hover:scale-105"
                        >
                            <span class="absolute top-2.5 right-2.5 z-10 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-900/80 backdrop-blur-xs text-emerald-300 border border-emerald-400/30">
                                {{ $item['category'] }}
                            </span>
                        </x-pexels-image>
                        <div class="p-4 flex-1 flex flex-col justify-between space-y-3">
                            <div>
                                <h4 class="font-extrabold text-white text-sm mb-1">{{ $item['name'] }}</h4>
                                <p class="text-[11px] text-slate-300 line-clamp-2">📍 {{ $item['display_name'] }}</p>
                            </div>

                            <form action="{{ route('places.import-or-create') }}" method="POST" onsubmit="handleImportPlace(event, this)">
                                @csrf
                                <input type="hidden" name="name" value="{{ $item['name'] }}">
                                <input type="hidden" name="location_name" value="{{ $item['location_name'] }}">
                                <input type="hidden" name="latitude" value="{{ $item['latitude'] }}">
                                <input type="hidden" name="longitude" value="{{ $item['longitude'] }}">
                                <input type="hidden" name="category" value="{{ $item['category'] }}">
                                <input type="hidden" name="description" value="{{ $item['display_name'] }}">

                                <button type="submit" class="w-full py-2 px-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 font-bold text-slate-950 text-xs shadow-sm transition cursor-pointer">
                                    Jelajahi &amp; Buka Destinasi →
                                </button>
                            </form>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
</div>

<!-- KOMPARASI: bar destinasi yang dipilih -->
<div id="compareBar" class="hidden fixed bottom-[calc(var(--nav-height,0px)+0.75rem)] lg:bottom-6 left-1/2 -translate-x-1/2 z-40 w-[calc(100%-2rem)] max-w-2xl bg-slate-900/95 backdrop-blur-md text-white rounded-2xl shadow-2xl border border-slate-700/80 p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="min-w-0">
        <p class="text-[11px] font-bold text-emerald-400 uppercase tracking-wider">Bandingkan Destinasi (<span id="compareCount">0</span>/3)</p>
        <p id="compareNames" class="text-xs text-slate-200 truncate mt-0.5"></p>
    </div>
    <div class="flex items-center justify-end gap-2 shrink-0">
        <button type="button" onclick="clearCompare()" class="inline-flex items-center justify-center min-h-10 sm:min-h-0 px-3 py-2 rounded-xl text-xs font-bold text-slate-300 hover:bg-slate-800 transition">Kosongkan</button>
        <a id="compareGo" href="#" class="inline-flex items-center justify-center min-h-10 sm:min-h-0 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition whitespace-nowrap">Bandingkan Sekarang</a>
    </div>
</div>

<script>
// KOMPARASI: simpan pilihan (maks. 3) di sessionStorage supaya tetap ada saat filter/urutan diganti
const COMPARE_KEY = 'tripinCompare';
const COMPARE_URL = '{{ route("destinations.compare") }}';

function loadCompare() {
    try { return JSON.parse(sessionStorage.getItem(COMPARE_KEY)) || []; } catch (e) { return []; }
}

function saveCompare(list) {
    try { sessionStorage.setItem(COMPARE_KEY, JSON.stringify(list)); } catch (e) {}
}

function toggleCompare(button) {
    const slug = button.getAttribute('data-compare-slug');
    const name = button.getAttribute('data-compare-name');
    let list = loadCompare();
    const exists = list.some(item => item.slug === slug);

    if (exists) {
        list = list.filter(item => item.slug !== slug);
    } else {
        if (list.length >= 3) {
            if (typeof window.showToast === 'function') {
                window.showToast('Maksimal 3 destinasi untuk dibandingkan.', 'error');
            }
            return;
        }
        list.push({ slug: slug, name: name });
    }
    saveCompare(list);
    renderCompare();
}

function clearCompare() {
    saveCompare([]);
    renderCompare();
}

function renderCompare() {
    const list = loadCompare();
    const bar = document.getElementById('compareBar');
    const go = document.getElementById('compareGo');

    document.querySelectorAll('.compare-btn').forEach(function(btn) {
        const active = list.some(item => item.slug === btn.getAttribute('data-compare-slug'));
        btn.textContent = active ? '✓ Dipilih' : '+ Bandingkan';
        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });

    if (!bar) return;
    bar.classList.toggle('hidden', list.length === 0);
    document.getElementById('compareCount').textContent = list.length;
    document.getElementById('compareNames').textContent = list.map(item => item.name).join(' • ');

    if (list.length >= 2) {
        go.href = COMPARE_URL + '?' + list.map(item => 'ids[]=' + encodeURIComponent(item.slug)).join('&');
        go.classList.remove('opacity-50', 'pointer-events-none');
    } else {
        go.href = '#';
        go.classList.add('opacity-50', 'pointer-events-none');
    }
}

document.addEventListener('DOMContentLoaded', renderCompare);
window.addEventListener('pageshow', renderCompare);

function toggleFavorite(button, slug) {
    fetch(`/destinations/${slug}/favorite`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        const svg = button.querySelector('svg');
        button.setAttribute('aria-pressed', data.favorited ? 'true' : 'false');
        if (data.favorited) {
            svg.classList.add('fill-rose-500', 'text-rose-500');
            svg.classList.remove('text-slate-500');
        } else {
            svg.classList.remove('fill-rose-500', 'text-rose-500');
            svg.classList.add('text-slate-500');
        }
    })
    .catch(err => console.error('Error toggling favorite:', err));
}

function handleImportPlace(event, form) {
    event.preventDefault();
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    btn.innerHTML = 'Memuat...';
    btn.disabled = true;

    const formData = new FormData(form);
    fetch(form.action, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.redirect_url) {
            window.location.href = data.redirect_url;
        } else {
            window.location.reload();
        }
    })
    .catch(err => {
        alert('Gagal membuka destinasi dari peta.');
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

// MULTI-FILTER: label slider harga dan pencegahan min > max
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('priceRatingForm');
    if (!form) return;

    const minRange = document.getElementById('minPriceRange');
    const maxRange = document.getElementById('maxPriceRange');
    const minLabel = document.getElementById('minPriceLabel');
    const maxLabel = document.getElementById('maxPriceLabel');
    const ratingSelect = document.getElementById('minRatingSelect');
    const ceiling = parseInt(maxRange.max, 10);

    const rupiah = function(value) {
        return 'Rp ' + Number(value).toLocaleString('id-ID');
    };

    const refresh = function(changed) {
        let min = parseInt(minRange.value, 10);
        let max = parseInt(maxRange.value, 10);

        if (min > max) {
            if (changed === 'min') {
                maxRange.value = min;
                max = min;
            } else {
                minRange.value = max;
                min = max;
            }
        }

        minLabel.textContent = rupiah(min);
        maxLabel.textContent = max >= ceiling ? rupiah(max) + ' (semua)' : rupiah(max);
    };

    minRange.addEventListener('input', function() { refresh('min'); });
    maxRange.addEventListener('input', function() { refresh('max'); });
    refresh();

    // Nilai bawaan tidak ikut terkirim supaya URL tetap bersih
    form.addEventListener('submit', function() {
        if (parseInt(minRange.value, 10) === 0) minRange.disabled = true;
        if (parseInt(maxRange.value, 10) >= ceiling) maxRange.disabled = true;
        if (!ratingSelect.value) ratingSelect.disabled = true;
    });

    // Pulihkan input jika browser mengembalikan halaman dari bfcache (tombol Back)
    window.addEventListener('pageshow', function() {
        minRange.disabled = false;
        maxRange.disabled = false;
        ratingSelect.disabled = false;
        refresh();
    });
});

document.addEventListener('DOMContentLoaded', function() {
    const el = document.getElementById('catalogSearchSelect');
    if (el && window.TomSelect) {
        new TomSelect(el, {
            create: true,
            createOnBlur: false,
            persist: false,
            placeholder: 'Cari destinasi atau kota',
            searchField: ['name', 'location_name', 'text'],
            valueField: 'value',
            labelField: 'text',
            load: function(query, callback) {
                if (query.length < 2) return callback();
                fetch('/places/search?q=' + encodeURIComponent(query))
                    .then(res => res.json())
                    .then(data => {
                        callback(data.results || []);
                    })
                    .catch(() => callback());
            },
            render: {
                option_create: function(item, escape) {
                    return '<div class="create">Cari “' + escape(item.input) + '”</div>';
                },
                option: function(item, escape) {
                    const name = item.name || item.text || '';
                    const loc = item.location_name || '';

                    return '<div class="py-2.5 px-3 border-b border-slate-50 dark:border-slate-700/60 last:border-0 text-left">' +
                        '<div class="font-bold text-slate-900 dark:text-slate-100 text-xs sm:text-sm truncate">' + escape(name) + '</div>' +
                        (loc ? '<div class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">📍 ' + escape(loc) + '</div>' : '') +
                    '</div>';
                }
            },
            onChange: function(value) {
                if (!value) return;
                // Jika user memilih item langsung dari dropdown
                const selectedItem = this.options[value];
                if (selectedItem) {
                    if (!selectedItem.source) {
                        el.form.requestSubmit();
                    } else if (selectedItem.source === 'local' && selectedItem.slug) {
                        window.location.href = '/destinations/' + selectedItem.slug;
                    } else if (selectedItem.source === 'map' && selectedItem.raw_map_data) {
                        const raw = selectedItem.raw_map_data;
                        fetch('{{ route("places.import-or-create") }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify(raw)
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.redirect_url) {
                                window.location.href = data.redirect_url;
                            }
                        });
                    }
                }
            }
        });

        const form = document.getElementById('catalogSearchForm');
        if (form) {
            form.addEventListener('submit', function() {
                const tsControl = el.tomselect;
                if (tsControl && tsControl.control_input && tsControl.control_input.value) {
                    const typed = tsControl.control_input.value.trim();
                    if (typed && !el.value) {
                        tsControl.addOption({ value: typed, text: typed });
                        tsControl.setValue(typed, true);
                    }
                }
            });
        }
    }

    @if($aiEnabled)
    // Pencarian Cerdas Trippin Assistant + Peta OpenStreetMap & Leaflet.js
    (function () {
        const form = document.getElementById('aiSmartSearchForm');
        const input = document.getElementById('aiSmartSearchInput');
        const btn = document.getElementById('aiSmartSearchBtn');
        const warningBox = document.getElementById('aiSmartSearchWarning');
        const warningText = document.getElementById('aiSmartSearchWarningText');
        const emptyBadge = document.getElementById('aiSmartSearchEmptyBadge');
        const panel = document.getElementById('aiSmartSearchPanel');
        const loader = document.getElementById('aiSmartSearchLoader');
        const summaryEl = document.getElementById('aiSmartSearchSummary');
        const filtersEl = document.getElementById('aiSmartSearchFilters');
        const mapWrap = document.getElementById('aiSmartSearchMapWrap');
        const mapCount = document.getElementById('aiSmartSearchMapCount');
        const statusEl = document.getElementById('aiSmartSearchStatus');
        const resultsEl = document.getElementById('aiSmartSearchResults');
        const closeBtn = document.getElementById('aiSmartSearchClose');
        const isPexelsEnabled = @json($pexelsEnabled);
        let smartMap = null;
        let smartMarkersLayer = null;
        let warningTriggered = false;

        if (!form || !input || !panel) return;

        function clearInputWarningState() {
            warningTriggered = false;
            input.classList.remove('ai-search-glow-warning', 'ai-search-glow-soft', 'ai-search-shake');
            input.setAttribute('aria-invalid', 'false');
            if (warningBox) {
                warningBox.classList.add('hidden');
                warningBox.classList.remove('flex', 'bg-amber-500/30', 'border-amber-300');
            }
            if (emptyBadge) {
                emptyBadge.classList.add('hidden');
                emptyBadge.classList.remove('inline-flex');
            }
        }

        function syncInputWarningState(mode) {
            const trimmed = (input.value || '').trim();
            const isValid = trimmed.length >= 3;

            if (isValid) {
                clearInputWarningState();
                return true;
            }

            if (mode === 'error') {
                warningTriggered = true;
            }

            if (!warningTriggered) {
                clearInputWarningState();
                return false;
            }

            if (emptyBadge) {
                if (trimmed.length === 0) {
                    emptyBadge.classList.remove('hidden');
                    emptyBadge.classList.add('inline-flex');
                } else {
                    emptyBadge.classList.add('hidden');
                    emptyBadge.classList.remove('inline-flex');
                }
            }

            if (warningBox) {
                warningBox.classList.remove('hidden');
                warningBox.classList.add('flex');
            }

            if (warningText) {
                warningText.textContent = trimmed.length === 0
                    ? 'Isi kolom dulu sebelum bertanya.'
                    : 'Masukkan minimal 3 karakter (' + trimmed.length + '/3) agar Trippin Assistant dapat memproses pencarian Anda.';
            }

            if (mode === 'error') {
                input.setAttribute('aria-invalid', 'true');
                input.classList.remove('ai-search-glow-soft', 'ai-search-shake');
                void input.offsetWidth;
                input.classList.add('ai-search-glow-warning', 'ai-search-shake');
                if (warningBox) {
                    warningBox.classList.add('bg-amber-500/30', 'border-amber-300');
                }
            } else {
                input.setAttribute('aria-invalid', 'false');
                input.classList.remove('ai-search-glow-warning', 'ai-search-shake');
                input.classList.add('ai-search-glow-soft');
                if (warningBox) {
                    warningBox.classList.remove('bg-amber-500/30', 'border-amber-300');
                }
            }

            return false;
        }

        input.addEventListener('input', function () {
            syncInputWarningState('idle');
        });

        if (closeBtn) {
            closeBtn.addEventListener('click', function () {
                panel.classList.add('hidden');
            });
        }

        function importMapPlaceAndNavigate(rawMapData, triggerEl) {
            if (!rawMapData) return;
            if (triggerEl) {
                triggerEl.disabled = true;
                triggerEl.textContent = 'Membuka...';
            }
            fetch('{{ route('places.import-or-create') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(rawMapData)
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.redirect_url) {
                    window.location.href = data.redirect_url;
                }
            })
            .catch(function () {
                if (triggerEl) {
                    triggerEl.disabled = false;
                    triggerEl.textContent = 'Buka dari Peta →';
                }
            });
        }

        function renderSmartSearchMap(destinations) {
            if (!mapWrap || typeof L === 'undefined') return;

            const mappable = (destinations || []).filter(function (d) {
                return Number.isFinite(Number(d.latitude)) && Number.isFinite(Number(d.longitude));
            });

            if (!mappable.length) {
                mapWrap.classList.add('hidden');
                return;
            }

            mapWrap.classList.remove('hidden');
            if (mapCount) {
                mapCount.textContent = mappable.length + ' titik lokasi';
            }

            if (!smartMap) {
                smartMap = L.map('aiSmartSearchMap');
                const isDark = document.documentElement.classList.contains('dark');
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors',
                    className: isDark ? 'tripin-tiles-dark' : ''
                }).addTo(smartMap);
                smartMarkersLayer = L.layerGroup().addTo(smartMap);
            } else {
                smartMarkersLayer.clearLayers();
            }

            const bounds = [];
            mappable.forEach(function (dest) {
                const lat = Number(dest.latitude);
                const lng = Number(dest.longitude);
                bounds.push([lat, lng]);

                const marker = L.circleMarker([lat, lng], {
                    radius: 8,
                    fillColor: dest.source === 'map' ? '#7c3aed' : '#059669',
                    color: '#ffffff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.92
                });

                const popupNode = document.createElement('div');
                popupNode.className = 'space-y-1 text-xs';

                const titleEl = document.createElement('div');
                titleEl.className = 'font-bold text-slate-900 dark:text-white';
                titleEl.textContent = dest.name;

                const locEl = document.createElement('div');
                locEl.className = 'text-[11px] text-slate-500 dark:text-slate-300';
                locEl.textContent = dest.location_name + ' · ' + (dest.source_label || 'Katalog');

                popupNode.appendChild(titleEl);
                popupNode.appendChild(locEl);

                if (dest.source === 'local' && dest.url) {
                    const link = document.createElement('a');
                    link.href = dest.url;
                    link.className = 'inline-block mt-1 font-bold text-violet-600 dark:text-violet-400 hover:underline';
                    link.textContent = 'Lihat Detail →';
                    popupNode.appendChild(link);
                } else if (dest.source === 'map' && dest.raw_map_data) {
                    const importBtn = document.createElement('button');
                    importBtn.type = 'button';
                    importBtn.className = 'inline-block mt-1 font-bold text-violet-600 dark:text-violet-400 hover:underline';
                    importBtn.textContent = 'Buka dari Peta →';
                    importBtn.addEventListener('click', function () {
                        importMapPlaceAndNavigate(dest.raw_map_data, importBtn);
                    });
                    popupNode.appendChild(importBtn);
                }

                marker.bindPopup(popupNode);
                marker.addTo(smartMarkersLayer);
            });

            setTimeout(function () {
                smartMap.invalidateSize();
                if (bounds.length === 1) {
                    smartMap.setView(bounds[0], 13);
                } else if (bounds.length > 1) {
                    smartMap.fitBounds(bounds, { padding: [28, 28], maxZoom: 13 });
                }
            }, 120);
        }

        function runSmartSearch(queryText) {
            const trimmed = (queryText || '').trim();
            if (trimmed.length < 3) {
                syncInputWarningState('error');
                input.focus();
                return;
            }

            syncInputWarningState('idle');
            panel.classList.remove('hidden');
            summaryEl.textContent = '';
            filtersEl.innerHTML = '';
            resultsEl.innerHTML = '';
            if (mapWrap) mapWrap.classList.add('hidden');
            statusEl.classList.add('hidden');
            if (loader) loader.classList.remove('hidden');
            btn.disabled = true;
            btn.textContent = 'Mencari...';

            fetch('{{ route('ai.smart-search') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ query: trimmed })
            })
            .then(function (res) { return res.json().then(function (d) { return { ok: res.ok, body: d }; }); })
            .then(function (res) {
                if (loader) loader.classList.add('hidden');

                if (!res.ok || res.body.status !== 'success') {
                    summaryEl.textContent = 'Pencarian Trippin Assistant belum dapat diproses.';
                    statusEl.classList.remove('hidden');
                    statusEl.textContent = (res.body && res.body.message) ? res.body.message : 'Silakan coba lagi.';
                    return;
                }

                const data = res.body.data;
                summaryEl.textContent = data.summary || '';
                statusEl.classList.add('hidden');

                const f = data.filters || {};
                const badges = [];
                if (f.category) badges.push('Kategori: ' + f.category);
                if (f.location) badges.push('Lokasi: ' + f.location);
                if (f.max_price) badges.push('Maks. Tiket: Rp ' + Number(f.max_price).toLocaleString('id-ID'));
                if (Array.isArray(f.keywords) && f.keywords.length) badges.push('Kata kunci: ' + f.keywords.join(', '));

                badges.forEach(function (label) {
                    const span = document.createElement('span');
                    span.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold bg-white dark:bg-slate-700 text-violet-700 dark:text-violet-300 border border-violet-200 dark:border-slate-600';
                    span.textContent = label;
                    filtersEl.appendChild(span);
                });

                if (!data.destinations || !data.destinations.length) {
                    statusEl.classList.remove('hidden');
                    statusEl.textContent = 'Belum ditemukan lokasi yang cocok di katalog maupun peta OpenStreetMap. Coba perluas kata kunci pencarian.';
                    return;
                }

                renderSmartSearchMap(data.destinations);

                data.destinations.forEach(function (dest) {
                    const isMapResult = dest.source === 'map';
                    const card = document.createElement(isMapResult ? 'button' : 'a');
                    if (isMapResult) {
                        card.type = 'button';
                    } else {
                        card.href = dest.url;
                    }
                    card.className = 'group w-[84%] shrink-0 snap-start sm:w-auto text-left bg-white dark:bg-slate-900/80 rounded-2xl overflow-hidden border border-slate-200/80 dark:border-slate-700 hover:border-violet-400 dark:hover:border-violet-500/60 transition flex flex-col justify-between';

                    if (window.TripinPexels && typeof window.TripinPexels.createSlot === 'function') {
                        const mediaWrap = window.TripinPexels.createSlot({
                            src: dest.cover_image_url || null,
                            query: dest.name,
                            category: dest.category,
                            location: dest.location_name,
                            alt: dest.name,
                            seed: 'smart-search-' + (dest.slug || dest.name),
                            heightClass: 'h-32 rounded-none',
                            pexelsEnabled: isPexelsEnabled,
                        });
                        card.appendChild(mediaWrap);
                    }

                    const body = document.createElement('div');
                    body.className = 'p-4 flex-1 flex flex-col justify-between space-y-2';

                    const top = document.createElement('div');
                    top.className = 'space-y-1';

                    const meta = document.createElement('div');
                    meta.className = 'flex items-center justify-between gap-2 text-[11px] font-bold';
                    const catSpan = document.createElement('span');
                    catSpan.className = isMapResult
                        ? 'px-2 py-0.5 rounded-full bg-violet-100 dark:bg-violet-500/20 text-violet-700 dark:text-violet-300 uppercase text-[10px]'
                        : 'uppercase text-emerald-600 dark:text-emerald-400';
                    catSpan.textContent = isMapResult ? 'OpenStreetMap' : dest.category;
                    const rateSpan = document.createElement('span');
                    rateSpan.className = isMapResult ? 'text-slate-400 dark:text-slate-500 text-[10px] uppercase' : 'text-amber-500';
                    rateSpan.textContent = isMapResult ? dest.category : ('★ ' + (dest.average_rating > 0 ? dest.average_rating : 'Baru'));
                    meta.appendChild(catSpan);
                    meta.appendChild(rateSpan);

                    const nameEl = document.createElement('h4');
                    nameEl.className = 'font-bold text-slate-900 dark:text-white text-sm';
                    nameEl.textContent = dest.name;

                    const locEl = document.createElement('p');
                    locEl.className = 'text-xs text-slate-500 dark:text-slate-400';
                    locEl.textContent = dest.location_name;

                    const descEl = document.createElement('p');
                    descEl.className = 'text-xs text-slate-600 dark:text-slate-300 line-clamp-2';
                    descEl.textContent = dest.match_reason || dest.description || '';

                    top.appendChild(meta);
                    top.appendChild(nameEl);
                    top.appendChild(locEl);
                    top.appendChild(descEl);

                    const foot = document.createElement('div');
                    foot.className = 'pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between text-xs font-bold';
                    const priceSpan = document.createElement('span');
                    priceSpan.className = 'text-slate-700 dark:text-slate-200';
                    priceSpan.textContent = isMapResult
                        ? 'Live Maps'
                        : (dest.price_estimate ? 'Rp ' + Number(dest.price_estimate).toLocaleString('id-ID') : 'Gratis / N/A');
                    const linkSpan = document.createElement('span');
                    linkSpan.className = 'text-violet-600 dark:text-violet-400';
                    linkSpan.textContent = isMapResult ? 'Buka dari Peta →' : 'Detail →';
                    foot.appendChild(priceSpan);
                    foot.appendChild(linkSpan);

                    body.appendChild(top);
                    body.appendChild(foot);
                    card.appendChild(body);

                    if (isMapResult && dest.raw_map_data) {
                        card.addEventListener('click', function () {
                            importMapPlaceAndNavigate(dest.raw_map_data, linkSpan);
                        });
                    }

                    resultsEl.appendChild(card);
                });

                if (window.TripinPexels) {
                    window.TripinPexels.observe(resultsEl);
                }
            })
            .catch(function () {
                if (loader) loader.classList.add('hidden');
                summaryEl.textContent = 'Gagal menghubungi Trippin Assistant.';
                statusEl.classList.remove('hidden');
                statusEl.textContent = 'Silakan coba beberapa saat lagi.';
            })
            .finally(function () {
                btn.disabled = false;
                btn.textContent = 'Tanya Trippin Assistant ✨';
            });
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            runSmartSearch(input.value);
        });

        if (input.value.trim().length >= 3) {
            runSmartSearch(input.value);
        }
    })();

    @auth
    // Rekomendasi Personal Trippin Assistant di halaman Katalog
    (function () {
        const panel = document.getElementById('catalogAiRecPanel');
        const loader = document.getElementById('catalogAiRecLoader');
        const grid = document.getElementById('catalogAiRecGrid');
        const basisEl = document.getElementById('catalogAiRecBasis');
        if (!panel || !grid) return;

        fetch('{{ route('ai.recommendations') }}', { headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.ok ? res.json() : null; })
            .then(function (payload) {
                if (!payload || payload.status !== 'success' || !payload.data || !payload.data.recommendations || !payload.data.recommendations.length) {
                    panel.classList.add('hidden');
                    return;
                }

                if (basisEl && payload.data.basis) {
                    basisEl.textContent = payload.data.basis;
                }

                grid.innerHTML = '';
                const isPexelsEnabled = @json($pexelsEnabled);
                payload.data.recommendations.forEach(function (item) {
                    const card = document.createElement('a');
                    card.href = item.url;
                    card.className = 'group w-[84%] shrink-0 snap-start md:w-auto rounded-2xl overflow-hidden bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 hover:border-violet-400 dark:hover:border-violet-500/60 transition flex flex-col';

                    if (window.TripinPexels && typeof window.TripinPexels.createSlot === 'function') {
                        const mediaWrap = window.TripinPexels.createSlot({
                            src: item.cover_image_url || null,
                            query: item.name,
                            category: item.category,
                            location: item.location_name,
                            alt: item.name,
                            seed: 'catalog-ai-rec-' + (item.slug || item.id || item.name),
                            heightClass: 'h-28 rounded-none',
                            pexelsEnabled: isPexelsEnabled,
                        });
                        card.appendChild(mediaWrap);
                    }

                    const body = document.createElement('div');
                    body.className = 'p-4 space-y-1.5';

                    const nameEl = document.createElement('h4');
                    nameEl.className = 'font-bold text-slate-900 dark:text-white text-sm group-hover:text-violet-600 dark:group-hover:text-violet-400 transition';
                    nameEl.textContent = item.name;

                    const locEl = document.createElement('p');
                    locEl.className = 'text-[11px] font-semibold text-violet-600 dark:text-violet-400';
                    locEl.textContent = item.location_name + ' · ' + item.category;

                    const reasonEl = document.createElement('p');
                    reasonEl.className = 'text-xs text-slate-600 dark:text-slate-300 leading-relaxed';
                    reasonEl.textContent = item.reason;

                    body.appendChild(nameEl);
                    body.appendChild(locEl);
                    body.appendChild(reasonEl);
                    card.appendChild(body);
                    grid.appendChild(card);
                });

                if (loader) loader.classList.add('hidden');
                grid.classList.remove('hidden');
                if (window.TripinPexels) {
                    window.TripinPexels.observe(grid);
                }
            })
            .catch(function () {
                panel.classList.add('hidden');
            });
    })();
    @endauth
    @endif
});
</script>
@endsection