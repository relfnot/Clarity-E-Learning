# Laporan Integrasi Frontend-Backend & Tes Internal (Timeline No. 34)

Tanggal audit: 4 Desember 2026  
Branch: `feature/timeline-34`

## 1. Bug Integrasi yang Ditemukan & Diperbaiki

| No | Area | Temuan | Perbaikan |
|---|---|---|---|
| 1 | `public/assets/js/grading.js` & `api.js` | `grading.js` memanggil `ClarityAPI.apiUrl(...)` untuk unduh berkas tugas dan ekspor CSV nilai, padahal method `apiUrl` belum ada di `api.js`. | Menambahkan `ClarityAPI.apiUrl(path)` di `public/assets/js/api.js`. |
| 2 | `public/assets/js/gamification-manage.js` & `api.js` | `gamification-manage.js` memanggil `ClarityAPI.delete(...)` saat menghapus badge matkul, padahal `api.js` hanya menyediakan `ClarityAPI.del(...)`. Juga terdapat karakter em dash pada dropdown. | Menambahkan alias `ClarityAPI.delete` di `public/assets/js/api.js` dan mengganti em dash di `gamification-manage.js`. |
| 3 | Modul Progress & Materi | `MaterialService` selalu mengembalikan `completed: false` dan `course-detail.js` belum mencatat akses ketika mahasiswa membuka materi bertipe tautan (`POST /materials/{id}/access`). | Memperbarui `MaterialRepository::listByCourse()` + `MaterialService::formatMaterial()` untuk membaca `material_accesses`, serta memperbarui `course-detail.js` agar menampilkan badge `Sudah diakses` dan mencatat akses pada unduhan & klik tautan. |
| 4 | `public/router.php` | Daftar alias `.html` di `router.php` belum mencakup halaman baru (`calendar`, `quiz-*`, `grades`, `grading`, `notifications`, `announcement`, `chat`, `profile`, `leaderboard`, `gamification-manage`) dan hanya mencocokkan prefix `Clarity_E-Learning`. | Memperbarui `router.php` agar mendukung seluruh halaman produksi dan prefix folder apa pun yang mengandung `/api/v1`. |
| 5 | Indikator Mahasiswa Berisiko (PRD M8 FR8) | Endpoint `GET /courses/{id}/at-risk-students` dan kolom `users.last_login_at` belum tersedia, sehingga dashboard dosen selalu menampilkan `at_risk_students: []`. | Menambahkan migrasi `018_users_last_login.sql`, `config/at_risk.php`, `AtRiskRepository`, `AtRiskService`, `DashboardController::courseAtRiskStudents()`, integrasi ke `DashboardService::getLecturerDashboard()`, serta tampilan daftar mahasiswa berisiko di `dashboard.js`. |

## 2. Verifikasi Otomatis

Jalankan perintah berikut pada environment lokal:

```powershell
php tests/timeline_34_integration_verify.php
```

Cakupan tes:
- Verifikasi statis bahwa seluruh pemanggilan `ClarityAPI.*` di `public/assets/js/*.js` tersedia di `api.js`.
- Verifikasi bahwa seluruh halaman pada menu `layout.js` tersedia di `public/` dan `public/pages/`.
- HTTP smoke test terhadap seluruh 24 halaman produksi + alias `.html` (harus mengembalikan HTTP `200` tanpa fatal error/warning PHP).
- Jika MySQL aktif: uji integrasi `GET /courses/{id}/at-risk-students` (`200` untuk dosen pengampu, `403` untuk mahasiswa).
