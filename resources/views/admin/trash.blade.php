{{-- [IMPROVISASI - Task 4] Antarmuka Tempat Sampah (Soft Deletes & Restore) --}}
@extends('layouts.admin')

@section('title', 'Admin — Tempat Sampah Destinasi')

@section('content')
<div class="max-w-7xl mx-auto space-y-6">
    <!-- Header Card -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div class="space-y-1.5">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-rose-50 text-rose-700 text-xs font-bold uppercase tracking-wider">
                <span>🗑️</span> Tempat Sampah Destinasi
            </div>
            <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                Data Terhapus Sementara ({{ $trashedCount }})
            </h2>
            <p class="text-xs sm:text-sm text-slate-500">
                Destinasi di sini disembunyikan dari halaman wisatawan dan grafik analitik. Kamu dapat memulihkannya kapan saja atau menghapusnya secara permanen.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 flex-shrink-0">
            <a href="{{ route('admin.destinations.index') }}"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-slate-700 bg-slate-100 hover:bg-slate-200 transition">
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
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl font-bold text-xs sm:text-sm text-white bg-rose-600 hover:bg-rose-700 shadow-xs transition cursor-pointer">
                        <span>Kosongkan Tempat Sampah</span>
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Main Trash Table Card -->
    <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden space-y-6 p-6 sm:p-8">
        <!-- Info Notice -->
        <div class="rounded-2xl border border-amber-200 bg-amber-50/60 px-4 py-3 text-xs text-amber-900">
            <span class="font-bold">Catatan penting:</span>
            Aksi <span class="font-bold">Hapus Permanen</span> akan menghapus baris destinasi dari database beserta seluruh ulasan, favorit, item itinerary, dan file gambar terkait secara permanen.
        </div>

        <!-- Search Bar -->
        <form action="{{ route('admin.destinations.trash') }}" method="GET" class="flex gap-2 max-w-md">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau lokasi di Tempat Sampah..."
                class="flex-1 px-4 py-2 rounded-xl border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden">
            <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 cursor-pointer">
                Filter
            </button>
            @if(request('q'))
                <a href="{{ route('admin.destinations.trash') }}" class="px-3 py-2 rounded-xl bg-slate-100 text-slate-600 text-xs font-semibold hover:bg-slate-200">
                    Reset
                </a>
            @endif
        </form>

        <!-- Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm text-slate-600">
                <thead class="bg-slate-50 text-slate-700 uppercase font-bold text-[11px] tracking-wider border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3.5">Destinasi</th>
                        <th class="px-4 py-3.5">Kategori</th>
                        <th class="px-4 py-3.5">Lokasi</th>
                        <th class="px-4 py-3.5">Data Terkait</th>
                        <th class="px-4 py-3.5">Dihapus Pada</th>
                        <th class="px-4 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($trashedDestinations as $item)
                        <tr class="hover:bg-slate-50/80 transition">
                            <td class="px-4 py-4">
                                <p class="font-bold text-slate-900">{{ $item->name }}</p>
                                <p class="text-[11px] font-mono text-slate-400">{{ $item->slug }}</p>
                            </td>
                            <td class="px-4 py-4">
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 uppercase">
                                    {{ $item->category }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-xs">{{ $item->location_name }}</td>
                            <td class="px-4 py-4 text-[11px] text-slate-600">
                                <div class="flex flex-wrap gap-1.5">
                                    <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold">
                                        {{ $item->reviews_count }} ulasan
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full bg-sky-50 text-sky-700 font-semibold">
                                        {{ $item->itinerary_items_count }} itinerary
                                    </span>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <p class="text-xs font-semibold text-slate-800">{{ $item->deleted_at?->format('d M Y, H:i') }}</p>
                                <p class="text-[11px] text-slate-400">{{ $item->deleted_at?->diffForHumans() }}</p>
                            </td>
                            <td class="px-4 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <form action="{{ route('admin.destinations.restore', $item->id) }}" method="POST">
                                        @csrf
                                        <button type="submit"
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 transition cursor-pointer">
                                            Pulihkan
                                        </button>
                                    </form>
                                    <form action="{{ route('admin.destinations.force-delete', $item->id) }}" method="POST"
                                        onsubmit="return confirm('Hapus PERMANEN destinasi {{ addslashes($item->name) }}? Data ulasan, itinerary, dan gambar terkait tidak dapat dikembalikan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="px-3 py-1.5 rounded-lg text-xs font-bold text-rose-600 hover:bg-rose-50 transition cursor-pointer">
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
                                <p class="text-sm font-bold text-slate-700">Tempat Sampah kosong</p>
                                <p class="text-xs text-slate-400 mt-1">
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