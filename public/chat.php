<?php

declare(strict_types=1);

$basePrefix = $basePrefix ?? '.';
$assetPrefix = $basePrefix === '..' ? '../' : '';
$pageTitle = 'Diskusi & Kontak';
$pageDescription = 'Chat grup per mata kuliah dan pesan langsung dengan dosen serta rekan sekelas.';
$rootPath = dirname(__DIR__);
?>
<!DOCTYPE html>
<html lang="id" class="overflow-x-clip">
<head>
  <?php require $rootPath . '/src/Views/partials/head.php'; ?>
</head>
<body class="overflow-x-clip" data-role="mahasiswa,dosen" data-base="<?= htmlspecialchars($basePrefix, ENT_QUOTES, 'UTF-8') ?>" data-page="chat" data-title="Diskusi & Kontak" data-subtitle="Chat grup per mata kuliah & pesan langsung (polling otomatis)">
  <div id="page-content" class="space-y-4">

    <section class="clarity-card hallmark-reveal overflow-hidden grid grid-cols-1 lg:grid-cols-12 min-h-[560px]">
      <!-- Panel Kiri: Daftar Grup Mata Kuliah & Kontak -->
      <aside class="lg:col-span-4 border-b lg:border-b-0 lg:border-r border-[var(--color-border-subtle)] flex flex-col">
        <div class="p-4 space-y-3 border-b border-[var(--color-border-subtle)]">
          <div class="filter-tab-group w-full" role="tablist" aria-label="Tipe percakapan">
            <button type="button" class="filter-tab-btn is-active flex-1" data-chat-tab="groups" role="tab" aria-selected="true">Grup Kelas</button>
            <button type="button" class="filter-tab-btn flex-1" data-chat-tab="contacts" role="tab" aria-selected="false">Kontak</button>
          </div>
          <label for="chat-search-input" class="sr-only">Cari grup atau kontak</label>
          <input id="chat-search-input" type="search" class="clarity-input text-sm w-full" placeholder="Cari kelas atau kontak…">
        </div>

        <div id="chat-sidebar-list" class="flex-1 overflow-y-auto divide-y divide-[var(--color-border-subtle)] max-h-[460px] lg:max-h-[520px]">
          <div class="p-4"><div class="skeleton h-12 w-full"></div></div>
        </div>
      </aside>

      <!-- Panel Kanan: Ruang Percakapan -->
      <div class="lg:col-span-8 flex flex-col">
        <header class="p-4 border-b border-[var(--color-border-subtle)] flex items-center justify-between gap-3">
          <div class="min-w-0">
            <h1 id="chat-room-title" class="text-base font-extrabold text-ink m-0 truncate">Pilih Percakapan</h1>
            <p id="chat-room-subtitle" class="text-xs text-muted m-0 truncate">Pilih grup mata kuliah atau kontak di sebelah kiri untuk mulai berdiskusi.</p>
          </div>
          <button type="button" id="btn-load-older" class="clarity-btn clarity-btn-outline clarity-btn-sm shrink-0" hidden>Muat Lebih Lama</button>
        </header>

        <div id="chat-messages-box" class="flex-1 overflow-y-auto p-4 space-y-3 max-h-[420px] min-h-[340px]" aria-live="polite">
          <p class="text-sm text-muted text-center py-10">Belum ada percakapan dipilih.</p>
        </div>

        <form id="chat-send-form" class="p-4 border-t border-[var(--color-border-subtle)] flex items-end gap-2">
          <div class="flex-1 space-y-1">
            <label for="chat-message-input" class="sr-only">Tulis pesan</label>
            <textarea id="chat-message-input" rows="2" maxlength="1000" class="clarity-input text-sm w-full resize-none" placeholder="Tulis pesan (maks 1000 karakter)…" disabled></textarea>
            <div class="flex justify-between text-[11px] text-muted">
              <span>Enter untuk kirim · Shift+Enter baris baru</span>
              <span id="chat-char-counter">0/1000</span>
            </div>
          </div>
          <button type="submit" id="btn-send-chat" class="clarity-btn clarity-btn-primary shrink-0 mb-5" disabled>Kirim</button>
        </form>
      </div>
    </section>

  </div>

  <script src="<?= $assetPrefix ?>assets/js/api.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/auth.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/layout.js?v=19"></script>
  <script src="<?= $assetPrefix ?>assets/js/ui-helpers.js?v=13"></script>
  <script src="<?= $assetPrefix ?>assets/js/chat.js?v=1"></script>
</body>
</html>
