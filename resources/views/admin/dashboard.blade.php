@extends('layouts.admin')

@section('title', 'Admin Dashboard — Tripin Control Center')

@section('content')
<div class="max-w-7xl mx-auto space-y-8">
    <!-- Header Greeting -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-xs">
        <div>
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold uppercase tracking-wider mb-2">
                <span>🛡️</span> Mode Kontrol Penuh Administrator
            </div>
            <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Selamat Datang, {{ auth()->user()->name }}!</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">Pantau seluruh pengguna, kelola semua rencana perjalanan, dan kontrol data destinasi secara terpusat.</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.destinations.import-maps') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition">
                <span>🗺️ Ambil dari Maps</span>
            </a>
            <a href="{{ route('admin.destinations.create') }}"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                <span>+ Destinasi Manual</span>
            </a>
        </div>
    </div>

    <!-- 4 Stats Counters -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Total Users -->
        <a href="{{ route('admin.users.index') }}" class="group bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs hover:border-indigo-400 hover:shadow-md transition flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Pengguna</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-1.5 group-hover:text-indigo-600 transition">{{ $stats['total_users'] }}</p>
                <span class="text-[11px] text-slate-400 mt-1 block">Kelola Pengguna →</span>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl font-bold">
                👥
            </div>
        </a>

        <!-- Total Destinations -->
        <a href="{{ route('admin.destinations.index') }}" class="group bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs hover:border-emerald-400 hover:shadow-md transition flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Destinasi</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-1.5 group-hover:text-emerald-600 transition">{{ $stats['total_destinations'] }}</p>
                <span class="text-[11px] text-slate-400 mt-1 block">Katalog Lengkap →</span>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl font-bold">
                🏝️
            </div>
        </a>

        <!-- Total Itineraries -->
        <a href="{{ route('admin.itineraries.index') }}" class="group bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs hover:border-sky-400 hover:shadow-md transition flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Semua Itinerary</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-1.5 group-hover:text-sky-600 transition">{{ $stats['total_itineraries'] }}</p>
                <span class="text-[11px] text-slate-400 mt-1 block">Pantau Rencana Wisata →</span>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center text-2xl font-bold">
                🗺️
            </div>
        </a>

        <!-- Total Reviews -->
        <a href="{{ route('admin.reviews.index') }}" class="group bg-white p-6 rounded-3xl border border-slate-200/80 shadow-xs hover:border-amber-400 hover:shadow-md transition flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Ulasan</p>
                <p class="text-3xl font-extrabold text-slate-900 mt-1.5 group-hover:text-amber-600 transition">{{ $stats['total_reviews'] }}</p>
                <span class="text-[11px] text-slate-400 mt-1 block">Moderasi Ulasan →</span>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl font-bold">
                ⭐
            </div>
        </a>
    </div>

    <!-- Recent Activities Grid (Users, Itineraries, Reviews) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Pengguna Baru -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4 shadow-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                    <span>👥</span> Pengguna Baru
                </h3>
                <a href="{{ route('admin.users.index') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700">Lihat Semua</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($latestUsers as $u)
                    <div class="py-3 flex items-center justify-between">
                        <div class="flex items-center gap-3 overflow-hidden">
                            <div class="w-8 h-8 rounded-xl bg-slate-100 text-slate-700 font-bold flex items-center justify-center text-xs flex-shrink-0">
                                {{ substr($u->name, 0, 1) }}
                            </div>
                            <div class="truncate">
                                <p class="text-xs font-bold text-slate-800 truncate">{{ $u->name }}</p>
                                <p class="text-[10px] text-slate-400 truncate">{{ $u->email }}</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $u->role === 'admin' ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $u->role }}
                        </span>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-4 text-center">Belum ada pengguna terdaftar.</p>
                @endforelse
            </div>
        </div>

        <!-- Itinerary Baru -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4 shadow-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                    <span>📅</span> Itinerary Terbaru
                </h3>
                <a href="{{ route('admin.itineraries.index') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700">Lihat Semua</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($latestItineraries as $itn)
                    <div class="py-3 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <a href="{{ route('admin.itineraries.show', $itn) }}" class="text-xs font-bold text-slate-800 hover:text-emerald-600 truncate">
                                {{ $itn->title }}
                            </a>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 flex-shrink-0">
                                {{ $itn->items_count }} stop
                            </span>
                        </div>
                        <div class="flex items-center justify-between text-[11px] text-slate-400">
                            <span>Oleh: {{ $itn->user?->name ?? 'Anonim' }}</span>
                            <span>{{ $itn->created_at->diffForHumans() }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-4 text-center">Belum ada itinerary dibuat.</p>
                @endforelse
            </div>
        </div>

        <!-- Ulasan Terbaru -->
        <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4 shadow-xs">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                <h3 class="font-extrabold text-slate-900 text-sm flex items-center gap-2">
                    <span>⭐</span> Ulasan Masuk
                </h3>
                <a href="{{ route('admin.reviews.index') }}" class="text-xs font-bold text-emerald-600 hover:text-emerald-700">Lihat Semua</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse($latestReviews as $rev)
                    <div class="py-3 space-y-1">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800 truncate">{{ $rev->destination?->name ?? 'Destinasi' }}</span>
                            <span class="text-xs text-amber-500 font-bold">★ {{ $rev->rating }}</span>
                        </div>
                        <p class="text-xs text-slate-500 line-clamp-2 italic">"{{ $rev->comment }}"</p>
                        <p class="text-[10px] text-slate-400">Oleh: {{ $rev->user?->name ?? 'Pengguna' }}</p>
                    </div>
                @empty
                    <p class="text-xs text-slate-400 py-4 text-center">Belum ada ulasan.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
