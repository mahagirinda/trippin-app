@extends('layouts.app')

@section('title', 'Kebijakan Privasi (Privacy Policy) — Tripin')

@section('content')
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-4 sm:py-14 space-y-4 sm:space-y-8">
    <!-- Header Banner -->
    <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-teal-950 to-emerald-950 text-white p-5 sm:p-10 shadow-xl border border-slate-800">
        <div class="absolute -top-24 -right-24 w-72 h-72 bg-emerald-500/20 rounded-full blur-3xl pointer-events-none"></div>
        <div class="relative z-10 space-y-3">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-emerald-300 text-xs font-bold uppercase tracking-wider">
                Dokumen Legal & Privasi
            </div>
            <h1 class="text-3xl sm:text-4xl font-black tracking-tight">Kebijakan Privasi (Privacy Policy)</h1>
            <p class="text-sm text-slate-300 leading-relaxed max-w-2xl">
                Kebijakan Privasi ini menjelaskan bagaimana <strong>Tripin</strong> (<span class="font-semibold text-white">https://trippin.web.id</span>) mengumpulkan, menggunakan, menyimpan, dan melindungi informasi pribadi Anda saat menggunakan layanan kami, termasuk fitur Masuk/Daftar dengan Google (Google OAuth 2.0).
            </p>
            <div class="flex flex-wrap items-center gap-4 pt-2 text-xs text-slate-300">
                <span>Berlaku efektif: <strong class="text-white">21 Desember 2026</strong></span>
                <span>•</span>
                <a href="{{ route('legal.terms') }}" class="text-emerald-300 hover:text-emerald-200 underline font-semibold">Lihat Ketentuan Layanan (Terms of Service)</a>
            </div>
        </div>
    </div>

    <!-- Main Document Card -->
    <article class="bg-white dark:bg-slate-800 rounded-3xl border border-slate-200/80 dark:border-slate-700 shadow-xs p-6 sm:p-10 space-y-8 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">1. Informasi yang Kami Kumpulkan</h2>
            <p>
                Saat Anda menggunakan aplikasi web <strong>Tripin</strong> di <code class="px-1.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-700 text-slate-800 dark:text-slate-100 text-xs font-semibold">trippin.web.id</code>, kami hanya mengumpulkan data yang diperlukan untuk menyediakan layanan perencanaan perjalanan:
            </p>
            <ul class="list-disc list-inside space-y-1.5 pl-1">
                <li><strong>Data Akun Langsung:</strong> Nama lengkap, alamat email, kata sandi terenkripsi (hash bcrypt), serta data profil opsional seperti foto avatar, nomor telepon, dan bio singkat.</li>
                <li><strong>Data dari Google Sign-In (Google OAuth 2.0):</strong> Apabila Anda memilih masuk atau mendaftar dengan Google, kami hanya meminta izin standar non-sensitif (<code class="px-1 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-xs">openid</code>, <code class="px-1 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-xs">email</code>, <code class="px-1 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-xs">profile</code>) untuk menerima:
                    <ul class="list-circle list-inside ml-5 mt-1 space-y-1 text-slate-600 dark:text-slate-300">
                        <li>ID unik akun Google (<code class="text-xs">sub</code>) untuk mengenali dan menautkan akun Anda secara aman;</li>
                        <li>Alamat email Google beserta status verifikasinya;</li>
                        <li>Nama tampilan akun Google Anda;</li>
                        <li>URL foto profil akun Google Anda.</li>
                    </ul>
                </li>
                <li><strong>Data Aktivitas Perjalanan:</strong> Rencana perjalanan (itinerary), daftar destinasi favorit, dan ulasan wisata yang Anda buat di Tripin.</li>
                <li><strong>Data Teknis & Keamanan:</strong> Alamat IP, informasi browser/perangkat (User-Agent), cookie sesi autentikasi, serta catatan aktivitas keamanan (audit log) seperti waktu login dan perubahan kata sandi.</li>
            </ul>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">2. Cara Kami Menggunakan Informasi Anda</h2>
            <p>Data yang dikumpulkan digunakan secara terbatas untuk:</p>
            <ul class="list-disc list-inside space-y-1.5 pl-1">
                <li>Membuat, memverifikasi, dan mengelola akun pengguna Anda di Tripin (baik pendaftaran reguler maupun melalui Google);</li>
                <li>Menampilkan identitas profil, foto avatar, itinerary, destinasi favorit, dan ulasan wisata Anda;</li>
                <li>Menjaga keamanan akun, termasuk proteksi brute-force, manajemen sesi aktif lintas perangkat, serta audit log keamanan;</li>
                <li>Menyediakan fitur peta interaktif dan prakiraan cuaca destinasi perjalanan.</li>
            </ul>
        </section>

        <section class="space-y-3 p-5 rounded-2xl bg-emerald-50/70 dark:bg-emerald-500/10 border border-emerald-200/80 dark:border-emerald-500/30">
            <h2 class="text-lg font-extrabold text-emerald-950 dark:text-emerald-200">3. Penggunaan Data Google (Google API Services User Data Policy)</h2>
            <p class="text-emerald-900 dark:text-emerald-200/90">
                Penggunaan dan pemindahan informasi yang diterima Tripin dari Google API mematuhi <a href="https://developers.google.com/terms/api-services-user-data-policy" target="_blank" rel="noopener noreferrer" class="font-bold underline hover:text-emerald-700 dark:hover:text-emerald-300">Google API Services User Data Policy</a>, termasuk persyaratan <strong>Limited Use</strong>:
            </p>
            <ul class="list-disc list-inside space-y-1.5 pl-1 text-emerald-900 dark:text-emerald-200/90">
                <li>Kami <strong>tidak pernah</strong> meminta akses ke Gmail, Google Drive, Google Calendar, kontak, atau data pribadi Google lainnya di luar profil dasar (<code class="text-xs">openid</code>, <code class="text-xs">email</code>, <code class="text-xs">profile</code>).</li>
                <li>Kami <strong>tidak menjual, menyewakan, atau membagikan</strong> data pengguna Google Anda kepada pengiklan, broker data, atau pihak ketiga untuk tujuan komersial maupun pelatihan model AI/ML.</li>
                <li>Token akses Google hanya digunakan sementara saat proses autentikasi berlangsung untuk memverifikasi identitas Anda dan tidak disimpan secara permanen di database kami.</li>
            </ul>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">4. Layanan Pihak Ketiga</h2>
            <p>Untuk menjalankan fitur aplikasi, Tripin berkomunikasi dengan layanan eksternal berikut:</p>
            <ul class="list-disc list-inside space-y-1.5 pl-1">
                <li><strong>Google OAuth 2.0 (Google LLC):</strong> Autentikasi masuk dan pendaftaran akun secara aman.</li>
                <li><strong>OpenStreetMap & Nominatim:</strong> Menampilkan peta interaktif dan pencarian koordinat lokasi wisata (hanya mengirim kata kunci pencarian lokasi, bukan data akun Anda).</li>
                <li><strong>Open-Meteo API:</strong> Mengambil prakiraan cuaca berdasarkan koordinat destinasi pada itinerary Anda (hanya mengirim lintang dan bujur lokasi destinasi).</li>
            </ul>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">5. Penyimpanan & Keamanan Data</h2>
            <p>
                Kami menerapkan langkah-langkah keamanan teknis untuk melindungi data Anda, meliputi enkripsi koneksi HTTPS/TLS, hashing kata sandi menggunakan algoritma Bcrypt, protokol OAuth 2.0 dengan PKCE (S256) dan validasi CSRF <code class="text-xs">state</code>, pembatasan percobaan login (rate limiting & account lockout), serta cookie sesi berbendera <code class="text-xs">HttpOnly</code> dan <code class="text-xs">SameSite=Lax</code>.
            </p>
            <p>
                Data akun Anda disimpan selama akun masih aktif. Data sesi login otomatis dibersihkan saat Anda keluar (logout), mencabut sesi dari halaman Profil, atau saat sesi kedaluwarsa.
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">6. Hak Pengguna & Penghapusan Data</h2>
            <p>Anda memiliki kendali penuh atas data pribadi Anda di Tripin:</p>
            <ul class="list-disc list-inside space-y-1.5 pl-1">
                <li><strong>Akses & Pembaruan:</strong> Anda dapat memperbarui nama, email, nomor telepon, bio, foto avatar, serta mengelola sesi perangkat aktif kapan saja melalui halaman <a href="{{ route('profile.show') }}" class="font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">Profil & Keamanan</a>.</li>
                <li><strong>Cabut Akses Google:</strong> Anda dapat mencabut izin koneksi Tripin kapan saja melalui pengaturan akun Google Anda di <a href="https://myaccount.google.com/permissions" target="_blank" rel="noopener noreferrer" class="font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">myaccount.google.com/permissions</a>.</li>
                <li><strong>Permintaan Penghapusan Akun & Data:</strong> Untuk menghapus akun beserta seluruh data terkait secara permanen, kirimkan permintaan melalui email ke <a href="mailto:support@trippin.web.id" class="font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">support@trippin.web.id</a> menggunakan alamat email terdaftar Anda. Permintaan akan diproses maksimal dalam 7 hari kerja.</li>
            </ul>
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-extrabold text-slate-900 dark:text-white">7. Perubahan Kebijakan Privasi & Kontak</h2>
            <p>
                Kami dapat memperbarui Kebijakan Privasi ini sewaktu-waktu untuk menyesuaikan dengan perkembangan fitur atau ketentuan hukum yang berlaku. Tanggal pembaruan terakhir akan selalu ditampilkan di bagian atas halaman ini.
            </p>
            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 space-y-1">
                <p class="font-bold text-slate-900 dark:text-white">Kontak Pengelola Tripin</p>
                <p class="text-xs text-slate-600 dark:text-slate-300">Website: <a href="https://trippin.web.id" class="text-emerald-700 dark:text-emerald-400 font-semibold hover:underline">https://trippin.web.id</a></p>
                <p class="text-xs text-slate-600 dark:text-slate-300">Email Privasi & Dukungan: <a href="mailto:support@trippin.web.id" class="text-emerald-700 dark:text-emerald-400 font-semibold hover:underline">support@trippin.web.id</a></p>
            </div>
        </section>
    </article>
</div>
@endsection
