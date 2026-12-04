<?php

declare(strict_types=1);

$basePrefix = $basePrefix ?? '.';
$assetPrefix = $basePrefix === '..' ? '../' : '';
$pageTitle = 'Dashboard Dosen';
$pageDescription = 'Ringkasan kelas yang diampu, jadwal pertemuan, antrean penilaian tugas, dan mahasiswa berisiko Clarity E-Learning.';
$rootPath = dirname(__DIR__);
?>
<!DOCTYPE html>
<html lang="id" class="overflow-x-clip">
<head>
  <?php require $rootPath . '/src/Views/partials/head.php'; ?>
</head>
<body class="overflow-x-clip" data-role="dosen" data-base="<?= htmlspecialchars($basePrefix, ENT_QUOTES, 'UTF-8') ?>" data-page="dashboard" data-title="Dashboard Dosen" data-subtitle="Ringkasan kelas dan antrean penilaian">
  <div id="page-content" class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

      <!-- Kolom Kiri (8/12): Banner Dosen, Kelas Diampu & Antrean Penilaian -->
      <div class="lg:col-span-8 space-y-6">

        <!-- Banner Merah Minimalis Dosen -->
        <section class="clarity-welcome-banner hallmark-reveal">
          <div class="min-w-0 space-y-4">
            <div class="space-y-1.5">
              <h1 class="text-xl sm:text-2xl font-extrabold text-inherit m-0">
                Selamat datang, <span data-user-full-name>Dosen Pengampu</span>
              </h1>
              <p id="dosen-welcome-summary" class="text-sm text-inherit opacity-90 max-w-lg m-0">
                Memuat ringkasan kelas dan antrean penilaian Anda…
              </p>
            </div>
            <div class="flex flex-wrap items-center gap-4">
              <a class="btn-banner-white" href="attendance-manage.php">Kelola Presensi</a>
              <a class="inline-flex items-center min-h-[44px] px-2 text-sm font-semibold text-inherit underline underline-offset-4 hover:opacity-85" href="material-upload.php">Unggah Materi</a>
            </div>
          </div>
          <img class="clarity-welcome-mascot" src="<?= $assetPrefix ?>assets/img/Chibi Owl Mascot Waving Cheerfully.png" alt="Maskot Clarity menyapa dosen" width="128" height="128" loading="lazy" decoding="async" data-decorative-mascot="true">
        </section>

        <!-- Kelas yang Diampu -->
        <section class="hallmark-reveal stagger-1 space-y-4">
          <div class="flex items-center justify-between gap-2">
            <h2 class="text-lg font-extrabold text-ink m-0">Kelas yang Diampu</h2>
            <a class="clarity-inline-link" href="course-manage.php">Kelola semua</a>
          </div>

          <div id="dosen-courses-grid" aria-live="polite">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" aria-busy="true">
              <div class="clarity-card p-5 space-y-3"><div class="skeleton h-4 w-1/3"></div><div class="skeleton h-5 w-3/4"></div><div class="skeleton h-3 w-full"></div></div>
              <div class="clarity-card p-5 space-y-3"><div class="skeleton h-4 w-1/3"></div><div class="skeleton h-5 w-3/4"></div><div class="skeleton h-3 w-full"></div></div>
            </div>
          </div>
        </section>

        <!-- Antrean Penilaian Tugas -->
        <section class="clarity-card hallmark-reveal stagger-2 overflow-hidden">
          <div class="clarity-section-head">
            <h2 class="text-lg font-extrabold text-ink m-0">Antrean Penilaian Tugas</h2>
            <div class="filter-tab-group" role="group" aria-label="Filter Penilaian">
              <button type="button" class="filter-tab-btn is-active" data-task-filter="pending" aria-pressed="true">Perlu dinilai</button>
              <button type="button" class="filter-tab-btn" data-task-filter="done" aria-pressed="false">Selesai</button>
              <button type="button" class="filter-tab-btn" data-task-filter="all" aria-pressed="false">Semua</button>
            </div>
          </div>

          <div id="dosen-submissions-list" class="clarity-list" aria-live="polite">
            <div class="p-6 space-y-3"><div class="skeleton h-4 w-2/3"></div><div class="skeleton h-4 w-1/2"></div></div>
          </div>
        </section>
      </div>

      <!-- Kolom Kanan (4/12): Mini Kalender + Ringkasan + Mahasiswa Berisiko -->
      <div class="lg:col-span-4 space-y-6">

        <!-- Mini Kalender Mengajar -->
        <section class="clarity-card hallmark-reveal p-5 space-y-4">
          <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-extrabold text-ink m-0">Kalender Mengajar</h2>
            <a class="clarity-inline-link text-xs" id="mini-cal-month" href="calendar.php">Bulan ini</a>
          </div>
          <div id="mini-cal-grid" class="mini-cal-grid" aria-label="Kalender perkuliahan bulan ini"></div>
          <div class="flex items-center justify-end gap-2 text-xs text-muted pt-1">
            <span>Rendah</span>
            <span class="mini-cal-swatch bg-[var(--color-accent-soft)]"></span>
            <span class="mini-cal-swatch bg-[var(--color-accent-soft-2)]"></span>
            <span class="mini-cal-swatch bg-[var(--color-accent)]"></span>
            <span>Padat</span>
          </div>
          <div class="grid grid-cols-2 gap-3 pt-2 border-t border-[var(--color-border-subtle)] text-sm">
            <div>
              <div class="text-xs text-muted">Sesi Presensi Aktif</div>
              <div id="dosen-stat-sessions" class="font-extrabold text-ink tabular-nums">-</div>
            </div>
            <div>
              <div class="text-xs text-muted">Perlu Dinilai</div>
              <div id="dosen-stat-ungraded" class="font-extrabold text-accent tabular-nums">-</div>
            </div>
          </div>
        </section>

        <!-- Mahasiswa Berisiko (M8 Placeholder Jujur) -->
        <section class="hallmark-reveal stagger-1 space-y-3">
          <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-extrabold text-ink m-0">Perlu Perhatian</h2>
            <a class="clarity-inline-link text-xs" href="announcement.php">Kirim pengumuman</a>
          </div>

          <div id="dosen-at-risk-list" class="clarity-card p-5 text-sm text-muted" aria-live="polite">
            Memuat indikator mahasiswa berisiko…
          </div>
        </section>

      </div>
    </div>
  </div>

  <script src="<?= $assetPrefix ?>assets/js/api.js?v=18"></script>
  <script src="<?= $assetPrefix ?>assets/js/auth.js?v=18"></script>
  <script src="<?= $assetPrefix ?>assets/js/layout.js?v=19"></script>
  <script src="<?= $assetPrefix ?>assets/js/ui-helpers.js?v=18"></script>
  <script src="<?= $assetPrefix ?>assets/js/dashboard.js?v=19"></script>
</body>
</html>
