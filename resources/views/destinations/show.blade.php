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
            <!-- Image / Media (GALERI MULTI-FOTO + PEXELS LAZY GALLERY) -->
            @php
                $gallery = collect($destination->galleryUrls());
                $usePexelsGallery = $gallery->isEmpty() && $pexelsEnabled;
            @endphp
            <div
                class="lg:col-span-6 flex flex-col bg-slate-100 dark:bg-slate-700 lg:min-h-[420px] lg:border-r lg:border-slate-100 dark:lg:border-slate-700"
                @if($usePexelsGallery)
                    data-pexels-gallery
                    data-pexels-gallery-url="{{ route('pexels.destination-gallery', ['destination' => $destination, 'limit' => 4]) }}"
                    data-destination-name="{{ $destination->name }}"
                @endif
            >
                <div class="relative h-56 sm:h-[320px] lg:h-auto lg:flex-1 overflow-hidden">
                    @if($gallery->isNotEmpty())
                        <img id="galleryMain" src="{{ $gallery[0] }}" alt="{{ $destination->name }}" class="absolute inset-0 w-full h-full object-cover">
                    @elseif($usePexelsGallery)
                        <div data-pexels-gallery-loader class="pexels-loading-layer absolute inset-0 z-10 flex flex-col items-center justify-center gap-2.5 pointer-events-none transition-opacity duration-500" role="status" aria-label="Memuat galeri foto {{ $destination->name }}">
                            <span class="pexels-loader-spinner size-8"></span>
                            <span class="px-3 py-1 rounded-full text-xs font-bold text-slate-600 dark:text-slate-200 bg-white/85 dark:bg-slate-900/80 backdrop-blur-xs shadow-xs">
                                Memuat galeri foto wisata...
                            </span>
                        </div>
                        <img id="galleryMain" alt="{{ $destination->name }}" decoding="async" class="hidden absolute inset-0 w-full h-full object-cover opacity-0 scale-[1.03] transition-all duration-700 ease-out">
                        <div data-pexels-gallery-fallback class="hidden absolute inset-0 bg-gradient-to-br from-emerald-600/30 via-teal-700/20 to-slate-900/40 flex items-center justify-center">
                            <span class="text-7xl">
                                @if($destination->category === 'pantai') 🏖️
                                @elseif($destination->category === 'gunung') ⛰️
                                @elseif($destination->category === 'budaya') 🏛️
                                @elseif($destination->category === 'kuliner') 🍲
                                @else 🌴
                                @endif
                            </span>
                        </div>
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

                    <div class="absolute top-4 left-4 z-10">
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/95 dark:bg-slate-900/85 backdrop-blur-md text-slate-800 dark:text-slate-100 shadow-xs uppercase tracking-wider">
                            {{ $destination->category }}
                        </span>
                    </div>

                    <span id="galleryCredit" class="hidden absolute bottom-3 left-3 z-10 max-w-[65%] truncate px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-950/65 text-white/95 backdrop-blur-md"></span>

                    @if($gallery->count() > 1)
                        <div class="absolute bottom-3 right-3 z-10">
                            <span id="galleryCounter" class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-900/75 text-white backdrop-blur-md tabular-nums">
                                1 / {{ $gallery->count() }}
                            </span>
                        </div>
                    @elseif($usePexelsGallery)
                        <div class="hidden absolute bottom-3 right-3 z-10">
                            <span id="galleryCounter" class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-900/75 text-white backdrop-blur-md tabular-nums"></span>
                        </div>
                    @endif
                </div>

                @if($gallery->count() > 1)
                    <div class="flex gap-2.5 overflow-x-auto px-4 py-3 sm:px-6 lg:px-5 bg-slate-50/90 dark:bg-slate-900/50 border-t border-b lg:border-b-0 border-slate-100 dark:border-slate-700" role="group" aria-label="Galeri foto">
                        @foreach($gallery as $i => $src)
                            <button type="button" data-gallery-thumb data-src="{{ $src }}" data-index="{{ $i + 1 }}" onclick="setGalleryImage(this)" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}"
                                class="shrink-0 size-14 sm:size-16 rounded-xl overflow-hidden border-2 cursor-pointer {{ $i === 0 ? 'border-emerald-500 ring-2 ring-emerald-500/25' : 'border-transparent opacity-80 hover:opacity-100' }} hover:border-emerald-400 transition">
                                <img src="{{ $src }}" alt="Foto {{ $i + 1 }} {{ $destination->name }}" loading="lazy" class="w-full h-full object-cover">
                            </button>
                        @endforeach
                    </div>
                @elseif($usePexelsGallery)
                    <div data-pexels-gallery-thumbs class="hidden flex gap-2.5 overflow-x-auto px-4 py-3 sm:px-6 lg:px-5 bg-slate-50/90 dark:bg-slate-900/50 border-t border-b lg:border-b-0 border-slate-100 dark:border-slate-700" role="group" aria-label="Galeri foto"></div>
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
                                aria-pressed="{{ $isFavorited ? 'true' : 'false' }}"
                                class="inline-flex shrink-0 items-center gap-1.5 px-3.5 py-1.5 rounded-full border text-xs font-bold transition shadow-2xs cursor-pointer {{ $isFavorited ? 'border-rose-200 dark:border-rose-500/40 bg-rose-50/70 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300' : 'border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-rose-300 dark:hover:border-rose-500/50 hover:text-rose-600 dark:hover:text-rose-400 bg-white dark:bg-slate-900' }}">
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
                        <span class="text-xs text-slate-500 dark:text-slate-400">({{ $totalReviewsCount }} ulasan)</span>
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
                            <button type="button" data-compact-btn data-forecast-range="3" onclick="setDestinationForecastRange(3)"
                                class="forecast-range-btn px-2 py-1 rounded-md text-[10px] font-bold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition cursor-pointer">
                                3 Hari
                            </button>
                            <button type="button" data-compact-btn data-forecast-range="{{ $totalForecastDays }}" onclick="setDestinationForecastRange({{ $totalForecastDays }})"
                                class="forecast-range-btn px-2 py-1 rounded-md text-[10px] font-bold bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-2xs transition cursor-pointer">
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
                        $nearbyImage = $nearbyDest->primaryImageUrl();
                        $nearbyRating = round((float) ($nearbyDest->reviews_avg_rating ?? 0), 1);
                    @endphp
                    <article class="group rounded-2xl border border-slate-200/80 dark:border-slate-700 bg-slate-50/40 dark:bg-slate-900/50 hover:bg-white dark:hover:bg-slate-900/80 hover:border-emerald-300 dark:hover:border-emerald-500/50 hover:shadow-md transition overflow-hidden flex flex-col">
                        <a href="{{ route('destinations.show', $nearbyDest) }}" class="block overflow-hidden">
                            <x-pexels-image
                                :src="$nearbyImage"
                                :query="$nearbyDest->name"
                                :category="$nearbyDest->category"
                                :location="$nearbyDest->location_name"
                                :alt="$nearbyDest->name"
                                :seed="'nearby-dest-' . $nearbyDest->slug"
                                size="medium"
                                :show-credit="false"
                                class="h-32"
                                img-class="group-hover:scale-105"
                            >
                                <span class="absolute top-2.5 left-2.5 z-10 px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/95 dark:bg-slate-900/85 text-slate-700 dark:text-slate-200 shadow-2xs uppercase tracking-wider">
                                    {{ $nearbyDest->category }}
                                </span>
                                <span class="absolute bottom-2.5 right-2.5 z-10 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-600 text-white shadow-xs">
                                    {{ number_format($entry['distance_km'], 1) }} km
                                </span>
                            </x-pexels-image>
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
    <div id="reviews" class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-4 sm:p-8 space-y-6 sm:space-y-8 scroll-mt-24">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 pb-6 border-b border-slate-100 dark:border-slate-700">
            <div class="space-y-2">
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">Ulasan &amp; Pengalaman Wisatawan</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Transparansi penilaian, foto dokumentasi asli, dan apresiasi komunitas Tripin</p>

                <div class="pt-2 flex flex-wrap items-center gap-3">
                    @auth
                        <button type="button" onclick="openReviewModal()"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm shadow-emerald-600/20 transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                            <span>{{ $userReview ? 'Perbarui Ulasan Anda' : 'Tulis Ulasan & Unggah Foto' }}</span>
                        </button>
                    @else
                        <a href="{{ route('login') }}"
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition">
                            <span>Masuk untuk Mengulas</span>
                        </a>
                    @endauth
                </div>
            </div>

            <!-- Overall Rating & Distribution Bars -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-5 bg-slate-50 dark:bg-slate-900/60 p-4 rounded-2xl border border-slate-100 dark:border-slate-700 lg:min-w-[380px]">
                <div class="flex sm:flex-col items-center sm:items-center gap-3 sm:gap-1 shrink-0 sm:pr-5 sm:border-r border-slate-200 dark:border-slate-700">
                    <span class="text-4xl font-black text-slate-900 dark:text-white tabular-nums leading-none">{{ number_format($destination->average_rating, 1) }}</span>
                    <div>
                        <div class="flex text-amber-400 text-sm">
                            @for($i = 1; $i <= 5; $i++)
                                <span class="{{ $i <= round($destination->average_rating) ? 'text-amber-400' : 'text-slate-300 dark:text-slate-600' }}">★</span>
                            @endfor
                        </div>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 sm:text-center mt-0.5">{{ $totalReviewsCount }} ulasan</p>
                    </div>
                </div>

                <div class="flex-1 space-y-1.5 min-w-[200px]">
                    @foreach($ratingBreakdown as $star => $info)
                        @php
                            $isStarActive = $activeRatingFilter === $star;
                            $barUrl = route('destinations.show', array_filter([
                                'destination' => $destination,
                                'rating' => $isStarActive ? null : $star,
                                'sort' => $activeSort !== 'latest' ? $activeSort : null,
                            ])) . '#reviews';
                        @endphp
                        <a href="{{ $barUrl }}" class="group flex items-center gap-2 text-[11px] font-semibold transition {{ $isStarActive ? 'text-amber-600 dark:text-amber-400' : 'text-slate-600 dark:text-slate-300 hover:text-amber-600 dark:hover:text-amber-400' }}">
                            <span class="w-8 shrink-0 text-right tabular-nums">{{ $star }} ★</span>
                            <div class="flex-1 h-2 rounded-full bg-slate-200/80 dark:bg-slate-700 overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-300 {{ $isStarActive ? 'bg-amber-500' : 'bg-amber-400 group-hover:bg-amber-500' }}" style="width: {{ $info['percent'] }}%"></div>
                            </div>
                            <span class="w-7 shrink-0 text-right text-slate-500 dark:text-slate-400 tabular-nums">{{ $info['count'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        @if($aiEnabled && $commentedReviewsCount >= 2)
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

        <!-- Filter & Sorting Bar -->
        @if($totalReviewsCount > 0)
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 p-3 sm:p-4 rounded-2xl bg-slate-50/80 dark:bg-slate-900/50 border border-slate-200/70 dark:border-slate-700">
                <!-- Filter Bintang -->
                <div class="flex flex-wrap items-center gap-1.5" role="navigation" aria-label="Filter ulasan berdasarkan bintang">
                    @php
                        $allFilterUrl = route('destinations.show', array_filter([
                            'destination' => $destination,
                            'sort' => $activeSort !== 'latest' ? $activeSort : null,
                        ])) . '#reviews';
                    @endphp
                    <a href="{{ $allFilterUrl }}"
                        aria-current="{{ $activeRatingFilter === null ? 'true' : 'false' }}"
                        class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold transition {{ $activeRatingFilter === null ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-amber-400' }}">
                        Semua ({{ $totalReviewsCount }})
                    </a>
                    @for($star = 5; $star >= 1; $star--)
                        @php
                            $starActive = $activeRatingFilter === $star;
                            $starUrl = route('destinations.show', array_filter([
                                'destination' => $destination,
                                'rating' => $star,
                                'sort' => $activeSort !== 'latest' ? $activeSort : null,
                            ])) . '#reviews';
                        @endphp
                        <a href="{{ $starUrl }}"
                            aria-current="{{ $starActive ? 'true' : 'false' }}"
                            class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl text-xs font-bold transition {{ $starActive ? 'bg-amber-500 text-white shadow-2xs' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 hover:border-amber-400' }}">
                            <span>{{ $star }}</span>
                            <span class="{{ $starActive ? 'text-white' : 'text-amber-400' }}">★</span>
                            <span class="opacity-75">({{ $ratingBreakdown[$star]['count'] }})</span>
                        </a>
                    @endfor
                </div>

                <!-- Urutkan -->
                <form action="{{ route('destinations.show', $destination) }}#reviews" method="GET" class="flex items-center gap-2 shrink-0">
                    @if($activeRatingFilter !== null)
                        <input type="hidden" name="rating" value="{{ $activeRatingFilter }}">
                    @endif
                    <label for="reviewSortSelect" class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider shrink-0">Urutkan:</label>
                    <select id="reviewSortSelect" name="sort" onchange="this.form.submit()"
                        class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-bold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-emerald-500 outline-hidden cursor-pointer">
                        <option value="latest" {{ $activeSort === 'latest' ? 'selected' : '' }}>Terbaru</option>
                        <option value="helpful" {{ $activeSort === 'helpful' ? 'selected' : '' }}>Paling Bermanfaat</option>
                    </select>
                </form>
            </div>
        @endif

        <!-- Reviews List -->
        <div class="space-y-4">
            @forelse($reviews as $rev)
                @php
                    $isOwnReview = Auth::check() && $rev->user_id === Auth::id();
                    $hasVoted = in_array($rev->id, $userVotedReviewIds, true);
                    $helpfulCount = (int) ($rev->votes_count ?? 0);
                    $photoUrls = $rev->photos->map(fn ($photo) => $photo->url)->values()->all();
                @endphp
                <article id="review-{{ $rev->id }}" class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-slate-900/50 border border-slate-200/70 dark:border-slate-700 shadow-2xs space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            @if($rev->user && $rev->user->avatarUrl())
                                <img src="{{ $rev->user->avatarUrl() }}" alt="{{ $rev->user->name }}" referrerpolicy="no-referrer"
                                    class="shrink-0 w-9 h-9 rounded-full object-cover border border-slate-200 dark:border-slate-700">
                            @else
                                <div class="shrink-0 w-9 h-9 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 flex items-center justify-center text-xs font-bold">
                                    {{ mb_strtoupper(mb_substr($rev->user?->name ?? 'A', 0, 1)) }}
                                </div>
                            @endif
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h4 class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 truncate">{{ $rev->user?->name ?? 'Wisatawan' }}</h4>
                                    @if($isOwnReview)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">
                                            Ulasan Anda
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $rev->created_at->diffForHumans() }}</p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-0.5 text-amber-400 text-xs sm:text-sm">
                            @for($i = 1; $i <= 5; $i++)
                                <span class="{{ $i <= $rev->rating ? 'text-amber-400' : 'text-slate-200 dark:text-slate-700' }}">★</span>
                            @endfor
                            <span class="text-slate-700 dark:text-slate-200 text-xs font-bold ml-1.5 tabular-nums">{{ $rev->rating }}.0</span>
                        </div>
                    </div>

                    @if($rev->comment)
                        <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed sm:pl-12">
                            {{ $rev->comment }}
                        </p>
                    @endif

                    @if($rev->photos->isNotEmpty())
                        <div class="sm:pl-12 flex flex-wrap gap-2.5 pt-1">
                            @foreach($rev->photos as $photoIndex => $photo)
                                <button type="button"
                                    data-lightbox-photos="{{ json_encode($photoUrls) }}"
                                    data-lightbox-index="{{ $photoIndex }}"
                                    data-lightbox-author="{{ $rev->user?->name ?? 'Wisatawan' }}"
                                    onclick="openReviewLightbox(this)"
                                    class="group relative w-20 h-20 sm:w-24 sm:h-24 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-800 focus:outline-hidden focus:ring-2 focus:ring-emerald-500 cursor-pointer"
                                    aria-label="Lihat foto ulasan {{ $photoIndex + 1 }} dari {{ $rev->user?->name ?? 'Wisatawan' }}">
                                    <img src="{{ $photo->url }}" alt="Foto ulasan {{ $destination->name }}" loading="lazy"
                                        class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div class="sm:pl-12 pt-2 border-t border-slate-100 dark:border-slate-800 flex items-center justify-between gap-2 flex-wrap">
                        @auth
                            @if($isOwnReview)
                                <div class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-500 dark:text-slate-400">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5"/></svg>
                                    <span class="tabular-nums">{{ $helpfulCount }} orang merasa ulasan Anda membantu</span>
                                </div>
                                <button type="button" onclick="openReviewModal()" class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 hover:underline cursor-pointer">
                                    Edit ulasan
                                </button>
                            @else
                                <button type="button"
                                    data-helpful-url="{{ route('reviews.helpful', $rev) }}"
                                    aria-pressed="{{ $hasVoted ? 'true' : 'false' }}"
                                    onclick="toggleHelpfulVote(this)"
                                    class="helpful-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold transition cursor-pointer {{ $hasVoted ? 'bg-emerald-50 dark:bg-emerald-500/20 border-emerald-300 dark:border-emerald-500/50 text-emerald-700 dark:text-emerald-300' : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-emerald-300 dark:hover:border-emerald-500/40 hover:text-emerald-700 dark:hover:text-emerald-300' }}">
                                    <svg class="w-4 h-4 transition {{ $hasVoted ? 'fill-emerald-600 dark:fill-emerald-400 text-emerald-600 dark:text-emerald-400' : 'fill-none' }}" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5"/>
                                    </svg>
                                    <span>Membantu</span>
                                    <span class="helpful-count inline-flex items-center justify-center min-w-[1.25rem] px-1.5 py-0.5 rounded-full text-[11px] tabular-nums {{ $hasVoted ? 'bg-emerald-600 text-white' : 'bg-slate-200/80 dark:bg-slate-700 text-slate-700 dark:text-slate-200' }}">{{ $helpfulCount }}</span>
                                </button>
                            @endif
                        @else
                            <a href="{{ route('login') }}"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:border-emerald-300 hover:text-emerald-700 dark:hover:text-emerald-300 text-xs font-bold transition"
                                title="Masuk untuk menandai ulasan membantu">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5"/>
                                </svg>
                                <span>Membantu</span>
                                <span class="inline-flex items-center justify-center min-w-[1.25rem] px-1.5 py-0.5 rounded-full text-[11px] tabular-nums bg-slate-200/80 dark:bg-slate-700 text-slate-700 dark:text-slate-200">{{ $helpfulCount }}</span>
                            </a>
                        @endauth
                    </div>
                </article>
            @empty
                <div class="rounded-2xl bg-slate-50 dark:bg-slate-900/50 border border-dashed border-slate-200 dark:border-slate-700 p-8 text-center space-y-2">
                    @if($activeRatingFilter !== null)
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Belum ada ulasan {{ $activeRatingFilter }} bintang</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Coba pilih filter rating lain untuk melihat pengalaman wisatawan lainnya.</p>
                        <div class="pt-2">
                            <a href="{{ route('destinations.show', $destination) }}#reviews" class="inline-block px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-bold text-emerald-700 dark:text-emerald-400 hover:border-emerald-300 transition">
                                Tampilkan Semua Ulasan
                            </a>
                        </div>
                    @else
                        <p class="text-2xl">💬</p>
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Belum ada ulasan untuk destinasi ini</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Jadilah yang pertama berbagi pengalaman dan foto wisata!</p>
                    @endif
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- Modal Tulis / Edit Ulasan dengan Dropzone Foto -->
@auth
<dialog id="reviewModal" aria-labelledby="reviewModalTitle" style="max-width: min(100%, 36rem);" class="trip-dialog bg-white dark:bg-slate-800 text-inherit rounded-t-3xl sm:rounded-3xl shadow-2xl">
    <div class="p-5 sm:p-7 space-y-5 max-h-[85dvh] overflow-y-auto">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-700">
            <div>
                <h3 id="reviewModalTitle" class="font-extrabold text-slate-900 dark:text-white text-base">
                    {{ $userReview ? 'Perbarui Ulasan Anda' : 'Tulis Ulasan Wisata' }}
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $destination->name }}</p>
            </div>
            <button type="button" onclick="document.getElementById('reviewModal').close()" aria-label="Tutup modal ulasan"
                class="flex shrink-0 items-center justify-center p-1.5 rounded-xl text-slate-500 hover:text-slate-700 hover:bg-slate-100 dark:text-slate-400 dark:hover:text-slate-200 dark:hover:bg-slate-700 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        @if($errors->has('rating') || $errors->has('comment') || $errors->has('photos') || $errors->has('photos.*'))
            <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-500/30 text-xs text-rose-700 dark:text-rose-200 space-y-1">
                @foreach(['rating', 'comment', 'photos'] as $field)
                    @error($field)
                        <p>• {{ $message }}</p>
                    @enderror
                @endforeach
                @foreach($errors->get('photos.*') as $messages)
                    @foreach($messages as $message)
                        <p>• {{ $message }}</p>
                    @endforeach
                @endforeach
            </div>
        @endif

        <form id="reviewForm" action="{{ route('reviews.store', $destination) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @php
                $selectedRating = (int) old('rating', $userReview->rating ?? 5);
                $existingPhotos = $userReview ? $userReview->photos : collect();
            @endphp

            <!-- Rating Picker -->
            <div class="space-y-2">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Pilih Rating Bintang</label>
                <div class="grid grid-cols-5 gap-1.5 sm:gap-2">
                    @php
                        $ratingLabels = [1 => 'Kurang', 2 => 'Cukup', 3 => 'Baik', 4 => 'Bagus', 5 => 'Luar Biasa'];
                    @endphp
                    @for($i = 1; $i <= 5; $i++)
                        <label class="cursor-pointer flex flex-col items-center justify-center min-h-12 gap-0.5 px-2 py-2 rounded-xl has-checked:border-amber-400 has-checked:bg-amber-50 dark:has-checked:bg-amber-500/20 focus-within:ring-2 focus-within:ring-amber-400 border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/60 hover:border-amber-400 transition">
                            <input type="radio" name="rating" value="{{ $i }}" {{ $selectedRating === $i ? 'checked' : '' }} class="sr-only">
                            <span class="text-sm font-black text-amber-500">{{ $i }} ★</span>
                            <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">{{ $ratingLabels[$i] }}</span>
                        </label>
                    @endfor
                </div>
            </div>

            <!-- Comment -->
            <div class="space-y-1.5">
                <div class="flex items-center justify-between">
                    <label for="reviewComment" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Komentar / Saran Wisata</label>
                    <span id="reviewCommentCounter" class="text-[11px] font-semibold text-slate-400 dark:text-slate-500 tabular-nums">{{ mb_strlen(old('comment', $userReview->comment ?? '')) }} / 1000</span>
                </div>
                <textarea id="reviewComment" name="comment" rows="3" maxlength="1000"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden bg-white dark:bg-slate-900"
                    placeholder="Bagikan pengalaman, spot foto terbaik, tips waktu kunjungan, atau fasilitas di sini...">{{ old('comment', $userReview->comment ?? '') }}</textarea>
            </div>

            <!-- Existing Photos (saat edit ulasan) -->
            @if($existingPhotos->isNotEmpty())
                <div class="space-y-2">
                    <p class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Foto Tersimpan</p>
                    <div id="existingReviewPhotos" class="grid grid-cols-3 gap-2.5">
                        @foreach($existingPhotos as $photo)
                            <div class="relative rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-slate-100 dark:bg-slate-900 aspect-square" data-existing-photo-id="{{ $photo->id }}">
                                <img src="{{ $photo->url }}" alt="Foto ulasan tersimpan" class="w-full h-full object-cover transition">
                                <button type="button" data-compact-btn onclick="toggleRemoveExistingPhoto({{ $photo->id }}, this)"
                                    class="absolute top-1.5 right-1.5 px-2 py-1 rounded-lg text-[10px] font-bold bg-rose-600/90 hover:bg-rose-700 text-white shadow-sm transition cursor-pointer">
                                    Hapus
                                </button>
                                <span class="removed-label hidden absolute inset-0 bg-slate-900/65 text-white text-[10px] font-bold flex items-center justify-center pointer-events-none">
                                    Akan dihapus
                                </span>
                            </div>
                        @endforeach
                    </div>
                    <div id="removePhotoInputs"></div>
                </div>
            @endif

            <!-- Dropzone Upload Foto Baru -->
            <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <label for="reviewPhotosInput" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
                        Foto Dokumentasi (Opsional, 1–3 Foto)
                    </label>
                    <span id="reviewPhotoQuota" class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400 tabular-nums">
                        {{ $existingPhotos->count() }} / 3 foto
                    </span>
                </div>

                <div id="reviewDropzone"
                    tabindex="0"
                    role="button"
                    aria-controls="reviewPhotosInput"
                    class="relative flex flex-col items-center justify-center gap-2 p-5 rounded-2xl border-2 border-dashed border-slate-300 dark:border-slate-600 bg-slate-50/70 dark:bg-slate-900/50 hover:border-emerald-400 dark:hover:border-emerald-500 transition cursor-pointer text-center">
                    <input type="file" id="reviewPhotosInput" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple class="sr-only">
                    <div class="w-10 h-10 rounded-xl bg-emerald-100 dark:bg-emerald-500/20 text-emerald-600 dark:text-emerald-300 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    </div>
                    <div class="space-y-0.5">
                        <p class="text-xs font-bold text-slate-700 dark:text-slate-200">Klik atau seret &amp; lepas foto ke sini</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">JPG, JPEG, PNG, atau WEBP • Maks. 2MB per foto</p>
                    </div>
                </div>

                <p id="reviewPhotoError" class="hidden text-xs font-semibold text-rose-600 dark:text-rose-400" role="alert"></p>

                <!-- Thumbnail Preview Foto Baru -->
                <div id="reviewPhotoPreviewGrid" class="hidden grid grid-cols-3 gap-2.5 pt-1"></div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-end gap-2 sm:gap-3">
                <button type="button" onclick="document.getElementById('reviewModal').close()" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" class="max-sm:flex-1 px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition cursor-pointer">
                    {{ $userReview ? 'Simpan Perubahan' : 'Kirim Ulasan' }}
                </button>
            </div>
        </form>
    </div>
</dialog>
@endauth

<!-- Lightbox Foto Ulasan -->
<dialog id="reviewPhotoLightbox" aria-label="Pratinjau foto ulasan" class="bg-transparent p-0 backdrop:bg-slate-950/90 max-w-4xl w-[94vw] m-auto outline-hidden">
    <div class="relative flex flex-col items-center gap-3">
        <div class="w-full flex items-center justify-between text-white text-xs font-bold px-1">
            <span id="lightboxCaption">Foto Ulasan</span>
            <button type="button" onclick="document.getElementById('reviewPhotoLightbox').close()" aria-label="Tutup pratinjau"
                class="px-3 py-1.5 rounded-xl bg-white/15 hover:bg-white/25 transition cursor-pointer">
                ✕ Tutup
            </button>
        </div>
        <div class="relative w-full flex items-center justify-center bg-slate-950/60 rounded-2xl overflow-hidden border border-white/10">
            <button type="button" id="lightboxPrev" onclick="stepReviewLightbox(-1)" aria-label="Foto sebelumnya"
                class="hidden absolute left-2 sm:left-3 z-10 w-10 h-10 rounded-full bg-slate-900/75 hover:bg-slate-900 text-white text-lg font-bold flex items-center justify-center transition cursor-pointer">
                ‹
            </button>
            <img id="lightboxImage" src="" alt="Foto ulasan ukuran penuh" class="max-h-[75dvh] w-auto max-w-full object-contain">
            <button type="button" id="lightboxNext" onclick="stepReviewLightbox(1)" aria-label="Foto berikutnya"
                class="hidden absolute right-2 sm:right-3 z-10 w-10 h-10 rounded-full bg-slate-900/75 hover:bg-slate-900 text-white text-lg font-bold flex items-center justify-center transition cursor-pointer">
                ›
            </button>
        </div>
    </div>
</dialog>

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

// GALERI MULTI-FOTO: ganti foto besar saat thumbnail diklik dengan transisi halus
function setGalleryImage(btn) {
    const src = btn.getAttribute('data-src');
    const avgColor = btn.getAttribute('data-avg-color');
    const main = document.getElementById('galleryMain');
    const loader = document.querySelector('[data-pexels-gallery-loader]');

    if (main && src && main.getAttribute('src') !== src) {
        if (avgColor && main.parentElement) {
            main.parentElement.style.backgroundColor = avgColor;
        }
        if (loader) {
            loader.classList.remove('hidden', 'opacity-0');
        }
        main.classList.add('opacity-40');

        const onSwitched = () => {
            main.classList.remove('opacity-0', 'opacity-40', 'hidden');
            main.classList.add('opacity-100');
            if (loader) {
                loader.classList.add('opacity-0');
                setTimeout(() => loader.classList.add('hidden'), 300);
            }
        };

        main.addEventListener('load', onSwitched, { once: true });
        main.addEventListener('error', onSwitched, { once: true });
        main.src = src;
        if (main.complete && main.naturalWidth > 0) {
            onSwitched();
        }
    }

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
    if (button.disabled) return;
    button.disabled = true;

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
        const favorited = Boolean(data.favorited);

        button.setAttribute('aria-pressed', favorited ? 'true' : 'false');
        button.className = 'inline-flex shrink-0 items-center gap-1.5 px-3.5 py-1.5 rounded-full border text-xs font-bold transition shadow-2xs cursor-pointer ' + (
            favorited
                ? 'border-rose-200 dark:border-rose-500/40 bg-rose-50/70 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300'
                : 'border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:border-rose-300 dark:hover:border-rose-500/50 hover:text-rose-600 dark:hover:text-rose-400 bg-white dark:bg-slate-900'
        );

        if (favorited) {
            svg.classList.add('fill-rose-500', 'text-rose-500');
            svg.classList.remove('text-slate-400');
            if (span) span.textContent = 'Tersimpan';
        } else {
            svg.classList.remove('fill-rose-500', 'text-rose-500');
            svg.classList.add('text-slate-400');
            if (span) span.textContent = 'Favorit';
        }

        if (window.showToast && data.message) {
            window.showToast(data.message, 'success', 2500);
        }
    })
    .catch(err => {
        console.error(err);
        if (window.showToast) {
            window.showToast('Gagal memperbarui status favorit. Coba lagi.', 'error');
        }
    })
    .finally(() => {
        button.disabled = false;
    });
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

    @if($aiEnabled && $commentedReviewsCount >= 2)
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

// === Review Modal, Dropzone Upload Preview, Lightbox & Helpful Vote AJAX ===
const MAX_REVIEW_PHOTOS = 3;
const MAX_REVIEW_PHOTO_BYTES = 2 * 1024 * 1024;
const ALLOWED_REVIEW_PHOTO_TYPES = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'];
const ALLOWED_REVIEW_PHOTO_EXTS = ['jpg', 'jpeg', 'png', 'webp'];

let selectedReviewFiles = [];
const markedRemovePhotoIds = new Set();

function openReviewModal() {
    const modal = document.getElementById('reviewModal');
    if (modal && typeof modal.showModal === 'function') {
        modal.showModal();
    }
}

function getKeptExistingPhotoCount() {
    const totalExisting = document.querySelectorAll('[data-existing-photo-id]').length;
    return Math.max(0, totalExisting - markedRemovePhotoIds.size);
}

function updateReviewPhotoQuota() {
    const quotaEl = document.getElementById('reviewPhotoQuota');
    if (!quotaEl) return;
    const total = getKeptExistingPhotoCount() + selectedReviewFiles.length;
    quotaEl.textContent = `${total} / ${MAX_REVIEW_PHOTOS} foto`;
}

function setReviewPhotoError(message) {
    const errorEl = document.getElementById('reviewPhotoError');
    if (!errorEl) return;
    if (!message) {
        errorEl.textContent = '';
        errorEl.classList.add('hidden');
        return;
    }
    errorEl.textContent = message;
    errorEl.classList.remove('hidden');
}

function syncReviewFileInput() {
    const input = document.getElementById('reviewPhotosInput');
    if (!input || typeof DataTransfer === 'undefined') return;
    const dt = new DataTransfer();
    selectedReviewFiles.forEach((file) => dt.items.add(file));
    input.files = dt.files;
}

function renderReviewPhotoPreviews() {
    const grid = document.getElementById('reviewPhotoPreviewGrid');
    if (!grid) return;
    grid.innerHTML = '';

    if (selectedReviewFiles.length === 0) {
        grid.classList.add('hidden');
        updateReviewPhotoQuota();
        return;
    }

    grid.classList.remove('hidden');
    selectedReviewFiles.forEach((file, index) => {
        const card = document.createElement('div');
        card.className = 'relative rounded-xl overflow-hidden border border-emerald-200 dark:border-emerald-500/40 bg-slate-100 dark:bg-slate-900 aspect-square';

        const img = document.createElement('img');
        img.className = 'w-full h-full object-cover';
        img.alt = file.name;
        const objectUrl = URL.createObjectURL(file);
        img.src = objectUrl;
        img.onload = () => URL.revokeObjectURL(objectUrl);

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.dataset.compactBtn = '';
        removeBtn.className = 'absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-slate-900/75 hover:bg-rose-600 text-white text-xs font-bold flex items-center justify-center shadow-sm transition cursor-pointer';
        removeBtn.setAttribute('aria-label', 'Hapus foto ' + file.name);
        removeBtn.textContent = '×';
        removeBtn.addEventListener('click', () => {
            selectedReviewFiles.splice(index, 1);
            syncReviewFileInput();
            setReviewPhotoError('');
            renderReviewPhotoPreviews();
        });

        const caption = document.createElement('div');
        caption.className = 'absolute inset-x-0 bottom-0 px-1.5 py-1 bg-slate-900/60 text-white text-[10px] truncate';
        caption.textContent = (file.size / 1024 / 1024).toFixed(2) + ' MB';

        card.appendChild(img);
        card.appendChild(removeBtn);
        card.appendChild(caption);
        grid.appendChild(card);
    });

    updateReviewPhotoQuota();
}

function addReviewFiles(fileList) {
    setReviewPhotoError('');
    const files = Array.from(fileList || []);
    const errors = [];

    files.forEach((file) => {
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        const isAllowedType = file.type
            ? ALLOWED_REVIEW_PHOTO_TYPES.includes(file.type.toLowerCase())
            : ALLOWED_REVIEW_PHOTO_EXTS.includes(ext);

        if (!isAllowedType) {
            errors.push(`"${file.name}" bukan format JPG, PNG, atau WEBP.`);
            return;
        }
        if (file.size > MAX_REVIEW_PHOTO_BYTES) {
            errors.push(`"${file.name}" melebihi batas ukuran 2MB.`);
            return;
        }
        const total = getKeptExistingPhotoCount() + selectedReviewFiles.length;
        if (total >= MAX_REVIEW_PHOTOS) {
            errors.push(`Maksimal ${MAX_REVIEW_PHOTOS} foto per ulasan.`);
            return;
        }
        selectedReviewFiles.push(file);
    });

    syncReviewFileInput();
    renderReviewPhotoPreviews();

    if (errors.length > 0) {
        setReviewPhotoError(errors[0]);
    }
}

function toggleRemoveExistingPhoto(photoId, button) {
    const card = button.closest('[data-existing-photo-id]');
    const label = card?.querySelector('.removed-label');
    const img = card?.querySelector('img');
    const inputsBox = document.getElementById('removePhotoInputs');

    if (markedRemovePhotoIds.has(photoId)) {
        const totalAfterRestore = getKeptExistingPhotoCount() + 1 + selectedReviewFiles.length;
        if (totalAfterRestore > MAX_REVIEW_PHOTOS) {
            setReviewPhotoError(`Hapus salah satu foto baru terlebih dahulu agar total tidak melebihi ${MAX_REVIEW_PHOTOS} foto.`);
            return;
        }
        markedRemovePhotoIds.delete(photoId);
        label?.classList.add('hidden');
        img?.classList.remove('opacity-40', 'grayscale');
        button.textContent = 'Hapus';
        button.className = 'absolute top-1.5 right-1.5 px-2 py-1 rounded-lg text-[10px] font-bold bg-rose-600/90 hover:bg-rose-700 text-white shadow-sm transition cursor-pointer';
    } else {
        markedRemovePhotoIds.add(photoId);
        label?.classList.remove('hidden');
        img?.classList.add('opacity-40', 'grayscale');
        button.textContent = 'Batal';
        button.className = 'absolute top-1.5 right-1.5 px-2 py-1 rounded-lg text-[10px] font-bold bg-slate-800 hover:bg-slate-700 text-white shadow-sm transition cursor-pointer z-10';
    }

    if (inputsBox) {
        inputsBox.innerHTML = '';
        markedRemovePhotoIds.forEach((id) => {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'remove_photos[]';
            hidden.value = String(id);
            inputsBox.appendChild(hidden);
        });
    }

    setReviewPhotoError('');
    updateReviewPhotoQuota();
}

let lightboxPhotos = [];
let lightboxCurrentIndex = 0;
let lightboxAuthor = '';

function openReviewLightbox(button) {
    try {
        lightboxPhotos = JSON.parse(button.dataset.lightboxPhotos || '[]');
    } catch {
        lightboxPhotos = [];
    }
    if (!lightboxPhotos.length) return;
    lightboxCurrentIndex = parseInt(button.dataset.lightboxIndex || '0', 10) || 0;
    lightboxAuthor = button.dataset.lightboxAuthor || 'Wisatawan';
    updateReviewLightboxView();
    const dialog = document.getElementById('reviewPhotoLightbox');
    if (dialog && typeof dialog.showModal === 'function') {
        dialog.showModal();
    }
}

function stepReviewLightbox(delta) {
    if (lightboxPhotos.length <= 1) return;
    lightboxCurrentIndex = (lightboxCurrentIndex + delta + lightboxPhotos.length) % lightboxPhotos.length;
    updateReviewLightboxView();
}

function updateReviewLightboxView() {
    const img = document.getElementById('lightboxImage');
    const caption = document.getElementById('lightboxCaption');
    const prevBtn = document.getElementById('lightboxPrev');
    const nextBtn = document.getElementById('lightboxNext');
    if (img) img.src = lightboxPhotos[lightboxCurrentIndex];
    if (caption) caption.textContent = `Foto oleh ${lightboxAuthor} (${lightboxCurrentIndex + 1}/${lightboxPhotos.length})`;
    const hasMultiple = lightboxPhotos.length > 1;
    prevBtn?.classList.toggle('hidden', !hasMultiple);
    nextBtn?.classList.toggle('hidden', !hasMultiple);
}

async function toggleHelpfulVote(button) {
    if (button.disabled) return;
    const url = button.dataset.helpfulUrl;
    if (!url) return;

    button.disabled = true;
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok || data.status !== 'success') {
            throw new Error(data.message || 'Gagal memperbarui tanda membantu.');
        }

        const voted = Boolean(data.voted);
        const countEl = button.querySelector('.helpful-count');
        const svgEl = button.querySelector('svg');

        button.setAttribute('aria-pressed', voted ? 'true' : 'false');
        if (countEl) {
            countEl.textContent = String(data.helpful_count);
            countEl.className = 'helpful-count inline-flex items-center justify-center min-w-[1.25rem] px-1.5 py-0.5 rounded-full text-[11px] tabular-nums ' + (
                voted ? 'bg-emerald-600 text-white' : 'bg-slate-200/80 dark:bg-slate-700 text-slate-700 dark:text-slate-200'
            );
        }

        button.className = 'helpful-btn inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border text-xs font-bold transition cursor-pointer ' + (
            voted
                ? 'bg-emerald-50 dark:bg-emerald-500/20 border-emerald-300 dark:border-emerald-500/50 text-emerald-700 dark:text-emerald-300'
                : 'bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-emerald-300 dark:hover:border-emerald-500/40 hover:text-emerald-700 dark:hover:text-emerald-300'
        );

        if (svgEl) {
            svgEl.setAttribute('class', 'w-4 h-4 transition ' + (voted ? 'fill-emerald-600 dark:fill-emerald-400 text-emerald-600 dark:text-emerald-400' : 'fill-none'));
        }

        if (window.showToast && data.message) {
            window.showToast(data.message, 'success', 2500);
        }
    } catch (error) {
        if (window.showToast) {
            window.showToast(error.message || 'Gagal memperbarui tanda membantu.', 'error');
        }
    } finally {
        button.disabled = false;
    }
}

document.addEventListener('DOMContentLoaded', function () {
    const commentInput = document.getElementById('reviewComment');
    const commentCounter = document.getElementById('reviewCommentCounter');
    if (commentInput && commentCounter) {
        commentInput.addEventListener('input', function () {
            commentCounter.textContent = `${commentInput.value.length} / 1000`;
        });
    }

    const dropzone = document.getElementById('reviewDropzone');
    const fileInput = document.getElementById('reviewPhotosInput');
    if (dropzone && fileInput) {
        fileInput.addEventListener('click', (event) => event.stopPropagation());
        dropzone.addEventListener('click', (event) => {
            if (event.target === fileInput) return;
            fileInput.click();
        });
        dropzone.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                fileInput.click();
            }
        });

        fileInput.addEventListener('change', (event) => {
            addReviewFiles(event.target.files);
        });

        ['dragenter', 'dragover'].forEach((evtName) => {
            dropzone.addEventListener(evtName, (event) => {
                event.preventDefault();
                dropzone.classList.add('border-emerald-500', 'bg-emerald-50/70', 'dark:bg-emerald-500/10');
            });
        });

        ['dragleave', 'drop'].forEach((evtName) => {
            dropzone.addEventListener(evtName, (event) => {
                event.preventDefault();
                dropzone.classList.remove('border-emerald-500', 'bg-emerald-50/70', 'dark:bg-emerald-500/10');
            });
        });

        dropzone.addEventListener('drop', (event) => {
            if (event.dataTransfer && event.dataTransfer.files) {
                addReviewFiles(event.dataTransfer.files);
            }
        });
    }

    const reviewModal = document.getElementById('reviewModal');
    if (reviewModal) {
        reviewModal.addEventListener('click', (event) => {
            if (event.target === reviewModal) {
                reviewModal.close();
            }
        });
    }

    const lightbox = document.getElementById('reviewPhotoLightbox');
    if (lightbox) {
        lightbox.addEventListener('click', (event) => {
            if (event.target === lightbox) {
                lightbox.close();
            }
        });
        lightbox.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowLeft') stepReviewLightbox(-1);
            if (event.key === 'ArrowRight') stepReviewLightbox(1);
        });
    }

    @if($errors->has('rating') || $errors->has('comment') || $errors->has('photos') || $errors->has('photos.*'))
        openReviewModal();
    @endif
});
</script>
@endpush
@endsection