<?php

declare(strict_types=1);

$basePrefix = $basePrefix ?? '.';
$assetPrefix = $basePrefix === '..' ? '../' : '';
$pageTitle = 'Kirim Pengumuman';
$pageDescription = 'Kirim pengumuman atau pemberitahuan ke seluruh mahasiswa peserta mata kuliah.';
$rootPath = dirname(__DIR__);
?>
<!DOCTYPE html>
<html lang="id" class="overflow-x-clip">
<head>
  <?php require $rootPath . '/src/Views/partials/head.php'; ?>
</head>
<body class="overflow-x-clip" data-role="dosen" data-base="<?= htmlspecialchars($basePrefix, ENT_QUOTES, 'UTF-8') ?>" data-page="announcement" data-title="Kirim Pengumuman" data-subtitle="Broadcast notifikasi ke seluruh peserta mata kuliah">
  <div id="page-content" class="space-y-6 max-w-3xl">

    <section class="clarity-card hallmark-reveal p-6 space-y-5">
      <div>
        <h1 class="text-xl sm:text-2xl font-extrabold text-ink m-0">Kirim Pengumuman Kelas</h1>
        <p class="text-sm text-muted m-0 mt-1">Pengumuman langsung muncul di lonceng notifikasi semua mahasiswa terdaftar pada mata kuliah terpilih.</p>
      </div>

      <div id="announcement-alert" class="clarity-alert text-sm" role="status" hidden></div>

      <form id="announcement-form" class="space-y-4">
        <div>
          <label for="ann-course" class="block text-sm font-semibold text-ink mb-1.5">Mata Kuliah <span class="text-accent">*</span></label>
          <select id="ann-course" name="course_id" class="clarity-input w-full text-sm" required>
            <option value="">Memuat mata kuliah…</option>
          </select>
        </div>

        <div>
          <label for="ann-title" class="block text-sm font-semibold text-ink mb-1.5">Judul Pengumuman <span class="text-accent">*</span></label>
          <input id="ann-title" name="title" type="text" maxlength="200" class="clarity-input w-full text-sm" placeholder="Contoh: Perubahan Jadwal Pertemuan 10" required>
        </div>

        <div>
          <label for="ann-body" class="block text-sm font-semibold text-ink mb-1.5">Isi Pengumuman <span class="text-accent">*</span></label>
          <textarea id="ann-body" name="body" rows="5" maxlength="5000" class="clarity-input w-full text-sm" placeholder="Tulis pesan pengumuman yang jelas untuk seluruh peserta kelas…" required></textarea>
        </div>

        <div class="flex items-center justify-end gap-3 pt-2">
          <button type="submit" id="btn-send-announcement" class="clarity-btn clarity-btn-primary">Kirim Pengumuman</button>
        </div>
      </form>
    </section>

  </div>

  <script src="<?= $assetPrefix ?>assets/js/api.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/auth.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/layout.js?v=17"></script>
  <script src="<?= $assetPrefix ?>assets/js/ui-helpers.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/announcement.js?v=1"></script>
</body>
</html>
