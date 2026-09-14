# Tripin — Travel Planner & Smart Itinerary Builder
**Proyek Kelompok D4 Rekayasa Perangkat Lunak**

[![Tests](https://img.shields.io/badge/tests-29%20passed-brightgreen.svg)](TEST_CASES.md)
[![Laravel](https://img.shields.io/badge/laravel-13.x-red.svg)](https://laravel.com)
[![PHP](https://img.shields.io/badge/php-8.3%2B-blue.svg)](https://www.php.net)
[![Tailwind](https://img.shields.io/badge/tailwind-v4-teal.svg)](https://tailwindcss.com)

Tripin adalah aplikasi web travel planner komprehensif yang dirancang untuk membantu wisatawan menjelajahi destinasi wisata di Indonesia, merancang rencana perjalanan (*itinerary*) multi-hari dengan estimasi jarak dan waktu tempuh geodesi, memeriksa kondisi cuaca real-time, serta memberikan ulasan dan menyimpan destinasi favorit.

---

## 🌟 Fitur Utama

1. **Landing Page Pra-Login**:
   - Hero banner dengan branding resmi Tripin (`logo.png`).
   - Statistik ringkas destinasi terverifikasi, jumlah wisatawan, rencana perjalanan, dan ulasan.
   - Showcase koleksi destinasi terpopuler beserta rating bintang dan kategori.
   - Call to action langsung untuk eksplorasi atau pendaftaran akun baru.
2. **Katalog & Pencarian Destinasi**:
   - Pencarian instan berdasarkan nama destinasi dan wilayah/kota (`?q=...`).
   - Filter cepat kategori: *Pantai, Gunung, Budaya & Sejarah, Kuliner, dan Lainnya*.
   - Kartu destinasi informatif: foto cover, badge kategori, lokasi, perkiraan tiket, jam buka, dan rating rata-rata.
3. **Detail Destinasi & Integrasi Terbuka (Tanpa API Key)**:
   - **Peta Interaktif Leaflet.js**: Menampilkan titik koordinat geografis dengan ubin peta OpenStreetMap dan penanda interaktif (lengkap dengan penanganan graceful fallback jika offline).
   - **Prakiraan Cuaca Open-Meteo**: Menampilkan temperatur real-time (°C), kelembapan, kecepatan angin, dan interpretasi cuaca (di-cache selama 30 menit).
4. **Smart Itinerary Builder Multi-Hari**:
   - Pembuatan rencana perjalanan dengan judul dan rentang tanggal.
   - Penambahan destinasi ke hari tertentu (Hari 1, Hari 2, dst.) disertai catatan khusus.
   - **Kalkulasi Geodesi Haversine**: Menghitung jarak garis lurus (km) dan estimasi waktu tempuh (menit) secara otomatis antardestinasi berurutan.
   - Pengaturan urutan kunjungan (*reorder* naik/turun) dan penghapusan perhentian.
   - Otorisasi ketat: hanya pemilik yang dapat mengakses atau memodifikasi rencana perjalanannya.
5. **Ulasan & Penilaian Bintang**:
   - Rating 1–5 bintang tervalidasi di sisi server melalui Form Request.
   - Rekalkulasi otomatis rata-rata skor rating setiap kali ulasan baru masuk atau diperbarui.
   - Mekanisme *1 ulasan per destinasi* per pengguna (otomatis update jika diulas kembali).
6. **Destinasi Favorit**:
   - Toggle simpan favorit secara responsif via AJAX.
   - Halaman khusus `/favorites` untuk melihat seluruh koleksi wisata yang disimpan.
7. **Panel Manajemen Administrator**:
   - Dashboard ringkas dengan metrik total destinasi, pengguna, dan ulasan.
   - CRUD lengkap destinasi dengan validasi gambar cover (JPG/PNG maks. 2MB) dan preset koordinat cepat.

---

## 🔒 Kepatuhan Keamanan (OWASP Dasar)

- **Password Hashing**: Semua kata sandi di-hash menggunakan algoritma Bcrypt (`Hash::make`).
- **Proteksi CSRF**: Token `@csrf` aktif pada seluruh formulir POST, PUT, dan DELETE.
- **Validasi Form Request Terisolasi**: Seluruh input divalidasi pada kelas Form Request terpisah (`StoreDestinationRequest`, `StoreReviewRequest`, dll.).
- **Pencegahan XSS**: Seluruh output Blade menggunakan escaping otomatis `{{ }}`.
- **Parameter Binding**: Seluruh kueri basis data menggunakan Eloquent ORM untuk mencegah SQL Injection.
- **Rate Limiting Login**: Dibatasi maksimal 5 percobaan per menit per IP (`throttle:login`).
- **Role-Based Authorization**: Pemisahan hak akses admin dan user menggunakan Middleware `EnsureUserIsAdmin` dan Policy.

---

## 🚀 Panduan Instalasi & Menjalankan Aplikasi

### 1. Prasyarat Sistem
- PHP 8.3 atau lebih baru
- Composer 2.x
- Node.js & npm
- Server Basis Data MySQL

### 2. Konfigurasi Awal
Basis data MySQL telah disiapkan dengan nama `tripin`. Konfigurasi koneksi pada file `.env`:

```env
APP_NAME=Tripin
APP_ENV=local
APP_KEY=base64:...
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tripin
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=false

WEATHER_BASE_URL=https://api.open-meteo.com/v1/forecast
MAP_TILE_URL=https://tile.openstreetmap.org/{z}/{x}/{y}.png
MAP_ATTRIBUTION="© OpenStreetMap contributors"
```

### 3. Migrasi & Seeding Data
Jalankan migrasi basis data dan seeder contoh data destinasi, ulasan, serta akun bawaan:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
```

### 4. Kompilasi Aset Frontend
```bash
npm install
npm run build
```

### 5. Jalankan Server Web
```bash
php artisan serve
```
Buka peramban (browser) di alamat: **`http://localhost:8000`**

---

## 🔑 Kredensial Akun Bawaan (Demo)

Pada halaman login `/login`, tersedia tombol *Quick Fill* untuk mempermudah pengujian:

| Peran | Alamat Email | Kata Sandi | Hak Akses |
|---|---|---|---|
| **Administrator** | `admin@tripin.test` | `password` | Akses penuh CRUD `/admin/destinations` & manajemen sistem |
| **Wisatawan** | `user@tripin.test` | `password` | Menyusun itinerary, memberi ulasan, menyimpan favorit |
| **Wisatawan 2** | `traveler@tripin.test` | `password` | Pengguna alternatif untuk simulasi interaksi ulasan |

---

## 🧪 Menjalankan Rangkaian Pengujian Otomatis

Seluruh pengujian unit dan feature dapat dijalankan menggunakan perintah:

```bash
php artisan test
```

Hasil pengujian mencakup 29 test case otomatis dengan tingkat kelulusan 100%:
- **Unit Tests**:
  - `MapsServiceTest` (Kalkulasi Haversine geodesi & estimasi waktu)
  - `WeatherServiceTest` (Mocking Open-Meteo & verifikasi cache 30 menit)
  - `ReviewValidationTest` (Validasi rentang nilai rating 1–5)
- **Feature Tests**:
  - `AuthTest` (Register, Login, Rate limiting, Logout)
  - `DestinationTest` (Katalog, Filter, Detail, Admin CRUD, Otorisasi 403)
  - `ItineraryTest` (Buat itinerary, Tambah item, Reorder, Proteksi kepemilikan)
  - `ReviewTest` (Submit review, Update skor rata-rata, Pembatasan ulasan ganda)
  - `FavoriteTest` (Toggle AJAX favorit & daftar koleksi)

Detail lembar pengujian lengkap tersedia pada dokumen **[TEST_CASES.md](TEST_CASES.md)**.
