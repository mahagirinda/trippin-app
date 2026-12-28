@extends('layouts.admin')

@section('title', 'Tambah Destinasi Baru — Admin Tripin')

@section('content')
<div class="max-w-4xl mx-auto space-y-4 sm:space-y-6">
    <!-- Breadcrumbs -->
    <nav class="flex items-center text-xs font-semibold text-slate-500 dark:text-slate-400 gap-2">
        <a href="{{ route('admin.destinations.index') }}" class="shrink-0 hover:text-emerald-600 dark:hover:text-emerald-400 transition">Admin Destinasi</a>
        <span>/</span>
        <span class="text-slate-800 dark:text-slate-200">Tambah Destinasi Baru</span>
    </nav>

    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-4 sm:p-10 space-y-4 sm:space-y-8">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">Formulir Tambah Destinasi</h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">Lengkapi data destinasi wisata sesuai parameter validasi sistem</p>
            </div>
            @if($aiEnabled)
                <button type="button" id="adminAiAutofillBtn"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 dark:bg-violet-600 dark:hover:bg-violet-500 text-white text-xs font-bold shadow-xs transition shrink-0">
                    <span id="adminAiAutofillLabel">Isi Otomatis — Trippin Assistant ✨</span>
                </button>
            @endif
        </div>
        @if($aiEnabled)
            <x-assistant-loader id="adminAiAutofillLoader" :compact="true" title="Trippin Assistant sedang melengkapi data destinasi..." subtitle="Menyusun kategori, estimasi tiket, jam buka, dan deskripsi destinasi." />
            <div id="adminAiAutofillFeedback" class="hidden px-4 py-3 rounded-xl text-xs font-semibold"></div>
        @endif

        <form action="{{ route('admin.destinations.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Name -->
                <div class="sm:col-span-2">
                    <label for="name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Nama Destinasi *</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required
                        placeholder="Contoh: Pantai Pink Pulau Komodo"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
                    @error('name') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Category -->
                <div>
                    <label for="category" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Kategori *</label>
                    <select id="category" name="category" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
                        <option value="">-- Pilih Kategori --</option>
                        <option value="pantai" {{ old('category') == 'pantai' ? 'selected' : '' }}>Pantai</option>
                        <option value="gunung" {{ old('category') == 'gunung' ? 'selected' : '' }}>Gunung</option>
                        <option value="budaya" {{ old('category') == 'budaya' ? 'selected' : '' }}>Budaya & Sejarah</option>
                        <option value="kuliner" {{ old('category') == 'kuliner' ? 'selected' : '' }}>Kuliner</option>
                        <option value="lainnya" {{ old('category') == 'lainnya' ? 'selected' : '' }}>Lainnya</option>
                    </select>
                    @error('category') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Location Name -->
                <div>
                    <label for="location_name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Kota / Lokasi Wilayah *</label>
                    <input type="text" id="location_name" name="location_name" value="{{ old('location_name') }}" required
                        placeholder="Contoh: Manggarai Barat, NTT"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
                    @error('location_name') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Coordinates Preset Helper & Interactive Map Picker -->
                <div class="sm:col-span-2 p-3 sm:p-5 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 space-y-3">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <p class="text-xs font-bold text-slate-700 dark:text-slate-200 flex items-center gap-1.5">
                            <span>📍</span> Klik Peta atau Pilih Preset Cepat:
                        </p>
                        <p class="text-[11px] text-slate-400 dark:text-slate-500">Klik di peta untuk mengisi koordinat otomatis</p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" onclick="setCoordinates(-8.7185, 115.1686, 'Badung, Bali')" class="px-2.5 py-1 rounded-lg text-xs bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-emerald-50 dark:hover:bg-emerald-500/15 text-slate-700 dark:text-slate-200 font-medium">Bali</button>
                        <button type="button" onclick="setCoordinates(-7.9425, 112.9530, 'Probolinggo, Jatim')" class="px-2.5 py-1 rounded-lg text-xs bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-emerald-50 dark:hover:bg-emerald-500/15 text-slate-700 dark:text-slate-200 font-medium">Bromo</button>
                        <button type="button" onclick="setCoordinates(-7.6079, 110.2038, 'Magelang, Jateng')" class="px-2.5 py-1 rounded-lg text-xs bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-emerald-50 dark:hover:bg-emerald-500/15 text-slate-700 dark:text-slate-200 font-medium">Borobudur</button>
                        <button type="button" onclick="setCoordinates(-6.1754, 106.8272, 'Jakarta Pusat, DKI')" class="px-2.5 py-1 rounded-lg text-xs bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-emerald-50 dark:hover:bg-emerald-500/15 text-slate-700 dark:text-slate-200 font-medium">Jakarta</button>
                        <button type="button" onclick="setCoordinates(-8.5447, 119.4930, 'Manggarai Barat, NTT')" class="px-2.5 py-1 rounded-lg text-xs bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-emerald-50 dark:hover:bg-emerald-500/15 text-slate-700 dark:text-slate-200 font-medium">Labuan Bajo</button>
                    </div>

                    <div id="pickerMap" class="w-full h-56 rounded-xl border border-slate-200 dark:border-slate-700 z-10"></div>
                </div>

                <!-- Latitude -->
                <div>
                    <label for="latitude" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Latitude (-90 s/d 90) *</label>
                    <input type="number" step="any" id="latitude" name="latitude" value="{{ old('latitude', -8.7185) }}" required
                        placeholder="-8.7185"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
                    @error('latitude') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Longitude -->
                <div>
                    <label for="longitude" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Longitude (-180 s/d 180) *</label>
                    <input type="number" step="any" id="longitude" name="longitude" value="{{ old('longitude', 115.1686) }}" required
                        placeholder="115.1686"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
                    @error('longitude') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Price Estimate -->
                <div>
                    <label for="price_estimate" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Estimasi Tiket (Rupiah)</label>
                    <input type="text" inputmode="numeric" autocomplete="off" data-currency-input id="price_estimate" name="price_estimate" value="{{ \App\Support\CurrencyInput::formatForDisplay(old('price_estimate')) }}"
                        placeholder="Contoh: 25.000"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
                    @error('price_estimate') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Opening Hours -->
                <div>
                    <label for="opening_hours" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Jam Buka / Operasional</label>
                    <input type="text" id="opening_hours" name="opening_hours" value="{{ old('opening_hours') }}"
                        placeholder="Contoh: 08.00 - 17.00 WIB"
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
                    @error('opening_hours') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Cover Image Upload -->
                <div class="sm:col-span-2">
                    <label for="cover_image" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Foto Cover (JPG, PNG, Maks. 2MB)</label>
                    <input type="file" id="cover_image" name="cover_image" accept="image/jpeg,image/png,image/jpg"
                        class="w-full px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 text-xs file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-50 dark:file:bg-emerald-500/20 file:text-emerald-700 dark:file:text-emerald-300 hover:file:bg-emerald-100 dark:hover:file:bg-emerald-500/30">
                    @error('cover_image') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <!-- Description -->
                <div class="sm:col-span-2">
                    <label for="description" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Deskripsi Lengkap *</label>
                    <textarea id="description" name="description" rows="4" required
                        placeholder="Tuliskan ulasan informatif mengenai daya tarik, aksesibilitas, dan keunikan destinasi ini..."
                        class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">{{ old('description') }}</textarea>
                    @error('description') <p class="text-xs text-rose-600 dark:text-rose-400 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>
            </div>

            <!-- Form Actions -->
            <div class="pt-6 border-t border-slate-100 dark:border-slate-700 flex items-center justify-end gap-3">
                <a href="{{ route('admin.destinations.index') }}" class="px-5 py-2.5 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700">
                    Batal
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs">
                    Simpan Destinasi
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
let pickerMap, pickerMarker;

document.addEventListener('DOMContentLoaded', function() {
    const lat = parseFloat(document.getElementById('latitude').value) || -8.7185;
    const lng = parseFloat(document.getElementById('longitude').value) || 115.1686;

    if (typeof L !== 'undefined' && document.getElementById('pickerMap')) {
        pickerMap = L.map('pickerMap').setView([lat, lng], 8);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(pickerMap);

        pickerMarker = L.marker([lat, lng], { draggable: true }).addTo(pickerMap);

        pickerMarker.on('dragend', function(e) {
            const pos = e.target.getLatLng();
            updateInputs(pos.lat, pos.lng);
        });

        pickerMap.on('click', function(e) {
            pickerMarker.setLatLng(e.latlng);
            updateInputs(e.latlng.lat, e.latlng.lng);
        });

        setTimeout(() => pickerMap.invalidateSize(), 300);
    }

    if (window.TomSelect && document.getElementById('category')) {
        new TomSelect('#category', {
            create: false,
            controlInput: false
        });
    }

    @if($aiEnabled)
    const aiBtn = document.getElementById('adminAiAutofillBtn');
    const aiLabel = document.getElementById('adminAiAutofillLabel');
    const aiLoader = document.getElementById('adminAiAutofillLoader');
    const aiFeedback = document.getElementById('adminAiAutofillFeedback');

    if (aiBtn) {
        aiBtn.addEventListener('click', function () {
            const nameVal = (document.getElementById('name')?.value || '').trim();
            const locVal = (document.getElementById('location_name')?.value || '').trim();
            const latVal = parseFloat(document.getElementById('latitude')?.value);
            const lngVal = parseFloat(document.getElementById('longitude')?.value);

            if (nameVal.length < 2) {
                aiFeedback.className = 'px-4 py-3 rounded-xl text-xs font-semibold bg-amber-50 dark:bg-amber-500/15 text-amber-800 dark:text-amber-200 border border-amber-200 dark:border-amber-500/30';
                aiFeedback.textContent = 'Isi Nama Destinasi terlebih dahulu agar Trippin Assistant dapat melengkapi detailnya.';
                document.getElementById('name')?.focus();
                return;
            }

            aiBtn.disabled = true;
            aiLabel.textContent = 'Memproses...';
            aiFeedback.classList.add('hidden');
            if (aiLoader) aiLoader.classList.remove('hidden');

            fetch('{{ route('admin.ai.destinations.autofill') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    name: nameVal,
                    location_name: locVal,
                    latitude: Number.isFinite(latVal) ? latVal : null,
                    longitude: Number.isFinite(lngVal) ? lngVal : null
                })
            })
            .then(function (res) { return res.json().then(function (body) { return { ok: res.ok, body: body }; }); })
            .then(function (res) {
                if (aiLoader) aiLoader.classList.add('hidden');

                if (!res.ok || res.body.status !== 'success') {
                    aiFeedback.className = 'px-4 py-3 rounded-xl text-xs font-semibold bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30';
                    aiFeedback.textContent = (res.body && res.body.message) ? res.body.message : 'Gagal mengisi otomatis dengan Trippin Assistant.';
                    return;
                }

                const d = res.body.data;
                const catEl = document.getElementById('category');
                if (catEl && d.category) {
                    if (catEl.tomselect) {
                        catEl.tomselect.setValue(d.category);
                    } else {
                        catEl.value = d.category;
                    }
                }
                if (document.getElementById('price_estimate') && d.price_estimate !== undefined) {
                    if (window.TripinCurrencyInput) {
                        window.TripinCurrencyInput.setValue('price_estimate', d.price_estimate);
                    } else {
                        document.getElementById('price_estimate').value = d.price_estimate;
                    }
                }
                if (document.getElementById('opening_hours') && d.opening_hours) {
                    document.getElementById('opening_hours').value = d.opening_hours;
                }
                if (document.getElementById('description') && d.description) {
                    document.getElementById('description').value = d.description;
                }

                aiFeedback.className = 'px-4 py-3 rounded-xl text-xs font-semibold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30';
                aiFeedback.textContent = 'Kategori, estimasi tiket, jam buka, dan deskripsi berhasil diisi oleh Trippin Assistant. Silakan tinjau sebelum menyimpan.';
            })
            .catch(function () {
                if (aiLoader) aiLoader.classList.add('hidden');
                aiFeedback.className = 'px-4 py-3 rounded-xl text-xs font-semibold bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30';
                aiFeedback.textContent = 'Terjadi gangguan jaringan saat menghubungi Trippin Assistant.';
            })
            .finally(function () {
                aiBtn.disabled = false;
                aiLabel.textContent = 'Isi Otomatis — Trippin Assistant ✨';
            });
        });
    }
    @endif
});

function updateInputs(lat, lng) {
    document.getElementById('latitude').value = lat.toFixed(7);
    document.getElementById('longitude').value = lng.toFixed(7);
}

function setCoordinates(lat, lng, loc) {
    updateInputs(lat, lng);
    if (loc && !document.getElementById('location_name').value) {
        document.getElementById('location_name').value = loc;
    }
    if (pickerMap && pickerMarker) {
        pickerMap.setView([lat, lng], 11);
        pickerMarker.setLatLng([lat, lng]);
    }
}
</script>
@endpush
@endsection
