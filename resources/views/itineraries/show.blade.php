@extends('layouts.app')

@section('title', 'Builder: ' . $itinerary->title . ' — Tripin')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Breadcrumbs -->
    <nav class="flex items-center text-xs font-semibold text-slate-500 dark:text-slate-400 gap-2">
        <a href="{{ route('itineraries.index') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">Rencana Perjalanan</a>
        <span>/</span>
        <span class="text-slate-800 dark:text-slate-200 truncate">{{ $itinerary->title }}</span>
    </nav>

    <!-- Builder Header -->
    <div class="bg-white dark:bg-slate-800 p-6 sm:p-8 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-6">
        <div class="space-y-2">
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300">
                    Itinerary Builder
                </span>
                @if($itinerary->start_date)
                    <span class="text-xs font-semibold text-slate-400 dark:text-slate-400">
                        {{ $itinerary->start_date->format('d M Y') }}
                        @if($itinerary->end_date)
                            - {{ $itinerary->end_date->format('d M Y') }}
                        @endif
                    </span>
                @endif
            </div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">{{ $itinerary->title }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Total {{ $itinerary->items->count() }} destinasi tersusun dalam rencana ini
            </p>
        </div>

        <div class="flex items-center gap-3">
            <button type="button" onclick="openAddDestinationModal()"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl font-bold text-xs sm:text-sm text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition transform hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Tambah Destinasi</span>
            </button>

            <form action="{{ route('itineraries.destroy', $itinerary) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus itinerary ini?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="p-3 rounded-2xl text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-500/15 hover:bg-rose-100 dark:hover:bg-rose-500/25 transition" title="Hapus Itinerary">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </button>
            </form>
        </div>
    </div>

    <!-- Days Container -->
    @if(count($dayRoutes) > 0)
        <!-- Interactive Route Polyline Map -->
        <section id="itineraryRouteMapSection" class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-6 sm:p-7 space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-3 border-b border-slate-100 dark:border-slate-700">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">Peta Rute Perjalanan</h2>
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">
                            Polyline • Basemap Switcher
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Garis lintasan perjalanan antartitik singgah dengan pin marker bernomor. Gunakan ikon layer di kanan atas peta untuk berganti basemap.
                    </p>
                </div>

                <div class="flex items-center gap-1.5 flex-wrap" role="tablist" aria-label="Filter hari pada peta">
                    <button type="button" data-map-day-filter="all" onclick="filterItineraryMapDay('all')"
                        class="map-day-tab px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-900 dark:bg-emerald-600 text-white transition">
                        Semua Hari
                    </button>
                    @foreach($mapDays as $mapDay)
                        <button type="button" data-map-day-filter="{{ $mapDay['day_number'] }}" onclick="filterItineraryMapDay('{{ $mapDay['day_number'] }}')"
                            class="map-day-tab inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-200 dark:hover:bg-slate-600 transition">
                            <span class="w-2 h-2 rounded-full" style="background-color: {{ $mapDay['color'] }};"></span>
                            Hari {{ $mapDay['day_number'] }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div id="itinerary-map-tile-warning" class="hidden p-3 rounded-xl bg-amber-50 dark:bg-amber-500/10 border border-amber-200/80 dark:border-amber-500/30 text-[11px] font-medium text-amber-800 dark:text-amber-200 flex items-center gap-2">
                <span>⚠️</span>
                <span>Sebagian tile peta gagal dimuat. Periksa koneksi internet Anda atau coba ganti basemap di sudut kanan atas peta.</span>
            </div>

            <div class="relative w-full h-80 sm:h-96 rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700">
                <div id="itinerary-map" class="w-full h-full z-10"></div>
                <div id="itinerary-map-fallback" class="hidden absolute inset-0 bg-slate-100 dark:bg-slate-900 flex items-center justify-center text-center p-6 z-20">
                    <div class="space-y-2">
                        <span class="text-3xl">🗺️</span>
                        <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Peta rute sementara tidak tersedia</p>
                        <p class="text-xs text-slate-500 dark:text-slate-400">Periksa koneksi internet Anda atau pastikan destinasi memiliki koordinat yang valid.</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500 dark:text-slate-400">
                <div class="flex flex-wrap items-center gap-3">
                    @foreach($mapDays as $mapDay)
                        <span class="inline-flex items-center gap-1.5 font-semibold">
                            <span class="w-2.5 h-2.5 rounded-full" style="background-color: {{ $mapDay['color'] }};"></span>
                            Hari {{ $mapDay['day_number'] }}: {{ count($mapDay['stops']) }} titik
                            @if($mapDay['total_distance'] > 0)
                                ({{ $mapDay['total_distance'] }} km)
                            @endif
                        </span>
                    @endforeach
                </div>
                <span class="text-slate-400 dark:text-slate-500">OpenStreetMap • OpenTopoMap • CartoDB</span>
            </div>
        </section>

        <!-- Multi-Day Weather Forecast Widget (Async Loaded) -->
        <section id="multiDayWeatherSection" class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-6 sm:p-7 space-y-4">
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
                    class="hidden self-start sm:self-center inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 text-xs font-bold transition">
                    <span>↻</span> Coba Lagi
                </button>
            </div>

            <div id="multiDayWeatherContent" class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-3">
                @for($i = 0; $i < 4; $i++)
                    <div class="h-24 rounded-2xl bg-slate-100 dark:bg-slate-700/70 animate-pulse border border-slate-200/60 dark:border-slate-700"></div>
                @endfor
            </div>
        </section>

        <div class="space-y-8">
            @foreach($dayRoutes as $day => $data)
                <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-6 sm:p-8 space-y-6">
                    <!-- Day Header with Stats -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-slate-100 dark:border-slate-700 gap-2">
                        <div class="flex items-center gap-3">
                            <span class="w-9 h-9 rounded-2xl bg-emerald-600 text-white flex items-center justify-center font-extrabold text-sm shadow-xs">
                                {{ $day }}
                            </span>
                            <div>
                                <h3 class="font-extrabold text-slate-900 dark:text-white text-lg">Hari ke-{{ $day }}</h3>
                                <p class="text-xs text-slate-400 dark:text-slate-400">{{ count($data['items']) }} Perhentian Destinasi</p>
                            </div>
                        </div>

                        <!-- Distance, Travel Time & Google Maps Route -->
                        <div class="flex flex-wrap items-center gap-2.5">
                            @if(!empty($data['google_maps_url']))
                                <a href="{{ $data['google_maps_url'] }}" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-2xl bg-blue-50 dark:bg-blue-500/15 hover:bg-blue-100 dark:hover:bg-blue-500/25 border border-blue-200/80 dark:border-blue-500/30 text-xs font-bold text-blue-700 dark:text-blue-300 transition">
                                    <span>↗</span> Rute di Google Maps
                                </a>
                            @endif

                            @if($data['total_distance'] > 0)
                                <div class="flex items-center gap-3 bg-slate-50 dark:bg-slate-900/60 px-4 py-2 rounded-2xl border border-slate-100 dark:border-slate-700">
                                    <div class="text-right">
                                        <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Total Jarak Antar Rute</p>
                                        <p class="text-xs font-extrabold text-indigo-700 dark:text-indigo-300">{{ $data['total_distance'] }} km</p>
                                    </div>
                                    <div class="w-px h-6 bg-slate-200 dark:bg-slate-700"></div>
                                    <div class="text-right">
                                        <p class="text-[10px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider">Estimasi Waktu Tempuh</p>
                                        <p class="text-xs font-extrabold text-emerald-700 dark:text-emerald-400">~{{ $data['total_travel_minutes'] }} menit</p>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- Items Sequence -->
                    <div class="space-y-4">
                        @foreach($data['items'] as $index => $item)
                            <!-- Destination Card -->
                            <div class="p-4 sm:p-5 rounded-2xl bg-slate-50/80 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700 hover:border-emerald-300 dark:hover:border-emerald-500/50 transition flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="flex items-start gap-4">
                                    <span class="w-7 h-7 rounded-xl bg-slate-900 dark:bg-emerald-600 text-white flex items-center justify-center text-xs font-bold flex-shrink-0 mt-0.5">
                                        {{ $item->order_in_day }}
                                    </span>
                                    <div class="space-y-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h4 class="font-extrabold text-slate-900 dark:text-white text-sm sm:text-base">
                                                <a href="{{ route('destinations.show', $item->destination) }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition" target="_blank" rel="noopener noreferrer">
                                                    {{ $item->destination->name }}
                                                </a>
                                            </h4>
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 uppercase">
                                                {{ $item->destination->category }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ $item->destination->location_name }}</p>
                                        @if($item->notes)
                                            <p class="text-xs text-emerald-700 dark:text-emerald-300 bg-emerald-50/80 dark:bg-emerald-500/15 px-2.5 py-1 rounded-lg border border-emerald-200/60 dark:border-emerald-500/30 inline-block mt-1">
                                                📝 {{ $item->notes }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                <!-- Weather & Actions Wrapper -->
                                <div class="flex flex-wrap items-center justify-between sm:justify-end gap-3 sm:gap-4 w-full sm:w-auto mt-2 sm:mt-0 pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-200/50 dark:border-slate-700/70">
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
                                    <div class="flex items-center gap-1.5 self-end sm:self-center">
                                        @if($item->destination && $item->destination->latitude !== null && $item->destination->longitude !== null)
                                            <button type="button" onclick="focusItineraryStop({{ $item->id }})"
                                                class="px-2.5 py-1.5 rounded-xl text-[11px] font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-500/15 hover:bg-emerald-100 dark:hover:bg-emerald-500/25 border border-emerald-200/70 dark:border-emerald-500/30 transition"
                                                title="Sorot titik ini di peta rute">
                                                📍 Peta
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

                            <!-- Sequential Distance Badge Between Items -->
                            @if(isset($data['routes'][$item->id]) && $data['routes'][$item->id])
                                @php $route = $data['routes'][$item->id]; @endphp
                                <div class="flex items-center justify-center my-2">
                                    <div class="px-3.5 py-1 rounded-full bg-indigo-50 dark:bg-indigo-500/15 border border-indigo-100 dark:border-indigo-500/30 text-[11px] font-bold text-indigo-700 dark:text-indigo-300 flex items-center gap-1.5 shadow-2xs">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                                        <span>Haversine: {{ $route['distance_km'] }} km • Estimasi: ~{{ $route['travel_minutes'] }} menit</span>
                                    </div>
                                </div>
                            @endif
                        @endforeach
                    </div>

                    <!-- Quick Add to this day button -->
                    <div class="pt-2 text-right">
                        <button type="button" onclick="openAddDestinationModal({{ $day }})"
                            class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300">
                            + Tambah destinasi ke Hari {{ $day }}
                        </button>
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="bg-white dark:bg-slate-800 rounded-3xl p-12 text-center border border-slate-200/80 dark:border-slate-700 space-y-4 max-w-md mx-auto">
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
</div>

<!-- Modal Tambah Destinasi -->
<div id="addDestinationModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-800 rounded-3xl max-w-md w-full p-6 sm:p-8 space-y-5 shadow-2xl border border-slate-200/80 dark:border-slate-700 relative">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
            <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Tambah Destinasi ke Itinerary</h3>
            <button type="button" onclick="closeAddDestinationModal()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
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
                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1">Ketik minimal 2 huruf untuk mencari destinasi di katalog atau dari peta.</p>
            </div>

            <div>
                <label for="modalDayNumber" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Hari ke- (Day Number) *</label>
                <input type="number" name="day_number" id="modalDayNumber" value="1" min="1" max="30" required
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
            </div>

            <div>
                <label for="modalNotes" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Catatan Khusus (Opsional)</label>
                <textarea name="notes" id="modalNotes" rows="2" placeholder="Contoh: Bawa kacamata hitam, berkumpul di lobi..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500"></textarea>
            </div>

            <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100 dark:border-slate-700">
                <button type="button" onclick="closeAddDestinationModal()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs">
                    Tambahkan ke Rencana
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let destinationTomSelect = null;

function initDestinationTomSelect() {
    const el = document.getElementById('destination_id');
    if (!el || !window.TomSelect || destinationTomSelect) return;

    destinationTomSelect = new TomSelect(el, {
        valueField: 'value',
        labelField: 'text',
        searchField: ['name', 'location_name', 'text'],
        placeholder: 'Ketik nama tempat (contoh: Kuta, Borobudur, Malioboro)...',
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
    document.getElementById('addDestinationModal').classList.remove('hidden');
    if (!destinationTomSelect) {
        initDestinationTomSelect();
    } else {
        destinationTomSelect.clear();
        destinationTomSelect.sync();
    }
}

function closeAddDestinationModal() {
    document.getElementById('addDestinationModal').classList.add('hidden');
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
        contentEl.className = 'block';
        contentEl.innerHTML = `
            <div class="p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-500/10 border border-amber-200/70 dark:border-amber-500/30 text-xs text-amber-900 dark:text-amber-200 flex items-center gap-3">
                <span class="text-xl shrink-0">⚠️</span>
                <p class="font-medium leading-relaxed">${escapeHtml(message)}</p>
            </div>
        `;
        return;
    }

    if (retryBtn) retryBtn.classList.add('hidden');
    const locLabel = forecast.location_label ? ` di sekitar ${forecast.location_label}` : '';
    subtitleEl.textContent = `Prakiraan ${forecast.days.length} hari (${forecast.start_date} s.d. ${forecast.end_date})${locLabel}`;

    const colClass = forecast.days.length <= 4
        ? 'grid grid-cols-2 sm:grid-cols-4 gap-3'
        : 'grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-3';
    contentEl.className = colClass;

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
        contentEl.className = 'grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-7 gap-3';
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
            basemaps,
            defaultBasemap,
        });
    } else {
        document.getElementById('itinerary-map')?.classList.add('hidden');
        document.getElementById('itinerary-map-fallback')?.classList.remove('hidden');
    }
}

function filterItineraryMapDay(day) {
    document.querySelectorAll('[data-map-day-filter]').forEach(btn => {
        const isActive = btn.getAttribute('data-map-day-filter') === String(day);
        btn.classList.toggle('bg-slate-900', isActive);
        btn.classList.toggle('dark:bg-emerald-600', isActive);
        btn.classList.toggle('text-white', isActive);
        btn.classList.toggle('bg-slate-100', !isActive);
        btn.classList.toggle('dark:bg-slate-700', !isActive);
        btn.classList.toggle('text-slate-700', !isActive);
        btn.classList.toggle('dark:text-slate-200', !isActive);
        btn.classList.toggle('hover:bg-slate-200', !isActive);
        btn.classList.toggle('dark:hover:bg-slate-600', !isActive);
    });

    if (itineraryMapController && typeof itineraryMapController.filterDay === 'function') {
        itineraryMapController.filterDay(day);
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
});
</script>
@endsection
