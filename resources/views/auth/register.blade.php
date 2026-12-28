@extends('layouts.app')

@section('title', 'Daftar Akun Wisatawan — Tripin Travel Planner')

@section('content')
<div class="max-w-xl lg:max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-12 lg:py-16">
    <!-- Desktop: 1 unified card with 2 sides (Left: Info, Right: Form) -->
    <!-- Mobile: 2 separated cards stacked vertically (Top: Form, Bottom: Info) -->
    <div class="flex flex-col lg:grid lg:grid-cols-12 gap-6 lg:gap-0 lg:bg-white dark:lg:bg-slate-800 lg:rounded-3xl lg:shadow-2xl lg:shadow-slate-300/50 dark:lg:shadow-black/40 lg:border lg:border-slate-200/80 dark:lg:border-slate-700 lg:overflow-hidden items-stretch">

        <!-- Info Side (Desktop: Kiri / Mobile: Bawah) -->
        <div class="order-2 lg:order-1 lg:col-span-7 bg-gradient-to-br from-slate-950 via-emerald-950 to-teal-950 text-white rounded-3xl lg:rounded-none p-5 sm:p-10 xl:p-12 shadow-xl lg:shadow-none border border-slate-800 lg:border-none flex flex-col justify-between relative overflow-hidden">
            <!-- Background Decorative Glows -->
            <div class="absolute -top-24 -left-24 w-72 h-72 bg-emerald-500/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -right-24 w-72 h-72 bg-teal-500/20 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10 space-y-7">
                <!-- Brand Eyebrow -->
                <div class="inline-flex items-center gap-2.5 text-emerald-300 text-xs font-semibold tracking-[0.14em] uppercase">
                    <span class="w-6 h-px bg-emerald-400/80" aria-hidden="true"></span>
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" stroke-width="1.8"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="m15.5 8.5-2.2 5.2-5.2 2.2 2.2-5.2z"/>
                    </svg>
                    <span>Tripin · Akun Wisatawan</span>
                </div>

                <!-- Headline & Intro -->
                <div class="space-y-3">
                    <h1 class="text-3xl sm:text-4xl xl:text-5xl font-black tracking-tight leading-tight">
                        Mulai Petualangan Serumu Bersama <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-400 to-teal-300">Tripin</span>
                    </h1>
                    <p class="text-slate-300 text-sm sm:text-base leading-relaxed">
                        Daftar gratis dalam hitungan detik untuk membuka akses penuh ke fitur perencanaan liburan terlengkap di Indonesia.
                    </p>
                </div>

                <!-- Feature Benefits -->
                <div class="space-y-3.5 pt-2">
                    <div class="flex items-start gap-4 p-3.5 sm:p-4 rounded-2xl bg-white/5 backdrop-blur-xs border border-white/10 hover:bg-white/10 transition">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center text-xl flex-shrink-0 border border-emerald-400/30">
                            🧭
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-white">Susun Itinerary Multi-Hari Cerdas</h2>
                            <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                                Kelola agenda harian, urutan kunjungan wisata, dan estimasi waktu perjalanan antar lokasi secara otomatis.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 p-3.5 sm:p-4 rounded-2xl bg-white/5 backdrop-blur-xs border border-white/10 hover:bg-white/10 transition">
                        <div class="w-10 h-10 rounded-xl bg-teal-500/20 text-teal-300 flex items-center justify-center text-xl flex-shrink-0 border border-teal-400/30">
                            ❤️
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-white">Simpan Destinasi & Wishlist Favorit</h2>
                            <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                                Temukan tempat eksotis dari katalog interaktif dan simpan ke koleksi pribadi Anda dengan satu klik.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 p-3.5 sm:p-4 rounded-2xl bg-white/5 backdrop-blur-xs border border-white/10 hover:bg-white/10 transition">
                        <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-300 flex items-center justify-center text-xl flex-shrink-0 border border-amber-400/30">
                            🌦️
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-white">Pantauan Cuaca & Peta Langsung</h2>
                            <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                                Informasi cuaca Open-Meteo real-time serta pencarian lokasi OpenStreetMap langsung di ujung jari Anda.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Social Proof / Free Guarantee -->
            <div class="relative z-10 pt-6 mt-6 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-300">
                <div class="flex items-center gap-3">
                    <div class="flex -space-x-2">
                        <span class="inline-block w-8 h-8 rounded-full ring-2 ring-slate-900 bg-emerald-500 text-slate-950 font-bold flex items-center justify-center text-xs">🎒</span>
                        <span class="inline-block w-8 h-8 rounded-full ring-2 ring-slate-900 bg-teal-500 text-slate-950 font-bold flex items-center justify-center text-xs">✈️</span>
                        <span class="inline-block w-8 h-8 rounded-full ring-2 ring-slate-900 bg-indigo-500 text-white font-bold flex items-center justify-center text-xs">🏖️</span>
                    </div>
                    <span class="font-medium text-slate-200">100% Gratis Selamanya • Akses Penuh</span>
                </div>
                <div class="flex items-center gap-1.5 text-amber-400 font-bold">
                    <span>★ ★ ★ ★ ★</span>
                    <span class="text-slate-300 font-semibold ml-1">4.9 / 5.0 Rating Komunitas</span>
                </div>
            </div>
        </div>

        <!-- Form Side (Desktop: Kanan / Mobile: Atas) -->
        <div class="order-1 lg:order-2 lg:col-span-5 bg-white dark:bg-slate-800 rounded-3xl lg:rounded-none p-5 sm:p-10 xl:p-12 shadow-xl lg:shadow-none border border-slate-200/80 dark:border-slate-700 lg:border-none flex flex-col justify-center space-y-5 sm:space-y-6">
            <!-- Header -->
            <div class="space-y-2">
                <div class="max-sm:float-left max-sm:mr-3 size-10 sm:size-12 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-2xl font-bold shadow-xs">
                    ✨
                </div>
                <h2 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">Buat Akun Wisatawan</h2>
                <p class="clear-both text-xs text-slate-500 dark:text-slate-400">Mulai rancang liburan impian Anda bersama Tripin</p>
            </div>

            @if($googleAuthEnabled ?? false)
                <!-- Google OAuth Button -->
                <div class="space-y-4">
                    <div class="space-y-1.5">
                        <a href="{{ route('auth.google.redirect', ['intent' => 'register']) }}"
                            class="w-full inline-flex items-center justify-center gap-3 py-3 px-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-700/70 text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 shadow-xs hover:shadow-sm transition">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.44a5.5 5.5 0 0 1-2.39 3.61v3h3.87c2.26-2.08 3.57-5.15 3.57-8.64z"/>
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3c-1.07.72-2.44 1.14-4.06 1.14-3.12 0-5.77-2.11-6.72-4.95H1.28v3.1A12 12 0 0 0 12 24z"/>
                                <path fill="#FBBC05" d="M5.28 14.28A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.38-2.28v-3.1H1.28A12 12 0 0 0 0 12c0 1.94.46 3.77 1.28 5.38l4-3.1z"/>
                                <path fill="#EA4335" d="M12 4.77c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.28 6.62l4 3.1C6.23 6.88 8.88 4.77 12 4.77z"/>
                            </svg>
                            <span>Daftar atau Masuk dengan Google</span>
                        </a>
                        <p class="text-[11px] text-center text-slate-400 dark:text-slate-500">
                            Jika email Google Anda sudah terdaftar, Anda akan langsung masuk.
                        </p>
                    </div>

                    <div class="relative flex items-center">
                        <div class="flex-grow border-t border-slate-200 dark:border-slate-700"></div>
                        <span class="mx-3 shrink-0 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">atau daftar dengan email</span>
                        <div class="flex-grow border-t border-slate-200 dark:border-slate-700"></div>
                    </div>
                </div>
            @endif

            <!-- Form -->
            <form class="space-y-4" action="{{ route('register') }}" method="POST">
                @csrf

                <div>
                    <label for="name" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Nama Lengkap *</label>
                    <div class="relative">
                        <input id="name" name="name" type="text" autocomplete="name" required value="{{ old('name') }}"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition"
                            placeholder="Contoh: Risa Kurniawan">
                    </div>
                    @error('name')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Alamat Email *</label>
                    <div class="relative">
                        <input id="email" name="email" type="email" autocomplete="email" required value="{{ old('email') }}"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition"
                            placeholder="nama@email.com">
                    </div>
                    @error('email')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div data-password-strength-wrapper>
                    <label for="password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Kata Sandi (Min. 8 Karakter) *</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" autocomplete="new-password" required
                            data-password-strength-input
                            data-confirm-target="#password_confirmation"
                            data-match-feedback="#register-password-match"
                            class="w-full px-4 py-3 pr-24 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition"
                            placeholder="••••••••">
                        <button type="button" data-toggle-password="password" aria-pressed="false"
                            class="absolute inset-y-0 right-3 my-auto text-[11px] font-bold text-slate-500 dark:text-slate-400 hover:text-emerald-700 dark:hover:text-emerald-400 transition">
                            Lihat
                        </button>
                    </div>

                    <!-- Real-time Password Strength Meter -->
                    <div class="mt-2.5 p-3 rounded-xl bg-slate-50 dark:bg-slate-900/70 border border-slate-200/80 dark:border-slate-700 space-y-2">
                        <div class="flex items-center justify-between text-[11px]">
                            <span class="font-semibold text-slate-600 dark:text-slate-300">Kekuatan Kata Sandi</span>
                            <span data-password-strength-label aria-live="polite" class="font-bold text-slate-400 dark:text-slate-500">Belum diisi</span>
                        </div>
                        <div class="w-full h-2 bg-slate-200 dark:bg-slate-700 rounded-full overflow-hidden">
                            <div data-password-strength-bar role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"
                                class="h-full w-0 bg-slate-200 dark:bg-slate-700 rounded-full transition-all duration-300"></div>
                        </div>
                        <ul class="grid grid-cols-2 gap-x-3 gap-y-1 pt-1 text-[11px] font-medium">
                            <li data-password-criteria="length" class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 transition">
                                <span data-criteria-icon class="font-bold text-slate-400 dark:text-slate-500">○</span>
                                <span>Minimal 8 karakter</span>
                            </li>
                            <li data-password-criteria="upper" class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 transition">
                                <span data-criteria-icon class="font-bold text-slate-400 dark:text-slate-500">○</span>
                                <span>Huruf besar (A-Z)</span>
                            </li>
                            <li data-password-criteria="lower" class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 transition">
                                <span data-criteria-icon class="font-bold text-slate-400 dark:text-slate-500">○</span>
                                <span>Huruf kecil (a-z)</span>
                            </li>
                            <li data-password-criteria="number" class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 transition">
                                <span data-criteria-icon class="font-bold text-slate-400 dark:text-slate-500">○</span>
                                <span>Angka (0-9)</span>
                            </li>
                            <li data-password-criteria="symbol" class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 transition col-span-2">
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
                    <label for="password_confirmation" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Konfirmasi Kata Sandi *</label>
                    <div class="relative">
                        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                            class="w-full px-4 py-3 pr-24 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition"
                            placeholder="••••••••">
                        <button type="button" data-toggle-password="password_confirmation" aria-pressed="false"
                            class="absolute inset-y-0 right-3 my-auto text-[11px] font-bold text-slate-500 dark:text-slate-400 hover:text-emerald-700 dark:hover:text-emerald-400 transition">
                            Lihat
                        </button>
                    </div>
                    <p id="register-password-match" class="mt-1.5 text-[11px] font-semibold hidden" aria-live="polite"></p>
                </div>

                <button type="submit"
                    class="w-full py-3.5 px-4 rounded-xl text-xs sm:text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition transform hover:-translate-y-0.5">
                    Daftar Akun Baru Sekarang
                </button>
            </form>

            <!-- Footer Switch -->
            <div class="text-center pt-3 border-t border-slate-100 dark:border-slate-700 space-y-2">
                <p class="text-xs text-slate-600 dark:text-slate-400">
                    Sudah memiliki akun?
                    <a href="{{ route('login') }}" class="font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 underline">Masuk di sini</a>
                </p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500">
                    Dengan mendaftar, Anda menyetujui
                    <a href="{{ route('legal.terms') }}" class="underline hover:text-slate-600 dark:hover:text-slate-300">Ketentuan Layanan</a>
                    dan
                    <a href="{{ route('legal.privacy') }}" class="underline hover:text-slate-600 dark:hover:text-slate-300">Kebijakan Privasi</a>.
                </p>
            </div>
        </div>

    </div>
</div>
@endsection
