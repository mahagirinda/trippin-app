@extends('layouts.admin')

@section('title', 'Audit Log Keamanan — Admin Tripin')

@section('content')
<div class="max-w-7xl mx-auto space-y-4 sm:space-y-6">
    <!-- Top Stats -->
    <div class="admin-stats grid grid-cols-2 lg:grid-cols-4 gap-2 sm:gap-5">
        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Event</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1 tabular-nums">{{ number_format($stats['total']) }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 flex items-center justify-center font-bold text-xl shrink-0">📋</div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Login Berhasil</p>
                <p class="text-2xl font-black text-emerald-700 dark:text-emerald-300 mt-1 tabular-nums">{{ number_format($stats['login_success']) }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center font-bold text-xl shrink-0">✅</div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Gagal / Peringatan</p>
                <p class="text-2xl font-black text-rose-700 dark:text-rose-300 mt-1 tabular-nums">{{ number_format($stats['security_alerts']) }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-rose-50 dark:bg-rose-500/15 text-rose-600 dark:text-rose-300 flex items-center justify-center font-bold text-xl shrink-0">🚨</div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Perubahan Data Admin</p>
                <p class="text-2xl font-black text-indigo-700 dark:text-indigo-300 mt-1 tabular-nums">{{ number_format($stats['admin_actions']) }}</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-indigo-50 dark:bg-indigo-500/15 text-indigo-600 dark:text-indigo-300 flex items-center justify-center font-bold text-xl shrink-0">🛡️</div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs overflow-hidden p-4 sm:p-8 space-y-5">
        <!-- Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-lg sm:text-xl font-extrabold text-slate-900 dark:text-white tracking-tight">Sistem Audit Log Aktivitas Keamanan</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Rekaman menyeluruh login sukses/gagal, penangguhan akun, pengelolaan sesi, dan perubahan data admin.</p>
            </div>
            <span class="self-start sm:self-center inline-flex items-center px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-700/80 text-slate-600 dark:text-slate-300 text-[11px] font-bold tabular-nums shrink-0">
                {{ number_format($logs->total()) }} catatan
            </span>
        </div>

        <!-- Filter Toolbar -->
        <div class="rounded-2xl border border-slate-200/80 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-900/50 p-3">
            <form action="{{ route('admin.audit-logs.index') }}" method="GET" class="admin-filter flex flex-wrap md:flex-nowrap items-center gap-2">
                <select name="category" onchange="this.form.submit()" aria-label="Filter kategori log"
                    class="sm:order-2 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-emerald-500 outline-hidden shrink-0">
                    <option value="">Semua Kategori</option>
                    <option value="auth" {{ request('category') === 'auth' ? 'selected' : '' }}>Autentikasi</option>
                    <option value="security" {{ request('category') === 'security' ? 'selected' : '' }}>Keamanan</option>
                    <option value="profile" {{ request('category') === 'profile' ? 'selected' : '' }}>Profil</option>
                    <option value="admin" {{ request('category') === 'admin' ? 'selected' : '' }}>Aksi Admin</option>
                </select>

                <select name="status" onchange="this.form.submit()" aria-label="Filter status log"
                    class="sm:order-3 px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-emerald-500 outline-hidden shrink-0">
                    <option value="">Semua Status</option>
                    <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Berhasil</option>
                    <option value="failed" {{ request('status') === 'failed' ? 'selected' : '' }}>Gagal</option>
                    <option value="warning" {{ request('status') === 'warning' ? 'selected' : '' }}>Peringatan</option>
                </select>

                <div class="relative flex-1 min-w-0 sm:order-1">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 100-15 7.5 7.5 0 000 15z"/>
                    </svg>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari email, IP, atau deskripsi aktivitas..."
                        class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs focus:ring-2 focus:ring-emerald-500 outline-hidden">
                </div>

                <button type="submit" class="sm:order-4 px-4 py-2 rounded-xl bg-slate-900 dark:bg-emerald-600 text-white text-xs font-bold hover:bg-slate-800 dark:hover:bg-emerald-700 transition shrink-0 cursor-pointer">
                    Filter
                </button>

                @if(request('q') || request('category') || request('status'))
                    <a href="{{ route('admin.audit-logs.index') }}" class="sm:order-5 px-3 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-200 text-xs font-bold transition shrink-0">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <!-- Audit Table -->
        <div class="@container overflow-x-auto rounded-2xl border border-slate-200/80 dark:border-slate-700/80">
            <table class="record-table w-full text-left text-xs text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider border-b border-slate-200/80 dark:border-slate-700">
                    <tr>
                        <th class="py-3.5 px-4">Waktu</th>
                        <th class="py-3.5 px-4">Aktor / Email</th>
                        <th class="py-3.5 px-4">Event & Deskripsi</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">IP & Perangkat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700/80">
                    @forelse($logs as $log)
                        @php($parsedAgent = \App\Models\AuditLog::parseUserAgent($log->user_agent))
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/30 transition">
                            <td class="py-3.5 px-4 align-top whitespace-nowrap">
                                <p class="font-bold text-slate-900 dark:text-white tabular-nums">{{ $log->created_at->format('d M Y, H:i:s') }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5">{{ $log->created_at->diffForHumans() }}</p>
                            </td>
                            <td data-label="Aktor" class="py-3.5 px-4 align-top">
                                <p class="font-bold text-slate-900 dark:text-white">{{ $log->user?->name ?? 'Tamu / Tidak Terdaftar' }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-0.5 break-all">{{ $log->email ?? '-' }}</p>
                            </td>
                            <td data-label="Aktivitas" class="py-3.5 px-4 align-top max-w-md">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-bold text-slate-900 dark:text-white">{{ $log->eventLabel() }}</span>
                                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wide bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                                        {{ $log->category }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed mt-1">{{ $log->description }}</p>
                            </td>
                            <td data-label="Status" class="py-3.5 px-4 align-top whitespace-nowrap">
                                @if($log->status === 'success')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-500/30">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Berhasil
                                    </span>
                                @elseif($log->status === 'warning')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-500/30">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Peringatan
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-extrabold uppercase tracking-wider bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-200/80 dark:border-rose-500/30">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                                        Gagal
                                    </span>
                                @endif
                            </td>
                            <td data-label="IP & Agen" class="py-3.5 px-4 align-top whitespace-nowrap">
                                <span class="inline-block font-mono text-[11px] px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-700/80 text-slate-700 dark:text-slate-200">
                                    {{ $log->ip_address ?? '-' }}
                                </span>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 mt-1 truncate max-w-[14rem]" title="{{ $log->user_agent }}">
                                    {{ $parsedAgent['platform'] }} • {{ $parsedAgent['browser'] }}
                                </p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 px-4 text-center">
                                <p class="text-2xl mb-1.5">🛡️</p>
                                <p class="text-sm font-bold text-slate-700 dark:text-slate-200">Tidak ada catatan audit log</p>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mt-0.5">Coba ubah atau reset filter untuk melihat aktivitas lainnya.</p>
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
