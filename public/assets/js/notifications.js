/* ==========================================================================
   Clarity E-Learning — Halaman Daftar Notifikasi In-App
   ========================================================================== */

(function (global) {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var listEl = document.getElementById('notifications-list');
    var summaryEl = document.getElementById('notif-summary-text');
    var readAllBtn = document.getElementById('btn-read-all-notif');
    var filterBtns = document.querySelectorAll('[data-notif-filter]');
    var pagWrap = document.getElementById('notifications-pagination');
    var prevBtn = document.getElementById('notif-prev-page');
    var nextBtn = document.getElementById('notif-next-page');
    var pageInfo = document.getElementById('notif-page-info');

    if (!listEl || !global.ClarityAPI) return;
    var esc = global.ClarityUI.escapeHtml;

    var unreadOnly = false;
    var currentPage = 1;
    var totalPages = 1;

    var TYPE_LABELS = {
      tugas_baru: { label: 'Tugas Baru', cls: 'clarity-badge-warning' },
      nilai_keluar: { label: 'Nilai Keluar', cls: 'clarity-badge-success' },
      pengumuman: { label: 'Pengumuman', cls: 'clarity-badge-primary' },
      reminder: { label: 'Pengingat', cls: 'clarity-badge-danger' },
      quiz_baru: { label: 'Quiz Baru', cls: 'clarity-badge-primary' },
      submission: { label: 'Pengumpulan', cls: 'clarity-badge' }
    };

    function loadNotifications() {
      listEl.innerHTML = '<div class="clarity-card p-5"><div class="skeleton h-16 w-full"></div></div>';
      var q = '/notifications?page=' + currentPage + '&per_page=15' + (unreadOnly ? '&unread=1' : '');

      global.ClarityAPI.get(q)
        .then(function (res) {
          var items = (res && res.data) || [];
          var meta = (res && res.meta) || {};
          totalPages = Math.max(1, meta.total_pages || 1);
          summaryEl.textContent = 'Menampilkan ' + items.length + ' dari ' + (meta.total || 0) + ' notifikasi' + (unreadOnly ? ' belum dibaca' : '') + '.';

          if (!items.length) {
            listEl.innerHTML = '<div class="clarity-card p-8 text-center text-sm text-muted">Tidak ada notifikasi ' + (unreadOnly ? 'yang belum dibaca.' : 'saat ini.') + '</div>';
            pagWrap.hidden = true;
            return;
          }

          listEl.innerHTML = items.map(function (n) {
            var isUnread = !n.read_at;
            var badge = TYPE_LABELS[n.type] || { label: n.type || 'Info', cls: 'clarity-badge' };
            var createdText = global.ClarityUI.formatDateTimeWib ? global.ClarityUI.formatDateTimeWib(n.created_at) : (n.created_at || '');
            return '<article class="clarity-card p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 ' + (isUnread ? 'border-l-4 border-l-[var(--color-accent)]' : 'opacity-80') + '">' +
              '<div class="min-w-0 space-y-1">' +
                '<div class="flex flex-wrap items-center gap-2">' +
                  '<span class="clarity-badge ' + badge.cls + '">' + esc(badge.label) + '</span>' +
                  (isUnread ? '<span class="text-[11px] font-bold text-accent uppercase">Baru</span>' : '') +
                  '<span class="text-xs text-muted">' + esc(createdText) + '</span>' +
                '</div>' +
                '<h2 class="text-sm font-bold text-ink m-0">' + esc(n.title) + '</h2>' +
                '<p class="text-sm text-muted m-0">' + esc(n.body) + '</p>' +
              '</div>' +
              '<div class="flex items-center gap-2 shrink-0">' +
                (n.link ? '<button type="button" class="clarity-btn clarity-btn-primary clarity-btn-sm" data-open-notif="' + n.id + '" data-notif-link="' + esc(n.link) + '">Buka</button>' : '') +
                (isUnread ? '<button type="button" class="clarity-btn clarity-btn-outline clarity-btn-sm" data-read-notif="' + n.id + '">Tandai Dibaca</button>' : '') +
              '</div>' +
            '</article>';
          }).join('');

          listEl.querySelectorAll('[data-read-notif]').forEach(function (btn) {
            btn.addEventListener('click', function () {
              var id = parseInt(btn.getAttribute('data-read-notif'), 10);
              global.ClarityAPI.patch('/notifications/' + id + '/read', {})
                .then(function () {
                  window.dispatchEvent(new CustomEvent('clarity:notifications-updated'));
                  loadNotifications();
                });
            });
          });

          listEl.querySelectorAll('[data-open-notif]').forEach(function (btn) {
            btn.addEventListener('click', function () {
              var id = parseInt(btn.getAttribute('data-open-notif'), 10);
              var link = btn.getAttribute('data-notif-link');
              global.ClarityAPI.patch('/notifications/' + id + '/read', {})
                .catch(function () {})
                .finally(function () {
                  window.dispatchEvent(new CustomEvent('clarity:notifications-updated'));
                  if (link && /^[a-zA-Z0-9_\-\/]+\.php(\?.*)?$/.test(link)) {
                    window.location.href = global.ClarityAPI.pageUrl(link);
                  }
                });
            });
          });

          pagWrap.hidden = totalPages <= 1;
          prevBtn.disabled = currentPage <= 1;
          nextBtn.disabled = currentPage >= totalPages;
          pageInfo.textContent = 'Halaman ' + currentPage + ' dari ' + totalPages;
        })
        .catch(function (err) {
          listEl.innerHTML = '<div class="clarity-alert clarity-alert-danger text-sm">' + esc((err && err.message) || 'Gagal memuat notifikasi.') + '</div>';
        });
    }

    filterBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        filterBtns.forEach(function (b) { b.classList.remove('is-active'); });
        btn.classList.add('is-active');
        unreadOnly = btn.getAttribute('data-notif-filter') === 'unread';
        currentPage = 1;
        loadNotifications();
      });
    });

    readAllBtn.addEventListener('click', function () {
      readAllBtn.disabled = true;
      global.ClarityAPI.post('/notifications/read-all', {})
        .then(function (res) {
          var updated = (res && res.data && res.data.updated_count) || 0;
          global.ClarityUI.showToast(updated + ' notifikasi ditandai sudah dibaca.', 'success');
          window.dispatchEvent(new CustomEvent('clarity:notifications-updated'));
          loadNotifications();
        })
        .catch(function (err) {
          global.ClarityUI.showToast((err && err.message) || 'Gagal menandai notifikasi.', 'danger');
        })
        .finally(function () {
          readAllBtn.disabled = false;
        });
    });

    prevBtn.addEventListener('click', function () {
      if (currentPage > 1) { currentPage--; loadNotifications(); }
    });
    nextBtn.addEventListener('click', function () {
      if (currentPage < totalPages) { currentPage++; loadNotifications(); }
    });

    loadNotifications();
  });
})(window);
