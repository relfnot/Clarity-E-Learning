<?php

declare(strict_types=1);

$basePrefix = $basePrefix ?? '.';
$assetPrefix = $basePrefix === '..' ? '../' : '';
$pageTitle = 'Penilaian & Bobot Nilai';
$pageDescription = 'Beri nilai tugas mahasiswa, input UTS/UAS, atur bobot komponen, dan ekspor rekap nilai kelas.';
$rootPath = dirname(__DIR__);
?>
<!DOCTYPE html>
<html lang="id" class="overflow-x-clip">
<head>
  <?php require $rootPath . '/src/Views/partials/head.php'; ?>
</head>
<body class="overflow-x-clip" data-role="dosen" data-base="<?= htmlspecialchars($basePrefix, ENT_QUOTES, 'UTF-8') ?>" data-page="grading" data-title="Penilaian Tugas & Nilai" data-subtitle="Nilai pengumpulan mahasiswa, atur bobot komponen, dan pantau rekap kelas">
  <div id="page-content" class="space-y-6">

    <!-- Header Filter Mata Kuliah & Tab -->
    <section class="clarity-card hallmark-reveal p-5 space-y-4">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
          <h1 class="text-xl sm:text-2xl font-extrabold text-ink m-0">Penilaian & Rekap Nilai Kelas</h1>
          <p class="text-sm text-muted m-0 mt-1">Pilih mata kuliah untuk menilai tugas, mengisi UTS/UAS, atau mengatur bobot penilaian (total wajib 100%).</p>
        </div>
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
          <label for="grading-course-select" class="sr-only">Pilih mata kuliah</label>
          <select id="grading-course-select" class="clarity-input text-sm sm:w-72">
            <option value="">Memuat mata kuliah…</option>
          </select>
          <button type="button" id="btn-export-grades-csv" class="clarity-btn clarity-btn-outline clarity-btn-sm shrink-0">
            Ekspor CSV
          </button>
        </div>
      </div>

      <div class="filter-tab-group pt-2 border-t border-[var(--color-border-subtle)]" role="tablist" aria-label="Bagian penilaian">
        <button type="button" class="filter-tab-btn is-active" data-grade-tab="submissions" role="tab" aria-selected="true">Penilaian Tugas</button>
        <button type="button" class="filter-tab-btn" data-grade-tab="recap" role="tab" aria-selected="false">Rekap Kelas &amp; UTS/UAS</button>
        <button type="button" class="filter-tab-btn" data-grade-tab="weights" role="tab" aria-selected="false">Pengaturan Bobot</button>
      </div>
    </section>

    <!-- Tab 1: Penilaian Tugas -->
    <section id="tab-panel-submissions" class="clarity-card p-5 space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h2 class="text-lg font-bold text-ink m-0">Daftar Pengumpulan Tugas</h2>
          <p class="text-xs text-muted m-0">Nilai yang disimpan otomatis mengirim notifikasi <em>nilai keluar</em> ke mahasiswa.</p>
        </div>
        <select id="grading-assignment-select" class="clarity-input text-sm sm:w-80">
          <option value="">Pilih tugas…</option>
        </select>
      </div>
      <div id="grading-submissions-container" aria-live="polite"></div>
    </section>

    <!-- Tab 2: Rekap Kelas & UTS/UAS -->
    <section id="tab-panel-recap" class="clarity-card p-5 space-y-4" hidden>
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h2 class="text-lg font-bold text-ink m-0">Rekap Nilai Seluruh Mahasiswa</h2>
          <p id="grading-recap-summary" class="text-xs text-muted m-0">Memuat rata-rata kelas…</p>
        </div>
      </div>
      <div id="grading-recap-container" class="overflow-x-auto" aria-live="polite"></div>
    </section>

    <!-- Tab 3: Pengaturan Bobot -->
    <section id="tab-panel-weights" class="clarity-card p-5 space-y-4" hidden>
      <div>
        <h2 class="text-lg font-bold text-ink m-0">Bobot Komponen Penilaian</h2>
        <p class="text-xs text-muted m-0">Jumlah bobot Tugas, Quiz, Presensi, UTS, dan UAS wajib tepat <strong>100%</strong>.</p>
      </div>
      <form id="grade-weights-form" class="space-y-4 max-w-2xl">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
          <div>
            <label for="weight-tugas" class="block text-xs font-semibold text-ink mb-1">Tugas (%)</label>
            <input id="weight-tugas" name="tugas" type="number" min="0" max="100" step="0.5" class="clarity-input text-sm" required>
          </div>
          <div>
            <label for="weight-quiz" class="block text-xs font-semibold text-ink mb-1">Quiz (%)</label>
            <input id="weight-quiz" name="quiz" type="number" min="0" max="100" step="0.5" class="clarity-input text-sm" required>
          </div>
          <div>
            <label for="weight-presensi" class="block text-xs font-semibold text-ink mb-1">Presensi (%)</label>
            <input id="weight-presensi" name="presensi" type="number" min="0" max="100" step="0.5" class="clarity-input text-sm" required>
          </div>
          <div>
            <label for="weight-uts" class="block text-xs font-semibold text-ink mb-1">UTS (%)</label>
            <input id="weight-uts" name="uts" type="number" min="0" max="100" step="0.5" class="clarity-input text-sm" required>
          </div>
          <div>
            <label for="weight-uas" class="block text-xs font-semibold text-ink mb-1">UAS (%)</label>
            <input id="weight-uas" name="uas" type="number" min="0" max="100" step="0.5" class="clarity-input text-sm" required>
          </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
          <div id="weight-total-indicator" class="text-sm font-bold text-ink">Total: 100%</div>
          <button type="submit" id="btn-save-weights" class="clarity-btn clarity-btn-primary clarity-btn-sm">Simpan Bobot</button>
        </div>
      </form>
    </section>

  </div>

  <script src="<?= $assetPrefix ?>assets/js/api.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/auth.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/layout.js?v=17"></script>
  <script src="<?= $assetPrefix ?>assets/js/ui-helpers.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/grading.js?v=1"></script>
</body>
</html>
