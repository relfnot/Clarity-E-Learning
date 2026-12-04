/* ==========================================================================
   Clarity E-Learning — Penilaian Tugas, Rekap Kelas & Pengaturan Bobot (Dosen)
   ========================================================================== */

(function (global) {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var courseSelect = document.getElementById('grading-course-select');
    var assignmentSelect = document.getElementById('grading-assignment-select');
    var submissionsContainer = document.getElementById('grading-submissions-container');
    var recapContainer = document.getElementById('grading-recap-container');
    var recapSummary = document.getElementById('grading-recap-summary');
    var weightsForm = document.getElementById('grade-weights-form');
    var totalIndicator = document.getElementById('weight-total-indicator');
    var exportBtn = document.getElementById('btn-export-grades-csv');
    var tabButtons = document.querySelectorAll('[data-grade-tab]');

    if (!courseSelect || !global.ClarityAPI) return;

    var esc = global.ClarityUI.escapeHtml;
    var activeCourseId = null;
    var activeAssignment = null;
    var assignmentsCache = [];

    function setTab(tabName) {
      tabButtons.forEach(function (btn) {
        var isCurrent = btn.getAttribute('data-grade-tab') === tabName;
        btn.classList.toggle('is-active', isCurrent);
        btn.setAttribute('aria-selected', isCurrent ? 'true' : 'false');
      });
      document.getElementById('tab-panel-submissions').hidden = tabName !== 'submissions';
      document.getElementById('tab-panel-recap').hidden = tabName !== 'recap';
      document.getElementById('tab-panel-weights').hidden = tabName !== 'weights';
    }

    tabButtons.forEach(function (btn) {
      btn.addEventListener('click', function () {
        setTab(btn.getAttribute('data-grade-tab'));
      });
    });

    function updateWeightTotalIndicator() {
      var fields = ['tugas', 'quiz', 'presensi', 'uts', 'uas'];
      var sum = fields.reduce(function (acc, f) {
        var el = document.getElementById('weight-' + f);
        return acc + (el ? (parseFloat(el.value) || 0) : 0);
      }, 0);
      var valid = Math.abs(sum - 100) < 0.01;
      totalIndicator.textContent = 'Total Bobot: ' + sum.toFixed(1).replace(/\.0$/, '') + '% ' + (valid ? '(Valid)' : '(Wajib tepat 100%)');
      totalIndicator.className = 'text-sm font-bold ' + (valid ? 'text-emerald-600' : 'text-accent');
    }

    ['tugas', 'quiz', 'presensi', 'uts', 'uas'].forEach(function (f) {
      var el = document.getElementById('weight-' + f);
      if (el) el.addEventListener('input', updateWeightTotalIndicator);
    });

    function loadCourses() {
      global.ClarityAPI.get('/courses?per_page=100')
        .then(function (res) {
          var list = (res && res.data) || [];
          if (!list.length) {
            courseSelect.innerHTML = '<option value="">Belum ada mata kuliah</option>';
            submissionsContainer.innerHTML = '<p class="text-sm text-muted">Belum ada mata kuliah yang Anda ampu.</p>';
            return;
          }
          var paramCourse = global.ClarityUI.getQueryParam('course_id');
          courseSelect.innerHTML = list.map(function (c) {
            return '<option value="' + c.id + '">' + esc(c.code + ' - ' + c.name) + '</option>';
          }).join('');
          if (paramCourse && list.some(function (c) { return String(c.id) === String(paramCourse); })) {
            courseSelect.value = paramCourse;
          }
          onCourseChange();
        })
        .catch(function (err) {
          submissionsContainer.innerHTML = '<div class="clarity-alert clarity-alert-danger text-sm">' + esc((err && err.message) || 'Gagal memuat daftar mata kuliah.') + '</div>';
        });
    }

    function onCourseChange() {
      activeCourseId = parseInt(courseSelect.value, 10);
      if (!activeCourseId) return;
      loadAssignments(activeCourseId);
      loadClassGrades(activeCourseId);
      loadWeights(activeCourseId);
    }

    function loadAssignments(courseId) {
      assignmentSelect.innerHTML = '<option value="">Memuat tugas…</option>';
      submissionsContainer.innerHTML = '<div class="skeleton h-24 w-full"></div>';

      global.ClarityAPI.get('/courses/' + courseId + '/assignments')
        .then(function (res) {
          assignmentsCache = (res && res.data) || [];
          if (!assignmentsCache.length) {
            assignmentSelect.innerHTML = '<option value="">Belum ada tugas pada mata kuliah ini</option>';
            submissionsContainer.innerHTML = '<p class="text-sm text-muted">Belum ada tugas yang dibuat pada mata kuliah ini.</p>';
            return;
          }
          var paramAid = global.ClarityUI.getQueryParam('assignment_id');
          assignmentSelect.innerHTML = assignmentsCache.map(function (a) {
            return '<option value="' + a.id + '">' + esc(a.title) + ' (Maks ' + a.max_score + ')</option>';
          }).join('');
          if (paramAid && assignmentsCache.some(function (a) { return String(a.id) === String(paramAid); })) {
            assignmentSelect.value = paramAid;
          }
          loadSubmissions(parseInt(assignmentSelect.value, 10));
        })
        .catch(function (err) {
          submissionsContainer.innerHTML = '<div class="clarity-alert clarity-alert-danger text-sm">' + esc((err && err.message) || 'Gagal memuat daftar tugas.') + '</div>';
        });
    }

    function loadSubmissions(assignmentId) {
      activeAssignment = assignmentsCache.find(function (a) { return a.id === assignmentId; }) || { max_score: 100 };
      submissionsContainer.innerHTML = '<div class="skeleton h-32 w-full"></div>';

      global.ClarityAPI.get('/assignments/' + assignmentId + '/submissions?per_page=100')
        .then(function (res) {
          var rows = (res && res.data) || [];
          if (!rows.length) {
            submissionsContainer.innerHTML = '<p class="text-sm text-muted">Belum ada mahasiswa terdaftar pada kelas ini.</p>';
            return;
          }
          var maxScore = activeAssignment.max_score || 100;
          var html = '<div class="overflow-x-auto"><table class="w-full text-sm border-collapse">' +
            '<thead><tr class="border-b border-[var(--color-border-subtle)] text-left text-xs uppercase text-muted">' +
            '<th class="py-2.5 pr-3">Mahasiswa</th><th class="py-2.5 px-3">Status</th><th class="py-2.5 px-3">Lampiran</th>' +
            '<th class="py-2.5 px-3">Nilai (0-' + maxScore + ')</th><th class="py-2.5 px-3">Feedback</th><th class="py-2.5 pl-3">Aksi</th>' +
            '</tr></thead><tbody class="divide-y divide-[var(--color-border-subtle)]">';

          rows.forEach(function (r) {
            var hasSubmission = Boolean(r.id);
            var statusBadge = !hasSubmission
              ? '<span class="clarity-badge">Belum kumpul</span>'
              : (r.is_late ? '<span class="clarity-badge clarity-badge-warning">Terlambat</span>' : '<span class="clarity-badge clarity-badge-success">Tepat waktu</span>');

            var attachment = '-';
            if (hasSubmission) {
              var parts = [];
              if (r.file_name) {
                parts.push('<button type="button" class="text-accent underline text-xs" data-dl-sub="' + r.id + '">' + esc(r.file_name) + '</button>');
              }
              if (r.link_url) {
                parts.push('<a class="text-accent underline text-xs" href="' + esc(r.link_url) + '" target="_blank" rel="noopener noreferrer">Tautan</a>');
              }
              attachment = parts.join(' · ') || '-';
            }

            html += '<tr>' +
              '<td class="py-3 pr-3"><div class="font-semibold text-ink">' + esc(r.student_name) + '</div><div class="text-xs font-mono text-muted">' + esc(r.nim_nip) + '</div></td>' +
              '<td class="py-3 px-3">' + statusBadge + '</td>' +
              '<td class="py-3 px-3">' + attachment + '</td>';

            if (hasSubmission) {
              html += '<td class="py-3 px-3"><input type="number" min="0" max="' + maxScore + '" step="0.5" class="clarity-input text-sm w-24" data-score-input="' + r.id + '" value="' + (r.score !== null && r.score !== undefined ? r.score : '') + '" placeholder="0-' + maxScore + '"></td>' +
                '<td class="py-3 px-3"><input type="text" class="clarity-input text-sm w-52" data-feedback-input="' + r.id + '" value="' + esc(r.feedback || '') + '" placeholder="Catatan dosen (opsional)"></td>' +
                '<td class="py-3 pl-3"><button type="button" class="clarity-btn clarity-btn-primary clarity-btn-sm" data-save-grade="' + r.id + '">Simpan</button></td>';
            } else {
              html += '<td class="py-3 px-3 text-muted" colspan="3">Menunggu pengumpulan mahasiswa</td>';
            }
            html += '</tr>';
          });

          html += '</tbody></table></div>';
          submissionsContainer.innerHTML = html;

          submissionsContainer.querySelectorAll('[data-save-grade]').forEach(function (btn) {
            btn.addEventListener('click', function () {
              var subId = parseInt(btn.getAttribute('data-save-grade'), 10);
              var scoreInput = submissionsContainer.querySelector('[data-score-input="' + subId + '"]');
              var fbInput = submissionsContainer.querySelector('[data-feedback-input="' + subId + '"]');
              var scoreVal = scoreInput ? scoreInput.value.trim() : '';
              if (scoreVal === '') {
                global.ClarityUI.showToast('Masukkan angka nilai terlebih dahulu.', 'warning');
                return;
              }
              btn.disabled = true;
              global.ClarityAPI.put('/submissions/' + subId + '/grade', {
                score: parseFloat(scoreVal),
                feedback: fbInput ? fbInput.value.trim() : ''
              }).then(function () {
                global.ClarityUI.showToast('Nilai berhasil disimpan & notifikasi dikirim ke mahasiswa.', 'success');
                loadClassGrades(activeCourseId);
              }).catch(function (err) {
                global.ClarityUI.showToast((err && err.message) || 'Gagal menyimpan nilai.', 'danger');
              }).finally(function () {
                btn.disabled = false;
              });
            });
          });

          submissionsContainer.querySelectorAll('[data-dl-sub]').forEach(function (btn) {
            btn.addEventListener('click', function () {
              var subId = btn.getAttribute('data-dl-sub');
              var token = global.ClarityAuth.getToken();
              fetch(global.ClarityAPI.apiUrl('/submissions/' + subId + '/download'), {
                headers: { Authorization: 'Bearer ' + token }
              }).then(function (resp) {
                if (!resp.ok) throw new Error('Gagal mengunduh berkas.');
                return resp.blob();
              }).then(function (blob) {
                var url = URL.createObjectURL(blob);
                var a = document.createElement('a');
                a.href = url;
                a.download = btn.textContent || 'submission';
                document.body.appendChild(a);
                a.click();
                a.remove();
                URL.revokeObjectURL(url);
              }).catch(function (e) {
                global.ClarityUI.showToast(e.message || 'Gagal mengunduh.', 'danger');
              });
            });
          });
        })
        .catch(function (err) {
          submissionsContainer.innerHTML = '<div class="clarity-alert clarity-alert-danger text-sm">' + esc((err && err.message) || 'Gagal memuat pengumpulan.') + '</div>';
        });
    }

    function loadClassGrades(courseId) {
      recapContainer.innerHTML = '<div class="skeleton h-32 w-full"></div>';
      global.ClarityAPI.get('/courses/' + courseId + '/grades')
        .then(function (res) {
          var items = (res && res.data) || [];
          var meta = (res && res.meta) || {};
          recapSummary.textContent = 'Jumlah peserta: ' + items.length + ' · Rata-rata kelas: ' + (meta.class_average !== null && meta.class_average !== undefined ? meta.class_average : 'Belum ada');

          if (!items.length) {
            recapContainer.innerHTML = '<p class="text-sm text-muted">Belum ada mahasiswa terdaftar.</p>';
            return;
          }

          var html = '<table class="w-full text-sm border-collapse">' +
            '<thead><tr class="border-b border-[var(--color-border-subtle)] text-left text-xs uppercase text-muted">' +
            '<th class="py-2.5 pr-3">Mahasiswa</th><th class="py-2.5 px-2">Tugas</th><th class="py-2.5 px-2">Quiz</th>' +
            '<th class="py-2.5 px-2">Presensi</th><th class="py-2.5 px-2">UTS</th><th class="py-2.5 px-2">UAS</th>' +
            '<th class="py-2.5 px-2">Nilai Akhir</th><th class="py-2.5 pl-2">Mutu</th>' +
            '</tr></thead><tbody class="divide-y divide-[var(--color-border-subtle)]">';

          items.forEach(function (row) {
            var c = row.components || {};
            var fmt = function (comp) {
              return (comp && comp.average !== null && comp.average !== undefined) ? comp.average : '<span class="text-muted text-xs">Belum ada</span>';
            };
            html += '<tr>' +
              '<td class="py-3 pr-3"><div class="font-semibold text-ink">' + esc(row.student_name) + '</div><div class="text-xs font-mono text-muted">' + esc(row.nim_nip) + '</div></td>' +
              '<td class="py-3 px-2 tabular-nums">' + fmt(c.tugas) + '</td>' +
              '<td class="py-3 px-2 tabular-nums">' + fmt(c.quiz) + '</td>' +
              '<td class="py-3 px-2 tabular-nums">' + fmt(c.presensi) + '</td>' +
              '<td class="py-3 px-2"><div class="flex items-center gap-1">' +
                '<input type="number" min="0" max="100" step="0.5" class="clarity-input text-xs w-16" data-exam-input="' + row.student_id + '-uts" value="' + (c.uts && c.uts.average !== null ? c.uts.average : '') + '" placeholder="-">' +
                '<button type="button" class="clarity-btn clarity-btn-outline clarity-btn-sm text-xs px-2" data-save-exam="' + row.student_id + '-uts">OK</button>' +
              '</div></td>' +
              '<td class="py-3 px-2"><div class="flex items-center gap-1">' +
                '<input type="number" min="0" max="100" step="0.5" class="clarity-input text-xs w-16" data-exam-input="' + row.student_id + '-uas" value="' + (c.uas && c.uas.average !== null ? c.uas.average : '') + '" placeholder="-">' +
                '<button type="button" class="clarity-btn clarity-btn-outline clarity-btn-sm text-xs px-2" data-save-exam="' + row.student_id + '-uas">OK</button>' +
              '</div></td>' +
              '<td class="py-3 px-2 font-bold tabular-nums">' +
                (row.final_score !== null ? row.final_score : '<span class="text-muted text-xs font-normal">Belum ada</span>') +
                (Number(row.bonus_score || 0) > 0 ? ' <span class="clarity-tag clarity-tag-success ml-1">+' + esc(row.bonus_score) + '</span>' : '') +
              '</td>' +
              '<td class="py-3 pl-2"><span class="clarity-badge">' + esc(row.letter_grade || '-') + '</span></td>' +
              '</tr>';
          });
          html += '</tbody></table>';
          recapContainer.innerHTML = html;

          recapContainer.querySelectorAll('[data-save-exam]').forEach(function (btn) {
            btn.addEventListener('click', function () {
              var parts = btn.getAttribute('data-save-exam').split('-');
              var studentId = parseInt(parts[0], 10);
              var comp = parts[1];
              var inp = recapContainer.querySelector('[data-exam-input="' + studentId + '-' + comp + '"]');
              if (!inp || inp.value.trim() === '') {
                global.ClarityUI.showToast('Isi nilai ' + comp.toUpperCase() + ' terlebih dahulu.', 'warning');
                return;
              }
              btn.disabled = true;
              global.ClarityAPI.put('/courses/' + activeCourseId + '/grades/students/' + studentId + '/components', {
                component: comp,
                score: parseFloat(inp.value)
              }).then(function () {
                global.ClarityUI.showToast('Nilai ' + comp.toUpperCase() + ' tersimpan.', 'success');
                loadClassGrades(activeCourseId);
              }).catch(function (err) {
                global.ClarityUI.showToast((err && err.message) || 'Gagal menyimpan nilai.', 'danger');
              }).finally(function () {
                btn.disabled = false;
              });
            });
          });
        })
        .catch(function (err) {
          recapContainer.innerHTML = '<div class="clarity-alert clarity-alert-danger text-sm">' + esc((err && err.message) || 'Gagal memuat rekap kelas.') + '</div>';
        });
    }

    function loadWeights(courseId) {
      global.ClarityAPI.get('/courses/' + courseId + '/grade-weights')
        .then(function (res) {
          var w = (res && res.data) || {};
          ['tugas', 'quiz', 'presensi', 'uts', 'uas'].forEach(function (f) {
            var el = document.getElementById('weight-' + f);
            if (el) el.value = w[f] !== undefined ? w[f] : 0;
          });
          updateWeightTotalIndicator();
        });
    }

    weightsForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!activeCourseId) return;
      var payload = {};
      ['tugas', 'quiz', 'presensi', 'uts', 'uas'].forEach(function (f) {
        payload[f] = parseFloat(document.getElementById('weight-' + f).value) || 0;
      });
      global.ClarityAPI.put('/courses/' + activeCourseId + '/grade-weights', payload)
        .then(function () {
          global.ClarityUI.showToast('Bobot nilai berhasil diperbarui.', 'success');
          loadClassGrades(activeCourseId);
        })
        .catch(function (err) {
          global.ClarityUI.showToast((err && err.message) || 'Gagal menyimpan bobot.', 'danger');
        });
    });

    if (exportBtn) {
      exportBtn.addEventListener('click', function () {
        if (!activeCourseId) return;
        var token = global.ClarityAuth.getToken();
        fetch(global.ClarityAPI.apiUrl('/courses/' + activeCourseId + '/grades/export'), {
          headers: { Authorization: 'Bearer ' + token }
        }).then(function (resp) {
          if (!resp.ok) throw new Error('Gagal mengekspor CSV.');
          return resp.blob();
        }).then(function (blob) {
          var url = URL.createObjectURL(blob);
          var a = document.createElement('a');
          a.href = url;
          a.download = 'rekap_nilai_kelas_' + activeCourseId + '.csv';
          document.body.appendChild(a);
          a.click();
          a.remove();
          URL.revokeObjectURL(url);
        }).catch(function (err) {
          global.ClarityUI.showToast(err.message || 'Gagal ekspor CSV.', 'danger');
        });
      });
    }

    courseSelect.addEventListener('change', onCourseChange);
    assignmentSelect.addEventListener('change', function () {
      var aid = parseInt(assignmentSelect.value, 10);
      if (aid) loadSubmissions(aid);
    });

    loadCourses();
  });
})(window);
