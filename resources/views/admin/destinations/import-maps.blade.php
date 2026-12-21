@extends('layouts.admin')

@section('title', 'Ambil & Impor Lokasi dari Peta (Maps) — Admin Tripin')

@section('content')
<div class="max-w-7xl mx-auto space-y-4 sm:space-y-6">
    <!-- Header -->
    <div class="bg-gradient-to-r from-emerald-800 to-teal-900 rounded-3xl p-4 sm:p-8 text-white shadow-md flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-bold uppercase tracking-wider mb-2 border border-emerald-400/30">
                <span>🗺️</span> OpenStreetMap Live POI Importer
            </div>
            <h1 class="text-2xl sm:text-3xl font-black tracking-tight">Ambil Destinasi Langsung dari Maps</h1>
            <p class="text-xs sm:text-sm text-slate-200 mt-1 max-w-2xl">
                Cari tempat wisata, pantai, pegunungan, candi, dan kuliner di seluruh Indonesia langsung dari peta. Impor dengan 1-klik tanpa perlu mengisi koordinat atau form manual!
            </p>
        </div>
        <a href="{{ route('admin.destinations.index') }}" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold self-start sm:self-center transition">
            ← Kembali ke Katalog
        </a>
    </div>

    <!-- Search Box Card -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-4 sm:p-8 space-y-4 shadow-xs">
        <form action="{{ route('admin.destinations.import-maps') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input type="text" name="q" value="{{ $query }}" placeholder="Cari nama tempat"
                    required class="w-full pl-11 pr-4 py-3 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
            </div>
            <button type="submit" class="px-6 py-3 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm shadow-sm transition">
                Cari di Maps
            </button>
        </form>

        <!-- Presets -->
        <div class="flex flex-wrap items-center gap-2 pt-1 text-xs">
            <span class="text-slate-400 font-bold">Pencarian Cepat:</span>
            @foreach(['Wisata Bandung', 'Pantai Bali', 'Candi Yogyakarta', 'Wisata Malang', 'Labuan Bajo', 'Danau Toba', 'Lombok'] as $preset)
                <a href="{{ route('admin.destinations.import-maps', ['q' => $preset]) }}"
                    class="inline-flex items-center min-h-11 sm:min-h-0 px-3 py-1 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-emerald-50 dark:hover:bg-emerald-500/20 hover:text-emerald-700 dark:hover:text-emerald-300 font-semibold text-slate-600 dark:text-slate-200 transition">
                    {{ $preset }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Results Section -->
    @if($query !== '')
        <div class="space-y-4">
            @if($aiEnabled)
                <x-assistant-loader id="adminImportAiLoader" :compact="true" title="Trippin Assistant sedang melengkapi informasi destinasi..." subtitle="Menyusun deskripsi, jam buka, kategori, dan estimasi tiket sebelum mengimpor." />
            @endif
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-black text-slate-900 dark:text-white">
                    Hasil Pencarian Maps untuk: <span class="text-emerald-600 dark:text-emerald-400">"{{ $query }}"</span>
                </h2>
                <span class="text-xs font-bold text-slate-400">{{ count($places) }} Tempat Ditemukan</span>
            </div>

            @if(count($places) > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach($places as $index => $place)
                        <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-6 shadow-xs flex flex-col justify-between space-y-4 hover:border-emerald-300 dark:hover:border-emerald-500/50 transition">
                            <div class="space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="font-extrabold text-slate-900 dark:text-white text-base leading-snug">
                                        {{ $place['name'] }}
                                    </h3>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30 flex-shrink-0">
                                        {{ $place['category'] }}
                                    </span>
                                </div>

                                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">
                                    📍 {{ $place['display_name'] }}
                                </p>

                                <div class="p-3 bg-slate-50 dark:bg-slate-900/60 rounded-xl text-[11px] text-slate-600 dark:text-slate-300 space-y-1">
                                    <div class="flex justify-between">
                                        <span class="text-slate-400 dark:text-slate-500">Wilayah:</span>
                                        <span class="font-bold text-slate-800 dark:text-slate-100">{{ $place['location_name'] }}</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-slate-400 dark:text-slate-500">Koordinat:</span>
                                        <span class="font-mono text-slate-700 dark:text-slate-200">{{ round($place['latitude'], 4) }}, {{ round($place['longitude'], 4) }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Import Form -->
                            <div class="pt-3 border-t border-slate-100 dark:border-slate-700">
                                @if(!empty($place['already_in_catalog']))
                                    <div class="w-full py-2.5 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-400 dark:text-slate-400 text-xs font-bold text-center flex items-center justify-center gap-1.5">
                                        <span>✓</span> Sudah Ada di Katalog
                                    </div>
                                @else
                                    <form action="{{ route('admin.destinations.import-maps.store') }}" method="POST" class="space-y-2">
                                        @csrf
                                        <input type="hidden" name="name" value="{{ $place['name'] }}">
                                        <input type="hidden" name="location_name" value="{{ $place['location_name'] }}">
                                        <input type="hidden" name="latitude" value="{{ $place['latitude'] }}">
                                        <input type="hidden" name="longitude" value="{{ $place['longitude'] }}">
                                        <input type="hidden" name="category" value="{{ $place['category'] }}">
                                        <input type="hidden" name="price_estimate" value="">
                                        <input type="hidden" name="opening_hours" value="">
                                        <input type="hidden" name="description" value="{{ $place['display_name'] }}">

                                        <button type="submit" class="w-full py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition flex items-center justify-center gap-1.5">
                                            <span>+ Impor ke Katalog Sekarang</span>
                                        </button>

                                        @if($aiEnabled)
                                            <button type="button" data-ai-import-btn
                                                class="w-full py-2 rounded-xl bg-violet-50 dark:bg-violet-500/15 hover:bg-violet-100 dark:hover:bg-violet-500/25 text-violet-700 dark:text-violet-300 border border-violet-200 dark:border-violet-500/30 font-bold text-xs transition flex items-center justify-center gap-1.5">
                                                <span>Lengkapi Trippin Assistant &amp; Impor ✨</span>
                                            </button>
                                        @endif
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="bg-white dark:bg-slate-800 rounded-3xl p-12 text-center border border-slate-200/80 dark:border-slate-700 space-y-3">
                    <div class="text-4xl">🗺️</div>
                    <h3 class="font-bold text-slate-800 dark:text-white text-base">Tidak Ada Tempat Ditemukan</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm mx-auto">
                        Coba gunakan kata kunci yang lebih spesifik, seperti nama pantai, candi, kota, atau daerah di Indonesia.
                    </p>
                </div>
            @endif
        </div>
    @endif
</div>

@if($aiEnabled)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-ai-import-btn]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = btn.closest('form');
            const loader = document.getElementById('adminImportAiLoader');
            if (!form) return;

            const originalText = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'Melengkapi konten...';
            if (loader) {
                loader.classList.remove('hidden');
                loader.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

            fetch('{{ route('admin.ai.destinations.autofill') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    name: form.querySelector('input[name="name"]').value,
                    location_name: form.querySelector('input[name="location_name"]').value,
                    latitude: parseFloat(form.querySelector('input[name="latitude"]').value),
                    longitude: parseFloat(form.querySelector('input[name="longitude"]').value)
                })
            })
            .then(function (res) { return res.json().then(function (body) { return { ok: res.ok, body: body }; }); })
            .then(function (res) {
                if (!res.ok || res.body.status !== 'success') {
                    if (loader) loader.classList.add('hidden');
                    alert((res.body && res.body.message) ? res.body.message : 'Gagal melengkapi deskripsi dengan Trippin Assistant.');
                    btn.disabled = false;
                    btn.textContent = originalText;
                    return;
                }

                const d = res.body.data;
                if (d.category) form.querySelector('input[name="category"]').value = d.category;
                if (d.description) form.querySelector('input[name="description"]').value = d.description;
                if (d.opening_hours) form.querySelector('input[name="opening_hours"]').value = d.opening_hours;
                if (d.price_estimate !== undefined) form.querySelector('input[name="price_estimate"]').value = d.price_estimate;
                form.submit();
            })
            .catch(function () {
                if (loader) loader.classList.add('hidden');
                alert('Terjadi gangguan jaringan saat menghubungi Trippin Assistant.');
                btn.disabled = false;
                btn.textContent = originalText;
            });
        });
    });
});
</script>
@endpush
@endif
@endsection
