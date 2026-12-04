/* ==========================================================================
   Clarity E-Learning — Profil, XP, Level & Badge (Fitur 30)
   ========================================================================== */

(function (global) {
  'use strict';

  var BADGE_ICONS = {
    sparkles: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3l1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3z"/></svg>',
    clock: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>',
    trophy: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2z"/></svg>',
    check: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>',
    star: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
    flame: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>'
  };

  function esc(v) {
    if (global.ClarityHelpers && global.ClarityHelpers.esc) return global.ClarityHelpers.esc(v);
    return String(v || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
  }

  function formatDate(iso) {
    if (!iso) return '';
    if (global.ClarityHelpers && global.ClarityHelpers.formatDateTime) {
      return global.ClarityHelpers.formatDateTime(iso);
    }
    return String(iso).slice(0, 10);
  }

  function loadGamificationProfile() {
    if (!global.ClarityAPI) return;

    var badgesGrid = document.getElementById('profile-badges-grid');
    var historyEl = document.getElementById('profile-xp-history');
    var roadmapEl = document.getElementById('profile-levels-roadmap');
    var currentUser = global.ClarityAuth ? global.ClarityAuth.getUser() : null;
    var isDosen = Boolean(currentUser && currentUser.role === 'dosen');

    global.ClarityAPI.get('/me/gamification')
      .then(function (res) {
        var d = res.data || {};
        var s = d.summary || {};
        var badges = Array.isArray(d.badges) ? d.badges : [];
        var events = Array.isArray(d.recent_xp_events) ? d.recent_xp_events : [];
        var levels = Array.isArray(d.levels_roadmap) ? d.levels_roadmap : [];

        var levelPill = document.getElementById('profile-level-pill');
        var xpTotalEl = document.getElementById('profile-xp-total');
        var xpNextEl = document.getElementById('profile-xp-next');
        var xpFillEl = document.getElementById('profile-xp-fill');
        var badgeCountEl = document.getElementById('profile-badge-count');

        if (levelPill) {
          levelPill.textContent = (isDosen && Number(s.xp_total || 0) === 0)
            ? 'Dosen Pengampu'
            : ('Level ' + (s.level || 1) + ' • ' + (s.title || 'Pemula'));
        }
        if (xpTotalEl) xpTotalEl.textContent = String(s.xp_total || 0) + ' XP';
        if (xpNextEl) {
          xpNextEl.textContent = s.next_level_xp
            ? (s.xp_to_next_level + ' XP lagi menuju Level ' + ((s.level || 1) + 1))
            : 'Level tertinggi tercapai';
        }
        if (xpFillEl) xpFillEl.style.width = String(s.level_progress_percent || 0) + '%';
        if (badgeCountEl) {
          badgeCountEl.textContent = (s.badges_unlocked_count || 0) + ' / ' + (s.badges_total_count || badges.length);
        }

        if (badgesGrid) {
          if (!badges.length) {
            badgesGrid.innerHTML = '<div class="text-sm text-muted">Belum ada badge terdaftar.</div>';
          } else {
            badgesGrid.innerHTML = badges.map(function (b) {
              var unlocked = Boolean(b.unlocked);
              var iconSvg = BADGE_ICONS[b.icon] || BADGE_ICONS.sparkles;
              var boxClass = unlocked ? 'task-icon-red' : 'task-icon-slate';
              var cardOpacity = unlocked ? '' : ' opacity-65';
              var statusBadge = unlocked
                ? '<span class="clarity-tag clarity-tag-success">Diraih</span>'
                : '<span class="clarity-tag clarity-tag-neutral">Terkunci</span>';

              return '<div class="clarity-well flex items-start gap-3' + cardOpacity + '">' +
                '<span class="task-icon-box ' + boxClass + '" aria-hidden="true">' + iconSvg + '</span>' +
                '<div class="min-w-0 flex-1 space-y-1">' +
                '  <div class="flex items-center justify-between gap-2">' +
                '    <span class="text-sm font-bold text-ink truncate">' + esc(b.name) + '</span>' + statusBadge +
                '  </div>' +
                '  <p class="text-xs text-muted m-0">' + esc(b.description) + '</p>' +
                (unlocked && b.awarded_at ? '<div class="text-xs font-mono text-accent">' + esc(formatDate(b.awarded_at)) + '</div>' : '') +
                '</div></div>';
            }).join('');
          }
        }

        if (historyEl) {
          if (!events.length) {
            historyEl.innerHTML = '<div class="p-5 text-sm text-muted">Belum ada perolehan XP. Kumpulkan tugas, ikuti presensi, atau selesaikan quiz untuk memperoleh XP.</div>';
          } else {
            historyEl.innerHTML = events.map(function (ev) {
              return '<div class="px-5 py-3.5 flex items-center justify-between gap-3">' +
                '<div class="min-w-0">' +
                '  <div class="text-sm font-semibold text-ink truncate">' + esc(ev.description || ev.source) + '</div>' +
                '  <div class="text-xs text-muted truncate">' + (ev.course_name ? esc(ev.course_name) + ' · ' : '') + esc(formatDate(ev.created_at)) + '</div>' +
                '</div>' +
                '<span class="clarity-tag clarity-tag-info shrink-0">+' + esc(ev.xp) + ' XP</span>' +
                '</div>';
            }).join('');
          }
        }

        if (roadmapEl) {
          roadmapEl.innerHTML = levels.map(function (lvl) {
            var isCurrent = Number(lvl.level) === Number(s.level || 1);
            return '<div class="flex items-center justify-between py-1.5 px-2.5 rounded-lg ' + (isCurrent ? 'bg-[var(--color-accent-soft)] font-bold text-accent' : 'text-secondary') + '">' +
              '<span>Level ' + esc(lvl.level) + ' · ' + esc(lvl.title) + '</span>' +
              '<span class="font-mono text-xs tabular-nums">' + esc(lvl.min_xp) + ' XP</span>' +
              '</div>';
          }).join('');
        }
      })
      .catch(function (err) {
        if (badgesGrid && global.ClarityHelpers) {
          badgesGrid.innerHTML = global.ClarityHelpers.renderError((err && err.message) || 'Gagal memuat profil gamifikasi.', 'btn-retry-profile');
          var retryBtn = document.getElementById('btn-retry-profile');
          if (retryBtn) retryBtn.addEventListener('click', loadGamificationProfile);
        }
      });
  }

  function initProfileSettings() {
    if (!global.ClarityAPI) return;
    var form = document.getElementById('profile-settings-form');
    if (!form) return;

    var chkSaver = document.getElementById('prof-setting-saver');
    var chkDark = document.getElementById('prof-setting-dark');
    var chkAnon = document.getElementById('prof-setting-anon');
    var chkHidden = document.getElementById('prof-setting-hidden');
    var privacyGroup = document.getElementById('prof-privacy-group');
    var saveBtn = document.getElementById('btn-save-profile-settings');

    var user = global.ClarityAuth ? global.ClarityAuth.getUser() : null;
    var isDosen = Boolean(user && user.role === 'dosen');
    if (isDosen && privacyGroup) {
      privacyGroup.hidden = true;
    }

    if (chkDark) {
      chkDark.checked = document.documentElement.getAttribute('data-theme') === 'dark';
    }
    if (chkSaver && global.ClarityUI && global.ClarityUI.isDataSaver) {
      chkSaver.checked = global.ClarityUI.isDataSaver();
    }

    global.ClarityAPI.get('/me/settings')
      .then(function (res) {
        var s = (res && res.data) || {};
        if (chkSaver) chkSaver.checked = Boolean(s.data_saver_mode);
        if (chkAnon) chkAnon.checked = Boolean(s.leaderboard_anonymous);
        if (chkHidden) chkHidden.checked = Boolean(s.leaderboard_hidden);
      })
      .catch(function () {});

    window.addEventListener('clarity:data-saver-changed', function (ev) {
      if (chkSaver && ev && ev.detail) {
        chkSaver.checked = Boolean(ev.detail.enabled);
      }
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var wantDark = Boolean(chkDark && chkDark.checked);
      if (wantDark) {
        document.documentElement.setAttribute('data-theme', 'dark');
      } else {
        document.documentElement.removeAttribute('data-theme');
      }
      try {
        localStorage.setItem('clarity_theme', wantDark ? 'dark' : 'light');
      } catch (err) {}

      var saverEnabled = Boolean(chkSaver && chkSaver.checked);
      var payload = {
        data_saver_mode: saverEnabled
      };
      if (!isDosen) {
        payload.leaderboard_anonymous = Boolean(chkAnon && chkAnon.checked);
        payload.leaderboard_hidden = Boolean(chkHidden && chkHidden.checked);
      }

      if (saveBtn) saveBtn.disabled = true;
      global.ClarityAPI.put('/me/settings', payload)
        .then(function () {
          if (global.ClarityUI && global.ClarityUI.applyDataSaver) {
            global.ClarityUI.applyDataSaver(saverEnabled, false);
          }
          if (global.ClarityUI && global.ClarityUI.showToast) {
            global.ClarityUI.showToast('Preferensi akun berhasil disimpan.', 'success');
          }
        })
        .catch(function (err) {
          if (global.ClarityUI && global.ClarityUI.showToast) {
            global.ClarityUI.showToast((err && err.message) || 'Gagal menyimpan preferensi akun.', 'danger');
          }
        })
        .finally(function () {
          if (saveBtn) saveBtn.disabled = false;
        });
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    loadGamificationProfile();
    initProfileSettings();
  });
})(window);
