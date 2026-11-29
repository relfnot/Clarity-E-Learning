<?php

declare(strict_types=1);

$basePrefix = $basePrefix ?? '.';
$assetPrefix = $basePrefix === '..' ? '../' : '';
$pageTitle = 'Nilai & Progress';
$pageDescription = 'Rekap nilai tugas, quiz, presensi, nilai akhir berbobot, dan progress belajar per mata kuliah.';
$rootPath = dirname(__DIR__);
?>
<!DOCTYPE html>
<html lang="id" class="overflow-x-clip">
<head>
  <?php require $rootPath . '/src/Views/partials/head.php'; ?>
</head>
<body class="overflow-x-clip" data-role="mahasiswa" data-base="<?= htmlspecialchars($basePrefix, ENT_QUOTES, 'UTF-8') ?>" data-page="grades" data-title="Rekap Nilai & Progress" data-subtitle="Pantau nilai berbobot, pembanding rata-rata kelas, dan progres belajar">
  <div id="page-content" class="space-y-6">

    <!-- Pilih Mata Kuliah -->
    <section class="clarity-card hallmark-reveal p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-xl sm:text-2xl font-extrabold text-ink m-0">Nilai per Mata Kuliah</h1>
        <p class="text-sm text-muted m-0 mt-1">Komponen yang belum dinilai ditandai <em>Belum ada</em> dan tidak dihitung 0.</p>
      </div>
      <div class="w-full sm:w-80">
        <label for="grades-course-select" class="sr-only">Pilih mata kuliah</label>
        <select id="grades-course-select" class="clarity-input text-sm w-full">
          <option value="">Memuat mata kuliah…</option>
        </select>
      </div>
    </section>

    <!-- Ringkasan Nilai Akhir + Progress -->
    <section id="grades-summary-grid" class="grid grid-cols-1 md:grid-cols-3 gap-4" aria-live="polite"></section>

    <!-- Bobot & Rata-rata Komponen -->
    <section class="clarity-card p-5 space-y-4">
      <h2 class="text-lg font-bold text-ink m-0">Rincian Komponen Penilaian</h2>
      <div id="grades-components-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3"></div>
    </section>

    <!-- Daftar Nilai Tugas & Quiz -->
    <section class="grid grid-cols-1 lg:grid-cols-2 gap-5">
      <div class="clarity-card p-5 space-y-3">
        <h2 class="text-lg font-bold text-ink m-0">Nilai Tugas</h2>
        <div id="grades-assignments-list" class="space-y-2.5"></div>
      </div>
      <div class="clarity-card p-5 space-y-3">
        <h2 class="text-lg font-bold text-ink m-0">Nilai Quiz</h2>
        <div id="grades-quizzes-list" class="space-y-2.5"></div>
      </div>
    </section>

  </div>

  <script src="<?= $assetPrefix ?>assets/js/api.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/auth.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/layout.js?v=17"></script>
  <script src="<?= $assetPrefix ?>assets/js/ui-helpers.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/grades.js?v=1"></script>
</body>
</html>
