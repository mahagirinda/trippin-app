@extends('layouts.app')

@section('title', 'Katalog Destinasi Wisata — Tripin')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 lg:py-8 space-y-4 lg:space-y-8">
    <!-- Header & Search Bar -->
    <div class="bg-gradient-to-r from-emerald-800 via-teal-900 to-slate-900 rounded-3xl p-4 pt-5 lg:p-12 text-white shadow-xl relative">
        <div class="relative z-10 max-w-3xl">
            <div class="hidden lg:block mb-4">
                <span class="inline-flex items-center px-4 py-1.5 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-bold uppercase tracking-wider border border-emerald-400/30">
                    Eksplorasi Wisata Nusantara
                </span>
            </div>
            <h1 class="pr-12 sm:pr-0 text-2xl lg:text-4xl font-extrabold tracking-tight mb-4 sm:mb-3">Katalog Destinasi<span class="hidden sm:inline"> Pilihan</span></h1>
            <p class="hidden lg:block text-slate-300 text-base leading-relaxed mb-6">
                Jelajahi pantai eksotis, puncak gunung menawan, situs warisan budaya, dan petualangan kuliner di seluruh pelosok Indonesia.
            </p>

            <!-- Search Form with Tom Select -->
            <form id="catalogSearchForm" action="{{ route('destinations.index') }}" method="GET" class="lg:pt-4 flex items-center gap-3">
                @if(request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <div class="relative min-w-0 flex-1">
                    <label class="sr-only" for="catalogSearchSelect">Cari destinasi atau kota</label>
                    <select id="catalogSearchSelect" name="q" class="w-full text-slate-900">
                        @if(request('q'))
                            <option value="{{ request('q') }}" selected>{{ request('q') }}</option>
                        @endif
                    </select>
                    <svg class="pointer-events-none absolute top-1/2 right-3 z-10 size-5 -translate-y-1/2 text-slate-500 dark:text-slate-400" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="10.5" cy="10.5" r="7"/><path d="m16 16 5 5" stroke-linecap="round"/>
                    </svg>
                </div>
                @if(request('q') || (request('category') && request('category') !== 'semua'))
                    <a href="{{ route('destinations.index') }}" class="max-sm:absolute max-sm:-top-1.5 max-sm:right-0 max-sm:size-11 sm:px-4 sm:py-2.5 rounded-2xl bg-white/10 hover:bg-white/20 text-white text-xs sm:text-sm font-semibold flex items-center justify-center transition" title="Reset Filter">
                        <svg class="size-5 sm:hidden" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M6 18 18 6"/></svg>
                        <span class="max-sm:sr-only">Reset filter</span>
                    </a>
                @endif
            </form>
        </div>
    </div>

    <!-- Category Filter Pills -->
    <div class="grid grid-cols-3 sm:grid-cols-6 lg:flex lg:flex-wrap items-center gap-2 lg:pb-2">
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
                aria-current="{{ $isActive ? 'true' : 'false' }}"
                class="flex min-h-11 lg:min-h-0 items-center justify-center px-2 lg:px-4 py-2 rounded-xl text-xs font-bold transition {{ $isActive ? 'bg-emerald-600 text-white shadow-xs' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 border border-slate-200/80 dark:border-slate-700' }}">
                <span class="lg:hidden">{{ ucfirst($key) }}</span>
                <span class="hidden lg:inline">{{ $label }}</span>
            </a>
        @endforeach
    </div>

    <!-- Destinations Grid -->
    @if($destinations->count() > 0)
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6">
            @foreach($destinations as $dest)
                <div class="group relative bg-white dark:bg-slate-800 rounded-3xl overflow-hidden border border-slate-200/80 dark:border-slate-700 shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col justify-between">
                    <div>
                        <!-- Cover Image & Badges -->
                        <div class="relative h-36 sm:h-48 bg-slate-100 dark:bg-slate-700 overflow-hidden">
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
                                <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-white/90 dark:bg-slate-900/85 backdrop-blur-md text-slate-800 dark:text-slate-100 shadow-2xs uppercase tracking-wider">
                                    {{ $dest->category }}
                                </span>
                            </div>

                            <!-- Rating Pill -->
                            <div class="absolute top-4 right-16 lg:top-3.5 lg:right-12 bg-slate-900/85 backdrop-blur-md text-white px-2.5 py-1 rounded-full text-[11px] font-bold flex items-center gap-1">
                                <span class="text-amber-400">★</span>
                                <span>{{ $dest->average_rating > 0 ? $dest->average_rating : 'Baru' }}</span>
                            </div>

                            <!-- Favorite Toggle Button -->
                            @auth
                                <button type="button" onclick="toggleFavorite(this, '{{ $dest->slug }}')"
                                    class="absolute z-10 top-2 right-3 lg:top-3 p-3 lg:p-1.5 rounded-full bg-white/90 dark:bg-slate-900/85 backdrop-blur-md text-slate-600 dark:text-slate-300 hover:text-rose-500 shadow-xs transition"
                                    aria-pressed="{{ in_array($dest->id, $userFavoriteIds) ? 'true' : 'false' }}" title="Simpan ke Favorit">
                                    <svg class="size-5 lg:size-4 {{ in_array($dest->id, $userFavoriteIds) ? 'fill-rose-500 text-rose-500' : 'text-slate-500 dark:text-slate-400' }}" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                                    </svg>
                                </button>
                            @else
                                <a href="{{ route('login') }}" class="absolute z-10 top-2 right-3 lg:top-3 p-3 lg:p-1.5 rounded-full bg-white/90 dark:bg-slate-900/85 backdrop-blur-md text-slate-400 dark:text-slate-300 hover:text-rose-500 shadow-xs transition" title="Masuk untuk menyimpan favorit">
                                    <svg class="size-5 lg:size-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                                </a>
                            @endauth
                        </div>

                        <!-- Card Info -->
                        <div class="p-4 sm:p-5 space-y-1.5 sm:space-y-2.5">
                            <div class="flex items-center gap-1.5 text-xs font-semibold text-slate-500 dark:text-slate-400">
                                <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                <span class="truncate">{{ $dest->location_name }}</span>
                            </div>

                            <h3 class="font-bold text-slate-900 dark:text-white text-base group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition line-clamp-2 sm:line-clamp-1">
                                <a href="{{ route('destinations.show', $dest) }}" class="max-lg:after:absolute max-lg:after:inset-0">{{ $dest->name }}</a>
                            </h3>

                            <p class="text-sm sm:text-xs text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">
                                {{ $dest->description }}
                            </p>
                        </div>
                    </div>

                    <!-- Card Footer -->
                    <div class="px-4 pb-4 sm:px-5 sm:pb-5">
                        <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                            <div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 uppercase font-bold tracking-wider">Tiket Masuk</p>
                                <p class="text-sm sm:text-xs font-extrabold text-slate-800 dark:text-slate-100">
                                    {{ $dest->price_estimate ? 'Rp ' . number_format($dest->price_estimate, 0, ',', '.') : 'Gratis' }}
                                </p>
                            </div>
                            <a href="{{ route('destinations.show', $dest) }}" class="inline-flex min-h-11 lg:min-h-0 items-center px-4 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-emerald-600 dark:hover:bg-emerald-600 hover:text-white text-xs font-bold text-slate-700 dark:text-slate-200 transition">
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
        <div class="bg-white dark:bg-slate-800 rounded-3xl px-5 py-8 sm:p-12 text-center border border-slate-200/80 dark:border-slate-700 space-y-4 max-w-md mx-auto">
            <div class="text-4xl">🏝️</div>
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">Tidak ada destinasi ditemukan</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                Coba ubah kata kunci pencarian atau pilih kategori lain untuk melihat destinasi menarik lainnya.
            </p>
            <a href="{{ route('destinations.index') }}" class="inline-block px-4 py-2 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition">
                Tampilkan Semua Destinasi
            </a>
        </div>
    @endif

    <!-- Maps Live POI Suggestions Section -->
    @if(!empty($mapSuggestions) && count($mapSuggestions) > 0)
        <div class="bg-gradient-to-br from-slate-900 via-teal-950 to-slate-900 rounded-3xl p-4 sm:p-8 text-white space-y-5 border border-slate-800 shadow-lg">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center text-xl border border-emerald-500/30">🗺️</span>
                    <div>
                        <h3 class="font-black text-lg text-white">Ditemukan dari Peta (Live OpenStreetMap)</h3>
                        <p class="text-xs text-slate-300">Lokasi ini diambil langsung dari peta untuk pencarian "{{ request('q') }}"</p>
                    </div>
                </div>
                <span class="px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30 self-start sm:self-center">
                    {{ count($mapSuggestions) }} Lokasi Tersedia
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($mapSuggestions as $item)
                    <div class="bg-white/10 backdrop-blur-md rounded-2xl p-4 border border-white/10 flex flex-col justify-between space-y-3 hover:bg-white/15 transition">
                        <div>
                            <div class="flex items-start justify-between gap-2 mb-1.5">
                                <h4 class="font-extrabold text-white text-sm">{{ $item['name'] }}</h4>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-emerald-500/30 text-emerald-300">
                                    {{ $item['category'] }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-300 line-clamp-2">📍 {{ $item['display_name'] }}</p>
                        </div>

                        <form action="{{ route('places.import-or-create') }}" method="POST" onsubmit="handleImportPlace(event, this)">
                            @csrf
                            <input type="hidden" name="name" value="{{ $item['name'] }}">
                            <input type="hidden" name="location_name" value="{{ $item['location_name'] }}">
                            <input type="hidden" name="latitude" value="{{ $item['latitude'] }}">
                            <input type="hidden" name="longitude" value="{{ $item['longitude'] }}">
                            <input type="hidden" name="category" value="{{ $item['category'] }}">
                            <input type="hidden" name="description" value="{{ $item['display_name'] }}">

                            <button type="submit" class="w-full py-2 px-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 font-bold text-slate-950 text-xs shadow-sm transition">
                                Jelajahi & Buka Destinasi →
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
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
        button.setAttribute('aria-pressed', data.favorited ? 'true' : 'false');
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

function handleImportPlace(event, form) {
    event.preventDefault();
    const btn = form.querySelector('button[type="submit"]');
    const originalText = btn.innerHTML;
    btn.innerHTML = 'Memuat...';
    btn.disabled = true;

    const formData = new FormData(form);
    fetch(form.action, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
            'Accept': 'application/json'
        },
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.redirect_url) {
            window.location.href = data.redirect_url;
        } else {
            window.location.reload();
        }
    })
    .catch(err => {
        alert('Gagal membuka destinasi dari peta.');
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const el = document.getElementById('catalogSearchSelect');
    if (el && window.TomSelect) {
        new TomSelect(el, {
            create: true,
            createOnBlur: false,
            persist: false,
            placeholder: 'Cari destinasi atau kota',
            searchField: ['name', 'location_name', 'text'],
            valueField: 'value',
            labelField: 'text',
            load: function(query, callback) {
                if (query.length < 2) return callback();
                fetch('/places/search?q=' + encodeURIComponent(query))
                    .then(res => res.json())
                    .then(data => {
                        callback(data.results || []);
                    })
                    .catch(() => callback());
            },
            render: {
                option_create: function(item, escape) {
                    return '<div class="create">Cari “' + escape(item.input) + '”</div>';
                },
                option: function(item, escape) {
                    const name = item.name || item.text || '';
                    const loc = item.location_name || '';

                    return '<div class="py-2.5 px-3 border-b border-slate-50 dark:border-slate-700/60 last:border-0 text-left">' +
                        '<div class="font-bold text-slate-900 dark:text-slate-100 text-xs sm:text-sm truncate">' + escape(name) + '</div>' +
                        (loc ? '<div class="text-[11px] text-slate-500 dark:text-slate-400 truncate mt-0.5">📍 ' + escape(loc) + '</div>' : '') +
                    '</div>';
                }
            },
            onChange: function(value) {
                if (!value) return;
                // Jika user memilih item langsung dari dropdown
                const selectedItem = this.options[value];
                if (selectedItem) {
                    if (!selectedItem.source) {
                        el.form.requestSubmit();
                    } else if (selectedItem.source === 'local' && selectedItem.slug) {
                        window.location.href = '/destinations/' + selectedItem.slug;
                    } else if (selectedItem.source === 'map' && selectedItem.raw_map_data) {
                        const raw = selectedItem.raw_map_data;
                        fetch('{{ route("places.import-or-create") }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                'Accept': 'application/json',
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify(raw)
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.redirect_url) {
                                window.location.href = data.redirect_url;
                            }
                        });
                    }
                }
            }
        });

        const form = document.getElementById('catalogSearchForm');
        if (form) {
            form.addEventListener('submit', function() {
                const tsControl = el.tomselect;
                if (tsControl && tsControl.control_input && tsControl.control_input.value) {
                    const typed = tsControl.control_input.value.trim();
                    if (typed && !el.value) {
                        tsControl.addOption({ value: typed, text: typed });
                        tsControl.setValue(typed, true);
                    }
                }
            });
        }
    }
});
</script>
@endsection
