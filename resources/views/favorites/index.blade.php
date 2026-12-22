@extends('layouts.app')

@section('title', 'Destinasi Favorit Saya — Tripin')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-8 space-y-4 sm:space-y-6">
    <!-- Header -->
    <div class="bg-white dark:bg-slate-800 p-4 sm:p-8 lg:p-6 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30 uppercase tracking-wider">
                Koleksi Pribadi
            </span>
            <h1 class="text-xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight mt-2">Destinasi Favorit Saya</h1>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400" aria-live="polite">
                <span id="favoriteCount">{{ $favorites->total() }}</span> destinasi {{ $search !== '' ? 'ditemukan' : ($activeFolderModel ? 'di folder "' . $activeFolderModel->name . '"' : ($activeFolder === 'uncategorized' ? 'tanpa folder' : 'tersimpan')) }}
                @if($allFavoritesCount > 0)
                    <span class="hidden lg:inline">· Kelompokkan ke dalam folder wishlist sesuai rencana liburanmu.</span>
                @endif
            </p>
        </div>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 md:w-1/2 md:justify-end">
            @if($allFavoritesCount > 0 || $search !== '')
                <form action="{{ route('favorites.index') }}" method="GET" role="search" class="flex gap-2 items-center flex-1">
                    @if($activeFolder !== 'all')
                        <input type="hidden" name="folder" value="{{ $activeFolder }}">
                    @endif
                    <div class="relative min-w-0 grow">
                        <label for="search-favorites" class="sr-only">Cari berdasarkan nama, lokasi, atau kategori</label>
                        <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 size-4 text-slate-500 dark:text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>
                        <input type="search" name="q" value="{{ $search }}" maxlength="120" id="search-favorites" placeholder="Cari favorit"
                            class="w-full h-11 rounded-2xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 pl-10 pr-3 text-sm focus:ring-2 focus:ring-emerald-500 focus:outline-hidden">
                    </div>
                    <button type="submit" class="h-11 px-4 rounded-2xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition cursor-pointer">Cari</button>
                </form>
            @endif
            <button type="button" onclick="openCreateFolderModal()"
                class="h-11 px-4 rounded-2xl bg-slate-900 dark:bg-emerald-600 hover:bg-slate-800 dark:hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold inline-flex items-center justify-center gap-1.5 shadow-xs transition shrink-0 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/></svg>
                <span>Buat Folder</span>
            </button>
        </div>
    </div>

    <!-- Wishlist Folders Bar -->
    <section aria-label="Folder wishlist favorit" class="bg-white dark:bg-slate-800 p-3.5 sm:p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs space-y-3">
        <div class="flex items-center justify-between gap-2">
            <h2 class="text-xs font-extrabold text-slate-500 dark:text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 7a2 2 0 012-2h4l2 2h8a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2V7z"/></svg>
                Folder Koleksi Wishlist
            </h2>
            <span class="text-[11px] font-semibold text-slate-400 dark:text-slate-500">{{ $folders->count() }} folder kustom</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('favorites.index', array_filter(['q' => $search !== '' ? $search : null])) }}"
                aria-current="{{ $activeFolder === 'all' ? 'true' : 'false' }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold border transition {{ $activeFolder === 'all' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-emerald-400' }}">
                <span>Semua Favorit</span>
                <span id="folder-count-all" class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums {{ $activeFolder === 'all' ? 'bg-white/20 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200' }}">{{ $allFavoritesCount }}</span>
            </a>

            <a href="{{ route('favorites.index', array_filter(['folder' => 'uncategorized', 'q' => $search !== '' ? $search : null])) }}"
                aria-current="{{ $activeFolder === 'uncategorized' ? 'true' : 'false' }}"
                class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold border transition {{ $activeFolder === 'uncategorized' ? 'bg-emerald-600 text-white border-emerald-600 shadow-xs' : 'bg-slate-50 dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-emerald-400' }}">
                <span>Tanpa Folder</span>
                <span id="folder-count-uncategorized" class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums {{ $activeFolder === 'uncategorized' ? 'bg-white/20 text-white' : 'bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200' }}">{{ $uncategorizedCount }}</span>
            </a>

            @foreach($folders as $folder)
                @php $isFolderActive = $activeFolderModel && $activeFolderModel->id === $folder->id; @endphp
                <a href="{{ route('favorites.index', array_filter(['folder' => $folder->id, 'q' => $search !== '' ? $search : null])) }}"
                    aria-current="{{ $isFolderActive ? 'true' : 'false' }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold border transition {{ $isFolderActive ? 'bg-emerald-600 text-white border-emerald-600 shadow-2xs' : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700 hover:border-emerald-400' }}">
                    <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $isFolderActive ? 'bg-white' : $folder->dotClass() }}"></span>
                    <span class="max-w-44 truncate">{{ $folder->name }}</span>
                    <span id="folder-count-{{ $folder->id }}" class="px-1.5 py-0.5 rounded-full text-[10px] tabular-nums {{ $isFolderActive ? 'bg-white/20 text-white' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">{{ $folder->favorites_count }}</span>
                </a>
            @endforeach
        </div>

        @if($activeFolderModel)
            <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex items-start gap-2.5 min-w-0">
                    <span class="mt-1 w-3 h-3 rounded-full shrink-0 {{ $activeFolderModel->dotClass() }}"></span>
                    <div class="min-w-0">
                        <p class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $activeFolderModel->name }}</p>
                        @if($activeFolderModel->description)
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $activeFolderModel->description }}</p>
                        @endif
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button"
                        data-folder-id="{{ $activeFolderModel->id }}"
                        data-folder-name="{{ $activeFolderModel->name }}"
                        data-folder-color="{{ $activeFolderModel->color }}"
                        data-folder-description="{{ $activeFolderModel->description ?? '' }}"
                        data-update-url="{{ route('favorites.folders.update', $activeFolderModel) }}"
                        onclick="openEditFolderModal(this)"
                        class="px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 text-xs font-bold transition cursor-pointer">
                        Edit Folder
                    </button>
                    <button type="button"
                        data-folder-name="{{ $activeFolderModel->name }}"
                        data-delete-url="{{ route('favorites.folders.destroy', $activeFolderModel) }}"
                        onclick="openDeleteFolderModal(this)"
                        class="px-3 py-1.5 rounded-xl bg-rose-50 dark:bg-rose-500/15 hover:bg-rose-100 dark:hover:bg-rose-500/25 text-rose-600 dark:text-rose-300 border border-rose-200/80 dark:border-rose-500/30 text-xs font-bold transition cursor-pointer">
                        Hapus Folder
                    </button>
                </div>
            </div>
        @endif
    </section>

    @if($search !== '')
        <div class="flex items-center gap-3 text-sm">
            <span class="truncate">Hasil untuk <strong>“{{ $search }}”</strong></span>
            <a href="{{ route('favorites.index', array_filter(['folder' => $activeFolder !== 'all' ? $activeFolder : null])) }}" class="shrink-0 text-emerald-700 dark:text-emerald-400 font-bold hover:underline">Tampilkan semua</a>
        </div>
    @endif

    @if($favorites->isNotEmpty())
        <div class="grid items-start lg:grid-cols-[minmax(0,1.45fr)_minmax(0,1fr)] gap-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-4 sm:gap-5 wrap-anywhere">
                @foreach($favorites as $fav)
                    @php $dest = $fav->destination; @endphp
                    @if($dest)
                        <article id="fav-card-{{ $dest->id }}" data-favorite-id="{{ $fav->id }}" data-folder-id="{{ $fav->favorite_folder_id ?? '' }}"
                            class="group relative bg-white dark:bg-slate-800 rounded-3xl overflow-hidden border border-slate-200/80 dark:border-slate-700 shadow-xs hover:shadow-md transition-all duration-300 flex flex-col justify-between lg:grid lg:grid-cols-[32%_1fr] lg:grid-rows-[1fr_auto]">
                            <div class="lg:contents">
                                @php $destImage = $dest->primaryImageUrl(); @endphp
                                <div class="relative h-36 sm:h-48 lg:h-auto lg:row-span-2 lg:min-h-48 bg-slate-100 dark:bg-slate-700 overflow-hidden">
                                    @if($destImage)
                                        <img src="{{ $destImage }}" alt="{{ $dest->name }}" loading="lazy" class="lg:absolute lg:inset-0 w-full h-full object-cover group-hover:scale-105 transition duration-500">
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

                                    <button type="button" data-remove-url="{{ route('favorites.toggle', $dest) }}" onclick="removeFavorite(this)"
                                        class="absolute z-10 top-2 right-3 lg:top-3 p-3 lg:p-2 rounded-full bg-white/90 dark:bg-slate-900/85 backdrop-blur-md text-rose-500 hover:text-rose-700 dark:hover:text-rose-400 shadow-xs transition cursor-pointer"
                                        aria-label="Hapus {{ $dest->name }} dari favorit" title="Hapus dari favorit">
                                        <svg class="size-5 lg:size-4 fill-rose-500" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
                                        </svg>
                                    </button>
                                </div>

                                <div class="p-4 sm:p-5 space-y-2">
                                    <div class="flex items-center justify-between gap-2 flex-wrap">
                                        <div class="flex items-center gap-1 text-xs font-semibold text-slate-500 dark:text-slate-400 min-w-0">
                                            <svg class="w-3.5 h-3.5 text-slate-400 dark:text-slate-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                            <span class="truncate">{{ $dest->location_name }}</span>
                                        </div>

                                        <span data-folder-badge class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold border {{ $fav->folder ? $fav->folder->badgeClasses() : 'bg-slate-50 dark:bg-slate-900 text-slate-500 dark:text-slate-400 border-slate-200 dark:border-slate-700' }}">
                                            <span class="w-1.5 h-1.5 rounded-full {{ $fav->folder ? $fav->folder->dotClass() : 'bg-slate-400' }}"></span>
                                            <span>{{ $fav->folder ? $fav->folder->name : 'Tanpa Folder' }}</span>
                                        </span>
                                    </div>

                                    <h3 class="font-bold text-slate-900 dark:text-white text-base lg:text-lg group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition line-clamp-2 sm:max-lg:line-clamp-1">
                                        <a href="{{ route('destinations.show', $dest) }}" class="max-lg:after:absolute max-lg:after:inset-0">{{ $dest->name }}</a>
                                    </h3>

                                    <p class="text-sm sm:text-xs text-slate-600 dark:text-slate-300 line-clamp-2 leading-relaxed">
                                        {{ $dest->description }}
                                    </p>
                                </div>
                            </div>

                            <div class="px-4 pb-4 sm:px-5 sm:pb-5 space-y-2.5">
                                @if($folders->isNotEmpty())
                                    <div class="relative z-10 flex items-center gap-2 pt-2 border-t border-slate-100 dark:border-slate-700/80">
                                        <label for="move-folder-{{ $fav->id }}" class="text-[11px] font-bold text-slate-500 dark:text-slate-400 shrink-0">Folder:</label>
                                        <select id="move-folder-{{ $fav->id }}"
                                            data-move-url="{{ route('favorites.move', $fav) }}"
                                            onchange="moveFavoriteToFolder(this)"
                                            class="flex-1 min-w-0 px-2.5 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-emerald-500 outline-hidden cursor-pointer">
                                            <option value="" {{ $fav->favorite_folder_id === null ? 'selected' : '' }}>— Tanpa Folder —</option>
                                            @foreach($folders as $folderOption)
                                                <option value="{{ $folderOption->id }}" {{ $fav->favorite_folder_id === $folderOption->id ? 'selected' : '' }}>
                                                    {{ $folderOption->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif

                                <div class="pt-2.5 gap-2 flex-wrap border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                                    <span class="text-xs lg:text-sm font-bold text-slate-800 dark:text-slate-100">
                                        {{ $dest->price_estimate ? 'Rp ' . number_format($dest->price_estimate, 0, ',', '.') : 'Gratis' }}
                                    </span>
                                    @if($dest->latitude !== null && $dest->longitude !== null)
                                        <button type="button" data-favorite-pin data-latitude="{{ $dest->latitude }}" data-longitude="{{ $dest->longitude }}"
                                            disabled aria-controls="favorites-map" aria-label="Lihat {{ $dest->name }} di peta"
                                            class="hidden lg:enabled:inline-flex ml-auto items-center gap-1.5 rounded-xl py-2 px-2.5 text-xs font-bold text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-500/15 transition cursor-pointer">
                                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                            Lihat peta
                                        </button>
                                    @endif
                                    <a href="{{ route('destinations.show', $dest) }}" class="inline-flex min-h-11 lg:min-h-9 items-center px-4 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-emerald-600 dark:hover:bg-emerald-600 hover:text-white text-xs font-bold text-slate-700 dark:text-slate-200 transition">
                                        Buka Detail →
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endif
                @endforeach
                @if($favorites->hasPages())
                    <div class="col-span-full">{{ $favorites->links() }}</div>
                @endif
            </div>

            <aside class="hidden lg:block sticky top-25 space-y-4 bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 p-5 shadow-xs">
                <h2 class="font-extrabold text-lg text-slate-900 dark:text-white flex items-center gap-2">
                    <svg class="size-5 text-rose-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3zM9 3v15m6-12v15"/></svg>
                    Peta favorit
                </h2>
                <div class="relative overflow-hidden rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 h-[clamp(17rem,100dvh-25rem,26rem)]">
                    <div id="favorites-map" class="w-full h-full z-10" aria-label="Lokasi destinasi favorit"></div>
                    <p id="favorites-map-fallback" class="hidden absolute inset-0 grid place-items-center text-center text-sm p-4">Lokasi favorit belum bisa ditampilkan di peta.</p>
                </div>
                <p id="favorites-map-warning" class="hidden text-xs text-amber-700 dark:text-amber-300">Sebagian peta gagal dimuat. Coba ganti lapisan peta.</p>
                <p class="text-xs text-slate-500 dark:text-slate-400">Pilih pin untuk melihat detail destinasi di halaman ini.</p>
            </aside>
        </div>
    @elseif($search !== '')
        <div class="bg-white dark:bg-slate-800 rounded-3xl px-5 py-8 sm:p-12 text-center border border-slate-200/80 dark:border-slate-700 space-y-4 max-w-md mx-auto">
            <div class="text-4xl">🔍</div>
            <h2 class="text-lg font-bold text-slate-800 dark:text-white">Tidak ada favorit yang cocok</h2>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">Coba kata kunci nama destinasi, lokasi, atau kategori lain.</p>
            <a href="{{ route('favorites.index', array_filter(['folder' => $activeFolder !== 'all' ? $activeFolder : null])) }}" class="inline-block px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition">
                Reset Pencarian
            </a>
        </div>
    @elseif($activeFolderModel || $activeFolder === 'uncategorized')
        <div class="bg-white dark:bg-slate-800 rounded-3xl px-5 py-8 sm:p-12 text-center border border-slate-200/80 dark:border-slate-700 space-y-4 max-w-md mx-auto">
            <div class="text-4xl">📁</div>
            <h3 class="text-lg font-bold text-slate-800 dark:text-white">
                {{ $activeFolderModel ? 'Folder "' . $activeFolderModel->name . '" Masih Kosong' : 'Semua Favorit Sudah Masuk Folder' }}
            </h3>
            <p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">
                {{ $activeFolderModel ? 'Pindahkan destinasi favorit dari tab "Semua Favorit" ke folder ini agar rencana liburanmu lebih rapi.' : 'Hebat! Tidak ada destinasi favorit yang belum dikelompokkan.' }}
            </p>
            <a href="{{ route('favorites.index') }}" class="inline-block px-5 py-2.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 transition">
                Lihat Semua Favorit
            </a>
        </div>
    @else
        <div class="bg-white dark:bg-slate-800 rounded-3xl px-5 py-8 sm:p-12 text-center border border-slate-200/80 dark:border-slate-700 space-y-4 max-w-md mx-auto">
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

<!-- Modal Buat / Edit Folder Wishlist -->
<dialog id="folderModal" aria-labelledby="folderModalTitle" class="trip-dialog bg-white dark:bg-slate-800 text-inherit rounded-t-3xl sm:rounded-3xl shadow-2xl">
    <div class="p-5 sm:p-7 space-y-5">
        <div class="flex items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-700">
            <h3 id="folderModalTitle" class="font-extrabold text-slate-900 dark:text-white text-base">Buat Folder Wishlist Baru</h3>
            <button type="button" onclick="document.getElementById('folderModal').close()" aria-label="Tutup" class="p-1.5 rounded-xl text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-700 transition cursor-pointer">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        @if($errors->hasAny(['name', 'description', 'color']))
            <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-500/30 text-xs text-rose-700 dark:text-rose-200 space-y-1">
                @foreach(['name', 'description', 'color'] as $field)
                    @error($field)
                        <p>• {{ $message }}</p>
                    @enderror
                @endforeach
            </div>
        @endif

        <form id="folderForm" action="{{ route('favorites.folders.store') }}" method="POST" class="space-y-4">
            @csrf
            <input type="hidden" id="folderFormMethod" name="_method" value="{{ old('_method', 'POST') }}">

            <div>
                <label for="folderNameInput" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Nama Folder</label>
                <input type="text" id="folderNameInput" name="name" value="{{ old('name') }}" required maxlength="80"
                    placeholder="mis. Trip Akhir Tahun, Wisata Romantis, Rencana Solo Trip"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
            </div>

            <div>
                <label for="folderDescriptionInput" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Deskripsi Singkat (Opsional)</label>
                <textarea id="folderDescriptionInput" name="description" rows="2" maxlength="200"
                    placeholder="Catatan singkat rencana liburan untuk folder ini..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">{{ old('description') }}</textarea>
            </div>

            <div>
                <span class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Warna Aksen</span>
                <div class="flex flex-wrap gap-2">
                    @php $selectedColor = old('color', 'emerald'); @endphp
                    @foreach($folderColors as $colorKey => $colorMeta)
                        <label class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 has-checked:border-emerald-500 has-checked:ring-2 has-checked:ring-emerald-500/30 transition">
                            <input type="radio" name="color" value="{{ $colorKey }}" {{ $selectedColor === $colorKey ? 'checked' : '' }} class="sr-only">
                            <span class="w-3.5 h-3.5 rounded-full {{ $colorMeta['dot'] }}"></span>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">{{ $colorMeta['label'] }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-end gap-2">
                <button type="button" onclick="document.getElementById('folderModal').close()" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="folderSubmitBtn" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-xs transition cursor-pointer">
                    Simpan Folder
                </button>
            </div>
        </form>
    </div>
</dialog>

<!-- Modal Konfirmasi Hapus Folder -->
<dialog id="deleteFolderModal" aria-labelledby="deleteFolderModalTitle" class="trip-dialog bg-white dark:bg-slate-800 text-inherit rounded-t-3xl sm:rounded-3xl shadow-2xl">
    <div class="p-5 sm:p-7 space-y-4">
        <h3 id="deleteFolderModalTitle" class="font-extrabold text-slate-900 dark:text-white text-base">Hapus Folder Wishlist?</h3>
        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
            Folder <strong id="deleteFolderNameLabel"></strong> akan dihapus. Tenang saja, semua destinasi favorit di dalamnya <strong>tidak ikut terhapus</strong> dan tetap tersimpan di "Semua Favorit" / "Tanpa Folder".
        </p>
        <form id="deleteFolderForm" method="POST" class="flex items-center justify-end gap-2 pt-2">
            @csrf
            @method('DELETE')
            <button type="button" onclick="document.getElementById('deleteFolderModal').close()" class="px-4 py-2.5 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer">
                Batal
            </button>
            <button type="submit" class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-xs transition cursor-pointer">
                Ya, Hapus Folder
            </button>
        </form>
    </div>
</dialog>

@push('scripts')
<script>
const ACTIVE_FOLDER_KEY = @json($activeFolder);
const STORE_FOLDER_URL = @json(route('favorites.folders.store'));

document.addEventListener('DOMContentLoaded', () => {
    const mapEl = document.getElementById('favorites-map');
    if (mapEl) {
        const desktop = window.matchMedia('(min-width: 64rem)');
        let map;
        function showDesktopMap() {
            if (!desktop.matches) return;
            if (map) {
                map.invalidateSize();
                return;
            }
            if (window.TripinMap && typeof window.TripinMap.initFavoritesMap === 'function') {
                map = window.TripinMap.initFavoritesMap({
                    mapEl,
                    basemaps: @json($basemaps),
                    defaultBasemap: @json($defaultBasemap),
                });
            } else {
                mapEl.classList.add('hidden');
                document.getElementById('favorites-map-fallback')?.classList.remove('hidden');
            }
        }

        desktop.addEventListener('change', showDesktopMap);
        showDesktopMap();
    }

    ['folderModal', 'deleteFolderModal'].forEach((id) => {
        const modal = document.getElementById(id);
        modal?.addEventListener('click', (event) => {
            if (event.target === modal) modal.close();
        });
    });

    @if($errors->hasAny(['name', 'description', 'color']))
        document.getElementById('folderModal')?.showModal();
    @endif
});

function openCreateFolderModal() {
    const form = document.getElementById('folderForm');
    document.getElementById('folderModalTitle').textContent = 'Buat Folder Wishlist Baru';
    document.getElementById('folderSubmitBtn').textContent = 'Buat Folder';
    form.action = STORE_FOLDER_URL;
    document.getElementById('folderFormMethod').value = 'POST';
    document.getElementById('folderNameInput').value = '';
    document.getElementById('folderDescriptionInput').value = '';
    const defaultColor = form.querySelector('input[name="color"][value="emerald"]');
    if (defaultColor) defaultColor.checked = true;
    document.getElementById('folderModal').showModal();
}

function openEditFolderModal(button) {
    const form = document.getElementById('folderForm');
    document.getElementById('folderModalTitle').textContent = 'Edit Folder Wishlist';
    document.getElementById('folderSubmitBtn').textContent = 'Simpan Perubahan';
    form.action = button.dataset.updateUrl;
    document.getElementById('folderFormMethod').value = 'PUT';
    document.getElementById('folderNameInput').value = button.dataset.folderName || '';
    document.getElementById('folderDescriptionInput').value = button.dataset.folderDescription || '';
    const colorRadio = form.querySelector(`input[name="color"][value="${button.dataset.folderColor || 'emerald'}"]`);
    if (colorRadio) colorRadio.checked = true;
    document.getElementById('folderModal').showModal();
}

function openDeleteFolderModal(button) {
    document.getElementById('deleteFolderNameLabel').textContent = `"${button.dataset.folderName || ''}"`;
    document.getElementById('deleteFolderForm').action = button.dataset.deleteUrl;
    document.getElementById('deleteFolderModal').showModal();
}

function updateFolderCountBadges(uncategorizedCount, folderCounts) {
    const uncatEl = document.getElementById('folder-count-uncategorized');
    if (uncatEl && typeof uncategorizedCount === 'number') {
        uncatEl.textContent = String(uncategorizedCount);
    }
    if (folderCounts && typeof folderCounts === 'object') {
        Object.entries(folderCounts).forEach(([folderId, count]) => {
            const el = document.getElementById(`folder-count-${folderId}`);
            if (el) el.textContent = String(count);
        });
    }
}

async function moveFavoriteToFolder(select) {
    const card = select.closest('article');
    const previousValue = card?.dataset.folderId ?? '';
    const targetFolderId = select.value === '' ? null : Number(select.value);
    select.disabled = true;

    try {
        const response = await fetch(select.dataset.moveUrl, {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ favorite_folder_id: targetFolderId }),
        });

        const data = await response.json().catch(() => ({}));
        if (!response.ok || data.status !== 'success') {
            throw new Error(data.message || 'Gagal memindahkan folder.');
        }

        updateFolderCountBadges(data.uncategorized_count, data.folder_counts);

        const newFolderKey = data.folder_id ? String(data.folder_id) : 'uncategorized';
        if (card) {
            card.dataset.folderId = data.folder_id ? String(data.folder_id) : '';
            const badge = card.querySelector('[data-folder-badge]');
            if (badge) {
                badge.textContent = '';
                const dot = document.createElement('span');
                const label = document.createElement('span');
                if (data.folder) {
                    badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold border ' + data.folder.badge_classes;
                    dot.className = 'w-1.5 h-1.5 rounded-full ' + data.folder.dot_class;
                    label.textContent = data.folder.name;
                } else {
                    badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold border bg-slate-50 dark:bg-slate-900 text-slate-500 dark:text-slate-400 border-slate-200 dark:border-slate-700';
                    dot.className = 'w-1.5 h-1.5 rounded-full bg-slate-400';
                    label.textContent = 'Tanpa Folder';
                }
                badge.appendChild(dot);
                badge.appendChild(label);
            }
        }

        if (ACTIVE_FOLDER_KEY !== 'all' && ACTIVE_FOLDER_KEY !== newFolderKey && card) {
            card.dispatchEvent(new Event('favorite-removed'));
            card.remove();
            const count = document.getElementById('favoriteCount');
            if (count) count.textContent = String(Math.max(0, Number(count.textContent) - 1));
            if (!document.querySelector('[data-remove-url]')) {
                location.reload();
                return;
            }
        }

        window.showToast(data.message, 'success');
    } catch (error) {
        select.value = previousValue;
        window.showToast(error.message || 'Gagal memindahkan folder. Coba lagi.', 'error');
    } finally {
        select.disabled = false;
    }
}

async function removeFavorite(button) {
    button.disabled = true;
    try {
        const response = await fetch(button.dataset.removeUrl, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
        });
        if (!response.ok) throw new Error();

        const data = await response.json();
        if (data.favorited !== false) {
            location.reload();
            return;
        }

        const card = button.closest('article');
        const removedFolderId = card?.dataset.folderId ?? '';
        card.dispatchEvent(new Event('favorite-removed'));
        card.remove();

        const count = document.getElementById('favoriteCount');
        if (count) count.textContent = String(Math.max(0, Number(count.textContent) - 1));

        const allCount = document.getElementById('folder-count-all');
        if (allCount) allCount.textContent = String(Math.max(0, Number(allCount.textContent) - 1));

        const targetFolderBadge = removedFolderId
            ? document.getElementById(`folder-count-${removedFolderId}`)
            : document.getElementById('folder-count-uncategorized');
        if (targetFolderBadge) {
            targetFolderBadge.textContent = String(Math.max(0, Number(targetFolderBadge.textContent) - 1));
        }

        if (!document.querySelector('[data-remove-url]')) {
            location.href = @json($favorites->previousPageUrl() ?? $favorites->url(1));
            return;
        }
        window.showToast(data.message, 'success');
    } catch {
        button.disabled = false;
        window.showToast('Gagal menghapus favorit. Coba lagi.', 'error');
    }
}
</script>
@endpush
@endsection
