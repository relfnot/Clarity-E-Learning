# Panduan Pengguna Mahasiswa — Clarity E-Learning

Panduan ini menjelaskan alur penggunaan portal **Clarity E-Learning** bagi mahasiswa mulai dari masuk akun, mengakses materi, mengumpulkan tugas, mengisi presensi, mengerjakan quiz berwaktu, memantau nilai, hingga menggunakan fitur gamifikasi, diskusi, dan mode hemat data/PWA.

---

## 1. Alur Belajar Mahasiswa

```mermaid
flowchart LR
    A["Login Akun Kampus\n(login.php)"] --> B["Dashboard Mahasiswa\n(dashboard.php)"]
    B --> C["Mata Kuliah & Materi\n(courses.php / course-detail.php)"]
    B --> D["Tugas & Pengumpulan\n(assignment.php)"]
    B --> E["Presensi Pertemuan\n(attendance.php)"]
    B --> F["Quiz Berwaktu\n(quiz-intro -> quiz-attempt -> quiz-result)"]
    C --> G["Progress & Nilai\n(grades.php)"]
    D --> G
    E --> G
    F --> G
    G --> H["XP, Badge & Leaderboard\n(profile.php / leaderboard.php)"]
```

---

## 2. Masuk Akun & Navigasi Dasar

1. Buka halaman `login.php` di browser.
2. Masukkan **NIM** (contoh: `24.N1.0026`), **Email kampus**, atau **NIP**, beserta **Kata Sandi** (`rahasia123` pada akun demo), lalu klik **Masuk**.
3. Setelah berhasil masuk, aplikasi mengarahkan Anda ke **Dashboard Mahasiswa** (`dashboard.php`).
4. Pada bilah atas (*topbar*), Anda dapat menggunakan:
   - **Pencarian Cepat:** ketik nama menu atau mata kuliah lalu tekan `Enter`.
   - **Mode Hemat Data (ikon petir):** mematikan animasi, menyembunyikan ilustrasi dekoratif, dan memperlambat polling otomatis agar hemat kuota.
   - **Ubah Tema (ikon matahari):** beralih antara Mode Terang dan Mode Gelap.
   - **Notifikasi (ikon lonceng):** melihat jumlah pengingat/pemberitahuan belum dibaca.

---

## 3. Dashboard Mahasiswa (`dashboard.php`)

Dashboard menampilkan ringkasan terpadu dalam satu layar:
- **Banner Selamat Datang & Strip XP:** menampilkan sapaan, level saat ini, total XP, serta tombol cepat **Kumpulkan Tugas** dan **Isi Presensi**.
- **Mata Kuliah Kamu:** daftar kartu mata kuliah aktif lengkap dengan persentase kemajuan belajar (*progress bar*).
- **Grafik Perbandingan Nilai:** membandingkan rata-rata nilai Anda terhadap rata-rata kelas per mata kuliah.
- **Mini Kalender & Tugas Minggu Ini:** menampilkan tugas yang mendekati tenggat beserta label kedekatan waktu (`J3` untuk H-3 jam, `H-1`, `H-3`, atau `Normal`).
- **Notifikasi Terbaru:** 5 pemberitahuan terakhir beserta tautan ke halaman `notifications.php`.

---

## 4. Mata Kuliah & Akses Materi (`courses.php`, `course-detail.php`)

1. Buka menu **Mata Kuliah** untuk melihat seluruh kelas yang Anda ikuti pada semester aktif. Gunakan filter semester atau kotak pencarian untuk menyaring daftar.
2. Klik salah satu mata kuliah untuk membuka halaman detail (`course-detail.php`) yang berisi:
   - **Daftar Pertemuan & Materi:** klik tombol unduh pada materi berkas (PDF/slide/dokumen) atau buka tautan video eksternal. Setiap materi yang Anda buka otomatis tercatat (`Sudah diakses`) dan langsung memperbarui persentase progress mata kuliah.
   - **Daftar Tugas:** status pengumpulan (`Belum`, `Tepat Waktu`, `Terlambat`, `Dinilai`) beserta tautan ke pengumpulan tugas.
   - **Daftar Peserta:** daftar rekan mahasiswa yang mengambil kelas yang sama.

---

## 5. Pengumpulan Tugas (`assignment.php`)

1. Buka menu **Tugas** dan pilih tab filter (*Semua*, *Belum Dikumpulkan*, *Sudah Dikumpulkan*, atau *Terlambat*) maupun filter mata kuliah.
2. Klik tugas yang ingin dikerjakan untuk melihat deskripsi, tenggat waktu WIB, serta ketentuan pengumpulan (`File` dan/atau `Tautan`).
3. Unggah berkas jawaban (ukuran maksimal **10 MB**, format `pdf`, `doc`, `docx`, `ppt`, `pptx`, `xls`, `xlsx`, `zip`, `jpg`, `jpeg`, `png`, `txt`) dan/atau tempel tautan dokumen/repositori, lalu klik **Kirim Tugas**.
4. Sistem menandai status `Tepat Waktu` atau `Terlambat` berdasarkan waktu server saat pengiriman. Keterlambatan **tidak mengurangi XP** Anda (tetap memperoleh XP dasar apabila nilai/pengumpulan tercatat, hanya tanpa bonus XP tepat waktu).

---

## 6. Presensi Perkuliahan (`attendance.php`)

1. Buka menu **Presensi** dan pilih mata kuliah.
2. Jika dosen membuka sesi presensi berstatus **Terbuka (`open`)**, tombol **Isi Presensi Sekarang** akan aktif. Masukkan kode presensi (*passcode*) apabila dosen mengaktifkannya, lalu kirim.
3. Setiap pertemuan hanya dapat diisi **1 kali** per mahasiswa. Rekap persentase kehadiran dan riwayat status (`Hadir`, `Izin`, `Sakit`, `Alpa`) tampil langsung di bawahnya.

---

## 7. Pengerjaan Quiz Berwaktu (`quiz-intro.php`, `quiz-attempt.php`, `quiz-result.php`)

```mermaid
sequenceDiagram
    participant M as Mahasiswa
    participant UI as Browser (quiz-attempt.js)
    participant API as REST API (/api/v1)
    M->>UI: Klik "Mulai Quiz" di quiz-intro.php
    UI->>API: POST /quizzes/{id}/attempts
    API-->>UI: Mengembalikan expires_at & daftar soal (tanpa kunci)
    loop Selama Waktu Berjalan
        M->>UI: Pilih jawaban PG / ketik Esai
        UI->>API: PUT /attempts/{id}/answers (Autosave berkala)
    end
    M->>UI: Klik "Kumpulkan Quiz" (atau waktu expires_at habis)
    UI->>API: POST /attempts/{id}/submit
    API-->>UI: Skor PG otomatis & redirect ke quiz-result.php
```

1. Buka **Quiz** (`quiz-intro.php`) untuk memeriksa rentang waktu buka/tutup, durasi menit, dan sisa kesempatan percobaan (`max_attempts`).
2. Klik **Mulai Quiz** untuk masuk ke `quiz-attempt.php`. Penghitung waktu mundur mengikuti waktu server (`expires_at`), dan jawaban Anda tersimpan otomatis (*autosave*) saat berpindah soal.
3. Setelah klik **Kumpulkan Quiz** (atau otomatis terkumpul saat waktu habis), skor Pilihan Ganda langsung muncul di `quiz-result.php`. Untuk soal Esai, nilai akhir diperbarui setelah dosen menyelesaikan koreksi esai.

---

## 8. Rekap Nilai, Kalender, Notifikasi & Diskusi

- **Nilai (`grades.php`):** menampilkan rincian nilai per komponen (Tugas, Quiz, UTS, UAS, Kehadiran), bobot persentase masing-masing komponen, dan **Nilai Akhir** per mata kuliah.
- **Kalender (`calendar.php`):** menampilkan agenda jadwal kuliah mingguan, tenggat tugas, dan jadwal quiz dalam tampilan kalender terpadu.
- **Notifikasi (`notifications.php`):** daftar pemberitahuan tugas baru, pengumuman dosen, nilai keluar, pencapaian badge, dan pengingat deadline (`H-3`, `H-1`, `H-3 jam`).
- **Diskusi (`chat.php`):** tab **Grup Mata Kuliah** untuk diskusi sekelas dan tab **Kontak** untuk pesan langsung dengan dosen atau sesama mahasiswa. Interval pembaruan pesan berjalan setiap 4 detik pada mode normal dan otomatis melambat ke 15 detik saat Mode Hemat Data aktif.

---

## 9. Gamifikasi, Leaderboard & Dukungan Offline (PWA)

- **Profil & Pencapaian (`profile.php`):** menampilkan total XP, tingkat Level saat ini (Level 1 *Pemula* hingga Level 6 *Legenda*), daftar Badge yang sudah diraih maupun yang masih terkunci, riwayat perolehan XP, serta panel **Preferensi Aplikasi & Privasi**.
- **Leaderboard Kelas (`leaderboard.php`):** menampilkan peringkat XP per mata kuliah. Anda dapat mengaktifkan **Mode Anonim** (nama Anda tampil sebagai *"Anonim"* bagi mahasiswa lain, sementara Anda tetap melihat posisi diri sendiri) atau **Sembunyikan dari Leaderboard (Opt-out)** kapan saja tanpa memengaruhi XP maupun badge Anda.
- **PWA & Mode Offline:** pada browser modern (Chrome/Edge/Android), Clarity dapat dipasang ke layar utama (*Install App*). Jika koneksi internet terputus saat berpindah halaman, Service Worker menampilkan halaman fallback `offline.php` dengan tombol **Coba Muat Ulang**.
