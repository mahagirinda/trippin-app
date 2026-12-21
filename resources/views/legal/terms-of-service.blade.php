@extends('layouts.app')

@section('title', 'Ketentuan Layanan (Terms of Service) — Tripin')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-14 space-y-4 sm:space-y-8">
    <!-- Header Banner -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-emerald-950 to-teal-950 text-white p-5 sm:p-10 shadow-xl border border-slate-800">
        <div class="absolute -top-24 -right-24 w-72 h-72 bg-teal-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10 space-y-3">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-emerald-300 text-xs font-bold uppercase tracking-wider">
                Ketentuan Penggunaan
            </div>
            <h1 class="text-3xl sm:text-4xl font-black tracking-tight">Ketentuan Layanan (Terms of Service)</h1>
            <p class="text-sm text-slate-300 leading-relaxed max-w-2xl">
                Dengan mengakses atau menggunakan aplikasi web <strong>Tripin</strong> (<span class="font-semibold text-white">https://trippin.web.id</span>), Anda menyetujui untuk terikat oleh Ketentuan Layanan berikut. Mohon membaca ketentuan ini dengan saksama sebelum menggunakan layanan kami.
            </p>
            <div class="flex flex-wrap items-center gap-4 pt-2 text-xs text-slate-300">
                <span>Berlaku efektif: <strong class="text-white">21 Desember 2026</strong></span>
                <span>•</span>
                <a href="{{ route('legal.privacy') }}" class="text-emerald-300 hover:text-emerald-200 underline font-semibold">Lihat Kebijakan Privasi (Privacy Policy)</a>
            </div>
        </div>
    </div>

    <!-- Main Document Card -->
    <article class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-6 sm:p-10 space-y-8 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">1. Ruang Lingkup Layanan</h2>
            <p>
                <strong>Tripin</strong> (<code class="px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-semibold">trippin.web.id</code>) adalah platform perencanaan perjalanan (travel planner) yang menyediakan katalog destinasi wisata, penyusunan rencana perjalanan (itinerary) multi-hari, estimasi jarak dan waktu tempuh antar lokasi, fitur daftar favorit, ulasan wisatawan, peta interaktif, serta informasi prakiraan cuaca.
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">2. Pendaftaran & Keamanan Akun</h2>
            <ul class="list-disc list-inside space-y-1.5 pl-1">
                <li>Anda dapat mendaftar dan masuk menggunakan email beserta kata sandi, atau menggunakan fitur <strong>Masuk/Daftar dengan Google (Google OAuth 2.0)</strong>.</li>
                <li>Anda bertanggung jawab menjaga kerahasiaan akses akun Anda serta seluruh aktivitas yang terjadi di bawah akun tersebut.</li>
                <li>Anda wajib memberikan informasi yang akurat dan tidak menggunakan identitas palsu atau akun milik pihak lain tanpa izin.</li>
                <li>Demi keamanan bersama, sistem Tripin dapat menangguhkan akses login sementara apabila terdeteksi percobaan login gagal berulang kali atau aktivitas yang mencurigakan.</li>
            </ul>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">3. Konten Pengguna & Aturan Perilaku</h2>
            <p>Saat mengunggah foto profil, menulis ulasan wisata, atau membuat rencana perjalanan, Anda setuju untuk tidak:</p>
            <ul class="list-disc list-inside space-y-1.5 pl-1">
                <li>Mengunggah konten yang melanggar hukum, mengandung ujaran kebencian, SARA, pornografi, penipuan, spam, atau pelanggaran hak cipta pihak lain;</li>
                <li>Mengunggah file berbahaya, skrip eksekusi, atau melakukan upaya eksploitasi keamanan (seperti XSS, SQL Injection, brute-force, atau scraping otomatis yang membebani server);</li>
                <li>Menyalahgunakan fitur ulasan atau katalog destinasi untuk menyebarkan informasi menyesatkan.</li>
            </ul>
            <p>
                Administrator Tripin berhak memoderasi, menyembunyikan, atau menghapus ulasan, konten, maupun akun yang melanggar ketentuan ini tanpa pemberitahuan sebelumnya.
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">4. Informasi Pihak Ketiga & Akurasi Data</h2>
            <p>
                Tripin menampilkan data peta dari OpenStreetMap/Nominatim, prakiraan cuaca dari Open-Meteo, serta estimasi jarak garis lurus menggunakan formula Haversine. Seluruh informasi jarak, waktu tempuh, harga tiket, jam operasional, dan prakiraan cuaca bersifat <strong>referensi perencanaan</strong>. Anda disarankan selalu memverifikasi kondisi lapangan dan informasi resmi pengelola destinasi sebelum melakukan perjalanan.
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">5. Privasi & Perlindungan Data</h2>
            <p>
                Pengumpulan dan pengolahan data pribadi Anda—termasuk data profil dasar dari Google OAuth—diatur secara rinci dalam <a href="{{ route('legal.privacy') }}" class="font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">Kebijakan Privasi Tripin</a> yang merupakan bagian tidak terpisahkan dari Ketentuan Layanan ini.
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">6. Hak Kekayaan Intelektual</h2>
            <p>
                Desain antarmuka, logo, merek <strong>Tripin</strong>, dan kode sumber aplikasi merupakan milik pengelola Tripin dan dilindungi peraturan perundang-undangan yang berlaku. Konten ulasan yang Anda tulis tetap menjadi milik Anda, namun Anda memberikan lisensi non-eksklusif kepada Tripin untuk menampilkannya di dalam platform.
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">7. Batasan Tanggung Jawab</h2>
            <p>
                Layanan Tripin disediakan sebagaimana adanya (<em>as is</em>) dan sebagaimana tersedia (<em>as available</em>). Pengelola Tripin tidak bertanggung jawab atas kerugian langsung maupun tidak langsung yang timbul akibat gangguan jaringan, ketidaktersediaan API pihak ketiga (Google, OpenStreetMap, Open-Meteo), atau keputusan perjalanan yang dibuat berdasarkan informasi di dalam aplikasi.
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">8. Perubahan Ketentuan, Hukum yang Berlaku & Kontak</h2>
            <p>
                Kami dapat memperbarui Ketentuan Layanan ini dari waktu ke waktu. Dengan terus menggunakan Tripin setelah pembaruan dipublikasikan, Anda dianggap menyetujui perubahan tersebut. Ketentuan ini diatur dan ditafsirkan berdasarkan hukum yang berlaku di <strong>Republik Indonesia</strong>.
            </p>
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 space-y-1">
                <p class="font-bold text-slate-900 dark:text-white">Hubungi Kami</p>
                <p class="text-xs text-slate-600 dark:text-slate-300">Website: <a href="https://trippin.web.id" class="text-emerald-700 dark:text-emerald-400 font-semibold hover:underline">https://trippin.web.id</a></p>
                <p class="text-xs text-slate-600 dark:text-slate-300">Email: <a href="mailto:support@trippin.web.id" class="text-emerald-700 dark:text-emerald-400 font-semibold hover:underline">support@trippin.web.id</a></p>
            </div>
        </section>
    </article>
</div>
@endsection
