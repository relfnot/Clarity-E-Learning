<?php

declare(strict_types=1);

$basePrefix = $basePrefix ?? '.';
$assetPrefix = $basePrefix === '..' ? '../' : '';
$pageTitle = 'Profil & Pencapaian';
$pageDescription = 'Ringkasan profil pengguna, perolehan XP, level belajar, dan daftar badge Clarity E-Learning.';
$rootPath = dirname(__DIR__);
?>
<!DOCTYPE html>
<html lang="id" class="overflow-x-clip">
<head>
  <?php require $rootPath . '/src/Views/partials/head.php'; ?>
</head>
<body class="overflow-x-clip" data-role="mahasiswa,dosen" data-base="<?= htmlspecialchars($basePrefix, ENT_QUOTES, 'UTF-8') ?>" data-page="profile" data-title="Profil & Pencapaian" data-subtitle="XP, level belajar, dan koleksi badge">
  <div id="page-content" class="space-y-6">
    <section id="profile-summary-card" class="clarity-card hallmark-reveal p-6" aria-live="polite">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-4 min-w-0">
          <span class="avatar-chip w-14 h-14 text-base" data-shell-user-initials aria-hidden="true">CL</span>
          <div class="min-w-0 space-y-1">
            <h1 class="text-xl font-extrabold text-ink m-0 truncate" data-user-full-name>Memuat Profil…</h1>
            <div class="text-sm text-muted font-mono tabular-nums" data-user-nim>-</div>
          </div>
        </div>
        <div id="profile-level-pill" class="clarity-tag clarity-tag-info self-start sm:self-center">Level 1 • Pemula</div>
      </div>

      <div class="mt-5 pt-5 border-t border-[var(--color-border-subtle)] space-y-2">
        <div class="flex items-center justify-between text-sm">
          <span class="font-bold text-ink" id="profile-xp-total">0 XP</span>
          <span class="text-xs text-muted" id="profile-xp-next">Memuat progres level…</span>
        </div>
        <div class="xp-bar-track w-full h-2.5">
          <div id="profile-xp-fill" class="xp-bar-fill" style="width: 0%"></div>
        </div>
      </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
      <section class="lg:col-span-7 clarity-card hallmark-reveal stagger-1 overflow-hidden">
        <div class="clarity-section-head">
          <div>
            <h2 class="text-lg font-extrabold text-ink m-0">Koleksi Badge</h2>
            <p class="text-xs text-muted m-0">Pencapaian otomatis dari ketepatan waktu, quiz, dan kehadiran</p>
          </div>
          <span id="profile-badge-count" class="clarity-tag clarity-tag-neutral">0 / 0</span>
        </div>
        <div id="profile-badges-grid" class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4" aria-live="polite">
          <div class="skeleton h-20 w-full"></div>
          <div class="skeleton h-20 w-full"></div>
        </div>
      </section>

      <div class="lg:col-span-5 space-y-6">
        <section id="profile-settings-card" class="clarity-card hallmark-reveal stagger-2 overflow-hidden">
          <div class="clarity-section-head">
            <div>
              <h2 class="text-base font-extrabold text-ink m-0">Preferensi Aplikasi &amp; Privasi</h2>
              <p class="text-xs text-muted m-0">Pengaturan tampilan, hemat data, dan privasi peringkat kelas</p>
            </div>
          </div>
          <form id="profile-settings-form" class="p-5 space-y-4">
            <label class="flex items-start gap-3 cursor-pointer">
              <input id="prof-setting-saver" type="checkbox" class="mt-1">
              <span class="text-sm">
                <strong class="block text-ink">Mode Hemat Data</strong>
                <span class="text-xs text-muted">Mematikan animasi, menyembunyikan ilustrasi dekoratif, dan memperlambat polling otomatis (chat 15 detik).</span>
              </span>
            </label>

            <label class="flex items-start gap-3 cursor-pointer">
              <input id="prof-setting-dark" type="checkbox" class="mt-1">
              <span class="text-sm">
                <strong class="block text-ink">Mode Gelap</strong>
                <span class="text-xs text-muted">Gunakan palet permukaan gelap yang nyaman di ruang redup.</span>
              </span>
            </label>

            <div id="prof-privacy-group" class="space-y-4 pt-3 border-t border-[var(--color-border-subtle)]">
              <label class="flex items-start gap-3 cursor-pointer">
                <input id="prof-setting-anon" type="checkbox" class="mt-1">
                <span class="text-sm">
                  <strong class="block text-ink">Mode Anonim Leaderboard</strong>
                  <span class="text-xs text-muted">Tampil sebagai <em>Anonim</em> bagi mahasiswa lain di papan peringkat kelas.</span>
                </span>
              </label>

              <label class="flex items-start gap-3 cursor-pointer">
                <input id="prof-setting-hidden" type="checkbox" class="mt-1">
                <span class="text-sm">
                  <strong class="block text-ink">Sembunyikan dari Leaderboard</strong>
                  <span class="text-xs text-muted">Keluar dari daftar papan peringkat kelas tanpa menghentikan perolehan XP.</span>
                </span>
              </label>
            </div>

            <button type="submit" id="btn-save-profile-settings" class="clarity-btn clarity-btn-primary clarity-btn-sm w-full">Simpan Preferensi</button>
          </form>
        </section>

        <section class="clarity-card hallmark-reveal stagger-2 overflow-hidden">
          <div class="clarity-section-head">
            <h2 class="text-base font-extrabold text-ink m-0">Riwayat Perolehan XP</h2>
          </div>
          <div id="profile-xp-history" class="divide-y divide-[var(--color-border-subtle)]" aria-live="polite">
            <div class="p-5"><div class="skeleton h-4 w-3/4"></div></div>
          </div>
        </section>

        <section class="clarity-card hallmark-reveal stagger-3 overflow-hidden">
          <div class="clarity-section-head">
            <h2 class="text-base font-extrabold text-ink m-0">Tingkatan Level</h2>
          </div>
          <div id="profile-levels-roadmap" class="p-5 space-y-2 text-sm"></div>
        </section>
      </div>
    </div>
  </div>

  <script src="<?= $assetPrefix ?>assets/js/api.js?v=18"></script>
  <script src="<?= $assetPrefix ?>assets/js/auth.js?v=18"></script>
  <script src="<?= $assetPrefix ?>assets/js/layout.js?v=19"></script>
  <script src="<?= $assetPrefix ?>assets/js/ui-helpers.js?v=18"></script>
  <script src="<?= $assetPrefix ?>assets/js/profile.js?v=19"></script>
</body>
</html>
