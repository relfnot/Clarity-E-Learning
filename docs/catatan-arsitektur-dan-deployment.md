# Catatan Arsitektur, Keamanan & Deployment — Clarity E-Learning

Dokumen ini merangkum arsitektur teknis, skema basis data, penguatan keamanan, dukungan PWA/Mode Hemat Data, serta panduan deployment produksi untuk **Clarity E-Learning**.

---

## 1. Gambaran Arsitektur Berlapis

Clarity E-Learning dibangun dengan pendekatan **Modular Layered Architecture** menggunakan PHP Native (`>= 8.1`) tanpa ketergantungan framework berat, sehingga ringan dijalankan di Laragon, XAMPP, maupun server Apache/Nginx standar.

```mermaid
flowchart TB
    Browser["Browser / PWA Client\n(public/*.php, Vanilla JS, sw.js)"] -->|HTML Page Request| PublicEntry["public/*.php & src/Views/partials/head.php"]
    Browser -->|REST JSON /api/v1/*| ApiFront["public/api/index.php\n(Router & SecurityHeaders)"]
    ApiFront --> Middleware["Middleware Layer\n(AuthMiddleware JWT, RoleMiddleware)"]
    Middleware --> Controllers["Controller Layer\n(17 Controllers: Request & Validator)"]
    Controllers --> Services["Service Layer\n(14 Services: Aturan Bisnis & Anti-IDOR)"]
    Services --> Repositories["Repository Layer\n(15 Repositories: PDO Prepared Statements)"]
    Repositories --> MySQL[("MySQL / MariaDB\n26 Tabel InnoDB utf8mb4")]
    CliCron["CLI / Cron Jobs\n(bin/migrate.php, bin/seed.php, bin/reminders.php)"] --> Services
    Services --> LocalStorage["storage/uploads & storage/logs\n(Di luar webroot public/)"]
```

### Pembagian Direktori Utama

| Direktori | Tanggung Jawab |
| --- | --- |
| `public/` | Webroot aplikasi: halaman PHP (`25` halaman utama), wrapper `public/pages/`, front controller API (`public/api/index.php`), aset statis (`assets/css/`, `assets/js/`, `assets/img/`), `manifest.json`, `sw.js`, `.htaccess`, dan `router.php`. |
| `src/Core/` | Komponen inti: `Database` (koneksi PDO tunggal), `Env`, `ErrorHandler`, `HttpException`, `Jwt`, `Request`, `Response`, `Router`, `SecurityHeaders`, dan `Validator`. |
| `src/Middleware/` | `AuthMiddleware` (verifikasi token JWT HS256 & klaim `sub`/`role`) dan `RoleMiddleware` (`mahasiswa`/`dosen`). |
| `src/Controllers/` | `17` controller untuk menangani request HTTP, validasi input, dan respons JSON/CSV/binary stream. |
| `src/Services/` | `14` service berisi logika bisnis, proteksi lintas mata kuliah (`requireCourseAccess`), perhitungan nilai berbobot, gamifikasi idempoten, pengingat, dan deteksi mahasiswa berisiko. |
| `src/Repositories/` | `15` repository berbasis PDO *prepared statements* dan query agregasi teroptimasi (`LEFT JOIN` derived tables). |
| `database/` | `18` skrip migrasi SQL (`001`–`018`) dan `4` kelas seeder di `database/seeds/`. |
| `bin/` | Skrip CLI `migrate.php`, `seed.php`, dan `reminders.php`. |
| `config/` | Konfigurasi `gamification.php` (XP & 6 level) dan `at_risk.php` (ambang batas mahasiswa berisiko). |
| `storage/` | Penyimpanan berkas unggahan (`storage/uploads/`) dan log aplikasi (`storage/logs/app.log`) yang diblokir akses HTTP langsung melalui `storage/.htaccess` (`Require all denied`). |
| `tests/` | Suite verifikasi otomatis (`timeline_33_hardening_verify.php`, `timeline_34_integration_verify.php`, `timeline_36_ui_pwa_verify.php`, `timeline_38_docs_verify.php`). |

---

## 2. Katalog Skema Basis Data (18 Migrasi, 26 Tabel)

| Migrasi | Tabel / Perubahan | Fungsi Utama |
| --- | --- | --- |
| `001_users.sql` | `users` | Akun mahasiswa & dosen (`nim_nip`, `email`, `password_hash`, `role`, `program_studi`, `department`, `initials`). |
| `002_login_attempts.sql` | `login_attempts` | Pencatat percobaan gagal login untuk rate limiter (`5` gagal / `15` menit). |
| `003_courses.sql` | `courses` | Mata kuliah, kode, semester, SKS, jadwal hari/jam, ruang, dan `lecturer_id`. |
| `004_course_enrollments.sql` | `course_enrollments` | Relasi peserta mahasiswa (`student_id`, `course_id`, `status`: `active`/`dropped`/`completed`). |
| `005_meetings.sql` | `meetings` | Pertemuan mingguan per mata kuliah. |
| `006_materials.sql` | `materials` | Materi berkas (`file`) atau tautan (`link`) per pertemuan. |
| `007_assignments_and_submissions.sql` | `assignments`, `submissions` | Tugas, tenggat waktu, bobot, pengumpulan file/link, serta flag `is_late` & `score`. |
| `008_attendance.sql` | `attendance_sessions`, `attendance_records` | Sesi presensi (`open`/`closed`, opsional `passcode`) dan catatan hadir/izin/sakit/alpa. |
| `009_quizzes.sql` | `quizzes`, `questions`, `options`, `quiz_attempts`, `attempt_answers` | Bank soal PG/Esai, percobaan berwaktu (`expires_at`), autosave jawaban, dan penilaian. |
| `010_grades.sql` | `grade_weights`, `course_component_scores` | Bobot komponen penilaian (`total = 100`) dan nilai manual UTS/UAS. |
| `011_notifications.sql` | `notifications` | Pusat notifikasi in-app (`unread`/`read`). |
| `012_material_accesses.sql` | `material_accesses` | Pencatatan akses materi idempoten per mahasiswa untuk perhitungan progress. |
| `013_messages.sql` | `messages` | Pesan grup kelas (`course_id`) dan pesan langsung (`receiver_id`). |
| `014_reminder_log.sql` | `reminder_log` | Log idempoten pengingat tugas (`H3`, `H1`, `J3`) agar tidak terkirim ganda. |
| `015_gamification.sql` | `xp_events`, `badges`, `user_badges`, `user_settings` | Event XP idempoten, master badge, badge diraih, serta preferensi `leaderboard_anonymous`, `leaderboard_hidden`, `data_saver_mode`. |
| `016_course_gamification.sql` | `course_gamification_rules`, `course_badges` | Kustomisasi aturan poin XP dan badge kustom per mata kuliah oleh dosen. |
| `017_performance_indexes.sql` | Indeks komposit | Indeks komposit pada `course_enrollments`, `submissions`, `quiz_attempts`, dan `attendance_records`. |
| `018_users_last_login.sql` | Kolom `users.last_login_at` | Pencatatan waktu login terakhir untuk deteksi mahasiswa berisiko (*jarang login*). |

---

## 3. Penguatan Keamanan & Optimasi Performa

1. **Autentikasi & Perlindungan Brute-Force:** Kata sandi di-hash dengan Bcrypt (`password_hash`), token API memakai JWT HS256 berumur 8 jam, dan endpoint `/auth/login` membatasi maksimal 5 kegagalan per 15 menit per kombinasi identitas dan IP (`429 RATE_LIMITED`).
2. **Otorisasi Peran & Anti-IDOR:** Setiap endpoint berparameter `{id}` memeriksa hak akses kelas secara ketat melalui `CourseService::requireCourseAccess()` dan kepemilikan resource. Akses lintas mata kuliah mengembalikan `403 FORBIDDEN`. Detail matriks tersedia di [`docs/security-matrix.md`](security-matrix.md).
3. **Validasi Input Terpusat (`Validator`):** Mendukung aturan tipe (`integer`, `numeric`, `boolean`, `date`, `time`, `url`), rentang (`min_val`, `max_val`, `min`, `max`), serta `enum` secara konsisten (`422 VALIDATION_ERROR`).
4. **Keamanan Upload & Webroot Terisolasi:** Unggahan diverifikasi ukuran (`<= 10 MB`), ekstensi, serta tipe MIME asli via `finfo`, lalu disimpan dengan nama acak di `storage/uploads/` (di luar `public/`). Direktori `storage/` dilindungi `storage/.htaccess` (`Require all denied`).
5. **Header Keamanan & Error Logging:** `SecurityHeaders` menerapkan `X-Content-Type-Options: nosniff`, `X-Frame-Options` (`DENY` untuk API, `SAMEORIGIN` untuk HTML), `Referrer-Policy`, `Permissions-Policy`, dan `Content-Security-Policy` (`worker-src 'self'; manifest-src 'self'`). Pada produksi (`APP_DEBUG=false`), `display_errors` dimatikan dan fatal error dicatat ke `storage/logs/app.log`.
6. **Optimasi Query Dashboard:** `DashboardRepository` menggunakan `LEFT JOIN` *derived tables* teragregasi menggantikan *correlated subqueries* untuk menghilangkan pola query N+1.

---

## 4. Arsitektur PWA & Mode Hemat Data

- **PWA (`manifest.json`, `sw.js`, `offline.php`):** Service Worker melakukan *precache* aset shell CSS/JS/SVG dan halaman `offline.php` dengan strategi *network-first* untuk navigasi HTML dan *stale-while-revalidate* untuk aset statis. Permintaan `/api/v1/*` dikecualikan dari cache agar data akademik terautentikasi tidak tersimpan di Cache Storage.
- **Mode Hemat Data (`data_saver_mode`):** Tersinkronisasi antara tabel `user_settings`, API `/me/settings`, dan `localStorage` (`clarity_data_saver`). Saat aktif (`html[data-saver="true"]`), CSS mematikan seluruh animasi/transisi dan menyembunyikan ilustrasi maskot dekoratif, polling notifikasi diperlambat dari 30 detik menjadi 120 detik, dan polling chat diperlambat dari 4 detik menjadi 15 detik.

---

## 5. Panduan Deployment Produksi

### 5.1 Konfigurasi `.env` Produksi

```dotenv
APP_NAME="Clarity E-Learning"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://clarity.kampus.ac.id
APP_TIMEZONE=Asia/Jakarta

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=clarity_elearning
DB_USERNAME=clarity_app
DB_PASSWORD=<password_kuat_produksi>

JWT_SECRET=<minimal_32_karakter_acak_aman>
JWT_TTL_SECONDS=28800

CORS_ALLOWED_ORIGIN=https://clarity.kampus.ac.id
UPLOAD_MAX_BYTES=10485760
```

### 5.2 Apache VirtualHost & PHP (`php.ini`)

- Arahkan `DocumentRoot` VirtualHost **langsung ke folder `public/`** (bukan root proyek) agar `src/`, `.env`, dan `storage/` tidak pernah dapat diakses via HTTP.
- Aktifkan `AllowOverride All`, `mod_rewrite`, `mod_headers`, dan sertifikat TLS/HTTPS (misalnya Certbot / Let's Encrypt).
- Konfigurasi `php.ini` produksi: `display_errors = Off`, `log_errors = On`, `upload_max_filesize = 10M`, `post_max_size = 12M`.

### 5.3 Cron Reminder & Backup Database Terjadwal

1. **Cron Pengingat Tugas (setiap 15 menit):**
   ```cron
   */15 * * * * /usr/bin/php /var/www/clarity/bin/reminders.php >> /var/www/clarity/storage/logs/reminders.log 2>&1
   ```
2. **Backup Database Harian (`mysqldump`) & Checklist Rollback:**
   ```bash
   0 2 * * * mysqldump --single-transaction -u clarity_app -p'<PASSWORD>' clarity_elearning | gzip > /var/backups/clarity/clarity_$(date +\%F).sql.gz
   ```
   **Checklist Rollback Darurat:**
   1. Aktifkan mode pemeliharaan / hentikan sementara cron `reminders.php`.
   2. Kembalikan tag/commit rilis stabil sebelumnya (`git checkout <release_tag>`).
   3. Jika ada migrasi bermasalah, pulihkan cadangan database terakhir (`gunzip -c clarity_YYYY-MM-DD.sql.gz | mysql clarity_elearning`).
   4. Verifikasi `GET /api/v1/health` mengembalikan `{"status":"ok","database":"connected"}`.
