/* ==========================================================================
   Clarity E-Learning — Halaman Rekap Nilai & Progress Mahasiswa
   ========================================================================== */

(function (global) {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var courseSelect = document.getElementById('grades-course-select');
    var summaryGrid = document.getElementById('grades-summary-grid');
    var componentsGrid = document.getElementById('grades-components-grid');
    var assignmentsList = document.getElementById('grades-assignments-list');
    var quizzesList = document.getElementById('grades-quizzes-list');

    if (!courseSelect || !global.ClarityAPI) return;
    var esc = global.ClarityUI.escapeHtml;

    function loadCourses() {
      global.ClarityAPI.get('/courses?per_page=100')
        .then(function (res) {
          var list = (res && res.data) || [];
          if (!list.length) {
            courseSelect.innerHTML = '<option value="">Belum ada mata kuliah</option>';
            summaryGrid.innerHTML = '<div class="clarity-card p-5 md:col-span-3 text-sm text-muted">Anda belum terdaftar di mata kuliah mana pun.</div>';
            return;
          }
          var paramCourse = global.ClarityUI.getQueryParam('course_id');
          courseSelect.innerHTML = list.map(function (c) {
            return '<option value="' + c.id + '">' + esc(c.code + ' - ' + c.name) + '</option>';
          }).join('');
          if (paramCourse && list.some(function (c) { return String(c.id) === String(paramCourse); })) {
            courseSelect.value = paramCourse;
          }
          loadCourseGradeAndProgress(parseInt(courseSelect.value, 10));
        })
        .catch(function (err) {
          summaryGrid.innerHTML = '<div class="clarity-alert clarity-alert-danger md:col-span-3 text-sm">' + esc((err && err.message) || 'Gagal memuat mata kuliah.') + '</div>';
        });
    }

    function loadCourseGradeAndProgress(courseId) {
      summaryGrid.innerHTML = '<div class="clarity-card p-5"><div class="skeleton h-20 w-full"></div></div><div class="clarity-card p-5"><div class="skeleton h-20 w-full"></div></div><div class="clarity-card p-5"><div class="skeleton h-20 w-full"></div></div>';

      Promise.all([
        global.ClarityAPI.get('/courses/' + courseId + '/grades/me'),
        global.ClarityAPI.get('/courses/' + courseId + '/progress/me').catch(function () { return null; })
      ]).then(function (results) {
        var g = (results[0] && results[0].data) || {};
        var p = (results[1] && results[1].data) || null;

        var finalScoreText = g.final_score !== null && g.final_score !== undefined ? g.final_score : '-';
        var letterText = g.letter_grade || 'Belum ada';
        var classAvgText = g.class_average !== null && g.class_average !== undefined ? g.class_average : 'Belum ada';
        var progressPercent = p ? p.overall_progress_percent : 0;

        summaryGrid.innerHTML =
          '<div class="clarity-card p-5 space-y-1">' +
            '<span class="text-xs font-semibold uppercase text-muted">Nilai Akhir Sementara</span>' +
            '<div class="flex items-baseline gap-2.5">' +
              '<span class="text-3xl font-extrabold text-ink tabular-nums">' + esc(finalScoreText) + '</span>' +
              '<span class="clarity-badge clarity-badge-primary">' + esc(letterText) + '</span>' +
            '</div>' +
            '<span class="text-xs text-muted">Bobot terisi: ' + esc(g.completed_weight_percent || 0) + '% dari 100%</span>' +
            (Number(g.bonus_score || 0) > 0
              ? '<div class="mt-1"><span class="clarity-tag clarity-tag-success">+' + esc(g.bonus_score) + ' Poin Reward Leaderboard</span></div>'
              : '') +
          '</div>' +
          '<div class="clarity-card p-5 space-y-1">' +
            '<span class="text-xs font-semibold uppercase text-muted">Rata-rata Kelas (Anonim)</span>' +
            '<div class="text-3xl font-extrabold text-ink tabular-nums">' + esc(classAvgText) + '</div>' +
            '<span class="text-xs text-muted">Pembanding performa di kelas ini</span>' +
          '</div>' +
          '<div class="clarity-card p-5 space-y-2">' +
            '<div class="flex items-center justify-between">' +
              '<span class="text-xs font-semibold uppercase text-muted">Progress Belajar</span>' +
              '<span class="text-sm font-extrabold text-accent tabular-nums">' + progressPercent + '%</span>' +
            '</div>' +
            '<div class="w-full h-2.5 rounded-full bg-[var(--color-border-subtle)] overflow-hidden">' +
              '<div class="h-full rounded-full bg-[var(--color-accent)]" style="width:' + Math.min(100, Math.max(0, progressPercent)) + '%"></div>' +
            '</div>' +
            (p ? '<span class="text-xs text-muted">Materi ' + p.materials_completed + '/' + p.materials_total + ' · Tugas ' + p.assignments_submitted + '/' + p.assignments_total + ' · Quiz ' + p.quizzes_completed + '/' + p.quizzes_total + '</span>' : '') +
          '</div>';

        var compMeta = [
          { key: 'tugas', label: 'Tugas' },
          { key: 'quiz', label: 'Quiz' },
          { key: 'presensi', label: 'Presensi' },
          { key: 'uts', label: 'UTS' },
          { key: 'uas', label: 'UAS' }
        ];
        var comps = g.components || {};
        componentsGrid.innerHTML = compMeta.map(function (m) {
          var item = comps[m.key] || { average: null, weight: 0, status: 'belum_ada' };
          var hasVal = item.average !== null && item.average !== undefined;
          return '<div class="p-4 rounded-xl border border-[var(--color-border-subtle)] space-y-1">' +
            '<div class="flex items-center justify-between text-xs text-muted">' +
              '<span class="font-semibold text-ink">' + m.label + '</span>' +
              '<span>Bobot ' + item.weight + '%</span>' +
            '</div>' +
            '<div class="text-2xl font-extrabold tabular-nums ' + (hasVal ? 'text-ink' : 'text-muted text-base') + '">' +
              (hasVal ? item.average : 'Belum ada') +
            '</div>' +
          '</div>';
        }).join('');

        var breakdown = g.breakdown || {};
        var assigns = breakdown.assignments || [];
        assignmentsList.innerHTML = assigns.length ? assigns.map(function (a) {
          return '<div class="p-3.5 rounded-xl border border-[var(--color-border-subtle)] flex items-start justify-between gap-3">' +
            '<div class="min-w-0">' +
              '<div class="font-semibold text-sm text-ink">' + esc(a.title) + '</div>' +
              (a.feedback ? '<div class="text-xs text-muted mt-1">Catatan: ' + esc(a.feedback) + '</div>' : '') +
            '</div>' +
            '<div class="text-right shrink-0">' +
              '<div class="font-bold text-sm tabular-nums">' + (a.score !== null && a.score !== undefined ? a.score + ' / ' + a.max_score : '<span class="text-muted font-normal">Belum dinilai</span>') + '</div>' +
            '</div>' +
          '</div>';
        }).join('') : '<p class="text-sm text-muted">Belum ada tugas pada mata kuliah ini.</p>';

        var quizzes = breakdown.quizzes || [];
        quizzesList.innerHTML = quizzes.length ? quizzes.map(function (q) {
          return '<div class="p-3.5 rounded-xl border border-[var(--color-border-subtle)] flex items-center justify-between gap-3">' +
            '<div class="min-w-0">' +
              '<div class="font-semibold text-sm text-ink">' + esc(q.title) + '</div>' +
              '<div class="text-xs text-muted">Percobaan: ' + q.attempts_count + '</div>' +
            '</div>' +
            '<div class="font-bold text-sm tabular-nums shrink-0">' +
              (q.best_score !== null && q.best_score !== undefined ? q.best_score : '<span class="text-muted font-normal">Belum ada</span>') +
            '</div>' +
          '</div>';
        }).join('') : '<p class="text-sm text-muted">Belum ada quiz pada mata kuliah ini.</p>';
      }).catch(function (err) {
        summaryGrid.innerHTML = '<div class="clarity-alert clarity-alert-danger md:col-span-3 text-sm">' + esc((err && err.message) || 'Gagal memuat nilai.') + '</div>';
      });
    }

    courseSelect.addEventListener('change', function () {
      var cid = parseInt(courseSelect.value, 10);
      if (cid) loadCourseGradeAndProgress(cid);
    });

    loadCourses();
  });
})(window);
