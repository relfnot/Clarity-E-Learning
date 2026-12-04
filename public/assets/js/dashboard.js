/* ==========================================================================
   Clarity E-Learning — Interaksi Dashboard (Mini Kalender & Agregasi API)
   ========================================================================== */

(function (global) {
  'use strict';

  var MONTH_NAMES = [
    'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
    'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
  ];

  function esc(value) {
    if (global.ClarityHelpers && global.ClarityHelpers.esc) {
      return global.ClarityHelpers.esc(value);
    }
    if (value === null || value === undefined) return '';
    return String(value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function pad2(n) {
    return n < 10 ? '0' + n : String(n);
  }

  function toYmd(year, monthZeroBased, day) {
    return year + '-' + pad2(monthZeroBased + 1) + '-' + pad2(day);
  }

  function wibDateOf(isoStr) {
    if (!isoStr) return '';
    var d = new Date(isoStr);
    if (isNaN(d.getTime())) return String(isoStr).slice(0, 10);
    return d.toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
  }

  function groupEventsByDate(events) {
    var map = {};
    (events || []).forEach(function (ev) {
      var ymd = wibDateOf(ev && ev.start_at);
      if (!ymd) return;
      if (!map[ymd]) map[ymd] = [];
      map[ymd].push(ev);
    });
    return map;
  }

  function paintMiniCalendar(gridEl, year, month, todayIso, eventsByDate) {
    var baseCalHref = global.ClarityAPI && global.ClarityAPI.pageUrl ? global.ClarityAPI.pageUrl('calendar.php') : 'calendar.php';
    var headers = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
    var firstDay = new Date(Date.UTC(year, month, 1));
    var daysInMonth = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
    var startOffset = (firstDay.getUTCDay() + 6) % 7;
    var prevLast = new Date(Date.UTC(year, month, 0)).getUTCDate();
    var totalCells = Math.ceil((startOffset + daysInMonth) / 7) * 7;

    var html = headers.map(function (h) {
      return '<div class="mini-cal-head">' + h + '</div>';
    }).join('');

    for (var i = 0; i < totalCells; i++) {
      if (i < startOffset) {
        html += '<span class="mini-cal-cell is-outside">' + (prevLast - startOffset + i + 1) + '</span>';
      } else if (i >= startOffset + daysInMonth) {
        html += '<span class="mini-cal-cell is-outside">' + (i - (startOffset + daysInMonth) + 1) + '</span>';
      } else {
        var d = i - startOffset + 1;
        var ymd = toYmd(year, month, d);
        var dayEvents = eventsByDate[ymd] || [];
        var count = dayEvents.length;

        var cls = 'mini-cal-cell';
        if (count >= 3) cls += ' lvl-3';
        else if (count === 2) cls += ' lvl-2';
        else if (count === 1) cls += ' lvl-1';
        if (ymd === todayIso) cls += ' is-today';

        var dateLabel = d + ' ' + MONTH_NAMES[month] + ' ' + year;
        var tip = count > 0
          ? dateLabel + ' (' + count + ' agenda): ' + dayEvents.slice(0, 3).map(function (ev) { return ev.title || 'Agenda'; }).join(', ')
          : dateLabel + ': Tidak ada agenda';
        var href = baseCalHref + '?date=' + encodeURIComponent(ymd);

        html += '<a class="' + cls + '" href="' + esc(href) + '" title="' + esc(tip) + '" aria-label="' + esc(tip) + '">' + d + '</a>';
      }
    }

    gridEl.innerHTML = html;
  }

  function loadMiniCalendar() {
    var gridEl = document.getElementById('mini-cal-grid');
    var monthLabelEl = document.getElementById('mini-cal-month');
    if (!gridEl) return;

    var wibIso = new Date().toLocaleDateString('en-CA', { timeZone: 'Asia/Jakarta' });
    var parts = wibIso.split('-');
    var year = parseInt(parts[0], 10);
    var month = parseInt(parts[1], 10) - 1;

    if (monthLabelEl) {
      monthLabelEl.textContent = MONTH_NAMES[month] + ' ' + year;
    }

    paintMiniCalendar(gridEl, year, month, wibIso, {});

    if (!global.ClarityAPI || typeof global.ClarityAPI.get !== 'function') return;
    if (global.ClarityAuth && typeof global.ClarityAuth.getToken === 'function' && !global.ClarityAuth.getToken()) return;

    var fromStr = toYmd(year, month, 1);
    var lastDay = new Date(Date.UTC(year, month + 1, 0)).getUTCDate();
    var toStr = toYmd(year, month, lastDay);

    global.ClarityAPI.get('/calendar?from=' + encodeURIComponent(fromStr) + '&to=' + encodeURIComponent(toStr))
      .then(function (res) {
        var events = Array.isArray(res && res.data) ? res.data : [];
        paintMiniCalendar(gridEl, year, month, wibIso, groupEventsByDate(events));
      })
      .catch(function () { });
  }

  function bindTaskFilterButtons(containerSelector) {
    var reducedMotion = global.matchMedia && global.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var filterBtns = document.querySelectorAll('[data-task-filter]');
    var container = document.querySelector(containerSelector);
    if (!filterBtns.length || !container) return;

    function applyFilter(filter) {
      var items = container.querySelectorAll('[data-task-item]');
      var visibleCount = 0;
      items.forEach(function (item) {
        var category = item.getAttribute('data-task-item') || '';
        var match = filter === 'all' || category.split(' ').indexOf(filter) !== -1;
        item.hidden = !match;
        if (match) {
          visibleCount++;
          if (!reducedMotion) {
            item.classList.remove('is-entering');
            void item.offsetWidth;
            item.classList.add('is-entering');
          }
        }
      });

      var emptyFilterEl = container.querySelector('[data-filter-empty]');
      if (emptyFilterEl) {
        emptyFilterEl.hidden = visibleCount > 0;
      }
    }

    filterBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        var filter = btn.getAttribute('data-task-filter');
        filterBtns.forEach(function (b) {
          var active = b === btn;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        applyFilter(filter);
      });
    });

    var activeBtn = document.querySelector('[data-task-filter].is-active');
    if (activeBtn) {
      applyFilter(activeBtn.getAttribute('data-task-filter'));
    }
  }

  function formatRelativeDeadline(iso) {
    if (!iso) return '-';
    if (global.ClarityHelpers && global.ClarityHelpers.formatDateTime) {
      return global.ClarityHelpers.formatDateTime(iso);
    }
    return String(iso);
  }

  function renderStudentCourses(courses) {
    var gridEl = document.getElementById('dash-courses-grid');
    if (!gridEl) return;

    if (!courses.length) {
      gridEl.innerHTML = global.ClarityHelpers.renderEmpty(
        'Belum Ada Mata Kuliah',
        'Anda belum terdaftar pada mata kuliah mana pun pada semester ini.',
        '<a class="clarity-btn clarity-btn-outline clarity-btn-sm" href="courses.php">Buka Daftar Mata Kuliah</a>'
      );
      return;
    }

    var html = '<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">';
    courses.slice(0, 4).forEach(function (c, idx) {
      var coverClass = 'course-tile-cover-' + ((idx % 4) + 1);
      var pct = typeof c.progress_percent === 'number' ? c.progress_percent : 0;
      var ringHtml = (global.ClarityUI && global.ClarityUI.renderProgressRing)
        ? global.ClarityUI.renderProgressRing(pct, 52)
        : '<span class="text-sm font-extrabold text-accent tabular-nums">' + pct + '%</span>';
      var bd = c.progress_breakdown || {};
      var breakdownText = (bd.materials_total !== undefined)
        ? 'Materi ' + (bd.materials_completed || 0) + '/' + (bd.materials_total || 0) +
        ' · Tugas ' + (bd.assignments_submitted || 0) + '/' + (bd.assignments_total || 0) +
        ' · Quiz ' + (bd.quizzes_completed || 0) + '/' + (bd.quizzes_total || 0)
        : (c.meetings_count || 0) + ' pertemuan';

      html += '<a class="course-tile-card" href="' + esc(global.ClarityAPI.pageUrl('course-detail.php') + '?id=' + c.id) + '">' +
        '<div class="course-tile-cover ' + coverClass + '">' +
        '  <div class="flex items-center justify-between gap-2 text-xs font-semibold text-accent">' +
        '    <span class="font-mono">' + esc(c.code) + '</span>' +
        '    <span>' + esc(c.credits) + ' SKS</span>' +
        '  </div>' +
        '  <div class="text-xs font-medium text-secondary truncate">' + esc(c.lecturer_name || 'Dosen Pengampu') + '</div>' +
        '</div>' +
        '<div class="px-2 pb-2 flex items-center justify-between gap-3">' +
        '  <div class="min-w-0 space-y-1.5">' +
        '    <div class="text-base font-bold text-ink leading-snug">' + esc(c.name) + '</div>' +
        '    <div class="text-xs font-medium text-muted truncate">' + esc(breakdownText) + '</div>' +
        '  </div>' +
        ringHtml +
        '</div>' +
        '</a>';
    });
    html += '</div>';
    gridEl.innerHTML = html;
  }

  function renderStudentGrades(courses) {
    var gradesEl = document.getElementById('dash-grades-list');
    if (!gradesEl) return;

    var graded = courses.filter(function (c) {
      return c.student_score !== null || c.class_average !== null;
    });

    if (!graded.length) {
      gradesEl.innerHTML = '<div class="text-sm text-muted">Belum ada nilai tugas yang dipublikasikan oleh dosen pada mata kuliah Anda.</div>';
      return;
    }

    var chartW = 560;
    var chartH = 190;
    var padL = 34;
    var padR = 16;
    var padT = 16;
    var padB = 34;
    var plotW = chartW - padL - padR;
    var plotH = chartH - padT - padB;
    var groupW = plotW / Math.max(1, graded.length);
    var barW = Math.min(22, Math.max(12, Math.floor(groupW * 0.28)));

    var gridSvg = [0, 50, 100].map(function (tick) {
      var y = padT + plotH - (tick / 100) * plotH;
      return '<line x1="' + padL + '" y1="' + y.toFixed(1) + '" x2="' + (chartW - padR) + '" y2="' + y.toFixed(1) + '" stroke="var(--color-rule-2)" stroke-width="1"/>' +
        '<text x="' + (padL - 6) + '" y="' + (y + 4).toFixed(1) + '" text-anchor="end" font-size="10" fill="var(--color-muted)" font-family="var(--font-mono)">' + tick + '</text>';
    }).join('');

    var barsSvg = graded.map(function (c, i) {
      var selfVal = c.student_score !== null ? Math.min(100, Math.max(0, Number(c.student_score))) : 0;
      var classVal = c.class_average !== null ? Math.min(100, Math.max(0, Number(c.class_average))) : 0;
      var cx = padL + groupW * i + groupW / 2;
      var selfH = (selfVal / 100) * plotH;
      var classH = (classVal / 100) * plotH;
      var selfY = padT + plotH - selfH;
      var classY = padT + plotH - classH;
      var shortCode = String(c.code || c.name || '').slice(0, 10);

      return '<g>' +
        '<rect x="' + (cx - barW - 2).toFixed(1) + '" y="' + selfY.toFixed(1) + '" width="' + barW + '" height="' + Math.max(2, selfH).toFixed(1) + '" rx="4" fill="var(--color-accent)">' +
        '<title>' + esc(c.name) + ' - Saya: ' + (c.student_score !== null ? esc(selfVal) : '-') + '</title></rect>' +
        '<rect x="' + (cx + 2).toFixed(1) + '" y="' + classY.toFixed(1) + '" width="' + barW + '" height="' + Math.max(2, classH).toFixed(1) + '" rx="4" fill="var(--color-rule-strong)">' +
        '<title>' + esc(c.name) + ' - Rata-rata Kelas: ' + (c.class_average !== null ? esc(classVal) : '-') + '</title></rect>' +
        '<text x="' + cx.toFixed(1) + '" y="' + (chartH - 12) + '" text-anchor="middle" font-size="10" font-weight="600" fill="var(--color-muted)" font-family="var(--font-mono)">' + esc(shortCode) + '</text>' +
        '</g>';
    }).join('');

    var svgHtml = '<div class="w-full overflow-x-auto">' +
      '<svg viewBox="0 0 ' + chartW + ' ' + chartH + '" class="w-full h-auto min-w-[340px]" role="img" aria-label="Grafik perbandingan nilai saya dan rata-rata kelas">' +
      gridSvg + barsSvg +
      '</svg></div>';

    var rowsHtml = graded.map(function (c) {
      return '<tr>' +
        '<td class="font-semibold text-ink">' + esc(c.name) + '</td>' +
        '<td class="font-mono tabular-nums text-accent font-bold">' + (c.student_score !== null ? esc(c.student_score) : '-') + '</td>' +
        '<td class="font-mono tabular-nums text-muted">' + (c.class_average !== null ? esc(c.class_average) : '-') + '</td>' +
        '</tr>';
    }).join('');

    var tableHtml = '<details class="pt-2 border-t border-[var(--color-border-subtle)]">' +
      '<summary class="text-xs font-semibold text-primary-text cursor-pointer select-none">Lihat tabel ringkasan nilai</summary>' +
      '<div class="overflow-x-auto mt-3">' +
      '<table class="clarity-table"><thead><tr><th>Mata Kuliah</th><th>Nilai Saya</th><th>Rata-rata Kelas</th></tr></thead><tbody>' + rowsHtml + '</tbody></table>' +
      '</div></details>';

    gradesEl.innerHTML = svgHtml + tableHtml;
  }

  function renderStudentTasks(tasks) {
    var tasksEl = document.getElementById('dash-tasks-list');
    if (!tasksEl) return;

    if (!tasks.length) {
      tasksEl.innerHTML = '<div class="clarity-card p-5 text-sm text-muted">Tidak ada tugas atau quiz mendatang saat ini.</div>';
      return;
    }

    var chevron = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-muted shrink-0" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>';
    var html = '';

    tasks.forEach(function (t) {
      var cat = t.is_submitted ? 'done' : 'pending';
      var iconClass = t.is_submitted ? 'task-icon-green' : (t.kind === 'quiz' ? 'task-icon-amber' : (t.urgency === 'j3' || t.urgency === 'h1' ? 'task-icon-red' : 'task-icon-slate'));
      var iconSvg = t.is_submitted
        ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>'
        : (t.kind === 'quiz'
          ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>'
          : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>');

      var subtext = t.is_submitted
        ? (t.score !== null && t.score !== undefined ? 'Sudah dinilai (' + t.score + ')' : 'Sudah dikumpulkan')
        : formatRelativeDeadline(t.deadline);

      var urgencyTag = '';
      if (!t.is_submitted) {
        var u = t.urgency || 'normal';
        var uMeta = u === 'j3'
          ? { cls: 'clarity-tag-danger', label: '≤ 3 Jam' }
          : (u === 'h1'
            ? { cls: 'clarity-tag-warning', label: '≤ 24 Jam' }
            : (u === 'h3'
              ? { cls: 'clarity-tag-info', label: '≤ 3 Hari' }
              : { cls: 'clarity-tag-neutral', label: 'Minggu Ini' }));
        urgencyTag = '<span class="clarity-tag ' + uMeta.cls + ' shrink-0">' + uMeta.label + '</span>';
      }

      html += '<a class="task-float-item" href="' + esc(t.link || 'assignment.php') + '" data-task-item="' + cat + '">' +
        '<div class="flex items-center gap-3 min-w-0">' +
        '  <span class="task-icon-box ' + iconClass + '" aria-hidden="true">' + iconSvg + '</span>' +
        '  <div class="min-w-0">' +
        '    <div class="text-sm font-bold text-ink truncate">' + esc(t.title) + '</div>' +
        '    <div class="text-xs text-muted truncate">' + esc(subtext) + ' | ' + esc(t.course_name) + '</div>' +
        '  </div>' +
        '</div>' +
        '<div class="flex items-center gap-2 shrink-0">' + urgencyTag + chevron + '</div></a>';
    });

    html += '<div class="clarity-card p-4 text-sm text-muted" data-filter-empty hidden>Tidak ada item pada kategori filter ini.</div>';
    tasksEl.innerHTML = html;
    bindTaskFilterButtons('#dash-tasks-list');
  }

  function renderStudentNotifications(notifs) {
    var notifEl = document.getElementById('dash-notifications-list');
    if (!notifEl) return;

    if (!notifs.length) {
      notifEl.innerHTML = '<div class="clarity-card p-5 text-sm text-muted">Belum ada notifikasi terbaru.</div>';
      return;
    }

    var chevron = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-muted shrink-0" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>';
    var html = '';
    notifs.forEach(function (n) {
      var iconClass = n.is_read ? 'task-icon-slate' : 'task-icon-red';
      html += '<a class="task-float-item" href="' + esc(n.link || 'notifications.php') + '">' +
        '<div class="flex items-center gap-3 min-w-0">' +
        '  <span class="task-icon-box ' + iconClass + '" aria-hidden="true">' +
        '    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>' +
        '  </span>' +
        '  <div class="min-w-0">' +
        '    <div class="text-sm font-semibold text-ink truncate">' + esc(n.title) + '</div>' +
        '    <div class="text-xs text-muted truncate">' + esc(n.body) + '</div>' +
        '  </div>' +
        '</div>' + chevron + '</a>';
    });
    notifEl.innerHTML = html;
  }

  function loadStudentDashboard() {
    var summaryEl = document.getElementById('dash-welcome-summary');
    var coursesGrid = document.getElementById('dash-courses-grid');
    if (!coursesGrid) return;

    global.ClarityAPI.get('/dashboard/student')
      .then(function (res) {
        var d = res.data || {};
        var summary = d.summary || {};
        var gam = d.gamification || {};
        var courses = Array.isArray(d.courses) ? d.courses : [];
        var tasks = Array.isArray(d.upcoming_tasks) ? d.upcoming_tasks : [];
        var notifs = Array.isArray(d.recent_notifications) ? d.recent_notifications : [];

        var xpStrip = document.getElementById('dash-xp-strip');
        if (xpStrip) {
          xpStrip.textContent = 'Level ' + (gam.level || 1) + ' ' + (gam.title || 'Pemula') + ' (' + (gam.xp_total || 0) + ' XP)';
        }

        if (summaryEl) {
          summaryEl.textContent = 'Progres rata-rata Anda ' + (summary.average_progress_percent || 0) + '% pada ' +
            (summary.active_courses_count || 0) + ' mata kuliah, dengan ' +
            (summary.pending_tasks_count || 0) + ' tugas atau quiz aktif.';
        }

        renderStudentCourses(courses);
        renderStudentGrades(courses);
        renderStudentTasks(tasks);
        renderStudentNotifications(notifs);
      })
      .catch(function (err) {
        var msg = (err && err.message) || 'Gagal memuat data dashboard mahasiswa.';
        if (summaryEl) summaryEl.textContent = 'Ringkasan dashboard sementara tidak dapat dimuat.';
        coursesGrid.innerHTML = global.ClarityHelpers.renderError(msg, 'btn-retry-student-dash');
        var retryBtn = document.getElementById('btn-retry-student-dash');
        if (retryBtn) retryBtn.addEventListener('click', loadStudentDashboard);
      });
  }

  function loadLecturerDashboard() {
    var summaryEl = document.getElementById('dosen-welcome-summary');
    var coursesGrid = document.getElementById('dosen-courses-grid');
    var subsList = document.getElementById('dosen-submissions-list');
    var statSessions = document.getElementById('dosen-stat-sessions');
    var statUngraded = document.getElementById('dosen-stat-ungraded');
    var riskList = document.getElementById('dosen-at-risk-list');
    if (!coursesGrid || !subsList) return;

    global.ClarityAPI.get('/dashboard/lecturer')
      .then(function (res) {
        var d = res.data || {};
        var summary = d.summary || {};
        var courses = Array.isArray(d.courses) ? d.courses : [];
        var subs = Array.isArray(d.recent_submissions) ? d.recent_submissions : [];
        var atRisk = Array.isArray(d.at_risk_students) ? d.at_risk_students : [];

        if (summaryEl) {
          summaryEl.textContent = 'Anda mengampu ' + (summary.active_courses_count || 0) +
            ' mata kuliah dengan total ' + (summary.total_students || 0) +
            ' mahasiswa dan ' + (summary.ungraded_submissions_count || 0) + ' pengumpulan menunggu nilai.';
        }
        if (statSessions) statSessions.textContent = String(summary.open_attendance_sessions_count || 0) + ' Sesi';
        if (statUngraded) statUngraded.textContent = String(summary.ungraded_submissions_count || 0) + ' Berkas';

        if (!courses.length) {
          coursesGrid.innerHTML = global.ClarityHelpers.renderEmpty(
            'Belum Ada Mata Kuliah Diampu',
            'Tambahkan mata kuliah pertama Anda di halaman Kelola Mata Kuliah.',
            '<a class="clarity-btn clarity-btn-primary clarity-btn-sm" href="course-manage.php">Kelola Mata Kuliah</a>'
          );
        } else {
          var cHtml = '<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">';
          courses.forEach(function (c, idx) {
            var coverClass = 'course-tile-cover-' + ((idx % 4) + 1);
            var attText = c.attendance_percent !== null ? 'Kehadiran ' + c.attendance_percent + '%' : 'Belum ada sesi presensi';
            cHtml += '<article class="course-tile-card">' +
              '<div class="course-tile-cover ' + coverClass + '">' +
              '  <div class="flex items-center justify-between gap-2 text-xs font-semibold text-accent">' +
              '    <span class="font-mono">' + esc(c.code) + '</span>' +
              '    <span>' + esc(c.enrolled_count || 0) + ' Mahasiswa</span>' +
              '  </div>' +
              '  <div class="text-xs font-medium text-secondary truncate">' + esc(c.day) + ' ' + esc(c.start_time || '') + ' WIB | ' + esc(c.room) + '</div>' +
              '</div>' +
              '<div class="px-2 pb-2 space-y-3">' +
              '  <h3 class="text-base font-bold text-ink leading-snug m-0">' + esc(c.name) + '</h3>' +
              '  <div class="flex items-center justify-between text-xs font-semibold text-muted">' +
              '    <span>' + esc(c.meetings_count || 0) + ' Pertemuan</span>' +
              '    <span>' + esc(attText) + '</span>' +
              '  </div>' +
              '  <div class="flex items-center gap-2 pt-1">' +
              '    <a class="clarity-btn clarity-btn-primary clarity-btn-sm flex-1" href="course-manage.php?course_id=' + c.id + '">Kelola Kelas</a>' +
              '    <a class="clarity-btn clarity-btn-outline clarity-btn-sm flex-1" href="submissions.php?course_id=' + c.id + '">Pengumpulan</a>' +
              '  </div>' +
              '</div>' +
              '</article>';
          });
          cHtml += '</div>';
          coursesGrid.innerHTML = cHtml;
        }

        if (!subs.length) {
          subsList.innerHTML = '<div class="p-6 text-sm text-muted">Belum ada pengumpulan tugas mahasiswa pada mata kuliah yang Anda ampu.</div>';
        } else {
          var sHtml = '';
          subs.forEach(function (s) {
            var isDone = s.score !== null;
            var cat = isDone ? 'done' : 'pending';
            var metaLine = s.nim_nip + ' | ' + s.assignment_title + (isDone ? ' | Nilai ' + s.score : '');
            var btnClass = isDone ? 'clarity-btn-outline' : 'clarity-btn-primary';
            var btnLabel = isDone ? 'Ubah Nilai' : 'Beri Nilai';
            sHtml += '<div class="clarity-hover-row px-6 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4" data-task-item="' + cat + '">' +
              '<div class="flex items-center gap-3 min-w-0">' +
              '  <span class="avatar-chip" aria-hidden="true">' + esc(s.initials || 'MH') + '</span>' +
              '  <div class="min-w-0 space-y-0.5">' +
              '    <div class="clarity-row-title text-sm font-bold text-ink truncate">' + esc(s.student_name) + '</div>' +
              '    <div class="text-xs text-muted truncate">' + esc(metaLine) + '</div>' +
              '  </div>' +
              '</div>' +
              '<a class="clarity-btn ' + btnClass + ' clarity-btn-sm shrink-0" href="grading.php?course_id=' + s.course_id + '&assignment_id=' + s.assignment_id + '">' + btnLabel + '</a>' +
              '</div>';
          });
          sHtml += '<div class="p-6 text-sm text-muted" data-filter-empty hidden>Tidak ada pengumpulan pada filter status ini.</div>';
          subsList.innerHTML = sHtml;
          bindTaskFilterButtons('#dosen-submissions-list');
        }

        if (riskList) {
          if (!atRisk.length) {
            riskList.innerHTML = 'Tidak ada mahasiswa berisiko yang terdeteksi saat ini.';
          } else {
            var chevron = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-muted shrink-0" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>';
            riskList.className = 'task-float-list';
            riskList.innerHTML = atRisk.map(function (st) {
              var iconCls = st.risk_level === 'tinggi' ? 'task-icon-red' : 'task-icon-amber';
              var reasonText = Array.isArray(st.reasons) && st.reasons.length ? st.reasons[0] : 'Perlu pemantauan';
              return '<a class="task-float-item" href="announcement.php?course_id=' + encodeURIComponent(st.course_id) + '">' +
                '<div class="flex items-center gap-3 min-w-0">' +
                '  <span class="task-icon-box ' + iconCls + '" aria-hidden="true">' +
                '    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>' +
                '  </span>' +
                '  <div class="min-w-0">' +
                '    <div class="text-sm font-bold text-ink truncate">' + esc(st.name) + '</div>' +
                '    <div class="text-xs text-muted truncate">' + esc(st.course_code) + ' | ' + esc(reasonText) + '</div>' +
                '  </div>' +
                '</div>' + chevron + '</a>';
            }).join('');
          }
        }
      })
      .catch(function (err) {
        var msg = (err && err.message) || 'Gagal memuat data dashboard dosen.';
        if (summaryEl) summaryEl.textContent = 'Ringkasan dashboard sementara tidak dapat dimuat.';
        coursesGrid.innerHTML = global.ClarityHelpers.renderError(msg, 'btn-retry-dosen-dash');
        subsList.innerHTML = '';
        var retryBtn = document.getElementById('btn-retry-dosen-dash');
        if (retryBtn) retryBtn.addEventListener('click', loadLecturerDashboard);
      });
  }

  document.addEventListener('DOMContentLoaded', function () {
    loadMiniCalendar();

    var role = document.body ? document.body.getAttribute('data-role') : null;
    if (role === 'mahasiswa') {
      loadStudentDashboard();
    } else if (role === 'dosen') {
      loadLecturerDashboard();
    }
  });
})(window);
