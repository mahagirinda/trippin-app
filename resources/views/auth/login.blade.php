@extends('layouts.app')

@section('title', 'Masuk ke Tripin — Travel Planner & Panduan Wisata')

@section('content')
<div class="max-w-xl lg:max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-12 lg:py-16">
    <!-- Desktop: 1 unified card with 2 sides (Left: Info, Right: Form) -->
    <!-- Mobile: 2 separated cards stacked vertically (Top: Form, Bottom: Info) -->
    <div class="flex flex-col lg:grid lg:grid-cols-12 gap-6 lg:gap-0 lg:bg-white dark:lg:bg-slate-800 lg:rounded-3xl lg:shadow-2xl lg:shadow-slate-300/50 dark:lg:shadow-black/40 lg:border lg:border-slate-200/80 dark:lg:border-slate-700 lg:overflow-hidden items-stretch">

        <!-- Info Side (Desktop: Kiri / Mobile: Bawah) -->
        <div class="order-2 lg:order-1 lg:col-span-7 bg-gradient-to-br from-slate-950 via-teal-950 to-emerald-950 text-white rounded-3xl lg:rounded-none p-5 sm:p-10 xl:p-12 shadow-xl lg:shadow-none border border-slate-800 lg:border-none flex flex-col justify-between relative overflow-hidden">
            <!-- Background Decorative Glows -->
            <div class="absolute -top-24 -left-24 w-72 h-72 bg-emerald-500/20 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -right-24 w-72 h-72 bg-teal-500/20 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10 space-y-7">
                <!-- Brand Eyebrow -->
                <div class="inline-flex items-center gap-2.5 text-emerald-300 text-xs font-semibold tracking-[0.14em] uppercase">
                    <span class="w-6 h-px bg-emerald-400/80" aria-hidden="true"></span>
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 21s-6-5.686-6-10a6 6 0 1112 0c0 4.314-6 10-6 10z"/>
                        <circle cx="12" cy="11" r="2.2" stroke-width="1.8"/>
                    </svg>
                    <span>Tripin · Perjalanan Nusantara</span>
                </div>

                <!-- Headline & Intro -->
                <div class="space-y-3">
                    <h1 class="text-3xl sm:text-4xl xl:text-5xl font-black tracking-tight leading-tight">
                        Rencanakan Liburan Impianmu <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-400 to-teal-300">Tanpa Batas</span>
                    </h1>
                    <p class="text-slate-300 text-sm sm:text-base leading-relaxed">
                        Jelajahi ribuan pesona wisata nusantara, susun rute perjalanan multi-hari yang efisien, dan pantau prakiraan cuaca secara langsung dalam satu aplikasi.
                    </p>
                </div>

                <!-- Feature Pillars -->
                <div class="space-y-3.5 pt-2">
                    <div class="flex items-start gap-4 p-3.5 sm:p-4 rounded-2xl bg-white/5 backdrop-blur-xs border border-white/10 hover:bg-white/10 transition">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-300 flex items-center justify-center text-xl flex-shrink-0 border border-emerald-400/30">
                            🗺️
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-white">Eksplorasi Katalog & Peta Interaktif</h2>
                            <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                                Temukan destinasi wisata populer hingga hidden gems langsung dari peta OpenStreetMap tanpa perlu input manual.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 p-3.5 sm:p-4 rounded-2xl bg-white/5 backdrop-blur-xs border border-white/10 hover:bg-white/10 transition">
                        <div class="w-10 h-10 rounded-xl bg-teal-500/20 text-teal-300 flex items-center justify-center text-xl flex-shrink-0 border border-teal-400/30">
                            ⏱️
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-white">Itinerary Cerdas dengan Estimasi Jarak</h2>
                            <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                                Urutkan perhentian harianmu dengan kalkulasi jarak Haversine dan perkiraan waktu tempuh antar destinasi.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-4 p-3.5 sm:p-4 rounded-2xl bg-white/5 backdrop-blur-xs border border-white/10 hover:bg-white/10 transition">
                        <div class="w-10 h-10 rounded-xl bg-amber-500/20 text-amber-300 flex items-center justify-center text-xl flex-shrink-0 border border-amber-400/30">
                            🌦️
                        </div>
                        <div>
                            <h2 class="text-sm font-bold text-white">Prakiraan Cuaca Real-Time</h2>
                            <p class="text-xs text-slate-300 mt-0.5 leading-relaxed">
                                Terhubung dengan Open-Meteo API untuk memastikan setiap petualanganmu bebas dari kendala cuaca buruk.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Social Proof / Trust Banner -->
            <div class="relative z-10 pt-6 mt-6 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-300">
                <div class="flex items-center gap-3">
                    <div class="flex -space-x-2">
                        <span class="inline-block w-8 h-8 rounded-full ring-2 ring-slate-900 bg-emerald-500 text-slate-950 font-bold flex items-center justify-center text-xs">🏝️</span>
                        <span class="inline-block w-8 h-8 rounded-full ring-2 ring-slate-900 bg-teal-500 text-slate-950 font-bold flex items-center justify-center text-xs">⛰️</span>
                        <span class="inline-block w-8 h-8 rounded-full ring-2 ring-slate-900 bg-indigo-500 text-white font-bold flex items-center justify-center text-xs">🏛️</span>
                    </div>
                    <span class="font-medium text-slate-200">Dipercaya ribuan wisatawan di Indonesia</span>
                </div>
                <div class="flex items-center gap-1.5 text-amber-400 font-bold">
                    <span>★ ★ ★ ★ ★</span>
                    <span class="text-slate-300 font-semibold ml-1">4.9 / 5.0</span>
                </div>
            </div>
        </div>

        <!-- Form Side (Desktop: Kanan / Mobile: Atas) -->
        <div class="order-1 lg:order-2 lg:col-span-5 bg-white dark:bg-slate-800 rounded-3xl lg:rounded-none p-5 sm:p-10 xl:p-12 shadow-xl lg:shadow-none border border-slate-200/80 dark:border-slate-700 lg:border-none flex flex-col justify-center space-y-5 sm:space-y-6">
            <!-- Header -->
            <div class="space-y-2">
                <div class="max-sm:float-left max-sm:mr-3 size-10 sm:size-12 rounded-2xl bg-emerald-50 dark:bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 flex items-center justify-center text-2xl font-bold shadow-xs">
                    🔑
                </div>
                <h2 class="text-xl sm:text-2xl font-black text-slate-900 dark:text-white tracking-tight">Selamat Datang Kembali</h2>
                <p class="clear-both text-xs text-slate-500 dark:text-slate-400">Masuk untuk melanjutkan perencanaan liburan Anda</p>
            </div>

            @if($googleAuthEnabled ?? false)
                <!-- Google OAuth Button -->
                <div class="space-y-4">
                    <div class="space-y-1.5">
                        <a href="{{ route('auth.google.redirect', ['intent' => 'login']) }}"
                            class="w-full inline-flex items-center justify-center gap-3 py-3 px-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-700/70 text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 shadow-xs hover:shadow-sm transition">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.44a5.5 5.5 0 0 1-2.39 3.61v3h3.87c2.26-2.08 3.57-5.15 3.57-8.64z"/>
                                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3c-1.07.72-2.44 1.14-4.06 1.14-3.12 0-5.77-2.11-6.72-4.95H1.28v3.1A12 12 0 0 0 12 24z"/>
                                <path fill="#FBBC05" d="M5.28 14.28A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.38-2.28v-3.1H1.28A12 12 0 0 0 0 12c0 1.94.46 3.77 1.28 5.38l4-3.1z"/>
                                <path fill="#EA4335" d="M12 4.77c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.28 6.62l4 3.1C6.23 6.88 8.88 4.77 12 4.77z"/>
                            </svg>
                            <span>Masuk atau Daftar dengan Google</span>
                        </a>
                        <p class="text-[11px] text-center text-slate-400 dark:text-slate-500">
                            Akun baru otomatis dibuat jika email Google Anda belum terdaftar.
                        </p>
                    </div>

                    <div class="relative flex items-center">
                        <div class="flex-grow border-t border-slate-200 dark:border-slate-700"></div>
                        <span class="mx-3 shrink-0 text-[11px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">atau dengan email</span>
                        <div class="flex-grow border-t border-slate-200 dark:border-slate-700"></div>
                    </div>
                </div>
            @endif

            <!-- Form -->
            <form class="space-y-4" action="{{ route('login') }}" method="POST">
                @csrf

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

                <div>
                    <label for="password" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Kata Sandi *</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" autocomplete="current-password" required
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs sm:text-sm focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 outline-hidden transition"
                            placeholder="••••••••">
                    </div>
                    @error('password')
                        <p class="mt-1 text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex items-center justify-between pt-1">
                    <label class="inline-flex items-center gap-2 cursor-pointer min-h-11 sm:min-h-0">
                        <input id="remember" name="remember" type="checkbox"
                            class="h-4 w-4 text-emerald-600 focus:ring-emerald-500 border-slate-300 dark:border-slate-600 dark:bg-slate-900 rounded-sm">
                        <span class="text-xs font-medium text-slate-600 dark:text-slate-300">Ingat Saya</span>
                    </label>
                </div>

                <button type="submit"
                    class="w-full py-3.5 px-4 rounded-xl text-xs sm:text-sm font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-md shadow-emerald-600/20 transition transform hover:-translate-y-0.5">
                    Masuk ke Akun Sekarang
                </button>
            </form>

            @unless (app()->isProduction())
                <!-- Quick Demo Credentials Picker -->
                <div class="pt-5 border-t border-slate-100 dark:border-slate-700 space-y-2.5">
                    <p class="text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider text-center">Akun Uji Coba Cepat (Klik untuk Isi)</p>
                    <div class="grid grid-cols-1 min-[24rem]:grid-cols-2 gap-2.5">
                        <button type="button" onclick="fillCredentials('admin@tripin.test', 'password')"
                            class="p-3 max-[24rem]:flex max-[24rem]:justify-between max-[24rem]:items-center max-[24rem]:gap-1 rounded-2xl border border-indigo-100 dark:border-indigo-500/30 bg-indigo-50/50 dark:bg-indigo-500/10 hover:bg-indigo-100/80 dark:hover:bg-indigo-500/20 text-left transition group">
                            <p class="text-xs font-bold text-indigo-900 dark:text-indigo-200 group-hover:text-indigo-700 dark:group-hover:text-indigo-100">Akun Admin</p>
                            <p class="text-[10px] text-indigo-500 dark:text-indigo-300 truncate">admin@tripin.test</p>
                        </button>
                        <button type="button" onclick="fillCredentials('user@tripin.test', 'password')"
                            class="p-3 max-[24rem]:flex max-[24rem]:justify-between max-[24rem]:items-center max-[24rem]:gap-1 rounded-2xl border border-emerald-100 dark:border-emerald-500/30 bg-emerald-50/50 dark:bg-emerald-500/10 hover:bg-emerald-100/80 dark:hover:bg-emerald-500/20 text-left transition group">
                            <p class="text-xs font-bold text-emerald-900 dark:text-emerald-200 group-hover:text-emerald-700 dark:group-hover:text-emerald-100">Akun Wisatawan</p>
                            <p class="text-[10px] text-emerald-500 dark:text-emerald-300 truncate">user@tripin.test</p>
                        </button>
                    </div>
                </div>
            @endunless

            <!-- Footer Switch -->
            <div class="text-center pt-2 space-y-2">
                <p class="text-xs text-slate-600 dark:text-slate-400">
                    Belum memiliki akun?
                    <a href="{{ route('register') }}" class="font-bold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 dark:hover:text-emerald-300 underline">Daftar sekarang</a>
                </p>
                <p class="text-[11px] text-slate-400 dark:text-slate-500">
                    Dengan masuk, Anda menyetujui
                    <a href="{{ route('legal.terms') }}" class="underline hover:text-slate-600 dark:hover:text-slate-300">Ketentuan Layanan</a>
                    dan
                    <a href="{{ route('legal.privacy') }}" class="underline hover:text-slate-600 dark:hover:text-slate-300">Kebijakan Privasi</a>.
                </p>
            </div>
        </div>

    </div>
</div>

@unless (app()->isProduction())
<script>
function fillCredentials(email, password) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = password;
}
</script>
@endunless
@endsection
