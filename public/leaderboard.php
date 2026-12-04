<?php

declare(strict_types=1);

$basePrefix = $basePrefix ?? '.';
$assetPrefix = $basePrefix === '..' ? '../' : '';
$pageTitle = 'Leaderboard Kelas';
$pageDescription = 'Papan peringkat XP per mata kuliah dengan opsi anonim dan opt-out sembunyikan peringkat.';
$rootPath = dirname(__DIR__);
?>
<!DOCTYPE html>
<html lang="id" class="overflow-x-clip">
<head>
  <?php require $rootPath . '/src/Views/partials/head.php'; ?>
</head>
<body class="overflow-x-clip" data-role="mahasiswa,dosen" data-base="<?= htmlspecialchars($basePrefix, ENT_QUOTES, 'UTF-8') ?>" data-page="leaderboard" data-title="Leaderboard Kelas" data-subtitle="Peringkat XP per mata kuliah yang ramah dengan opsi anonim &amp; opt-out">
  <div id="page-content" class="space-y-6">

    <!-- Header & Pilih Mata Kuliah -->
    <section class="clarity-card hallmark-reveal p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-xl sm:text-2xl font-extrabold text-ink m-0">Leaderboard per Kelas</h1>
        <p id="lb-subtitle" class="text-sm text-muted m-0 mt-1">Peringkat dihitung berdasarkan XP aktivitas belajar di mata kuliah ini. Keterlambatan tidak mengurangi XP.</p>
      </div>
      <div class="w-full sm:w-80">
        <label for="lb-course-select" class="sr-only">Pilih mata kuliah</label>
        <select id="lb-course-select" class="clarity-input text-sm w-full">
          <option value="">Memuat mata kuliah…</option>
        </select>
      </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <!-- Daftar Peringkat -->
      <section class="lg:col-span-8 clarity-card overflow-hidden">
        <div class="clarity-section-head">
          <div>
            <h2 id="lb-course-heading" class="text-lg font-extrabold text-ink m-0">Peringkat Kelas</h2>
            <p id="lb-my-rank-text" class="text-xs text-muted m-0">Memuat posisi peringkat…</p>
          </div>
          <span id="lb-total-badge" class="clarity-tag clarity-tag-neutral">0 peserta</span>
        </div>

        <div id="lb-hidden-notice" class="mx-5 mt-4 clarity-alert clarity-alert-info text-sm" hidden>
          Anda saat ini menyembunyikan diri dari leaderboard. Matikan opsi <strong>Sembunyikan dari Leaderboard</strong> di panel kanan bila ingin tampil kembali.
        </div>

        <div id="lb-list-container" class="p-5 space-y-2.5" aria-live="polite">
          <div class="skeleton h-14 w-full"></div>
          <div class="skeleton h-14 w-full"></div>
          <div class="skeleton h-14 w-full"></div>
        </div>
      </section>

      <!-- Panel Pengaturan Privasi (Mahasiswa) -->
      <aside id="lb-privacy-card" class="lg:col-span-4 clarity-card p-5 space-y-4">
        <div>
          <h2 class="text-base font-extrabold text-ink m-0">Privasi Leaderboard</h2>
          <p class="text-xs text-muted m-0 mt-1">Atur kenyamanan tampilan Anda di papan peringkat kelas kapan saja.</p>
        </div>

        <form id="lb-settings-form" class="space-y-4">
          <label class="flex items-start gap-3 cursor-pointer">
            <input id="setting-anon" type="checkbox" class="mt-1">
            <span class="text-sm">
              <strong class="block text-ink">Mode Anonim</strong>
              <span class="text-xs text-muted">Nama Anda tampil sebagai <em>"Anonim"</em> bagi mahasiswa lain, tetapi Anda tetap melihat posisi diri sendiri.</span>
            </span>
          </label>

          <label class="flex items-start gap-3 cursor-pointer">
            <input id="setting-hidden" type="checkbox" class="mt-1">
            <span class="text-sm">
              <strong class="block text-ink">Sembunyikan dari Leaderboard (Opt-out)</strong>
              <span class="text-xs text-muted">Anda tidak ditampilkan di papan peringkat kelas mana pun. XP dan badge tetap berjalan normal.</span>
            </span>
          </label>

          <label class="flex items-start gap-3 cursor-pointer pt-2 border-t border-[var(--color-border-subtle)]">
            <input id="setting-saver" type="checkbox" class="mt-1">
            <span class="text-sm">
              <strong class="block text-ink">Mode Hemat Data</strong>
              <span class="text-xs text-muted">Memperlambat frekuensi polling otomatis agar hemat kuota.</span>
            </span>
          </label>

          <button type="submit" id="btn-save-lb-settings" class="clarity-btn clarity-btn-primary clarity-btn-sm w-full">Simpan Pengaturan</button>
        </form>
      </aside>

      <!-- Panel Reward Nilai Leaderboard (Khusus Dosen) -->
      <aside id="lb-lecturer-reward-card" class="lg:col-span-4 clarity-card p-5 space-y-4" hidden>
        <div>
          <h2 class="text-base font-extrabold text-ink m-0">Reward Nilai Peringkat Teratas</h2>
          <p class="text-xs text-muted m-0 mt-1">Berikan tambahan nilai akhir (0 sampai 20 poin) kepada peringkat teratas atau per mahasiswa pada daftar.</p>
        </div>

        <form id="lb-top-reward-form" class="space-y-3">
          <div class="grid grid-cols-3 gap-2">
            <div>
              <label for="reward-rank-1" class="block text-xs font-semibold text-ink mb-1">Juara #1</label>
              <input id="reward-rank-1" type="number" min="0" max="20" step="0.5" value="5" class="clarity-input text-sm">
            </div>
            <div>
              <label for="reward-rank-2" class="block text-xs font-semibold text-ink mb-1">Juara #2</label>
              <input id="reward-rank-2" type="number" min="0" max="20" step="0.5" value="3" class="clarity-input text-sm">
            </div>
            <div>
              <label for="reward-rank-3" class="block text-xs font-semibold text-ink mb-1">Juara #3</label>
              <input id="reward-rank-3" type="number" min="0" max="20" step="0.5" value="2" class="clarity-input text-sm">
            </div>
          </div>

          <div>
            <label for="reward-note" class="block text-xs font-semibold text-ink mb-1">Catatan Reward</label>
            <input id="reward-note" type="text" maxlength="255" value="Reward peringkat teratas leaderboard" class="clarity-input text-sm">
          </div>

          <button type="submit" id="btn-apply-top-rewards" class="clarity-btn clarity-btn-primary clarity-btn-sm w-full">Beri Reward Top 3</button>
        </form>
      </aside>
    </div>

  </div>

  <script src="<?= $assetPrefix ?>assets/js/api.js?v=19"></script>
  <script src="<?= $assetPrefix ?>assets/js/auth.js?v=19"></script>
  <script src="<?= $assetPrefix ?>assets/js/layout.js?v=19"></script>
  <script src="<?= $assetPrefix ?>assets/js/ui-helpers.js?v=19"></script>
  <script src="<?= $assetPrefix ?>assets/js/leaderboard.js?v=2"></script>
</body>
</html>
