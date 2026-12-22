@extends('layouts.app')

@section('title', $destination->name . ' — Tripin Travel Planner')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-8 space-y-4 sm:space-y-8">
    <!-- Breadcrumbs -->
    <nav class="flex items-center [&>a]:shrink-0 [&>a]:py-2 sm:[&>a]:py-0 text-xs font-semibold text-slate-500 dark:text-slate-400 gap-2">
        <a href="{{ route('home') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">Beranda</a>
        <span>/</span>
        <a href="{{ route('destinations.index') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">Katalog Wisata</a>
        <span>/</span>
        <span class="text-slate-800 dark:text-slate-200 truncate">{{ $destination->name }}</span>
    </nav>

    <!-- Top Destination Header & Hero Info -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs overflow-hidden">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-0">
            <!-- Image / Media (GALERI MULTI-FOTO) -->
            @php
                $gallery = collect($destination->galleryUrls());
            @endphp
            <div class="lg:col-span-6 flex flex-col bg-slate-100 dark:bg-slate-700 lg:min-h-[420px] lg:border-r lg:border-slate-100 dark:lg:border-slate-700">
                <div class="relative h-56 sm:h-[320px] lg:h-auto lg:flex-1">
                    @if($gallery->isNotEmpty())
                        <img id="galleryMain" src="{{ $gallery[0] }}" alt="{{ $destination->name }}" class="absolute inset-0 w-full h-full object-cover">
                    @else
                        <div class="absolute inset-0 bg-gradient-to-br from-emerald-600/30 via-teal-700/20 to-slate-900/40 flex items-center justify-center">
                            <span class="text-7xl">
                                @if($destination->category === 'pantai') 🏖️
                                @elseif($destination->category === 'gunung') ⛰️
                                @elseif($destination->category === 'budaya') 🏛️
                                @elseif($destination->category === 'kuliner') 🍲
                                @else 🌴
                                @endif
                            </span>
                        </div>
                    @endif

                    <div class="absolute top-4 left-4">
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/95 dark:bg-slate-900/85 backdrop-blur-md text-slate-800 dark:text-slate-100 shadow-xs uppercase tracking-wider">
                            {{ $destination->category }}
                        </span>
                    </div>

                    @if($gallery->count() > 1)
                        <div class="absolute bottom-3 right-3">
                            <span id="galleryCounter" class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-900/75 text-white backdrop-blur-md tabular-nums">
                                1 / {{ $gallery->count() }}
                            </span>
                        </div>
                    @endif
                </div>

                @if($gallery->count() > 1)
                    <div class="flex gap-2.5 overflow-x-auto px-4 py-3 sm:px-6 lg:px-5 bg-slate-50/90 dark:bg-slate-900/50 border-t border-b lg:border-b-0 border-slate-100 dark:border-slate-700" role="group" aria-label="Galeri foto">
                        @foreach($gallery as $i => $src)
                            <button type="button" data-gallery-thumb data-src="{{ $src }}" data-index="{{ $i + 1 }}" onclick="setGalleryImage(this)" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"
                                class="shrink-0 size-14 sm:size-16 rounded-xl overflow-hidden border-2 cursor-pointer {{ $i === 0 ? 'border-emerald-500 ring-2 ring-emerald-500/25' : 'border-transparent opacity-80 hover:opacity-100' }} hover:border-emerald-400 transition">
                                <img src="{{ $src }}" alt="Foto {{ $i + 1 }} {{ $destination->name }}" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Details & Actions -->
            <div class="lg:col-span-6 p-4 sm:p-8 flex flex-col justify-between space-y-4 sm:space-y-6">
                <div class="space-y-3 sm:space-y-4">
                    <div class="flex items-center justify-between gap-4">
                        <div class="flex items-center gap-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>{{ $destination->location_name }}</span>
                        </div>

                        <!-- Favorite Action Button -->
                        @auth
                            <button type="button" onclick="toggleFavorite(this, '{{ $destination->slug }}')"
                                class="inline-flex shrink-0 items-center gap-1.5 px-3.5 py-1.5 rounded-full border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-rose-300 dark:hover:border-rose-500/50 hover:text-rose-600 dark:hover:text-rose-400 bg-white dark:bg-slate-900 transition shadow-2xs">
                                <svg class="w-4 h-4 {{ $isFavorited ? 'fill-rose-500 text-rose-500' : 'text-slate-400' }}" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                                </svg>
                                <span>{{ $isFavorited ? 'Tersimpan' : 'Favorit' }}</span>
                            </button>
                        @endauth
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-snug">
                        {{ $destination->name }}
                    </h1>

                    <!-- Rating Score -->
                    <div class="flex items-center gap-3">
                        <div class="flex items-center gap-1 text-amber-500">
                            @for($i = 1; $i <= 5; $i++)
                                <svg class="w-4 h-4 {{ $i <= round($destination->average_rating) ? 'fill-amber-400 text-amber-400' : 'text-slate-200 fill-slate-200 dark:text-slate-700 dark:fill-slate-700' }}" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                            @endfor
                        </div>
                        <span class="text-sm font-extrabold text-slate-800 dark:text-slate-100">{{ $destination->average_rating }}</span>
                        <span class="text-xs text-slate-500 dark:text-slate-400">({{ $destination->reviews->count() }} ulasan)</span>
                    </div>

                    <!-- Meta Grid -->
                    <div class="grid grid-cols-2 gap-2 sm:gap-4 sm:pt-2">
                        <div class="p-2.5 sm:p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-100 dark:border-slate-700">
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Tiket Masuk</p>
                            <p class="text-sm font-extrabold text-slate-800 dark:text-slate-100 mt-0.5">
                                {{ $destination->price_estimate ? 'Rp ' . number_format($destination->price_estimate, 0, ',', '.') : 'Gratis / N/A' }}
                            </p>
                        </div>
                        <div class="p-2.5 sm:p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-100 dark:border-slate-700">
                            <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Jam Operasional</p>
                            <p class="text-sm font-extrabold text-slate-800 dark:text-slate-100 mt-0.5">
                                {{ $destination->opening_hours ?? 'Setiap Hari' }}
                            </p>
                        </div>
                    </div>

                    <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed sm:pt-2">
                        {{ $destination->description }}
                    </p>
                </div>

                <!-- Add to Itinerary Button / Trigger -->
                @auth
                    <div class="pt-4 border-t border-slate-100 dark:border-slate-700">
                        <button type="button" onclick="document.getElementById('itineraryModal').showModal()"
                            class="w-full py-3 px-4 rounded-xl font-bold text-sm text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Tambah ke Rencana Perjalanan</span>
                        </button>
                    </div>
                @else
                    <div class="pt-4 border-t border-slate-100 dark:border-slate-700">
                        <a href="{{ route('login') }}" class="block text-center w-full py-3 px-4 rounded-xl font-bold text-xs text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition">
                            Masuk untuk Menyimpan ke Itinerary Anda →
                        </a>
                    </div>
                @endauth
            </div>
        </div>
    </div>

    <!-- Map & Weather Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-8 items-start">
        <!-- Interactive Leaflet Map (Col 8) -->
        <div class="lg:col-span-8 bg-white dark:bg-slate-800 p-4 sm:p-6 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs space-y-4">
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">Lokasi & Navigasi Peta</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Koordinat: {{ $destination->latitude }}, {{ $destination->longitude }} • Klik ikon layer di kanan atas peta untuk ganti basemap</p>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $destination->latitude }},{{ $destination->longitude }}&travelmode=driving"
                        target="_blank" rel="noopener noreferrer"
                        class="inline-flex min-h-11 sm:min-h-0 items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 dark:bg-blue-500/15 text-blue-700 dark:text-blue-300 hover:bg-blue-100 dark:hover:bg-blue-500/25 border border-blue-200 dark:border-blue-500/30 transition">
                        <span>↗</span> Google Maps
                    </a>
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">
                        Multi-Basemap
                    </span>
                </div>
            </div>

            <div id="map-tile-warning" class="hidden p-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/80 dark:border-amber-500/30 text-[11px] font-medium text-amber-800 dark:text-amber-200 flex items-center gap-2">
                <span>⚠️</span>
                <span>Sebagian tile peta gagal dimuat. Periksa koneksi internet Anda atau coba ganti basemap.</span>
            </div>

            <div class="relative w-full h-64 sm:h-96 rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700">
                <div id="map" class="w-full h-full z-10"></div>
                <div id="map-fallback" class="hidden absolute inset-0 bg-slate-100 dark:bg-slate-900 flex items-center justify-center text-center p-6 z-20">
                    <div class="space-y-2">
                        <span class="text-3xl">🗺️</span>
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Peta sementara tidak tersedia</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Periksa koneksi internet Anda atau coba beberapa saat lagi.</p>
                    </div>
                </div>
            </div>

            <div class="text-[11px] text-slate-400 dark:text-slate-500 text-right">
                Peta ditenagai oleh Leaflet.js &amp; &copy; Kontributor OpenStreetMap
            </div>
        </div>

        <!-- Weather Widget (Col 4) -->
        <div class="lg:col-span-4 bg-white dark:bg-slate-800 p-4 sm:p-6 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs space-y-5">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">Prakiraan Cuaca</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Kondisi saat ini di lokasi</p>
                </div>
                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-500/30">
                    Open-Meteo
                </span>
            </div>

            @if($weather['available'])
                <div class="p-5 rounded-2xl bg-gradient-to-br from-sky-50 via-teal-50 to-emerald-50 dark:from-sky-950/60 dark:via-teal-950/50 dark:to-emerald-950/60 border border-sky-100 dark:border-sky-500/20 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="text-4xl">{{ $weather['icon'] }}</span>
                            <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white mt-2">{{ $weather['temperature'] }}°C</h3>
                            <p class="text-xs font-bold text-slate-600 dark:text-slate-300">{{ $weather['description'] }}</p>
                        </div>
                        <div class="text-right space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                            @if($weather['humidity'] !== null)
                                <p><span class="text-slate-400 dark:text-slate-400">Kelembapan:</span> <strong class="text-slate-800 dark:text-slate-100">{{ $weather['humidity'] }}%</strong></p>
                            @endif
                            @if($weather['wind_speed'] !== null)
                                <p><span class="text-slate-400 dark:text-slate-400">Angin:</span> <strong class="text-slate-800 dark:text-slate-100">{{ $weather['wind_speed'] }} km/h</strong></p>
                            @endif
                        </div>
                    </div>
                    <div class="pt-2 border-t border-sky-100/80 dark:border-sky-500/20 text-[10px] text-slate-400 dark:text-slate-400 flex items-center justify-between">
                        <span>Status: Real-time update</span>
                        <span>Di-cache 30 menit</span>
                    </div>
                </div>
            @else
                <div class="p-3 sm:p-6 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-100 dark:border-slate-700 text-center space-y-2">
                    <span class="text-3xl">☁️</span>
                    <p class="text-xs font-bold text-slate-700 dark:text-slate-200">Cuaca tidak tersedia</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400">Layanan cuaca sementara tidak dapat dihubungi.</p>
                </div>
            @endif

            <!-- Prakiraan Multi-Hari -->
            <div class="space-y-2.5 pt-1">
                <div class="flex items-center justify-between gap-2">
                    <h3 id="forecastDaysHeading" class="text-xs font-extrabold text-slate-800 dark:text-slate-200 uppercase tracking-wider">
                        Prakiraan {{ $multiDayForecast['days_count'] > 0 ? $multiDayForecast['days_count'] : config('tripin.forecast_days', 7) }} Hari
                    </h3>
                    @if($multiDayForecast['available'] && count($multiDayForecast['days']) > 3)
                        @php $totalForecastDays = count($multiDayForecast['days']); @endphp
                        <div class="inline-flex items-center rounded-lg bg-slate-100 dark:bg-slate-900 p-0.5 border border-slate-200/70 dark:border-slate-700" role="group" aria-label="Pilih rentang hari prakiraan">
                            <button type="button" data-forecast-range="3" onclick="setDestinationForecastRange(3)"
                                class="forecast-range-btn px-2 py-0.5 rounded-md text-[10px] font-bold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition">
                                3 Hari
                            </button>
                            <button type="button" data-forecast-range="{{ $totalForecastDays }}" onclick="setDestinationForecastRange({{ $totalForecastDays }})"
                                class="forecast-range-btn px-2 py-0.5 rounded-md text-[10px] font-bold bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-2xs transition">
                                {{ $totalForecastDays }} Hari
                            </button>
                        </div>
                    @else
                        <span class="text-[10px] font-semibold text-slate-400 dark:text-slate-500">Harian</span>
                    @endif
                </div>

                @if($multiDayForecast['available'] && count($multiDayForecast['days']) > 0)
                    <div class="divide-y divide-slate-100 dark:divide-slate-700 rounded-2xl border border-slate-100 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/50 overflow-hidden">
                        @foreach($multiDayForecast['days'] as $dayIndex => $dayForecast)
                            <div data-forecast-day-index="{{ $dayIndex }}" class="flex items-center justify-between gap-2 px-3 py-2 text-xs hover:bg-white dark:hover:bg-slate-800/80 transition" title="{{ $dayForecast['description'] }}">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="text-base leading-none shrink-0">{{ $dayForecast['icon'] }}</span>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-800 dark:text-slate-100 leading-tight truncate">{{ $dayForecast['day_label'] }}</p>
                                        <p class="text-[10px] text-slate-400 dark:text-slate-500 leading-tight">{{ $dayForecast['date_label'] }}</p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    @if($dayForecast['precipitation_probability'] !== null && $dayForecast['precipitation_probability'] > 0)
                                        <span class="text-[10px] font-semibold text-sky-700 dark:text-sky-300 bg-sky-50 dark:bg-sky-500/15 px-1.5 py-0.5 rounded-md border border-sky-100 dark:border-sky-500/30">
                                            💧 {{ $dayForecast['precipitation_probability'] }}%
                                        </span>
                                    @endif
                                    <span class="font-extrabold text-slate-800 dark:text-slate-100 tabular-nums text-[11px]">
                                        @if($dayForecast['temp_min'] !== null && $dayForecast['temp_max'] !== null)
                                            {{ round($dayForecast['temp_min']) }}° / {{ round($dayForecast['temp_max']) }}°
                                        @elseif($dayForecast['temperature'] !== null)
                                            {{ round($dayForecast['temperature']) }}°C
                                        @else
                                            —
                                        @endif
                                    </span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-2.5 sm:p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-dashed border-slate-200 dark:border-slate-700 text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-2">
                        <span class="text-base shrink-0">⚠️</span>
                        <span>{{ $multiDayForecast['message'] ?? 'Prakiraan mingguan sementara tidak tersedia.' }}</span>
                    </div>
                @endif
            </div>

            <!-- Quick Travel Tip Card -->
            <div class="p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-500/10 border border-amber-200/70 dark:border-amber-500/30 text-xs text-amber-900 dark:text-amber-200 space-y-1">
                <p class="font-bold flex items-center gap-1.5 text-amber-800 dark:text-amber-300">
                    <span>💡</span> Tips Berwisata
                </p>
                <p class="text-[11px] leading-relaxed text-amber-900/80 dark:text-amber-200/80">
                    Pastikan memeriksa ramalan cuaca dan waktu operasional sebelum berangkat. Kenakan pakaian yang nyaman sesuai destinasi.
                </p>
            </div>
        </div>
    </div>

    <!-- Radar Wisata Terdekat (Nearby Places) -->
    @php
        $formattedRadius = rtrim(rtrim(number_format($nearbyRadiusKm, 1, '.', ''), '0'), '.');
        $nearbyGridCols = $nearbyDestinations->count() <= 3
            ? 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3'
            : 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5';
    @endphp
    <section id="nearby-places" class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-4 sm:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-5 border-b border-slate-100 dark:border-slate-700">
            <div class="space-y-1">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30 uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Radar Haversine • {{ $formattedRadius }} km
                    </span>
                </div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">Wisata Terdekat</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Rekomendasi destinasi lain dalam radius {{ $formattedRadius }} km dari {{ $destination->name }}
                </p>
            </div>
            <span class="inline-flex items-center self-start sm:self-center px-3 py-1.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200">
                {{ $nearbyDestinations->count() }} ditemukan
            </span>
        </div>

        @if($nearbyDestinations->isNotEmpty())
            <div class="grid {{ $nearbyGridCols }} gap-4">
                @foreach($nearbyDestinations as $entry)
                    @php
                        $nearbyDest = $entry['destination'];
                        $nearbyRating = round((float) ($nearbyDest->reviews_avg_rating ?? 0), 1);
                    @endphp
                    <article class="group rounded-2xl border border-slate-200/80 dark:border-slate-700 bg-slate-50/40 dark:bg-slate-900/50 hover:bg-white dark:hover:bg-slate-900/80 hover:border-emerald-300 dark:hover:border-emerald-500/50 hover:shadow-md transition overflow-hidden flex flex-col">
                        <a href="{{ route('destinations.show', $nearbyDest) }}" class="relative h-32 bg-slate-100 dark:bg-slate-700 overflow-hidden block">
                            @if($nearbyDest->cover_image)
                                <img src="{{ asset('storage/' . $nearbyDest->cover_image) }}" alt="{{ $nearbyDest->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            @else
                                <div class="w-full h-full bg-gradient-to-br from-emerald-500/20 via-teal-500/15 to-sky-500/20 flex items-center justify-center">
                                    <span class="text-4xl">
                                        @if($nearbyDest->category === 'pantai') 🏖️
                                        @elseif($nearbyDest->category === 'gunung') ⛰️
                                        @elseif($nearbyDest->category === 'budaya') 🏛️
                                        @elseif($nearbyDest->category === 'kuliner') 🍲
                                        @else 🌴
                                        @endif
                                    </span>
                                </div>
                            @endif

                            <span class="absolute top-2.5 left-2.5 px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/95 dark:bg-slate-900/85 text-slate-700 dark:text-slate-200 shadow-2xs uppercase tracking-wider">
                                {{ $nearbyDest->category }}
                            </span>
                            <span class="absolute bottom-2.5 right-2.5 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-600 text-white shadow-xs">
                                {{ number_format($entry['distance_km'], 1) }} km
                            </span>
                        </a>

                        <div class="p-4 flex flex-col flex-1 justify-between gap-3">
                            <div class="space-y-1">
                                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white group-hover:text-emerald-700 dark:group-hover:text-emerald-400 transition line-clamp-1">
                                    <a href="{{ route('destinations.show', $nearbyDest) }}">{{ $nearbyDest->name }}</a>
                                </h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1 line-clamp-1">
                                    <svg class="w-3 h-3 shrink-0 text-slate-400 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span class="truncate">{{ $nearbyDest->location_name }}</span>
                                </p>
                            </div>

                            <div class="space-y-2.5">
                                <div class="flex items-center justify-between text-[11px] pt-2 border-t border-slate-200/70 dark:border-slate-700">
                                    <span class="font-bold text-slate-700 dark:text-slate-200 flex items-center gap-1">
                                        <span class="text-amber-400">★</span>
                                        {{ number_format($nearbyRating, 1) }}
                                    </span>
                                    <span class="font-semibold text-indigo-700 dark:text-indigo-300">
                                        ~{{ $entry['travel_minutes'] }} menit
                                    </span>
                                </div>

                                <div class="flex items-center gap-2">
                                    <a href="{{ route('destinations.show', $nearbyDest) }}"
                                        class="flex-1 inline-flex min-h-11 sm:min-h-0 items-center justify-center py-1.5 px-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold transition">
                                        Detail
                                    </a>
                                    <button type="button" onclick="focusNearbyMarker('{{ $nearbyDest->slug }}')"
                                        class="py-1.5 px-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:border-emerald-300 dark:hover:border-emerald-500/50 hover:text-emerald-700 dark:hover:text-emerald-400 text-slate-600 dark:text-slate-300 text-[11px] font-bold transition"
                                        title="Sorot lokasi di peta">
                                        📍 Peta
                                    </button>
                                </div>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="p-8 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-100 dark:border-slate-700 text-center space-y-2">
                <span class="text-3xl">📡</span>
                <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Belum ada wisata lain dalam radius {{ $formattedRadius }} km</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Coba jelajahi katalog wisata untuk menemukan destinasi menarik di daerah lainnya.</p>
                <div class="pt-2">
                    <a href="{{ route('destinations.index') }}" class="inline-block px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-emerald-300 dark:hover:border-emerald-500/50 hover:text-emerald-700 dark:hover:text-emerald-400 transition">
                        Jelajahi Katalog Destinasi →
                    </a>
                </div>
            </div>
        @endif
    </section>

    <!-- Reviews & Ratings Section -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-4 sm:p-8 space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-slate-100 dark:border-slate-700">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">Ulasan &amp; Pengalaman Wisatawan</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Transparansi penilaian langsung dari komunitas Tripin</p>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-3xl font-extrabold text-slate-900 dark:text-white">{{ $destination->average_rating }}</span>
                <div>
                    <div class="flex text-amber-400 text-sm">
                        @for($i = 1; $i <= 5; $i++)
                            <span>★</span>
                        @endfor
                    </div>
                    <p class="text-[11px] text-slate-400 dark:text-slate-500">Berdasarkan {{ $destination->reviews->count() }} ulasan</p>
                </div>
            </div>
        </div>

        @if($aiEnabled && $destination->reviews->filter(fn ($r) => filled($r->comment))->count() >= 2)
            <!-- Ringkasan Ulasan Trippin Assistant (Async Loaded) -->
            <div id="aiReviewSummaryCard" class="p-4 sm:p-6 rounded-2xl bg-gradient-to-br from-violet-50/75 via-white to-indigo-50/50 dark:from-violet-950/35 dark:via-slate-900 dark:to-slate-900 border border-violet-200/80 dark:border-violet-500/30 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-violet-100 dark:bg-violet-500/20 text-violet-800 dark:text-violet-300 uppercase tracking-wider">
                        Ringkasan Ulasan — Trippin Assistant
                    </span>
                    <span id="aiReviewSummaryStatus" class="hidden text-[11px] font-semibold text-violet-700 dark:text-violet-400"></span>
                </div>
                <x-assistant-loader id="aiReviewSummaryLoader" :hidden="false" :compact="true" title="Trippin Assistant merangkum ulasan pengunjung..." subtitle="Mengelompokkan kelebihan, catatan penting, dan tips kunjungan." />
                <p id="aiReviewSummaryHeadline" class="text-sm font-bold text-slate-800 dark:text-slate-100 hidden"></p>
                <div id="aiReviewSummaryColumns" class="hidden flex snap-x snap-mandatory overflow-x-auto gap-3 pb-2 md:grid md:grid-cols-3 md:gap-4 md:overflow-visible md:pb-0 pt-1">
                    <div class="w-[82%] shrink-0 snap-start md:w-auto p-3.5 rounded-xl bg-white/90 dark:bg-slate-800/80 border border-emerald-100 dark:border-emerald-500/25 space-y-1.5">
                        <h4 class="text-xs font-extrabold text-emerald-700 dark:text-emerald-300 uppercase tracking-wider">Kelebihan</h4>
                        <ul id="aiReviewPros" class="space-y-1 text-xs text-slate-600 dark:text-slate-300 list-disc pl-4"></ul>
                    </div>
                    <div class="w-[82%] shrink-0 snap-start md:w-auto p-3.5 rounded-xl bg-white/90 dark:bg-slate-800/80 border border-amber-100 dark:border-amber-500/25 space-y-1.5">
                        <h4 class="text-xs font-extrabold text-amber-700 dark:text-amber-300 uppercase tracking-wider">Perlu Diperhatikan</h4>
                        <ul id="aiReviewCons" class="space-y-1 text-xs text-slate-600 dark:text-slate-300 list-disc pl-4"></ul>
                    </div>
                    <div class="w-[82%] shrink-0 snap-start md:w-auto p-3.5 rounded-xl bg-white/90 dark:bg-slate-800/80 border border-violet-100 dark:border-violet-500/25 space-y-1.5">
                        <h4 class="text-xs font-extrabold text-violet-700 dark:text-violet-300 uppercase tracking-wider">Tips Pengunjung</h4>
                        <ul id="aiReviewTips" class="space-y-1 text-xs text-slate-600 dark:text-slate-300 list-disc pl-4"></ul>
                    </div>
                </div>
            </div>
        @endif

        <!-- Write / Update Review Form -->
        @auth
            <div class="p-3 sm:p-6 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700 space-y-4">
                <h3 class="text-sm font-bold text-slate-800 dark:text-slate-100">
                    {{ $userReview ? 'Perbarui Ulasan Anda' : 'Tulis Ulasan untuk Destinasi Ini' }}
                </h3>

                <form action="{{ route('reviews.store', $destination) }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Pilih Rating Bintang</label>
                        <div class="grid grid-cols-5 gap-1 sm:flex sm:gap-3">
                            @for($i = 1; $i <= 5; $i++)
                                <label class="cursor-pointer flex items-center justify-center min-h-11 sm:min-h-0 gap-1.5 sm:px-3 py-1.5 rounded-xl has-checked:border-amber-400 has-checked:bg-amber-50 dark:has-checked:bg-amber-500/20 focus-within:ring-2 focus-within:ring-amber-400 border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 hover:border-amber-400 transition">
                                    <input type="radio" name="rating" value="{{ $i }}" {{ (old('rating', $userReview->rating ?? 5) == $i) ? 'checked' : '' }} class="max-sm:sr-only text-amber-500 focus:ring-amber-400">
                                    <span class="text-xs font-bold text-slate-700 dark:text-slate-200">{{ $i }} ★</span>
                                </label>
                            @endfor
                        </div>
                    </div>

                    <div>
                        <label for="comment" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Komentar / Saran Wisata (Maks. 1000 karakter)</label>
                        <textarea id="comment" name="comment" rows="3" maxlength="1000"
                            class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden bg-white dark:bg-slate-900"
                            placeholder="Bagikan tips menarik, waktu terbaik berkunjung, atau pengalaman Anda di sini...">{{ old('comment', $userReview->comment ?? '') }}</textarea>
                    </div>

                    <button type="submit" class="max-sm:w-full px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition">
                        {{ $userReview ? 'Simpan Perubahan Ulasan' : 'Kirim Ulasan Saya' }}
                    </button>
                </form>
            </div>
        @else
            <div class="p-3 sm:p-6 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-100 dark:border-slate-700 text-center space-y-2">
                <p class="text-xs font-bold text-slate-700 dark:text-slate-200">Ingin memberikan ulasan & rating?</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Silakan masuk ke akun Tripin Anda terlebih dahulu.</p>
                <div class="pt-2">
                    <a href="{{ route('login') }}" class="inline-block px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition">
                        Masuk untuk Mengulas
                    </a>
                </div>
            </div>
        @endauth

        <!-- Reviews List -->
        <div class="space-y-4 pt-2">
            @forelse($destination->reviews as $rev)
                <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-slate-900/50 border border-slate-100 dark:border-slate-700 shadow-2xs space-y-2.5">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="shrink-0 w-8 h-8 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 flex items-center justify-center text-xs font-bold">
                                {{ strtoupper(substr($rev->user->name, 0, 1)) }}
                            </div>
                            <div>
                                <h4 class="text-xs font-bold text-slate-800 dark:text-slate-100">{{ $rev->user->name }}</h4>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $rev->created_at->diffForHumans() }}</p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-1 text-amber-400 text-xs">
                            @for($i = 1; $i <= $rev->rating; $i++)
                                <span>★</span>
                            @endfor
                            <span class="text-slate-600 dark:text-slate-300 text-xs font-bold ml-1">{{ $rev->rating }}.0</span>
                        </div>
                    </div>

                    @if($rev->comment)
                        <p class="text-sm sm:text-xs text-slate-600 dark:text-slate-300 leading-relaxed sm:pl-11">
                            {{ $rev->comment }}
                        </p>
                    @endif
                </div>
            @empty
                <p class="text-xs text-slate-400 dark:text-slate-500 text-center py-6">Belum ada ulasan untuk destinasi ini. Jadilah yang pertama memberikan ulasan!</p>
            @endforelse
        </div>
    </div>
</div>

<!-- Modal Tambah ke Itinerary -->
@auth
<dialog id="itineraryModal" onclose="this.querySelector('[role=alert]')?.replaceChildren()" aria-labelledby="itineraryModalTitle" class="trip-dialog bg-white dark:bg-slate-800 text-inherit rounded-t-3xl sm:rounded-3xl shadow-2xl">
    <div class="p-5 sm:p-8 space-y-5">
        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-700">
            <h3 id="itineraryModalTitle" class="font-extrabold text-slate-900 dark:text-white text-base">Tambah ke Rencana Perjalanan</h3>
            <button type="button" onclick="document.getElementById('itineraryModal').close()" aria-label="Tutup" class="flex shrink-0 items-center justify-center rounded-xl text-slate-500 hover:text-slate-600 dark:text-slate-400 dark:hover:text-slate-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        @if($userItineraries->count() > 0)
            <form id="addToItineraryForm" onsubmit="submitAddToItinerary(event)" class="space-y-4">
                <p id="itineraryError" class="text-sm text-rose-600 dark:text-rose-300 empty:hidden" role="alert"></p>
                <div>
                    <label for="selectItinerary" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Pilih Itinerary</label>
                    <select id="selectItinerary" required class="w-full">
                        @foreach($userItineraries as $itn)
                            <option value="{{ $itn->id }}">{{ $itn->title }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="inputDay" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Hari ke-</label>
                    <input type="number" id="inputDay" value="1" min="1" max="30" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label for="inputNotes" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Catatan Khusus (Opsional)</label>
                    <textarea id="inputNotes" rows="2" placeholder="Contoh: Beli tiket sebelum jam 10..." class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2 sm:gap-3">
                    <button type="button" onclick="document.getElementById('itineraryModal').close()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700">
                        Batal
                    </button>
                    <button type="submit" class="max-sm:flex-1 px-3 sm:px-5 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs">
                        Tambahkan Sekarang
                    </button>
                </div>
            </form>
        @else
            <div class="text-center py-4 space-y-3">
                <p class="text-xs text-slate-500 dark:text-slate-400">Anda belum memiliki rencana perjalanan aktif.</p>
                <a href="{{ route('itineraries.index') }}" class="inline-block px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700">
                    + Buat Rencana Perjalanan Baru
                </a>
            </div>
        @endif
    </div>
</dialog>
@endauth

@push('scripts')
<script>
let detailMapController = null;

// GALERI MULTI-FOTO: ganti foto besar saat thumbnail diklik
function setGalleryImage(btn) {
    const src = btn.getAttribute('data-src');
    const main = document.getElementById('galleryMain');
    if (main && src) main.src = src;

    const thumbs = document.querySelectorAll('[data-gallery-thumb]');
    thumbs.forEach((b) => {
        const active = b === btn;
        b.setAttribute('aria-pressed', active ? 'true' : 'false');
        b.classList.toggle('border-emerald-500', active);
        b.classList.toggle('ring-2', active);
        b.classList.toggle('ring-emerald-500/25', active);
        b.classList.toggle('border-transparent', !active);
        b.classList.toggle('opacity-80', !active);
    });

    const counter = document.getElementById('galleryCounter');
    const idx = btn.getAttribute('data-index');
    if (counter && idx) {
        counter.textContent = idx + ' / ' + thumbs.length;
    }
}

function focusNearbyMarker(slug) {
    if (detailMapController && typeof detailMapController.focusNearby === 'function') {
        detailMapController.focusNearby(slug);
    }
}

function setDestinationForecastRange(days) {
    const rows = document.querySelectorAll('[data-forecast-day-index]');
    const heading = document.getElementById('forecastDaysHeading');
    const maxVisible = Math.min(days, rows.length);

    rows.forEach((row) => {
        const idx = parseInt(row.getAttribute('data-forecast-day-index'), 10);
        row.classList.toggle('hidden', idx >= days);
    });

    if (heading && maxVisible > 0) {
        heading.textContent = `Prakiraan ${maxVisible} Hari`;
    }

    document.querySelectorAll('[data-forecast-range]').forEach((btn) => {
        const isActive = parseInt(btn.getAttribute('data-forecast-range'), 10) === days;
        btn.classList.toggle('bg-white', isActive);
        btn.classList.toggle('dark:bg-slate-700', isActive);
        btn.classList.toggle('text-slate-900', isActive);
        btn.classList.toggle('dark:text-white', isActive);
        btn.classList.toggle('shadow-2xs', isActive);
        btn.classList.toggle('text-slate-600', !isActive);
        btn.classList.toggle('dark:text-slate-400', !isActive);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const origin = @json($originMapPoint);
    const nearbyRadiusKm = @json((float) $nearbyRadiusKm);
    const nearbyPlaces = @json($nearbyMapPoints);
    const basemaps = @json($basemaps);
    const defaultBasemap = @json($defaultBasemap);

    if (window.TripinMap && typeof window.TripinMap.initDestinationDetailMap === 'function') {
        detailMapController = window.TripinMap.initDestinationDetailMap({
            mapId: 'map',
            fallbackId: 'map-fallback',
            warningId: 'map-tile-warning',
            origin,
            nearbyRadiusKm,
            nearbyPlaces,
            basemaps,
            defaultBasemap,
        });
    } else {
        document.getElementById('map')?.classList.add('hidden');
        document.getElementById('map-fallback')?.classList.remove('hidden');
    }
});

function toggleFavorite(button, slug) {
    fetch(`/destinations/${slug}/favorite`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(res => {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
    })
    .then(data => {
        const svg = button.querySelector('svg');
        const span = button.querySelector('span');
        if (data.favorited) {
            svg.classList.add('fill-rose-500', 'text-rose-500');
            svg.classList.remove('text-slate-400');
            if (span) span.textContent = 'Tersimpan';
        } else {
            svg.classList.remove('fill-rose-500', 'text-rose-500');
            svg.classList.add('text-slate-400');
            if (span) span.textContent = 'Favorit';
        }
    })
    .catch(err => console.error(err));
}

function submitAddToItinerary(event) {
    const errorMessage = document.getElementById('itineraryError');
    errorMessage.textContent = '';
    event.preventDefault();
    const itineraryId = document.getElementById('selectItinerary').value;
    const day = document.getElementById('inputDay').value;
    const notes = document.getElementById('inputNotes').value;

    fetch(`/itineraries/${itineraryId}/items`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            destination_id: {{ $destination->id }},
            day_number: parseInt(day, 10),
            notes: notes
        })
    })
    .then(res => {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
    })
    .then(data => {
        if (data.status !== 'success') throw new Error(data.message || 'Gagal menambahkan destinasi.');
        document.getElementById('itineraryModal').close();
        showToastNotification('Destinasi berhasil ditambahkan ke rencana perjalanan!', `/itineraries/${encodeURIComponent(itineraryId)}`);
    })
    .catch(err => {
        errorMessage.textContent = 'Destinasi gagal ditambahkan. Silakan coba lagi.';
        errorMessage.scrollIntoView({ block: 'nearest' });
        console.error(err);
    });
}

let toastNotificationTimer = null;

function showToastNotification(message, targetUrl) {
    const esc = (window.TripinMap && typeof window.TripinMap.escapeHtml === 'function')
        ? window.TripinMap.escapeHtml
        : (v) => String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

    let toast = document.getElementById('toastNotification');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toastNotification';
        toast.className = 'fixed bottom-[calc(var(--nav-height)+1rem)] inset-x-4 lg:bottom-6 lg:left-auto lg:right-6 z-50 bg-slate-900 text-white p-4 rounded-2xl shadow-xl flex items-center gap-3 border border-slate-700 transition-all transform translate-y-0';
        document.body.appendChild(toast);
    }
    toast.innerHTML = `
        <span class="text-emerald-400 text-lg">✓</span>
        <div class="text-xs">
            <p class="font-bold text-white">${esc(message)}</p>
            ${targetUrl ? `<a href="${esc(targetUrl)}" class="text-emerald-400 hover:underline font-semibold mt-0.5 inline-block">Buka Itinerary Sekarang →</a>` : ''}
        </div>
        <button type="button" aria-label="Tutup" onclick="this.parentElement.remove()" class="size-11 shrink-0 text-slate-400 hover:text-white text-xl">&times;</button>
    `;
    clearTimeout(toastNotificationTimer);
    toastNotificationTimer = setTimeout(() => {
        document.getElementById('toastNotification')?.remove();
    }, 6000);
}

document.addEventListener('DOMContentLoaded', function() {
    if (window.TomSelect && document.getElementById('selectItinerary')) {
        new TomSelect('#selectItinerary', {
            create: false,
            controlInput: false,
            placeholder: '-- Pilih Rencana Perjalanan --'
        });
    }

    @if($aiEnabled && $destination->reviews->filter(fn ($r) => filled($r->comment))->count() >= 2)
    (function () {
        const card = document.getElementById('aiReviewSummaryCard');
        const loader = document.getElementById('aiReviewSummaryLoader');
        const statusEl = document.getElementById('aiReviewSummaryStatus');
        const headlineEl = document.getElementById('aiReviewSummaryHeadline');
        const colsEl = document.getElementById('aiReviewSummaryColumns');
        const prosEl = document.getElementById('aiReviewPros');
        const consEl = document.getElementById('aiReviewCons');
        const tipsEl = document.getElementById('aiReviewTips');
        if (!card) return;

        function fillList(ul, items, fallback) {
            ul.innerHTML = '';
            const list = Array.isArray(items) && items.length ? items : [fallback];
            list.forEach(function (text) {
                const li = document.createElement('li');
                li.textContent = text;
                ul.appendChild(li);
            });
        }

        fetch('{{ route('ai.destinations.review-summary', $destination) }}', { headers: { 'Accept': 'application/json' } })
            .then(function (res) { return res.json().then(function (body) { return { ok: res.ok, body: body }; }); })
            .then(function (res) {
                if (loader) loader.classList.add('hidden');
                statusEl.classList.remove('hidden');

                if (!res.ok || res.body.status !== 'success' || !res.body.data || !res.body.data.available) {
                    statusEl.textContent = (res.body && res.body.message) ? res.body.message : 'Ringkasan ulasan belum tersedia saat ini.';
                    return;
                }

                const data = res.body.data;
                statusEl.textContent = 'Dirangkum dari ' + data.review_count + ' ulasan' + (data.cached ? ' (cache)' : '');
                headlineEl.textContent = data.headline;
                headlineEl.classList.remove('hidden');
                fillList(prosEl, data.pros, 'Pengunjung umumnya puas dengan destinasi ini.');
                fillList(consEl, data.cons, 'Tidak ada keluhan utama yang menonjol.');
                fillList(tipsEl, data.tips, 'Datang lebih pagi untuk pengalaman terbaik.');
                colsEl.classList.remove('hidden');
            })
            .catch(function () {
                if (loader) loader.classList.add('hidden');
                statusEl.classList.remove('hidden');
                statusEl.textContent = 'Ringkasan ulasan sementara tidak tersedia.';
            });
    })();
    @endif
});
</script>
@endpush
@endsection