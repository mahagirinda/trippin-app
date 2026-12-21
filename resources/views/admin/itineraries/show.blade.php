@extends('layouts.admin')

@section('title', 'Detail Itinerary — Admin Tripin')

@section('content')
<div class="max-w-5xl mx-auto space-y-4 sm:space-y-6">
    <!-- Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-xs font-bold text-slate-400 dark:text-slate-500">
            <a href="{{ route('admin.itineraries.index') }}" class="shrink-0 hover:text-emerald-600 dark:hover:text-emerald-400">Semua Itinerary</a>
            <span>/</span>
            <span class="truncate text-slate-800 dark:text-slate-200">{{ $itinerary->title }}</span>
        </div>

        <form action="{{ route('admin.itineraries.destroy', $itinerary) }}" method="POST" onsubmit="return confirm('Hapus itinerary ini secara permanen?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="max-sm:w-full px-4 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 transition">
                Hapus Itinerary (Moderasi)
            </button>
        </form>
    </div>

    <!-- Header Card -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-4 sm:p-8 space-y-4 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-100 dark:border-sky-500/30">
                    ID #{{ $itinerary->id }}
                </span>
                <h1 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white mt-2">{{ $itinerary->title }}</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Dibuat oleh: <span class="font-bold text-slate-800 dark:text-slate-100">{{ $itinerary->user?->name ?? 'Anonim' }}</span> ({{ $itinerary->user?->email }}) • {{ $itinerary->created_at->format('d M Y, H:i') }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                <div class="bg-slate-50 dark:bg-slate-900/60 p-3 rounded-2xl border border-slate-100 dark:border-slate-700 text-center">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Total Hari</p>
                    <p class="text-lg font-black text-slate-900 dark:text-white">{{ count($dayRoutes) ?: 1 }} Hari</p>
                </div>
                <div class="bg-slate-50 dark:bg-slate-900/60 p-3 rounded-2xl border border-slate-100 dark:border-slate-700 text-center">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Perhentian</p>
                    <p class="text-lg font-black text-emerald-700 dark:text-emerald-400">{{ $itinerary->items->count() }} Destinasi</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Timeline of Days -->
    @if(count($dayRoutes) > 0)
        <div class="space-y-6">
            @foreach($dayRoutes as $day => $data)
                <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-4 sm:p-6 space-y-4 shadow-xs">
                    <div class="flex flex-wrap gap-2 items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white font-black text-xs flex items-center justify-center">
                                {{ $day }}
                            </span>
                            <h3 class="font-extrabold text-slate-900 dark:text-white text-base">Hari ke-{{ $day }}</h3>
                        </div>

                        @if($data['total_distance'] > 0)
                            <div class="text-xs text-slate-500 dark:text-slate-400 flex items-center gap-2">
                                <span>Total: <strong class="text-indigo-600 dark:text-indigo-400">{{ $data['total_distance'] }} km</strong></span>
                                <span>•</span>
                                <span>Waktu: <strong class="text-emerald-600 dark:text-emerald-400">~{{ $data['total_travel_minutes'] }} mnt</strong></span>
                            </div>
                        @endif
                    </div>

                    <div class="space-y-3">
                        @foreach($data['items'] as $item)
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/70 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-2 sm:gap-4">
                                <div class="flex items-center gap-3">
                                    <span class="w-6 h-6 rounded-lg bg-slate-900 dark:bg-slate-700 text-white text-xs font-bold flex items-center justify-center flex-shrink-0">
                                        {{ $item->order_in_day }}
                                    </span>
                                    <div>
                                        <h4 class="font-bold text-slate-900 dark:text-white text-sm">
                                            @if($item->destination)
                                                <a href="{{ route('destinations.show', $item->destination) }}" target="_blank" class="hover:text-emerald-600 dark:hover:text-emerald-400">
                                                    {{ $item->destination->name }} ↗
                                                </a>
                                            @else
                                                <span class="text-slate-400 dark:text-slate-500 italic">Destinasi Terhapus</span>
                                            @endif
                                        </h4>
                                        @if($item->destination)
                                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $item->destination->location_name }} • Kategori: <span class="uppercase font-semibold">{{ $item->destination->category }}</span></p>
                                        @endif
                                        @if($item->notes)
                                            <p class="text-xs text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-500/15 px-2 py-0.5 rounded-md inline-block mt-1 font-medium">
                                                Catatan: {{ $item->notes }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                                <div class="pl-9 sm:pl-0 sm:text-right text-[11px] text-slate-400 dark:text-slate-500">
                                    @if($item->destination)
                                        {{ $item->destination->latitude }}, {{ $item->destination->longitude }}
                                    @else
                                        -
                                    @endif
                                </div>
                            </div>

                            @if(isset($data['routes'][$item->id]) && $data['routes'][$item->id])
                                @php $route = $data['routes'][$item->id]; @endphp
                                <div class="flex justify-center -my-1">
                                    <span class="px-3 py-0.5 rounded-full bg-indigo-50 dark:bg-indigo-500/15 border border-indigo-100 dark:border-indigo-500/30 text-[10px] font-bold text-indigo-700 dark:text-indigo-300">
                                        Haversine: {{ $route['distance_km'] }} km (~{{ $route['travel_minutes'] }} menit)
                                    </span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <div class="bg-white dark:bg-slate-800 rounded-3xl p-10 text-center border border-slate-200/80 dark:border-slate-700 text-slate-400 dark:text-slate-500 text-xs">
            Itinerary ini belum memiliki destinasi kunjungan.
        </div>
    @endif
</div>
@endsection
