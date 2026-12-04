# Matriks Otorisasi Endpoint & Ringkasan Hardening (Timeline No. 33)

Dokumen ini merangkum audit otorisasi (pencegahan IDOR lintas mata kuliah/peran), validasi terpusat, header keamanan, perlindungan unggahan, dan optimasi query untuk seluruh endpoint `/api/v1/*`.

## 1. Matriks Otorisasi Endpoint x Peran

| Grup | Endpoint | Anonim | Mahasiswa Peserta | Mahasiswa Non-Peserta | Dosen Pengampu | Dosen Matkul Lain |
|---|---|---|---|---|---|---|
| Publik | `GET /health` | 200 | 200 | 200 | 200 | 200 |
| Auth | `POST /auth/login` | 200 / 401 / 429 | 200 | 200 | 200 | 200 |
| Auth | `GET /auth/me`, `POST /auth/logout` | 401 | 200 | 200 | 200 | 200 |
| Auth | `GET /auth/dosen-only` | 401 | 403 | 403 | 200 | 200 |
| Matkul | `GET /courses`, `GET /courses/semesters` | 401 | 200 (milik sendiri) | 200 (milik sendiri) | 200 (diampu) | 200 (diampu) |
| Matkul | `POST /courses` | 401 | 403 | 403 | 201 | 201 |
| Matkul | `GET /courses/{id}`, `GET /courses/{id}/participants`, `GET /courses/{id}/meetings` | 401 | 200 | 403 | 200 | 403 |
| Matkul | `PUT /courses/{id}`, `POST /courses/{id}/enrollments`, `DELETE /courses/{id}/enrollments/{user_id}`, `POST /courses/{id}/meetings` | 401 | 403 | 403 | 200/201/204 | 403 |
| Materi | `GET /courses/{id}/materials`, `GET /materials/{id}/download` | 401 | 200 | 403 | 200 | 403 |
| Materi | `POST /courses/{id}/materials`, `PUT /materials/{id}`, `DELETE /materials/{id}` | 401 | 403 | 403 | 201/200/204 | 403 |
| Tugas | `GET /courses/{id}/assignments`, `GET /assignments/{id}` | 401 | 200 | 403 | 200 | 403 |
| Tugas | `POST /courses/{id}/assignments`, `PUT /assignments/{id}`, `DELETE /assignments/{id}` | 401 | 403 | 403 | 201/200/204 | 403 |
| Pengumpulan | `POST /assignments/{id}/submissions`, `GET /assignments/{id}/submissions/me` | 401 | 201/200 | 403 | 403 | 403 |
| Pengumpulan | `GET /assignments/{id}/submissions` | 401 | 403 | 403 | 200 | 403 |
| Pengumpulan | `GET /submissions/{id}/download` | 401 | 200 (milik sendiri) | 403 | 200 | 403 |
| Presensi | `POST /meetings/{id}/attendance-session`, `PATCH /attendance-sessions/{id}/close`, `GET /meetings/{id}/attendance`, `PUT /attendance-records/{id}` | 401 | 403 | 403 | 201/200 | 403 |
| Presensi | `POST /attendance-sessions/{id}/check-in` | 401 | 201 | 403 | 403 | 403 |
| Presensi | `GET /courses/{id}/attendance/summary` | 401 | 200 (milik sendiri) | 403 | 200 (kelas) | 403 |
| Kalender | `GET /calendar` | 401 | 200 (matkul sendiri) | 200 (matkul sendiri) | 200 (matkul sendiri) | 200 (matkul sendiri) |
| Quiz | `GET /courses/{id}/quizzes`, `GET /quizzes/{id}` | 401 | 200 | 403 | 200 | 403 |
| Quiz | `POST/PUT/DELETE` quiz & bank soal, `GET /quizzes/{id}/attempts`, `PUT /answers/{id}/grade` | 401 | 403 | 403 | 200/201/204 | 403 |
| Quiz | `POST /quizzes/{id}/attempts`, `GET /quizzes/{id}/attempts/me`, `PUT /attempts/{id}/answers`, `POST /attempts/{id}/submit` | 401 | 201/200 | 403 | 403 | 403 |
| Nilai | `GET /courses/{id}/grades/me`, `GET /courses/{id}/progress/me` | 401 | 200 | 403 | 403 | 403 |
| Nilai | `PUT /courses/{id}/grade-weights`, `PUT /submissions/{id}/grade`, `GET /courses/{id}/grades`, `GET /courses/{id}/grades/export` | 401 | 403 | 403 | 200 | 403 |
| Notifikasi | `GET /notifications`, `GET /notifications/unread-count`, `PATCH /notifications/{id}/read`, `POST /notifications/read-all` | 401 | 200 (milik sendiri) | 200 (milik sendiri) | 200 (milik sendiri) | 200 (milik sendiri) |
| Notifikasi | `POST /courses/{id}/announcements` | 401 | 403 | 403 | 201 | 403 |
| Chat | `GET/POST /courses/{id}/messages` | 401 | 200/201 | 403 | 200/201 | 403 |
| Chat | `GET /contacts`, `GET/POST /conversations/{user_id}/messages` | 401 | 200/201 (sekelas) | 403 (lintas matkul) | 200/201 (sekelas) | 403 (lintas matkul) |
| Dashboard | `GET /dashboard/student` | 401 | 200 | 200 | 403 | 403 |
| Dashboard | `GET /dashboard/lecturer` | 401 | 403 | 403 | 200 | 200 |
| Risiko | `GET /courses/{id}/at-risk-students` | 401 | 403 | 403 | 200 | 403 |
| Engagement | `GET /me/upcoming-tasks` | 401 | 200 | 200 | 403 | 403 |
| Engagement | `GET /me/gamification`, `GET/PUT /me/settings` | 401 | 200 | 200 | 200 | 200 |
| Engagement | `GET /courses/{id}/leaderboard`, `GET /courses/{id}/gamification-rules`, `GET /courses/{id}/badges` | 401 | 200 | 403 | 200 | 403 |
| Engagement | `PUT /courses/{id}/gamification-rules`, `POST /courses/{id}/badges`, `DELETE /courses/{id}/badges/{badge_id}` | 401 | 403 | 403 | 200/201/204 | 403 |

## 2. Hardening yang Diterapkan
- **Validasi Terpusat (`src/Core/Validator.php`)**: Mendukung `required`, `nullable`, `string`, `email`, `integer`, `numeric`, `boolean`, `date`, `time`, `url`, `min:`, `max:`, `min_val:`, `max_val:`, `in:`. Parameter `{id}` divalidasi dengan `Request::intParam()`.
- **Header Keamanan & CORS (`src/Core/SecurityHeaders.php`, `Response.php`, `head.php`, `public/.htaccess`)**: `X-Content-Type-Options: nosniff`, `X-Frame-Options` (`DENY` untuk API, `SAMEORIGIN` untuk HTML), `Referrer-Policy`, `Permissions-Policy`, dan `Content-Security-Policy`. Pada `APP_ENV=production`, `CORS_ALLOWED_ORIGIN` wajib origin spesifik (tidak pernah `*`).
- **Error Handling Produksi (`src/Core/ErrorHandler.php`)**: `display_errors` dimatikan saat `APP_DEBUG=false`, seluruh exception dan fatal error dicatat ke `storage/logs/app.log`.
- **Proteksi Upload & Storage (`storage/.htaccess`, `.htaccess`, `FileUpload.php`)**: Akses langsung HTTP ke `storage/` diblokir; unggahan dibatasi maks 10 MB (`LimitRequestBody 11534336`), verifikasi MIME via `finfo`, nama berkas acak, diunduh hanya lewat endpoint terotorisasi.
- **Optimasi Query (`017_performance_indexes.sql`, `DashboardRepository.php`)**: Indeks komposit pada `course_enrollments`, `submissions`, `quiz_attempts`, `attendance_records`, serta penghapusan correlated subqueries pada query dashboard.
