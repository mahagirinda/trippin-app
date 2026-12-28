@extends('layouts.admin')

@section('title', 'Admin — Kelola Destinasi Tripin')

@section('content')
<div class="max-w-7xl mx-auto space-y-4 sm:space-y-6">
    <!-- Top Stats Counters -->
    <div class="admin-stats grid grid-cols-3 gap-2 sm:gap-5">
        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Destinasi</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1 tabular-nums">{{ number_format($stats['total_destinations']) }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center text-xl font-bold shrink-0">
                🏝️
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Wisatawan</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1 tabular-nums">{{ number_format($stats['total_users']) }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 flex items-center justify-center text-xl font-bold shrink-0">
                👥
            </div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Ulasan</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1 tabular-nums">{{ number_format($stats['total_reviews']) }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300 flex items-center justify-center text-xl font-bold shrink-0">
                ⭐
            </div>
        </div>
    </div>

    <!-- Management Card -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs overflow-hidden space-y-5 p-4 sm:p-8">
        <!-- Header: Title & Primary Actions -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="min-w-0">
                <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white tracking-tight">Manajemen Destinasi Wisata</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Tambah, perbarui, impor/ekspor, dan pantau seluruh katalog destinasi.</p>
            </div>
            <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 shrink-0">
                <a href="{{ route('admin.destinations.import-maps') }}"
                    class="inline-flex justify-center min-h-11 sm:min-h-0 items-center gap-1.5 px-3.5 py-2.5 rounded-xl font-bold text-xs text-emerald-800 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-500/15 hover:bg-emerald-100 dark:hover:bg-emerald-500/25 border border-emerald-200/80 dark:border-emerald-500/30 transition">
                    <span>🗺️ Ambil dari Maps</span>
                </a>
                <a href="{{ route('admin.destinations.create') }}"
                    class="inline-flex justify-center min-h-11 sm:min-h-0 items-center gap-1.5 px-4 py-2.5 rounded-xl font-bold text-xs text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition">
                    <span>+ Tambah Destinasi</span>
                </a>
            </div>
        </div>

        <!-- Unified Search & Utility Toolbar -->
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-900/50 p-3 flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <!-- Search Bar -->
            <form action="{{ route('admin.destinations.index') }}" method="GET" class="admin-filter flex items-center gap-2 flex-1 min-w-0">
                <div class="relative flex-1 min-w-0">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/>
                    </svg>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama destinasi atau lokasi..."
                        class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs focus:ring-2 focus:ring-emerald-500 outline-hidden">
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-emerald-600 text-white text-xs font-bold hover:bg-slate-800 dark:hover:bg-emerald-700 transition shrink-0 cursor-pointer">
                    Filter
                </button>
                @if(request('q'))
                    <a href="{{ route('admin.destinations.index') }}" class="px-3 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-200 text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-700 transition shrink-0">
                        Reset
                    </a>
                @endif
            </form>

            <!-- Secondary Utility Actions (CSV & Trash) -->
            <div class="flex flex-wrap items-center gap-2 lg:border-l lg:border-slate-200 dark:lg:border-slate-700 lg:pl-3 shrink-0">
                <a href="{{ route('admin.destinations.export', request()->only('q')) }}"
                    title="{{ request('q') ? 'Ekspor destinasi sesuai kata kunci pencarian' : 'Ekspor seluruh destinasi ke CSV' }}"
                    class="inline-flex justify-center min-h-10 sm:min-h-0 items-center gap-1.5 px-3 py-2 rounded-xl font-bold text-xs text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 transition">
                    <svg class="w-3.5 h-3.5 text-sky-600 dark:text-sky-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5m0 0l5-5m-5 5V4"/></svg>
                    <span>Ekspor CSV</span>
                </a>
                <button type="button"
                    onclick="document.getElementById('importCsvPanel').classList.toggle('hidden')"
                    class="inline-flex justify-center min-h-10 sm:min-h-0 items-center gap-1.5 px-3 py-2 rounded-xl font-bold text-xs text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 transition cursor-pointer">
                    <svg class="w-3.5 h-3.5 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M17 8l-5-5m0 0L7 8m5-5v12"/></svg>
                    <span>Impor CSV</span>
                </button>
                <a href="{{ route('admin.destinations.trash') }}"
                    class="inline-flex justify-center min-h-10 sm:min-h-0 items-center gap-1.5 px-3 py-2 rounded-xl font-bold text-xs text-rose-700 dark:text-rose-300 bg-rose-50/80 dark:bg-rose-500/15 hover:bg-rose-100 dark:hover:bg-rose-500/25 border border-rose-200/80 dark:border-rose-500/30 transition">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    <span>Tempat Sampah</span>
                    @if(($trashedCount ?? 0) > 0)
                        <span class="px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[10px] font-extrabold leading-none tabular-nums">
                            {{ $trashedCount }}
                        </span>
                    @endif
                </a>
            </div>
        </div>

        <!-- Panel Impor Massal CSV & Ringkasan Hasil -->
        <div id="importCsvPanel" class="{{ $errors->has('file') ? '' : 'hidden' }} rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50/60 dark:bg-amber-500/10 p-5 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-extrabold text-slate-900 dark:text-white">Impor Massal Data Destinasi (CSV)</h3>
                    <p class="text-[11px] text-slate-600 dark:text-slate-300 mt-0.5 leading-relaxed">
                        Kolom wajib: <code class="font-mono bg-white dark:bg-slate-800 px-1 rounded">name</code>, <code class="font-mono bg-white dark:bg-slate-800 px-1 rounded">category</code>
                        (<span class="font-semibold">pantai, gunung, budaya, kuliner, lainnya</span>),
                        <code class="font-mono bg-white dark:bg-slate-800 px-1 rounded">location_name</code>,
                        <code class="font-mono bg-white dark:bg-slate-800 px-1 rounded">latitude</code>,
                        <code class="font-mono bg-white dark:bg-slate-800 px-1 rounded">longitude</code>,
                        <code class="font-mono bg-white dark:bg-slate-800 px-1 rounded">description</code>.
                        Opsional: <code class="font-mono bg-white dark:bg-slate-800 px-1 rounded">price_estimate</code>, <code class="font-mono bg-white dark:bg-slate-800 px-1 rounded">opening_hours</code>.
                    </p>
                </div>
                <a href="{{ route('admin.destinations.import.template') }}"
                    class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-bold text-slate-800 dark:text-slate-200 bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 border border-slate-200 dark:border-slate-700 transition shrink-0">
                    <span>📄 Unduh Template CSV</span>
                </a>
            </div>

            <form action="{{ route('admin.destinations.import') }}" method="POST" enctype="multipart/form-data"
                class="flex flex-col sm:flex-row sm:items-center gap-3">
                @csrf
                <input type="file" name="file" accept=".csv,text/csv" required
                    class="flex-1 text-xs text-slate-700 dark:text-slate-200 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl px-3 py-2 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-50 dark:file:bg-emerald-500/20 file:text-emerald-700 dark:file:text-emerald-300 hover:file:bg-emerald-100 dark:hover:file:bg-emerald-500/30">
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-300 whitespace-nowrap">
                    <input type="checkbox" name="skip_duplicates" value="1" checked
                        class="rounded border-slate-300 dark:border-slate-600 text-emerald-600 focus:ring-emerald-500">
                    <span>Lewati nama duplikat</span>
                </label>
                <button type="submit"
                    class="px-4 py-2.5 rounded-xl bg-slate-900 dark:bg-emerald-600 hover:bg-slate-800 dark:hover:bg-emerald-700 text-white text-xs font-bold transition whitespace-nowrap cursor-pointer">
                    Mulai Impor
                </button>
            </form>
            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                Tips: Mendukung pemisah koma (<code>,</code>) maupun titik koma (<code>;</code>) dari Excel Indonesia, maksimal 5 MB dan 1.000 baris per unggahan.
            </p>
        </div>

        @if(session('import_summary'))
            @php
                $summary = session('import_summary');
            @endphp
            <div class="rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 p-4 space-y-3">
                <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
                    <span class="text-slate-700 dark:text-slate-200">Ringkasan Impor CSV:</span>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300">Berhasil: {{ $summary['imported'] }}</span>
                    <span class="px-2.5 py-1 rounded-full bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300">Dilewati: {{ $summary['skipped'] }}</span>
                    <span class="px-2.5 py-1 rounded-full bg-rose-100 dark:bg-rose-500/20 text-rose-800 dark:text-rose-300">Gagal: {{ $summary['failed'] }}</span>
                </div>

                @if(!empty($summary['details']))
                    <div class="max-h-56 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 divide-y divide-slate-100 dark:divide-slate-700">
                        @foreach($summary['details'] as $detail)
                            <div class="px-3.5 py-2 text-[11px] flex items-start justify-between gap-3">
                                <div>
                                    <span class="font-bold text-slate-800 dark:text-slate-100">Baris {{ $detail['row'] }} ({{ $detail['name'] }}):</span>
                                    <span class="text-slate-600 dark:text-slate-300">{{ $detail['message'] }}</span>
                                </div>
                                <span class="px-2 py-0.5 rounded-full font-bold uppercase text-[10px] shrink-0 {{ $detail['status'] === 'skipped' ? 'bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300' : 'bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300' }}">
                                    {{ $detail['status'] === 'skipped' ? 'Dilewati' : 'Gagal' }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        <!-- Toolbar Tindakan Massal -->
        <div id="bulkActionToolbar" class="hidden rounded-2xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50/70 dark:bg-emerald-500/10 p-3.5">
            <form id="bulkActionForm" action="{{ route('admin.destinations.bulk-action') }}" method="POST"
                class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                @csrf
                <input type="hidden" name="current_q" value="{{ request('q') }}">
                <div id="bulkSelectedIdsContainer"></div>

                <div class="flex items-center gap-2.5 text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100">
                    <span class="inline-flex items-center justify-center min-w-7 h-7 px-2 rounded-lg bg-emerald-600 text-white text-xs font-extrabold tabular-nums" id="bulkSelectedCount">0</span>
                    <span>destinasi dipilih</span>
                    <button type="button" id="bulkClearButton"
                        class="text-xs font-semibold text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white underline underline-offset-2 ml-1 cursor-pointer">
                        Batal pilih
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select id="bulkActionSelect" name="action" required
                        class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-emerald-500 outline-hidden">
                        <option value="update_category">Ubah Kategori Massal</option>
                        <option value="delete">Hapus Massal</option>
                    </select>

                    <div id="bulkCategoryWrapper" class="flex items-center gap-2">
                        <select id="bulkCategorySelect" name="category" required
                            class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-bold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-emerald-500 outline-hidden">
                            <option value="">-- Pilih Kategori --</option>
                            <option value="pantai">Pantai</option>
                            <option value="gunung">Gunung</option>
                            <option value="budaya">Budaya</option>
                            <option value="kuliner">Kuliner</option>
                            <option value="lainnya">Lainnya</option>
                        </select>
                    </div>

                    <button type="submit" id="bulkSubmitButton"
                        class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-emerald-600 hover:bg-slate-800 dark:hover:bg-emerald-700 text-white text-xs font-bold transition cursor-pointer">
                        Terapkan
                    </button>
                </div>
            </form>
        </div>

        <!-- Table -->
        <div class="@container overflow-x-auto rounded-2xl border border-slate-200/80 dark:border-slate-700/80">
            @php
                $categoryBadgeStyles = [
                    'pantai' => 'bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 border-sky-200/80 dark:border-sky-500/30',
                    'gunung' => 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-200/80 dark:border-emerald-500/30',
                    'budaya' => 'bg-violet-50 dark:bg-violet-500/15 text-violet-700 dark:text-violet-300 border-violet-200/80 dark:border-violet-500/30',
                    'kuliner' => 'bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-200/80 dark:border-amber-500/30',
                ];
            @endphp
            <table class="record-table w-full text-left text-xs text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-slate-500 dark:text-slate-400 uppercase font-bold text-[11px] tracking-wider border-b border-slate-200/80 dark:border-slate-700">
                    <tr>
                        <th class="px-4 py-3.5 w-10">
                            <input type="checkbox" id="selectAllDestinations" aria-label="Pilih semua destinasi di halaman ini"
                                class="w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                        </th>
                        <th class="px-4 py-3.5">Destinasi</th>
                        <th class="px-4 py-3.5">Kategori</th>
                        <th class="px-4 py-3.5">Lokasi & Koordinat</th>
                        <th class="px-4 py-3.5">Tiket</th>
                        <th class="px-4 py-3.5">Ulasan</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700/80">
                    @forelse($destinations as $item)
                        <tr data-bulk-row class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition">
                            <td data-label="Pilih" class="px-4 py-3.5 w-10 align-middle">
                                <input type="checkbox" value="{{ $item->id }}" data-name="{{ $item->name }}"
                                    aria-label="Pilih {{ $item->name }}"
                                    class="bulk-select-item w-4 h-4 rounded border-slate-300 dark:border-slate-600 text-emerald-600 focus:ring-emerald-500 cursor-pointer">
                            </td>
                            <td class="px-4 py-3.5 align-middle">
                                <div class="flex items-center gap-3 min-w-0">
                                    <x-pexels-image
                                        :src="$item->primaryImageUrl()"
                                        :query="$item->name"
                                        :category="$item->category"
                                        :location="$item->location_name"
                                        :alt="$item->name"
                                        :seed="'admin-dest-' . $item->slug"
                                        size="medium"
                                        :compact="true"
                                        :show-credit="false"
                                        class="shrink-0 size-11 rounded-xl border border-slate-200/80 dark:border-slate-700"
                                    />
                                    <a href="{{ route('destinations.show', $item) }}" target="_blank" class="inline-flex items-center gap-1.5 text-sm font-bold text-slate-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition min-w-0">
                                        <span class="truncate">{{ $item->name }}</span>
                                        <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                    </a>
                                </div>
                            </td>
                            <td data-label="Kategori" class="px-4 py-3.5 align-middle whitespace-nowrap">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider border {{ $categoryBadgeStyles[$item->category] ?? 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 border-slate-200/80 dark:border-slate-600' }}">
                                    {{ $item->category }}
                                </span>
                            </td>
                            <td data-label="Lokasi" class="px-4 py-3.5 align-middle">
                                <p class="font-semibold text-slate-700 dark:text-slate-200">{{ $item->location_name }}</p>
                                <p class="text-[11px] font-mono text-slate-400 dark:text-slate-500 mt-0.5 tabular-nums">
                                    {{ number_format((float) $item->latitude, 4) }}, {{ number_format((float) $item->longitude, 4) }}
                                </p>
                            </td>
                            <td data-label="Tiket" class="px-4 py-3.5 align-middle whitespace-nowrap font-bold text-slate-800 dark:text-slate-100 tabular-nums">
                                @if($item->price_estimate)
                                    Rp {{ number_format($item->price_estimate, 0, ',', '.') }}
                                @else
                                    <span class="text-emerald-600 dark:text-emerald-400">Gratis</span>
                                @endif
                            </td>
                            <td data-label="Ulasan" class="px-4 py-3.5 align-middle whitespace-nowrap">
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 font-bold text-[11px] tabular-nums">
                                    ★ {{ number_format((float) $item->average_rating, 1) }}
                                </span>
                                <span class="text-[11px] text-slate-400 dark:text-slate-500 ml-1 tabular-nums">({{ $item->reviews_count }})</span>
                            </td>
                            <td class="px-4 py-3.5 align-middle text-right whitespace-nowrap">
                                <div class="flex items-center justify-end gap-1.5">
                                    <a href="{{ route('admin.destinations.edit', $item) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-500/15 hover:bg-indigo-100 dark:hover:bg-indigo-500/25 border border-indigo-200/70 dark:border-indigo-500/30 transition">
                                        Edit
                                    </a>
                                    <form action="{{ route('admin.destinations.destroy', $item) }}" method="POST" onsubmit="return confirm('Pindahkan destinasi ini ke Tempat Sampah? Data masih bisa dipulihkan nanti.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-500/15 hover:bg-rose-100 dark:hover:bg-rose-500/25 border border-rose-200/70 dark:border-rose-500/30 transition cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-12 text-center">
                                <p class="text-2xl mb-1.5">🏝️</p>
                                <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Tidak ada destinasi ditemukan</p>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">Tambahkan destinasi baru atau ubah kata kunci pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($destinations->hasPages())
            <div class="pt-4 border-t border-slate-100 dark:border-slate-700">
                {{ $destinations->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const toolbar = document.getElementById('bulkActionToolbar');
        const form = document.getElementById('bulkActionForm');
        const idsContainer = document.getElementById('bulkSelectedIdsContainer');
        const countBadge = document.getElementById('bulkSelectedCount');
        const selectAll = document.getElementById('selectAllDestinations');
        const actionSelect = document.getElementById('bulkActionSelect');
        const categoryWrapper = document.getElementById('bulkCategoryWrapper');
        const categorySelect = document.getElementById('bulkCategorySelect');
        const submitButton = document.getElementById('bulkSubmitButton');
        const clearButton = document.getElementById('bulkClearButton');

        if (!toolbar || !form || !selectAll) {
            return;
        }

        function getCheckboxes() {
            return Array.from(document.querySelectorAll('.bulk-select-item'));
        }

        function getCheckedCheckboxes() {
            return getCheckboxes().filter((cb) => cb.checked);
        }

        function syncActionMode() {
            const isDelete = actionSelect.value === 'delete';

            categoryWrapper.classList.toggle('hidden', isDelete);
            categorySelect.disabled = isDelete;
            categorySelect.required = !isDelete;

            if (isDelete) {
                submitButton.textContent = 'Hapus Terpilih';
                submitButton.classList.remove('bg-slate-900', 'hover:bg-slate-800', 'dark:bg-emerald-600', 'dark:hover:bg-emerald-700');
                submitButton.classList.add('bg-rose-600', 'hover:bg-rose-700');
            } else {
                submitButton.textContent = 'Terapkan';
                submitButton.classList.remove('bg-rose-600', 'hover:bg-rose-700');
                submitButton.classList.add('bg-slate-900', 'hover:bg-slate-800', 'dark:bg-emerald-600', 'dark:hover:bg-emerald-700');
            }
        }

        function syncBulkUi() {
            const checkboxes = getCheckboxes();
            const checked = checkboxes.filter((cb) => cb.checked);
            const total = checkboxes.length;
            const count = checked.length;

            checkboxes.forEach((cb) => {
                const row = cb.closest('tr[data-bulk-row]');
                if (row) {
                    row.classList.toggle('bg-emerald-50/50', cb.checked);
                    row.classList.toggle('dark:bg-emerald-500/10', cb.checked);
                }
            });

            countBadge.textContent = String(count);
            toolbar.classList.toggle('hidden', count === 0);

            selectAll.disabled = total === 0;
            selectAll.checked = total > 0 && count === total;
            selectAll.indeterminate = count > 0 && count < total;
        }

        selectAll.addEventListener('change', () => {
            getCheckboxes().forEach((cb) => {
                cb.checked = selectAll.checked;
            });
            syncBulkUi();
        });

        document.addEventListener('change', (e) => {
            if (e.target.classList && e.target.classList.contains('bulk-select-item')) {
                syncBulkUi();
            }
        });

        actionSelect.addEventListener('change', syncActionMode);

        clearButton.addEventListener('click', () => {
            getCheckboxes().forEach((cb) => {
                cb.checked = false;
            });
            syncBulkUi();
        });

        form.addEventListener('submit', (e) => {
            const checked = getCheckedCheckboxes();

            if (checked.length === 0) {
                e.preventDefault();
                alert('Pilih minimal satu destinasi terlebih dahulu.');
                return;
            }

            if (actionSelect.value === 'update_category') {
                if (!categorySelect.value) {
                    e.preventDefault();
                    alert('Pilih kategori tujuan terlebih dahulu.');
                    return;
                }
                const label = categorySelect.options[categorySelect.selectedIndex].text;
                if (!confirm(`Ubah kategori ${checked.length} destinasi yang dipilih menjadi "${label}"?`)) {
                    e.preventDefault();
                    return;
                }
            } else if (actionSelect.value === 'delete') {
                if (!confirm(`Pindahkan ${checked.length} destinasi yang dipilih ke Tempat Sampah? Data masih bisa dipulihkan.`)) {
                    e.preventDefault();
                    return;
                }
            }

            idsContainer.innerHTML = '';
            checked.forEach((cb) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'ids[]';
                input.value = cb.value;
                idsContainer.appendChild(input);
            });
        });

        window.addEventListener('pageshow', () => {
            syncActionMode();
            syncBulkUi();
        });

        syncActionMode();
        syncBulkUi();
    })();
</script>
@endpush
