@extends('layouts.app')

@section('title', 'Rencana Perjalanan Saya — Tripin')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-8 space-y-4 sm:space-y-8 lg:space-y-6">
    <!-- Top Header & Action -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white dark:bg-slate-800 p-4 sm:p-8 lg:p-6 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs">
        <div>
            <div class="inline-flex items-center gap-2 text-emerald-700 dark:text-emerald-400 text-xs font-semibold tracking-[0.14em] uppercase">
                <span class="w-5 h-px bg-emerald-500/80" aria-hidden="true"></span>
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="16" rx="3" stroke-width="1.8"/>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3v4m10-4v4M3 10h18"/>
                </svg>
                <span>Agenda &amp; Rute</span>
            </div>
            <h1 class="text-xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight mt-1.5">Rencana Perjalanan Saya</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $itineraries->total() }} rencana perjalanan · Atur jadwal, rute, dan anggaran Anda.</p>
        </div>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5">
            @if($aiEnabled)
                <button type="button" onclick="document.getElementById('aiItineraryModal').showModal()"
                    class="inline-flex max-sm:w-full items-center justify-center gap-2 px-5 py-3 rounded-2xl font-bold text-xs sm:text-sm text-white bg-violet-600 hover:bg-violet-700 dark:bg-violet-600 dark:hover:bg-violet-500 shadow-md shadow-violet-600/20 transition transform hover:-translate-y-0.5">
                    <span>Susun dengan Trippin Assistant ✨</span>
                </button>
            @endif
            <button type="button" onclick="document.getElementById('newItineraryModal').showModal()"
                class="inline-flex max-sm:w-full items-center justify-center gap-2 px-5 py-3 rounded-2xl font-bold text-xs sm:text-sm text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition transform hover:-translate-y-0.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                <span>Buat Itinerary Baru</span>
            </button>
        </div>
    </div>

    @if($itineraries->isNotEmpty())
        <div class="grid lg:grid-cols-[minmax(0,1fr)_22rem] xl:grid-cols-[minmax(0,1fr)_25rem] items-start gap-6">
            <div class="grid md:grid-cols-2 lg:grid-cols-1 gap-4 sm:gap-5 min-w-0">
                @foreach($itineraries as $itinerary)
                    <article class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs hover:border-emerald-300 dark:hover:border-emerald-500/50 transition p-4 sm:p-6 flex flex-col gap-4 min-w-0">
                        <div class="flex flex-wrap gap-2 items-center justify-between">
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300">
                                {{ $itinerary->items->count() }} destinasi
                            </span>
                            @if($itinerary->start_date)
                                @php
                                    $dates = $itinerary->start_date->locale('id')->translatedFormat('d M Y');
                                    if ($itinerary->end_date && ! $itinerary->end_date->isSameDay($itinerary->start_date)) {
                                        $dates .= ' – '.$itinerary->end_date->locale('id')->translatedFormat('d M Y');
                                    }
                                @endphp
                                <button type="button" data-trip-date="{{ $itinerary->start_date->toDateString() }}"
                                    class="trip-date-range hidden lg:inline-flex items-center gap-1.5 hover:underline"
                                    aria-controls="tripCalendar" title="Lihat jadwal di kalender">
                                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M3 10h18M8 3v4m8-4v4"/></svg>
                                    {{ $dates }}
                                </button>
                                <span class="trip-date-range lg:hidden">{{ $dates }}</span>
                            @else
                                <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">Belum dijadwalkan</span>
                            @endif
                        </div>

                        @php $firstDest = $itinerary->items->first()?->destination; @endphp
                        <div class="flex items-center gap-3.5">
                            @if($firstDest)
                                <x-pexels-image
                                    :src="$firstDest->primaryImageUrl()"
                                    :query="$firstDest->name"
                                    :category="$firstDest->category"
                                    :location="$firstDest->location_name"
                                    :alt="$firstDest->name"
                                    :seed="'itin-card-' . $itinerary->id . '-' . $firstDest->slug"
                                    size="medium"
                                    :compact="true"
                                    :show-credit="false"
                                    class="shrink-0 size-14 sm:size-16 rounded-2xl border border-slate-200/80 dark:border-slate-700"
                                />
                            @endif
                            <h2 class="font-extrabold text-slate-900 dark:text-white text-lg lg:text-xl wrap-anywhere hover:text-emerald-600 dark:hover:text-emerald-400 transition">
                                <a href="{{ route('itineraries.show', $itinerary) }}">{{ $itinerary->title }}</a>
                            </h2>
                        </div>

                        @if($itinerary->items->isNotEmpty())
                            <ol class="space-y-3 rounded-2xl bg-slate-50 dark:bg-slate-900/60 p-3.5 sm:p-4">
                                @foreach($itinerary->items->take(3) as $item)
                                    <li class="flex items-center gap-3 text-xs text-slate-600 dark:text-slate-300">
                                        <span class="shrink-0 font-semibold">Hari {{ $item->day_number }}</span>
                                        <span aria-hidden="true" class="relative size-2.5 shrink-0 rounded-full bg-emerald-500 ring-4 ring-emerald-500/10 {{ !$loop->last ? 'after:absolute after:top-full after:left-1/2 after:border-l after:border-dashed after:border-emerald-400 after:h-5' : '' }}"></span>
                                        <span class="truncate font-bold sm:text-sm text-slate-800 dark:text-slate-100">{{ $item->destination?->name ?? 'Destinasi tidak tersedia' }}</span>
                                        <span class="hidden lg:block truncate ml-auto">{{ $item->destination?->location_name ?? '' }}</span>
                                    </li>
                                @endforeach
                                @if($itinerary->items->count() > 3)
                                    <li class="text-xs text-slate-500 dark:text-slate-400">+ {{ $itinerary->items->count() - 3 }} destinasi lainnya</li>
                                @endif
                            </ol>
                        @else
                            <p class="text-sm text-slate-500 dark:text-slate-400">Tambahkan destinasi pertama untuk mulai menyusun rute.</p>
                        @endif

                        <div class="mt-auto pt-4 border-t border-slate-100 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3">
                            <div class="max-sm:w-full text-xs text-slate-500 dark:text-slate-400">
                                Estimasi anggaran
                                <strong class="ml-1 sm:ml-0 sm:block text-sm font-extrabold text-slate-900 dark:text-white">Rp {{ number_format($itinerary->items->sum('effective_budget') + $itinerary->expenses_sum_amount, 0, ',', '.') }}</strong>
                            </div>
                            <a href="{{ route('itineraries.show', $itinerary) }}"
                                class="inline-flex items-center min-h-11 sm:min-h-10 sm:ml-auto px-4 py-2 rounded-xl text-sm sm:text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-2xs transition">
                                Buka Rencana →
                            </a>

                            <div class="flex items-center gap-1">
                                <form action="{{ route('itineraries.clone', $itinerary) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center justify-center p-2 rounded-xl text-slate-500 dark:text-slate-400 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-500/15 transition" title="Kloning Itinerary">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                    </button>
                                </form>

                                <form action="{{ route('itineraries.destroy', $itinerary) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus rencana perjalanan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="inline-flex items-center justify-center p-2 rounded-xl text-slate-400 dark:text-slate-500 hover:text-rose-600 dark:hover:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/15 transition" title="Hapus Itinerary">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                @endforeach
                @if($itineraries->hasPages())
                    <div class="col-span-full">{{ $itineraries->links() }}</div>
                @endif
            </div>

            <aside id="tripCalendar" class="hidden lg:block lg:sticky top-25 bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 rounded-3xl shadow-xs p-5 xl:p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="font-extrabold text-lg text-slate-900 dark:text-white">Kalender perjalanan</h2>
                    <button type="button" id="calendarToday" class="py-2 px-3 text-xs font-bold rounded-xl text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-500/15 hover:bg-emerald-100 dark:hover:bg-emerald-500/25">Hari ini</button>
                </div>
                <div class="flex items-center justify-between">
                    <button type="button" data-month-change="-1" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700" aria-label="Bulan sebelumnya">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg>
                    </button>
                    <h3 id="calendarMonth" class="font-bold text-sm" aria-live="polite"></h3>
                    <button type="button" data-month-change="1" class="p-2 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700" aria-label="Bulan berikutnya">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                    </button>
                </div>
                <div class="grid grid-cols-7 text-center text-xs font-bold text-slate-500 dark:text-slate-400">
                    @foreach(['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $weekday)
                        <span>{{ $weekday }}</span>
                    @endforeach
                </div>
                <div id="calendarDays" class="grid grid-cols-7 gap-y-1 text-sm text-center"></div>
                <div class="pt-4 border-t border-slate-100 dark:border-slate-700 space-y-2" aria-live="polite">
                    <h3 class="text-xs text-slate-500 dark:text-slate-400 font-semibold" id="calendarLabel"></h3>
                    <div class="max-h-40 overflow-y-auto space-y-2">
                        @foreach($calendarTrips as $trip)
                            <a href="{{ route('itineraries.show', $trip) }}" data-start="{{ $trip->start_date->toDateString() }}" data-end="{{ ($trip->end_date ?? $trip->start_date)->toDateString() }}"
                                class="block rounded-xl bg-emerald-50 dark:bg-emerald-500/10 hover:bg-emerald-100 dark:hover:bg-emerald-500/20 p-3 text-emerald-800 dark:text-emerald-300">
                                <span class="block font-bold text-sm wrap-anywhere">{{ $trip->title }} →</span>
                                <span class="text-xs">{{ $trip->start_date->locale('id')->translatedFormat('d M Y') }}@if($trip->end_date) – {{ $trip->end_date->locale('id')->translatedFormat('d M Y') }}@endif</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </aside>
        </div>
    @else
        <div class="bg-white dark:bg-slate-800 rounded-3xl px-5 py-8 sm:p-12 text-center border border-slate-200/80 dark:border-slate-700 space-y-4 max-w-md mx-auto">
            <div class="text-4xl">🗓️</div>
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">Belum Ada Rencana Perjalanan</h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                Mulai susun petualangan impian Anda dengan membuat rencana perjalanan pertama sekarang!
            </p>
            <div class="flex flex-wrap items-center justify-center gap-2.5">
                @if($aiEnabled)
                    <button type="button" onclick="document.getElementById('aiItineraryModal').showModal()"
                        class="px-5 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 dark:bg-violet-600 dark:hover:bg-violet-500 text-white text-xs font-bold transition">
                        Susun dengan Trippin Assistant ✨
                    </button>
                @endif
                <button type="button" onclick="document.getElementById('newItineraryModal').showModal()"
                    class="px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition">
                    + Buat Rencana Perjalanan
                </button>
            </div>
        </div>
    @endif
</div>

<!-- Modal Buat Itinerary Baru -->
<dialog id="newItineraryModal" aria-labelledby="newItineraryModalTitle" class="trip-dialog bg-white dark:bg-slate-800 text-inherit rounded-t-3xl sm:rounded-3xl shadow-2xl">
    <div class="p-5 sm:p-8 space-y-5">
        <div class="flex items-center justify-between gap-2 pb-2 border-b border-slate-100 dark:border-slate-700">
            <h3 id="newItineraryModalTitle" class="font-extrabold text-slate-900 dark:text-white text-base">Buat Rencana Perjalanan Baru</h3>
            <button type="button" onclick="document.getElementById('newItineraryModal').close()" aria-label="Tutup" class="flex shrink-0 items-center justify-center rounded-xl text-slate-500 hover:text-slate-600 dark:text-slate-400 dark:hover:text-slate-200">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form action="{{ route('itineraries.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="title" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Judul Rencana Perjalanan</label>
                <input type="text" id="title" name="title" required placeholder="Contoh: Liburan ke Bali"
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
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

            <div class="pt-3 flex items-center justify-end gap-2 sm:gap-3 border-t border-slate-100 dark:border-slate-700">
                <button type="button" onclick="document.getElementById('newItineraryModal').close()" class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700">
                    Batal
                </button>
                <button type="submit" class="max-sm:flex-1 px-3 sm:px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs">
                    Simpan &amp; Lanjutkan
                </button>
            </div>
        </form>
    </div>
</dialog>
@if($itineraries->isNotEmpty())
<script>
(() => {
    const calendar = document.getElementById('tripCalendar');
    const trips = [...calendar.querySelectorAll('[data-start]')];
    const today = new Date();
    const dateKey = date => [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
    const todayKey = dateKey(today);
    const startOfMonth = date => new Date(date.getFullYear(), date.getMonth(), 1);
    const nextTrip = trips.find(trip => trip.dataset.end >= todayKey);
    const initialDate = nextTrip
        ? (nextTrip.dataset.start > todayKey ? nextTrip.dataset.start : todayKey)
        : trips.at(-1)?.dataset.end ?? todayKey;
    let month = startOfMonth(new Date(initialDate + 'T00:00:00'));
    let selected = null;

    function renderCalendar() {
        const days = document.getElementById('calendarDays');
        const first = dateKey(month);
        const last = new Date(month.getFullYear(), month.getMonth() + 1, 0);
        const lastKey = dateKey(last);
        const events = trips.filter(trip => trip.dataset.start <= lastKey && trip.dataset.end >= first);

        document.getElementById('calendarMonth').textContent = month.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
        days.replaceChildren();
        for (let number = 1; number <= last.getDate(); number++) {
            const date = new Date(month.getFullYear(), month.getMonth(), number);
            const key = dateKey(date);
            const activeTrips = events.filter(trip => trip.dataset.start <= key && trip.dataset.end >= key);
            const scheduled = activeTrips.length > 0;
            const cell = document.createElement(scheduled ? 'button' : 'span');
            cell.className = 'grid place-items-center h-9';
            cell.textContent = number;
            if (number === 1) cell.style.gridColumnStart = month.getDay() || 7;
            if (key === todayKey) {
                cell.setAttribute('aria-current', 'date');
                cell.classList.add('ring-2', 'ring-inset', 'ring-emerald-500', 'font-bold');
                if (!scheduled) cell.classList.add('rounded-xl');
            }
            if (scheduled) {
                cell.type = 'button';
                cell.setAttribute('aria-label', date.toLocaleDateString('id-ID', { dateStyle: 'long' }));
                cell.setAttribute('aria-pressed', String(selected === key));
                cell.classList.add('calendar-trip-day');
                if (number === 1 || date.getDay() === 1 || !activeTrips.some(trip => trip.dataset.start < key)) {
                    cell.classList.add('rounded-s-xl');
                }
                if (key === lastKey || date.getDay() === 0 || !activeTrips.some(trip => trip.dataset.end > key)) {
                    cell.classList.add('rounded-e-xl');
                }
                if (activeTrips.some(trip => trip.dataset.start === key || trip.dataset.end === key)) {
                    cell.classList.add('calendar-endpoint');
                }
                cell.addEventListener('click', () => {
                    selected = selected === key ? null : key;
                    renderCalendar();
                    days.children[number - 1].focus({ preventScroll: true });
                });
            }
            days.append(cell);
        }

        trips.forEach(trip => {
            trip.hidden = trip.dataset.start > (selected || lastKey) || trip.dataset.end < (selected || first);
        });
        document.getElementById('calendarLabel').textContent = selected
            ? 'Jadwal ' + new Date(selected + 'T00:00:00').toLocaleDateString('id-ID', { dateStyle: 'long' })
            : events.length ? 'Perjalanan bulan ini' : 'Belum ada perjalanan bulan ini.';
    }

    calendar.querySelectorAll('[data-month-change]').forEach(button => {
        button.addEventListener('click', () => {
            month.setMonth(month.getMonth() + Number(button.dataset.monthChange));
            selected = null;
            renderCalendar();
        });
    });
    document.getElementById('calendarToday').addEventListener('click', () => {
        month = startOfMonth(today);
        selected = null;
        renderCalendar();
    });

    document.querySelectorAll('[data-trip-date]').forEach(button => {
        button.addEventListener('click', () => {
            selected = button.dataset.tripDate;
            month = startOfMonth(new Date(selected + 'T00:00:00'));
            renderCalendar();
            calendar.querySelector('[aria-pressed="true"]')?.focus({ preventScroll: true });
        });
    });
    renderCalendar();
})();
</script>
@endif

@if($aiEnabled)
<!-- Modal Susun Itinerary Trippin Assistant -->
<dialog id="aiItineraryModal" aria-labelledby="aiItineraryModalTitle" class="trip-dialog bg-white dark:bg-slate-800 text-inherit rounded-t-3xl sm:rounded-3xl shadow-2xl max-w-lg w-full">
    <div class="p-5 sm:p-8 space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-violet-100 dark:bg-violet-500/20 text-violet-700 dark:text-violet-300">
                    Trippin Assistant
                </span>
                <h3 id="aiItineraryModalTitle" class="font-extrabold text-slate-900 dark:text-white text-base mt-1">Susun Itinerary Otomatis</h3>
            </div>
            <button type="button" onclick="document.getElementById('aiItineraryModal').close()" class="text-slate-400 hover:text-slate-600 dark:hover:text-slate-200" aria-label="Tutup">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <x-assistant-loader id="aiItineraryLoader" title="Trippin Assistant sedang menyusun itinerary Anda..." subtitle="Memilih destinasi terbaik, menyusun urutan harian, dan mengoptimasi rute perjalanan." />

        <form id="aiItineraryForm" action="{{ route('ai.itineraries.generate') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="ai_location" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Tujuan / Kota (Opsional)</label>
                <input type="text" id="ai_location" name="location" value="{{ old('location') }}" maxlength="120"
                    placeholder="Contoh: Bali, Yogyakarta"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="ai_days" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Jumlah Hari *</label>
                    <select id="ai_days" name="days" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
                        @for($d = 1; $d <= 7; $d++)
                            <option value="{{ $d }}" {{ (int) old('days', 3) === $d ? 'selected' : '' }}>{{ $d }} Hari</option>
                        @endfor
                    </select>
                </div>
                <div>
                    <label for="ai_destinations_per_day" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Destinasi per Hari *</label>
                    <select id="ai_destinations_per_day" name="destinations_per_day" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500">
                        @for($perDay = 1; $perDay <= 6; $perDay++)
                            <option value="{{ $perDay }}" {{ (int) old('destinations_per_day', 3) === $perDay ? 'selected' : '' }}>{{ $perDay }} Destinasi / hari</option>
                        @endfor
                    </select>
                </div>
            </div>

            <div>
                <span class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Minat / Kategori (Opsional)</span>
                <div class="flex flex-wrap gap-2">
                    @foreach(['pantai' => 'Pantai', 'gunung' => 'Gunung', 'budaya' => 'Budaya', 'kuliner' => 'Kuliner', 'lainnya' => 'Lainnya'] as $catKey => $catLabel)
                        <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/70 has-checked:border-violet-500 has-checked:bg-violet-50 dark:has-checked:bg-violet-500/20 text-xs font-semibold text-slate-700 dark:text-slate-200 transition">
                            <input type="checkbox" name="categories[]" value="{{ $catKey }}" class="rounded text-violet-600 focus:ring-violet-500">
                            <span>{{ $catLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="ai_budget" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Target Budget (Rp, Opsional)</label>
                    <input type="text" inputmode="numeric" autocomplete="off" data-currency-input id="ai_budget" name="budget" value="{{ \App\Support\CurrencyInput::formatForDisplay(old('budget')) }}"
                        placeholder="Contoh: 1.500.000"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
                </div>
                <div>
                    <label for="ai_start_date" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Tanggal Mulai (Opsional)</label>
                    <input type="date" id="ai_start_date" name="start_date" value="{{ old('start_date') }}"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
                </div>
            </div>

            <div>
                <label for="ai_preferences" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Preferensi Tambahan (Opsional)</label>
                <textarea id="ai_preferences" name="preferences" rows="2" maxlength="300"
                    placeholder="Contoh: liburan santai bersama keluarga, hindari jadwal terlalu padat..."
                    class="w-full px-3.5 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">{{ old('preferences') }}</textarea>
            </div>

            <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" name="use_favorites" value="1" class="rounded text-violet-600 focus:ring-violet-500">
                <span>Prioritaskan destinasi favorit saya jika relevan</span>
            </label>

            <div class="pt-2 flex items-center justify-end gap-2">
                <button type="button" onclick="document.getElementById('aiItineraryModal').close()" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                    Batal
                </button>
                <button type="submit" id="aiItinerarySubmitBtn" class="px-5 py-2.5 rounded-xl bg-violet-600 hover:bg-violet-700 dark:bg-violet-600 dark:hover:bg-violet-500 text-white text-xs font-bold shadow-md transition">
                    Susun Itinerary ✨
                </button>
            </div>
        </form>
    </div>
</dialog>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('aiItineraryModal');
    const form = document.getElementById('aiItineraryForm');
    const loader = document.getElementById('aiItineraryLoader');
    const submitBtn = document.getElementById('aiItinerarySubmitBtn');
    const params = new URLSearchParams(window.location.search);

    if (modal && (params.get('open_assistant') === '1' || params.get('open_ai') === '1')) {
        modal.showModal();
    }

    if (form && submitBtn) {
        form.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyusun rencana...';
            if (loader) {
                loader.classList.remove('hidden');
                form.classList.add('opacity-50', 'pointer-events-none');
            }
        });
    }
});
</script>
@endif
@endsection
