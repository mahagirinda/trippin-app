@extends('layouts.admin')

@section('title', 'Semua Rencana Perjalanan — Admin Tripin')

@section('content')
<div class="max-w-7xl mx-auto space-y-4 sm:space-y-6">
    <!-- Top Stats -->
    <div class="admin-stats grid grid-cols-2 gap-2 sm:gap-5">
        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Itinerary Tersusun</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ $stats['total_itineraries'] }} Rencana</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-sky-50 dark:bg-sky-500/15 text-sky-600 dark:text-sky-300 flex items-center justify-center font-bold text-xl">🗺️</div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Perhentian Wisata</p>
                <p class="text-2xl font-black text-emerald-700 dark:text-emerald-300 mt-1">{{ $stats['total_items'] }} Titik Kunjungan</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center font-bold text-xl">📍</div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs overflow-hidden p-4 sm:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">Seluruh Rencana Perjalanan (Itinerary)</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Pantau seluruh perjalanan yang dibuat pengguna, periksa rute, atau moderasi itinerary</p>
            </div>

            <form action="{{ route('admin.itineraries.index') }}" method="GET" class="admin-filter flex items-center gap-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Judul atau pembuat"
                    class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs focus:ring-2 focus:ring-emerald-500 outline-hidden">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-emerald-600 text-white text-xs font-bold hover:bg-slate-800 dark:hover:bg-emerald-700">
                    Filter
                </button>
                @if(request('q'))
                    <a href="{{ route('admin.itineraries.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-600 dark:text-slate-200 text-xs font-bold">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Table -->
        <div class="@container overflow-x-auto">
            <table class="record-table w-full text-left text-xs text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-[11px] font-bold text-slate-400 uppercase tracking-wider border-y border-slate-100 dark:border-slate-700">
                    <tr>
                        <th class="py-3.5 px-4">Judul Rencana</th>
                        <th class="py-3.5 px-4">Pembuat (User)</th>
                        <th class="py-3.5 px-4 text-center">Jumlah Destinasi</th>
                        <th class="py-3.5 px-4">Jadwal Perjalanan</th>
                        <th class="py-3.5 px-4">Dibuat Pada</th>
                        <th class="py-3.5 px-4 text-right">Aksi Kontrol</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($itineraries as $itn)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/40 transition">
                            <td class="py-3.5 px-4">
                                <a href="{{ route('admin.itineraries.show', $itn) }}" class="font-bold text-slate-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 text-sm block">
                                    {{ $itn->title }}
                                </a>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500">ID: #{{ $itn->id }}</span>
                            </td>
                            <td data-label="Pembuat" class="py-3.5 px-4">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-full bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold flex items-center justify-center text-[10px]">
                                        {{ substr($itn->user?->name ?? '?', 0, 1) }}
                                    </span>
                                    <div>
                                        <p class="font-bold text-slate-800 dark:text-slate-100">{{ $itn->user?->name ?? 'Pengguna Terhapus' }}</p>
                                        <p class="text-[10px] text-slate-400 dark:text-slate-500">{{ $itn->user?->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Destinasi" class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-100 dark:border-sky-500/30">
                                    {{ $itn->items_count }} Lokasi
                                </span>
                            </td>
                            <td data-label="Jadwal" class="py-3.5 px-4">
                                @if($itn->start_date && $itn->end_date)
                                    <span class="font-medium text-slate-700 dark:text-slate-200">{{ $itn->start_date->format('d M') }} — {{ $itn->end_date->format('d M Y') }}</span>
                                    <span class="text-[10px] text-slate-400 dark:text-slate-500 block">({{ $itn->total_days }} hari)</span>
                                @else
                                    <span class="text-slate-400 dark:text-slate-500 italic">Belum ditentukan</span>
                                @endif
                            </td>
                            <td data-label="Dibuat" class="py-3.5 px-4 text-slate-400 dark:text-slate-500 text-[11px]">
                                {{ $itn->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="py-3.5 px-4 text-right space-x-1.5">
                                <a href="{{ route('admin.itineraries.show', $itn) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition">
                                    Detail Rute
                                </a>

                                <form action="{{ route('admin.itineraries.destroy', $itn) }}" method="POST" class="inline" onsubmit="return confirm('Hapus rencana perjalanan \'{{ $itn->title }}\'?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-500/15 hover:bg-rose-100 dark:hover:bg-rose-500/25 transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 dark:text-slate-500">
                                Belum ada rencana perjalanan ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-4 border-t border-slate-100 dark:border-slate-700">
            {{ $itineraries->links() }}
        </div>
    </div>
</div>
@endsection
