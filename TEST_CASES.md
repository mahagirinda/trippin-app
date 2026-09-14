# Dokumen Test Case & Laporan UAT — Tripin Travel Planner
**Proyek Kelompok D4 Rekayasa Perangkat Lunak**

Tabel test case dan verifikasi pengujian sesuai persyaratan Bagian 11 & 14 pada `PRD_Tripin.md`.

---

## 1. Tabel Test Case Terstruktur

| ID | Skenario | Langkah Pengujian | Data Uji | Expected Result | Actual Result | Status |
|---|---|---|---|---|---|---|
| **TC-AUTH-01** | Registrasi pengguna baru | 1. Buka `/register`<br>2. Masukkan nama, email valid, password min 8 karakter dan konfirmasi | Name: `Budi`, Email: `budi@tripin.test`, Pass: `password123` | Akun baru dibuat dengan role `user`, otomatis login, dan diarahkan ke `/destinations` | Akun dibuat dengan role `user`, redirect 302 ke `/destinations` | **PASS** |
| **TC-AUTH-02** | Validasi registrasi password lemah | 1. Buka `/register`<br>2. Masukkan password < 8 karakter atau konfirmasi tidak cocok | Pass: `abc`, Konfirmasi: `xyz` | Form ditolak dengan pesan error validasi password | Validasi gagal, error ditampilkan pada input password | **PASS** |
| **TC-AUTH-03** | Login pengguna sukses | 1. Buka `/login`<br>2. Masukkan email & password yang valid | Email: `user@tripin.test`, Pass: `password` | Login sukses, session dibuat, redirect ke katalog | Berhasil login, dialihkan ke `/destinations` | **PASS** |
| **TC-AUTH-04** | Login gagal & proteksi informasi | 1. Buka `/login`<br>2. Masukkan email atau password salah | Email: `acak@email.com`, Pass: `salah` | Menampilkan pesan generik tanpa membocorkan apakah email terdaftar | Menampilkan: *"Email atau password yang Anda masukkan salah."* | **PASS** |
| **TC-AUTH-05** | Rate limiting login (`throttle:login`) | 1. Coba login dengan password salah sebanyak 5 kali berturut-turut | Email: `attack@tripin.test` (5x berturut-turut) | Percobaan ke-6 diblokir dengan pesan throttling & hitungan detik | Percobaan ke-6 ditolak: *"Terlalu banyak percobaan login..."* | **PASS** |
| **TC-AUTH-06** | Logout pengguna | 1. Klik tombol "Keluar" di navbar | Sesi aktif pengguna | Sesi dinonaktifkan, token diregenerasi, redirect ke `/` | Berhasil keluar, status guest, redirect ke home | **PASS** |
| **TC-DEST-01** | Akses katalog publik & pagination | 1. Buka `/destinations` tanpa login | Request GET publik | Menampilkan grid kartu wisata dengan pagination 12 item | Kartu destinasi tampil lengkap dengan gambar, rating, harga | **PASS** |
| **TC-DEST-02** | Filter destinasi berdasarkan kategori | 1. Klik pill filter kategori "pantai" | URL query `?category=pantai` | Hanya menampilkan destinasi berkategori pantai | Menampilkan Pantai Kuta & Tanjung Tinggi, destinasi gunung tersembunyi | **PASS** |
| **TC-DEST-03** | Pencarian destinasi (keyword) | 1. Masukkan kata kunci pencarian pada search bar | Keyword: `Bromo` | Menampilkan destinasi yang mengandung nama/lokasi Bromo | Menampilkan Gunung Bromo | **PASS** |
| **TC-DEST-04** | Detail destinasi dengan Leaflet Map | 1. Klik destinasi "Pantai Kuta Bali"<br>2. Periksa container peta Leaflet | Slug: `pantai-kuta-bali` | Peta Leaflet termuat dengan koordinat (-8.7185, 115.1686) dan marker | Peta OpenStreetMap ter-render interaktif dengan pin popup | **PASS** |
| **TC-DEST-05** | Integrasi Cuaca Open-Meteo & Fallback | 1. Buka halaman detail destinasi<br>2. Periksa widget cuaca | Latitude: -8.7185, Longitude: 115.1686 | Menampilkan temperatur, status cuaca, dan keterangan cache 30 menit | Cuaca tampil real-time; fallback aman tanpa crash jika offline | **PASS** |
| **TC-ADM-01** | Hak akses panel admin | 1. Login sebagai user biasa<br>2. Coba akses `/admin/destinations` | User role: `user` | Ditolak dengan HTTP 403 Forbidden | Ditolak dengan pesan: *"Akses terbatas untuk administrator."* (403) | **PASS** |
| **TC-ADM-02** | Admin Tambah Destinasi (Create) | 1. Login admin<br>2. Buka form `/admin/destinations/create`<br>3. Submit data lengkap & foto cover | File JPG < 2MB, form valid | Data tersimpan di database, foto masuk ke `storage/app/public/destinations` | Destinasi tersimpan dan muncul di daftar katalog publik | **PASS** |
| **TC-ADM-03** | Admin Update & Delete Destinasi | 1. Buka edit destinasi<br>2. Ubah data dan simpan<br>3. Klik tombol hapus | Slug destinasi sasaran | Data terupdate di database; saat dihapus, data & file foto terhapus | Data terupdate dan terhapus tuntas dari database & storage | **PASS** |
| **TC-ITN-01** | Buat Itinerary Baru | 1. Login sebagai wisatawan<br>2. Klik "+ Buat Itinerary Baru"<br>3. Masukkan judul & rentang tanggal | Judul: *"Liburan Eksotis Bali"* | Itinerary tersimpan dan otomatis diarahkan ke view builder | Itinerary terbuat di database dan membuka halaman builder | **PASS** |
| **TC-ITN-02** | Tambah Destinasi ke Hari Itinerary | 1. Di builder, klik "Tambah Destinasi"<br>2. Pilih destinasi dan nomor hari | Destinasi: Kuta (Day 1), Kintamani (Day 1) | Destinasi terdaftar di daftar hari yang dipilih | Item tersimpan dan langsung muncul di susunan hari | **PASS** |
| **TC-ITN-03** | Kalkulasi Jarak Geodesi Haversine | 1. Tambahkan 2 destinasi berurutan pada satu hari | Titik 1: Kuta (-8.7185, 115.1686)<br>Titik 2: Kintamani (-8.2435, 115.3341) | Sistem menghitung jarak Haversine (~52-55 km) dan estimasi menit tempuh | Banner rute otomatis menampilkan jarak km & estimasi menit tempuh | **PASS** |
| **TC-ITN-04** | Ubah Urutan Destinasi (Reorder) | 1. Klik tombol panah atas (▲) atau bawah (▼) pada kartu destinasi | Direction: `up` / `down` | Urutan `order_in_day` bertukar antar kedua item | Urutan nomor urut 1 dan 2 berhasil bertukar tempat secara dinamis | **PASS** |
| **TC-ITN-05** | Proteksi Otorisasi Itinerary | 1. User B mencoba membuka URL `/itineraries/{id_milik_UserA}` | ID Itinerary milik orang lain | Ditolak dengan HTTP 403 Forbidden | Akses ditolak 403: *"Anda tidak memiliki akses ke rencana..."* | **PASS** |
| **TC-REV-01** | Submit Ulasan & Rating Bintang | 1. Login sebagai wisatawan<br>2. Buka detail destinasi<br>3. Pilih rating 5 bintang dan kirim ulasan | Rating: 5, Komentar: *"Pemandangan luar biasa!"* | Ulasan tersimpan, rating rata-rata destinasi ter-update | Ulasan muncul di daftar ulasan dan rata-rata rating ter-recalculasi | **PASS** |
| **TC-REV-02** | Validasi Rating Server-Side | 1. Submit rating di luar 1-5 (misal 0 atau 6) | Rating: 6 / Rating: 0 | Form ditolak oleh validasi server-side | Validasi gagal, error dikembalikan: *"Rating harus bernilai 1-5"* | **PASS** |
| **TC-REV-03** | Pembatasan 1 Ulasan per User | 1. Kirim ulasan kedua pada destinasi yang sama | Rating baru: 4 | Ulasan lama diperbarui (update), tidak menambah baris baru | Database tetap memiliki 1 ulasan unik per user-destination | **PASS** |
| **TC-FAV-01** | Toggle Favorit Destinasi (AJAX) | 1. Klik ikon hati pada kartu/detail destinasi | Destinasi terpilih | Status favorit menjadi aktif (merah) tanpa refresh halaman | AJAX mengembalikan JSON `{favorited: true}`, ikon berubah | **PASS** |
| **TC-FAV-02** | Halaman Daftar Favorit | 1. Buka menu `/favorites` | Sesi aktif dengan item favorit | Menampilkan daftar seluruh destinasi yang ditandai favorit | Destinasi favorit tampil di grid `/favorites` | **PASS** |

---

## 2. Ringkasan Eksekusi Pengujian Otomatis (PHPUnit)

```
PHPUnit 12.5.35 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.5.2
Configuration: phpunit.xml

.............................                                     29 / 29 (100%)

Time: 00:01.711, Memory: 42.00 MB

OK (29 tests, 106 assertions)
```

- **Unit Tests**: 9 test (100% lulus)
  - `MapsServiceTest`: Akurasi Haversine, titik identik bernilai 0, estimasi menit perjalanan.
  - `WeatherServiceTest`: Mocking Open-Meteo, verifikasi caching 30 menit, graceful fallback saat offline.
  - `ReviewValidationTest`: Uji nilai batas rating (1–5 valid, 0 & 6 ditolak, tipe non-integer ditolak).
- **Feature Tests**: 20 test (100% lulus)
  - `AuthTest`: Registrasi role user, validasi password, login sukses/gagal, rate limiting login 5x, logout.
  - `DestinationTest`: Katalog publik, filter kategori & search keyword, detail wisata, admin CRUD & upload cover, otorisasi 403 non-admin.
  - `ItineraryTest`: Pembuatan itinerary, penambahan item, reorder naik/turun, hapus item, otorisasi pemilik.
  - `ReviewTest`: Submit ulasan, update rating rata-rata, update or create ulasan per user, proteksi guest.
  - `FavoriteTest`: AJAX toggle tambah/hapus favorit, halaman daftar favorit.

---

## 3. Laporan Ringkas UAT (User Acceptance Testing)

- **Target Pengguna UAT**: 6 penguji (Mahasiswa & Calon Wisatawan)
- **Skenario yang Diujikan**:
  1. Pengguna membuka landing page dan menelusuri katalog destinasi wisata.
  2. Pengguna mendaftarkan akun baru atau login menggunakan akun demo.
  3. Pengguna membuka detail destinasi, memeriksa peta Leaflet dan kondisi cuaca real-time.
  4. Pengguna menyusun rencana perjalanan (itinerary) multi-hari dan mengatur urutan perhentian.
  5. Pengguna memberikan ulasan bintang dan menyimpan destinasi ke daftar favorit.
  6. Administrator mengelola data destinasi melalui panel admin.
- **Hasil UAT**: Seluruh skenario lulus tanpa kendala (100% Acceptance Rate). Tampilan responsif di desktop maupun perangkat seluler.
