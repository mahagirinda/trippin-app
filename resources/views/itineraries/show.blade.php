@extends('layouts.app')

@section('title', 'Builder: ' . $itinerary->title . ' — Tripin')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-3 sm:py-8 flex flex-col gap-4 sm:gap-8 lg:gap-4 lg:py-4 wrap-anywhere">
    <!-- Breadcrumbs -->
    <nav class="flex items-center text-xs font-semibold text-slate-500 dark:text-slate-400 gap-2">
        <a href="{{ route('itineraries.index') }}" class="shrink-0 py-2 sm:py-0 hover:text-emerald-600 dark:hover:text-emerald-400 transition">Rencana Perjalanan</a>
        <span>/</span>
        <span class="text-slate-800 dark:text-slate-200 truncate">{{ $itinerary->title }}</span>
    </nav>

    <!-- Builder Header -->
    <div class="bg-white dark:bg-slate-800 p-4 sm:p-8 lg:px-6 lg:py-4 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4 sm:gap-6">
        <div class="min-w-0 flex flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300">
                    Itinerary Builder
                </span>
                @if($itinerary->start_date)
                    <span class="trip-date-range">
                        {{ $itinerary->start_date->locale('id')->translatedFormat('d M Y') }}
                        @if($itinerary->end_date)
                            – {{ $itinerary->end_date->locale('id')->translatedFormat('d M Y') }}
                        @endif
                    </span>
                @endif
                <span class="hidden lg:inline text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $itinerary->items->count() }} destinasi</span>
            </div>
            <h1 class="text-xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight lg:text-2xl xl:text-3xl">{{ $itinerary->title }}</h1>
            <p class="lg:hidden text-xs text-slate-500 dark:text-slate-400">
                Total {{ $itinerary->items->count() }} destinasi tersusun dalam rencana ini
            </p>
        </div>

        <div class="flex shrink-0 items-center gap-2 sm:gap-2.5">
            <button type="button" onclick="openAddDestinationModal()"
                class="inline-flex max-md:flex-1 items-center justify-center gap-2 px-3 sm:px-5 py-3 rounded-2xl font-bold text-sm text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition transform hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Destinasi</span>
            </button>

            <details id="tripActions" class="relative group">
                <summary class="flex size-11 items-center justify-center rounded-2xl cursor-pointer list-none [&::-webkit-details-marker]:hidden bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 group-open:bg-emerald-100 dark:group-open:bg-emerald-900 transition"
                    aria-label="Aksi perjalanan lainnya" title="Aksi perjalanan lainnya">
                    <svg class="size-6 mx-auto" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/>
                    </svg>
                </summary>
                <div class="absolute right-0 top-full z-30 mt-2 w-56 max-h-[55dvh] overflow-y-auto overscroll-contain p-1.5 rounded-2xl shadow-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-sm font-semibold">
                    @if($itinerary->items->count() >= 2)
                        <form action="{{ route('itineraries.optimize', $itinerary) }}" method="POST">
                            @csrf
                            <button type="submit"
                                class="flex w-full items-center gap-3 px-3 py-3 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 transition"
                                title="Persingkat jarak antardestinasi setiap hari. Titik awal dapat berubah.">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                <span>Optimasi Rute</span>
                            </button>
                        </form>
                    @endif

                    <form action="{{ route('itineraries.clone', $itinerary) }}" method="POST">
                        @csrf
                        <button type="submit"
                            class="flex w-full items-center gap-3 px-3 py-3 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 transition"
                            title="Buat salinan itinerary ini">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            <span>Kloning</span>
                        </button>
                    </form>

                    <a href="{{ route('itineraries.print', $itinerary) }}" target="_blank" rel="noopener"
                        class="flex w-full items-center gap-3 px-3 py-3 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 transition"
                        title="Buka tampilan ringkasan siap cetak">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Cetak Ringkasan</span>
                    </a>

                    <a href="{{ route('itineraries.export-pdf', $itinerary) }}"
                        class="flex w-full items-center gap-3 px-3 py-3 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 transition"
                        title="Unduh ringkasan itinerary dalam format PDF">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        <span>Ekspor PDF</span>
                    </a>

                    <form class="mt-1 pt-1 border-t border-slate-200 dark:border-slate-700" action="{{ route('itineraries.destroy', $itinerary) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus itinerary ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="flex w-full items-center gap-3 px-3 py-3 rounded-xl text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/15 transition" title="Hapus Itinerary">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            <span>Hapus Itinerary</span>
                        </button>
                    </form>
                </div>
            </details>
        </div>
    </div>

    @if(count($dayRoutes) > 0)
        <nav aria-label="Bagian perjalanan" class="grid grid-cols-4 text-center text-xs font-bold text-emerald-700 dark:text-emerald-300 bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 md:hidden [&>a]:py-3.5">
            <a href="#tripDays">Jadwal</a>
            <a href="#tripBudget">Anggaran</a>
            <a href="#itineraryRouteMapSection">Peta</a>
            <a href="#multiDayWeatherSection">Cuaca</a>
        </nav>
    @endif

    @if($aiEnabled && $itinerary->items->isNotEmpty())
        <!-- Trippin Assistant Panel (Evaluasi Jadwal, Cuaca, Budget & Packing List) -->
        <section id="aiTripAssistantSection" class="bg-gradient-to-br from-violet-50/80 via-white to-indigo-50/50 dark:from-violet-950/35 dark:via-slate-800 dark:to-slate-900 rounded-3xl border border-violet-200/80 dark:border-violet-500/30 p-4 sm:p-6 shadow-xs space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="space-y-1">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-violet-100 dark:bg-violet-500/20 text-violet-800 dark:text-violet-300 uppercase tracking-wider">
                        Trippin Assistant
                    </span>
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 dark:text-white">
                        Evaluasi Jadwal, Cuaca, Budget &amp; Packing List
                    </h2>
                    <p id="aiAssistantMeta" class="text-xs text-slate-500 dark:text-slate-400">
                        @if(!empty($aiAnalysis))
                            Terakhir dianalisis: {{ $aiAnalysis['analyzed_at'] ?? '-' }} · Packing list otomatis disertakan saat Cetak &amp; Ekspor PDF.
                        @else
                            Evaluasi kepadatan rute, prakiraan cuaca, anggaran, serta checklist barang bawaan Anda.
                        @endif
                    </p>
                </div>
                <div class="flex items-center gap-2 shrink-0 w-full sm:w-auto">
                    <button type="button" id="aiAnalyzeBtn" data-refresh="{{ !empty($aiAnalysis) ? '1' : '0' }}"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 dark:bg-violet-600 dark:hover:bg-violet-500 text-white text-xs font-bold shadow-sm transition">
                        <span id="aiAnalyzeBtnLabel">{{ !empty($aiAnalysis) ? 'Analisis Ulang ✨' : 'Analisis Rencana ✨' }}</span>
                    </button>
                </div>
            </div>

            <x-assistant-loader id="aiAssistantLoader" title="Trippin Assistant sedang mengevaluasi rencana perjalanan..." subtitle="Menganalisis kepadatan rute harian, prakiraan cuaca, rincian anggaran, dan daftar barang bawaan." />

            <div id="aiAssistantError" class="hidden p-3 rounded-xl bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-500/30 text-xs font-semibold text-rose-700 dark:text-rose-300"></div>

            <div id="aiAssistantContent" class="{{ empty($aiAnalysis) ? 'hidden' : '' }} space-y-4 pt-3 border-t border-violet-100 dark:border-slate-700">
                <div class="flex flex-col sm:flex-row sm:items-center gap-3.5 p-4 rounded-2xl bg-white/95 dark:bg-slate-900/75 border border-violet-100 dark:border-slate-700 shadow-2xs">
                    <div class="flex items-center gap-3 shrink-0">
                        <div class="size-12 rounded-2xl bg-violet-600 text-white flex flex-col items-center justify-center leading-none shadow-xs">
                            <span id="aiScoreValue" class="text-base font-black">{{ $aiAnalysis['schedule_score'] ?? '-' }}</span>
                            <span class="text-[9px] uppercase opacity-80">/100</span>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Status Jadwal</p>
                            <p id="aiScheduleStatus" class="text-sm font-extrabold text-violet-700 dark:text-violet-300">{{ $aiAnalysis['schedule_status'] ?? '-' }}</p>
                        </div>
                    </div>
                    <p id="aiSummaryText" class="text-xs sm:text-sm text-slate-700 dark:text-slate-200 leading-relaxed pt-2.5 border-t border-slate-100 dark:border-slate-800 sm:pt-0 sm:border-t-0 sm:border-l sm:border-slate-200 dark:sm:border-slate-700 sm:pl-4">
                        {{ $aiAnalysis['summary'] ?? '' }}
                    </p>
                </div>

                <div class="flex items-center justify-between text-[11px] font-semibold text-slate-500 dark:text-slate-400 md:hidden">
                    <span>Ringkasan Rekomendasi</span>
                    <span>Geser ke samping →</span>
                </div>

                <div class="-mx-4 px-4 md:mx-0 md:px-0 flex items-stretch snap-x snap-mandatory scroll-px-4 overflow-x-auto gap-3 pb-2 md:grid md:grid-cols-2 xl:grid-cols-4 md:gap-3.5 md:overflow-visible md:pb-0">
                    <div class="w-[80%] max-w-[18.5rem] shrink-0 snap-start md:w-auto md:max-w-none flex flex-col p-4 rounded-2xl bg-white/95 dark:bg-slate-900/75 border border-slate-200/80 dark:border-slate-700 shadow-2xs space-y-2.5">
                        <div class="flex items-center gap-2 pb-2 border-b border-slate-100 dark:border-slate-800">
                            <span class="size-2 rounded-full bg-slate-600 dark:bg-slate-300 shrink-0"></span>
                            <h3 class="text-xs font-extrabold text-slate-800 dark:text-slate-100 uppercase tracking-wider">Evaluasi Jadwal</h3>
                        </div>
                        <ul id="aiScheduleTips" class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300 leading-relaxed list-disc pl-4">
                            @foreach($aiAnalysis['schedule_tips'] ?? [] as $tip)
                                <li>{{ $tip }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="w-[80%] max-w-[18.5rem] shrink-0 snap-start md:w-auto md:max-w-none flex flex-col p-4 rounded-2xl bg-white/95 dark:bg-slate-900/75 border border-sky-200/70 dark:border-sky-500/25 shadow-2xs space-y-2.5">
                        <div class="flex items-center gap-2 pb-2 border-b border-sky-100 dark:border-slate-800">
                            <span class="size-2 rounded-full bg-sky-500 shrink-0"></span>
                            <h3 class="text-xs font-extrabold text-sky-700 dark:text-sky-300 uppercase tracking-wider">Adaptasi Cuaca</h3>
                        </div>
                        <ul id="aiWeatherAdvice" class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300 leading-relaxed list-disc pl-4">
                            @foreach($aiAnalysis['weather_advice'] ?? [] as $tip)
                                <li>{{ $tip }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="w-[80%] max-w-[18.5rem] shrink-0 snap-start md:w-auto md:max-w-none flex flex-col p-4 rounded-2xl bg-white/95 dark:bg-slate-900/75 border border-emerald-200/70 dark:border-emerald-500/25 shadow-2xs space-y-2.5">
                        <div class="flex items-center gap-2 pb-2 border-b border-emerald-100 dark:border-slate-800">
                            <span class="size-2 rounded-full bg-emerald-500 shrink-0"></span>
                            <h3 class="text-xs font-extrabold text-emerald-700 dark:text-emerald-300 uppercase tracking-wider">Tips Budget</h3>
                        </div>
                        <ul id="aiBudgetTips" class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300 leading-relaxed list-disc pl-4">
                            @foreach($aiAnalysis['budget_tips'] ?? [] as $tip)
                                <li>{{ $tip }}</li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="w-[80%] max-w-[18.5rem] shrink-0 snap-start md:w-auto md:max-w-none flex flex-col p-4 rounded-2xl bg-white/95 dark:bg-slate-900/75 border border-violet-200/80 dark:border-violet-500/30 shadow-2xs space-y-2.5">
                        <div class="flex items-center gap-2 pb-2 border-b border-violet-100 dark:border-slate-800">
                            <span class="size-2 rounded-full bg-violet-500 shrink-0"></span>
                            <h3 class="text-xs font-extrabold text-violet-700 dark:text-violet-300 uppercase tracking-wider">Packing List</h3>
                        </div>
                        <ul id="aiPackingList" class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300 leading-relaxed list-disc pl-4">
                            @foreach($aiAnalysis['packing_list'] ?? [] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </section>
    @endif

    <div class="flex flex-col gap-4 sm:gap-8 lg:gap-5 {{ count($dayRoutes) ? 'lg:grid lg:grid-cols-[minmax(0,0.95fr)_minmax(0,1.05fr)] lg:items-start' : '' }}">
        @if(count($dayRoutes) > 0)
            <section id="itineraryRouteMapSection" class="max-lg:order-2 min-w-0 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs bg-white dark:bg-slate-800 p-4 sm:p-6 lg:p-5 flex flex-col gap-4 lg:sticky lg:top-[min(6.25rem,100dvh-25.5rem)] lg:gap-3 lg:h-[clamp(25rem,100dvh-16.5rem,60rem)]">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white flex items-center gap-2">
                        <svg class="size-5 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true">
                            <path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15m6-12v15"/>
                        </svg>
                        Peta Rute Perjalanan
                    </h2>
                    @if($budgetBreakdown['total_distance'] > 0)
                        <span class="text-xs font-bold text-slate-500 dark:text-slate-400">{{ $budgetBreakdown['total_distance'] }} km · ~{{ $budgetBreakdown['total_travel_minutes'] }} mnt</span>
                    @endif
                </div>
                <div class="flex items-center gap-1.5 overflow-x-auto whitespace-nowrap shrink-0 [scrollbar-width:thin]" role="group" aria-label="Filter hari pada peta">
                    <button type="button" aria-pressed="true" data-map-day-filter="all" onclick="itineraryMapController?.filterDay(this.dataset.mapDayFilter)"
                        class="map-day-tab">
                        Semua Hari
                    </button>
                    @foreach($mapDays as $mapDay)
                        <button type="button" aria-pressed="false" data-map-day-filter="{{ $mapDay['day_number'] }}" onclick="itineraryMapController?.filterDay(this.dataset.mapDayFilter)"
                            class="map-day-tab">
                            <span class="size-2 rounded-full ring-1 ring-white/70" style="background-color: {{ $mapDay['color'] }};"></span>
                            Hari {{ $mapDay['day_number'] }}
                        </button>
                    @endforeach
                </div>

                <div id="itinerary-map-tile-warning" class="hidden p-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/80 dark:border-amber-500/30 text-[11px] font-medium text-amber-800 dark:text-amber-200 flex items-center gap-2">
                    <span>⚠️</span>
                    <span>Sebagian peta gagal dimuat. Coba ganti lapisan di kanan atas peta.</span>
                </div>

                <div class="relative w-full h-64 sm:h-96 lg:h-auto lg:flex-1 lg:min-h-0 rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700">
                    <div id="itinerary-map" class="w-full h-full z-10"></div>
                    <div id="itinerary-map-fallback" class="hidden absolute inset-0 bg-slate-100 dark:bg-slate-900 flex items-center justify-center text-center p-6 z-20">
                        <div class="space-y-2">
                            <span class="text-3xl">🗺️</span>
                            <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Peta rute sementara tidak tersedia</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">Periksa koneksi internet Anda atau pastikan destinasi memiliki koordinat yang valid.</p>
                        </div>
                    </div>
                </div>

                <nav aria-label="Pintasan perjalanan" class="trip-shortcuts hidden lg:flex justify-around gap-1 text-xs font-bold text-slate-600 dark:text-slate-300">
                    <a href="#tripDays">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4m8-4v4"/></svg>
                        Jadwal
                    </a>
                    <a href="#tripBudget">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M19 8V4L5 6a2 2 0 0 0-2 2m0 0h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2zM21 12h-5v5h5"/></svg>
                        Anggaran
                    </a>
                    <a href="#multiDayWeatherSection">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 19a4 4 0 0 1 0-8 6 6 0 0 1 12 0 4 4 0 0 1 0 8Z"/></svg>
                        Cuaca
                    </a>
                </nav>
            </section>
        @endif

        <div class="contents lg:flex lg:flex-col lg:gap-5 lg:min-w-0">
            @if(count($dayRoutes) > 0)
                <div id="tripDays" class="max-lg:order-4 lg:scroll-mt-25 space-y-4 sm:space-y-8 lg:space-y-5">
                    @foreach($dayRoutes as $day => $data)
                        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-4 sm:p-8 lg:p-5 space-y-4 sm:space-y-6 lg:space-y-4">
                            <!-- Day Header with Stats -->
                            <div class="flex {{ count($data['items']) > 1 ? 'flex-col sm:max-lg:flex-row sm:max-lg:items-center' : 'items-center flex-wrap' }} justify-between pb-4 border-b border-slate-100 dark:border-slate-700 gap-2">
                                <div class="flex items-center gap-3">
                                    <span class="size-9 shrink-0 rounded-2xl bg-emerald-600 text-white flex items-center justify-center font-extrabold text-sm shadow-xs" style="background-color: {{ $dayColors[($day - 1) % count($dayColors)] }}">
                                        {{ $day }}
                                    </span>
                                    <div>
                                        <h3 class="font-extrabold text-slate-900 dark:text-white text-lg">Hari ke-{{ $day }}</h3>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">
                                            {{ count($data['items']) }} destinasi
                                            @if($itinerary->start_date)
                                                · {{ $itinerary->start_date->copy()->addDays($day - 1)->locale('id')->translatedFormat('D, d M') }}
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <!-- Distance, Travel Time & Day Budget Stats -->
                                <div class="flex flex-wrap items-center gap-2.5 lg:justify-between">
                                    @if(count($data['items']) >= 2)
                                        <form action="{{ route('itineraries.optimize', $itinerary) }}" method="POST">
                                            @csrf
                                            <input type="hidden" name="day_number" value="{{ $day }}">
                                            <button type="submit"
                                                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs font-bold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-500/15 hover:bg-indigo-100 dark:hover:bg-indigo-500/25 border border-indigo-200/80 dark:border-indigo-500/30 transition"
                                                title="Persingkat jarak perjalanan hari ke-{{ $day }}. Titik awal dapat berubah.">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                                <span>Optimalkan Rute<span class="lg:hidden"> Hari Ini</span></span>
                                            </button>
                                        </form>
                                    @endif

                                    <div class="max-sm:order-first max-sm:w-full lg:order-first lg:grow flex items-center justify-between gap-1.5 sm:gap-3 lg:max-xl:gap-1.5 bg-slate-50 dark:bg-slate-900/60 px-2 sm:px-4 lg:max-xl:px-3 py-2 rounded-2xl border border-slate-100 dark:border-slate-700">
                                        <div class="text-center sm:text-right max-sm:only:mx-auto">
                                            <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Budget<span class="hidden sm:max-lg:inline"> Hari Ini</span></p>
                                            <p class="text-xs font-extrabold text-amber-700 dark:text-amber-400">Rp {{ number_format($data['day_budget'], 0, ',', '.') }}</p>
                                        </div>
                                        @if($data['total_distance'] > 0)
                                            <div class="w-px h-6 bg-slate-200 dark:bg-slate-700"></div>
                                            <div class="text-center sm:text-right">
                                                <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider"><span class="hidden sm:max-lg:inline">Total </span>Jarak</p>
                                                <p class="text-xs font-extrabold text-indigo-700 dark:text-indigo-400">{{ $data['total_distance'] }} km</p>
                                            </div>
                                            <div class="w-px h-6 bg-slate-200 dark:bg-slate-700"></div>
                                            <div class="text-center sm:text-right">
                                                <p class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Estimasi<span class="hidden sm:max-lg:inline"> Tempuh</span></p>
                                                <p class="text-xs font-extrabold text-emerald-700 dark:text-emerald-400">~{{ $data['total_travel_minutes'] }} menit</p>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- Items Sequence -->
                            <div class="space-y-4">
                                @foreach($data['items'] as $index => $item)
                                    @if(isset($data['routes'][$item->id]))
                                        @php $route = $data['routes'][$item->id]; @endphp
                                        <div class="flex items-center justify-center my-2">
                                            <div class="px-3.5 py-1 rounded-full bg-indigo-50 dark:bg-indigo-500/15 border border-indigo-100 dark:border-indigo-500/30 text-[11px] font-bold text-indigo-700 dark:text-indigo-300 flex items-center gap-1.5 shadow-2xs">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                                                <span>{{ $route['distance_km'] }} km · ~{{ $route['travel_minutes'] }} menit</span>
                                            </div>
                                        </div>
                                    @endif

                                    <!-- Destination Card -->
                                    <div class="p-3 sm:p-5 lg:p-4 rounded-2xl bg-slate-50/80 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700 hover:border-emerald-300 dark:hover:border-emerald-500/50 transition flex flex-col sm:max-lg:flex-row sm:max-lg:items-center justify-between gap-2 sm:gap-4 lg:gap-3">
                                        <div class="flex items-start gap-2.5 sm:gap-3.5 lg:gap-3">
                                            <span class="w-7 h-7 rounded-xl bg-slate-900 dark:bg-emerald-600 text-white flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">
                                                {{ $item->order_in_day }}
                                            </span>
                                            @if($item->destination)
                                                <x-pexels-image
                                                    :src="$item->destination->primaryImageUrl()"
                                                    :query="$item->destination->name"
                                                    :category="$item->destination->category"
                                                    :location="$item->destination->location_name"
                                                    :alt="$item->destination->name"
                                                    :seed="'itin-item-' . $item->destination->slug"
                                                    size="medium"
                                                    :compact="true"
                                                    :show-credit="false"
                                                    class="shrink-0 size-14 sm:size-16 rounded-xl border border-slate-200/80 dark:border-slate-700"
                                                />
                                            @endif
                                            <div class="space-y-1 min-w-0">
                                                <div class="flex items-center gap-2 flex-wrap">
                                                    <h4 class="font-extrabold text-slate-900 dark:text-white text-sm sm:text-base">
                                                        @if($item->destination)
                                                            <a href="{{ route('destinations.show', $item->destination) }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition" target="_blank" rel="noopener noreferrer">
                                                                {{ $item->destination->name }}
                                                            </a>
                                                        @else
                                                            <span class="text-slate-400 dark:text-slate-500 italic">Destinasi tidak tersedia</span>
                                                        @endif
                                                    </h4>
                                                    @if($item->destination)
                                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 uppercase">
                                                            {{ $item->destination->category }}
                                                        </span>
                                                    @endif
                                                </div>
                                                @if($item->destination)
                                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ $item->destination->location_name }}</p>
                                                @endif
                                                <div class="flex flex-wrap items-center gap-2 pt-1">
                                                    <span class="inline-flex flex-wrap items-center gap-1 px-2.5 py-0.5 rounded-lg text-[11px] font-bold bg-amber-50 dark:bg-amber-500/15 text-amber-800 dark:text-amber-200 border border-amber-200/70 dark:border-amber-500/30">
                                                        Rp {{ number_format($item->effective_budget, 0, ',', '.') }}
                                                        <span class="font-semibold text-amber-700 dark:text-amber-300">• {{ $budgetCategories[$item->budget_category ?? 'tiket'] ?? 'Tiket & Masuk' }}</span>
                                                        @if($item->custom_budget !== null)
                                                            <span class="text-[10px] text-amber-700 dark:text-amber-300">(Custom)</span>
                                                        @endif
                                                    </span>
                                                    <button type="button"
                                                        onclick="openEditBudgetModal({{ $item->id }}, {{ json_encode($item->destination?->name ?? 'Destinasi tidak tersedia') }}, {{ $item->custom_budget !== null ? $item->custom_budget : 'null' }}, {{ json_encode($item->budget_category ?? 'tiket') }}, {{ json_encode($item->notes ?? '') }}, {{ (int) ($item->destination?->price_estimate ?? 0) }})"
                                                        class="text-xs font-bold text-indigo-600 dark:text-indigo-300 hover:text-indigo-800 underline">
                                                        Atur biaya &amp; catatan
                                                    </button>
                                                </div>
                                                @if($item->notes)
                                                    <p class="text-xs text-emerald-700 dark:text-emerald-300 bg-emerald-50/80 dark:bg-emerald-500/15 px-2.5 py-1 rounded-lg border border-emerald-200/60 dark:border-emerald-500/30 inline-block mt-1">
                                                        {{ $item->notes }}
                                                    </p>
                                                @endif
                                            </div>
                                        </div>

                                        <!-- Weather & Actions Wrapper -->
                                        <div class="flex flex-wrap items-center justify-between sm:max-lg:justify-end gap-3 sm:gap-4 lg:gap-3 w-full sm:max-lg:w-auto mt-2 sm:mt-0 pt-2 sm:max-lg:pt-0 border-t sm:max-lg:border-t-0 border-slate-200/50 dark:border-slate-700/70">
                                            <!-- Weather Box (Async Loaded) -->
                                            <div id="weather-card-{{ $item->id }}" data-weather-item-id="{{ $item->id }}" class="weather-item-box">
                                                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-slate-100/90 dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 text-slate-400 text-xs animate-pulse">
                                                    <svg class="animate-spin h-3.5 w-3.5 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                    </svg>
                                                    <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Memuat cuaca...</span>
                                                </div>
                                            </div>

                                            <!-- Actions: Map Focus, Move Up, Move Down, Delete -->
                                            <div class="flex items-center lg:ml-auto max-sm:w-full max-sm:justify-between gap-1 sm:gap-1.5 self-end sm:self-center [&_button]:inline-flex [&_button]:items-center [&_button]:justify-center">
                                                @if($item->destination && $item->destination->latitude !== null && $item->destination->longitude !== null)
                                                    <button type="button" onclick="focusItineraryStop({{ $item->id }})"
                                                        class="px-2.5 py-1.5 rounded-xl text-[11px] font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-500/15 hover:bg-emerald-100 dark:hover:bg-emerald-500/25 border border-emerald-200/70 dark:border-emerald-500/30 transition"
                                                        title="Sorot titik ini di peta rute">
                                                        <svg class="size-4 mr-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                                        Peta
                                                    </button>
                                                @endif

                                                @if(!$loop->first)
                                                    <form action="{{ route('itineraries.items.update', [$itinerary, $item]) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="direction" value="up">
                                                        <button type="submit" class="p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:text-emerald-700 dark:hover:text-emerald-400 hover:bg-slate-200/70 dark:hover:bg-slate-700 transition" title="Pindah Naik (Lebih Awal)">
                                                            ▲
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="p-2 text-slate-300 dark:text-slate-600 select-none cursor-default" title="Sudah di urutan pertama">▲</span>
                                                @endif

                                                @if(!$loop->last)
                                                    <form action="{{ route('itineraries.items.update', [$itinerary, $item]) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="direction" value="down">
                                                        <button type="submit" class="p-2 rounded-xl text-slate-600 dark:text-slate-300 hover:text-emerald-700 dark:hover:text-emerald-400 hover:bg-slate-200/70 dark:hover:bg-slate-700 transition" title="Pindah Turun (Lebih Akhir)">
                                                            ▼
                                                        </button>
                                                    </form>
                                                @else
                                                    <span class="p-2 text-slate-300 dark:text-slate-600 select-none cursor-default" title="Sudah di urutan terakhir">▼</span>
                                                @endif

                                                <form action="{{ route('itineraries.items.remove', [$itinerary, $item]) }}" method="POST" onsubmit="return confirm('Hapus destinasi ini dari itinerary?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="p-2 rounded-xl text-rose-500 dark:text-rose-400 hover:text-rose-700 dark:hover:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-500/15 transition" title="Hapus dari Rencana">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <!-- Quick Add to this day button -->
                            <div class="sm:max-lg:pt-2 text-right">
                                <button type="button" onclick="openAddDestinationModal({{ $day }})"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300">
                                    + Tambah destinasi ke Hari {{ $day }}
                                </button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-white dark:bg-slate-800 rounded-3xl px-5 py-8 sm:p-12 text-center border border-slate-200/80 dark:border-slate-700 space-y-4 max-w-md mx-auto">
                    <div class="text-4xl">🗺️</div>
                    <h3 class="text-lg font-bold text-slate-800 dark:text-white">Itinerary Masih Kosong</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                        Belum ada destinasi yang ditambahkan ke dalam rencana perjalanan ini.
                    </p>
                    <button type="button" onclick="openAddDestinationModal(1)"
                        class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition">
                        + Tambah Destinasi Pertama
                    </button>
                </div>
            @endif

            <!-- Budget Breakdown & Trip Summary -->
            <div id="tripBudget" class="max-lg:order-1 lg:scroll-mt-25 bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-4 sm:p-8 lg:p-5 space-y-6">
                <div class="space-y-4 pb-4 border-b border-slate-100 dark:border-slate-700">
                    <div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30 uppercase tracking-wider">
                            Budget Breakdown
                        </span>
                        <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white mt-1.5">Ringkasan Anggaran &amp; Perjalanan</h2>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 items-stretch gap-2.5">
                        <div class="flex flex-col justify-center min-h-[4.25rem] bg-emerald-50 dark:bg-emerald-500/15 border border-emerald-200/70 dark:border-emerald-500/30 px-3 sm:px-4 py-2.5 rounded-2xl">
                            <p class="text-[10px] font-bold text-emerald-700 dark:text-emerald-300 uppercase tracking-wider leading-tight">Total Estimasi Budget</p>
                            <p class="text-sm sm:text-base font-extrabold text-emerald-900 dark:text-emerald-200 mt-0.5 leading-snug">Rp {{ number_format($budgetBreakdown['total_budget'], 0, ',', '.') }}</p>
                        </div>
                        <div class="flex flex-col justify-center min-h-[4.25rem] bg-indigo-50 dark:bg-indigo-500/15 border border-indigo-200/70 dark:border-indigo-500/30 px-3 sm:px-4 py-2.5 rounded-2xl">
                            <p class="text-[10px] font-bold text-indigo-700 dark:text-indigo-300 uppercase tracking-wider leading-tight">Total Jarak / Waktu</p>
                            <p class="text-sm sm:text-base font-extrabold text-indigo-900 dark:text-indigo-200 mt-0.5 leading-snug">{{ $budgetBreakdown['total_distance'] }} km · ~{{ $budgetBreakdown['total_travel_minutes'] }} mnt</p>
                        </div>
                        <button type="button" onclick="document.getElementById('addExpenseModal').showModal()"
                            class="col-span-2 sm:col-span-1 h-full min-h-[3.25rem] sm:min-h-[4.25rem] inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-2xl font-bold text-xs text-amber-900 dark:text-amber-200 bg-amber-100 dark:bg-amber-500/20 hover:bg-amber-200 dark:hover:bg-amber-500/30 border border-amber-300/80 dark:border-amber-500/35 transition">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Tambah Pengeluaran</span>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                    <!-- Breakdown per Kategori -->
                    <div class="space-y-3">
                        <h3 class="text-xs font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Rincian per Kategori</h3>
                        <div class="space-y-2.5">
                            @foreach($budgetBreakdown['by_category'] as $catKey => $cat)
                                <div class="space-y-1">
                                    <div class="flex items-center justify-between flex-wrap gap-1 text-xs">
                                        <span class="font-bold text-slate-700 dark:text-slate-200">{{ $cat['label'] }}</span>
                                        <span class="font-extrabold text-slate-900 dark:text-white">
                                            Rp {{ number_format($cat['amount'], 0, ',', '.') }}
                                            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500">({{ $cat['percentage'] }}%)</span>
                                        </span>
                                    </div>
                                    <div class="w-full h-2 bg-slate-100 dark:bg-slate-700 rounded-full overflow-hidden">
                                        <div class="h-full bg-emerald-500 rounded-full transition-all duration-300" style="width: {{ min(100, $cat['percentage']) }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Breakdown per Hari -->
                    <div class="space-y-3">
                        <h3 class="text-xs font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Rincian per Hari</h3>
                        @if(count($budgetBreakdown['by_day']) > 0 || $budgetBreakdown['general_expenses'] > 0)
                            <div class="grid grid-cols-1 sm:max-lg:grid-cols-2 gap-3">
                                @foreach($budgetBreakdown['by_day'] as $dayNum => $dayAmount)
                                    <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700 flex flex-wrap gap-1 items-center justify-between">
                                        <div class="flex items-center gap-2.5">
                                            <span class="w-7 h-7 rounded-xl bg-emerald-600 text-white text-xs font-extrabold flex items-center justify-center">
                                                {{ $dayNum }}
                                            </span>
                                            <span class="text-xs font-bold text-slate-700 dark:text-slate-200">Hari ke-{{ $dayNum }}</span>
                                        </div>
                                        <span class="text-xs font-extrabold text-slate-900 dark:text-white">Rp {{ number_format($dayAmount, 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                                @if($budgetBreakdown['general_expenses'] > 0)
                                    <div class="p-3.5 rounded-2xl bg-amber-50/70 dark:bg-amber-500/15 border border-amber-200/70 dark:border-amber-500/30 flex flex-wrap gap-1 items-center justify-between">
                                        <div class="flex items-center gap-2.5">
                                            <span class="w-7 h-7 rounded-xl bg-amber-600 text-white text-xs font-extrabold flex items-center justify-center">
                                                ★
                                            </span>
                                            <span class="text-xs font-bold text-amber-900 dark:text-amber-200">Umum / Seluruh Trip</span>
                                        </div>
                                        <span class="text-xs font-extrabold text-amber-900 dark:text-amber-200">Rp {{ number_format($budgetBreakdown['general_expenses'], 0, ',', '.') }}</span>
                                    </div>
                                @endif
                            </div>
                        @else
                            <p class="text-xs text-slate-400 dark:text-slate-500 italic">Belum ada rincian anggaran. Tambahkan destinasi atau pengeluaran tambahan.</p>
                        @endif
                    </div>
                </div>

                <!-- Daftar Pengeluaran Tambahan -->
                @if($itinerary->expenses->count() > 0)
                    <div class="pt-4 border-t border-slate-100 dark:border-slate-700 space-y-3">
                        <h3 class="text-xs font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Pengeluaran Tambahan (Hotel, Transport, Kuliner, dll.)</h3>
                        <div class="grid grid-cols-1 md:max-lg:grid-cols-2 gap-3">
                            @foreach($itinerary->expenses as $expense)
                                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-xs text-slate-900 dark:text-white truncate">{{ $expense->title }}</span>
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300">
                                                {{ $budgetCategories[$expense->category] ?? $expense->category }}
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">
                                            {{ $expense->day_number ? 'Hari ke-' . $expense->day_number : 'Umum (Seluruh Trip)' }}
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 flex-shrink-0">
                                        <span class="text-xs font-extrabold text-slate-900 dark:text-white">Rp {{ number_format($expense->amount, 0, ',', '.') }}</span>
                                        <form action="{{ route('itineraries.expenses.remove', [$itinerary, $expense]) }}" method="POST" onsubmit="return confirm('Hapus pengeluaran ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center justify-center p-1.5 rounded-lg text-rose-500 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/15 transition" title="Hapus Pengeluaran">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            @if(count($dayRoutes) > 0)
                <!-- Multi-Day Weather Forecast Widget (Async Loaded) -->
                <section id="multiDayWeatherSection" tabindex="-1" class="max-lg:order-3 lg:scroll-mt-25 lg:scroll-mb-5 bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-4 sm:p-7 lg:p-5 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-700">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">Prakiraan Cuaca Multi-Hari</h2>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-500/30">
                                    Open-Meteo
                                </span>
                            </div>
                            <p id="multiDayWeatherSubtitle" class="text-xs text-slate-500 dark:text-slate-400">Memuat prakiraan sesuai rentang tanggal perjalanan...</p>
                        </div>
                        <button type="button" id="retryWeatherBtn" onclick="loadItineraryWeather()"
                            class="hidden shrink-0 self-start sm:self-center px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                            <span>↻</span> Coba Lagi
                        </button>
                    </div>

                    <div id="multiDayWeatherContent" class="grid grid-cols-2 sm:grid-cols-[repeat(auto-fit,minmax(7.5rem,1fr))] gap-3">
                        @for($i = 0; $i < 4; $i++)
                            <div class="h-24 rounded-2xl bg-slate-100 dark:bg-slate-700/70 animate-pulse border border-slate-200/60 dark:border-slate-700"></div>
                        @endfor
                    </div>
                </section>
            @endif
        </div>
    </div>
</div>

<!-- Modal Tambah Destinasi -->
<dialog id="addDestinationModal" aria-labelledby="addDestinationModalTitle" class="trip-dialog bg-white dark:bg-slate-800 text-inherit rounded-t-3xl sm:rounded-3xl shadow-2xl">
    <div class="p-5 sm:p-8 space-y-5">
        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-700">
            <h3 id="addDestinationModalTitle" class="font-extrabold text-slate-900 dark:text-white text-base">Tambah Destinasi ke Itinerary</h3>
            <button type="button" onclick="closeAddDestinationModal()" aria-label="Tutup" class="flex shrink-0 items-center justify-center rounded-xl text-slate-500 hover:text-slate-600 dark:text-slate-400 dark:hover:text-slate-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('itineraries.items.add', $itinerary) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label for="destination_id" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Pilih / Cari Destinasi Wisata *</label>
                </div>
                <select name="destination_id" id="destination_id" required class="w-full">
                    <option value=""></option>
                </select>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Ketik minimal 2 huruf untuk mencari destinasi di katalog atau dari peta.</p>
            </div>

            <div>
                <label for="modalDayNumber" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Hari ke- *</label>
                <input type="number" name="day_number" id="modalDayNumber" value="1" min="1" max="30" required
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="modalBudgetCategory" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Kategori Budget</label>
                    <select name="budget_category" id="modalBudgetCategory"
                        class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
                        @foreach($budgetCategories as $catKey => $catLabel)
                            <option value="{{ $catKey }}">{{ $catLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="modalCustomBudget" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Budget Custom (Rp)</label>
                    <input type="text" inputmode="numeric" autocomplete="off" data-currency-input name="custom_budget" id="modalCustomBudget" placeholder="Otomatis dari destinasi"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>

            <div>
                <label for="modalNotes" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Catatan Khusus (Opsional)</label>
                <textarea name="notes" id="modalNotes" rows="2" placeholder="Contoh: Bawa kacamata hitam, berkumpul di lobi..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
            </div>

            <div class="pt-3 flex items-center justify-end gap-2 sm:gap-3 border-t border-slate-100 dark:border-slate-700">
                <button type="button" onclick="closeAddDestinationModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700">
                    Batal
                </button>
                <button type="submit" class="max-sm:flex-1 px-3 sm:px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs">
                    Tambahkan ke Rencana
                </button>
            </div>
        </form>
    </div>
</dialog>

<!-- Modal Tambah Pengeluaran Tambahan -->
<dialog id="addExpenseModal" aria-labelledby="addExpenseModalTitle" class="trip-dialog bg-white dark:bg-slate-800 text-inherit rounded-t-3xl sm:rounded-3xl shadow-2xl">
    <div class="p-5 sm:p-8 space-y-5">
        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-700">
            <h3 id="addExpenseModalTitle" class="font-extrabold text-slate-900 dark:text-white text-base">Tambah Pengeluaran Anggaran</h3>
            <button type="button" onclick="document.getElementById('addExpenseModal').close()" aria-label="Tutup" class="flex shrink-0 items-center justify-center rounded-xl text-slate-500 hover:text-slate-600 dark:text-slate-400 dark:hover:text-slate-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('itineraries.expenses.add', $itinerary) }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="expenseTitle" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Nama Pengeluaran *</label>
                <input type="text" name="title" id="expenseTitle" required placeholder="Contoh: Sewa mobil"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label for="expenseCategory" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Kategori *</label>
                    <select name="category" id="expenseCategory" required
                        class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
                        @foreach($budgetCategories as $catKey => $catLabel)
                            <option value="{{ $catKey }}">{{ $catLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="expenseAmount" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Nominal (Rp) *</label>
                    <input type="text" inputmode="numeric" autocomplete="off" data-currency-input name="amount" id="expenseAmount" required placeholder="150.000"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
                </div>
            </div>

            <div>
                <label for="expenseDayNumber" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Hari ke- (Opsional)</label>
                <input type="number" name="day_number" id="expenseDayNumber" min="1" max="30" placeholder="Seluruh perjalanan"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
            </div>

            <div class="pt-3 flex items-center justify-end gap-2 sm:gap-3 border-t border-slate-100 dark:border-slate-700">
                <button type="button" onclick="document.getElementById('addExpenseModal').close()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700">
                    Batal
                </button>
                <button type="submit" class="max-sm:flex-1 px-3 sm:px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs">
                    Simpan Pengeluaran
                </button>
            </div>
        </form>
    </div>
</dialog>

<!-- Modal Edit Budget & Catatan Item -->
<dialog id="editBudgetModal" aria-labelledby="editBudgetModalTitle" class="trip-dialog bg-white dark:bg-slate-800 text-inherit rounded-t-3xl sm:rounded-3xl shadow-2xl">
    <div class="p-5 sm:p-8 space-y-5">
        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-700">
            <div>
                <h3 id="editBudgetModalTitle" class="font-extrabold text-slate-900 dark:text-white text-base">Atur biaya &amp; catatan</h3>
                <p id="editBudgetDestName" class="text-xs text-slate-500 dark:text-slate-400 mt-0.5"></p>
            </div>
            <button type="button" onclick="closeEditBudgetModal()" aria-label="Tutup" class="flex shrink-0 items-center justify-center rounded-xl text-slate-500 hover:text-slate-600 dark:text-slate-400 dark:hover:text-slate-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="editBudgetForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="editBudgetCategory" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Kategori Anggaran</label>
                <select name="budget_category" id="editBudgetCategory"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
                    @foreach($budgetCategories as $catKey => $catLabel)
                        <option value="{{ $catKey }}">{{ $catLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="editCustomBudget" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Budget Custom (Rp)</label>
                <input type="text" inputmode="numeric" autocomplete="off" data-currency-input name="custom_budget" id="editCustomBudget" placeholder="Gunakan harga destinasi"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
                <p id="editBudgetDefaultHint" class="text-xs text-slate-500 dark:text-slate-400 mt-1"></p>
            </div>

            <div>
                <label for="editItemNotes" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Catatan</label>
                <textarea name="notes" id="editItemNotes" rows="2" placeholder="Catatan untuk destinasi ini..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
            </div>

            <div class="pt-3 flex items-center justify-end gap-2 sm:gap-3 border-t border-slate-100 dark:border-slate-700">
                <button type="button" onclick="closeEditBudgetModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700">
                    Batal
                </button>
                <button type="submit" class="max-sm:flex-1 px-3 sm:px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</dialog>

<script>
const tripActions = document.getElementById('tripActions');

document.addEventListener('click', event => {
    if (!tripActions.contains(event.target) || event.target.closest('a')) {
        tripActions.open = false;
    }
});

tripActions.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        tripActions.open = false;
        tripActions.querySelector('summary').focus();
    }
});

tripActions.addEventListener('focusout', event => {
    if (event.relatedTarget && !tripActions.contains(event.relatedTarget)) {
        tripActions.open = false;
    }
});

document.querySelector('.trip-shortcuts a[href="#multiDayWeatherSection"]')?.addEventListener('click', event => {
    const weather = document.getElementById('multiDayWeatherSection');
    if (event.ctrlKey || event.metaKey || event.shiftKey || weather.offsetHeight + 120 > window.innerHeight) return;

    event.preventDefault();
    weather.scrollIntoView({ block: 'end' });
    weather.focus({ preventScroll: true });
});

function openEditBudgetModal(itemId, destName, customBudget, category, notes, defaultPrice) {
    const form = document.getElementById('editBudgetForm');
    form.action = `/itineraries/{{ $itinerary->id }}/items/${itemId}`;
    document.getElementById('editBudgetDestName').textContent = destName;
    document.getElementById('editBudgetCategory').value = category || 'tiket';
    if (window.TripinCurrencyInput) {
        window.TripinCurrencyInput.setValue('editCustomBudget', customBudget !== null ? customBudget : '');
    } else {
        document.getElementById('editCustomBudget').value = customBudget !== null ? customBudget : '';
    }
    document.getElementById('editItemNotes').value = notes || '';
    document.getElementById('editBudgetDefaultHint').textContent =
        `Estimasi default destinasi: Rp ${Number(defaultPrice || 0).toLocaleString('id-ID')}. Kosongkan untuk memakai nilai default.`;
    document.getElementById('editBudgetModal').showModal();
}

function closeEditBudgetModal() {
    document.getElementById('editBudgetModal').close();
}

let destinationTomSelect = null;

function initDestinationTomSelect() {
    const el = document.getElementById('destination_id');
    if (!el || !window.TomSelect || destinationTomSelect) return;

    destinationTomSelect = new TomSelect(el, {
        valueField: 'value',
        labelField: 'text',
        searchField: ['name', 'location_name', 'text'],
        placeholder: 'Cari nama tempat',
        maxOptions: 20,
        preload: false,
        load: function(query, callback) {
            if (!query || query.length < 2) return callback();
            fetch('/places/search?q=' + encodeURIComponent(query))
                .then(res => res.json())
                .then(data => {
                    callback(data.results || []);
                })
                .catch(() => callback());
        },
        render: {
            option: function(item, escape) {
                const name = item.name || item.text || '';
                const loc = item.location_name || '';

                return '<div class="py-2.5 px-3 border-b border-slate-50 dark:border-slate-700 last:border-0 text-left">' +
                    '<div class="font-bold text-slate-900 dark:text-slate-100 text-xs sm:text-sm">' + escape(name) + '</div>' +
                    (loc ? '<div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">📍 ' + escape(loc) + '</div>' : '') +
                '</div>';
            },
            item: function(item, escape) {
                const name = item.name || item.text || '';
                const loc = item.location_name || '';
                return '<div class="font-semibold text-slate-800 dark:text-slate-100">' + escape(name) + (loc ? ' <span class="text-slate-400 dark:text-slate-400 font-normal text-xs">(' + escape(loc) + ')</span>' : '') + '</div>';
            }
        }
    });
}

function openAddDestinationModal(day = 1) {
    document.getElementById('modalDayNumber').value = day;
    document.getElementById('addDestinationModal').showModal();
    if (!destinationTomSelect) {
        initDestinationTomSelect();
    } else {
        destinationTomSelect.clear();
        destinationTomSelect.sync();
    }
}

function closeAddDestinationModal() {
    document.getElementById('addDestinationModal').close();
    if (destinationTomSelect) {
        destinationTomSelect.clear();
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function renderMultiDayForecast(forecast) {
    const contentEl = document.getElementById('multiDayWeatherContent');
    const subtitleEl = document.getElementById('multiDayWeatherSubtitle');
    const retryBtn = document.getElementById('retryWeatherBtn');
    if (!contentEl || !subtitleEl) return;

    if (!forecast || !forecast.available || !Array.isArray(forecast.days) || !forecast.days.length) {
        const message = (forecast && forecast.message)
            ? forecast.message
            : 'Prakiraan cuaca multi-hari sementara tidak tersedia.';
        subtitleEl.textContent = 'Koneksi prakiraan cuaca tidak tersedia atau di luar rentang Open-Meteo.';
        if (retryBtn) retryBtn.classList.remove('hidden');
        contentEl.innerHTML = `
            <div class="col-span-full p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-500/10 border border-amber-200/70 dark:border-amber-500/30 text-xs text-amber-900 dark:text-amber-200 flex items-center gap-3">
                <span class="text-xl shrink-0">⚠️</span>
                <p class="font-medium leading-relaxed">${escapeHtml(message)}</p>
            </div>
        `;
        return;
    }

    if (retryBtn) retryBtn.classList.add('hidden');
    const locLabel = forecast.location_label ? ` di sekitar ${forecast.location_label}` : '';
    subtitleEl.textContent = `Prakiraan ${forecast.days.length} hari (${forecast.start_date} s.d. ${forecast.end_date})${locLabel}`;

    contentEl.innerHTML = forecast.days.map(day => {
        const tempLabel = (day.temp_min !== null && day.temp_max !== null && day.temp_min !== undefined && day.temp_max !== undefined)
            ? `${Math.round(day.temp_min)}° / ${Math.round(day.temp_max)}°`
            : (day.temperature !== null && day.temperature !== undefined ? `${Math.round(day.temperature)}°C` : '—');
        const rainBadge = (day.precipitation_probability !== null && day.precipitation_probability !== undefined && day.precipitation_probability > 0)
            ? `<span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-sky-700 dark:text-sky-300 bg-sky-50 dark:bg-sky-500/15 px-1.5 py-0.5 rounded-md border border-sky-100 dark:border-sky-500/30">💧 ${escapeHtml(day.precipitation_probability)}%</span>`
            : '';

        return `
            <div class="p-3 rounded-2xl bg-gradient-to-br from-sky-50/80 to-white dark:from-slate-900/80 dark:to-slate-900/50 border border-sky-100 dark:border-slate-700 text-center space-y-1.5 hover:border-sky-300 dark:hover:border-sky-500/50 transition" title="${escapeHtml(day.description || '')}">
                <p class="text-[11px] font-extrabold text-slate-800 dark:text-slate-100 leading-tight">${escapeHtml(day.day_label || '')}</p>
                <p class="text-[10px] text-slate-400 dark:text-slate-500 leading-tight">${escapeHtml(day.date_label || day.date || '')}</p>
                <div class="text-2xl leading-none py-1">${escapeHtml(day.icon || '🌤️')}</div>
                <p class="text-xs font-extrabold text-slate-900 dark:text-white tabular-nums">${escapeHtml(tempLabel)}</p>
                <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate">${escapeHtml(day.description || '')}</p>
                ${rainBadge ? `<div class="pt-0.5">${rainBadge}</div>` : ''}
            </div>
        `;
    }).join('');
}

function loadItineraryWeather() {
    const weatherBoxes = document.querySelectorAll('[data-weather-item-id]');
    const multiDaySection = document.getElementById('multiDayWeatherSection');
    if (!weatherBoxes.length && !multiDaySection) return;

    const retryBtn = document.getElementById('retryWeatherBtn');
    const contentEl = document.getElementById('multiDayWeatherContent');
    if (retryBtn) retryBtn.classList.add('hidden');
    if (contentEl && multiDaySection) {
        contentEl.innerHTML = Array.from({ length: 4 }, () =>
            '<div class="h-24 rounded-2xl bg-slate-100 dark:bg-slate-700/70 animate-pulse border border-slate-200/60 dark:border-slate-700"></div>'
        ).join('');
    }

    const weatherUrl = '{{ route("itineraries.weather", $itinerary) }}';

    fetch(weatherUrl, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(res => {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return res.json();
    })
    .then(data => {
        if (data.status !== 'success' || !data.weather) {
            throw new Error('Data format error');
        }

        renderMultiDayForecast(data.forecast);

        weatherBoxes.forEach(box => {
            const itemId = box.getAttribute('data-weather-item-id');
            const w = data.weather[itemId];

            if (!w || !w.available) {
                const msg = (w && w.message) ? w.message : 'Cuaca tidak tersedia';
                box.innerHTML = `
                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-slate-100/90 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700 text-[11px] text-slate-400 cursor-help" title="${escapeHtml(msg)}">
                        <span>☁️</span>
                        <span class="font-medium text-slate-500 dark:text-slate-400">Cuaca tdk tersedia</span>
                    </div>
                `;
                return;
            }

            // Hitung teks suhu
            let tempText = '';
            if (w.temp_min !== null && w.temp_max !== null && w.temp_min !== undefined && w.temp_max !== undefined) {
                tempText = `${Math.round(w.temp_min)}° - ${Math.round(w.temp_max)}°C`;
            } else if (w.temperature !== null && w.temperature !== undefined) {
                tempText = `${Math.round(w.temperature)}°C`;
            }

            // Sub-label konteks tanggal/forecast
            let subLabel = '';
            if (w.is_forecast && w.date_label) {
                subLabel = `Prakiraan ${w.date_label}`;
            } else if (w.fallback_current) {
                subLabel = 'Cuaca saat ini';
            } else {
                subLabel = 'Prakiraan cuaca';
            }

            // Tooltip info lengkap
            let tooltipParts = [w.description];
            if (tempText) tooltipParts.push(tempText);
            if (w.precipitation_probability !== null && w.precipitation_probability !== undefined) {
                tooltipParts.push(`Peluang hujan: ${w.precipitation_probability}%`);
            }
            if (w.wind_speed !== null && w.wind_speed !== undefined) {
                tooltipParts.push(`Angin: ${w.wind_speed} km/h`);
            }
            if (w.humidity !== null && w.humidity !== undefined) {
                tooltipParts.push(`Kelembapan: ${w.humidity}%`);
            }

            // Peluang hujan badge
            let precipBadge = '';
            if (w.precipitation_probability !== null && w.precipitation_probability !== undefined && w.precipitation_probability > 0) {
                precipBadge = `<span class="inline-flex items-center gap-0.5 text-[10px] font-semibold text-blue-700 dark:text-blue-300 bg-blue-50 dark:bg-blue-500/15 px-1.5 py-0.5 rounded-md border border-blue-100/80 dark:border-blue-500/30">💧 ${w.precipitation_probability}%</span>`;
            }

            box.innerHTML = `
                <div class="inline-flex items-center gap-2.5 px-3 py-1.5 rounded-xl bg-gradient-to-r from-sky-50/90 to-blue-50/70 dark:from-sky-950/60 dark:to-blue-950/50 border border-sky-100/90 dark:border-sky-500/25 text-xs text-slate-700 dark:text-slate-200 shadow-2xs hover:border-sky-300 dark:hover:border-sky-500/50 hover:shadow-xs transition group cursor-default" title="${escapeHtml(tooltipParts.join(' • '))}">
                    <span class="text-xl leading-none select-none">${escapeHtml(w.icon || '🌤️')}</span>
                    <div class="flex flex-col text-left">
                        <div class="flex items-center gap-1.5 leading-tight">
                            <span class="font-extrabold text-slate-900 dark:text-white text-xs">${escapeHtml(tempText)}</span>
                            <span class="text-[11px] font-semibold text-slate-600 dark:text-slate-300 truncate max-w-[130px] sm:max-w-[170px]">${escapeHtml(w.description || '')}</span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[10px] text-slate-400 mt-0.5">
                            <span class="text-sky-700 dark:text-sky-300 font-medium">${escapeHtml(subLabel)}</span>
                            ${precipBadge}
                        </div>
                    </div>
                </div>
            `;
        });
    })
    .catch(err => {
        console.warn('Weather fetch error:', err);
        renderMultiDayForecast({
            available: false,
            message: 'Koneksi ke layanan cuaca terputus. Silakan periksa jaringan Anda lalu klik Coba Lagi.'
        });
        weatherBoxes.forEach(box => {
            box.innerHTML = `
                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-slate-100 dark:bg-slate-800 border border-slate-200/70 dark:border-slate-700 text-[11px] text-slate-400">
                    <span>☁️</span>
                    <span>Cuaca tdk tersedia</span>
                </div>
            `;
        });
    });
}

let itineraryMapController = null;

function initItineraryMap() {
    const mapDays = @json($mapDays);
    const basemaps = @json($basemaps);
    const defaultBasemap = @json($defaultBasemap);

    if (!document.getElementById('itinerary-map')) return;

    if (window.TripinMap && typeof window.TripinMap.initItineraryRouteMap === 'function') {
        itineraryMapController = window.TripinMap.initItineraryRouteMap({
            mapId: 'itinerary-map',
            fallbackId: 'itinerary-map-fallback',
            warningId: 'itinerary-map-tile-warning',
            dayRoutes: mapDays,
            onDayChange(day) {
                document.querySelectorAll('[data-map-day-filter]').forEach(button => {
                    const active = button.dataset.mapDayFilter === day;
                    button.setAttribute('aria-pressed', String(active));
                    if (active) {
                        const row = button.parentElement;
                        const left = button.getBoundingClientRect().left - row.getBoundingClientRect().left;
                        if (left < 0 || left + button.offsetWidth > row.clientWidth) {
                            row.scrollLeft += left - (row.clientWidth - button.offsetWidth) / 2;
                        }
                    }
                });
            },
            basemaps,
            defaultBasemap,
        });
    } else {
        document.getElementById('itinerary-map')?.classList.add('hidden');
        document.getElementById('itinerary-map-fallback')?.classList.remove('hidden');
    }
}

function focusItineraryStop(itemId) {
    if (itineraryMapController && typeof itineraryMapController.focusStop === 'function') {
        itineraryMapController.focusStop(itemId);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    initDestinationTomSelect();
    initItineraryMap();
    loadItineraryWeather();

    @if($aiEnabled && $itinerary->items->isNotEmpty())
    (function () {
        const btn = document.getElementById('aiAnalyzeBtn');
        const btnLabel = document.getElementById('aiAnalyzeBtnLabel');
        const loader = document.getElementById('aiAssistantLoader');
        const content = document.getElementById('aiAssistantContent');
        const errorBox = document.getElementById('aiAssistantError');
        const metaEl = document.getElementById('aiAssistantMeta');
        if (!btn || !content) return;

        function populateList(id, items, fallback) {
            const ul = document.getElementById(id);
            if (!ul) return;
            ul.innerHTML = '';
            const list = Array.isArray(items) && items.length ? items : [fallback];
            list.forEach(function (entry) {
                const li = document.createElement('li');
                li.textContent = entry;
                ul.appendChild(li);
            });
        }

        btn.addEventListener('click', function () {
            const shouldRefresh = btn.getAttribute('data-refresh') === '1';
            btn.disabled = true;
            btnLabel.textContent = 'Menganalisis...';
            errorBox.classList.add('hidden');
            if (loader) loader.classList.remove('hidden');

            fetch('{{ route('ai.itineraries.analyze', $itinerary) }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ refresh: shouldRefresh })
            })
            .then(function (res) { return res.json().then(function (body) { return { ok: res.ok, body: body }; }); })
            .then(function (res) {
                if (loader) loader.classList.add('hidden');

                if (!res.ok || res.body.status !== 'success') {
                    errorBox.textContent = (res.body && res.body.message) ? res.body.message : 'Gagal menganalisis rencana perjalanan.';
                    errorBox.classList.remove('hidden');
                    return;
                }

                const data = res.body.data;
                document.getElementById('aiScoreValue').textContent = data.schedule_score;
                document.getElementById('aiScheduleStatus').textContent = data.schedule_status;
                document.getElementById('aiSummaryText').textContent = data.summary;
                populateList('aiScheduleTips', data.schedule_tips, 'Jadwal sudah cukup seimbang.');
                populateList('aiWeatherAdvice', data.weather_advice, 'Pantau cuaca pagi hari sebelum berangkat.');
                populateList('aiBudgetTips', data.budget_tips, 'Siapkan dana cadangan 10-15% untuk biaya tak terduga.');
                populateList('aiPackingList', data.packing_list, 'Pakaian nyaman, air minum, dan powerbank.');

                metaEl.textContent = 'Terakhir dianalisis: ' + data.analyzed_at + ' · Packing list otomatis disertakan saat Cetak & Ekspor PDF.';
                content.classList.remove('hidden');
                btn.setAttribute('data-refresh', '1');
                btnLabel.textContent = 'Analisis Ulang ✨';
            })
            .catch(function () {
                if (loader) loader.classList.add('hidden');
                errorBox.textContent = 'Terjadi gangguan jaringan saat menghubungi Trippin Assistant.';
                errorBox.classList.remove('hidden');
            })
            .finally(function () {
                btn.disabled = false;
                if (btnLabel.textContent === 'Menganalisis...') {
                    btnLabel.textContent = btn.getAttribute('data-refresh') === '1' ? 'Analisis Ulang ✨' : 'Analisis Rencana ✨';
                }
            });
        });
    })();
    @endif
});
</script>
@endsection
