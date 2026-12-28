<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100 dark:bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, interactive-widget=resizes-content">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Backoffice — Tripin Travel Planner')</title>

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

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Leaflet Maps CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />

    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
        }
    </style>
    @stack('styles')
</head>
<body class="h-full flex flex-col antialiased text-slate-800 dark:text-slate-200 bg-slate-100 dark:bg-slate-950 selection:bg-emerald-500 selection:text-white">

    <div class="flex h-dvh overflow-hidden">
        <!-- Sidebar Desktop -->
        <aside id="adminSidebar" class="hidden lg:flex flex-col w-72 bg-slate-900 text-slate-300 border-r border-slate-800 flex-shrink-0 z-30 transition-all duration-300">
            <!-- Sidebar Header / Brand -->
            <div class="h-20 flex items-center px-6 border-b border-slate-800/80 justify-between bg-slate-950/40">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 group">
                    <img src="{{ asset('images/logo.png') }}" alt="Tripin Logo" class="size-10 rounded-full bg-white object-cover p-0.5 ring-2 ring-slate-700/80 shadow-xs transition group-hover:scale-105 duration-200">
                    <div class="flex flex-col">
                        <span class="font-black text-base text-white tracking-wider">TRIPIN</span>
                        <span class="text-[10px] font-extrabold text-emerald-400 uppercase tracking-widest -mt-1">Admin</span>
                    </div>
                </a>
            </div>

            <!-- Navigation Links -->
            <div class="flex-1 overflow-y-auto px-4 py-6 space-y-7 scrollbar-thin scrollbar-thumb-slate-800">
                <!-- Group: Manajemen Utama -->
                <div class="space-y-1.5">
                    <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Panel Utama</p>
                    <a href="{{ route('admin.dashboard') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/70' }}">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Dashboard</span>
                    </a>
                </div>

                <!-- Group: Destinasi & Maps -->
                @php($sidebarTrashCount = \App\Models\Destination::onlyTrashed()->count())
                <div class="space-y-1.5">
                    <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Katalog & Peta</p>
                    <a href="{{ route('admin.destinations.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition {{ request()->routeIs('admin.destinations.index', 'admin.destinations.create', 'admin.destinations.edit') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/70' }}">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <span>Kelola Destinasi</span>
                    </a>
                    <a href="{{ route('admin.destinations.import-maps') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition {{ request()->routeIs('admin.destinations.import-maps') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/70' }}">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Ambil dari Maps</span>
                    </a>
                    <a href="{{ route('admin.destinations.trash') }}"
                        class="flex items-center justify-between px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition {{ request()->routeIs('admin.destinations.trash') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/70' }}">
                        <span class="flex items-center gap-3">
                            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            <span>Tempat Sampah</span>
                        </span>
                        @if($sidebarTrashCount > 0)
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ request()->routeIs('admin.destinations.trash') ? 'bg-white text-emerald-700' : 'bg-rose-500 text-white' }}">
                                {{ $sidebarTrashCount }}
                            </span>
                        @endif
                    </a>
                </div>

                <!-- Group: Kontrol Penuh Sistem -->
                <div class="space-y-1.5">
                    <p class="px-3 text-[11px] font-bold text-slate-400 uppercase tracking-wider">Kontrol & Moderasi</p>
                    <a href="{{ route('admin.users.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition {{ request()->routeIs('admin.users.*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/70' }}">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                        <span>Kelola Pengguna</span>
                    </a>
                    <a href="{{ route('admin.itineraries.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition {{ request()->routeIs('admin.itineraries.*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/70' }}">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
                        <span>Semua Itinerary</span>
                    </a>
                    <a href="{{ route('admin.reviews.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition {{ request()->routeIs('admin.reviews.*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/70' }}">
                        <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                        <span>Moderasi Ulasan</span>
                    </a>
                    <a href="{{ route('admin.audit-logs.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition {{ request()->routeIs('admin.audit-logs.*') ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-300 hover:text-white hover:bg-slate-800/70' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                        <span>Audit Log Keamanan</span>
                    </a>
                </div>
            </div>

            <!-- Sidebar Bottom / Public Link & Profile -->
            <div class="p-4 border-t border-slate-800 bg-slate-950/50 space-y-3">
                <a href="{{ route('home') }}" target="_blank"
                    class="flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-semibold text-slate-300 hover:text-white bg-slate-800/80 hover:bg-slate-800 transition">
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                        <span>Lihat Web Wisatawan</span>
                    </span>
                    <span class="text-[10px] text-slate-300">↗</span>
                </a>

                <div class="flex items-center justify-between pt-1">
                    <a href="{{ route('profile.show') }}" class="flex items-center gap-2.5 overflow-hidden group" title="Kelola Profil & Keamanan">
                        @if(auth()->user()->avatarUrl())
                            <img src="{{ auth()->user()->avatarUrl() }}" alt="{{ auth()->user()->name }}" referrerpolicy="no-referrer"
                                class="w-8 h-8 rounded-xl object-cover border border-emerald-500/30 shrink-0">
                        @else
                            <div class="w-8 h-8 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-xs border border-emerald-500/30 shrink-0">
                                {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="truncate">
                            <p class="text-xs font-bold text-white group-hover:text-emerald-300 truncate transition">{{ auth()->user()->name }}</p>
                            <p class="text-[10px] text-slate-400 truncate">Profil & Keamanan</p>
                        </div>
                    </a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="p-2 rounded-xl text-slate-400 hover:text-rose-400 hover:bg-slate-800 transition" title="Logout">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Wrapper -->
        <div class="flex-1 flex flex-col min-w-0 overflow-hidden">
            <!-- Mobile / Desktop Top Header -->
            <header class="h-16 shrink-0 bg-white dark:bg-slate-900 border-b border-slate-200/80 dark:border-slate-800 flex items-center justify-between px-4 sm:px-8 z-20">
                <div class="flex items-center gap-3">
                    <button type="button" aria-label="Buka navigasi admin" aria-controls="mobileAdminSidebar" onclick="document.getElementById('mobileAdminSidebar').showModal()" class="lg:hidden p-2.5 rounded-xl text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <div class="flex items-center gap-2">
                        <span class="inline-block w-2.5 h-2.5 rounded-full bg-emerald-500 ring-4 ring-emerald-100 dark:ring-emerald-500/20"></span>
                        <h1 class="text-sm font-extrabold text-slate-800 dark:text-white">Tripin Admin Workspace</h1>
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-3">
                    <!-- Theme Toggle (Dark/Light) -->
                    <button type="button" id="adminThemeToggle" class="p-3 lg:p-2 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-100 dark:text-slate-300 dark:hover:text-white dark:hover:bg-slate-800 transition" aria-label="Ganti tema gelap/terang" title="Ganti tema">
                        <svg class="w-5 h-5 block dark:hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/></svg>
                        <svg class="w-5 h-5 hidden dark:block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    </button>

                    <a href="{{ route('home') }}" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 transition">
                        <span>Web Publik</span>
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                    </a>
                </div>
            </header>

            <!-- Mobile Drawer Sidebar -->
            <dialog id="mobileAdminSidebar" aria-label="Navigasi admin" closedby="any" class="m-0 h-dvh max-h-dvh bg-slate-900 text-slate-300 backdrop:bg-slate-900/80 backdrop:backdrop-blur-xs">
                <div class="w-72 max-w-[90vw] h-full flex flex-col p-4 relative">
                    <div class="flex items-center justify-between pb-4 border-b border-slate-800">
                        <div class="flex items-center gap-2.5">
                            <img src="{{ asset('images/logo.png') }}" alt="Tripin" class="size-9 rounded-full bg-white object-cover p-0.5 ring-2 ring-slate-700/80 shadow-xs">
                            <span class="font-extrabold text-white text-sm">Tripin Admin</span>
                        </div>
                        <button type="button" aria-label="Tutup navigasi" onclick="document.getElementById('mobileAdminSidebar').close()" class="text-slate-400 hover:text-white p-3">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>

                    <div class="flex-1 overflow-y-auto overscroll-contain py-4 space-y-2">
                        <a href="{{ route('admin.dashboard') }}" class="block px-3 py-3 rounded-xl text-sm font-bold {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">Dashboard</a>
                        <a href="{{ route('admin.destinations.index') }}" class="block px-3 py-3 rounded-xl text-sm font-bold {{ request()->routeIs('admin.destinations.index', 'admin.destinations.create', 'admin.destinations.edit') ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">Kelola Destinasi</a>
                        <a href="{{ route('admin.destinations.import-maps') }}" class="block px-3 py-3 rounded-xl text-sm font-bold {{ request()->routeIs('admin.destinations.import-maps') ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">Ambil dari Maps</a>
                        <a href="{{ route('admin.destinations.trash') }}" class="flex items-center justify-between px-3 py-3 rounded-xl text-sm font-bold {{ request()->routeIs('admin.destinations.trash') ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">
                            <span>Tempat Sampah</span>
                            @if($sidebarTrashCount > 0)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ request()->routeIs('admin.destinations.trash') ? 'bg-white text-emerald-700' : 'bg-rose-500 text-white' }}">
                                    {{ $sidebarTrashCount }}
                                </span>
                            @endif
                        </a>
                        <a href="{{ route('admin.users.index') }}" class="block px-3 py-3 rounded-xl text-sm font-bold {{ request()->routeIs('admin.users.*') ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">Kelola Pengguna</a>
                        <a href="{{ route('admin.itineraries.index') }}" class="block px-3 py-3 rounded-xl text-sm font-bold {{ request()->routeIs('admin.itineraries.*') ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">Semua Itinerary</a>
                        <a href="{{ route('admin.reviews.index') }}" class="block px-3 py-3 rounded-xl text-sm font-bold {{ request()->routeIs('admin.reviews.*') ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">Moderasi Ulasan</a>
                        <a href="{{ route('admin.audit-logs.index') }}" class="block px-3 py-3 rounded-xl text-sm font-bold {{ request()->routeIs('admin.audit-logs.*') ? 'bg-emerald-600 text-white' : 'text-slate-300 hover:bg-slate-800' }}">Audit Log Keamanan</a>
                    </div>

                    <div class="pt-3 border-t border-slate-800">
                        <a href="{{ route('home') }}" class="block text-center py-3 rounded-xl bg-slate-800 text-sm font-bold text-white mb-2">Lihat Web Wisatawan</a>
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full py-3 rounded-xl bg-rose-600/20 text-rose-300 text-sm font-bold hover:bg-rose-600/30">Keluar</button>
                        </form>
                    </div>
                </div>
            </dialog>

            <!-- Content Area -->
            <main class="admin-content flex-1 overflow-y-auto p-4 sm:p-8 bg-slate-100/90 dark:bg-slate-900">
                <!-- Flash Messages -->
                @if(session('success'))
                    <div class="mb-6 p-4 rounded-2xl bg-emerald-500 text-white shadow-sm flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="text-xl">✅</span>
                            <span class="text-xs sm:text-sm font-bold">{{ session('success') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-white/80 hover:text-white text-lg font-bold">×</button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="mb-6 p-4 rounded-2xl bg-rose-600 text-white shadow-sm flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <span class="text-xl">⚠️</span>
                            <span class="text-xs sm:text-sm font-bold">{{ session('error') }}</span>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-white/80 hover:text-white text-lg font-bold">×</button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-500/15 border border-rose-200 dark:border-rose-500/30 text-rose-800 dark:text-rose-200 text-xs space-y-1">
                        <p class="font-bold flex items-center gap-1.5">
                            <span>❌</span> Terjadi kesalahan pengisian formulir:
                        </p>
                        <ul class="list-disc list-inside space-y-0.5 text-[11px]">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <!-- Theme Toggle -->
    <script>
        var adminThemeToggle = document.getElementById('adminThemeToggle');
        if (adminThemeToggle) {
            adminThemeToggle.addEventListener('click', function () {
                var isDark = document.documentElement.classList.toggle('dark');
                try {
                    localStorage.setItem('tripin-theme', isDark ? 'dark' : 'light');
                } catch (e) {}
            });
        }
    </script>

    @stack('scripts')
</body>
</html>
