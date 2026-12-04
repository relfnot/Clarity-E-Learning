/* ==========================================================================
   Clarity E-Learning — Pengaturan Gamifikasi Dosen: Poin & Badge (Fitur 32)
   ========================================================================== */

(function (global) {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var courseSelect = document.getElementById('gamif-course-select');
    var rulesForm = document.getElementById('gamif-rules-form');
    var rulesStatus = document.getElementById('gamif-rules-status');
    var ontimePreview = document.getElementById('gamif-ontime-preview');
    var xpAtt = document.getElementById('xp-attendance');
    var xpQuiz = document.getElementById('xp-quiz');
    var xpBase = document.getElementById('xp-sub-base');
    var xpBonus = document.getElementById('xp-sub-bonus');
    var saveRulesBtn = document.getElementById('btn-save-gamif-rules');

    var badgeForm = document.getElementById('gamif-badge-form');
    var badgeName = document.getElementById('badge-name');
    var badgeIcon = document.getElementById('badge-icon');
    var badgeDesc = document.getElementById('badge-desc');
    var badgeCriteria = document.getElementById('badge-criteria');
    var badgeTarget = document.getElementById('badge-target');
    var addBadgeBtn = document.getElementById('btn-add-course-badge');
    var badgesList = document.getElementById('gamif-badges-list');

    if (!courseSelect || !global.ClarityAPI) return;
    var esc = global.ClarityUI.escapeHtml;
    var activeCourseId = null;

    var CRITERIA_LABELS = {
      on_time_submissions: 'Tugas tepat waktu',
      perfect_quizzes: 'Quiz skor sempurna',
      attendance_perfect: 'Presensi hadir',
      xp_total: 'Total XP',
      total_xp_events: 'Total aktivitas ber-XP'
    };

    function updatePreview() {
      var b = parseInt(xpBase.value, 10) || 0;
      var bonus = parseInt(xpBonus.value, 10) || 0;
      ontimePreview.innerHTML = 'Tugas tepat waktu memperoleh <strong>' + (b + bonus) + ' XP</strong> (' + b + ' dasar + ' + bonus + ' bonus); tugas terlambat tetap mendapat <strong>' + b + ' XP</strong> tanpa pengurangan.';
    }

    [xpBase, xpBonus].forEach(function (el) {
      if (el) el.addEventListener('input', updatePreview);
    });

    function loadCourses() {
      global.ClarityAPI.get('/courses?per_page=100')
        .then(function (res) {
          var list = (res && res.data) || [];
          if (!list.length) {
            courseSelect.innerHTML = '<option value="">Belum ada mata kuliah</option>';
            return;
          }
          courseSelect.innerHTML = list.map(function (c) {
            return '<option value="' + c.id + '">' + esc(c.code + ' — ' + c.name) + '</option>';
          }).join('');
          activeCourseId = parseInt(courseSelect.value, 10);
          loadRulesAndBadges(activeCourseId);
        })
        .catch(function (err) {
          global.ClarityUI.showToast((err && err.message) || 'Gagal memuat mata kuliah.', 'danger');
        });
    }

    function loadRulesAndBadges(courseId) {
      badgesList.innerHTML = '<div class="skeleton h-12 w-full"></div>';
      global.ClarityAPI.get('/courses/' + courseId + '/gamification-rules')
        .then(function (res) {
          var d = (res && res.data) || {};
          xpAtt.value = d.xp_attendance !== undefined ? d.xp_attendance : 15;
          xpQuiz.value = d.xp_quiz_complete !== undefined ? d.xp_quiz_complete : 50;
          xpBase.value = d.xp_submission_base !== undefined ? d.xp_submission_base : 10;
          xpBonus.value = d.xp_submission_ontime_bonus !== undefined ? d.xp_submission_ontime_bonus : 20;
          rulesStatus.textContent = d.is_default
            ? 'Menggunakan konfigurasi bawaan sistem (belum dikustomisasi).'
            : 'Menggunakan aturan poin khusus mata kuliah ini.';
          updatePreview();
          renderBadges(d.badges || []);
        })
        .catch(function (err) {
          badgesList.innerHTML = '<div class="clarity-alert clarity-alert-danger text-sm">' + esc((err && err.message) || 'Gagal memuat aturan gamifikasi.') + '</div>';
        });
    }

    function renderBadges(badges) {
      if (!badges.length) {
        badgesList.innerHTML = '<p class="text-sm text-muted">Belum ada badge khusus pada mata kuliah ini.</p>';
        return;
      }
      badgesList.innerHTML = badges.map(function (b) {
        var crit = CRITERIA_LABELS[b.criteria_type] || b.criteria_type;
        return '<div class="p-3.5 rounded-xl border border-[var(--color-border-subtle)] flex items-start justify-between gap-3">' +
          '<div class="min-w-0">' +
            '<div class="font-bold text-sm text-ink">' + esc(b.name) + '</div>' +
            '<div class="text-xs text-muted mt-0.5">' + esc(b.description) + '</div>' +
            '<div class="text-[11px] font-semibold text-accent mt-1">Kriteria: ' + esc(crit) + ' ≥ ' + b.criteria_value + '</div>' +
          '</div>' +
          '<button type="button" class="clarity-btn clarity-btn-outline clarity-btn-sm text-xs shrink-0" data-del-badge="' + b.id + '">Hapus</button>' +
        '</div>';
      }).join('');

      badgesList.querySelectorAll('[data-del-badge]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var bid = parseInt(btn.getAttribute('data-del-badge'), 10);
          btn.disabled = true;
          global.ClarityAPI.delete('/courses/' + activeCourseId + '/badges/' + bid)
            .then(function () {
              global.ClarityUI.showToast('Badge mata kuliah dihapus.', 'success');
              loadRulesAndBadges(activeCourseId);
            })
            .catch(function (err) {
              global.ClarityUI.showToast((err && err.message) || 'Gagal menghapus badge.', 'danger');
              btn.disabled = false;
            });
        });
      });
    }

    rulesForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!activeCourseId) return;
      saveRulesBtn.disabled = true;
      global.ClarityAPI.put('/courses/' + activeCourseId + '/gamification-rules', {
        xp_attendance: parseInt(xpAtt.value, 10) || 0,
        xp_submission_base: parseInt(xpBase.value, 10) || 0,
        xp_submission_ontime_bonus: parseInt(xpBonus.value, 10) || 0,
        xp_quiz_complete: parseInt(xpQuiz.value, 10) || 0
      }).then(function () {
        global.ClarityUI.showToast('Aturan poin XP mata kuliah berhasil disimpan.', 'success');
        loadRulesAndBadges(activeCourseId);
      }).catch(function (err) {
        global.ClarityUI.showToast((err && err.message) || 'Gagal menyimpan aturan poin.', 'danger');
      }).finally(function () {
        saveRulesBtn.disabled = false;
      });
    });

    badgeForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!activeCourseId) return;
      addBadgeBtn.disabled = true;
      global.ClarityAPI.post('/courses/' + activeCourseId + '/badges', {
        name: badgeName.value.trim(),
        description: badgeDesc.value.trim(),
        icon: badgeIcon.value,
        criteria_type: badgeCriteria.value,
        criteria_value: parseInt(badgeTarget.value, 10) || 1
      }).then(function () {
        global.ClarityUI.showToast('Badge mata kuliah berhasil ditambahkan.', 'success');
        badgeName.value = '';
        badgeDesc.value = '';
        badgeTarget.value = '3';
        loadRulesAndBadges(activeCourseId);
      }).catch(function (err) {
        global.ClarityUI.showToast((err && err.message) || 'Gagal menambahkan badge.', 'danger');
      }).finally(function () {
        addBadgeBtn.disabled = false;
      });
    });

    courseSelect.addEventListener('change', function () {
      activeCourseId = parseInt(courseSelect.value, 10);
      if (activeCourseId) loadRulesAndBadges(activeCourseId);
    });

    loadCourses();
  });
})(window);
