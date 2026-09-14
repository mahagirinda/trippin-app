<p align="center">
  <img src="public/images/logo.png" alt="Tripin Logo" width="170">
</p>

<h1 align="center">Tripin — Smart Travel Planner & Panduan Wisata Nusantara</h1>

<p align="center">
  <strong>Platform web komprehensif untuk eksplorasi destinasi wisata nusantara dan perancangan rencana liburan (itinerary) multi-hari cerdas dengan kalkulasi jarak geodesi otomatis serta prakiraan cuaca real-time.</strong>
</p>

<p align="center">
  <em>Proyek Aplikasi Terpadu — Program Studi D4 Rekayasa Perangkat Lunak</em>
</p>

<p align="center">
  <a href="TEST_CASES.md"><img src="https://img.shields.io/badge/Tests-29%20Passed-brightgreen?style=for-the-badge&logo=checkmarx&logoColor=white" alt="Tests"></a>
  <img src="https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 13">
  <img src="https://img.shields.io/badge/PHP-8.3%20%7C%208.5-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Tailwind_CSS-v4.0-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white" alt="Tailwind CSS v4">
  <img src="https://img.shields.io/badge/Vite-8.x-646CFF?style=for-the-badge&logo=vite&logoColor=white" alt="Vite 8">
  <img src="https://img.shields.io/badge/Maps-Leaflet%20%26%20OSM-199900?style=for-the-badge&logo=leaflet&logoColor=white" alt="Leaflet OSM">
  <img src="https://img.shields.io/badge/Weather-Open--Meteo-0075FF?style=for-the-badge" alt="Open Meteo API">
  <img src="https://img.shields.io/badge/License-MIT-green?style=for-the-badge" alt="License MIT">
</p>

---

## 📌 Tentang Tripin

**Tripin** adalah aplikasi web travel planner komprehensif yang dirancang untuk memudahkan wisatawan merencanakan liburan secara efisien, terstruktur, dan menyenangkan di seluruh nusantara. 

Aplikasi ini dikembangkan sebagai karya terpadu yang mendemonstrasikan implementasi nyata dari empat pilar kompetensi akademik:
1. **Sistem Informasi Pariwisata**: Penyajian direktori wisata informatif, kategorisasi destinasi, integrasi peta geografis interaktif, ulasan komunitas, dan sistem penanda favorit.
2. **Integrasi Sistem Informasi**: Penggunaan layanan berbasis API eksternal (*third-party services*) terbuka tanpa dependensi API key berbayar, yaitu **Leaflet.js + OpenStreetMap Tiles** untuk pemetaan dan **Open-Meteo Forecast API** untuk kondisi cuaca lokal secara real-time dengan sistem *graceful fallback*.
3. **Keamanan Perangkat Lunak**: Pemenuhan standar keamanan berbasis OWASP Top 10 (proteksi CSRF, sanitasi output XSS, parameter binding SQL Injection, password hashing Bcrypt, login rate limiting, dan role-based authorization).
4. **Pengujian & Verifikasi Perangkat Lunak**: Kualitas aplikasi terverifikasi dengan pengujian otomatis *Feature* dan *Unit Tests* melalui PHPUnit (100% kelulusan, 29 skenario uji) serta dokumen matriks UAT lengkap pada [TEST_CASES.md](TEST_CASES.md).

---

## ✨ Fitur-Fitur Utama

### 1. 🏖️ Katalog & Pencarian Destinasi Cerdas
- **Pencarian Kata Kunci**: Telusuri destinasi berdasarkan nama tempat, nama kota/kabupaten, maupun deskripsi (`?q=...`).
- **Filter Kategori Cepat**: Filter destinasi berdasarkan kategori *Pantai, Gunung, Budaya & Sejarah, Kuliner, dan Lainnya*.
- **Informasi Lengkap & Transparan**: Rincian harga estimasi tiket/wisata, jam operasional harian, lokasi administratif, serta koordinat lintang (*latitude*) dan bujur (*longitude*).

### 2. 🗺️ Peta Interaktif (Leaflet.js & OpenStreetMap)
- Menggunakan pustaka *open-source* Leaflet.js yang disematkan langsung di halaman detail destinasi.
- Menampilkan penanda (*pin marker*) lokasi wisata presisi dengan kartu *popup* informasi.
- Dilengkapi mekanisme penanganan kesalahan visual (*graceful fallback*) jika sambungan internet pengguna lambat atau terputus.

### 3. 🌤️ Prakiraan Cuaca Real-Time (Open-Meteo API)
- Mengambil data meteorologi secara akurat berdasarkan koordinat geografis tempat wisata.
- Menampilkan **suhu (°C), kelembapan relatif (%), kecepatan angin (km/jam)**, serta interpretasi cuaca bersahabat (Cerah, Berawan, Gerimis, Hujan Lebat, dsb.).
- **Smart Caching (30 Menit)**: Mencegah banjir *request* jaringan ke server penyedia cuaca dan mempercepat respon halaman.

### 4. 📅 Smart Multi-Day Itinerary Planner
- **Rencana Perjalanan Multi-Hari**: Buat jadwal liburan dengan menentukan judul agenda dan rentang tanggal kunjungan (*start date* sampai *end date*).
- **Pengelompokan Agenda Per Hari**: Tambahkan destinasi wisata ke hari spesifik (Hari 1, Hari 2, dst.).
- **Kalkulasi Geodesi Haversine (`MapsService`)**: Menghitung jarak garis lurus (*geodesic distance*) antar destinasi berturut-turut pada hari yang sama secara otomatis dan matematis.
- **Estimasi Waktu Tempuh**: Memperkirakan durasi menit perjalanan antardestinasi berdasarkan kecepatan rata-rata perjalanan darat.
- **Pengaturan Urutan Destinasi (Reordering)**: Fitur naikkan (▲) dan turunkan (▼) perhentian untuk merapikan alur rute perjalanan secara fleksibel.
- **Catatan Pribadi**: Ruang catatan kegiatan per titik singgah (misal: rekomendasi menu makan siang, jadwal sewa kapal, atau pakaian yang disarankan).

### 5. ⭐ Ulasan & Rating Komunitas
- Wisatawan terdaftar dapat memberikan nilai rating bintang 1–5 serta pengalaman kunjungan mereka.
- Rekalkulasi dinamis rata-rata rating destinasi secara langsung.
- Kebijakan *1 ulasan per pengguna per destinasi*: Pengguna yang telah mengulas dapat memperbarui penilaiannya sewaktu-waktu tanpa terjadi duplikasi data ulasan.

### 6. ❤️ Koleksi Destinasi Favorit
- Simpan destinasi favorit hanya dengan satu klik tombol hati (didukung interaksi AJAX cepat tanpa *reload* halaman penuh).
- Halaman khusus `/favorites` untuk mengakses daftar destinasi yang disimpan.

### 7. 🛡️ Panel Manajemen Administrator & RBAC
- **Role Administrator (`admin`)**:
  - Dashboard statistik metrik utama (Total Destinasi, Total Pengguna, dan Total Ulasan).
  - Manajemen penuh (CRUD) data destinasi: Tambah destinasi baru, unggah foto sampul lokal (*storage link*) atau input URL gambar eksternal, sunting koordinat & data, serta hapus destinasi.
- **Role Wisatawan (`user`)**:
  - Menyusun dan mengelola rencana liburan pribadi, memberi ulasan, dan mengelola koleksi favorit.
- **Role Pengunjung (`guest`)**:
  - Eksplorasi katalog destinasi, membaca ulasan, melihat peta dan cuaca, serta akses pendaftaran akun baru.

---

## 🔒 Penerapan Keamanan Perangkat Lunak (OWASP Standard)

Aplikasi dibangun dengan memperhatikan prinsip keamanan berlapis:
- **Password Hashing**: Semua kata sandi diamankan menggunakan algoritma Bcrypt (`Hash::make`) dengan salt dinamis.
- **Proteksi CSRF (Cross-Site Request Forgery)**: Token `@csrf` aktif pada seluruh formulir mutasi data (`POST`, `PUT`, `DELETE`), termasuk proteksi header AJAX `X-CSRF-TOKEN`.
- **Pencegahan SQL Injection**: Seluruh operasi database memanfaatkan *Parameter Binding* dan Eloquent ORM.
- **Mitigasi XSS (Cross-Site Scripting)**: Blade escaping otomatis `{{ }}` pada seluruh input teks pengguna.
- **Validasi Server-Side Terisolasi**: Validasi input formulir menggunakan kelas Form Request khusus (`StoreDestinationRequest`, `StoreReviewRequest`, `StoreItineraryRequest`).
- **Rate Limiting Login**: Proteksi *brute-force login* maksimal 5 percobaan per menit per alamat IP (`throttle:login`).
- **Otorisasi Ketat (Policy & Middleware)**: Pengguna hanya berhak melihat, mengedit, atau menghapus itinerary milik sendiri (`authorizeOwner`). Akses admin diproteksi middleware `EnsureUserIsAdmin`.

---

## 🛠️ Arsitektur & Teknologi

| Lapisan | Komponen | Detail Teknologi |
| :--- | :--- | :--- |
| **Backend** | Framework & Bahasa | **Laravel 13.x** dengan **PHP ^8.3 / 8.5** |
| **Pola Arsitektur** | Model-View-Controller + Services | Service Layer terisolasi (`MapsService`, `WeatherService`) untuk efisiensi logika bisnis & kemudahan unit testing |
| **Frontend** | UI & Styling | **Laravel Blade**, **Tailwind CSS v4** (`@tailwindcss/vite`), Font **Plus Jakarta Sans** |
| **Asset Bundler** | Build Tool | **Vite 8.x** |
| **Database** | Relational Database | **SQLite** *(default development)* & **MySQL** *(production-ready)* |
| **Peta & Geospasial** | Interactive Maps | **Leaflet.js 1.9.4** + Tile Server **OpenStreetMap** |
| **Layanan Cuaca** | Weather Forecast | **Open-Meteo REST API** (dengan Laravel HTTP Client & 30-menit Cache) |
| **Testing** | Automasi Pengujian | **PHPUnit 12.x** (29 Tests: 9 Unit + 20 Feature Tests) |
| **Linting & Code Style**| Formatter | **Laravel Pint** (PSR-12 Standard) |

---

## 📋 Prasyarat Sistem

Pastikan komputer pengembang telah memiliki perangkat lunak berikut:

- **PHP** >= 8.3 *(Disarankan PHP 8.4 atau 8.5)*
  - Ekstensi yang wajib aktif: `pdo_sqlite` (atau `pdo_mysql`), `curl`, `mbstring`, `fileinfo`, `openssl`, `tokenizer`, `xml`
- **Composer** >= 2.5
- **Node.js** >= 18.x & **NPM** >= 9.x
- **Git**

---

## 🚀 Panduan Instalasi & Menjalankan Aplikasi

### Metode A: Setup Cepat (Rekomendasi)

Jika menggunakan shell dengan Composer dan NPM yang sudah siap:

```bash
# 1. Kloning repository
git clone https://github.com/username/trippin-app.git
cd trippin-app

# 2. Jalankan setup terpadu (instal dependencies, buat .env, generate key, migrasi database, & build aset)
composer run setup

# 3. Jalankan server Laravel dan Vite secara bersamaan
composer run dev
```

---

### Metode B: Panduan Manual (Langkah Demi Langkah)

#### 1. Kloning Repository
```bash
git clone https://github.com/username/trippin-app.git
cd trippin-app
```

#### 2. Instal Dependensi Backend & Frontend
```bash
composer install
npm install
```

#### 3. Siapkan Environment File
Salin file `.env.example` menjadi `.env`, lalu buat kunci enkripsi aplikasi:
```bash
cp .env.example .env
php artisan key:generate
```

#### 4. Konfigurasi Basis Data & Storage Symlink
Secara *default*, aplikasi dikonfigurasi menggunakan **SQLite** (praktis tanpa perlu setup server database tambahan):
```bash
# Buat file basis data SQLite
touch database/database.sqlite

# Buat symbolic link folder storage untuk publikasi foto destinasi
php artisan storage:link

# Jalankan migrasi tabel dan seeder data awal
php artisan migrate --seed
```

> **Opsional (Menggunakan MySQL)**: Jika ingin beralih ke MySQL, ubah variabel berikut pada file `.env`:
> ```env
> DB_CONNECTION=mysql
> DB_HOST=127.0.0.1
> DB_PORT=3306
> DB_DATABASE=tripin
> DB_USERNAME=root
> DB_PASSWORD=
> ```
> Buat database `tripin` di MySQL Anda, lalu jalankan `php artisan migrate:fresh --seed`.

#### 5. Kompilasi Aset Frontend
```bash
# Mode development (live reload)
npm run dev

# Atau mode produksi
npm run build
```

#### 6. Jalankan Server Web
Buka terminal dan jalankan:
```bash
php artisan serve
```
Akses aplikasi melalui peramban: **`http://127.0.0.1:8000`**

---

## 🔑 Akun Demo Pengujian (Default Seeders)

Halaman login `/login` telah dilengkapi tombol **Quick Fill** untuk mempercepat proses pengujian berbagai peran pengguna:

| Peran (Role) | Alamat Email | Kata Sandi | Hak Akses Utama |
| :--- | :--- | :--- | :--- |
| **Administrator** | `admin@tripin.test` | `password` | Akses penuh dashboard `/admin/destinations`, kelola CRUD destinasi, dan pantau statistik. |
| **Wisatawan 1** | `user@tripin.test` | `password` | Membuat dan mengelola itinerary, menulis ulasan bintang, menandai favorit. |
| **Wisatawan 2** | `traveler@tripin.test` | `password` | Akun pengguna alternatif untuk simulasi interaksi komunitas & ulasan ganda. |

---

## ⚙️ Variabel Lingkungan Khusus (`.env`)

Pengaturan integrasi eksternal didefinisikan pada `config/tripin.php` dan dapat disesuaikan di `.env`:

```env
# Endpoint API Cuaca Open-Meteo
WEATHER_BASE_URL="https://api.open-meteo.com/v1/forecast"

# URL Tile Server Peta Leaflet (Default: OpenStreetMap)
MAP_TILE_URL="https://tile.openstreetmap.org/{z}/{x}/{y}.png"

# Atribusi Hak Cipta Peta
MAP_ATTRIBUTION="© OpenStreetMap contributors"
```

---

## 🧪 Pengujian Otomatis (Automated Testing)

Aplikasi memiliki **29 test case otomatis** dengan **tingkat kelulusan 100% (106 assertions)**:

```bash
# Menjalankan seluruh rangkaian tes otomatis
php artisan test

# Atau menggunakan perintah pintas composer
composer run test
```

### Ringkasan Cakupan Tes:
- **Unit Tests (9 Pengujian)**:
  - `MapsServiceTest`: Akurasi kalkulasi jarak Haversine, nilai 0 pada titik koordinat identik, dan estimasi menit tempuh.
  - `WeatherServiceTest`: Mocking respon sukses Open-Meteo, verifikasi caching 30 menit, penanganan aman saat koneksi API terputus.
  - `ReviewValidationTest`: Pengujian nilai batas rating (1–5 bintang lolos, 0 dan 6 ditolak, tipe non-integer ditolak).
- **Feature Tests (20 Pengujian)**:
  - `AuthTest`: Registrasi role user, validasi password kuat, login sukses & proteksi pesan gagal, rate limiting login 5x, dan logout.
  - `DestinationTest`: Akses publik katalog, pencarian keyword, filter kategori, tampilan peta Leaflet & widget cuaca, proteksi 403 bagi non-admin, dan operasi CRUD destinasi oleh admin.
  - `ItineraryTest`: Pembuatan agenda, penambahan item destinasi per hari, kalkulasi rute otomatis, reorder urutan naik/turun, dan proteksi otorisasi kepemilikan.
  - `ReviewTest`: Pengiriman ulasan, pembaruan rating rata-rata destinasi, dan kebijakan 1 ulasan unik per user.
  - `FavoriteTest`: Toggle AJAX favorit dan tampilan pada halaman koleksi favorit.

> 📄 **Dokumentasi Lengkap UAT & Test Case**: Silakan periksa file [TEST_CASES.md](TEST_CASES.md) untuk tabel matriks pengujian dan hasil aktual.

---

## 🎨 Standar Kerapian Kode (Laravel Pint)

Aplikasi mengikuti standar gaya penulisan PHP PSR-12:

```bash
# Periksa dan rapikan kode secara otomatis
vendor/bin/pint
```

---

## 📂 Struktur Direktori Utama

```text
trippin-app/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   └── DestinationController.php   # CRUD destinasi panel admin
│   │   │   ├── AuthController.php              # Login, register, logout & rate limiting
│   │   │   ├── DestinationController.php       # Katalog & detail wisata publik
│   │   │   ├── FavoriteController.php          # Bookmark/favorit destinasi (AJAX)
│   │   │   ├── HomeController.php              # Landing page publik
│   │   │   ├── ItineraryController.php         # Manajemen itinerary multi-hari & reorder
│   │   │   └── ReviewController.php            # Submit rating & ulasan destinasi
│   │   ├── Middleware/
│   │   │   └── EnsureUserIsAdmin.php           # Pembatasan hak akses role admin
│   │   └── Requests/                           # Form Requests validasi terisolasi
│   ├── Models/
│   │   ├── Destination.php                     # Entity destinasi wisata
│   │   ├── Favorite.php                        # Relasi user-destinasi favorit
│   │   ├── Itinerary.php                       # Entity rencana perjalanan
│   │   ├── ItineraryItem.php                   # Item kunjungan harian & estimasi waktu tempuh
│   │   ├── Review.php                          # Entity ulasan & skor rating
│   │   └── User.php                            # Entity pengguna & helper verifikasi peran
│   └── Services/
│       ├── MapsService.php                     # Logika geodesi Haversine & estimasi waktu tempuh
│       └── WeatherService.php                  # Integrasi API Open-Meteo, caching & fallback
├── config/
│   └── tripin.php                              # Konfigurasi endpoint cuaca & tile peta
├── database/
│   ├── factories/                              # Factory data acak untuk pengujian
│   ├── migrations/                             # Skema tabel database relasional
│   └── seeders/
│       └── DatabaseSeeder.php                  # Data awal destinasi nusantara & akun pengujian
├── resources/
│   ├── css/app.css                             # Tailwind CSS v4 styling
│   ├── js/app.js                               # JavaScript entrypoint & Leaflet helpers
│   └── views/
│       ├── admin/destinations/                 # Tampilan dashboard & form CRUD admin
│       ├── auth/                               # Tampilan login & registrasi
│       ├── destinations/                       # Tampilan katalog & detail destinasi
│       ├── favorites/                          # Tampilan koleksi favorit
│       ├── itineraries/                        # Tampilan daftar & builder itinerary
│       ├── layouts/app.blade.php               # Layout dasar, navbar, & modal
│       └── landing.blade.php                   # Halaman beranda (landing page)
├── routes/
│   └── web.php                                 # Definisi seluruh rute aplikasi
├── tests/
│   ├── Feature/                                # Feature tests (Auth, Destination, Itinerary, dll.)
│   └── Unit/                                   # Unit tests (Haversine, Weather Cache, Review)
├── PRD_Tripin.md                               # Product Requirement Document
├── TEST_CASES.md                               # Matriks Test Case & Hasil Pengujian UAT
├── composer.json                               # Konfigurasi dependensi PHP & shortcut skrip
├── package.json                                # Konfigurasi dependensi Node.js & Vite
└── README.md                                   # Dokumentasi utama proyek
```

---

## 📄 Dokumen Terkait

- 📑 **[PRD_Tripin.md](PRD_Tripin.md)**: Dokumen spesifikasi kebutuhan produk (*Product Requirement Document*).
- 🧪 **[TEST_CASES.md](TEST_CASES.md)**: Matriks pengujian terstruktur, skenario uji, dan bukti hasil eksekusi pengujian otomatis.

---

## 📜 Lisensi

Aplikasi ini didistribusikan di bawah lisensi [MIT](LICENSE). Terbuka untuk digunakan, dipelajari, dan dikembangkan lebih lanjut.

---

<p align="center">
  Dibuat dengan dedikasi untuk memajukan pariwisata nusantara bersama <strong>Tripin</strong> 🇮🇩
</p>
