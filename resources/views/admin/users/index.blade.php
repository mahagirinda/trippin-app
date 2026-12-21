@extends('layouts.admin')

@section('title', 'Kelola Pengguna — Admin Tripin')

@section('content')
<div class="max-w-7xl mx-auto space-y-4 sm:space-y-6">
    <!-- Top Stats -->
    <div class="admin-stats grid grid-cols-3 gap-2 sm:gap-5">
        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Terdaftar</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ $stats['total'] }} Akun</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 flex items-center justify-center font-bold text-xl">👥</div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Admin<span class="hidden sm:inline">istrator</span></p>
                <p class="text-2xl font-black text-indigo-700 dark:text-indigo-300 mt-1">{{ $stats['admins'] }} Admin</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 flex items-center justify-center font-bold text-xl">🛡️</div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Wisatawan Aktif</p>
                <p class="text-2xl font-black text-emerald-700 dark:text-emerald-300 mt-1">{{ $stats['tourists'] }} User</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center font-bold text-xl">🧳</div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs overflow-hidden p-4 sm:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">Manajemen Pengguna</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Pantau seluruh akun pengguna, ubah hak akses (role), atau kelola akun yang melanggar</p>
            </div>

            <!-- Search & Role Filter -->
            <form action="{{ route('admin.users.index') }}" method="GET" class="admin-filter flex flex-wrap items-center gap-2">
                <select name="role" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-emerald-500">
                    <option value="">Semua Peran</option>
                    <option value="admin" {{ request('role') === 'admin' ? 'selected' : '' }}>Admin</option>
                    <option value="user" {{ request('role') === 'user' ? 'selected' : '' }}>Wisatawan</option>
                </select>

                <div class="relative">
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Nama atau email"
                        class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs focus:ring-2 focus:ring-emerald-500 outline-hidden">
                </div>

                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-emerald-600 text-white text-xs font-bold hover:bg-slate-800 dark:hover:bg-emerald-700">
                    Cari
                </button>

                @if(request('q') || request('role'))
                    <a href="{{ route('admin.users.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-600 dark:text-slate-200 text-xs font-bold">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Table -->
        <div class="@container overflow-x-auto">
            <table class="record-table w-full text-left text-xs text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-[11px] font-bold text-slate-400 dark:text-slate-400 uppercase tracking-wider border-y border-slate-100 dark:border-slate-700">
                    <tr>
                        <th class="py-3.5 px-4">Pengguna</th>
                        <th class="py-3.5 px-4">Peran (Role)</th>
                        <th class="py-3.5 px-4 text-center">Itinerary</th>
                        <th class="py-3.5 px-4 text-center">Ulasan</th>
                        <th class="py-3.5 px-4 text-center">Favorit</th>
                        <th class="py-3.5 px-4">Bergabung</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/40 transition">
                            <td class="py-3.5 px-4">
                                <div class="flex items-center gap-3">
                                    @if($u->avatarUrl())
                                        <img src="{{ $u->avatarUrl() }}" alt="{{ $u->name }}" referrerpolicy="no-referrer"
                                            class="w-9 h-9 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                                    @else
                                        <div class="w-9 h-9 rounded-xl {{ $u->role === 'admin' ? 'bg-indigo-100 dark:bg-indigo-500/20 text-indigo-700 dark:text-indigo-300' : 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200' }} flex items-center justify-center font-bold text-xs shrink-0">
                                            {{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <p class="font-bold text-slate-900 dark:text-white">{{ $u->name }}</p>
                                        <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ $u->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Peran" class="py-3.5 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider {{ $u->role === 'admin' ? 'bg-indigo-50 dark:bg-indigo-500/15 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-500/30' : 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30' }}">
                                        {{ $u->role === 'admin' ? 'Administrator' : 'Wisatawan' }}
                                    </span>
                                    @if($u->isLocked())
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30">
                                            Ditangguhkan
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Itinerary" class="py-3.5 px-4 text-center font-bold text-slate-800 dark:text-slate-100">
                                {{ $u->itineraries_count }}
                            </td>
                            <td data-label="Ulasan" class="py-3.5 px-4 text-center font-bold text-slate-800 dark:text-slate-100">
                                {{ $u->reviews_count }}
                            </td>
                            <td data-label="Favorit" class="py-3.5 px-4 text-center font-bold text-slate-800 dark:text-slate-100">
                                {{ $u->favorites_count }}
                            </td>
                            <td data-label="Bergabung" class="py-3.5 px-4 text-slate-400 dark:text-slate-500 text-[11px]">
                                {{ $u->created_at->format('d M Y') }}
                            </td>
                            <td class="py-3.5 px-4 text-right space-x-1">
                                @if($u->isLocked())
                                    <form action="{{ route('admin.users.unlock', $u) }}" method="POST" class="inline">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-500/15 hover:bg-amber-100 dark:hover:bg-amber-500/25 border border-amber-200 dark:border-amber-500/30 transition">
                                            Buka Kunci
                                        </button>
                                    </form>
                                @endif
                                <a href="{{ route('admin.users.edit', $u) }}" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-bold text-slate-700 dark:text-slate-200 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 transition">
                                    Edit Peran
                                </a>

                                @if(auth()->id() !== $u->id)
                                    <form action="{{ route('admin.users.destroy', $u) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengguna {{ $u->name }}? Seluruh rencana dan ulasan pengguna ini akan ikut terhapus.')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="inline-flex items-center px-2.5 py-1.5 rounded-lg text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-500/15 hover:bg-rose-100 dark:hover:bg-rose-500/25 transition">
                                            Hapus
                                        </button>
                                    </form>
                                @else
                                    <span class="inline-flex items-center px-2 py-1 text-[10px] text-slate-400 dark:text-slate-500 font-semibold italic">Akun Anda</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 dark:text-slate-500">
                                Tidak ada data pengguna yang sesuai dengan filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-4 border-t border-slate-100 dark:border-slate-700">
            {{ $users->links() }}
        </div>
    </div>
</div>
@endsection
