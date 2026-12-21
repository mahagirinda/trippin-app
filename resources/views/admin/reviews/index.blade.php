@extends('layouts.admin')

@section('title', 'Moderasi Ulasan & Rating — Admin Tripin')

@section('content')
<div class="max-w-7xl mx-auto space-y-4 sm:space-y-6">
    <!-- Top Stats -->
    <div class="admin-stats grid grid-cols-2 gap-2 sm:gap-5">
        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Ulasan Masuk</p>
                <p class="text-2xl font-black text-slate-900 dark:text-white mt-1">{{ $stats['total_reviews'] }} Ulasan</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300 flex items-center justify-center font-bold text-xl">⭐</div>
        </div>

        <div class="bg-white dark:bg-slate-800 p-5 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Rata-Rata Rating Platform</p>
                <p class="text-2xl font-black text-amber-500 dark:text-amber-400 mt-1">★ {{ $stats['average_rating'] }} / 5.0</p>
            </div>
            <div class="w-11 h-11 rounded-2xl bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300 flex items-center justify-center font-bold text-xl">📊</div>
        </div>
    </div>

    <!-- Main Card -->
    <div class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs overflow-hidden p-4 sm:p-8 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                <div>
                    <h2 class="text-xl font-extrabold text-slate-900 dark:text-white">Moderasi Ulasan Wisatawan</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">Tinjau penilaian dan komentar wisatawan, hapus ulasan yang melanggar norma / spam</p>
                </div>
                @if($aiEnabled && $reviews->count() > 0)
                    <button type="button" id="adminAiModeratePageBtn"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-xl bg-violet-600 hover:bg-violet-700 dark:bg-violet-600 dark:hover:bg-violet-500 text-white text-xs font-bold shadow-xs transition shrink-0">
                        <span id="adminAiModeratePageLabel">Pindai dengan Trippin Assistant ✨</span>
                    </button>
                @endif
            </div>

            <!-- Filters -->
            <form action="{{ route('admin.reviews.index') }}" method="GET" class="admin-filter flex flex-wrap items-center gap-2">
                <select name="rating" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-semibold text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-emerald-500">
                    <option value="">Semua Rating</option>
                    <option value="5" {{ request('rating') == '5' ? 'selected' : '' }}>★ 5 Bintang</option>
                    <option value="4" {{ request('rating') == '4' ? 'selected' : '' }}>★ 4 Bintang</option>
                    <option value="3" {{ request('rating') == '3' ? 'selected' : '' }}>★ 3 Bintang</option>
                    <option value="2" {{ request('rating') == '2' ? 'selected' : '' }}>★ 2 Bintang</option>
                    <option value="1" {{ request('rating') == '1' ? 'selected' : '' }}>★ 1 Bintang</option>
                </select>

                <input type="text" name="q" value="{{ request('q') }}" placeholder="Ulasan atau tempat"
                    class="px-4 py-2 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 placeholder:text-slate-400 dark:placeholder:text-slate-500 text-xs focus:ring-2 focus:ring-emerald-500 outline-hidden">

                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 dark:bg-emerald-600 text-white text-xs font-bold hover:bg-slate-800 dark:hover:bg-emerald-700">
                    Filter
                </button>

                @if(request('q') || request('rating'))
                    <a href="{{ route('admin.reviews.index') }}" class="px-3 py-2 rounded-xl bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-600 dark:text-slate-200 text-xs font-bold">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        @if($aiEnabled)
            <x-assistant-loader id="adminAiModerationLoader" :compact="true" title="Trippin Assistant sedang memindai ulasan..." subtitle="Memeriksa indikasi spam, kata kasar, dan relevansi komentar wisatawan." />
            <div id="adminAiModerationNotice" class="hidden px-4 py-3 rounded-xl text-xs font-semibold"></div>
        @endif

        <!-- Table -->
        <div class="@container overflow-x-auto">
            <table class="record-table w-full text-left text-xs text-slate-600 dark:text-slate-300">
                <thead class="bg-slate-50 dark:bg-slate-900/60 text-[11px] font-bold text-slate-400 uppercase tracking-wider border-y border-slate-100 dark:border-slate-700">
                    <tr>
                        <th class="py-3.5 px-4">Destinasi</th>
                        <th class="py-3.5 px-4">Wisatawan</th>
                        <th class="py-3.5 px-4">Rating</th>
                        <th class="py-3.5 px-4">Komentar Ulasan</th>
                        <th class="py-3.5 px-4">Waktu</th>
                        <th class="py-3.5 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-700">
                    @forelse($reviews as $rev)
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-700/40 transition">
                            <td class="py-3.5 px-4">
                                @if($rev->destination)
                                    <a href="{{ route('destinations.show', $rev->destination) }}" target="_blank" class="font-bold text-slate-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400">
                                        {{ $rev->destination->name }} ↗
                                    </a>
                                @else
                                    <span class="font-bold text-slate-400 dark:text-slate-500 italic">Destinasi Terhapus</span>
                                @endif
                            </td>
                            <td data-label="Wisatawan" class="py-3.5 px-4">
                                <p class="font-bold text-slate-800 dark:text-slate-100">{{ $rev->user?->name ?? 'Anonim' }}</p>
                                <p class="text-[10px] text-slate-400 dark:text-slate-500">{{ $rev->user?->email }}</p>
                            </td>
                            <td data-label="Rating" class="py-3.5 px-4 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-500/15 text-amber-600 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30">
                                    ★ {{ $rev->rating }}.0
                                </span>
                            </td>
                            <td data-label="Komentar" class="py-3.5 px-4 max-w-xs space-y-1.5">
                                <p class="text-xs text-slate-700 dark:text-slate-300 italic">"{{ $rev->comment }}"</p>
                                @if($aiEnabled)
                                    <div data-ai-mod-result="{{ $rev->id }}" class="hidden text-[11px] leading-snug"></div>
                                @endif
                            </td>
                            <td data-label="Waktu" class="py-3.5 px-4 text-slate-400 dark:text-slate-500 text-[11px] whitespace-nowrap">
                                {{ $rev->created_at->format('d M Y') }}
                            </td>
                            <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                @if($aiEnabled)
                                    <button type="button" data-ai-mod-single="{{ $rev->id }}"
                                        class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-violet-700 dark:text-violet-300 bg-violet-50 dark:bg-violet-500/15 hover:bg-violet-100 dark:hover:bg-violet-500/25 transition mr-1">
                                        Periksa ✨
                                    </button>
                                @endif
                                <form action="{{ route('admin.reviews.destroy', $rev) }}" method="POST" class="inline" onsubmit="return confirm('Hapus ulasan ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-bold text-rose-600 dark:text-rose-400 bg-rose-50 dark:bg-rose-500/15 hover:bg-rose-100 dark:hover:bg-rose-500/25 transition">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-slate-400 dark:text-slate-500">
                                Belum ada ulasan yang sesuai dengan kriteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pt-4 border-t border-slate-100 dark:border-slate-700">
            {{ $reviews->links() }}
        </div>
    </div>
</div>

@if($aiEnabled)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pageBtn = document.getElementById('adminAiModeratePageBtn');
    const pageLabel = document.getElementById('adminAiModeratePageLabel');
    const loader = document.getElementById('adminAiModerationLoader');
    const notice = document.getElementById('adminAiModerationNotice');

    function renderResult(item) {
        const box = document.querySelector('[data-ai-mod-result="' + item.review_id + '"]');
        if (!box) return;

        box.innerHTML = '';
        const badge = document.createElement('span');
        let badgeClass = 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold mr-1.5 ';
        if (item.status === 'safe') {
            badgeClass += 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300';
            badge.textContent = item.label;
        } else if (item.status === 'flagged') {
            badgeClass += 'bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300';
            badge.textContent = item.label;
        } else {
            badgeClass += 'bg-amber-100 text-amber-700 dark:bg-amber-500/20 dark:text-amber-300';
            badge.textContent = item.label;
        }
        badge.className = badgeClass;

        const reason = document.createElement('span');
        reason.className = 'text-slate-500 dark:text-slate-400';
        reason.textContent = item.reason;

        box.appendChild(badge);
        box.appendChild(reason);
        box.classList.remove('hidden');
    }

    function runModeration(ids, triggerBtn, labelEl, defaultText) {
        if (!ids.length) return;
        if (triggerBtn) triggerBtn.disabled = true;
        if (labelEl) labelEl.textContent = 'Memindai...';
        if (notice) notice.classList.add('hidden');
        if (loader) loader.classList.remove('hidden');

        fetch('{{ route('admin.ai.reviews.moderate') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ review_ids: ids })
        })
        .then(function (res) { return res.json().then(function (body) { return { ok: res.ok, body: body }; }); })
        .then(function (res) {
            if (loader) loader.classList.add('hidden');

            if (!res.ok || res.body.status !== 'success') {
                if (notice) {
                    notice.className = 'px-4 py-3 rounded-xl text-xs font-semibold bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30';
                    notice.textContent = (res.body && res.body.message) ? res.body.message : 'Gagal menjalankan pemeriksaan Trippin Assistant.';
                }
                return;
            }

            const results = res.body.data || [];
            results.forEach(renderResult);

            const flagged = results.filter(function (r) { return r.status === 'flagged'; }).length;
            if (notice) {
                notice.className = 'px-4 py-3 rounded-xl text-xs font-semibold ' + (flagged > 0
                    ? 'bg-amber-50 dark:bg-amber-500/15 text-amber-800 dark:text-amber-200 border border-amber-200 dark:border-amber-500/30'
                    : 'bg-emerald-50 dark:bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30');
                notice.textContent = 'Pemindaian Trippin Assistant selesai (' + results.length + ' ulasan diperiksa, ' + flagged + ' terindikasi spam/kasar).';
            }
        })
        .catch(function () {
            if (loader) loader.classList.add('hidden');
            if (notice) {
                notice.className = 'px-4 py-3 rounded-xl text-xs font-semibold bg-rose-50 dark:bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-500/30';
                notice.textContent = 'Terjadi gangguan jaringan saat menghubungi Trippin Assistant.';
            }
        })
        .finally(function () {
            if (triggerBtn) triggerBtn.disabled = false;
            if (labelEl) labelEl.textContent = defaultText;
        });
    }

    if (pageBtn) {
        pageBtn.addEventListener('click', function () {
            const ids = Array.from(document.querySelectorAll('[data-ai-mod-single]'))
                .map(function (el) { return parseInt(el.getAttribute('data-ai-mod-single'), 10); })
                .filter(Boolean);
            runModeration(ids, pageBtn, pageLabel, 'Pindai dengan Trippin Assistant ✨');
        });
    }

    document.querySelectorAll('[data-ai-mod-single]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = parseInt(btn.getAttribute('data-ai-mod-single'), 10);
            runModeration([id], btn, btn, 'Periksa ✨');
        });
    });
});
</script>
@endpush
@endif
@endsection
