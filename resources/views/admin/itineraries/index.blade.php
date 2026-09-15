@extends('layouts.admin')

@section('title', 'Semua Rencana Perjalanan — Admin Tripin')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Top Stats -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Itinerary Tersusun</p>
                <p class="text-2xl font-black text-slate-900 mt-1">{{ $stats['total_itineraries'] }} Rencana</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center font-bold text-xl">🗺️</div>
        </div>

        <div class="bg-white p-5 rounded-3xl border border-slate-200/80 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Perhentian Wisata</p>
                <p class="text-2xl font-black text-emerald-700 mt-1">{{ $stats['total_items'] }} Titik Kunjungan</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold text-xl">📍</div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden p-6 sm:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900">Seluruh Rencana Perjalanan (Itinerary)</h2>
                <p class="text-xs text-slate-500">Pantau seluruh perjalanan yang dibuat pengguna, periksa rute, atau moderasi itinerary</p>
            </div>

            <form action="{{ route('admin.itineraries.index') }}" method="GET" class="flex items-center gap-2">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari judul atau pembuat..."
                    class="px-4 py-2 rounded-xl border border-slate-200 text-xs focus:ring-2 focus:ring-emerald-500 outline-hidden">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800">
                    Filter
                </button>
                @if(request('q'))
                    <a href="{{ route('admin.itineraries.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-bold">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-slate-600">
                <thead class="bg-slate-50 text-[11px] font-bold text-slate-400 uppercase tracking-wider border-y border-slate-100">
                    <tr>
                        <th class="py-3.5 px-4">Judul Rencana</th>
                        <th class="py-3.5 px-4">Pembuat (User)</th>
                        <th class="py-3.5 px-4 text-center">Jumlah Destinasi</th>
                        <th class="py-3.5 px-4">Jadwal Perjalanan</th>
                        <th class="py-3.5 px-4">Dibuat Pada</th>
                        <th class="py-3.5 px-4 text-right">Aksi Kontrol</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($itineraries as $itn)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="py-3.5 px-4">
                                <a href="{{ route('admin.itineraries.show', $itn) }}" class="font-bold text-slate-900 hover:text-emerald-600 text-sm block">
                                    {{ $itn->title }}
                                </a>
                                <span class="text-[11px] text-slate-400">ID: #{{ $itn->id }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-full bg-slate-100 text-slate-700 font-bold flex items-center justify-center text-[10px]">
                                        {{ substr($itn->user?->name ?? '?', 0, 1) }}
                                    </span>
                                    <div>
                                        <p class="font-bold text-slate-800">{{ $itn->user?->name ?? 'Pengguna Terhapus' }}</p>
                                        <p class="text-[10px] text-slate-400">{{ $itn->user?->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-100">
                                    {{ $itn->items_count }} Lokasi
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                @if($itn->start_date && $itn->end_date)
                                    <span class="font-medium text-slate-700">{{ $itn->start_date->format('d M') }} — {{ $itn->end_date->format('d M Y') }}</span>
                                    <span class="text-[10px] text-slate-400 block">({{ $itn->total_days }} hari)</span>
                                @else
                                    <span class="text-slate-400 italic">Belum ditentukan</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-400 text-[11px]">
                                {{ $itn->created_at->format('d M Y, H:i') }}
                            </td>
                            <td class="py-3.5 px-4 text-right space-x-1.5">
                                <a href="{{ route('admin.itineraries.show', $itn) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
                                    Detail Rute
                                </a>

                                <form action="{{ route('admin.itineraries.destroy', $itn) }}" method="POST" class="inline" onsubmit="return confirm('Hapus rencana perjalanan \'{{ $itn->title }}\'?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-bold text-rose-600 bg-rose-50 hover:bg-rose-100 transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                Belum ada rencana perjalanan ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-4 border-t border-slate-100">
            {{ $itineraries->links() }}
        </div>
    </div>
</div>
@endsection
