@extends('layouts.app')

@section('title', 'Bandingkan Destinasi — Tripin')

@section('content')
@php
    $prices = $destinations->map(fn ($d) => (int) ($d->price_estimate ?? 0));
    $lowestPrice = $prices->min();
    $ratings = $destinations->map(fn ($d) => round((float) ($d->reviews_avg_rating ?? 0), 1));
    $highestRating = $ratings->max();
@endphp
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-8 space-y-4 sm:space-y-6">
    <nav class="flex items-center [&>a]:shrink-0 [&>a]:py-2 sm:[&>a]:py-0 text-xs font-semibold text-slate-500 dark:text-slate-400 gap-2">
        <a href="{{ route('home') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">Beranda</a>
        <span>/</span>
        <a href="{{ route('destinations.index') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition">Katalog Wisata</a>
        <span>/</span>
        <span class="text-slate-800 dark:text-slate-200 truncate">Bandingkan</span>
    </nav>

    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">Bandingkan Destinasi</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">Perbandingan berdampingan: harga, jam buka, rating, cuaca saat ini, dan fasilitas.</p>
        </div>
        <a href="{{ route('destinations.index') }}" class="inline-flex items-center justify-center sm:justify-start min-h-11 sm:min-h-0 px-4 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 text-xs font-bold text-slate-700 dark:text-slate-200 hover:border-emerald-400 hover:text-emerald-600 dark:hover:text-emerald-400 shadow-2xs transition shrink-0">
            ← Kembali ke Katalog
        </a>
    </div>

    <div class="bg-white dark:bg-slate-800 rounded-2xl sm:rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs overflow-x-auto">
        <table class="w-full table-fixed text-left text-xs {{ $destinations->count() >= 3 ? 'min-w-[780px]' : 'min-w-[580px]' }}">
            <thead>
                <tr class="border-b border-slate-100 dark:border-slate-700">
                    <th class="sticky left-0 z-10 bg-white dark:bg-slate-800 p-4 sm:p-5 w-36 sm:w-44 text-[11px] font-bold text-slate-400 dark:text-slate-500 uppercase tracking-wider align-bottom border-r border-slate-100 dark:border-slate-700/70">Kriteria</th>
                    @foreach($destinations as $dest)
                        <th class="p-4 sm:p-5 align-top">
                            @php $destImage = $dest->primaryImageUrl(); @endphp
                            <div class="h-28 sm:h-36 rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-700 mb-3">
                                @if($destImage)
                                    <img src="{{ $destImage }}" alt="{{ $dest->name }}" class="w-full h-full object-cover">
                                @else
                                    <div class="w-full h-full bg-gradient-to-br from-emerald-500/15 via-teal-600/15 to-sky-600/25 flex items-center justify-center text-4xl">
                                        @if($dest->category === 'pantai') 🏖️
                                        @elseif($dest->category === 'gunung') ⛰️
                                        @elseif($dest->category === 'budaya') 🏛️
                                        @elseif($dest->category === 'kuliner') 🍲
                                        @else 🌴
                                        @endif
                                    </div>
                                @endif
                            </div>
                            <a href="{{ route('destinations.show', $dest) }}" class="text-sm font-extrabold text-slate-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition line-clamp-2">
                                {{ $dest->name }}
                            </a>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-700 text-slate-700 dark:text-slate-200">
                <tr>
                    <td class="sticky left-0 z-10 bg-white dark:bg-slate-800 p-4 sm:p-5 font-bold text-slate-500 dark:text-slate-400 border-r border-slate-100 dark:border-slate-700/70">Kategori</td>
                    @foreach($destinations as $dest)
                        <td class="p-4 sm:p-5">
                            <span class="inline-flex px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 dark:bg-slate-700/80 text-slate-700 dark:text-slate-200 uppercase tracking-wider">
                                {{ $dest->category }}
                            </span>
                        </td>
                    @endforeach
                </tr>
                <tr>
                    <td class="sticky left-0 z-10 bg-white dark:bg-slate-800 p-4 sm:p-5 font-bold text-slate-500 dark:text-slate-400 border-r border-slate-100 dark:border-slate-700/70">Lokasi</td>
                    @foreach($destinations as $dest)
                        <td class="p-4 sm:p-5">{{ $dest->location_name }}</td>
                    @endforeach
                </tr>
                <tr>
                    <td class="sticky left-0 z-10 bg-white dark:bg-slate-800 p-4 sm:p-5 font-bold text-slate-500 dark:text-slate-400 border-r border-slate-100 dark:border-slate-700/70">Harga Tiket</td>
                    @foreach($destinations as $dest)
                        <td class="p-4 sm:p-5">
                            <div class="inline-flex flex-wrap items-center gap-1.5">
                                <span class="font-extrabold tabular-nums">
                                    {{ $dest->price_estimate ? 'Rp ' . number_format($dest->price_estimate, 0, ',', '.') : 'Gratis' }}
                                </span>
                                @if((int) ($dest->price_estimate ?? 0) === $lowestPrice)
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">Termurah</span>
                                @endif
                            </div>
                        </td>
                    @endforeach
                </tr>
                <tr>
                    <td class="sticky left-0 z-10 bg-white dark:bg-slate-800 p-4 sm:p-5 font-bold text-slate-500 dark:text-slate-400 border-r border-slate-100 dark:border-slate-700/70">Jam Buka</td>
                    @foreach($destinations as $dest)
                        <td class="p-4 sm:p-5">{{ $dest->opening_hours ?? 'Setiap Hari' }}</td>
                    @endforeach
                </tr>
                <tr>
                    <td class="sticky left-0 z-10 bg-white dark:bg-slate-800 p-4 sm:p-5 font-bold text-slate-500 dark:text-slate-400 border-r border-slate-100 dark:border-slate-700/70">Rating</td>
                    @foreach($destinations as $dest)
                        @php $rating = round((float) ($dest->reviews_avg_rating ?? 0), 1); @endphp
                        <td class="p-4 sm:p-5">
                            @if($rating > 0)
                                <div class="inline-flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center gap-1">
                                        <span class="text-amber-400">★</span>
                                        <span class="font-extrabold tabular-nums">{{ number_format($rating, 1) }}</span>
                                        <span class="text-slate-400 dark:text-slate-500">({{ $dest->reviews_count }} ulasan)</span>
                                    </span>
                                    @if($rating === $highestRating)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 dark:bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30">Tertinggi</span>
                                    @endif
                                </div>
                            @else
                                <span class="text-slate-400 dark:text-slate-500">Belum ada ulasan</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
                <tr>
                    <td class="sticky left-0 z-10 bg-white dark:bg-slate-800 p-4 sm:p-5 font-bold text-slate-500 dark:text-slate-400 border-r border-slate-100 dark:border-slate-700/70">Cuaca Saat Ini</td>
                    @foreach($destinations as $dest)
                        @php $weather = $weathers[$dest->id] ?? ['available' => false]; @endphp
                        <td class="p-4 sm:p-5">
                            @if($weather['available'])
                                <div class="inline-flex flex-wrap items-center gap-1.5">
                                    <span class="text-xl leading-none">{{ $weather['icon'] }}</span>
                                    <span class="font-extrabold tabular-nums">{{ $weather['temperature'] }}°C</span>
                                    <span class="text-slate-500 dark:text-slate-400">{{ $weather['description'] }}</span>
                                </div>
                            @else
                                <span class="text-slate-400 dark:text-slate-500">Cuaca tidak tersedia</span>
                            @endif
                        </td>
                    @endforeach
                </tr>
                <tr>
                    <td class="sticky left-0 z-10 bg-white dark:bg-slate-800 p-4 sm:p-5 font-bold text-slate-500 dark:text-slate-400 align-top border-r border-slate-100 dark:border-slate-700/70">
                        Fasilitas
                        <span class="block text-[10px] font-medium text-slate-400 dark:text-slate-500 mt-0.5">umum, berdasarkan kategori</span>
                    </td>
                    @foreach($destinations as $dest)
                        <td class="p-4 sm:p-5 align-top">
                            <ul class="space-y-1.5">
                                @foreach($facilityMap[$dest->category] ?? $facilityMap['lainnya'] as $facility)
                                    <li class="flex items-start gap-1.5">
                                        <span class="text-emerald-500 font-bold shrink-0">✓</span>
                                        <span>{{ $facility }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </td>
                    @endforeach
                </tr>
                <tr>
                    <td class="sticky left-0 z-10 bg-white dark:bg-slate-800 p-4 sm:p-5 border-r border-slate-100 dark:border-slate-700/70"></td>
                    @foreach($destinations as $dest)
                        <td class="p-4 sm:p-5">
                            <a href="{{ route('destinations.show', $dest) }}" class="inline-flex items-center justify-center min-h-11 sm:min-h-0 w-full sm:w-auto px-4 py-2.5 sm:py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition">
                                Lihat Detail →
                            </a>
                        </td>
                    @endforeach
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection