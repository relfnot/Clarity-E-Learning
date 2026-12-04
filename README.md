# Clarity E-Learning

Portal pembelajaran akademik kampus berbasis **PHP Native (`>= 8.1`)**, **MySQL (`InnoDB utf8mb4`)**, **REST API (`/api/v1/*`)**, dan **Vanilla JavaScript + Tailwind CSS / Basecoat UI** untuk mendukung aktivitas perkuliahan **Mahasiswa** dan **Dosen** di Fakultas Ilmu Komputer, Universitas Katolik Soegijapranata.

---

## Tim Pengembang

| Nama | NIM | Peran & Fokus |
| --- | --- | --- |
| **Dimas Rizky Fajar Pamungkas** | `24.N1.0026` | **Backend 1 (Akademik Inti & Keamanan)**: Auth JWT, Mata Kuliah, Pertemuan, Materi, Tugas, Presensi, Kalender, Hardening & Optimasi Query |
| **Gabriel Kresnoputero W. B.** | `24.N2.0008` | **Backend 2 (Penilaian & Engagement)**: Quiz Berwaktu, Nilai Berbobot, Progress Belajar, Notifikasi, Reminder CLI, Chat, Gamifikasi, Indikator Mahasiswa Berisiko |
| **Adonai Shan Matthew** | `24.N1.0043` | **Frontend & UI/UX**: Design System Clarity, Antarmuka Mahasiswa & Dosen (25 Halaman), Integrasi REST API, PWA & Mode Hemat Data |

---

## Ringkasan Fitur

- **Fitur Mahasiswa:** Autentikasi JWT per peran, Dashboard terpadu (kartu mata kuliah, grafik nilai vs rata-rata kelas, progress ring, mini kalender, widget tugas minggu ini), Katalog & Detail Mata Kuliah, Unduh/Akses Materi (tercatat otomatis ke progress), Pengumpulan Tugas (berkas `<= 10 MB` dan/atau tautan), Check-in Presensi, Quiz Berwaktu dengan autosave & batas percobaan, Rekap Nilai Berbobot, Kalender Akademik, Notifikasi In-App, Diskusi Grup Kelas & Pesan Langsung, serta Profil Gamifikasi (XP, Level, Badge, Leaderboard dengan Mode Anonim & Opt-out).
- **Fitur Dosen:** Dashboard Dosen + **Indikator Mahasiswa Berisiko**, Kelola Mata Kuliah 5-Tab (Pertemuan, Materi, Tugas, Presensi, Peserta NIM), Unggah Materi, Pembuatan Quiz & Bank Soal (PG/Esai) + Penilaian Esai, Daftar Pengumpulan (status tepat waktu/terlambat), Penilaian Tugas & Komponen Manual (UTS/UAS) + Pengaturan Bobot `100%` + Ekspor Nilai CSV, Kelola Sesi Presensi, Pengumuman Kelas, serta Konfigurasi Poin XP & Badge Kustom per Mata Kuliah.
- **Dukungan PWA & Mode Hemat Data:** Dapat dipasang ke layar utama (*installable PWA* melalui `manifest.json` dan Service Worker `sw.js`), halaman luar jaringan mandiri (`offline.php`), serta **Mode Hemat Data** (`data_saver_mode`) yang mematikan animasi, menyembunyikan ilustrasi dekoratif, dan memperlambat interval polling notifikasi & chat.

---

## Prasyarat Sistem

- **PHP** `>= 8.1` (direkomendasikan `8.2+` pada produksi) dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, dan `json` aktif.
- **MySQL** `>= 8.0` atau **MariaDB** `>= 10.6`.
- **Composer** `>= 2.x` untuk autoloading PSR-4 (`App\\`).
- **Web Server** Apache 2.4 (`mod_rewrite`, `mod_headers`, misalnya melalui Laragon) atau PHP Built-in Server untuk pengembangan lokal.

---

## Panduan Instalasi Cepat (Lokal)

1. **Salin konfigurasi environment:**
   ```powershell
   Copy-Item .env.example .env
   ```
   Sesuaikan `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, serta ganti `JWT_SECRET` dengan string acak minimal 32 karakter.

2. **Pasang dependensi autoload Composer:**
   ```powershell
   composer install --no-interaction
   ```
   *(Jika CLI lokal memakai PHP 8.1 sedangkan `composer.json` menargetkan `>= 8.2`, gunakan `--ignore-platform-req=php` saat pengembangan lokal.)*

3. **Jalankan migrasi skema database (18 file migrasi):**
   ```powershell
   php bin/migrate.php
   ```
   *(Gunakan `php bin/migrate.php --fresh` hanya bila ingin mengosongkan seluruh tabel dan membangun ulang dari awal.)*

4. **Isi data contoh (seeder):**
   ```powershell
   php bin/seed.php
   ```

---

## Cara Menjalankan Aplikasi

- **Opsi A — Laragon / Apache VirtualHost:**
  Pastikan Apache dan MySQL pada Laragon berjalan, lalu buka:
  `http://localhost/UASMANPRO/public/login.php`

- **Opsi B — PHP Built-in Server (direkomendasikan untuk uji cepat):**
  ```powershell
  php -S 127.0.0.1:8080 -t public public/router.php
  ```
  Lalu buka `http://127.0.0.1:8080/login.php` di browser.

- **Menjalankan Penjadwal Pengingat Tugas (`H-3`, `H-1`, `H-3 jam`):**
  ```powershell
  php bin/reminders.php
  ```
  Untuk otomatisasi di Linux/cron setiap 15 menit:
  ```cron
  */15 * * * * /usr/bin/php /var/www/clarity/bin/reminders.php >> /var/www/clarity/storage/logs/reminders.log 2>&1
  ```

---

## Akun Demo (Seeder)

Seluruh akun demo hasil `php bin/seed.php` menggunakan kata sandi yang sama: **`rahasia123`**.

| Peran | NIM / NIP | Nama | Keterangan |
| --- | --- | --- | --- |
| Dosen | `5811995177` | T. Brenda Chandrawati | Pengampu `07228204` Manajemen Proyek 07 |
| Dosen | `5812023424` | Stephani Inggrit Swastini Dewi | Pengampu `07228239` Teknologi Keuangan 05 |
| Dosen | `5812019311` | Andre Kurniawan Pamudji | Pengampu `07228250` Kota Cerdas 03 |
| Dosen | `5812018299` | Yimmy Iskandar | Pengampu `07228203` Etika Profesi 07 |
| Mahasiswa | `24.N1.0026` | Dimas Rizky Fajar Pamungkas | Sistem Informasi (S1) · Terdaftar di 4 mata kuliah aktif |
| Mahasiswa | `24.N2.0008` | Gabriel Kresnoputero W. B. | Game Technology (S1) · Terdaftar di 3 mata kuliah aktif (tanpa Etika Profesi) |
| Mahasiswa | `24.N1.0043` | Adonai Shan Matthew | Sistem Informasi (S1) · Terdaftar di 4 mata kuliah aktif |
| Mahasiswa | `24.N1.0001` .. `24.N1.0007` | Aurelia Prameswari dkk. | Sistem Informasi (S1) · 7 akun mahasiswa tambahan |

---

## Menjalankan Pengujian Otomatis

```powershell
php tests/timeline_33_hardening_verify.php
php tests/timeline_34_integration_verify.php
php tests/timeline_36_ui_pwa_verify.php
php tests/timeline_38_docs_verify.php
```

---

## Peta Dokumentasi (`docs/`)

- **Spesifikasi & Swagger UI API:** [`docs/api/index.html`](docs/api/index.html) & [`docs/api/openapi.yaml`](docs/api/openapi.yaml)
- **Aturan Kontrak REST API:** [`docs/api/README.md`](docs/api/README.md)
- **Panduan Pengguna Mahasiswa:** [`docs/panduan-pengguna-mahasiswa.md`](docs/panduan-pengguna-mahasiswa.md)
- **Panduan Pengguna Dosen:** [`docs/panduan-pengguna-dosen.md`](docs/panduan-pengguna-dosen.md)
- **Catatan Arsitektur, Keamanan & Deployment:** [`docs/catatan-arsitektur-dan-deployment.md`](docs/catatan-arsitektur-dan-deployment.md)
- **Matriks Keamanan & Anti-IDOR:** [`docs/security-matrix.md`](docs/security-matrix.md)
- **Laporan Tes Integrasi:** [`docs/integration-test-report.md`](docs/integration-test-report.md)
