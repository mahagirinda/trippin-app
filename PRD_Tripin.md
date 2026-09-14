# PRD: Tripin — Travel Planner
**Proyek Kelompok D4 Rekayasa Perangkat Lunak**

| Meta | Detail |
|---|---|
| Versi | 1.0 |
| Status | Siap dieksekusi |
| Stack | Laravel 13 (PHP 8.3+), Blade + Tailwind, MySQL |
| Tim | 7 orang, 1 semester |
| Mata kuliah terkait | Sistem Informasi Pariwisata, Keamanan Perangkat Lunak, Integrasi Sistem Informasi, Pengujian & Verifikasi Perangkat Lunak |

---

## 1. Ringkasan Produk

Tripin adalah aplikasi web travel planner yang membantu wisatawan menjelajahi destinasi wisata, menyusun rencana perjalanan (itinerary) multi-hari, dan membaca/menulis ulasan. Satu produk ini dirancang untuk sekaligus menjadi bukti penilaian empat mata kuliah — sehingga setiap fitur punya tujuan akademik ganda: fungsional (bermanfaat untuk user) dan edukatif (mendemonstrasikan konsep mata kuliah terkait).

## 2. Tujuan & Metrik Keberhasilan

- Aplikasi berjalan penuh (auth, CRUD destinasi, itinerary builder, review) tanpa error kritis.
- Minimal 2 integrasi eksternal berjalan (Leaflet.js + OpenStreetMap untuk peta, Open-Meteo untuk cuaca).
- Checklist keamanan OWASP dasar terpenuhi dan terdokumentasi.
- Minimal 70% fungsi inti memiliki unit/feature test yang lulus.
- Dokumen test case dan laporan UAT tersedia sebagai bukti mata kuliah pengujian.

## 3. Ruang Lingkup

### In Scope
- Autentikasi & role (admin, wisatawan)
- Katalog destinasi (CRUD oleh admin, browse oleh publik)
- Pencarian & filter destinasi
- Itinerary builder (multi-hari, drag/reorder)
- Review & rating destinasi
- Favorit destinasi
- Integrasi peta Leaflet.js + OpenStreetMap (lokasi & visualisasi peta)
- Integrasi Open-Meteo Weather API (cuaca destinasi)

### Out of Scope (tidak dikerjakan)
- Pembayaran/booking transaksi nyata
- Notifikasi real-time / push notification
- Aplikasi mobile native
- Multi-bahasa (UI Bahasa Indonesia saja)
- Chat antar pengguna

## 4. Target Pengguna

| Peran | Deskripsi | Kebutuhan utama |
|---|---|---|
| Wisatawan (user) | Pengguna publik yang cari destinasi & susun itinerary | Pencarian mudah, itinerary cepat dibuat |
| Admin | Pengelola konten destinasi | CRUD destinasi yang cepat dan aman |

## 5. Tech Stack

- **Backend**: Laravel 13 (PHP 8.3+)
- **Frontend**: Blade templates + Tailwind CSS (bukan SPA, supaya sederhana)
- **Database**: MySQL (produksi), SQLite diperbolehkan untuk development lokal
- **Authentication**: Laravel built-in authentication dengan controller + Blade view sederhana
- **Testing**: PHPUnit (bawaan Laravel) + Laravel Feature Test
- **Integrasi eksternal**:
  - Maps: Leaflet.js + OpenStreetMap tiles (gratis, tanpa API key; wajib menampilkan atribusi OpenStreetMap)
  - Weather: Open-Meteo Forecast API (gratis untuk penggunaan non-komersial, tanpa API key)
- **Version control**: Git + GitHub/GitLab

## 6. Arsitektur & Struktur Proyek

Pola: Laravel MVC standar + Service class untuk logika integrasi API (supaya controller tetap tipis dan gampang di-unit-test).

```
app/
  Http/
    Controllers/
      DestinationController.php
      ItineraryController.php
      ReviewController.php
      FavoriteController.php
      Admin/DestinationController.php
    Requests/
      StoreDestinationRequest.php
      StoreReviewRequest.php
      StoreItineraryRequest.php
    Middleware/
      EnsureUserIsAdmin.php
  Models/
    User.php
    Destination.php
    Itinerary.php
    ItineraryItem.php
    Review.php
    Favorite.php
  Services/
    MapsService.php       // hitung jarak Haversine & estimasi sederhana antar koordinat
    WeatherService.php     // request ke Open-Meteo API, dengan caching
  Policies/
    DestinationPolicy.php
routes/
  web.php
database/
  migrations/
  factories/
  seeders/
tests/
  Unit/
  Feature/
```

**Prinsip integrasi**: Leaflet.js berjalan di frontend dan memuat tile OpenStreetMap langsung di browser dengan atribusi yang sesuai. Request cuaca ke Open-Meteo dilakukan melalui `WeatherService` di server agar response dapat di-cache dan integrasi mudah diuji. Integrasi yang dipilih tidak membutuhkan API key.

## 7. Skema Database

### `users` (extend default Laravel)
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| name | string | |
| email | string, unique | |
| password | string | hashed (bcrypt) |
| role | enum('admin','user') | default 'user' |
| email_verified_at | timestamp, nullable | |
| timestamps | | |

### `destinations`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| name | string | |
| slug | string, unique | |
| category | enum('pantai','gunung','budaya','kuliner','lainnya') | |
| description | text | |
| location_name | string | nama lokasi/kota |
| latitude | decimal(10,7) | |
| longitude | decimal(10,7) | |
| price_estimate | integer, nullable | rupiah |
| opening_hours | string, nullable | |
| cover_image | string, nullable | path storage |
| created_by | bigint FK → users.id | |
| timestamps | | |

### `itineraries`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| user_id | bigint FK → users.id | |
| title | string | |
| start_date | date, nullable | |
| end_date | date, nullable | |
| timestamps | | |

### `itinerary_items`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| itinerary_id | bigint FK → itineraries.id | |
| destination_id | bigint FK → destinations.id | |
| day_number | integer | hari ke berapa (1, 2, 3...) |
| order_in_day | integer | urutan dalam hari itu |
| estimated_travel_minutes | integer, nullable | estimasi sederhana dari jarak antar koordinat (opsional) |
| notes | text, nullable | |
| timestamps | | |

### `reviews`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| user_id | bigint FK → users.id | |
| destination_id | bigint FK → destinations.id | |
| rating | tinyint | 1–5, validasi wajib |
| comment | text, nullable | |
| timestamps | | |

### `favorites`
| Kolom | Tipe | Keterangan |
|---|---|---|
| id | bigint PK | |
| user_id | bigint FK → users.id | |
| destination_id | bigint FK → destinations.id | |
| unique | | (user_id, destination_id) |

## 8. Spesifikasi Fitur (Functional Requirements)

### 8.1 Autentikasi & Manajemen Peran
**User story**: Sebagai wisatawan, saya ingin mendaftar dan login, supaya bisa menyimpan itinerary dan menulis review.

Acceptance criteria:
- [ ] Register dengan name, email, password (min 8 karakter, konfirmasi password)
- [ ] Login dengan email + password, gagal login menampilkan pesan generik (tidak bocorkan apakah email terdaftar)
- [ ] Rate limiting: maksimal 5 percobaan login per menit per IP (`throttle:login`)
- [ ] Role default saat register adalah `user`; akun `admin` dibuat lewat seeder, bukan lewat form publik
- [ ] Middleware `admin` menolak akses non-admin ke `/admin/*` dengan HTTP 403

### 8.2 Katalog Destinasi
**User story admin**: Sebagai admin, saya ingin mengelola data destinasi, supaya katalog selalu update.
**User story user**: Sebagai wisatawan, saya ingin mencari & melihat detail destinasi, supaya bisa merencanakan kunjungan.

Acceptance criteria:
- [ ] Admin bisa create/edit/delete destinasi lewat `/admin/destinations`
- [ ] Upload cover image divalidasi (mime: jpg/png, max 2MB)
- [ ] Halaman publik `/destinations` menampilkan daftar dengan pagination (12 per halaman)
- [ ] Filter by kategori dan pencarian by nama/lokasi (query string, contoh `?category=pantai&q=bali`)
- [ ] Halaman detail `/destinations/{slug}` menampilkan info lengkap + rata-rata rating + peta lokasi + cuaca terkini

### 8.3 Itinerary Builder
**User story**: Sebagai wisatawan, saya ingin menyusun rencana perjalanan multi-hari, supaya kunjungan saya terorganisir.

Acceptance criteria:
- [ ] User (login) bisa membuat itinerary baru dengan judul + tanggal opsional
- [ ] User bisa menambahkan destinasi ke hari tertentu dalam itinerary (AJAX, tanpa reload)
- [ ] User bisa mengubah urutan destinasi dalam satu hari (drag & drop atau tombol naik/turun)
- [ ] Sistem menghitung jarak antar destinasi berurutan menggunakan koordinat via `MapsService` (Haversine); estimasi waktu tempuh sederhana bersifat opsional dan bukan routing turn-by-turn
- [ ] User bisa menghapus destinasi dari itinerary
- [ ] Hanya pemilik itinerary yang bisa mengedit (authorization check di setiap endpoint)

### 8.4 Review & Rating
**User story**: Sebagai wisatawan, saya ingin memberi ulasan destinasi, supaya membantu wisatawan lain.

Acceptance criteria:
- [ ] Hanya user yang login bisa submit review
- [ ] Rating wajib 1–5 (validasi server-side, bukan hanya frontend)
- [ ] Komentar opsional, maksimal 1000 karakter, di-escape otomatis oleh Blade (`{{ }}`) untuk cegah XSS
- [ ] Satu user maksimal 1 review per destinasi (update jika submit ulang)
- [ ] Rata-rata rating destinasi dihitung otomatis dan ditampilkan di halaman detail & listing

### 8.5 Favorit
**User story**: Sebagai wisatawan, saya ingin menyimpan destinasi favorit, supaya mudah ditemukan lagi.

Acceptance criteria:
- [ ] Tombol toggle favorit (AJAX) di kartu/halaman detail destinasi
- [ ] Halaman `/favorites` menampilkan daftar favorit user yang login

### 8.6 Integrasi Leaflet Maps + OpenStreetMap
Acceptance criteria:
- [ ] `MapsService` menerima 2 koordinat dan menghitung jarak garis lurus dengan formula Haversine; estimasi waktu tempuh sederhana boleh ditambahkan bila dibutuhkan
- [ ] Peta ditampilkan di halaman detail destinasi menggunakan Leaflet.js + OpenStreetMap tiles berdasarkan latitude/longitude destinasi
- [ ] Jika tile peta gagal dimuat, tampilkan pesan fallback "Peta sementara tidak tersedia" — jangan crash halaman

### 8.7 Integrasi Open-Meteo Weather API
Acceptance criteria:
- [ ] `WeatherService` mengambil cuaca saat ini dari Open-Meteo berdasarkan latitude/longitude destinasi
- [ ] Response di-cache 30 menit (Laravel Cache) supaya tidak boros request ke API pihak ketiga
- [ ] Jika Open-Meteo gagal/timeout, tampilkan pesan fallback "Cuaca tidak tersedia" — jangan crash halaman

### 8.8 Admin Panel
Acceptance criteria:
- [ ] Dashboard admin sederhana: jumlah destinasi, jumlah user, jumlah review
- [ ] CRUD destinasi lengkap dengan validasi (`StoreDestinationRequest`)

## 9. Spesifikasi Rute

| Method | Route | Auth | Keterangan |
|---|---|---|---|
| GET | `/` | publik | Landing page |
| GET | `/destinations` | publik | List + filter/search |
| GET | `/destinations/{slug}` | publik | Detail destinasi |
| POST | `/destinations/{destination}/reviews` | user | Submit review |
| POST | `/destinations/{destination}/favorite` | user | Toggle favorit |
| GET | `/favorites` | user | Daftar favorit |
| GET/POST | `/itineraries` | user | List & create itinerary |
| GET | `/itineraries/{itinerary}` | user (owner) | Builder view |
| POST | `/itineraries/{itinerary}/items` | user (owner) | Tambah destinasi |
| PUT | `/itineraries/{itinerary}/items/{item}` | user (owner) | Update urutan/hari |
| DELETE | `/itineraries/{itinerary}/items/{item}` | user (owner) | Hapus item |
| GET/POST/PUT/DELETE | `/admin/destinations/*` | admin | CRUD destinasi |
| GET/POST | `/register`, `/login`, `/logout` | — | Autentikasi bawaan Laravel + Blade |

## 10. Persyaratan Keamanan (Wajib — Mata Kuliah Keamanan Perangkat Lunak)

- [ ] Password di-hash dengan `Hash::make()` (bcrypt), tidak pernah disimpan plaintext
- [ ] CSRF token (`@csrf`) di setiap form — middleware `VerifyCsrfToken` aktif (default Laravel)
- [ ] Semua input POST/PUT divalidasi lewat Form Request class, bukan validasi manual di controller
- [ ] Semua output ke Blade pakai `{{ }}` (auto-escape); `{!! !!}` dilarang untuk data dari user
- [ ] Semua query database lewat Eloquent/Query Builder (parameter binding) — tidak ada raw SQL string concatenation
- [ ] Rate limiting login (`throttle:login`, 5/menit)
- [ ] Role-based authorization via Policy (`DestinationPolicy`) + middleware `admin`
- [ ] Session: `SESSION_SECURE_COOKIE=true` di production, cookie httpOnly (default Laravel)
- [ ] Integrasi Leaflet/OpenStreetMap dan Open-Meteo tidak memakai API key. Jika di masa depan ada credential eksternal, simpan hanya di `.env` dan jangan pernah di-commit ke Git
- [ ] Validasi file upload (mime type whitelist, max size)
- [ ] Dokumentasikan hasil checklist ini sebagai lampiran laporan mata kuliah keamanan

## 11. Persyaratan Pengujian (Wajib — Mata Kuliah Pengujian & Verifikasi)

**Unit test minimal:**
- [ ] `MapsServiceTest` — hitung jarak Haversine dengan koordinat dummy
- [ ] `WeatherServiceTest` — mock response API, cek caching bekerja
- [ ] `ReviewValidationTest` — rating di luar 1–5 harus ditolak

**Feature test minimal:**
- [ ] Register & login (sukses & gagal)
- [ ] Admin bisa CRUD destinasi, user biasa ditolak (403)
- [ ] User bisa menambahkan destinasi ke itinerary
- [ ] Submit review tersimpan dan rata-rata rating ter-update

**Dokumen test case** (buat sebagai spreadsheet/tabel terpisah), kolom wajib:
`ID | Skenario | Langkah | Data Uji | Expected Result | Actual Result | Status (Pass/Fail)`

**UAT (User Acceptance Testing):**
- [ ] Rekrut 5–8 calon pengguna (teman/dosen)
- [ ] Skenario: cari destinasi → buat itinerary → tambah 3 destinasi → submit review
- [ ] Kumpulkan feedback (form/spreadsheet), catat bug yang ditemukan
- [ ] Buat laporan ringkas hasil UAT sebagai lampiran

## 12. Environment Variables

```
APP_NAME=Tripin
APP_ENV=local
APP_KEY=
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tripin
DB_USERNAME=
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=false   # true di production

WEATHER_BASE_URL=https://api.open-meteo.com/v1/forecast
MAP_TILE_URL=https://tile.openstreetmap.org/{z}/{x}/{y}.png
MAP_ATTRIBUTION="© OpenStreetMap contributors"
```

## 13. Rencana Eksekusi Bertahap

Kerjakan berurutan. Setiap fase harus lulus sebelum lanjut ke fase berikutnya.

**Fase 0 — Setup**
- [ ] `composer create-project laravel/laravel:^13.0 tripin`
- [ ] Install dependency frontend (`npm install`) dan siapkan Blade + Tailwind melalui Vite
- [ ] Setup `.env`, generate `APP_KEY`, konfigurasi database
- [ ] `php artisan migrate`
- [ ] Init Git repository, commit awal

**Fase 1 — Auth & Fondasi Keamanan**
- [ ] Implement register, login, dan logout menggunakan autentikasi bawaan Laravel + Blade view sederhana
- [ ] Migration: tambah kolom `role` ke tabel `users`
- [ ] Buat middleware `EnsureUserIsAdmin`, daftarkan sebagai alias `admin`
- [ ] Konfigurasi `throttle:login` pada route login
- [ ] Seeder: buat 1 akun admin default

**Fase 2 — Modul Destinasi**
- [ ] Migration + model `Destination`
- [ ] `Admin\DestinationController` (CRUD) + `DestinationPolicy`
- [ ] `StoreDestinationRequest` (validasi)
- [ ] View publik: listing dengan filter/search + halaman detail

**Fase 3 — Review & Favorit**
- [ ] Migration + model `Review`, `Favorite`
- [ ] `ReviewController` + `StoreReviewRequest`
- [ ] `FavoriteController` (toggle AJAX)
- [ ] Update halaman detail destinasi: tampilkan rata-rata rating & daftar review

**Fase 4 — Itinerary Builder**
- [ ] Migration + model `Itinerary`, `ItineraryItem`
- [ ] `ItineraryController` (CRUD itinerary + tambah/hapus/urutkan item)
- [ ] View builder (drag/reorder sederhana)

**Fase 5 — Integrasi API**
- [ ] Integrasi Leaflet.js + OpenStreetMap tiles pada halaman destinasi (tanpa API key, dengan atribusi)
- [ ] `MapsService` untuk perhitungan jarak Haversine antar koordinat
- [ ] `WeatherService` menggunakan Open-Meteo + caching 30 menit
- [ ] Tampilkan peta di halaman detail destinasi
- [ ] Tampilkan cuaca di halaman detail & itinerary builder
- [ ] Implementasikan fallback UI saat API gagal

**Fase 6 — Testing**
- [ ] Tulis semua unit test & feature test di bagian 11
- [ ] Jalankan `php artisan test`, pastikan semua lulus
- [ ] Buat dokumen test case manual (tabel)
- [ ] Jadwalkan & jalankan sesi UAT, dokumentasikan hasilnya

**Fase 7 — Polish & Dokumentasi**
- [ ] Review konsistensi UI (Tailwind, responsive dasar)
- [ ] Susun dokumen checklist keamanan (bagian 10) yang sudah diimplementasikan
- [ ] Tulis `README.md`: cara install, `.env` yang dibutuhkan, cara jalankan test

## 14. Definition of Done

Proyek dianggap selesai jika:
- [ ] Semua acceptance criteria di bagian 8 tercentang
- [ ] Semua item checklist keamanan di bagian 10 tercentang
- [ ] `php artisan test` lulus 100%
- [ ] Dokumen test case & laporan UAT tersedia
- [ ] README berisi instruksi setup yang bisa diikuti orang lain dari nol

## 15. Asumsi & Batasan

- Data destinasi diinput manual oleh admin (tidak ada scraping/import otomatis)
- Gambar disimpan di local storage (Laravel `storage/app/public`), bukan cloud storage
- Tidak ada fitur pembayaran/booking sungguhan — hanya perencanaan (planner)
- Weather menggunakan Open-Meteo free API untuk penggunaan non-komersial; caching 30 menit tetap digunakan agar request efisien
- Peta menggunakan Leaflet.js + OpenStreetMap tiles tanpa billing dan tanpa API key; wajib mengikuti kebijakan penggunaan tile serta menampilkan atribusi OpenStreetMap
