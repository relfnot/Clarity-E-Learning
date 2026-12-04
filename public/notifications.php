<?php

declare(strict_types=1);

$basePrefix = $basePrefix ?? '.';
$assetPrefix = $basePrefix === '..' ? '../' : '';
$pageTitle = 'Notifikasi';
$pageDescription = 'Pusat pemberitahuan tugas baru, nilai keluar, pengumuman dosen, quiz, dan pengingat deadline.';
$rootPath = dirname(__DIR__);
?>
<!DOCTYPE html>
<html lang="id" class="overflow-x-clip">
<head>
  <?php require $rootPath . '/src/Views/partials/head.php'; ?>
</head>
<body class="overflow-x-clip" data-role="mahasiswa,dosen" data-base="<?= htmlspecialchars($basePrefix, ENT_QUOTES, 'UTF-8') ?>" data-page="notifications" data-title="Notifikasi" data-subtitle="Pemberitahuan akademik terbaru">
  <div id="page-content" class="space-y-6">

    <section class="clarity-card hallmark-reveal p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-xl sm:text-2xl font-extrabold text-ink m-0">Notifikasi</h1>
        <p id="notif-summary-text" class="text-sm text-muted m-0 mt-1">Memuat pemberitahuan…</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <div class="filter-tab-group" role="group" aria-label="Filter notifikasi">
          <button type="button" class="filter-tab-btn is-active" data-notif-filter="all">Semua</button>
          <button type="button" class="filter-tab-btn" data-notif-filter="unread">Belum Dibaca</button>
        </div>
        <button type="button" id="btn-read-all-notif" class="clarity-btn clarity-btn-outline clarity-btn-sm">Tandai Semua Dibaca</button>
      </div>
    </section>

    <section id="notifications-list" class="space-y-3" aria-live="polite"></section>

    <div id="notifications-pagination" class="flex items-center justify-between gap-3" hidden>
      <button type="button" id="notif-prev-page" class="clarity-btn clarity-btn-outline clarity-btn-sm">Sebelumnya</button>
      <span id="notif-page-info" class="text-xs font-semibold text-muted"></span>
      <button type="button" id="notif-next-page" class="clarity-btn clarity-btn-outline clarity-btn-sm">Berikutnya</button>
    </div>

  </div>

  <script src="<?= $assetPrefix ?>assets/js/api.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/auth.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/layout.js?v=19"></script>
  <script src="<?= $assetPrefix ?>assets/js/ui-helpers.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/notifications.js?v=1"></script>
</body>
</html>
