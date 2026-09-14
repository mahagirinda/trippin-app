@extends('layouts.app')

@section('title', 'Katalog Destinasi Wisata — Tripin')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Header & Search Bar -->
    <div class="bg-gradient-to-r from-emerald-800 via-teal-900 to-slate-900 rounded-3xl p-8 sm:p-12 text-white shadow-xl relative overflow-hidden">
        <div class="relative z-10 max-w-3xl">
            <div class="mb-4">
                <span class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-bold uppercase tracking-wider border border-emerald-400/30">
                    Eksplorasi Wisata Nusantara
                </span>
            </div>
            <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight mb-3">Katalog Destinasi Pilihan</h1>
            <p class="text-slate-300 text-sm sm:text-base leading-relaxed mb-6">
                Jelajahi pantai eksotis, puncak gunung menawan, situs warisan budaya, dan petualangan kuliner di seluruh pelosok Indonesia.
            </p>

            <!-- Search Form -->
            <form action="{{ route('destinations.index') }}" method="GET" class="pt-4 flex flex-col sm:flex-row gap-3">
                @if(request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <div class="relative flex-1">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama destinasi, kota, atau lokasi..."
                        class="w-full pl-11 pr-4 py-3.5 rounded-2xl bg-white/10 backdrop-blur-md border border-white/20 text-white placeholder-slate-400 text-sm focus:bg-white focus:text-slate-900 focus:placeholder-slate-500 focus:outline-hidden transition shadow-inner">
                </div>
                <button type="submit" class="px-6 py-3.5 rounded-2xl bg-emerald-500 hover:bg-emerald-400 font-bold text-slate-950 text-sm shadow-md transition transform hover:-translate-y-0.5 whitespace-nowrap">
                    Cari Wisata
                </button>
                @if(request('q') || (request('category') && request('category') !== 'semua'))
                    <a href="{{ route('destinations.index') }}" class="px-4 py-3.5 rounded-2xl bg-white/10 hover:bg-white/20 text-white text-sm font-semibold flex items-center justify-center transition" title="Reset Filter">
                        Reset
                    </a>
                @endif
            </form>
        </div>
    </div>

    <!-- Category Filter Pills -->
    <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-none">
        @foreach($categories as $key => $label)
            @php
                $isActive = (request('category') == $key) || (!request('category') && $key == 'semua');
                $params = request()->query();
                if ($key == 'semua') {
                    unset($params['category']);
                } else {
                    $params['category'] = $key;
                }
            @endphp
            <a href="{{ route('destinations.index', $params) }}"
                class="px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition {{ $isActive ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100 border border-slate-200/80' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <!-- Destinations Grid -->
    @if($destinations->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($destinations as $dest)
                <div class="group bg-white rounded-3xl overflow-hidden border border-slate-200/80 shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col justify-between">
                    <div>
                        <!-- Cover Image & Badges -->
                        <div class="relative h-48 bg-slate-100 overflow-hidden">
                            @if($dest->cover_image)
                                <img src="{{ asset('storage/' . $dest->cover_image) }}" alt="{{ $dest->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                            @else
                                <div class="w-full h-full bg-gradient-to-br from-emerald-500/15 via-teal-600/15 to-sky-600/25 flex items-center justify-center group-hover:scale-105 transition duration-500">
                                    <span class="text-4xl">
                                        @if($dest->category === 'pantai') 🏖️
                                        @elseif($dest->category === 'gunung') ⛰️
                                        @elseif($dest->category === 'budaya') 🏛️
                                        @elseif($dest->category === 'kuliner') 🍲
                                        @else 🌴
                                        @endif
                                    </span>
                                </div>
                            @endif

                            <!-- Category Pill -->
                            <div class="absolute top-3.5 left-3.5">
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/90 backdrop-blur-md text-slate-800 shadow-2xs uppercase tracking-wider">
                                    {{ $dest->category }}
                                </span>
                            </div>

                            <!-- Rating Pill -->
                            <div class="absolute top-3.5 right-12 bg-slate-900/85 backdrop-blur-md text-white px-2.5 py-1 rounded-full text-[11px] font-bold flex items-center gap-1">
                                <span class="text-amber-400">★</span>
                                <span>{{ $dest->average_rating > 0 ? $dest->average_rating : 'Baru' }}</span>
                            </div>

                            <!-- Favorite Toggle Button -->
                            @auth
                                <button type="button" onclick="toggleFavorite(this, '{{ $dest->slug }}')"
                                    class="absolute top-3 right-3 p-1.5 rounded-full bg-white/90 backdrop-blur-md text-slate-600 hover:text-rose-500 shadow-xs transition"
                                    title="Simpan ke Favorit">
                                    <svg class="w-4 h-4 {{ in_array($dest->id, $userFavoriteIds) ? 'fill-rose-500 text-rose-500' : 'text-slate-500' }}" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                                    </svg>
                                </button>
                            @else
                                <a href="{{ route('login') }}" class="absolute top-3 right-3 p-1.5 rounded-full bg-white/90 backdrop-blur-md text-slate-400 hover:text-rose-500 shadow-xs transition" title="Masuk untuk menyimpan favorit">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                                </a>
                            @endauth
                        </div>

                        <!-- Card Info -->
                        <div class="p-5 space-y-2.5">
                            <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-500">
                                <svg class="w-3.5 h-3.5 text-slate-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span class="truncate">{{ $dest->location_name }}</span>
                            </div>

                            <h3 class="font-bold text-slate-900 text-base group-hover:text-emerald-600 transition line-clamp-1">
                                <a href="{{ route('destinations.show', $dest) }}">{{ $dest->name }}</a>
                            </h3>

                            <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                                {{ $dest->description }}
                            </p>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <div class="p-5 pt-0">
                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                            <div>
                                <p class="text-[10px] text-slate-400 uppercase font-bold tracking-wider">Tiket Masuk</p>
                                <p class="text-xs font-extrabold text-slate-800">
                                    {{ $dest->price_estimate ? 'Rp ' . number_format($dest->price_estimate, 0, ',', '.') : 'Gratis' }}
                                </p>
                            </div>
                            <a href="{{ route('destinations.show', $dest) }}" class="px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-emerald-600 hover:text-white text-xs font-bold text-slate-700 transition">
                                Rincian →
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="pt-6">
            {{ $destinations->links() }}
        </div>
    @else
        <div class="bg-white rounded-3xl p-12 text-center border border-slate-200/80 space-y-4 max-w-md mx-auto">
            <div class="text-4xl">🏝️</div>
            <h3 class="text-lg font-bold text-slate-800">Tidak ada destinasi ditemukan</h3>
            <p class="text-xs text-slate-500 leading-relaxed">
                Coba ubah kata kunci pencarian atau pilih kategori lain untuk melihat destinasi menarik lainnya.
            </p>
            <a href="{{ route('destinations.index') }}" class="inline-block px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition">
                Tampilkan Semua Destinasi
            </a>
        </div>
    @endif
</div>

<script>
function toggleFavorite(button, slug) {
    fetch(`/destinations/${slug}/favorite`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        const svg = button.querySelector('svg');
        if (data.favorited) {
            svg.classList.add('fill-rose-500', 'text-rose-500');
            svg.classList.remove('text-slate-500');
        } else {
            svg.classList.remove('fill-rose-500', 'text-rose-500');
            svg.classList.add('text-slate-500');
        }
    })
    .catch(err => console.error('Error toggling favorite:', err));
}
</script>
@endsection
