@extends('layouts.admin')

@section('title', 'Audit Log Keamanan — Admin Tripin')

@section('content')
<div class="max-w-7xl mx-auto space-y-4 sm:space-y-6">
    <!-- Top Stats -->
    <div class="admin-stats grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-5">
        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Event</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ $stats['total'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 flex items-center justify-center font-bold text-xl">📋</div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Login Berhasil</p>
                <p class="text-2xl font-black text-emerald-700 dark:text-emerald-300 mt-1">{{ $stats['login_success'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center font-bold text-xl">✅</div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Gagal / Peringatan</p>
                <p class="text-2xl font-black text-rose-700 dark:text-rose-300 mt-1">{{ $stats['security_alerts'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300 flex items-center justify-center font-bold text-xl">🚨</div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Perubahan Data Admin</p>
                <p class="text-2xl font-black text-indigo-700 dark:text-indigo-300 mt-1">{{ $stats['admin_actions'] }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 flex items-center justify-center font-bold text-xl">🛡️</div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs overflow-hidden p-4 sm:p-8 space-y-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">Sistem Audit Log Aktivitas Keamanan</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Rekaman menyeluruh login sukses/gagal, penangguhan akun, pengelolaan sesi, dan perubahan data admin</p>
            </div>

            <!-- Filters -->
            <form action="{{ route('admin.audit-logs.index') }}" method="GET" class="admin-filter flex flex-wrap items-center gap-2">
                <select name="category" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-emerald-500">
                    <option value="">Semua Kategori</option>
                    <option value="auth" {{ request('category') === 'auth' ? 'selected' : '' }}>Autentikasi</option>
                    <option value="security" {{ request('category') === 'security' ? 'selected' : '' }}>Keamanan</option>
                    <option value="profile" {{ request('category') === 'profile' ? 'selected' : '' }}>Profil</option>
                    <option value="admin" {{ request('category') === 'admin' ? 'selected' : '' }}>Aksi Admin</option>
                </select>

                <select name="status" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-emerald-500">
                    <option value="">Semua Status</option>
                    <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Berhasil</option>
                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Gagal</option>
                    <option value="warning" {{ request('status') === 'warning' ? 'selected' : '' }}>Peringatan</option>
                </select>

                <input type="text" name="q" value="{{ request('q') }}" placeholder="Email, IP, aktivitas"
                    class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs focus:ring-2 focus:ring-emerald-500 outline-hidden">

                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-emerald-600 text-white text-xs font-bold hover:bg-slate-800 dark:hover:bg-emerald-700">
                    Filter
                </button>

                @if(request('q') || request('category') || request('status'))
                    <a href="{{ route('admin.audit-logs.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-600 dark:text-slate-200 text-xs font-bold">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Audit Table -->
        <div class="@container overflow-x-auto">
            <table class="record-table w-full text-left text-xs text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-[11px] font-bold text-slate-400 uppercase tracking-wider border-y border-slate-100 dark:border-slate-700">
                    <tr>
                        <th class="py-3.5 px-4">Waktu</th>
                        <th class="py-3.5 px-4">Aktor / Email</th>
                        <th class="py-3.5 px-4">Event & Deskripsi</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">IP & User-Agent</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($logs as $log)
                        @php($parsedAgent = \App\Models\AuditLog::parseUserAgent($log->user_agent))
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/40 transition">
                            <td class="py-3.5 px-4 whitespace-nowrap">
                                <p class="font-bold text-slate-900 dark:text-white">{{ $log->created_at->format('d M Y, H:i:s') }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ $log->created_at->diffForHumans() }}</p>
                            </td>
                            <td data-label="Aktor" class="py-3.5 px-4">
                                <p class="font-bold text-slate-900 dark:text-white">{{ $log->user?->name ?? 'Tamu / Tidak Terdaftar' }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ $log->email ?? '-' }}</p>
                            </td>
                            <td data-label="Aktivitas" class="py-3.5 px-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-bold text-slate-900 dark:text-white">{{ $log->eventLabel() }}</span>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                                        {{ $log->category }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">{{ $log->description }}</p>
                            </td>
                            <td data-label="Status" class="py-3.5 px-4">
                                @if($log->status === 'success')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">
                                        Berhasil
                                    </span>
                                @elseif($log->status === 'warning')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30">
                                        Peringatan
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30">
                                        Gagal
                                    </span>
                                @endif
                            </td>
                            <td data-label="IP & Agen" class="py-3.5 px-4">
                                <p class="font-mono text-xs text-slate-800 dark:text-slate-200">{{ $log->ip_address ?? '-' }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 truncate max-w-xs" title="{{ $log->user_agent }}">
                                    {{ $parsedAgent['platform'] }} • {{ $parsedAgent['browser'] }}
                                </p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 px-4 text-center text-slate-500 dark:text-slate-400">
                                Tidak ada catatan audit log yang sesuai filter.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="pt-4 border-t border-slate-100 dark:border-slate-700">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
