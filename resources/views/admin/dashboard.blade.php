@extends('layouts.admin')

@section('title', 'Admin Dashboard — Tripin Control Center')

@section('content')
<div class="max-w-7xl mx-auto space-y-4 sm:space-y-8">
    <!-- Header Greeting -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white dark:bg-slate-800 p-4 sm:p-8 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-xs font-bold uppercase tracking-wider mb-2">
                <span>🛡️</span> Mode Kontrol Penuh Administrator
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white tracking-tight">Selamat Datang, {{ auth()->user()->name }}!</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">Pantau seluruh pengguna, kelola semua rencana perjalanan, dan kontrol data destinasi secara terpusat.</p>
        </div>
        <div class="flex items-center gap-2 sm:gap-3">
            <a href="{{ route('admin.destinations.import-maps') }}"
                class="inline-flex items-center justify-center min-h-11 sm:min-h-0 gap-2 px-2 sm:px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition">
                <span>🗺️ Ambil dari Maps</span>
            </a>
            <a href="{{ route('admin.destinations.create') }}"
                class="inline-flex items-center justify-center min-h-11 sm:min-h-0 gap-2 px-2 sm:px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition">
                <span>+ Destinasi Manual</span>
            </a>
        </div>
    </div>

    <!-- 4 Stats Counters -->
    <div class="admin-stats grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-5">
        <!-- Total Users -->
        <a href="{{ route('admin.users.index') }}" class="group bg-white dark:bg-slate-800 p-6 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs hover:border-indigo-400 dark:hover:border-indigo-400 hover:shadow-md transition flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 dark:text-slate-400 uppercase tracking-wider">Total Pengguna</p>
                <p class="text-3xl font-extrabold text-slate-900 dark:text-white mt-1.5 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition">{{ $stats['total_users'] }}</p>
                <span class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 block">Kelola Pengguna →</span>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 flex items-center justify-center text-2xl font-bold">
                👥
            </div>
        </a>

        <!-- Total Destinations -->
        <a href="{{ route('admin.destinations.index') }}" class="group bg-white dark:bg-slate-800 p-6 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs hover:border-emerald-400 dark:hover:border-emerald-400 hover:shadow-md transition flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 dark:text-slate-400 uppercase tracking-wider">Total Destinasi</p>
                <p class="text-3xl font-extrabold text-slate-900 dark:text-white mt-1.5 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition">{{ $stats['total_destinations'] }}</p>
                <span class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 block">Katalog Lengkap →</span>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center text-2xl font-bold">
                🏝️
            </div>
        </a>

        <!-- Total Itineraries -->
        <a href="{{ route('admin.itineraries.index') }}" class="group bg-white dark:bg-slate-800 p-6 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs hover:border-sky-400 dark:hover:border-sky-400 hover:shadow-md transition flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 dark:text-slate-400 uppercase tracking-wider">Semua Itinerary</p>
                <p class="text-3xl font-extrabold text-slate-900 dark:text-white mt-1.5 group-hover:text-sky-600 dark:group-hover:text-sky-400 transition">{{ $stats['total_itineraries'] }}</p>
                <span class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 block">Pantau Rencana Wisata →</span>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-300 flex items-center justify-center text-2xl font-bold">
                🗺️
            </div>
        </a>

        <!-- Total Reviews -->
        <a href="{{ route('admin.reviews.index') }}" class="group bg-white dark:bg-slate-800 p-6 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs hover:border-amber-400 dark:hover:border-amber-400 hover:shadow-md transition flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 dark:text-slate-400 uppercase tracking-wider">Total Ulasan</p>
                <p class="text-3xl font-extrabold text-slate-900 dark:text-white mt-1.5 group-hover:text-amber-600 dark:group-hover:text-amber-400 transition">{{ $stats['total_reviews'] }}</p>
                <span class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 block">Moderasi Ulasan →</span>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300 flex items-center justify-center text-2xl font-bold">
                ⭐
            </div>
        </a>
    </div>

    <!-- Dashboard Analitik Interaktif (Chart.js) -->
    <section
        id="analyticsSection"
        data-endpoint="{{ route('admin.analytics.data') }}"
        class="space-y-6"
    >
        <!-- Header Analitik + Filter Periode -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="text-lg sm:text-xl font-black text-slate-900 dark:text-white tracking-tight">Analitik & Statistik</h2>
                    <span
                        id="analyticsLoadingBadge"
                        class="hidden inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300"
                    >
                        Memuat data...
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Visualisasi distribusi kategori destinasi, kepuasan wisatawan, dan tren pertumbuhan data platform.</p>
            </div>

            <div class="flex items-center gap-2">
                <label for="analyticsMonthsFilter" class="text-xs font-bold text-slate-500 dark:text-slate-400">Periode:</label>
                <select
                    id="analyticsMonthsFilter"
                    class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold text-slate-700 dark:text-slate-200 focus:outline-none focus:ring-2 focus:ring-emerald-500"
                >
                    <option value="3">3 Bulan Terakhir</option>
                    <option value="6" selected>6 Bulan Terakhir</option>
                    <option value="12">12 Bulan Terakhir</option>
                </select>
            </div>
        </div>

        <!-- Error Banner -->
        <div
            id="analyticsErrorBanner"
            class="hidden p-4 rounded-2xl bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-500/30 text-rose-700 dark:text-rose-200 text-xs font-semibold"
        ></div>

        <!-- Baris 1: Distribusi Kategori & Rating Kepuasan -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Grafik 1: Distribusi Destinasi per Kategori -->
            <div class="lg:col-span-5 bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-xs flex flex-col">
                <div class="flex items-start justify-between gap-2 pb-4 border-b border-slate-100 dark:border-slate-700">
                    <div>
                        <h3 class="font-extrabold text-slate-900 dark:text-white text-sm">Distribusi Destinasi</h3>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">Berdasarkan kategori wisata</p>
                    </div>
                    <span
                        id="analyticsTotalDestinations"
                        class="px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold flex-shrink-0"
                    >
                        0 destinasi
                    </span>
                </div>
                <div class="relative h-64 mt-4 flex-1">
                    <canvas id="chartCategoryDistribution"></canvas>
                </div>
            </div>

            <!-- Grafik 2: Rata-rata Rating Kepuasan Wisatawan -->
            <div class="lg:col-span-7 bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-xs flex flex-col">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100 dark:border-slate-700">
                    <div>
                        <div class="flex items-center gap-2">
                            <h3 class="font-extrabold text-slate-900 dark:text-white text-sm">Rating Kepuasan Wisatawan</h3>
                            <span
                                id="analyticsOverallRating"
                                class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300 text-[11px] font-bold"
                            >
                                ★ 0.0 / 5.0
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">
                            Total ulasan tercatat: <span id="analyticsReviewCount" class="font-semibold text-slate-600 dark:text-slate-300">0 ulasan</span>
                        </p>
                    </div>

                    <div class="inline-flex items-center gap-1.5">
                        <button
                            type="button"
                            data-rating-mode="category"
                            class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer"
                        >
                            Per Kategori
                        </button>
                        <button
                            type="button"
                            data-rating-mode="stars"
                            class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer"
                        >
                            Bintang 1–5
                        </button>
                    </div>
                </div>
                <div class="relative h-64 mt-4 flex-1">
                    <canvas id="chartSatisfactionRating"></canvas>
                </div>
            </div>
        </div>

        <!-- Baris 2: Statistik Pertumbuhan Data -->
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-xs">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100 dark:border-slate-700">
                <div>
                    <h3 class="font-extrabold text-slate-900 dark:text-white text-sm">Statistik Pertumbuhan Data</h3>
                    <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">Perkembangan pengguna, destinasi, itinerary, dan ulasan</p>
                </div>

                <div class="inline-flex items-center gap-1.5">
                    <button
                        type="button"
                        data-growth-mode="monthly"
                        class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer"
                    >
                        Bulanan
                    </button>
                    <button
                        type="button"
                        data-growth-mode="cumulative"
                        class="px-3 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer"
                    >
                        Kumulatif
                    </button>
                </div>
            </div>
            <div class="relative h-72 mt-4">
                <canvas id="chartDataGrowth"></canvas>
            </div>
        </div>
    </section>

    <!-- Recent Activities Grid (Users, Itineraries, Reviews) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Pengguna Baru -->
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-4 sm:p-6 space-y-4 shadow-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                    <span>👥</span> Pengguna Baru
                </h3>
                <a href="{{ route('admin.users.index') }}" class="text-xs font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300">Lihat Semua</a>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-700">
                @forelse($latestUsers as $u)
                    <div class="py-3 flex items-center justify-between">
                        <div class="flex items-center gap-3 overflow-hidden">
                            <div class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold flex items-center justify-center text-xs flex-shrink-0">
                                {{ substr($u->name, 0, 1) }}
                            </div>
                            <div class="truncate">
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $u->name }}</p>
                                <p class="text-[10px] text-slate-400 dark:text-slate-500 truncate">{{ $u->email }}</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $u->role === 'admin' ? 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300' }}">
                            {{ $u->role }}
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 dark:text-slate-500 py-4 text-center">Belum ada pengguna terdaftar.</p>
                @endforelse
            </div>
        </div>

        <!-- Itinerary Baru -->
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-4 sm:p-6 space-y-4 shadow-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                    <span>📅</span> Itinerary Terbaru
                </h3>
                <a href="{{ route('admin.itineraries.index') }}" class="text-xs font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300">Lihat Semua</a>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-700">
                @forelse($latestItineraries as $itn)
                    <div class="py-3 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('admin.itineraries.show', $itn) }}" class="text-xs font-bold text-slate-800 dark:text-slate-100 hover:text-emerald-600 dark:hover:text-emerald-400 line-clamp-2 wrap-anywhere">
                                {{ $itn->title }}
                            </a>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 flex-shrink-0">
                                {{ $itn->items_count }} stop
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-400 dark:text-slate-500">
                            <span>Oleh: {{ $itn->user?->name ?? 'Anonim' }}</span>
                            <span>{{ $itn->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 dark:text-slate-500 py-4 text-center">Belum ada itinerary dibuat.</p>
                @endforelse
            </div>
        </div>

        <!-- Ulasan Terbaru -->
        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-4 sm:p-6 space-y-4 shadow-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                <h3 class="font-extrabold text-slate-900 dark:text-white text-sm flex items-center gap-2">
                    <span>⭐</span> Ulasan Masuk
                </h3>
                <a href="{{ route('admin.reviews.index') }}" class="text-xs font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300">Lihat Semua</a>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-700">
                @forelse($latestReviews as $rev)
                    <div class="py-3 space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800 dark:text-slate-100 truncate">{{ $rev->destination?->name ?? 'Destinasi' }}</span>
                            <span class="text-xs text-amber-500 font-bold">★ {{ $rev->rating }}</span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 italic">"{{ $rev->comment }}"</p>
                        <p class="text-[10px] text-slate-400 dark:text-slate-500">Oleh: {{ $rev->user?->name ?? 'Pengguna' }}</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 dark:text-slate-500 py-4 text-center">Belum ada ulasan.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
