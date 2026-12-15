# Ringkasan Bukti & Dokumentasi Pendukung Audit TI — Aplikasi Tripin

Dokumen ini merupakan lampiran bukti pendukung terpisah untuk lembar kerja audit **[Lembar_Kerja_Audit_TI_Tripin.xlsx](../Lembar_Kerja_Audit_TI_Tripin.xlsx)** yang dilaksanakan terhadap aplikasi **Tripin — Smart Travel Planner & Panduan Wisata Nusantara** berbasis kerangka kerja **COBIT 2019 (Fokus DSS05 — Manage Security Services)**.

---

## 1. Identitas Audit & Tim

| Atribut | Detail Aktual |
|---|---|
| **Objek Audit** | Aplikasi Web **Tripin** (Laravel 13.17, PHP 8.5.2, Blade + Tailwind CSS v4, MySQL/SQLite) |
| **Repositori Resmi** | https://github.com/mahagirinda/trippin-app |
| **Lingkungan Aktual** | Local Development (`http://localhost:8000`, macOS 27.2.1); rencana server deployment dilengkapi fitur Backup, Monitoring, dan Firewall |
| **Periode Pelaksanaan Audit** | 14 Desember 2026 – 18 Desember 2026 (5 hari kerja) |
| **Kerangka Kerja & Target** | COBIT 2019 — Enterprise Goal `EG06`, Proses Penilaian `DSS05`, Target Capability Level **3** |
| **Hasil Capability Level DSS05** | **Level 1 (Performed)** — 3 dari 49 activity tercapai (Level 2: 2/26, Level 3: 1/18, Level 4: 0/5) → **Gap = 2** |

### Daftar Anggota Tim (NIM, Nama, Peran Proyek & Peran Audit)

| No | NIM | Nama | Peran pada Proyek Tripin | Peran Tim Audit (`03.01`) |
|---|---|---|---|---|
| 1 | `2615444015` | **I Gusti Ngurah Surya Pradnyana** | Lead Backend Engineer — Itinerary Optimization (`SDM01`) | Internal IT Auditor (`A01`) |
| 2 | `2615444016` | **I Putu Gede Putra Aryana** | Integration & Geospatial Service Engineer (`SDM03`) | Internal IT Auditor (`A01`) |
| 3 | `2615444017` | **Ni Kadek Sri Sintia Hendriyani** | Frontend Architect & UI/UX Specialist (`SDM02`) | HR & Process Auditor (`A02`) |
| 4 | `2615444018` | **Gde Fany Hendrawan** | Fullstack Engineer — Destination Discovery (`SDM03`) | Internal IT Auditor (`A01`) |
| 5 | `2615444019` | **Putu Maha Girinda Praba** | Security & Authentication Specialist (`SDM05`) | IT Security Auditor (`A03`) |
| 6 | `2615444020` | **Gusti Ngurah Agung Angga Wibawa** | Fullstack Developer — Community & Engagement (`SDM03`) | HR & Process Auditor (`A02`) |
| 7 | `2615444021` | **A.A. Ngurah Dharma Kusuma A** | Fullstack Admin Engineer — Analytics & Backoffice (`SDM04`) | IT Security Auditor (`A03`) |

---

## 2. Daftar Lampiran Visual & Screenshot Pendukung (`audit-evidence/`)

Seluruh berkas gambar di bawah dapat langsung dilampirkan ke laporan tugas maupun folder Google Drive bukti audit:

1. **`01_storage_environment_tripin.png`** — Distribusi penyimpanan lokal aktual (171 MB) & spesifikasi lingkungan Tripin *(juga disematkan pada Sheet `01.02`)*.
2. **`02_risk_profile_tripin.png`** — Grafik peringkat 18 skenario risiko aktual (`R01`–`R18`, skor Kemungkinan × Dampak dari Sheet `01.03`).
3. **`03_cobit_dss05_capability_tripin.png`** — Grafik pencapaian activity DSS05 per level dan kesimpulan Capability Level (Current `1` vs Target `3`, Gap `2`).
4. **`04_evidence_phpunit_44_passed.png`** — Tangkapan layar output aktual `vendor/bin/phpunit --testdox` (44/44 test lulus, 207 assertions) *(Bukti `K04`)*.
5. **`05_evidence_dependency_audit.png`** — Tangkapan layar output aktual `composer audit` (60 advisories pada 12 paket) dan `npm audit` (5 kerentanan: 2 Critical, 3 High) *(Bukti `K15`)*.
6. **`06_evidence_security_code_findings.png`** — Ringkasan visual kontrol keamanan aktif dan temuan kode/konfigurasi `.env` *(Bukti `K08`, `K11`, `K14`, `K16`, `K18`)*.

### Pratinjau Visual

![Distribusi Penyimpanan & Lingkungan](01_storage_environment_tripin.png)

![Profil Risiko Aktual R01-R18](02_risk_profile_tripin.png)

![Capability Level COBIT 2019 DSS05](03_cobit_dss05_capability_tripin.png)

---

## 3. Matriks Bukti Aktual per Kegiatan Audit (`K01`–`K18`)

| Kode | Klasifikasi | Status Bukti (`06.01`) | Bukti Aktual & Referensi Kode/Dokumen | Ringkasan Temuan Utama |
|---|---|---|---|---|
| **K01** | Perencanaan | Layak | `PRD_Tripin.md` (v1.0), `Pembagian_Tugas_Improvisasi_Tripin.pdf` | Spesifikasi kebutuhan & pembagian tugas 7 anggota terdokumentasi jelas. |
| **K02** | Perencanaan | Tidak Layak | *Belum tersedia* (dikonfirmasi auditee) | UI Blade+Tailwind tersedia, tetapi belum ada dokumen hasil *usability testing*. |
| **K03** | Pengembangan | Layak | WhatsApp, Notion (konfirmasi tim), `Pembagian_Tugas_Improvisasi_Tripin.pdf` | Kolaborasi berjalan melalui WhatsApp & Notion; notulensi rapat formal belum diarsipkan di repo. |
| **K04** | Pengembangan | Layak | `04_evidence_phpunit_44_passed.png`, `TEST_CASES.md`, `tests/Feature/*`, `tests/Unit/*` | **44/44 PHPUnit test lulus (207 assertions)**; angka di `README.md` & `TEST_CASES.md` masih 29 test (perlu disinkronkan). |
| **K05** | Pengembangan | Tidak Layak | *Belum tersedia* (dikonfirmasi auditee) | Tim belum pernah mengikuti pelatihan keamanan informasi formal. |
| **K06** | Aplikasi | Layak | GitHub `mahagirinda/trippin-app` (`git log`: 7 commit), `README.md` | VCS aktif, namun seluruh 7 commit tercatat atas 1 akun (`Maha Girinda`) dan `README.md` belum diperbarui penuh. |
| **K07** | Aplikasi | Layak | `README.md` (hanya dokumentasi `.md`) | Belum ada User Manual terpisah untuk Admin dan Wisatawan maupun tautan panduan di dalam aplikasi. |
| **K08** | Operasional | Layak | `06_evidence_security_code_findings.png`, `.env`, `routes/web.php:51-52`, `AuthController.php`, `PlaceSearchController.php`, `Admin/UserController.php:54` | **Kritis**: `POST /places/import-or-create` tanpa `auth`/`admin`, `APP_DEBUG=true`, `SESSION_SECURE_COOKIE=false`, `SESSION_ENCRYPT=false`, reset password admin `min:6`, belum ada *penetration testing*. |
| **K09** | Infrastruktur | Tidak Layak | *Belum tersedia* (masih local dev macOS 27.2.1) | Belum di-deploy ke server produksi dan belum ada dokumen arsitektur/hardening server. |
| **K10** | Infrastruktur | Layak | `01_storage_environment_tripin.png`, `du -sh` (171 MB), `StoreDestinationRequest.php:25` | Upload dibatasi 2 MB (`jpeg,png,jpg`), tetapi belum ada dokumen *capacity planning* produksi. |
| **K11** | Infrastruktur | Layak | `.env` (`APP_URL=http://localhost:8000`), `MapsService.php`, `WeatherService.php` | Aplikasi belum memakai HTTPS/TLS; panggilan keluar ke OSM/Open-Meteo sudah HTTPS + cache, namun belum ada monitoring/firewall jaringan aktif. |
| **K12** | Infrastruktur | Tidak Layak | *Belum tersedia* (dikonfirmasi auditee) | Belum ada media & prosedur backup otomatis lokal (direncanakan di server deployment). |
| **K13** | Infrastruktur | Tidak Layak | *Belum tersedia* (`bootstrap/app.php:13` memiliki `/up`) | Masih menggunakan PHP built-in server lokal; belum pernah dilakukan *load testing*. |
| **K14** | Infrastruktur | Layak | `.env` (`DB_USERNAME=root`), `database/seeders/DatabaseSeeder.php:24` | Koneksi DB lokal memakai `root` tanpa MFA; akun `admin@tripin.test` pada seeder memakai password default `'password'`. |
| **K15** | Pemantauan | Layak | `05_evidence_dependency_audit.png`, `composer.lock`, `package-lock.json`, `AuthController.php:30`, `routes/web.php` | **Kritis**: **60 security advisories** di 12 paket Composer + **5 kerentanan npm** (2 Critical, 3 High); rate limit hanya di `/login`; belum ada WAF/DDoS protection aktif. |
| **K16** | Pemantauan | Layak | `bootstrap/app.php`, `StoreDestinationRequest.php:25` | Belum ada HTTP Security Headers (`CSP`, `HSTS`, `X-Frame-Options`), belum ada antivirus/malware scanner file unggahan. |
| **K17** | Pemantauan | Tidak Layak | *Belum tersedia* (dikonfirmasi auditee) | Belum ada dokumen Disaster Recovery Plan (DRP), target RPO/RTO, maupun uji *restore*. |
| **K18** | Pemantauan | Layak | `config/logging.php`, `.env`, `storage/logs/laravel.log` (67 KB) | Log masih `single` + `debug` tanpa rotasi harian; belum ada audit trail aktivitas admin dan belum ada jadwal review event log. |

---

## 4. Bukti Detail Inspeksi Kode & CLI

### 4.1 Pengujian Otomatis PHPUnit (`K04`)

![Bukti PHPUnit 44/44 Passed](04_evidence_phpunit_44_passed.png)

- **Jumlah Test**: 44 test (7 berkas Feature Test + 3 berkas Unit Test), **207 assertions**, **100% lulus** dalam `2.149s`.
- **Verifikasi Kontrol Keamanan via Test**:
  - `AuthTest`: registrasi default role `user`, password minimal 8 karakter, pesan error login generik, *login throttling* setelah 5 percobaan, invalidasi sesi saat logout.
  - `AdminManagementTest` & `DestinationTest`: proteksi HTTP `403` untuk non-admin pada seluruh rute `/admin/*`, larangan admin menghapus akun sendiri.
  - `ItineraryTest`: proteksi kepemilikan HTTP `403` ketika user lain mengakses/mengubah itinerary maupun cuaca itinerary milik user lain.

### 4.2 Pemindaian Kerentanan Dependensi (`K15`)

![Bukti Composer Audit & NPM Audit](05_evidence_dependency_audit.png)

- **Composer (`composer audit`)**: 60 security advisories pada 12 paket (`laravel/framework` 29, `symfony/http-foundation` 6, `guzzlehttp/guzzle` 5, `league/commonmark` 5, `symfony/routing` 3, `laravel/mcp` 3, `symfony/http-kernel` 2, `symfony/mailer` 2, `nesbot/carbon` 2, `laravel/pint` 1, `symfony/mime` 1, `symfony/yaml` 1).
- **NPM (`npm audit`)**: 5 kerentanan — **2 Critical** (`shell-quote`, `concurrently`) dan **3 High** (`vite`, `ws`, `source-map-js`).

### 4.3 Ringkasan Inspeksi Kode & Konfigurasi (`K08`, `K11`, `K14`, `K16`, `K18`)

![Bukti Inspeksi Kode & Konfigurasi](06_evidence_security_code_findings.png)

---

## 5. Rincian Pencapaian Capability Level COBIT 2019 DSS05 (`07.01` & `07.02`)

Dari total **49 activity control** pada DSS05.01–DSS05.07:

- **Activity Bernilai `1` (Tercapai dengan Bukti — 3 Activity)**:
  1. **`DSS05.03.06` (Level 2 — Melindungi integritas sistem)**: Terbukti oleh proteksi CSRF, Eloquent ORM parameter binding, Blade XSS auto-escaping (`0` penggunaan `{!! !!}`), validasi Form Request, Git VCS, dan 44/44 test PHPUnit lulus.
  2. **`DSS05.06.02` (Level 2 — Kontrol kriptografi pada data sensitif elektronik)**: Terbukti oleh hashing kata sandi Bcrypt 12 rounds (`BCRYPT_ROUNDS=12`, `Hash::make`) dan enkripsi `APP_KEY` Laravel.
  3. **`DSS05.04.04` (Level 3 — Identifikasi aktivitas berdasarkan peran fungsional secara unik)**: Terbukti oleh pemisahan peran `admin`/`user`/`guest`, middleware `EnsureUserIsAdmin`, relasi `user_id`, dan `authorizeOwner()`.
- **Activity Bernilai `0` (Belum Tercapai / Belum Ada Bukti — 46 Activity)**:
  - Level 2: 24/26 belum tercapai → syarat kelulusan Level 2 (**semua 26 harus bernilai 1**) **belum terpenuhi**.
  - Karena minimal terdapat activity Level 2 yang tercapai (`2 > 0`) namun `< 26`, maka **Capability Level DSS05 Saat Ini = Level 1 (Performed)**.
  - Dengan **Target Capability Level = 3 (Established)**, terdapat **Gap = 2** yang dijabarkan menjadi 7 rekomendasi prioritas (`R01`–`R07`) dan 7 rencana tindak lanjut (`TL01`–`TL07`) pada sheet `08.01`–`10.01`.
