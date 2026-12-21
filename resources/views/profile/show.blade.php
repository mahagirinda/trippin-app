@extends('layouts.app')

@section('title', 'Profil & Keamanan Akun — Tripin')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-10 space-y-4 sm:space-y-8">
    <!-- Profile Header Banner -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-teal-950 to-emerald-950 text-white p-4 sm:p-8 shadow-xl border border-slate-800">
        <div class="absolute -top-24 -right-24 w-72 h-72 bg-emerald-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="absolute -bottom-24 -left-24 w-72 h-72 bg-teal-500/20 rounded-full blur-3xl pointer-events-none"></div>

        <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-start sm:items-center gap-3 sm:gap-5">
                <div class="relative shrink-0">
                    @if($user->avatarUrl())
                        <img src="{{ $user->avatarUrl() }}" alt="Avatar {{ $user->name }}" referrerpolicy="no-referrer"
                            class="size-14 sm:size-24 rounded-2xl object-cover ring-4 ring-white/15 shadow-lg">
                    @else
                        <div class="size-14 sm:size-24 rounded-2xl bg-emerald-500/25 border border-emerald-400/40 text-emerald-200 flex items-center justify-center text-3xl font-black shadow-lg">
                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                        </div>
                    @endif
                </div>

                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl sm:text-3xl font-black tracking-tight">{{ $user->name }}</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase tracking-wider {{ $user->isAdmin() ? 'bg-indigo-500/30 text-indigo-200 border border-indigo-400/40' : 'bg-emerald-500/30 text-emerald-200 border border-emerald-400/40' }}">
                            {{ $user->isAdmin() ? 'Administrator' : 'Wisatawan' }}
                        </span>
                        @if($user->hasGoogleAccount())
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-white/15 text-white border border-white/20">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.44a5.5 5.5 0 0 1-2.39 3.61v3h3.87c2.26-2.08 3.57-5.15 3.57-8.64z"/>
                                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3c-1.07.72-2.44 1.14-4.06 1.14-3.12 0-5.77-2.11-6.72-4.95H1.28v3.1A12 12 0 0 0 12 24z"/>
                                    <path fill="#FBBC05" d="M5.28 14.28A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.38-2.28v-3.1H1.28A12 12 0 0 0 0 12c0 1.94.46 3.77 1.28 5.38l4-3.1z"/>
                                    <path fill="#EA4335" d="M12 4.77c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.28 6.62l4 3.1C6.23 6.88 8.88 4.77 12 4.77z"/>
                                </svg>
                                Terhubung Google
                            </span>
                        @endif
                    </div>
                    <p class="text-sm text-slate-300">{{ $user->email }}</p>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-300/90 pt-1">
                        <span>Bergabung {{ $user->created_at->format('d M Y') }}</span>
                        @if($user->last_login_at)
                            <span>• Login terakhir {{ $user->last_login_at->diffForHumans() }} ({{ $user->last_login_ip ?? '-' }})</span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Account Quick Stats -->
            <div class="grid grid-cols-3 gap-3 sm:gap-4 shrink-0">
                <div class="px-1 sm:px-4 py-3 rounded-2xl bg-white/10 backdrop-blur-xs border border-white/15 text-center">
                    <p class="text-xl font-black text-white">{{ $user->itineraries_count }}</p>
                    <p class="text-[11px] font-semibold text-slate-300">Itinerary</p>
                </div>
                <div class="px-1 sm:px-4 py-3 rounded-2xl bg-white/10 backdrop-blur-xs border border-white/15 text-center">
                    <p class="text-xl font-black text-white">{{ $user->reviews_count }}</p>
                    <p class="text-[11px] font-semibold text-slate-300">Ulasan</p>
                </div>
                <div class="px-1 sm:px-4 py-3 rounded-2xl bg-white/10 backdrop-blur-xs border border-white/15 text-center">
                    <p class="text-xl font-black text-white">{{ $user->favorites_count }}</p>
                    <p class="text-[11px] font-semibold text-slate-300">Favorit</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Forms Grid: Edit Profile & Change Password -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 sm:gap-6 items-start">
        <!-- Edit Profile & Avatar Card -->
        <section class="lg:col-span-7 bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-4 sm:p-8 space-y-6">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 dark:border-slate-700 pb-4">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">Informasi Profil & Avatar</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Perbarui identitas wisatawan, kontak, dan foto profil Anda</p>
                </div>
                <span class="shrink-0 px-2.5 py-1 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold border border-emerald-200 dark:border-emerald-500/30">
                    Data Diri
                </span>
            </div>

            <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                @method('PUT')

                <!-- Avatar Upload -->
                <div class="flex flex-col sm:flex-row sm:items-center gap-4 p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700">
                    <div class="shrink-0">
                        <img id="avatarPreviewImage"
                            src="{{ $user->avatarUrl() ?? '' }}"
                            alt="Preview Avatar"
                            referrerpolicy="no-referrer"
                            class="w-16 h-16 rounded-2xl object-cover border border-slate-200 dark:border-slate-700 {{ $user->avatarUrl() ? '' : 'hidden' }}">
                        <div id="avatarFallbackInitial"
                            class="w-16 h-16 rounded-2xl bg-emerald-100 dark:bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 font-black text-2xl flex items-center justify-center border border-emerald-200 dark:border-emerald-500/30 {{ $user->avatarUrl() ? 'hidden' : '' }}">
                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                        </div>
                    </div>

                    <div class="min-w-0 grow space-y-2">
                        <label for="avatar" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">
                            Foto Avatar (JPG, PNG, WEBP • Maks. 2MB)
                        </label>
                        <input id="avatar" name="avatar" type="file" accept="image/jpeg,image/png,image/webp"
                            class="block w-full text-xs text-slate-600 dark:text-slate-300 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-600 file:text-white hover:file:bg-emerald-700 cursor-pointer">
                        @error('avatar')
                            <p class="text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                        @enderror

                        @if($user->avatar)
                            <label class="inline-flex items-center gap-2 text-xs font-medium text-rose-600 dark:text-rose-400 cursor-pointer pt-1">
                                <input type="checkbox" name="remove_avatar" value="1" class="rounded-sm border-slate-300 dark:border-slate-600 dark:bg-slate-900 text-rose-600 focus:ring-rose-500">
                                <span>Hapus foto avatar saat ini</span>
                            </label>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="profile_name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Nama Lengkap *</label>
                        <input id="profile_name" name="name" type="text" required value="{{ old('name', $user->name) }}"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden transition">
                        @error('name')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="profile_email" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Alamat Email *</label>
                        <input id="profile_email" name="email" type="email" required value="{{ old('email', $user->email) }}"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden transition">
                        @error('email')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="profile_phone" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Nomor Telepon (Opsional)</label>
                    <input id="profile_phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}"
                        placeholder="Contoh: +62 812-3456-7890"
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden transition">
                    @error('phone')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="profile_bio" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Bio Singkat (Opsional)</label>
                    <textarea id="profile_bio" name="bio" rows="3" maxlength="500"
                        placeholder="Ceritakan minat perjalanan atau destinasi favorit Anda..."
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden transition">{{ old('bio', $user->bio) }}</textarea>
                    @error('bio')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="submit"
                        class="max-sm:w-full px-6 py-3 rounded-xl text-xs sm:text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm shadow-emerald-600/20 transition">
                        Simpan Perubahan Profil
                    </button>
                </div>
            </form>
        </section>

        <!-- Change Password Card -->
        <section class="lg:col-span-5 bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-4 sm:p-8 space-y-6">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 dark:border-slate-700 pb-4">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">
                        {{ $user->hasPassword() ? 'Ganti Kata Sandi Aman' : 'Buat Kata Sandi Akun' }}
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        {{ $user->hasPassword()
                            ? 'Wajib memverifikasi kata sandi lama sebelum mengubah kata sandi'
                            : 'Akun Anda terdaftar melalui Google. Buat kata sandi agar juga dapat masuk menggunakan email dan kata sandi.' }}
                    </p>
                </div>
                <span class="shrink-0 px-2.5 py-1 rounded-xl bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[11px] font-bold border border-amber-200 dark:border-amber-500/30">
                    OWASP
                </span>
            </div>

            <form action="{{ route('profile.password.update') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                @if($user->hasPassword())
                    <div>
                        <label for="current_password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Kata Sandi Lama *</label>
                        <div class="relative">
                            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required
                                class="w-full px-4 py-3 pr-24 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden transition"
                                placeholder="Masukkan kata sandi saat ini">
                            <button type="button" data-toggle-password="current_password" aria-pressed="false"
                                class="absolute inset-y-0 right-3 my-auto text-[11px] font-bold text-slate-500 dark:text-slate-400 hover:text-emerald-700 dark:hover:text-emerald-400 transition">
                                Lihat
                            </button>
                        </div>
                        @error('current_password')
                            <p class="mt-1 text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                        @enderror
                    </div>
                @endif

                <div data-password-strength-wrapper>
                    <label for="new_password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Kata Sandi Baru *</label>
                    <div class="relative">
                        <input id="new_password" name="password" type="password" autocomplete="new-password" required
                            data-password-strength-input
                            data-confirm-target="#new_password_confirmation"
                            data-match-feedback="#profile-password-match"
                            class="w-full px-4 py-3 pr-24 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden transition"
                            placeholder="Minimal 8 karakter">
                        <button type="button" data-toggle-password="new_password" aria-pressed="false"
                            class="absolute inset-y-0 right-3 my-auto text-[11px] font-bold text-slate-500 dark:text-slate-400 hover:text-emerald-700 dark:hover:text-emerald-400 transition">
                            Lihat
                        </button>
                    </div>

                    <!-- Real-time Password Strength Meter -->
                    <div class="mt-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 space-y-2">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-semibold text-slate-600 dark:text-slate-300">Kekuatan Kata Sandi</span>
                            <span data-password-strength-label aria-live="polite" class="font-bold text-slate-400 dark:text-slate-500">Belum diisi</span>
                        </div>
                        <div class="w-full h-2 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                            <div data-password-strength-bar role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"
                                class="h-full w-0 bg-slate-200 dark:bg-slate-600 rounded-full transition-all duration-300"></div>
                        </div>
                        <ul class="grid grid-cols-2 gap-x-2 gap-y-1 pt-1 text-[11px] font-medium">
                            <li data-password-criteria="length" class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400">
                                <span data-criteria-icon class="font-bold text-slate-400 dark:text-slate-500">○</span>
                                <span>Min. 8 karakter</span>
                            </li>
                            <li data-password-criteria="upper" class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400">
                                <span data-criteria-icon class="font-bold text-slate-400 dark:text-slate-500">○</span>
                                <span>Huruf besar</span>
                            </li>
                            <li data-password-criteria="lower" class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400">
                                <span data-criteria-icon class="font-bold text-slate-400 dark:text-slate-500">○</span>
                                <span>Huruf kecil</span>
                            </li>
                            <li data-password-criteria="number" class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400">
                                <span data-criteria-icon class="font-bold text-slate-400 dark:text-slate-500">○</span>
                                <span>Angka (0-9)</span>
                            </li>
                            <li data-password-criteria="symbol" class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 col-span-2">
                                <span data-criteria-icon class="font-bold text-slate-400 dark:text-slate-500">○</span>
                                <span>Simbol khusus (!@#$%^&*)</span>
                            </li>
                        </ul>
                    </div>

                    @error('password')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="new_password_confirmation" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Konfirmasi Kata Sandi Baru *</label>
                    <div class="relative">
                        <input id="new_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                            class="w-full px-4 py-3 pr-24 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 outline-hidden transition"
                            placeholder="Ulangi kata sandi baru">
                        <button type="button" data-toggle-password="new_password_confirmation" aria-pressed="false"
                            class="absolute inset-y-0 right-3 my-auto text-[11px] font-bold text-slate-500 dark:text-slate-400 hover:text-emerald-700 dark:hover:text-emerald-400 transition">
                            Lihat
                        </button>
                    </div>
                    <p id="profile-password-match" class="mt-1.5 text-[11px] font-semibold hidden" aria-live="polite"></p>
                </div>

                <div class="pt-2">
                    <button type="submit"
                        class="w-full py-3 px-4 rounded-xl text-xs sm:text-sm font-bold text-white bg-slate-900 dark:bg-emerald-600 hover:bg-slate-800 dark:hover:bg-emerald-700 shadow-sm transition">
                        {{ $user->hasPassword() ? 'Perbarui Kata Sandi' : 'Simpan Kata Sandi Akun' }}
                    </button>
                </div>
            </form>
        </section>
    </div>

    <!-- Session Manager Card -->
    <section class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-4 sm:p-8 space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-100 dark:border-slate-700 pb-5">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">Session Manager & Sesi Login Aktif</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-sky-50 dark:bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-500/30">
                        {{ $sessions->count() }} Sesi Terdeteksi
                    </span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Pantau seluruh perangkat yang sedang masuk ke akun Anda melalui driver session database Laravel.
                </p>
            </div>
        </div>

        <!-- Active Sessions Table -->
        <div class="@container overflow-x-auto">
            <table class="record-table w-full text-left text-xs text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider border-y border-slate-100 dark:border-slate-700">
                    <tr>
                        <th class="py-3.5 px-4">Perangkat & Browser</th>
                        <th class="py-3.5 px-4">Alamat IP</th>
                        <th class="py-3.5 px-4">Aktivitas Terakhir</th>
                        <th class="py-3.5 px-4 text-right">Status / Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($sessions as $session)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/40 transition">
                            <td class="py-4 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl {{ $session->is_current_device ? 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-600' }} flex items-center justify-center shrink-0">
                                        @if($session->agent['is_desktop'])
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                        @else
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 dark:text-white">
                                            {{ $session->agent['platform'] }} — {{ $session->agent['browser'] }}
                                        </p>
                                        <p class="text-[11px] text-slate-400 dark:text-slate-500 truncate max-w-md" title="{{ $session->user_agent }}">
                                            {{ $session->agent['device'] }} • {{ \Illuminate\Support\Str::limit($session->user_agent ?? 'Tidak tersedia', 70) }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td data-label="Alamat IP" class="py-4 px-4 font-mono text-xs text-slate-700 dark:text-slate-200">
                                {{ $session->ip_address }}
                            </td>
                            <td data-label="Aktif terakhir" class="py-4 px-4">
                                <p class="font-semibold text-slate-800 dark:text-slate-200">{{ $session->last_active_human }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ $session->last_active_at->format('d M Y, H:i:s') }}</p>
                            </td>
                            <td class="py-4 px-4 text-right">
                                @if($session->is_current_device)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                        Perangkat Ini
                                    </span>
                                @else
                                    <form action="{{ route('profile.sessions.destroy', $session->id) }}" method="POST" class="inline"
                                        onsubmit="return confirm('Akhiri sesi login pada perangkat ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                            class="px-3 py-1.5 rounded-lg text-[11px] font-bold text-rose-600 dark:text-rose-300 bg-rose-50 dark:bg-rose-500/15 hover:bg-rose-100 dark:hover:bg-rose-500/25 border border-rose-200/80 dark:border-rose-500/30 transition">
                                            Akhiri Sesi
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 px-4 text-center text-slate-500 dark:text-slate-400">
                                @if($usesDatabaseSession)
                                    Belum ada sesi aktif lain yang tercatat di database.
                                @else
                                    Driver sesi saat ini bukan database ({{ config('session.driver') }}). Aktifkan <code class="font-mono text-slate-700 dark:text-slate-200">SESSION_DRIVER=database</code> untuk melacak sesi lintas perangkat.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Revoke All Other Sessions Form -->
        @if($user->hasPassword())
            <div class="p-5 rounded-2xl bg-rose-50/70 dark:bg-rose-500/10 border border-rose-200/80 dark:border-rose-500/30 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
                <div class="space-y-1 max-w-xl">
                    <h3 class="text-sm font-extrabold text-rose-900 dark:text-rose-200">Keluar dari Semua Perangkat Lain</h3>
                    <p class="text-xs text-rose-700 dark:text-rose-300/90 leading-relaxed">
                        Jika Anda mencurigai aktivitas mencurigakan atau lupa keluar di perangkat publik, masukkan kata sandi Anda untuk mencabut seluruh sesi perangkat lain secara instan.
                    </p>
                </div>

                <form action="{{ route('profile.sessions.revoke-others') }}" method="POST"
                    class="flex flex-col sm:flex-row items-stretch sm:items-end gap-3 w-full lg:w-auto">
                    @csrf
                    <div class="grow sm:w-64">
                        <label for="revoke_password" class="block text-[11px] font-bold text-rose-800 dark:text-rose-300 uppercase tracking-wider mb-1">
                            Konfirmasi Kata Sandi *
                        </label>
                        <input id="revoke_password" name="revoke_password" type="password" required autocomplete="current-password"
                            placeholder="Masukkan kata sandi Anda"
                            class="w-full px-3.5 py-2.5 rounded-xl bg-white dark:bg-slate-900 border border-rose-200 dark:border-rose-500/40 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs focus:ring-2 focus:ring-rose-500 outline-hidden">
                        @error('revoke_password')
                            <p class="mt-1 text-[11px] text-rose-700 dark:text-rose-400 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit"
                        class="px-5 py-2.5 rounded-xl text-xs font-bold text-white bg-rose-600 hover:bg-rose-700 shadow-sm shadow-rose-600/20 transition sm:whitespace-nowrap">
                        Keluar dari Semua Perangkat Lain
                    </button>
                </form>
            </div>
        @else
            <div class="p-5 rounded-2xl bg-amber-50/70 dark:bg-amber-500/10 border border-amber-200/80 dark:border-amber-500/30">
                <h3 class="text-sm font-extrabold text-amber-900 dark:text-amber-200">Keluar dari Semua Perangkat Lain</h3>
                <p class="text-xs text-amber-800 dark:text-amber-300/90 mt-1 leading-relaxed">
                    Buat kata sandi akun pada bagian <strong>Buat Kata Sandi Akun</strong> di atas terlebih dahulu untuk mengaktifkan fitur cabut semua sesi sekaligus. Anda tetap dapat mengakhiri sesi perangkat lain satu per satu melalui tabel di atas.
                </p>
            </div>
        @endif
    </section>

    <!-- User Security & Login History Table -->
    <section class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-4 sm:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-700 pb-4">
            <div>
                <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">Riwayat Login & Aktivitas Keamanan</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">20 aktivitas keamanan terakhir yang tercatat untuk akun Anda</p>
            </div>
            @if($user->isAdmin())
                <a href="{{ route('admin.audit-logs.index') }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs font-bold text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-500/15 hover:bg-indigo-100 dark:hover:bg-indigo-500/25 border border-indigo-200 dark:border-indigo-500/30 transition">
                    Lihat Audit Log Seluruh Sistem →
                </a>
            @endif
        </div>

        <div class="@container overflow-x-auto">
            <table class="record-table w-full text-left text-xs text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider border-y border-slate-100 dark:border-slate-700">
                    <tr>
                        <th class="py-3.5 px-4">Aktivitas</th>
                        <th class="py-3.5 px-4">Status</th>
                        <th class="py-3.5 px-4">Alamat IP</th>
                        <th class="py-3.5 px-4">Perangkat / User-Agent</th>
                        <th class="py-3.5 px-4 text-right">Waktu</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($auditLogs as $log)
                        @php($parsedAgent = \App\Models\AuditLog::parseUserAgent($log->user_agent))
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/40 transition">
                            <td class="py-3.5 px-4">
                                <p class="font-bold text-slate-900 dark:text-white">{{ $log->eventLabel() }}</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $log->description }}</p>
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
                            <td data-label="Alamat IP" class="py-3.5 px-4 font-mono text-xs text-slate-700 dark:text-slate-200">
                                {{ $log->ip_address ?? '-' }}
                            </td>
                            <td data-label="Perangkat" class="py-3.5 px-4">
                                <p class="font-semibold text-slate-800 dark:text-slate-200">{{ $parsedAgent['platform'] }} • {{ $parsedAgent['browser'] }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500 truncate max-w-xs" title="{{ $log->user_agent }}">
                                    {{ \Illuminate\Support\Str::limit($log->user_agent ?? '-', 55) }}
                                </p>
                            </td>
                            <td data-label="Waktu" class="py-3.5 px-4 text-right whitespace-nowrap">
                                <p class="font-semibold text-slate-800 dark:text-slate-200">{{ $log->created_at->format('d M Y, H:i:s') }}</p>
                                <p class="text-[11px] text-slate-400 dark:text-slate-500">{{ $log->created_at->diffForHumans() }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 px-4 text-center text-slate-500 dark:text-slate-400">
                                Belum ada aktivitas keamanan yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const avatarInput = document.getElementById('avatar');
    const previewImg = document.getElementById('avatarPreviewImage');
    const fallbackEl = document.getElementById('avatarFallbackInitial');
    const removeAvatarCheckbox = document.querySelector('input[name="remove_avatar"]');

    if (avatarInput && previewImg) {
        avatarInput.addEventListener('change', (event) => {
            const file = event.target.files?.[0];
            if (!file || !file.type.startsWith('image/')) {
                return;
            }

            if (removeAvatarCheckbox) {
                removeAvatarCheckbox.checked = false;
            }

            const reader = new FileReader();
            reader.onload = (loadEvent) => {
                previewImg.src = loadEvent.target.result;
                previewImg.classList.remove('hidden');
                if (fallbackEl) {
                    fallbackEl.classList.add('hidden');
                }
            };
            reader.readAsDataURL(file);
        });
    }
});
</script>
@endpush
