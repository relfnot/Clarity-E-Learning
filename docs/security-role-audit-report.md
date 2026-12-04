# Laporan Audit Keamanan & Logika Bisnis Defensif (Peran Mahasiswa & Dosen)

Dokumen ini mencatat hasil simulasi dan audit keamanan defensif internal pada kode sumber **Clarity E-Learning** berdasarkan alur kerja peran **Mahasiswa** (`24.N1.0026`) dan **Dosen** (`5811995177`).

---

## 1. Ringkasan Temuan & Perbaikan Defensif

| No | Area & Berkas Terkait | Temuan Saat Simulasi Peran | Perbaikan Defensif yang Diterapkan |
| --- | --- | --- | --- |
| 1 | Pencarian Kontak Chat (`src/Repositories/ChatRepository.php`) | `GET /api/v1/contacts?search=...` memicu galat PDO `HY093` (HTTP `500`) karena pemakaian ulang placeholder `:q` dengan `ATTR_EMULATE_PREPARES => false`, serta belum memfilter `status = 'active'` pada `courses` dan `course_enrollments`. | Memisahkan parameter pencarian menjadi `:q1`, `:q2`, `:q3` dan menambahkan filter `status = 'active'` pada seluruh cabang `UNION` kontak. |
| 2 | Pengumpulan Tugas Dinilai & Ekspor CSV (`src/Services/SubmissionService.php`) | Mahasiswa masih dapat menimpa berkas/tautan tugas setelah dosen memberikan skor (`score !== null`), dan ekspor CSV belum menyanitasi awalan formula spreadsheet. | Menolak pengiriman ulang tugas yang sudah dinilai (`409 CONFLICT`) dan menambahkan `sanitizeCsvFormula()` pada sel CSV. |
| 3 | Komponen Nilai Ujian & Ekspor CSV Nilai (`src/Services/GradeService.php`, `docs/api/openapi.yaml`) | Perbedaan penamaan field (`component` di `grading.js` vs `component_type` di dokumen OpenAPI) dan sel CSV rekap nilai belum melewati sanitasi awalan formula. | Mendukung `component` (serta fallback `component_type`) di `GradeService`, menyelaraskan skema `openapi.yaml`, dan menerapkan `sanitizeCsvValue()`. |
| 4 | Validasi Jam Jadwal Mata Kuliah (`src/Services/CourseService.php`) | Pembuatan/pembaruan mata kuliah oleh dosen belum memvalidasi apakah `end_time` lebih besar daripada `start_time`. | Menambahkan `assertValidScheduleRange()` yang mengembalikan `422 VALIDATION_ERROR` apabila `end_time <= start_time`. |
| 5 | Jalur Unduhan & Penyimpanan Berkas (`src/Core/FileUpload.php`, `src/Core/Response.php`) | `FileUpload::absolutePath()` belum menolak segmen `..` atau *null-byte* secara eksplisit sebelum pengunduhan berkas, dan header unduhan belum menyertakan `X-Download-Options: noopen`. | Menambahkan validasi *path traversal* + verifikasi `realpath()` terhadap `storage/uploads/` di `FileUpload::absolutePath()` serta membersihkan `\r`/`\n` dan menambah `X-Download-Options: noopen` di `Response::download()`. |
| 6 | Konsistensi Klaim Role JWT (`src/Middleware/AuthMiddleware.php`) | `AuthMiddleware` belum membandingkan klaim `role` pada JWT terhadap `role` terkini di tabel `users`. | Memastikan `claims['role'] === user['role']` dan menolak token dengan `401 UNAUTHENTICATED` bila tidak sinkron. |
| 7 | Tautan Arah Notifikasi (`src/Services/NotificationService.php`, `public/assets/js/notifications.js`) | Nilai `notifications.link` belum divalidasi secara ketat sebagai halaman `.php` internal sebelum disimpan maupun saat diklik di UI. | Menambahkan `sanitizeInternalLink()` di `NotificationService` dan validasi pola `.php` internal di `notifications.js`. |

---

## 2. Hasil Verifikasi Otomatis

Seluruh perbaikan diuji menggunakan [defensive_role_audit_verify.php](file:///c:/laragon/www/UASMANPRO/tests/defensive_role_audit_verify.php) bersama keempat suite regresi utama (`timeline_33`, `timeline_34`, `timeline_36`, dan `timeline_38`), mencakup batas peran mahasiswa (`403` pada endpoint dosen), batas kepemilikan mata kuliah dosen (`403` lintas mata kuliah), pencegahan *path traversal*, sanitasi CSV, dan perbaikan pencarian kontak `GET /contacts?search=...` (`200 OK`).
