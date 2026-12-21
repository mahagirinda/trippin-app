@extends('layouts.admin')

@section('title', 'Admin — Kelola Destinasi Tripin')

@section('content')
<div class="max-w-7xl mx-auto space-y-4 sm:space-y-8">
    <!-- Top Stats Counters -->
    <div class="admin-stats grid grid-cols-3 gap-2 sm:gap-6">
        <div class="bg-white dark:bg-slate-800 p-6 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Destinasi</p>
                <p class="text-3xl font-extrabold text-slate-900 dark:text-white mt-1">{{ $stats['total_destinations'] }}</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center text-2xl font-bold">
                🏝️
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-6 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Wisatawan</p>
                <p class="text-3xl font-extrabold text-slate-900 dark:text-white mt-1">{{ $stats['total_users'] }}</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 flex items-center justify-center text-2xl font-bold">
                👥
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-6 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Ulasan</p>
                <p class="text-3xl font-extrabold text-slate-900 dark:text-white mt-1">{{ $stats['total_reviews'] }}</p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300 flex items-center justify-center text-2xl font-bold">
                ⭐
            </div>
        </div>
    </div>

    <!-- Management Card -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs overflow-hidden space-y-6 p-4 sm:p-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">Manajemen Destinasi Wisata</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Tambah, perbarui, dan pantau seluruh data destinasi</p>
            </div>
            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-center gap-2.5">
                <a href="{{ route('admin.destinations.import-maps') }}"
                    class="inline-flex justify-center min-h-11 sm:min-h-0 items-center gap-1.5 px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-500/15 hover:bg-emerald-100 dark:hover:bg-emerald-500/25 border border-emerald-200 dark:border-emerald-500/30 transition">
                    <span>🗺️ Ambil dari Maps</span>
                </a>
                <a href="{{ route('admin.destinations.create') }}"
                    class="inline-flex justify-center min-h-11 sm:min-h-0 items-center gap-1.5 px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition">
                    <span>+ Tambah Destinasi Baru</span>
                </a>
            </div>
        </div>

        <!-- Search Bar in Admin -->
        <form action="{{ route('admin.destinations.index') }}" method="GET" class="admin-filter flex gap-2 max-w-md">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Nama atau lokasi"
                class="flex-1 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-emerald-600 text-white text-xs font-bold hover:bg-slate-800 dark:hover:bg-emerald-700">
                Filter
            </button>
            @if(request('q'))
                <a href="{{ route('admin.destinations.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-200 text-xs font-semibold hover:bg-slate-200 dark:hover:bg-slate-600">
                    Reset
                </a>
            @endif
        </form>

        <!-- Table -->
        <div class="@container overflow-x-auto">
            <table class="record-table w-full text-left text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-slate-700 dark:text-slate-300 uppercase font-bold text-[11px] tracking-wider border-b border-slate-200 dark:border-slate-700">
                    <tr>
                        <th class="px-4 py-3.5">Destinasi</th>
                        <th class="px-4 py-3.5">Kategori</th>
                        <th class="px-4 py-3.5">Lokasi</th>
                        <th class="px-4 py-3.5">Koordinat</th>
                        <th class="px-4 py-3.5">Tiket</th>
                        <th class="px-4 py-3.5">Ulasan</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($destinations as $item)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/40 transition">
                            <td class="px-4 py-4 font-bold text-slate-900 dark:text-white">
                                <a href="{{ route('destinations.show', $item) }}" target="_blank" class="hover:text-emerald-600 dark:hover:text-emerald-400 flex items-center gap-2">
                                    <span>{{ $item->name }}</span>
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                </a>
                            </td>
                            <td data-label="Kategori" class="px-4 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 uppercase">
                                    {{ $item->category }}
                                </span>
                            </td>
                            <td data-label="Lokasi" class="px-4 py-4 text-xs">{{ $item->location_name }}</td>
                            <td data-label="Koordinat" class="px-4 py-4 text-[11px] font-mono text-slate-500 dark:text-slate-400">
                                {{ $item->latitude }}, {{ $item->longitude }}
                            </td>
                            <td data-label="Tiket" class="px-4 py-4 font-semibold text-slate-800 dark:text-slate-100">
                                {{ $item->price_estimate ? 'Rp ' . number_format($item->price_estimate, 0, ',', '.') : 'Gratis' }}
                            </td>
                            <td data-label="Ulasan" class="px-4 py-4">
                                <span class="font-bold text-slate-800 dark:text-slate-100">{{ $item->average_rating }} ★</span>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500">({{ $item->reviews_count }})</span>
                            </td>
                            <td class="px-4 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.destinations.edit', $item) }}" class="px-3 py-1.5 rounded-lg text-xs font-bold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-500/15 transition">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.destinations.destroy', $item) }}" method="POST" onsubmit="return confirm('Hapus permanen destinasi ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/15 transition">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400 dark:text-slate-500 text-xs">
                                Tidak ada data destinasi yang sesuai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-4">
            {{ $destinations->links() }}
        </div>
    </div>
</div>
@endsection
