@extends('layouts.admin')

@section('title', 'Admin — Tempat Sampah Destinasi')

@section('content')
<div class="max-w-7xl mx-auto space-y-4 sm:space-y-6">
    <!-- Header Card -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-4 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 text-xs font-bold uppercase tracking-wider">
                <span>🗑️</span> Tempat Sampah Destinasi
            </div>
            <h2 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">
                Data Terhapus Sementara ({{ $trashedCount }})
            </h2>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Destinasi di sini disembunyikan dari halaman wisatawan dan grafik analitik. Kamu dapat memulihkannya kapan saja atau menghapusnya secara permanen.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
            <a href="{{ route('admin.destinations.index') }}"
                class="inline-flex justify-center min-h-11 sm:min-h-0 items-center gap-1.5 px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition">
                <span>← Kembali ke Destinasi</span>
            </a>

            <form action="{{ route('admin.destinations.trash.restore-all') }}" method="POST"
    onsubmit="return confirm('Pulihkan semua {{ $trashedCount }} destinasi dari Tempat Sampah ke katalog?')">
    @csrf
    <button type="submit"
        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-500/15 hover:bg-emerald-100 dark:hover:bg-emerald-500/25 border border-emerald-200 dark:border-emerald-500/30 transition cursor-pointer">
        <span>♻️ Pulihkan Semua</span>
    </button>
</form>

            @if($trashedCount > 0)
                <form action="{{ route('admin.destinations.trash.empty') }}" method="POST"
                    onsubmit="return confirm('PERINGATAN: Kosongkan seluruh Tempat Sampah ({{ $trashedCount }} destinasi)? Semua data, ulasan, dan gambar terkait akan dihapus PERMANEN dan tidak bisa dipulihkan.')">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="inline-flex justify-center min-h-11 sm:min-h-0 items-center gap-1.5 px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-white bg-rose-600 hover:bg-rose-700 shadow-xs transition cursor-pointer">
                        <span>Kosongkan Tempat Sampah</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Main Trash Table Card -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs overflow-hidden space-y-6 p-4 sm:p-8">
        <!-- Info Notice -->
        <div class="rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50/60 dark:bg-amber-500/10 px-4 py-3 text-xs text-amber-900 dark:text-amber-200">
            <span class="font-bold">Catatan penting:</span>
            Aksi <span class="font-bold">Hapus Permanen</span> akan menghapus baris destinasi dari database beserta seluruh ulasan, favorit, item itinerary, dan file gambar terkait secara permanen.
        </div>

        <!-- Search Bar -->
        <form action="{{ route('admin.destinations.trash') }}" method="GET" class="admin-filter flex gap-2 max-w-md">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau lokasi di Tempat Sampah..."
                class="flex-1 px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-emerald-600 text-white text-xs font-bold hover:bg-slate-800 dark:hover:bg-emerald-700 cursor-pointer">
                Filter
            </button>
            @if(request('q'))
                <a href="{{ route('admin.destinations.trash') }}" class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-200 text-xs font-semibold hover:bg-slate-200 dark:hover:bg-slate-600">
                    Reset
                </a>
            @endif
        </form>

        <!-- Table -->
        <div class="@container overflow-x-auto">
            <table class="record-table w-full text-left text-xs sm:text-sm text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-slate-700 dark:text-slate-300 uppercase font-bold text-[11px] tracking-wider border-b border-slate-200 dark:border-slate-700">
                    <tr>
                        <th class="px-4 py-3.5">Destinasi</th>
                        <th class="px-4 py-3.5">Kategori</th>
                        <th class="px-4 py-3.5">Lokasi</th>
                        <th class="px-4 py-3.5">Data Terkait</th>
                        <th class="px-4 py-3.5">Dihapus Pada</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($trashedDestinations as $item)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/40 transition">
                            <td class="px-4 py-4">
                                <p class="font-bold text-slate-900 dark:text-white">{{ $item->name }}</p>
                                <p class="text-[11px] font-mono text-slate-400 dark:text-slate-500">{{ $item->slug }}</p>
                            </td>
                            <td data-label="Kategori" class="px-4 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 uppercase">
                                    {{ $item->category }}
                                </span>
                            </td>
                            <td data-label="Lokasi" class="px-4 py-4 text-xs">{{ $item->location_name }}</td>
                            <td data-label="Data Terkait" class="px-4 py-4 text-[11px] text-slate-600 dark:text-slate-300">
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 font-semibold">
                                        {{ $item->reviews_count }} ulasan
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 font-semibold">
                                        {{ $item->itinerary_items_count }} itinerary
                                    </span>
                                </div>
                            </td>
                            <td data-label="Dihapus Pada" class="px-4 py-4">
                                <p class="text-xs font-semibold text-slate-800 dark:text-slate-100">{{ $item->deleted_at?->format('d M Y, H:i') }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ $item->deleted_at?->diffForHumans() }}</p>
                            </td>
                            <td class="px-4 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <form action="{{ route('admin.destinations.restore', $item->id) }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-500/15 hover:bg-emerald-100 dark:hover:bg-emerald-500/25 border border-emerald-200 dark:border-emerald-500/30 transition cursor-pointer">
                                            Pulihkan
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.destinations.force-delete', $item->id) }}" method="POST"
                                        data-confirm="Hapus PERMANEN destinasi {{ $item->name }}? Data ulasan, itinerary, dan gambar terkait tidak dapat dikembalikan."
                                        onsubmit="return confirm(this.dataset.confirm)">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/15 transition cursor-pointer">
                                            Hapus Permanen
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center">
                                <p class="text-3xl mb-2">✨</p>
                                <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Tempat Sampah kosong</p>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mt-1">
                                    {{ request('q') ? 'Tidak ada destinasi terhapus yang cocok dengan kata kunci pencarian.' : 'Destinasi yang dihapus akan muncul di sini sebelum dihapus permanen.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-4">
            {{ $trashedDestinations->links() }}
        </div>
    </div>
</div>
@endsection
