@extends('layouts.app')

@section('title', 'Tripin — Rencanakan Petualangan Impianmu di Seluruh Nusantara')

@section('content')
<div class="relative overflow-hidden">
    <!-- Hero Section -->
    <section class="relative pt-8 max-lg:landscape:pt-4 pb-10 sm:pb-16 lg:pt-8 lg:pb-24 overflow-hidden bg-gradient-to-b from-emerald-50/60 via-slate-50 to-slate-50 dark:from-slate-900 dark:via-slate-900 dark:to-slate-900">
        <!-- Decorative blobs -->
        <div class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[700px] h-[350px] bg-gradient-to-tr from-emerald-200/40 to-teal-200/30 dark:from-emerald-500/10 dark:to-teal-500/10 blur-3xl -z-10 rounded-full pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-12 items-center">
                <!-- Left Hero Text -->
                <div class="lg:col-span-7 flex flex-col gap-4 sm:gap-6 max-lg:landscape:gap-3 items-center lg:items-start text-center lg:text-left">
                    <div class="max-lg:landscape:hidden inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-100/80 border border-emerald-200 text-emerald-800 dark:bg-emerald-500/10 dark:border-emerald-500/30 dark:text-emerald-300 text-[11px] sm:text-xs font-bold tracking-wide uppercase shadow-2xs">
                        <span class="flex h-2 w-2 rounded-full bg-emerald-500 motion-safe:animate-ping"></span>
                        Smart Travel Planner #1 Indonesia
                    </div>

                    <h1 class="text-[clamp(1.875rem,8.8vw,2.5rem)] sm:text-5xl max-lg:landscape:text-3xl lg:text-6xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-[1.15]">
                        <span class="lg:hidden">Jelajahi Indonesia</span>
                        <span class="hidden lg:inline">Jelajahi Pesona Indonesia, Susun</span>
                        <span class="block lg:inline text-transparent bg-clip-text bg-gradient-to-r from-emerald-600 via-teal-600 to-cyan-600 dark:from-emerald-400 dark:via-teal-400 dark:to-cyan-400"><span class="hidden lg:inline">Itinerary Cerdas</span><span class="lg:hidden">Tanpa Ribet</span></span><span class="hidden lg:inline"> Tanpa Ribet</span>
                    </h1>

                    <p class="hidden lg:block text-lg text-slate-600 dark:text-slate-300 max-w-2xl mx-auto lg:mx-0 leading-relaxed">
                        Temukan surga wisata tersembunyi, estimasi jarak dan waktu tempuh antardestinasi secara otomatis dengan perhitungan geodesi, cek prakiraan cuaca real-time, dan simpan rencana liburan multi-hari Anda.
                    </p>

                    <p class="lg:hidden text-sm sm:text-base leading-relaxed text-balance text-slate-600 dark:text-slate-300">
                        Temukan destinasi, susun rute harian, dan cek cuaca untuk perjalananmu.
                    </p>

                    <!-- CTA Buttons -->
                    <div class="flex flex-col sm:flex-row items-center justify-center lg:justify-start gap-4 pt-2 w-full">
                        <a href="{{ route('destinations.index') }}" class="w-full sm:w-auto px-7 py-3 sm:py-3.5 rounded-2xl font-bold text-white bg-emerald-600 hover:bg-emerald-700 shadow-lg shadow-emerald-600/30 transition transform hover:-translate-y-0.5 text-center flex items-center justify-center gap-2">
                            <span>Jelajahi Destinasi</span>
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                        @guest
                            <a href="{{ route('register') }}" class="hidden sm:inline-flex px-7 py-3.5 rounded-2xl font-bold text-slate-700 bg-white hover:bg-slate-100 border border-slate-200 dark:text-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:border-slate-700 shadow-2xs transition transform hover:-translate-y-0.5 text-center">
                                Buat Akun Gratis
                            </a>
                        @else
                            <a href="{{ route('itineraries.index') }}" class="hidden sm:inline-flex px-7 py-3.5 rounded-2xl font-bold text-slate-700 bg-white hover:bg-slate-100 border border-slate-200 dark:text-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 dark:border-slate-700 shadow-2xs transition transform hover:-translate-y-0.5 text-center items-center justify-center gap-2">
                                <span>Buka Rencana Saya</span>
                                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                            </a>
                        @endguest
                    </div>

                    <!-- Trust indicators -->
                    <div class="pt-4 hidden lg:flex flex-wrap items-center justify-center lg:justify-start gap-6 text-xs font-semibold text-slate-500 dark:text-slate-400">
                        <div class="flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            Peta OpenStreetMap
                        </div>
                        <div class="flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            Prakiraan Cuaca Open-Meteo
                        </div>
                        <div class="flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                            Kalkulasi Geodesi Haversine
                        </div>
                    </div>
                </div>

                <!-- Right Hero Graphic / Feature Mockup -->
                <div class="lg:col-span-5 relative">
                    <div class="relative mx-auto max-w-md lg:max-w-none">
                        <!-- Main Card -->
                        <div class="bg-white dark:bg-slate-800 p-4 sm:p-6 rounded-3xl shadow-xl shadow-slate-200/70 dark:shadow-none border border-slate-100 dark:border-slate-700 relative z-10 flex flex-col gap-4 sm:gap-5">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-700">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-2xl bg-emerald-100 dark:bg-emerald-500/20 flex items-center justify-center text-emerald-700 dark:text-emerald-300 font-extrabold text-lg">
                                        🏝️
                                    </div>
                                    <div>
                                        <h4 class="font-bold text-slate-800 dark:text-slate-100 text-sm">Liburan Impian Bali</h4>
                                        <p class="text-xs text-slate-500 dark:text-slate-400">3 Hari • 5 Destinasi</p>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200/60 dark:bg-emerald-500/10 dark:text-emerald-300 dark:border-emerald-500/30"><span class="sm:hidden">Contoh</span><span class="hidden sm:inline">Aktif</span></span>
                            </div>

                            <!-- Stop 1 -->
                            <div class="p-3 sm:p-3.5 rounded-2xl bg-slate-50 border border-slate-100 dark:bg-slate-900/60 dark:border-slate-700 flex items-center justify-between gap-1">
                                <div class="flex items-center gap-2 sm:gap-3">
                                    <span class="shrink-0 w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-bold">1</span>
                                    <div>
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100">Pantai Kuta Bali</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Sunset & Surfing</p>
                                    </div>
                                </div>
                                <span class="shrink-0 text-xs font-semibold text-emerald-700 bg-emerald-50 dark:text-emerald-300 dark:bg-emerald-500/10 px-2 py-0.5 rounded-md">☀️ 31°C</span>
                            </div>

                            <!-- Connector Distance Badge -->
                            <div class="flex items-center justify-center -my-2">
                                <div class="px-3 py-1 rounded-full bg-indigo-50 border border-indigo-100 text-[11px] font-bold text-indigo-700 dark:bg-indigo-500/10 dark:border-indigo-500/30 dark:text-indigo-300 flex items-center gap-1.5 shadow-2xs">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                                    <span>52.4 km • ~79 menit perjalanan</span>
                                </div>
                            </div>

                            <!-- Stop 2 -->
                            <div class="p-3 sm:p-3.5 rounded-2xl bg-slate-50 border border-slate-100 dark:bg-slate-900/60 dark:border-slate-700 flex items-center justify-between gap-1">
                                <div class="flex items-center gap-2 sm:gap-3">
                                    <span class="shrink-0 w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-bold">2</span>
                                    <div>
                                        <p class="text-xs font-bold text-slate-800 dark:text-slate-100">Kawasan Wisata Kintamani</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Gunung & Danau Batur</p>
                                    </div>
                                </div>
                                <span class="shrink-0 text-xs font-semibold text-sky-700 bg-sky-50 dark:text-sky-300 dark:bg-sky-500/10 px-2 py-0.5 rounded-md">⛅ 22°C</span>
                            </div>

                            <div class="hidden sm:block pt-2">
                                <a href="{{ route('destinations.index') }}" class="block w-full py-2.5 rounded-xl bg-slate-900 dark:bg-slate-700 text-white text-center text-xs font-bold hover:bg-slate-800 dark:hover:bg-slate-600 transition">
                                    Mulai Susun Rencana Seperti Ini →
                                </a>
                            </div>
                        </div>

                        <!-- Floating mini badge -->
                        <div class="absolute -top-10 -right-5 bg-white dark:bg-slate-800 p-3.5 rounded-2xl shadow-lg border border-slate-100 dark:border-slate-700 z-20 hidden lg:flex items-center gap-3 motion-safe:animate-bounce duration-1000">
                            <div class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-500/20 flex items-center justify-center text-amber-600 dark:text-amber-400 font-bold">
                                ⭐
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-800 dark:text-slate-100">Rating Komunitas</p>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">4.9 / 5.0 dari wisatawan</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Destinasi Unggulan Nusantara (Carousel) -->
    <section class="pb-10 sm:pb-16 bg-slate-50 dark:bg-slate-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-4 sm:mb-6">
                <h2 class="text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-widest">Unggulan Nusantara</h2>
                <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">Surga Wisata yang Wajib Dikunjungi</h3>
            </div>

            <div id="heroCarousel" class="relative overflow-hidden rounded-3xl shadow-xl shadow-slate-200/70 dark:shadow-none border border-slate-200/80 dark:border-slate-700" aria-roledescription="carousel" aria-label="Destinasi unggulan nusantara">
                <div data-carousel-track class="flex transition-transform duration-700 ease-out">
                    @foreach($slides as $slide)
                        <div class="w-full shrink-0 relative min-h-80 sm:min-h-[380px] flex items-end px-5 pt-6 pb-16 sm:px-16 sm:py-14 text-white" style="background-image: linear-gradient(135deg, {{ $slide['from'] }}, {{ $slide['to'] }});" role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} dari {{ count($slides) }}">
                            <span class="absolute top-4 right-5 sm:top-10 sm:right-20 text-4xl sm:text-9xl opacity-90 select-none" aria-hidden="true">{{ $slide['emoji'] }}</span>
                            <div class="relative max-w-xl space-y-2 sm:space-y-3 sm:pb-6">
                                <span class="inline-block px-3 py-1 rounded-full bg-white/20 backdrop-blur-md text-xs font-bold uppercase tracking-wider">{{ $slide['category'] }}</span>
                                <h4 class="text-2xl sm:text-4xl font-extrabold leading-tight">{{ $slide['name'] }}</h4>
                                <p class="text-sm font-semibold text-white/80">📍 {{ $slide['location'] }}</p>
                                <p class="text-sm sm:text-base text-white/90 leading-relaxed">{{ $slide['tagline'] }}</p>
                                <a href="{{ route('destinations.index') }}" class="inline-flex min-h-11 sm:min-h-0 items-center gap-1.5 mt-2 px-5 py-2.5 rounded-xl bg-white text-slate-900 text-sm font-bold hover:bg-slate-100 transition">
                                    Jelajahi Katalog →
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Prev / Next -->
                <button type="button" data-carousel-prev class="absolute left-3 bottom-3 sm:bottom-auto sm:top-1/2 sm:-translate-y-1/2 w-11 h-11 sm:w-10 sm:h-10 rounded-full bg-black/30 hover:bg-black/50 text-white backdrop-blur-md flex items-center justify-center transition" aria-label="Slide sebelumnya">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <button type="button" data-carousel-next class="absolute right-3 bottom-3 sm:bottom-auto sm:top-1/2 sm:-translate-y-1/2 w-11 h-11 sm:w-10 sm:h-10 rounded-full bg-black/30 hover:bg-black/50 text-white backdrop-blur-md flex items-center justify-center transition" aria-label="Slide berikutnya">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>

                <!-- Dots -->
                <div class="absolute bottom-7 sm:bottom-4 left-1/2 -translate-x-1/2 flex items-center gap-4 sm:gap-2">
                    @foreach($slides as $slide)
                        <button type="button" data-carousel-dot class="relative after:absolute after:-inset-x-2 sm:after:-inset-x-1 after:-inset-y-4 h-2 rounded-full transition-all {{ $loop->first ? 'w-6 bg-white' : 'w-2 bg-white/40' }}" aria-label="Ke slide {{ $loop->iteration }}"></button>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- Statistics Section -->
    <section class="border-y border-slate-200/80 dark:border-slate-800 bg-white dark:bg-slate-800/50 py-6 sm:py-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-5 sm:gap-8 text-center">
                <div class="space-y-1">
                    <p class="text-3xl sm:text-4xl font-extrabold text-emerald-600 dark:text-emerald-400">{{ $stats['destinations_count'] }}+</p>
                    <p class="text-xs sm:text-sm font-semibold text-slate-500 dark:text-slate-400">Destinasi Terverifikasi</p>
                </div>
                <div class="space-y-1">
                    <p class="text-3xl sm:text-4xl font-extrabold text-teal-600 dark:text-teal-400">{{ $stats['users_count'] }}+</p>
                    <p class="text-xs sm:text-sm font-semibold text-slate-500 dark:text-slate-400">Wisatawan Bergabung</p>
                </div>
                <div class="space-y-1">
                    <p class="text-3xl sm:text-4xl font-extrabold text-sky-600 dark:text-sky-400">{{ $stats['itineraries_count'] }}+</p>
                    <p class="text-xs sm:text-sm font-semibold text-slate-500 dark:text-slate-400">Rencana Terjadwal</p>
                </div>
                <div class="space-y-1">
                    <p class="text-3xl sm:text-4xl font-extrabold text-amber-500 dark:text-amber-400">{{ $stats['reviews_count'] }}+</p>
                    <p class="text-xs sm:text-sm font-semibold text-slate-500 dark:text-slate-400">Ulasan & Rating Bintang</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Core Features Grid -->
    <section class="py-10 sm:py-20 bg-slate-50 dark:bg-slate-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto space-y-3 mb-6 sm:mb-16">
                <h2 class="text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-widest">Fitur Unggulan Tripin</h2>
                <h3 class="text-2xl sm:text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight">Dirancang Khusus untuk Pengalaman Liburan Terbaik</h3>
                <p class="text-slate-600 dark:text-slate-400 text-sm sm:text-base leading-relaxed">
                    Setiap fitur dirancang tidak hanya untuk memudahkan wisatawan, namun juga mengimplementasikan integrasi sistem terbuka, arsitektur aman, dan kalkulasi jarak akurat.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-8">
                <!-- Feature 1 -->
                <div class="bg-white dark:bg-slate-800 max-sm:grid max-sm:grid-cols-[auto_1fr] max-sm:gap-x-3 max-sm:gap-y-1 p-4 sm:p-7 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs hover:shadow-md transition sm:space-y-4">
                    <div class="max-sm:row-span-2 size-10 sm:size-12 rounded-2xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300 flex items-center justify-center text-2xl font-bold">
                        🔍
                    </div>
                    <h4 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">Katalog & Pencarian Cepat</h4>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Filter kategori pantai, gunung, budaya, kuliner, dan cari destinasi favorit dengan pencarian instan dan informasi jam buka serta tiket.
                    </p>
                </div>

                <!-- Feature 2 -->
                <div class="bg-white dark:bg-slate-800 max-sm:grid max-sm:grid-cols-[auto_1fr] max-sm:gap-x-3 max-sm:gap-y-1 p-4 sm:p-7 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs hover:shadow-md transition sm:space-y-4">
                    <div class="max-sm:row-span-2 size-10 sm:size-12 rounded-2xl bg-teal-100 text-teal-700 dark:bg-teal-500/20 dark:text-teal-300 flex items-center justify-center text-2xl font-bold">
                        🗺️
                    </div>
                    <h4 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">Itinerary Builder Multi-Hari</h4>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Atur destinasi per hari, ubah urutan kunjungan dengan mudah, dan simpan catatan khusus di setiap perhentian.
                    </p>
                </div>

                <!-- Feature 3 -->
                <div class="bg-white dark:bg-slate-800 max-sm:grid max-sm:grid-cols-[auto_1fr] max-sm:gap-x-3 max-sm:gap-y-1 p-4 sm:p-7 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs hover:shadow-md transition sm:space-y-4">
                    <div class="max-sm:row-span-2 size-10 sm:size-12 rounded-2xl bg-sky-100 text-sky-700 dark:bg-sky-500/20 dark:text-sky-300 flex items-center justify-center text-2xl font-bold">
                        📍
                    </div>
                    <h4 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">Peta Leaflet & Haversine</h4>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Visualisasi peta interaktif OpenStreetMap tanpa API key, plus kalkulasi otomatis jarak kilometer dan estimasi menit tempuh antarlokasi.
                    </p>
                </div>

                <!-- Feature 4 -->
                <div class="bg-white dark:bg-slate-800 max-sm:grid max-sm:grid-cols-[auto_1fr] max-sm:gap-x-3 max-sm:gap-y-1 p-4 sm:p-7 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs hover:shadow-md transition sm:space-y-4">
                    <div class="max-sm:row-span-2 size-10 sm:size-12 rounded-2xl bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300 flex items-center justify-center text-2xl font-bold">
                        ⛅
                    </div>
                    <h4 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">Prakiraan Cuaca Real-Time</h4>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Integrasi Open-Meteo API yang ter-cache 30 menit menyajikan info suhu dan kondisi cuaca destinasi sebelum Anda berangkat.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Destinations Section -->
    <section class="py-10 sm:py-20 bg-white dark:bg-slate-950">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col md:flex-row md:items-end justify-between mb-5 sm:mb-12 gap-2 sm:gap-4">
                <div>
                    <h2 class="text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-widest">Koleksi Populer</h2>
                    <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">Destinasi Favorit Wisatawan</h3>
                </div>
                <a href="{{ route('destinations.index') }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-emerald-600 hover:text-emerald-700 dark:text-emerald-400 dark:hover:text-emerald-300">
                    Lihat Semua Destinasi ({{ $stats['destinations_count'] }}) →
                </a>
            </div>

            <div class="flex snap-x snap-mandatory overflow-x-auto gap-4 pb-3 sm:grid sm:grid-cols-2 lg:grid-cols-3 sm:gap-8 sm:overflow-visible sm:pb-0">
                @foreach($featuredDestinations as $dest)
                    <div class="group w-[88%] shrink-0 snap-start sm:w-auto bg-white dark:bg-slate-800 rounded-3xl overflow-hidden border border-slate-200/80 dark:border-slate-700 shadow-xs hover:shadow-xl transition-all duration-300 flex flex-col">
                        <!-- Card Image -->
                       <div data-skeleton class="relative h-40 sm:h-52 bg-slate-100 dark:bg-slate-700 overflow-hidden skeleton">
                            @if($dest->cover_image)
                               <img src="{{ asset('storage/' . $dest->cover_image) }}" alt="{{ $dest->name }}" loading="lazy" onload="this.parentElement.classList.remove('skeleton')" onerror="this.parentElement.classList.remove('skeleton')" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                            @else
                                <div class="w-full h-full bg-gradient-to-br from-emerald-500/20 via-teal-600/20 to-sky-600/30 flex items-center justify-center group-hover:scale-105 transition duration-500">
                                    <span class="text-5xl">
                                        @if($dest->category === 'pantai') 🏖️
                                        @elseif($dest->category === 'gunung') ⛰️
                                        @elseif($dest->category === 'budaya') 🏛️
                                        @elseif($dest->category === 'kuliner') 🍲
                                        @else 🌴
                                        @endif
                                    </span>
                                </div>
                            @endif

                            <!-- Category Badge -->
                            <div class="absolute top-4 left-4">
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-white/90 dark:bg-slate-900/80 backdrop-blur-md text-slate-800 dark:text-slate-100 shadow-xs uppercase tracking-wider">
                                    {{ $dest->category }}
                                </span>
                            </div>

                            <!-- Rating Badge -->
                            <div class="absolute top-4 right-4 bg-slate-900/85 backdrop-blur-md text-white px-2.5 py-1 rounded-full text-xs font-bold flex items-center gap-1">
                                <span class="text-amber-400">★</span>
                                <span>{{ $dest->average_rating > 0 ? $dest->average_rating : 'Baru' }}</span>
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div class="p-4 sm:p-6 flex-1 flex flex-col justify-between space-y-4">
                            <div>
                                <div class="flex items-center gap-1 text-xs text-slate-500 dark:text-slate-400 font-semibold mb-1.5">
                                    <svg class="w-4 h-4 text-slate-400 dark:text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                    <span>{{ $dest->location_name }}</span>
                                </div>
                                <h4 class="text-lg font-bold text-slate-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition line-clamp-1">
                                    <a href="{{ route('destinations.show', $dest) }}">{{ $dest->name }}</a>
                                </h4>
                                <p class="text-xs text-slate-600 dark:text-slate-400 line-clamp-2 mt-2 leading-relaxed">
                                    {{ $dest->description }}
                                </p>
                            </div>

                            <div class="pt-4 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between">
                                <div>
                                    <p class="text-[11px] text-slate-400 dark:text-slate-500 font-medium">Estimasi Tiket</p>
                                    <p class="text-sm font-extrabold text-slate-800 dark:text-slate-100">
                                        {{ $dest->price_estimate ? 'Rp ' . number_format($dest->price_estimate, 0, ',', '.') : 'Gratis / N/A' }}
                                    </p>
                                </div>
                                <a href="{{ route('destinations.show', $dest) }}" class="inline-flex items-center min-h-11 sm:min-h-0 px-4 py-2 rounded-xl bg-slate-100 hover:bg-emerald-600 hover:text-white dark:bg-slate-700 dark:hover:bg-emerald-600 text-xs font-bold text-slate-700 dark:text-slate-200 transition">
                                    Lihat Detail →
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Kurasi Suasana Liburan (Tabs) -->
    <section class="py-10 sm:py-20 bg-slate-50 dark:bg-slate-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-3xl mx-auto space-y-3 mb-5 sm:mb-10">
                <h2 class="text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-widest">Kurasi Suasana Liburan</h2>
                <h3 class="text-2xl sm:text-4xl font-extrabold text-slate-900 dark:text-white tracking-tight">Mau Liburan Seperti Apa?</h3>
                <p class="text-slate-600 dark:text-slate-400 text-sm sm:text-base leading-relaxed">
                    Pilih suasana yang kamu cari, lalu lihat inspirasi tempat dan hidangan yang cocok.
                </p>
            </div>

            <div role="tablist" class="grid grid-cols-3 sm:flex sm:flex-wrap justify-center gap-2 sm:gap-3 mb-5 sm:mb-10">
                @foreach($vibes as $key => $vibe)
                    <button type="button" role="tab" data-vibe-tab="{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                        class="px-1 sm:px-5 py-2.5 rounded-2xl sm:rounded-full text-xs sm:text-sm font-bold border transition {{ $loop->first ? 'bg-emerald-600 text-white border-emerald-600 shadow-md shadow-emerald-600/30' : 'bg-white text-slate-600 border-slate-200 hover:border-emerald-400 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 dark:hover:border-emerald-500' }}">
                        <span class="block sm:inline sm:mr-1 max-sm:mb-1 max-sm:text-lg" aria-hidden="true">{{ $vibe['emoji'] }}</span>{{ $vibe['label'] }}
                    </button>
                @endforeach
            </div>

            @foreach($vibes as $key => $vibe)
                <div data-vibe-panel="{{ $key }}" role="tabpanel" class="{{ $loop->first ? '' : 'hidden' }}">
                    <p class="text-center text-sm text-slate-600 dark:text-slate-400 mb-4 sm:mb-8">{{ $vibe['description'] }}</p>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3 sm:gap-6">
                        @foreach($vibe['places'] as $place)
                            <div class="bg-white dark:bg-slate-800 p-4 sm:p-6 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs hover:shadow-md transition space-y-3">
                                <div class="max-sm:float-left max-sm:mr-3 size-10 sm:size-12 rounded-2xl bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300 flex items-center justify-center text-2xl">
                                    {{ $vibe['emoji'] }}
                                </div>
                                <h4 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white">{{ $place['name'] }}</h4>
                                <p class="text-xs font-semibold text-slate-500 dark:text-slate-400">📍 {{ $place['location'] }}</p>
                                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">{{ $place['note'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <!-- FAQ Accordion -->
    <section class="py-10 sm:py-20 bg-white dark:bg-slate-950">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center space-y-3 mb-5 sm:mb-10">
                <h2 class="text-xs font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-widest">Pertanyaan Umum</h2>
                <h3 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">Masih Bingung? Cek Dulu di Sini</h3>
            </div>

            <div class="space-y-3">
                @foreach($faqs as $faq)
                    <details class="group bg-slate-50 dark:bg-slate-800 rounded-2xl border border-slate-200/80 dark:border-slate-700 overflow-hidden">
                        <summary class="flex items-center justify-between gap-4 cursor-pointer list-none px-5 py-4 text-sm font-bold text-slate-900 dark:text-slate-100 [&::-webkit-details-marker]:hidden">
                            <span>{{ $faq['question'] }}</span>
                            <svg class="w-5 h-5 shrink-0 text-slate-500 dark:text-slate-400 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </summary>
                        <div class="px-5 pb-5 text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                            {{ $faq['answer'] }}
                        </div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Call to Action Banner -->
    <section class="py-10 sm:py-20 bg-slate-900 dark:bg-slate-800 text-white relative overflow-hidden">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-6 relative z-10">
            <h2 class="text-2xl sm:text-4xl font-extrabold tracking-tight">Siap Merencanakan Liburan Berkesan?</h2>
            <p class="text-slate-300 text-sm sm:text-base max-w-2xl mx-auto leading-relaxed">
                Buat rencana liburan dengan panduan peta, rute terukur, dan cuaca terkini tanpa dipungut biaya.
            </p>
            <div class="pt-2 flex flex-col sm:flex-row items-center justify-center gap-4">
                @auth
                    <a href="{{ route('itineraries.index') }}" class="w-full sm:w-auto px-8 py-3.5 rounded-2xl font-bold text-slate-900 bg-emerald-400 hover:bg-emerald-300 transition">
                        Buka Rencana Saya
                    </a>
                @else
                    <a href="{{ route('register') }}" class="w-full sm:w-auto px-8 py-3.5 rounded-2xl font-bold text-slate-900 bg-emerald-400 hover:bg-emerald-300 shadow-lg shadow-emerald-400/20 transition transform hover:-translate-y-0.5">
                        Daftar Akun Sekarang
                    </a>
                    <a href="{{ route('login') }}" class="w-full sm:w-auto px-8 py-3.5 rounded-2xl font-bold text-white bg-slate-800 hover:bg-slate-700 dark:bg-slate-700 dark:hover:bg-slate-600 border border-slate-700 dark:border-slate-600 transition">
                        Sudah Punya Akun? Masuk
                    </a>
                @endauth
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
    // Carousel destinasi unggulan
    (function () {
        var root = document.getElementById('heroCarousel');
        if (!root) return;

        var track = root.querySelector('[data-carousel-track]');
        var dots = root.querySelectorAll('[data-carousel-dot]');
        var total = dots.length;
        var index = 0;
        var timer = null;
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        function go(i) {
            index = (i + total) % total;
            track.style.transform = 'translateX(-' + (index * 100) + '%)';
            dots.forEach(function (dot, n) {
                var active = n === index;
                dot.classList.toggle('w-6', active);
                dot.classList.toggle('bg-white', active);
                dot.classList.toggle('w-2', !active);
                dot.classList.toggle('bg-white/40', !active);
                dot.setAttribute('aria-current', active ? 'true' : 'false');
            });
        }

        function start() {
            if (reduceMotion || timer) return;
            timer = setInterval(function () { go(index + 1); }, 5000);
        }

        function stop() {
            clearInterval(timer);
            timer = null;
        }

        root.querySelector('[data-carousel-prev]').addEventListener('click', function () { go(index - 1); });
        root.querySelector('[data-carousel-next]').addEventListener('click', function () { go(index + 1); });
        dots.forEach(function (dot, n) {
            dot.addEventListener('click', function () { go(n); });
        });

        root.addEventListener('mouseenter', stop);
        root.addEventListener('mouseleave', start);
        root.addEventListener('focusin', stop);
        root.addEventListener('focusout', start);

        // Geser di layar sentuh
        var startX = null;
        root.addEventListener('touchstart', function (e) { startX = e.touches[0].clientX; stop(); }, { passive: true });
        root.addEventListener('touchend', function (e) {
            if (startX !== null) {
                var diff = e.changedTouches[0].clientX - startX;
                if (Math.abs(diff) > 50) go(diff < 0 ? index + 1 : index - 1);
            }
            startX = null;
            start();
        });

        start();
    })();

    // Tab kurasi suasana liburan
    (function () {
        var tabs = document.querySelectorAll('[data-vibe-tab]');
        var panels = document.querySelectorAll('[data-vibe-panel]');
        if (!tabs.length) return;

        var activeClasses = ['bg-emerald-600', 'text-white', 'border-emerald-600', 'shadow-md', 'shadow-emerald-600/30'];
        var inactiveClasses = ['bg-white', 'text-slate-600', 'border-slate-200', 'hover:border-emerald-400', 'dark:bg-slate-800', 'dark:text-slate-300', 'dark:border-slate-700', 'dark:hover:border-emerald-500'];

        function select(key) {
            tabs.forEach(function (tab) {
                var on = tab.getAttribute('data-vibe-tab') === key;
                activeClasses.forEach(function (c) { tab.classList.toggle(c, on); });
                inactiveClasses.forEach(function (c) { tab.classList.toggle(c, !on); });
                tab.setAttribute('aria-selected', on ? 'true' : 'false');
            });
            panels.forEach(function (panel) {
                panel.classList.toggle('hidden', panel.getAttribute('data-vibe-panel') !== key);
            });
        }

        tabs.forEach(function (tab) {
            tab.addEventListener('click', function () { select(tab.getAttribute('data-vibe-tab')); });
        });
    })();

    // Skeleton loading kartu destinasi
    (function () {
        var boxes = document.querySelectorAll('[data-skeleton]');
        if (!boxes.length) return;

        function done(box) { box.classList.remove('skeleton'); }

        boxes.forEach(function (box) {
            var img = box.querySelector('img');
            // Foto yang masih dimuat: skeleton dihapus oleh onload di tag img
            if (img && !img.complete) return;
            // Kartu tanpa foto, atau foto yang sudah ada di cache
            setTimeout(function () { done(box); }, 800);
        });

        // Pengaman: apa pun yang terjadi, skeleton hilang setelah 6 detik
        setTimeout(function () { boxes.forEach(done); }, 6000);
    })();
</script>
@endpush