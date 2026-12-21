@extends('layouts.app')

@section('title', 'Rencana Perjalanan Saya — Tripin')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Top Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white dark:bg-slate-800 p-6 sm:p-8 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs">
        <div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30 uppercase tracking-wider">
                Travel Planner
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight mt-2">Rencana Perjalanan Saya</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Kelola dan susun rangkaian destinasi liburan multi-hari Anda</p>
        </div>
        <div>
            <button type="button" onclick="document.getElementById('newItineraryModal').classList.remove('hidden')"
                class="inline-flex items-center gap-2 px-5 py-3 rounded-2xl font-bold text-xs sm:text-sm text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition transform hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Buat Itinerary Baru</span>
            </button>
        </div>
    </div>

    <!-- Itinerary Grid -->
    @if($itineraries->count() > 0)
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($itineraries as $itinerary)
                <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs hover:shadow-xl transition-all duration-300 p-6 flex flex-col justify-between space-y-6">
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200">
                                {{ $itinerary->items->count() }} Destinasi
                            </span>
                            @if($itinerary->start_date)
                                <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500">
                                    {{ $itinerary->start_date->format('d M Y') }}
                                    @if($itinerary->end_date)
                                        - {{ $itinerary->end_date->format('d M Y') }}
                                    @endif
                                </span>
                            @endif
                        </div>

                        <h3 class="font-extrabold text-slate-900 dark:text-white text-lg line-clamp-1 hover:text-emerald-600 dark:hover:text-emerald-400 transition">
                            <a href="{{ route('itineraries.show', $itinerary) }}">{{ $itinerary->title }}</a>
                        </h3>

                        <!-- Destination items preview -->
                        @if($itinerary->items->count() > 0)
                            <div class="space-y-1.5 pt-2">
                                @foreach($itinerary->items->take(3) as $item)
                                    <div class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                                        <span class="w-4 h-4 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold flex items-center justify-center flex-shrink-0">
                                            {{ $item->day_number }}
                                        </span>
                                        <span class="truncate">{{ $item->destination->name }}</span>
                                    </div>
                                @endforeach
                                @if($itinerary->items->count() > 3)
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500 pl-6">+ {{ $itinerary->items->count() - 3 }} destinasi lainnya</p>
                                @endif
                            </div>
                        @else
                            <p class="text-xs text-slate-400 dark:text-slate-500 italic pt-2">Belum ada destinasi ditambahkan.</p>
                        @endif
                    </div>

                    <div class="pt-4 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between gap-2">
                        <a href="{{ route('itineraries.show', $itinerary) }}"
                            class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-2xs transition">
                            Buka Builder →
                        </a>

                        <div class="flex items-center gap-1">
                            <form action="{{ route('itineraries.clone', $itinerary) }}" method="POST">
                                @csrf
                                <button type="submit" class="p-2 rounded-xl text-slate-500 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-500/15 transition" title="Kloning Itinerary">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                </button>
                            </form>

                            <form action="{{ route('itineraries.destroy', $itinerary) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus rencana perjalanan ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-2 rounded-xl text-slate-400 dark:text-slate-500 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/15 transition" title="Hapus Itinerary">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="pt-4">
            {{ $itineraries->links() }}
        </div>
    @else
        <div class="bg-white dark:bg-slate-800 rounded-3xl p-12 text-center border border-slate-200/80 dark:border-slate-700 space-y-4 max-w-md mx-auto">
            <div class="text-4xl">🗓️</div>
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">Belum Ada Rencana Perjalanan</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                Mulai susun petualangan impian Anda dengan membuat rencana perjalanan pertama sekarang!
            </p>
            <button type="button" onclick="document.getElementById('newItineraryModal').classList.remove('hidden')"
                class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition">
                + Buat Rencana Perjalanan
            </button>
        </div>
    @endif
</div>

<!-- Modal Buat Itinerary Baru -->
<div id="newItineraryModal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 dark:bg-slate-950/75 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="bg-white dark:bg-slate-800 rounded-3xl max-w-md w-full p-6 sm:p-8 space-y-5 shadow-2xl border border-transparent dark:border-slate-700 relative">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
            <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Buat Rencana Perjalanan Baru</h3>
            <button type="button" onclick="document.getElementById('newItineraryModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('itineraries.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="title" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Judul Rencana Perjalanan</label>
                <input type="text" id="title" name="title" required placeholder="Contoh: Liburan Eksotis Bali 4 Hari 3 Malam"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="start_date" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Tanggal Mulai</label>
                    <input type="date" id="start_date" name="start_date"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
                </div>
                <div>
                    <label for="end_date" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Tanggal Selesai</label>
                    <input type="date" id="end_date" name="end_date"
                        class="w-full px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
                </div>
            </div>

            <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100 dark:border-slate-700">
                <button type="button" onclick="document.getElementById('newItineraryModal').classList.add('hidden')" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700">
                    Batal
                </button>
                <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs">
                    Simpan &amp; Lanjutkan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
