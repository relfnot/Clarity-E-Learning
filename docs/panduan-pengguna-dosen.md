# Panduan Pengguna Dosen — Clarity E-Learning

Panduan ini disusun untuk membantu **Dosen Pengampu** mengelola kelas, materi, tugas, presensi, quiz, penilaian akhir berbobot, pengumuman, gamifikasi kelas, serta pemantauan mahasiswa berisiko melalui portal **Clarity E-Learning**.

---

## 1. Alur Pengelolaan Kelas Dosen

```mermaid
flowchart TD
    A["Login Dosen\n(login.php)"] --> B["Dashboard Dosen\n(dashboard-dosen.php)"]
    B --> C["Kelola Mata Kuliah 5-Tab\n(course-manage.php)"]
    C --> D["Pertemuan & Materi\n(material-upload.php)"]
    C --> E["Buat Tugas & Cek Pengumpulan\n(submissions.php)"]
    C --> F["Buka/Tutup Sesi Presensi\n(attendance-manage.php)"]
    C --> G["Buat Quiz & Bank Soal\n(quiz-builder.php)"]
    E --> H["Penilaian, Bobot 100% & Ekspor CSV\n(grading.php)"]
    G --> H
    B --> I["Pantau Mahasiswa Berisiko\n(At-Risk Panel)"]
    B --> J["Pengumuman & Gamifikasi Kelas\n(announcement.php / gamification-manage.php)"]
```

---

## 2. Masuk Akun & Dashboard Dosen (`dashboard-dosen.php`)

1. Masuk melalui `login.php` menggunakan **NIP** (contoh demo: `5811995177`) atau email dosen dengan kata sandi `rahasia123`.
2. **Dashboard Dosen** menampilkan:
   - **Ringkasan Kelas yang Diampu:** kartu setiap mata kuliah beserta jumlah mahasiswa terdaftar dan jadwal pertemuan.
   - **Antrean Tugas Belum Dinilai:** daftar pengumpulan mahasiswa yang menunggu penilaian agar dapat langsung ditindaklanjuti.
   - **Panel Indikator Mahasiswa Berisiko (*At-Risk Students*):** mendeteksi mahasiswa pada kelas yang Anda ampu berdasarkan aturan terkonfigurasi di `config/at_risk.php`:
     - Jarang login (`> 7` hari tidak aktif atau belum pernah login).
     - Sering terlambat / melewatkan tugas (`>= 2` tugas terlambat atau belum dikumpulkan melewati tenggat).
     - Nilai komponen rata-rata rendah (`< 60`) atau persentase kehadiran di bawah ambang minimum (`< 75%`).

---

## 3. Kelola Mata Kuliah Terpadu (`course-manage.php`)

Halaman **Kelola Mata Kuliah** menyediakan pengelolaan satu pintu melalui 5 tab:
1. **Tab Pertemuan:** tambah pertemuan baru (nomor pertemuan, tanggal, topik, dan deskripsi).
2. **Tab Materi:** lihat materi per pertemuan, tambah berkas/tautan baru, atau hapus materi lama.
3. **Tab Tugas:** buat tugas baru lengkap dengan tenggat waktu, pilihan metode pengumpulan (`Izinkan File` dan/atau `Izinkan Tautan`), bobot, serta nilai maksimal.
4. **Tab Presensi:** buka sesi presensi baru untuk pertemuan tertentu atau tutup sesi yang masih terbuka.
5. **Tab Peserta:** lihat seluruh mahasiswa terdaftar, daftarkan mahasiswa baru menggunakan **NIM** (`POST /courses/{id}/enrollments`), atau keluarkan peserta dari kelas (`DELETE /courses/{id}/enrollments/{user_id}`).

Untuk unggah materi cepat lintas mata kuliah, Anda juga dapat menggunakan halaman khusus **Upload Materi** (`material-upload.php`). Batas ukuran unggahan berkas adalah **10 MB** per berkas; untuk video pembelajaran gunakan tipe **Tautan (`link`)**.

---

## 4. Pembuatan Quiz, Bank Soal & Koreksi Esai (`quiz-builder.php`, `quiz-result.php`)

1. Buka menu **Buat Quiz & Soal** (`quiz-builder.php`), pilih mata kuliah, lalu isi metadata quiz: judul, pertemuan terkait (opsional), waktu buka (`open_at`), waktu tutup (`close_at`), durasi pengerjaan (menit), batas percobaan (`max_attempts`), dan opsi acak soal (`shuffle`).
2. Tambahkan butir soal pada quiz tersebut:
   - **Pilihan Ganda (`pg`):** isi teks pertanyaan, poin, dan daftar opsi jawaban beserta penanda kunci jawaban benar. Soal PG dinilai otomatis oleh server saat mahasiswa mengumpulkan quiz.
   - **Esai (`esai`):** isi teks pertanyaan dan bobot poin maksimal.
3. Pada daftar percobaan mahasiswa (*Attempts*), klik hasil pengerjaan mahasiswa (`quiz-result.php`) untuk memberikan nilai serta catatan koreksi pada soal bertipe **Esai** (`PUT /answers/{id}/grade`). Total skor percobaan otomatis diperbarui.

---

## 5. Daftar Pengumpulan, Penilaian & Ekspor CSV (`submissions.php`, `grading.php`)

1. **Pengumpulan Tugas (`submissions.php`):** pilih mata kuliah dan tugas untuk melihat daftar mahasiswa yang sudah maupun belum mengumpulkan, lengkap dengan penanda **Tepat Waktu**, **Terlambat**, atau **Sudah Dinilai**, serta tombol unduh berkas / buka tautan jawaban.
2. **Penilaian Tugas & Rekap Kelas (`grading.php`):**
   - Beri nilai dan umpan balik untuk setiap pengumpulan tugas mahasiswa (`PUT /submissions/{id}/grade`).
   - Input nilai komponen manual seperti **UTS** dan **UAS** per mahasiswa (`PUT /courses/{id}/grades/students/{user_id}/components`).
   - Atur **Bobot Penilaian Komponen** (Tugas, Quiz, UTS, UAS, Kehadiran) dengan syarat total jumlah bobot wajib tepat **100%**.
   - Klik **Ekspor CSV** untuk mengunduh rekap nilai kelas dalam format CSV UTF-8 (`GET /courses/{id}/grades/export`).

---

## 6. Kelola Presensi (`attendance-manage.php`)

1. Pilih mata kuliah dan pertemuan pada halaman **Kelola Presensi**.
2. Klik **Buka Sesi Presensi** untuk mengizinkan mahasiswa melakukan check-in mandiri (Anda dapat menambahkan kode *passcode* opsional agar hanya mahasiswa di kelas yang dapat mengisi).
3. Pantau daftar kehadiran secara langsung, lakukan koreksi status manual (`Hadir`, `Izin`, `Sakit`, `Alpa`) apabila ada mahasiswa berhalangan dengan surat keterangan, lalu klik **Tutup Sesi** setelah perkuliahan selesai.

---

## 7. Pengumuman, Diskusi & Gamifikasi Dosen

- **Pengumuman (`announcement.php`):** kirim pengumuman resmi ke seluruh mahasiswa peserta suatu mata kuliah; notifikasi langsung masuk ke pusat notifikasi mahasiswa.
- **Diskusi (`chat.php`):** berkomunikasi melalui grup diskusi mata kuliah atau pesan langsung dengan mahasiswa bimbingan.
- **Gamifikasi (`gamification-manage.php`):** atur besaran poin XP khusus untuk mata kuliah Anda (XP Presensi, XP Tugas Dasar, Bonus XP Tepat Waktu, dan XP Selesai Quiz) serta buat atau hapus **Badge Kustom** mata kuliah.
- **Preferensi Aplikasi (`profile.php`):** atur **Mode Hemat Data** atau **Mode Gelap** melalui tombol cepat topbar maupun halaman Profil & Preferensi.
