# Kontrak REST API — Clarity E-Learning (`v1.1.0`)

Dokumen ini merupakan referensi kontrak REST API produksi untuk **Clarity E-Learning** (Fakultas Ilmu Komputer, Universitas Katolik Soegijapranata), menyelaraskan spesifikasi [openapi.yaml](./openapi.yaml) dengan 84 operasi endpoint pada `public/api/index.php`.

## 1. Berkas di `docs/api/`

| Berkas / Direktori | Fungsi |
| --- | --- |
| `docs/api/openapi.yaml` | Spesifikasi OpenAPI 3.0.3 lengkap untuk seluruh 84 operasi endpoint `/api/v1/*`. |
| `docs/api/index.html` | Pratinjau interaktif Swagger UI untuk membaca skema dan menguji endpoint. |
| `docs/api/examples/` | Kumpulan contoh payload JSON per modul untuk referensi pengujian. |
| `docs/api/README.md` | Ringkasan konvensi autentikasi, response envelope, pagination, dan upload. |

## 2. Membuka Swagger UI di Lokal

- **Laragon Apache:** `http://localhost/UASMANPRO/docs/api/`
- **PHP Built-in Server (dari root proyek):**
  ```powershell
  php -S 127.0.0.1:8080 -t public public/router.php
  ```
  atau untuk menyajikan folder `docs/api/` langsung:
  ```powershell
  php -S 127.0.0.1:8081 -t docs/api
  ```

## 3. Konvensi Utama Kontrak

- **Base Path:** `/api/v1`
- **Autentikasi:** JWT HS256 (`Authorization: Bearer <token>`), berlaku 8 jam (`28800` detik), membawa klaim `sub`, `role` (`mahasiswa` atau `dosen`), `iat`, dan `exp`.
- **Format Waktu:** ISO 8601 zona waktu `Asia/Jakarta` (`+07:00`).
- **Response Envelope:**
  - Sukses: `{"data": ..., "meta": {...}}`
  - Error: `{"error": {"code": "...", "message": "...", "details": {...}}}`
- **Kode Error Konsisten:** `VALIDATION_ERROR` (`400`/`422`), `UNAUTHENTICATED` (`401`), `FORBIDDEN` (`403`), `NOT_FOUND` (`404`), `CONFLICT` (`409`), `RATE_LIMITED` (`429`), dan `SERVER_ERROR` (`500`).
- **Otorisasi Lintas Mata Kuliah (Anti-IDOR):** Seluruh endpoint berparameter `{id}` memverifikasi kepemilikan kelas (`courses.lecturer_id = user.id` untuk dosen atau `course_enrollments.student_id = user.id AND status = 'active'` untuk mahasiswa).
- **Upload & Unduh Berkas:** Field `file` dengan batas ukuran 10 MB, validasi MIME di sisi server via `finfo`, penyimpanan di luar webroot pada `storage/uploads/`, serta pengunduhan terotorisasi melalui `/materials/{id}/download` dan `/submissions/{id}/download`.
