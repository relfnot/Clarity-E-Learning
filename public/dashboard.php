<?php

declare(strict_types=1);

$basePrefix = $basePrefix ?? '.';
$assetPrefix = $basePrefix === '..' ? '../' : '';
$pageTitle = 'Dashboard Mahasiswa';
$pageDescription = 'Ringkasan progres mata kuliah, kalender aktivitas, tugas mendatang, dan nilai mahasiswa Clarity E-Learning.';
$rootPath = dirname(__DIR__);
?>
<!DOCTYPE html>
<html lang="id" class="overflow-x-clip">
<head>
  <?php require $rootPath . '/src/Views/partials/head.php'; ?>
</head>
<body class="overflow-x-clip" data-role="mahasiswa" data-base="<?= htmlspecialchars($basePrefix, ENT_QUOTES, 'UTF-8') ?>" data-page="dashboard" data-title="Dashboard" data-subtitle="Ringkasan belajar dan jadwal akademik">
  <div id="page-content" class="space-y-6">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

      <!-- Kolom Kiri (8/12): Banner Selamat Datang, Mata Kuliah & Grafik Nilai -->
      <div class="lg:col-span-8 space-y-6">

        <!-- Banner Merah Minimalis Clarity -->
        <section class="clarity-welcome-banner hallmark-reveal">
          <div class="min-w-0 space-y-4">
            <div class="space-y-1.5">
              <h1 class="text-xl sm:text-2xl font-extrabold text-inherit m-0">
                Selamat datang kembali, <span data-user-first-name>Mahasiswa</span>
              </h1>
              <p id="dash-welcome-summary" class="text-sm text-inherit opacity-90 max-w-lg m-0">
                Memuat ringkasan aktivitas belajar Anda…
              </p>
            </div>
            <div class="flex flex-wrap items-center gap-4">
              <a class="btn-banner-white" href="assignment.php">Kumpulkan Tugas</a>
              <a class="inline-flex items-center min-h-[44px] px-2 text-sm font-semibold text-inherit underline underline-offset-4 hover:opacity-85" href="attendance.php">Isi Presensi</a>
              <a id="dash-xp-strip" class="inline-flex items-center min-h-[44px] px-2 text-xs font-semibold text-inherit underline underline-offset-4 hover:opacity-85 tabular-nums" href="profile.php">Level 1 Pemula (0 XP)</a>
            </div>
          </div>
          <img class="clarity-welcome-mascot" src="<?= $assetPrefix ?>assets/img/Target-Swift Owl Mascot.png" alt="Maskot Clarity menyemangati belajar" width="128" height="128" loading="lazy" decoding="async" data-decorative-mascot="true">
        </section>

        <!-- Grid Mata Kuliah Kamu -->
        <section class="hallmark-reveal stagger-1 space-y-4">
          <div class="flex items-center justify-between gap-2">
            <h2 class="text-lg font-extrabold text-ink m-0">Mata Kuliah Kamu</h2>
            <a class="clarity-inline-link" href="courses.php">Lihat semua</a>
          </div>

          <div id="dash-courses-grid" aria-live="polite">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" aria-busy="true">
              <div class="clarity-card p-5 space-y-3"><div class="skeleton h-4 w-1/3"></div><div class="skeleton h-5 w-3/4"></div><div class="skeleton h-3 w-full"></div></div>
              <div class="clarity-card p-5 space-y-3"><div class="skeleton h-4 w-1/3"></div><div class="skeleton h-5 w-3/4"></div><div class="skeleton h-3 w-full"></div></div>
            </div>
          </div>
        </section>

        <!-- Performa Nilai vs Rata-Rata Kelas -->
        <section class="clarity-card hallmark-reveal stagger-2 overflow-hidden">
          <div class="clarity-section-head">
            <div>
              <h2 class="text-lg font-extrabold text-ink m-0">Aktivitas & Nilai Kamu</h2>
              <p class="text-xs text-muted m-0">Perbandingan capaian nilai tugas dengan rata-rata kelas</p>
            </div>
            <div class="flex items-center gap-4 text-xs font-semibold text-muted">
              <span class="inline-flex items-center gap-1.5"><span class="legend-swatch legend-swatch-self"></span>Saya</span>
              <span class="inline-flex items-center gap-1.5"><span class="legend-swatch legend-swatch-class"></span>Kelas</span>
              <a class="clarity-inline-link" href="grades.php">Detail nilai</a>
            </div>
          </div>

          <div id="dash-grades-list" class="p-6 space-y-4" aria-live="polite">
            <div class="skeleton h-4 w-2/3"></div>
            <div class="skeleton h-3 w-full"></div>
          </div>
        </section>
      </div>

      <!-- Kolom Kanan (4/12): Mini Kalender + Tugas Mendatang + Notifikasi -->
      <div class="lg:col-span-4 space-y-6">

        <!-- Mini Kalender Progres -->
        <section class="clarity-card hallmark-reveal p-5 space-y-4">
          <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-extrabold text-ink m-0">Kalender Belajar</h2>
            <a class="clarity-inline-link text-xs" id="mini-cal-month" href="calendar.php">Bulan ini</a>
          </div>
          <div id="mini-cal-grid" class="mini-cal-grid" aria-label="Kalender aktivitas bulan ini"></div>
          <div class="flex items-center justify-end gap-2 text-xs text-muted pt-1">
            <span>Rendah</span>
            <span class="mini-cal-swatch bg-[var(--color-accent-soft)]"></span>
            <span class="mini-cal-swatch bg-[var(--color-accent-soft-2)]"></span>
            <span class="mini-cal-swatch bg-[var(--color-accent)]"></span>
            <span>Padat</span>
          </div>
        </section>

        <!-- Tugas & Quiz Mendatang -->
        <section class="hallmark-reveal stagger-1 space-y-3">
          <div class="flex items-center justify-between gap-2">
            <h2 class="text-lg font-extrabold text-ink m-0">Tugas Minggu Ini</h2>
            <div class="filter-tab-group" role="group" aria-label="Filter Tugas">
              <button type="button" class="filter-tab-btn is-active" data-task-filter="pending" aria-pressed="true">Aktif</button>
              <button type="button" class="filter-tab-btn" data-task-filter="done" aria-pressed="false">Selesai</button>
              <button type="button" class="filter-tab-btn" data-task-filter="all" aria-pressed="false">Semua</button>
            </div>
          </div>

          <div id="dash-tasks-list" class="task-float-list" aria-live="polite">
            <div class="clarity-card p-4 space-y-2"><div class="skeleton h-4 w-3/4"></div><div class="skeleton h-3 w-1/2"></div></div>
          </div>
        </section>

        <!-- Notifikasi Terbaru -->
        <section class="hallmark-reveal stagger-2 space-y-3">
          <div class="flex items-center justify-between gap-2">
            <h2 class="text-base font-extrabold text-ink m-0">Notifikasi Terbaru</h2>
            <a class="clarity-inline-link text-xs" href="notifications.php">Lihat semua</a>
          </div>

          <div id="dash-notifications-list" class="task-float-list" aria-live="polite">
            <div class="clarity-card p-4 space-y-2"><div class="skeleton h-4 w-2/3"></div><div class="skeleton h-3 w-1/2"></div></div>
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
