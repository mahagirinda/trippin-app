<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50 dark:bg-slate-900">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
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
<body class="travel-layout flex flex-col min-h-dvh text-slate-800 dark:text-slate-200 antialiased selection:bg-emerald-500 selection:text-white">

    <!-- Top Navigation -->
    <nav aria-label="Menu utama" class="sticky top-0 z-50 pt-[env(safe-area-inset-top)] bg-white/90 dark:bg-slate-900/90 backdrop-blur-md border-b border-slate-200/80 dark:border-slate-700/80 shadow-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 lg:h-20">
                <!-- Logo & Brand -->
                <div class="flex items-center gap-5 xl:gap-8">
                    <a href="{{ route('home') }}" class="flex shrink-0 items-center group">
                        <img src="{{ asset('images/logo.png') }}" alt="Tripin Logo" class="size-11 rounded-full bg-white object-cover p-0.5 ring-2 ring-slate-200/80 dark:ring-slate-700/90 shadow-xs transition group-hover:scale-105 group-hover:ring-emerald-400/70 duration-200">
                    </a>

                    <!-- Navigation Links -->
                    <div class="hidden lg:flex items-center space-x-1">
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

                <!-- User Actions -->
                <div class="flex items-center gap-1.5 xl:gap-3">
                    @guest
                        <!-- Theme Toggle (Dark/Light) untuk Tamu -->
                        <button type="button" id="themeToggle" data-theme-toggle class="p-2.5 lg:p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800 transition cursor-pointer" aria-label="Ganti tema gelap/terang" title="Ganti tema">
                            <!-- Ikon bulan (tampil saat mode terang) -->
                            <svg class="w-5 h-5 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                            <!-- Ikon matahari (tampil saat mode gelap) -->
                            <svg class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        </button>

                        <a href="{{ route('login') }}" class="inline-flex items-center min-h-11 lg:min-h-0 px-3 lg:px-4 py-2 rounded-xl text-sm font-semibold text-slate-700 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800 transition">
                            Masuk
                        </a>
                        <a href="{{ route('register') }}" class="inline-flex items-center min-h-11 lg:min-h-0 px-4 py-2.5 rounded-xl text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm shadow-emerald-600/30 transition transform hover:-translate-y-0.5">
                            Daftar
                        </a>
                    @else
                        <!-- Simple User Menu (Mobile & Desktop) -->
                        <div class="relative" id="userMenuWrapper">
                            <button
                                type="button"
                                id="userMenuButton"
                                aria-haspopup="menu"
                                aria-expanded="false"
                                aria-controls="userMenuDropdown"
                                aria-label="Buka menu akun {{ auth()->user()->name }}"
                                class="relative flex items-center justify-center size-10 rounded-full focus:outline-hidden focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900 ring-2 transition duration-200 cursor-pointer {{ request()->routeIs('profile.*') ? 'ring-emerald-500 dark:ring-emerald-400' : 'ring-slate-200/90 dark:ring-slate-700 hover:ring-emerald-400 dark:hover:ring-emerald-500' }}"
                                title="{{ auth()->user()->name }}"
                            >
                                @if(auth()->user()->avatarUrl())
                                    <img src="{{ auth()->user()->avatarUrl() }}" alt="{{ auth()->user()->name }}" referrerpolicy="no-referrer"
                                        class="size-full rounded-full object-cover">
                                @else
                                    <span class="size-full rounded-full bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 flex items-center justify-center">
                                        <svg class="size-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                        </svg>
                                    </span>
                                @endif
                            </button>

                            <!-- Dropdown Popover -->
                            <div
                                id="userMenuDropdown"
                                role="menu"
                                aria-labelledby="userMenuButton"
                                class="hidden opacity-0 scale-95 transition-all duration-150 ease-out origin-top-right absolute right-0 mt-2.5 w-64 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700/80 shadow-xl shadow-slate-900/10 dark:shadow-black/50 ring-1 ring-black/5 dark:ring-white/5 overflow-hidden z-50"
                            >
                                <!-- User Identity Header -->
                                <div class="px-4 py-3.5 bg-slate-50/70 dark:bg-slate-800/60 border-b border-slate-100 dark:border-slate-800 flex items-center gap-3">
                                    @if(auth()->user()->avatarUrl())
                                        <img src="{{ auth()->user()->avatarUrl() }}" alt="{{ auth()->user()->name }}" referrerpolicy="no-referrer"
                                            class="size-9 rounded-full object-cover border border-slate-200 dark:border-slate-700 shrink-0">
                                    @else
                                        <div class="size-9 rounded-full bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300 font-bold text-xs flex items-center justify-center border border-emerald-200/80 dark:border-emerald-500/30 shrink-0">
                                            {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                                        </div>
                                    @endif
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold text-slate-900 dark:text-white truncate">{{ auth()->user()->name }}</p>
                                        <p class="text-xs text-slate-500 dark:text-slate-400 truncate">{{ auth()->user()->email }}</p>
                                    </div>
                                </div>

                                <!-- Menu Items -->
                                <div class="p-1.5 space-y-0.5">
                                    <a href="{{ route('profile.show') }}" role="menuitem"
                                        class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition {{ request()->routeIs('profile.*') ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800' }}">
                                        <svg class="size-4 shrink-0 text-slate-400 dark:text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>
                                        </svg>
                                        <span>Profil Saya</span>
                                    </a>

                                    @if(auth()->user()->isAdmin())
                                        <a href="{{ route('admin.dashboard') }}" role="menuitem"
                                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-indigo-600 dark:text-indigo-400 hover:bg-indigo-50 dark:hover:bg-indigo-500/15 transition">
                                            <svg class="size-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            </svg>
                                            <span>Admin Panel</span>
                                        </a>
                                    @endif

                                    <!-- Toggle Dark Mode -->
                                    <button type="button" id="themeToggle" data-theme-toggle role="menuitemcheckbox" aria-checked="false"
                                        class="w-full flex items-center justify-between gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer">
                                        <span class="flex items-center gap-3">
                                            <svg class="size-4 shrink-0 text-slate-400 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                                            </svg>
                                            <svg class="size-4 shrink-0 text-amber-400 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
                                            </svg>
                                            <span>Mode Gelap</span>
                                        </span>
                                        <span aria-hidden="true" class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full bg-slate-200 dark:bg-emerald-500 transition-colors duration-200">
                                            <span class="inline-block size-3.5 rounded-full bg-white shadow-xs transform translate-x-0.5 dark:translate-x-[18px] transition-transform duration-200"></span>
                                        </span>
                                    </button>
                                </div>

                                <!-- Sign Out -->
                                <div class="p-1.5 border-t border-slate-100 dark:border-slate-800">
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" role="menuitem"
                                            class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/10 transition cursor-pointer">
                                            <svg class="size-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                                            </svg>
                                            <span>Sign Out</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endguest
                </div>
            </div>
        </div>
    </nav>

    @unless(request()->routeIs('login', 'register'))
        <!-- Navigasi bawah -->
        <nav aria-label="Navigasi seluler" class="mobile-nav fixed inset-x-0 bottom-0 z-40 grid grid-cols-4 lg:hidden border-t border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
            <a href="{{ route('home') }}" aria-current="{{ request()->routeIs('home') ? 'page' : 'false' }}">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="m3 10 9-7 9 7v9a2 2 0 0 1-2 2h-5v-7h-4v7H5a2 2 0 0 1-2-2z"/></svg>
                Beranda
            </a>
            <a href="{{ route('destinations.index') }}" aria-current="{{ request()->routeIs('destinations.*') ? 'page' : 'false' }}">
                <svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9.5"/><path d="m16 8-2.5 5.5L8 16l2.5-5.5z"/></svg>
                Jelajahi
            </a>
            <a href="{{ route('itineraries.index') }}" aria-current="{{ request()->routeIs('itineraries.*') ? 'page' : 'false' }}">
                <svg aria-hidden="true" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-12 5 2 2 4-4"/></svg>
                Rencana
            </a>
            <a href="{{ route('favorites.index') }}" aria-current="{{ request()->routeIs('favorites.*') ? 'page' : 'false' }}">
                <svg aria-hidden="true" viewBox="0 0 24 24"><path d="M12 21 3.8 12.8a5.7 5.7 0 0 1 8.2-8 5.7 5.7 0 0 1 8.2 8Z"/></svg>
                Favorit
            </a>
        </nav>
    @endunless

    <!-- Flash Alerts: pesan sukses/gagal tampil sebagai toast (lihat skrip di bawah); error validasi tetap tampil di sini -->
        @if($errors->count() > 1)
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full pt-4">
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
        </div>
    @endif

    <!-- Main Content Slot -->
    <main class="grow max-lg:wrap-anywhere">
        @yield('content')
    </main>

    <!-- Footer -->
    <footer class="bg-white dark:bg-slate-900 border-t border-slate-200 dark:border-slate-800 {{ request()->routeIs('login', 'register') ? 'mt-6 sm:mt-8' : 'mt-9 sm:mt-20' }}">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-7 sm:py-12">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-5 sm:gap-8">
                <!-- Brand Info -->
                <div class="col-span-2 space-y-4">
                    <div class="flex items-center space-x-3">
                        <img src="{{ asset('images/logo.png') }}" alt="Tripin Logo" class="size-11 rounded-full bg-white object-cover p-0.5 ring-2 ring-slate-200/80 dark:ring-slate-700/90 shadow-xs">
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
                    <ul class="max-sm:[&_a]:inline-flex max-sm:[&_a]:items-center max-sm:[&_a]:min-h-11 sm:space-y-2.5 text-sm text-slate-600 dark:text-slate-400">
                        <li><a href="{{ route('home') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">Beranda</a></li>
                        <li><a href="{{ route('destinations.index') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">Katalog Wisata</a></li>
                        <li><a href="{{ route('itineraries.index') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">Itinerary Builder</a></li>
                        <li><a href="{{ route('favorites.index') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">Destinasi Favorit</a></li>
                    </ul>
                </div>

                <!-- Akademik & Integrasi -->
                <div>
                    <h3 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider mb-4">Integrasi Terbuka</h3>
                    <ul class="space-y-2.5 text-xs sm:text-sm text-slate-600 dark:text-slate-400">
                        <li class="flex items-center gap-2">
                            <span class="shrink-0 w-2 h-2 rounded-full bg-emerald-500"></span>
                            OpenStreetMap & Leaflet.js
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="shrink-0 w-2 h-2 rounded-full bg-sky-500"></span>
                            Open-Meteo Weather Forecast API
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="shrink-0 w-2 h-2 rounded-full bg-indigo-500"></span>
                            Formula Haversine Geodesi
                        </li>
                        <li class="flex items-center gap-2">
                            <span class="shrink-0 w-2 h-2 rounded-full bg-teal-500"></span>
                            <a href="https://www.pexels.com" target="_blank" rel="noopener noreferrer" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">
                                Pexels Photography API
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="border-t border-slate-200 dark:border-slate-800 mt-6 sm:mt-10 pt-6 text-center flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500 dark:text-slate-400">
                <p>&copy; {{ date('Y') }} Tripin Travel Planner. Seluruh hak cipta dilindungi.</p>
                <div class="flex flex-wrap items-center justify-center gap-2 sm:gap-4">
                    <a href="{{ route('legal.privacy') }}" class="font-semibold text-slate-600 hover:text-emerald-600 dark:text-slate-400 dark:hover:text-emerald-400 transition">
                        Kebijakan Privasi
                    </a>
                    <span class="text-slate-300 dark:text-slate-600">•</span>
                    <a href="{{ route('legal.terms') }}" class="font-semibold text-slate-600 hover:text-emerald-600 dark:text-slate-400 dark:hover:text-emerald-400 transition">
                        Ketentuan Layanan
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <!-- Theme Toggle & User Account Dropdown -->
    <script>
        (function () {
            function syncThemeSwitchAria() {
                var isDark = document.documentElement.classList.contains('dark');
                document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
                    if (btn.hasAttribute('aria-checked')) {
                        btn.setAttribute('aria-checked', isDark ? 'true' : 'false');
                    }
                });
            }

            syncThemeSwitchAria();

            document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var isDark = document.documentElement.classList.toggle('dark');
                    try {
                        localStorage.setItem('tripin-theme', isDark ? 'dark' : 'light');
                    } catch (e) {}
                    syncThemeSwitchAria();
                });
            });

            var wrapper = document.getElementById('userMenuWrapper');
            var trigger = document.getElementById('userMenuButton');
            var dropdown = document.getElementById('userMenuDropdown');
            if (!wrapper || !trigger || !dropdown) return;

            var isOpen = false;
            var hideTimer = null;

            function openMenu() {
                if (isOpen) return;
                isOpen = true;
                clearTimeout(hideTimer);
                dropdown.classList.remove('hidden');
                requestAnimationFrame(function () {
                    dropdown.classList.remove('opacity-0', 'scale-95');
                    dropdown.classList.add('opacity-100', 'scale-100');
                });
                trigger.setAttribute('aria-expanded', 'true');
            }

            function closeMenu(returnFocus) {
                if (!isOpen) return;
                isOpen = false;
                dropdown.classList.remove('opacity-100', 'scale-100');
                dropdown.classList.add('opacity-0', 'scale-95');
                trigger.setAttribute('aria-expanded', 'false');
                hideTimer = setTimeout(function () {
                    if (!isOpen) dropdown.classList.add('hidden');
                }, 150);
                if (returnFocus) trigger.focus();
            }

            trigger.addEventListener('click', function (e) {
                e.stopPropagation();
                if (isOpen) {
                    closeMenu(false);
                } else {
                    openMenu();
                }
            });

            document.addEventListener('click', function (e) {
                if (isOpen && !wrapper.contains(e.target)) {
                    closeMenu(false);
                }
            });

            document.addEventListener('keydown', function (e) {
                if (!isOpen) return;
                if (e.key === 'Escape') {
                    e.preventDefault();
                    closeMenu(true);
                    return;
                }
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    var items = Array.from(dropdown.querySelectorAll('[role="menuitem"], [role="menuitemcheckbox"]'));
                    if (!items.length) return;
                    e.preventDefault();
                    var currentIndex = items.indexOf(document.activeElement);
                    var nextIndex = e.key === 'ArrowDown'
                        ? (currentIndex + 1) % items.length
                        : (currentIndex <= 0 ? items.length - 1 : currentIndex - 1);
                    items[nextIndex].focus();
                }
            });
        })();
    </script>

    <!-- Toast Container -->
    <div id="toastContainer" class="fixed top-[calc(4.75rem+env(safe-area-inset-top))] lg:top-24 right-4 z-[60] flex flex-col gap-3 w-[calc(100%-2rem)] max-w-sm pointer-events-none" aria-live="polite"></div>

    <!-- Toast Notification -->
    <script>
        window.showToast = function (message, type, duration) {
            type = ['error', 'info'].includes(type) ? type : 'success';
            duration = duration || 4000;
            var box = document.getElementById('toastContainer');
            if (!box) return;

            var styles = {
                info: 'text-sky-800 bg-sky-50 border-sky-200 dark:text-sky-200 dark:bg-sky-950 dark:border-sky-500/30',
                success: 'text-emerald-800 bg-emerald-50 border-emerald-200 dark:text-emerald-200 dark:bg-emerald-950 dark:border-emerald-500/30',
                error: 'text-rose-800 bg-rose-50 border-rose-200 dark:text-rose-200 dark:bg-rose-950 dark:border-rose-500/30'
            };

            var toast = document.createElement('div');
            toast.className = 'toast-enter pointer-events-auto flex items-start gap-3 p-4 rounded-2xl border shadow-lg text-sm font-medium ' + styles[type];
            toast.setAttribute('role', type === 'error' ? 'alert' : 'status');

            var icon = document.createElement('span');
            icon.className = 'font-bold';
            icon.textContent = { error: '!', info: 'ⓘ', success: '✓' }[type];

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

    <!-- Toast dari flash message Laravel -->
    @if(session('success') || session('info') || session('error'))
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                @if(session('success')) window.showToast(@json(session('success')), 'success'); @endif
                @if(session('info')) window.showToast(@json(session('info')), 'info'); @endif
                @if(session('error')) window.showToast(@json(session('error')), 'error'); @endif
            });
        </script>
    @endif

    <!-- Toast otomatis untuk error validasi (mis. salah email/password) -->
    @if($errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                window.showToast(@json($errors->first()), 'error');
            });
        </script>
    @endif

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
