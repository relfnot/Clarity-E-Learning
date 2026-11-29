/* ==========================================================================
   Clarity E-Learning — Form Kirim Pengumuman Kelas (Dosen)
   ========================================================================== */

(function (global) {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('announcement-form');
    var courseSelect = document.getElementById('ann-course');
    var titleInput = document.getElementById('ann-title');
    var bodyInput = document.getElementById('ann-body');
    var submitBtn = document.getElementById('btn-send-announcement');
    var alertBox = document.getElementById('announcement-alert');

    if (!form || !courseSelect || !global.ClarityAPI) return;
    var esc = global.ClarityUI.escapeHtml;

    global.ClarityAPI.get('/courses?per_page=100')
      .then(function (res) {
        var list = (res && res.data) || [];
        if (!list.length) {
          courseSelect.innerHTML = '<option value="">Belum ada mata kuliah</option>';
          submitBtn.disabled = true;
          return;
        }
        courseSelect.innerHTML = list.map(function (c) {
          return '<option value="' + c.id + '">' + esc(c.code + ' — ' + c.name) + ' (' + (c.enrolled_count || 0) + ' mahasiswa)</option>';
        }).join('');
      })
      .catch(function (err) {
        courseSelect.innerHTML = '<option value="">Gagal memuat mata kuliah</option>';
        global.ClarityUI.showToast((err && err.message) || 'Gagal memuat mata kuliah.', 'danger');
      });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var courseId = parseInt(courseSelect.value, 10);
      var title = titleInput.value.trim();
      var body = bodyInput.value.trim();

      if (!courseId || !title || !body) {
        global.ClarityUI.showToast('Lengkapi mata kuliah, judul, dan isi pengumuman.', 'warning');
        return;
      }

      submitBtn.disabled = true;
      alertBox.hidden = true;

      global.ClarityAPI.post('/courses/' + courseId + '/announcements', {
        title: title,
        body: body
      }).then(function (res) {
        var count = (res && res.data && res.data.recipients_count) || 0;
        alertBox.className = 'clarity-alert clarity-alert-success text-sm';
        alertBox.textContent = 'Pengumuman "' + title + '" berhasil dikirim ke ' + count + ' mahasiswa peserta kelas.';
        alertBox.hidden = false;
        titleInput.value = '';
        bodyInput.value = '';
        global.ClarityUI.showToast('Pengumuman berhasil dikirim!', 'success');
      }).catch(function (err) {
        alertBox.className = 'clarity-alert clarity-alert-danger text-sm';
        alertBox.textContent = (err && err.message) || 'Gagal mengirim pengumuman.';
        alertBox.hidden = false;
      }).finally(function () {
        submitBtn.disabled = false;
      });
    });
  });
})(window);
