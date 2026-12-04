<?php

declare(strict_types=1);

$basePrefix = $basePrefix ?? '.';
$assetPrefix = $basePrefix === '..' ? '../' : '';
$pageTitle = 'Pengaturan Gamifikasi';
$pageDescription = 'Atur poin XP aktivitas perkuliahan dan kelola badge khusus per mata kuliah.';
$rootPath = dirname(__DIR__);
?>
<!DOCTYPE html>
<html lang="id" class="overflow-x-clip">
<head>
  <?php require $rootPath . '/src/Views/partials/head.php'; ?>
</head>
<body class="overflow-x-clip" data-role="dosen" data-base="<?= htmlspecialchars($basePrefix, ENT_QUOTES, 'UTF-8') ?>" data-page="gamification-manage" data-title="Gamifikasi Dosen" data-subtitle="Atur poin XP aktivitas belajar dan badge per mata kuliah">
  <div id="page-content" class="space-y-6">

    <!-- Header Pilih Mata Kuliah -->
    <section class="clarity-card hallmark-reveal p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-xl sm:text-2xl font-extrabold text-ink m-0">Pengaturan Gamifikasi Kelas</h1>
        <p class="text-sm text-muted m-0 mt-1">Perubahan poin XP langsung berlaku pada aktivitas baru mahasiswa. Keterlambatan tidak pernah mengurangi XP.</p>
      </div>
      <div class="w-full sm:w-80">
        <label for="gamif-course-select" class="sr-only">Pilih mata kuliah</label>
        <select id="gamif-course-select" class="clarity-input text-sm w-full">
          <option value="">Memuat mata kuliah…</option>
        </select>
      </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Pengaturan Poin XP -->
      <section class="lg:col-span-6 clarity-card p-6 space-y-4">
        <div>
          <h2 class="text-lg font-extrabold text-ink m-0">Aturan Poin XP Aktivitas</h2>
          <p id="gamif-rules-status" class="text-xs text-muted m-0 mt-1">Memuat konfigurasi poin…</p>
        </div>

        <form id="gamif-rules-form" class="space-y-4">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="xp-attendance" class="block text-xs font-semibold text-ink mb-1">Presensi Hadir (XP)</label>
              <input id="xp-attendance" name="xp_attendance" type="number" min="0" max="500" class="clarity-input text-sm w-full" required>
            </div>
            <div>
              <label for="xp-quiz" class="block text-xs font-semibold text-ink mb-1">Quiz Selesai (XP)</label>
              <input id="xp-quiz" name="xp_quiz_complete" type="number" min="0" max="500" class="clarity-input text-sm w-full" required>
            </div>
            <div>
              <label for="xp-sub-base" class="block text-xs font-semibold text-ink mb-1">Tugas Dasar / Terlambat (XP)</label>
              <input id="xp-sub-base" name="xp_submission_base" type="number" min="0" max="500" class="clarity-input text-sm w-full" required>
            </div>
            <div>
              <label for="xp-sub-bonus" class="block text-xs font-semibold text-ink mb-1">Bonus Tugas Tepat Waktu (+XP)</label>
              <input id="xp-sub-bonus" name="xp_submission_ontime_bonus" type="number" min="0" max="500" class="clarity-input text-sm w-full" required>
            </div>
          </div>

          <div id="gamif-ontime-preview" class="p-3 rounded-xl bg-[var(--color-surface-subtle)] text-xs text-muted">
            Tugas tepat waktu memperoleh <strong>30 XP</strong> (10 dasar + 20 bonus); tugas terlambat tetap mendapat <strong>10 XP</strong> tanpa pengurangan.
          </div>

          <button type="submit" id="btn-save-gamif-rules" class="clarity-btn clarity-btn-primary clarity-btn-sm">Simpan Aturan Poin</button>
        </form>
      </section>

      <!-- Kelola Badge Mata Kuliah -->
      <section class="lg:col-span-6 clarity-card p-6 space-y-4">
        <div>
          <h2 class="text-lg font-extrabold text-ink m-0">Badge Mata Kuliah</h2>
          <p class="text-xs text-muted m-0 mt-1">Tambahkan badge apresiasi khusus untuk kelas ini.</p>
        </div>

        <form id="gamif-badge-form" class="space-y-3 pb-4 border-b border-[var(--color-border-subtle)]">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label for="badge-name" class="block text-xs font-semibold text-ink mb-1">Nama Badge <span class="text-accent">*</span></label>
              <input id="badge-name" type="text" maxlength="100" class="clarity-input text-sm w-full" placeholder="Contoh: Pejuang Tepat Waktu" required>
            </div>
            <div>
              <label for="badge-icon" class="block text-xs font-semibold text-ink mb-1">Ikon</label>
              <select id="badge-icon" class="clarity-input text-sm w-full">
                <option value="award">Medali (Award)</option>
                <option value="trophy">Piala (Trophy)</option>
                <option value="star">Bintang (Star)</option>
                <option value="clock">Tepat Waktu (Clock)</option>
                <option value="sparkles">Kilau (Sparkles)</option>
                <option value="flame">Semangat (Flame)</option>
                <option value="check">Centang (Check)</option>
              </select>
            </div>
          </div>

          <div>
            <label for="badge-desc" class="block text-xs font-semibold text-ink mb-1">Deskripsi <span class="text-accent">*</span></label>
            <input id="badge-desc" type="text" maxlength="255" class="clarity-input text-sm w-full" placeholder="Contoh: Mengumpulkan 3 tugas sebelum tenggat di kelas ini." required>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label for="badge-criteria" class="block text-xs font-semibold text-ink mb-1">Kriteria</label>
              <select id="badge-criteria" class="clarity-input text-sm w-full">
                <option value="on_time_submissions">Tugas Tepat Waktu</option>
                <option value="perfect_quizzes">Quiz Skor Sempurna</option>
                <option value="attendance_perfect">Presensi Hadir</option>
                <option value="xp_total">Total XP</option>
                <option value="total_xp_events">Total Aktivitas Ber-XP</option>
              </select>
            </div>
            <div>
              <label for="badge-target" class="block text-xs font-semibold text-ink mb-1">Target Jumlah</label>
              <input id="badge-target" type="number" min="1" max="10000" value="3" class="clarity-input text-sm w-full" required>
            </div>
          </div>

          <button type="submit" id="btn-add-course-badge" class="clarity-btn clarity-btn-outline clarity-btn-sm">+ Tambah Badge Kelas</button>
        </form>

        <div id="gamif-badges-list" class="space-y-2.5" aria-live="polite">
          <div class="skeleton h-12 w-full"></div>
        </div>
      </section>
    </div>

  </div>

  <script src="<?= $assetPrefix ?>assets/js/api.js?v=19"></script>
  <script src="<?= $assetPrefix ?>assets/js/auth.js?v=19"></script>
  <script src="<?= $assetPrefix ?>assets/js/layout.js?v=19"></script>
  <script src="<?= $assetPrefix ?>assets/js/ui-helpers.js?v=19"></script>
  <script src="<?= $assetPrefix ?>assets/js/gamification-manage.js?v=1"></script>
</body>
</html>
