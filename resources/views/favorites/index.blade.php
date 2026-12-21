@extends('layouts.app')

@section('title', 'Destinasi Favorit Saya — Tripin')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
    <!-- Header -->
    <div class="bg-white dark:bg-slate-800 p-6 sm:p-8 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
        <div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30 uppercase tracking-wider">
                Koleksi Pribadi
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight mt-2">Destinasi Favorit Saya</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">Daftar tempat wisata yang telah Anda tandai untuk dikunjungi</p>
        </div>
    </div>

    <!-- Favorites Grid -->
    @if($favorites->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($favorites as $fav)
                @php $dest = $fav->destination; @endphp
                @if($dest)
                    <div id="fav-card-{{ $dest->id }}" class="group bg-white dark:bg-slate-800 rounded-3xl overflow-hidden border border-slate-200/80 dark:border-slate-700 shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col justify-between">
                        <div>
                            <div class="relative h-48 bg-slate-100 dark:bg-slate-700 overflow-hidden">
                                @if($dest->cover_image)
                                    <img src="{{ asset('storage/' . $dest->cover_image) }}" alt="{{ $dest->name }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                                @else
                                    <div class="w-full h-full bg-gradient-to-br from-rose-500/15 via-emerald-600/15 to-sky-600/25 flex items-center justify-center group-hover:scale-105 transition duration-500">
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

                                <div class="absolute top-3.5 left-3.5">
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/90 dark:bg-slate-900/85 backdrop-blur-md text-slate-800 dark:text-slate-100 shadow-2xs uppercase tracking-wider">
                                        {{ $dest->category }}
                                    </span>
                                </div>

                                <button type="button" onclick="removeFavorite('{{ $dest->slug }}', {{ $dest->id }})"
                                    class="absolute top-3 right-3 p-2 rounded-full bg-white/90 dark:bg-slate-900/85 backdrop-blur-md text-rose-500 hover:text-rose-700 dark:hover:text-rose-400 shadow-xs transition"
                                    title="Hapus dari favorit">
                                    <svg class="w-4 h-4 fill-rose-500" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                                    </svg>
                                </button>
                            </div>

                            <div class="p-5 space-y-2.5">
                                <div class="flex items-center gap-1 text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span>{{ $dest->location_name }}</span>
                                </div>

                                <h3 class="font-bold text-slate-900 dark:text-white text-base group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition line-clamp-1">
                                    <a href="{{ route('destinations.show', $dest) }}">{{ $dest->name }}</a>
                                </h3>

                                <p class="text-xs text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">
                                    {{ $dest->description }}
                                </p>
                            </div>
                        </div>

                        <div class="p-5 pt-0">
                            <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-100">
                                    {{ $dest->price_estimate ? 'Rp ' . number_format($dest->price_estimate, 0, ',', '.') : 'Gratis' }}
                                </span>
                                <a href="{{ route('destinations.show', $dest) }}" class="px-3.5 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-emerald-600 dark:hover:bg-emerald-600 hover:text-white text-xs font-bold text-slate-700 dark:text-slate-200 transition">
                                    Buka Detail →
                                </a>
                            </div>
                        </div>
                    </div>
                @endif
            @endforeach
        </div>

        <div class="pt-4">
            {{ $favorites->links() }}
        </div>
    @else
        <div class="bg-white dark:bg-slate-800 rounded-3xl p-12 text-center border border-slate-200/80 dark:border-slate-700 space-y-4 max-w-md mx-auto">
            <div class="text-4xl">❤️</div>
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">Belum Ada Destinasi Favorit</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                Jelajahi katalog dan tekan tombol hati untuk menyimpan destinasi wisata impian Anda ke daftar favorit ini.
            </p>
            <a href="{{ route('destinations.index') }}" class="inline-block px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition">
                Jelajahi Destinasi Sekarang
            </a>
        </div>
    @endif
</div>

<script>
function removeFavorite(slug, id) {
    fetch(`/destinations/${slug}/favorite`, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json',
            'Content-Type': 'application/json'
        }
    })
    .then(res => res.json())
    .then(data => {
        const card = document.getElementById(`fav-card-${id}`);
        if (card) {
            card.remove();
            const remaining = document.querySelectorAll('[id^="fav-card-"]');
            if (remaining.length === 0) {
                location.reload();
            }
        }
    })
    .catch(err => console.error(err));
}
</script>
@endsection
