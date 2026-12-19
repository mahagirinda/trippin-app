<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50 dark:bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tripin — Travel Planner & Panduan Wisata Impian')</title>

    <!-- Anti-flicker: pasang tema sebelum halaman tampil -->
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('tripin-theme');
                var isDark = saved
                    ? saved === 'dark'
                    : window.matchMedia('(prefers-color-scheme: dark)').matches;
                document.documentElement.classList.toggle('dark', isDark);
            } catch (e) {}
        })();
    </script>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/logo.png') }}">

     <!-- PWA -->
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#059669">

    <!-- Google Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Leaflet Maps CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />

    <!-- Scripts & Styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
    @stack('styles')
</head>
<body class="flex flex-col min-h-screen text-slate-800 dark:text-slate-200 antialiased selection:bg-emerald-500 selection:text-white">

    <!-- Top Navigation -->
    <nav class="sticky top-0 z-50 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-700/80 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <!-- Logo & Brand -->
                <div class="flex items-center space-x-8">
                    <a href="{{ route('home') }}" class="flex items-center space-x-3 group">
                        <img src="{{ asset('images/logo.png') }}" alt="Tripin Logo" class="h-11 w-auto object-contain transition group-hover:scale-105 duration-200">
                    </a>

                    <!-- Navigation Links -->
                    <div class="hidden md:flex items-center space-x-1">
                        <a href="{{ route('home') }}" class="px-3 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('home') ? 'text-emerald-700 bg-emerald-50 dark:text-emerald-300 dark:bg-emerald-500/10' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800' }}">
                            Beranda
                        </a>
                        <a href="{{ route('destinations.index') }}" class="px-3 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('destinations.*') && !request()->routeIs('admin.*') ? 'text-emerald-700 bg-emerald-50 dark:text-emerald-300 dark:bg-emerald-500/10' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800' }}">
                            Katalog Destinasi
                        </a>
                        @auth
                            <a href="{{ route('itineraries.index') }}" class="px-3 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('itineraries.*') ? 'text-emerald-700 bg-emerald-50 dark:text-emerald-300 dark:bg-emerald-500/10' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800' }}">
                                Rencana Perjalanan
                            </a>
                            <a href="{{ route('favorites.index') }}" class="px-3 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('favorites.*') ? 'text-emerald-700 bg-emerald-50 dark:text-emerald-300 dark:bg-emerald-500/10' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800' }}">
                                Favorit
                            </a>
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="px-3 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('admin.*') ? 'text-indigo-700 bg-indigo-50 dark:text-indigo-300 dark:bg-indigo-500/10' : 'text-indigo-600 hover:text-indigo-800 hover:bg-indigo-50 dark:text-indigo-400 dark:hover:text-indigo-300 dark:hover:bg-indigo-500/10' }}">
                                    <span class="inline-flex items-center gap-1.5">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                        Admin Panel
                                    </span>
                                </a>
                            @endif
                        @endauth
                    </div>
                </div>

                <!-- Right Side User Actions & Mobile Hamburger -->
                <div class="flex items-center space-x-2 sm:space-x-3">
                    <!-- Theme Toggle (Dark/Light) -->
                    <button type="button" id="themeToggle" class="p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800 transition" aria-label="Ganti tema gelap/terang" title="Ganti tema">
                        <!-- Ikon bulan (tampil saat mode terang) -->
                        <svg class="w-5 h-5 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                        <!-- Ikon matahari (tampil saat mode gelap) -->
                        <svg class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </button>

                    @guest
                        <a href="{{ route('login') }}" class="hidden sm:inline-block px-4 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800 transition">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="px-3.5 sm:px-4 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm shadow-emerald-600/30 transition transform hover:-translate-y-0.5">
                            Daftar
                        </a>
                    @else
                        <a href="{{ route('profile.show') }}"
                            class="inline-flex items-center gap-2.5 px-2.5 py-1.5 rounded-xl transition {{ request()->routeIs('profile.*') ? 'bg-emerald-50 ring-1 ring-emerald-200 dark:bg-emerald-500/10 dark:ring-emerald-500/30' : 'hover:bg-slate-100 dark:hover:bg-slate-800' }}"
                            title="Kelola Profil & Keamanan">
                            @if(auth()->user()->avatarUrl())
                                <img src="{{ auth()->user()->avatarUrl() }}" alt="{{ auth()->user()->name }}"
                                    class="w-9 h-9 rounded-xl object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                            @else
                                <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300 font-bold text-xs flex items-center justify-center border border-emerald-200 dark:border-emerald-500/30 shrink-0">
                                    {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                                </div>
                            @endif
                            <div class="hidden sm:flex flex-col text-right">
                                <span class="text-sm font-bold text-slate-800 dark:text-slate-100 leading-tight">{{ auth()->user()->name }}</span>
                                <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">{{ auth()->user()->role === 'admin' ? 'Administrator' : 'Profil Saya' }}</span>
                            </div>
                        </a>
                        <form action="{{ route('logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="inline-flex items-center px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 hover:text-rose-700 dark:text-rose-300 dark:bg-rose-500/10 dark:hover:bg-rose-500/20 dark:hover:text-rose-200 transition" title="Logout">
                                <svg class="w-4 h-4 mr-1 sm:mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                                <span>Keluar</span>
                            </button>
                        </form>
                    @endguest

                    <!-- Mobile Menu Button -->
                    <button type="button" onclick="document.getElementById('mobileMenu').classList.toggle('hidden')" class="md:hidden p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800 transition" aria-label="Toggle Menu">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                </div>
            </div>

            <!-- Mobile Navigation Drawer -->
            <div id="mobileMenu" class="hidden md:hidden border-t border-slate-100 dark:border-slate-800 py-3 space-y-1">
                <a href="{{ route('home') }}" class="block px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('home') ? 'text-emerald-700 bg-emerald-50 dark:text-emerald-300 dark:bg-emerald-500/10' : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    Beranda
                </a>
                <a href="{{ route('destinations.index') }}" class="block px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('destinations.*') && !request()->routeIs('admin.*') ? 'text-emerald-700 bg-emerald-50 dark:text-emerald-300 dark:bg-emerald-500/10' : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                    Katalog Destinasi
                </a>
                @auth
                    <a href="{{ route('itineraries.index') }}" class="block px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('itineraries.*') ? 'text-emerald-700 bg-emerald-50 dark:text-emerald-300 dark:bg-emerald-500/10' : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        Rencana Perjalanan
                    </a>
                    <a href="{{ route('favorites.index') }}" class="block px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('favorites.*') ? 'text-emerald-700 bg-emerald-50 dark:text-emerald-300 dark:bg-emerald-500/10' : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        Favorit
                    </a>
                    <a href="{{ route('profile.show') }}" class="block px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('profile.*') ? 'text-emerald-700 bg-emerald-50 dark:text-emerald-300 dark:bg-emerald-500/10' : 'text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800' }}">
                        Profil & Keamanan
                    </a>
                    @if(auth()->user()->isAdmin())
                        <a href="{{ route('admin.dashboard') }}" class="block px-3 py-2 rounded-xl text-sm font-semibold {{ request()->routeIs('admin.*') ? 'text-indigo-700 bg-indigo-50 dark:text-indigo-300 dark:bg-indigo-500/10' : 'text-indigo-600 hover:bg-indigo-50 dark:text-indigo-400 dark:hover:bg-indigo-500/10' }}">
                            Admin Panel
                        </a>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="block px-3 py-2 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-slate-800">
                        Masuk ke Akun
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <!-- Flash Alerts -->
    @if(session('success') || session('error') || $errors->any())
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full pt-4">
            @if(session('success'))
                <div class="mb-4 flex items-center justify-between p-4 text-emerald-800 bg-emerald-50 dark:text-emerald-200 dark:bg-emerald-500/10 rounded-2xl border border-emerald-200/80 dark:border-emerald-500/30 shadow-xs" role="alert">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 mr-3 flex-shrink-0 text-emerald-600 dark:text-emerald-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        <div class="text-sm font-medium">{{ session('success') }}</div>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 dark:hover:text-emerald-300 p-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 flex items-center justify-between p-4 text-rose-800 bg-rose-50 dark:text-rose-200 dark:bg-rose-500/10 rounded-2xl border border-rose-200/80 dark:border-rose-500/30 shadow-xs" role="alert">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 mr-3 flex-shrink-0 text-rose-600 dark:text-rose-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                        <div class="text-sm font-medium">{{ session('error') }}</div>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 dark:hover:text-rose-300 p-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 p-4 text-rose-800 bg-rose-50 dark:text-rose-200 dark:bg-rose-500/10 rounded-2xl border border-rose-200/80 dark:border-rose-500/30 shadow-xs relative">
                    <button type="button" onclick="this.parentElement.remove()" class="absolute top-4 right-4 text-rose-500 hover:text-rose-700 dark:hover:text-rose-300 p-1">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                    <div class="flex items-center mb-2">
                        <svg class="w-5 h-5 mr-2 text-rose-600 dark:text-rose-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
                        <span class="text-sm font-bold">Harap periksa kembali input Anda:</span>
                    </div>
                    <ul class="list-disc list-inside text-sm space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <!-- Main Content Slot -->
    <main class="flex-grow">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 mt-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <!-- Brand Info -->
                <div class="md:col-span-2 space-y-4">
                    <div class="flex items-center space-x-3">
                        <img src="{{ asset('images/logo.png') }}" alt="Tripin Logo" class="h-10 w-auto object-contain">
                    </div>
                    <p class="text-sm text-slate-600 dark:text-slate-400 max-w-md leading-relaxed">
                        Aplikasi web travel planner pintar untuk menjelajahi keindahan Indonesia, menyusun itinerary multi-hari yang terukur dengan kalkulasi jarak koordinat, ulasan wisatawan, dan pantauan cuaca real-time.
                    </p>
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100 dark:bg-slate-800 text-xs font-semibold text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                        <span>🎓 Proyek Kelompok D4 Rekayasa Perangkat Lunak</span>
                    </div>
                </div>

                <!-- Navigasi -->
                <div>
                    <h3 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-4">Eksplorasi</h3>
                    <ul class="space-y-2.5 text-sm text-slate-600 dark:text-slate-400">
                        <li><a href="{{ route('home') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">Beranda</a></li>
                        <li><a href="{{ route('destinations.index') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">Katalog Wisata</a></li>
                        <li><a href="{{ route('itineraries.index') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">Itinerary Builder</a></li>
                        <li><a href="{{ route('favorites.index') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">Destinasi Favorit</a></li>
                    </ul>
                </div>

                <!-- Akademik & Integrasi -->
                <div>
                    <h3 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-4">Integrasi Terbuka</h3>
                    <ul class="space-y-2.5 text-sm text-slate-600 dark:text-slate-400">
                        <li class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            OpenStreetMap & Leaflet.js
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                            Open-Meteo Weather Forecast API
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
                            Formula Haversine Geodesi
                        </li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-slate-200 dark:border-slate-800 mt-10 pt-6 flex flex-col sm:flex-row items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                <p>&copy; {{ date('Y') }} Tripin Travel Planner. Seluruh hak cipta dilindungi.</p>
                <p class="mt-2 sm:mt-0">Dibuat dengan Laravel 13, Blade, dan Tailwind CSS.</p>
            </div>
        </div>
    </footer>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <!-- Theme Toggle -->
    <script>
        document.getElementById('themeToggle').addEventListener('click', function () {
            var isDark = document.documentElement.classList.toggle('dark');
            try {
                localStorage.setItem('tripin-theme', isDark ? 'dark' : 'light');
            } catch (e) {}
        });
    </script>
        <!-- Toast Container -->
    <div id="toastContainer" class="fixed top-24 right-4 z-[60] flex flex-col gap-3 w-[calc(100%-2rem)] max-w-sm pointer-events-none" aria-live="polite"></div>

    <!-- Toast Notification: panggil window.showToast('pesan', 'success' | 'error') -->
    <script>
        window.showToast = function (message, type, duration) {
            type = type === 'error' ? 'error' : 'success';
            duration = duration || 4000;
            var box = document.getElementById('toastContainer');
            if (!box) return;

            var styles = {
                success: 'text-emerald-800 bg-emerald-50 border-emerald-200 dark:text-emerald-200 dark:bg-emerald-950 dark:border-emerald-500/30',
                error: 'text-rose-800 bg-rose-50 border-rose-200 dark:text-rose-200 dark:bg-rose-950 dark:border-rose-500/30'
            };

            var toast = document.createElement('div');
            toast.className = 'toast-enter pointer-events-auto flex items-start gap-3 p-4 rounded-2xl border shadow-lg text-sm font-medium ' + styles[type];
            toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

            var icon = document.createElement('span');
            icon.className = 'font-bold';
            icon.textContent = type === 'error' ? '!' : '✓';

            var msg = document.createElement('div');
            msg.className = 'flex-1';
            msg.textContent = message;

            var close = document.createElement('button');
            close.type = 'button';
            close.className = 'opacity-60 hover:opacity-100';
            close.setAttribute('aria-label', 'Tutup');
            close.textContent = '✕';

            function remove() {
                toast.style.transition = 'opacity 0.2s';
                toast.style.opacity = '0';
                setTimeout(function () { toast.remove(); }, 200);
            }
            close.addEventListener('click', remove);

            toast.appendChild(icon);
            toast.appendChild(msg);
            toast.appendChild(close);
            box.appendChild(toast);
            setTimeout(remove, duration);
        };
    </script>
     <!-- PWA: daftarkan service worker -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function () {
                navigator.serviceWorker.register('/sw.js').catch(function () {});
            });
        }
    </script>

    @stack('scripts')
</body>
</html>