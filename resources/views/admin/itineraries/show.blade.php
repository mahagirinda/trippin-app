@extends('layouts.admin')

@section('title', 'Detail Itinerary — Admin Tripin')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <!-- Breadcrumb -->
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-2 text-xs font-bold text-slate-400">
            <a href="{{ route('admin.itineraries.index') }}" class="hover:text-emerald-600">Semua Itinerary</a>
            <span>/</span>
            <span class="text-slate-800">{{ $itinerary->title }}</span>
        </div>

        <form action="{{ route('admin.itineraries.destroy', $itinerary) }}" method="POST" onsubmit="return confirm('Hapus itinerary ini secara permanen?')">
            @csrf
            @method('DELETE')
            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 transition">
                Hapus Itinerary (Moderasi)
            </button>
        </form>
    </div>

    <!-- Header Card -->
    <div class="bg-white rounded-3xl border border-slate-200/80 p-6 sm:p-8 space-y-4 shadow-xs">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-sky-700 border border-sky-100">
                    ID #{{ $itinerary->id }}
                </span>
                <h1 class="text-2xl font-black text-slate-900 mt-2">{{ $itinerary->title }}</h1>
                <p class="text-xs text-slate-500 mt-1">
                    Dibuat oleh: <span class="font-bold text-slate-800">{{ $itinerary->user?->name ?? 'Anonim' }}</span> ({{ $itinerary->user?->email }}) • {{ $itinerary->created_at->format('d M Y, H:i') }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100 text-center">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Total Hari</p>
                    <p class="text-lg font-black text-slate-900">{{ count($dayRoutes) ?: 1 }} Hari</p>
                </div>
                <div class="bg-slate-50 p-3 rounded-2xl border border-slate-100 text-center">
                    <p class="text-[10px] font-bold text-slate-400 uppercase">Perhentian</p>
                    <p class="text-lg font-black text-emerald-700">{{ $itinerary->items->count() }} Destinasi</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Timeline of Days -->
    @if(count($dayRoutes) > 0)
        <div class="space-y-6">
            @foreach($dayRoutes as $day => $data)
                <div class="bg-white rounded-3xl border border-slate-200/80 p-6 space-y-4 shadow-xs">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-emerald-600 text-white font-black text-xs flex items-center justify-center">
                                {{ $day }}
                            </span>
                            <h3 class="font-extrabold text-slate-900 text-base">Hari ke-{{ $day }}</h3>
                        </div>

                        @if($data['total_distance'] > 0)
                            <div class="text-xs text-slate-500 flex items-center gap-2">
                                <span>Total: <strong class="text-indigo-600">{{ $data['total_distance'] }} km</strong></span>
                                <span>•</span>
                                <span>Waktu: <strong class="text-emerald-600">~{{ $data['total_travel_minutes'] }} mnt</strong></span>
                            </div>
                        @endif
                    </div>

                    <div class="space-y-3">
                        @foreach($data['items'] as $item)
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3">
                                    <span class="w-6 h-6 rounded-lg bg-slate-900 text-white text-xs font-bold flex items-center justify-center flex-shrink-0">
                                        {{ $item->order_in_day }}
                                    </span>
                                    <div>
                                        <h4 class="font-bold text-slate-900 text-sm">
                                            <a href="{{ route('destinations.show', $item->destination) }}" target="_blank" class="hover:text-emerald-600">
                                                {{ $item->destination->name }} ↗
                                            </a>
                                        </h4>
                                        <p class="text-xs text-slate-500">{{ $item->destination->location_name }} • Kategori: <span class="uppercase font-semibold">{{ $item->destination->category }}</span></p>
                                        @if($item->notes)
                                            <p class="text-xs text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md inline-block mt-1 font-medium">
                                                Catatan: {{ $item->notes }}
                                            </p>
                                        @endif
                                    </div>
                                </div>
                                <div class="text-right text-[11px] text-slate-400">
                                    {{ $item->destination->latitude }}, {{ $item->destination->longitude }}
                                </div>
                            </div>

                            @if(isset($data['routes'][$item->id]) && $data['routes'][$item->id])
                                @php $route = $data['routes'][$item->id]; @endphp
                                <div class="flex justify-center -my-1">
                                    <span class="px-3 py-0.5 rounded-full bg-indigo-50 border border-indigo-100 text-[10px] font-bold text-indigo-700">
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
        <div class="bg-white rounded-3xl p-10 text-center border border-slate-200/80 text-slate-400 text-xs">
            Itinerary ini belum memiliki destinasi kunjungan.
        </div>
    @endif
</div>
@endsection
