/* ==========================================================================
   Clarity E-Learning — Leaderboard per Kelas & Pengaturan Privasi (Fitur 31)
   ========================================================================== */

(function (global) {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var courseSelect = document.getElementById('lb-course-select');
    var courseHeading = document.getElementById('lb-course-heading');
    var myRankText = document.getElementById('lb-my-rank-text');
    var totalBadge = document.getElementById('lb-total-badge');
    var hiddenNotice = document.getElementById('lb-hidden-notice');
    var listContainer = document.getElementById('lb-list-container');
    var privacyCard = document.getElementById('lb-privacy-card');
    var settingsForm = document.getElementById('lb-settings-form');
    var chkAnon = document.getElementById('setting-anon');
    var chkHidden = document.getElementById('setting-hidden');
    var chkSaver = document.getElementById('setting-saver');
    var saveBtn = document.getElementById('btn-save-lb-settings');
    var rewardCard = document.getElementById('lb-lecturer-reward-card');
    var topRewardForm = document.getElementById('lb-top-reward-form');
    var rewardRank1 = document.getElementById('reward-rank-1');
    var rewardRank2 = document.getElementById('reward-rank-2');
    var rewardRank3 = document.getElementById('reward-rank-3');
    var rewardNote = document.getElementById('reward-note');
    var applyTopBtn = document.getElementById('btn-apply-top-rewards');

    if (!courseSelect || !global.ClarityAPI) return;
    var esc = global.ClarityUI.escapeHtml;
    var user = global.ClarityAuth ? global.ClarityAuth.getUser() : null;
    var isDosen = user && user.role === 'dosen';
    var currentItems = [];

    if (isDosen) {
      if (privacyCard) privacyCard.hidden = true;
      if (rewardCard) rewardCard.hidden = false;
    }

    function loadSettings() {
      if (isDosen) return Promise.resolve();
      return global.ClarityAPI.get('/me/settings')
        .then(function (res) {
          var s = (res && res.data) || {};
          if (chkAnon) chkAnon.checked = Boolean(s.leaderboard_anonymous);
          if (chkHidden) chkHidden.checked = Boolean(s.leaderboard_hidden);
          if (chkSaver) chkSaver.checked = Boolean(s.data_saver_mode);
          if (global.ClarityUI && global.ClarityUI.applyDataSaver) {
            global.ClarityUI.applyDataSaver(Boolean(s.data_saver_mode), false);
          }
          if (hiddenNotice) hiddenNotice.hidden = !Boolean(s.leaderboard_hidden);
        })
        .catch(function () {});
    }

    function loadCourses() {
      global.ClarityAPI.get('/courses?per_page=100')
        .then(function (res) {
          var list = (res && res.data) || [];
          if (!list.length) {
            courseSelect.innerHTML = '<option value="">Belum ada mata kuliah</option>';
            listContainer.innerHTML = '<p class="text-sm text-muted">Belum ada mata kuliah tersedia.</p>';
            return;
          }
          var paramCourse = global.ClarityUI.getQueryParam('course_id');
          courseSelect.innerHTML = list.map(function (c) {
            return '<option value="' + c.id + '">' + esc(c.code + ' - ' + c.name) + '</option>';
          }).join('');
          if (paramCourse && list.some(function (c) { return String(c.id) === String(paramCourse); })) {
            courseSelect.value = paramCourse;
          }
          loadLeaderboard(parseInt(courseSelect.value, 10));
        })
        .catch(function (err) {
          listContainer.innerHTML = '<div class="clarity-alert clarity-alert-danger text-sm">' + esc((err && err.message) || 'Gagal memuat mata kuliah.') + '</div>';
        });
    }

    function loadLeaderboard(courseId) {
      listContainer.innerHTML = '<div class="skeleton h-14 w-full"></div><div class="skeleton h-14 w-full"></div>';

      global.ClarityAPI.get('/courses/' + courseId + '/leaderboard')
        .then(function (res) {
          var items = (res && res.data) || [];
          currentItems = items;
          var meta = (res && res.meta) || {};
          var mySettings = meta.my_settings || {};

          if (courseHeading) courseHeading.textContent = (meta.course_name || 'Peringkat Kelas');
          if (totalBadge) totalBadge.textContent = items.length + ' peserta tampil';
          if (hiddenNotice && !isDosen) hiddenNotice.hidden = !Boolean(mySettings.leaderboard_hidden);

          if (myRankText) {
            if (isDosen) {
              myRankText.textContent = 'Tampilan dosen · Mahasiswa yang mengaktifkan privasi tetap terlindungi.';
            } else if (mySettings.leaderboard_hidden) {
              myRankText.textContent = 'Status Anda: Disembunyikan dari leaderboard (Opt-out).';
            } else if (meta.my_rank) {
              myRankText.textContent = 'Posisi Anda saat ini: Peringkat #' + meta.my_rank + ' dari ' + items.length + (mySettings.leaderboard_anonymous ? ' (Tampil Anonim bagi orang lain)' : '');
            } else {
              myRankText.textContent = 'Belum tercatat pada peringkat kelas ini.';
            }
          }

          if (!items.length) {
            listContainer.innerHTML = '<p class="text-sm text-muted text-center py-6">Belum ada peserta yang tampil pada leaderboard kelas ini.</p>';
            return;
          }

          listContainer.innerHTML = items.map(function (row) {
            var rankCls = row.rank === 1
              ? 'bg-amber-500 text-white'
              : (row.rank === 2 ? 'bg-slate-400 text-white' : (row.rank === 3 ? 'bg-orange-700 text-white' : 'bg-[var(--color-surface-subtle)] text-ink'));

            var rowBorder = row.is_me
              ? 'border-2 border-[var(--color-accent)] bg-[var(--color-accent-soft)]'
              : 'border border-[var(--color-border-subtle)]';

            var nameSuffix = '';
            if (row.is_me) {
              nameSuffix += ' <span class="clarity-tag clarity-tag-info ml-1">Anda</span>';
              if (row.is_anonymous) {
                nameSuffix += ' <span class="clarity-tag clarity-tag-neutral ml-1">Anonim bagi orang lain</span>';
              }
            } else if (row.is_anonymous) {
              nameSuffix += ' <span class="clarity-tag clarity-tag-neutral ml-1">Anonim</span>';
            }
            if (Number(row.bonus_score || 0) > 0) {
              nameSuffix += ' <span class="clarity-tag clarity-tag-success ml-1">+' + esc(row.bonus_score) + ' Nilai</span>';
            }

            var dosenRewardCtrl = (isDosen && row.user_id)
              ? '<div class="flex items-center gap-1.5 mt-2 sm:mt-0 sm:ml-3 shrink-0">' +
                  '<label class="sr-only" for="lb-bonus-' + row.user_id + '">Tambahan nilai untuk ' + esc(row.name) + '</label>' +
                  '<input id="lb-bonus-' + row.user_id + '" type="number" min="0" max="20" step="0.5" class="clarity-input text-xs w-20 py-1.5" data-lb-bonus-input="' + row.user_id + '" value="' + esc(row.bonus_score || 0) + '" title="Tambahan nilai akhir (0-20)">' +
                  '<button type="button" class="clarity-btn clarity-btn-outline clarity-btn-sm text-xs px-2.5" data-lb-bonus-save="' + row.user_id + '" data-lb-rank="' + row.rank + '">Simpan Nilai</button>' +
                '</div>'
              : '';

            return '<div class="rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 ' + rowBorder + '">' +
              '<div class="flex items-center gap-3 min-w-0 flex-1">' +
                '<span class="w-8 h-8 rounded-full text-xs font-extrabold flex items-center justify-center shrink-0 tabular-nums ' + rankCls + '">#' + row.rank + '</span>' +
                '<span class="avatar-chip shrink-0">' + esc(row.initials || 'MH') + '</span>' +
                '<div class="min-w-0">' +
                  '<div class="font-bold text-sm text-ink truncate">' + esc(row.name) + nameSuffix + '</div>' +
                  '<div class="text-xs text-muted truncate">Level ' + row.level + ' · ' + esc(row.title) + ' · ' + row.badges_count + ' badge</div>' +
                '</div>' +
              '</div>' +
              '<div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">' +
                '<div class="text-right">' +
                  '<div class="font-extrabold text-sm text-accent tabular-nums">' + row.course_xp + ' XP</div>' +
                  '<div class="text-[11px] text-muted tabular-nums">Total ' + row.xp_total + ' XP</div>' +
                '</div>' +
                dosenRewardCtrl +
              '</div>' +
            '</div>';
          }).join('');

          if (isDosen) {
            listContainer.querySelectorAll('[data-lb-bonus-save]').forEach(function (btn) {
              btn.addEventListener('click', function () {
                var uid = parseInt(btn.getAttribute('data-lb-bonus-save'), 10);
                var rank = parseInt(btn.getAttribute('data-lb-rank'), 10);
                var inp = listContainer.querySelector('[data-lb-bonus-input="' + uid + '"]');
                var val = inp ? parseFloat(inp.value) : 0;
                if (isNaN(val) || val < 0 || val > 20) {
                  global.ClarityUI.showToast('Tambahan nilai harus antara 0 sampai 20.', 'warning');
                  return;
                }
                btn.disabled = true;
                global.ClarityAPI.post('/courses/' + courseId + '/leaderboard/rewards', {
                  rewards: [{
                    user_id: uid,
                    rank: rank,
                    bonus_score: val,
                    note: rewardNote ? rewardNote.value.trim() : 'Reward peringkat leaderboard'
                  }]
                }).then(function () {
                  global.ClarityUI.showToast('Reward nilai leaderboard disimpan.', 'success');
                  loadLeaderboard(courseId);
                }).catch(function (err) {
                  global.ClarityUI.showToast((err && err.message) || 'Gagal menyimpan reward nilai.', 'danger');
                  btn.disabled = false;
                });
              });
            });
          }
        })
        .catch(function (err) {
          listContainer.innerHTML = '<div class="clarity-alert clarity-alert-danger text-sm">' + esc((err && err.message) || 'Gagal memuat leaderboard.') + '</div>';
        });
    }

    if (topRewardForm && isDosen) {
      topRewardForm.addEventListener('submit', function (e) {
        e.preventDefault();
        var cid = parseInt(courseSelect.value, 10);
        if (!cid || !currentItems.length) {
          global.ClarityUI.showToast('Belum ada peserta pada leaderboard kelas ini.', 'warning');
          return;
        }
        var bonuses = [
          parseFloat(rewardRank1 ? rewardRank1.value : '0') || 0,
          parseFloat(rewardRank2 ? rewardRank2.value : '0') || 0,
          parseFloat(rewardRank3 ? rewardRank3.value : '0') || 0
        ];
        var noteText = rewardNote ? rewardNote.value.trim() : 'Reward peringkat teratas leaderboard';
        var payload = [];
        currentItems.slice(0, 3).forEach(function (row, idx) {
          if (row.user_id) {
            payload.push({
              user_id: row.user_id,
              rank: row.rank,
              bonus_score: bonuses[idx] || 0,
              note: noteText
            });
          }
        });
        if (!payload.length) {
          global.ClarityUI.showToast('Tidak ada peserta valid untuk diberi reward.', 'warning');
          return;
        }
        if (applyTopBtn) applyTopBtn.disabled = true;
        global.ClarityAPI.post('/courses/' + cid + '/leaderboard/rewards', { rewards: payload })
          .then(function () {
            global.ClarityUI.showToast('Reward nilai berhasil diberikan ke peringkat teratas.', 'success');
            loadLeaderboard(cid);
          })
          .catch(function (err) {
            global.ClarityUI.showToast((err && err.message) || 'Gagal menerapkan reward nilai.', 'danger');
          })
          .finally(function () {
            if (applyTopBtn) applyTopBtn.disabled = false;
          });
      });
    }

    if (settingsForm && !isDosen) {
      settingsForm.addEventListener('submit', function (e) {
        e.preventDefault();
        saveBtn.disabled = true;
        global.ClarityAPI.put('/me/settings', {
          leaderboard_anonymous: Boolean(chkAnon && chkAnon.checked),
          leaderboard_hidden: Boolean(chkHidden && chkHidden.checked),
          data_saver_mode: Boolean(chkSaver && chkSaver.checked)
        }).then(function () {
          if (global.ClarityUI && global.ClarityUI.applyDataSaver) {
            global.ClarityUI.applyDataSaver(Boolean(chkSaver && chkSaver.checked), false);
          }
          global.ClarityUI.showToast('Pengaturan privasi leaderboard tersimpan.', 'success');
          var cid = parseInt(courseSelect.value, 10);
          if (cid) loadLeaderboard(cid);
        }).catch(function (err) {
          global.ClarityUI.showToast((err && err.message) || 'Gagal menyimpan pengaturan.', 'danger');
        }).finally(function () {
          saveBtn.disabled = false;
        });
      });
    }

    courseSelect.addEventListener('change', function () {
      var cid = parseInt(courseSelect.value, 10);
      if (cid) loadLeaderboard(cid);
    });

    window.addEventListener('clarity:data-saver-changed', function (ev) {
      if (chkSaver && ev && ev.detail) {
        chkSaver.checked = Boolean(ev.detail.enabled);
      }
    });

    loadSettings().then(loadCourses);
  });
})(window);
