/* ==========================================================================
   Clarity E-Learning — Group Chat per Mata Kuliah & Kontak (Polling 4 detik)
   ========================================================================== */

(function (global) {
  'use strict';

  document.addEventListener('DOMContentLoaded', function () {
    var sidebarList = document.getElementById('chat-sidebar-list');
    var searchInput = document.getElementById('chat-search-input');
    var tabBtns = document.querySelectorAll('[data-chat-tab]');
    var roomTitle = document.getElementById('chat-room-title');
    var roomSubtitle = document.getElementById('chat-room-subtitle');
    var messagesBox = document.getElementById('chat-messages-box');
    var loadOlderBtn = document.getElementById('btn-load-older');
    var sendForm = document.getElementById('chat-send-form');
    var msgInput = document.getElementById('chat-message-input');
    var sendBtn = document.getElementById('btn-send-chat');
    var charCounter = document.getElementById('chat-char-counter');

    if (!sidebarList || !global.ClarityAPI) return;
    var esc = global.ClarityUI.escapeHtml;
    var me = global.ClarityAuth ? global.ClarityAuth.getUser() : null;
    var myId = me ? Number(me.id) : 0;

    var activeTab = 'groups';
    var coursesCache = [];
    var contactsCache = [];
    var activeRoom = null; // { type: 'course'|'dm', id: number, title: string, subtitle: string }
    var messages = [];
    var pollTimer = null;

    function getEndpoint() {
      if (!activeRoom) return null;
      return activeRoom.type === 'course'
        ? '/courses/' + activeRoom.id + '/messages'
        : '/conversations/' + activeRoom.id + '/messages';
    }

    function renderSidebar() {
      var q = (searchInput.value || '').trim().toLowerCase();
      if (activeTab === 'groups') {
        var filtered = coursesCache.filter(function (c) {
          return !q || (c.name + ' ' + c.code).toLowerCase().indexOf(q) !== -1;
        });
        if (!filtered.length) {
          sidebarList.innerHTML = '<p class="p-4 text-sm text-muted">Tidak ada grup mata kuliah ditemukan.</p>';
          return;
        }
        sidebarList.innerHTML = filtered.map(function (c) {
          var isSel = activeRoom && activeRoom.type === 'course' && activeRoom.id === c.id;
          return '<button type="button" class="w-full text-left p-3.5 hover:bg-[var(--color-surface-subtle)] transition ' + (isSel ? 'bg-[var(--color-surface-subtle)] border-l-4 border-l-[var(--color-accent)]' : '') + '" data-open-course="' + c.id + '">' +
            '<div class="font-bold text-sm text-ink truncate">' + esc(c.name) + '</div>' +
            '<div class="text-xs text-muted truncate">' + esc(c.code) + ' · ' + esc(c.lecturer_name || '') + '</div>' +
          '</button>';
        }).join('');

        sidebarList.querySelectorAll('[data-open-course]').forEach(function (btn) {
          btn.addEventListener('click', function () {
            var cid = parseInt(btn.getAttribute('data-open-course'), 10);
            var course = coursesCache.find(function (x) { return x.id === cid; });
            if (course) {
              openRoom({ type: 'course', id: course.id, title: course.name, subtitle: 'Grup Kelas · ' + course.code });
            }
          });
        });
      } else {
        var filteredC = contactsCache.filter(function (u) {
          return !q || (u.name + ' ' + u.nim_nip + ' ' + (u.email || '')).toLowerCase().indexOf(q) !== -1;
        });
        if (!filteredC.length) {
          sidebarList.innerHTML = '<p class="p-4 text-sm text-muted">Tidak ada kontak ditemukan.</p>';
          return;
        }
        sidebarList.innerHTML = filteredC.map(function (u) {
          var isSel = activeRoom && activeRoom.type === 'dm' && activeRoom.id === u.id;
          return '<button type="button" class="w-full text-left p-3.5 flex items-center gap-3 hover:bg-[var(--color-surface-subtle)] transition ' + (isSel ? 'bg-[var(--color-surface-subtle)] border-l-4 border-l-[var(--color-accent)]' : '') + '" data-open-dm="' + u.id + '">' +
            '<span class="avatar-chip shrink-0">' + esc(u.initials || 'U') + '</span>' +
            '<div class="min-w-0 flex-1">' +
              '<div class="font-bold text-sm text-ink truncate">' + esc(u.name) + '</div>' +
              '<div class="text-xs text-muted truncate">' + (u.role === 'dosen' ? 'Dosen' : 'Mahasiswa') + ' · ' + esc(u.nim_nip) + '</div>' +
            '</div>' +
          '</button>';
        }).join('');

        sidebarList.querySelectorAll('[data-open-dm]').forEach(function (btn) {
          btn.addEventListener('click', function () {
            var uid = parseInt(btn.getAttribute('data-open-dm'), 10);
            var u = contactsCache.find(function (x) { return x.id === uid; });
            if (u) {
              openRoom({ type: 'dm', id: u.id, title: u.name, subtitle: (u.role === 'dosen' ? 'Dosen' : 'Mahasiswa') + ' · ' + u.nim_nip });
            }
          });
        });
      }
    }

    function renderMessages(scrollToBottom) {
      if (!messages.length) {
        messagesBox.innerHTML = '<p class="text-sm text-muted text-center py-10">Belum ada pesan. Mulai percakapan sekarang!</p>';
        loadOlderBtn.hidden = true;
        return;
      }

      messagesBox.innerHTML = messages.map(function (m) {
        var isMine = Number(m.sender_id) === myId;
        var timeText = global.ClarityUI.formatDateTimeWib ? global.ClarityUI.formatDateTimeWib(m.created_at) : (m.created_at || '');
        return '<div class="flex ' + (isMine ? 'justify-end' : 'justify-start') + '">' +
          '<div class="max-w-[80%] rounded-2xl px-4 py-2.5 text-sm ' + (isMine ? 'bg-[var(--color-accent)] text-white' : 'bg-[var(--color-surface-subtle)] text-ink border border-[var(--color-border-subtle)]') + '">' +
            (!isMine ? '<div class="text-xs font-bold mb-0.5">' + esc(m.sender_name) + ' <span class="font-normal opacity-75">(' + esc(m.sender_role) + ')</span></div>' : '') +
            '<div class="whitespace-pre-wrap break-words">' + esc(m.body) + '</div>' +
            '<div class="text-[10px] mt-1 opacity-75 text-right">' + esc(timeText) + '</div>' +
          '</div>' +
        '</div>';
      }).join('');

      loadOlderBtn.hidden = messages.length < 20;
      if (scrollToBottom) {
        messagesBox.scrollTop = messagesBox.scrollHeight;
      }
    }

    function openRoom(room) {
      activeRoom = room;
      messages = [];
      roomTitle.textContent = room.title;
      roomSubtitle.textContent = room.subtitle;
      msgInput.disabled = false;
      sendBtn.disabled = false;
      renderSidebar();

      messagesBox.innerHTML = '<div class="skeleton h-24 w-full"></div>';
      global.ClarityAPI.get(getEndpoint() + '?limit=30')
        .then(function (res) {
          messages = (res && res.data) || [];
          renderMessages(true);
          startPolling();
        })
        .catch(function (err) {
          messagesBox.innerHTML = '<div class="clarity-alert clarity-alert-danger text-sm">' + esc((err && err.message) || 'Gagal memuat pesan.') + '</div>';
        });
    }

    function pollNewMessages() {
      if (!activeRoom || document.visibilityState === 'hidden') return;
      var lastId = messages.length ? messages[messages.length - 1].id : 0;
      var ep = getEndpoint();
      if (!ep) return;

      global.ClarityAPI.get(ep + '?after_id=' + lastId)
        .then(function (res) {
          var incoming = (res && res.data) || [];
          if (!incoming.length) return;
          var existingIds = {};
          messages.forEach(function (m) { existingIds[m.id] = true; });
          var added = false;
          incoming.forEach(function (m) {
            if (!existingIds[m.id]) {
              messages.push(m);
              added = true;
            }
          });
          if (added) renderMessages(true);
        })
        .catch(function () {});
    }

    function startPolling() {
      if (pollTimer !== null) clearInterval(pollTimer);
      var dataSaver = global.ClarityUI && global.ClarityUI.isDataSaver && global.ClarityUI.isDataSaver();
      var intervalMs = dataSaver ? 15000 : 4000;
      pollTimer = setInterval(pollNewMessages, intervalMs);
    }

    window.addEventListener('clarity:data-saver-changed', function () {
      if (activeRoom) {
        startPolling();
      }
    });

    document.addEventListener('visibilitychange', function () {
      if (document.visibilityState === 'visible') {
        pollNewMessages();
      }
    });

    loadOlderBtn.addEventListener('click', function () {
      if (!activeRoom || !messages.length) return;
      var firstId = messages[0].id;
      loadOlderBtn.disabled = true;
      global.ClarityAPI.get(getEndpoint() + '?before_id=' + firstId + '&limit=30')
        .then(function (res) {
          var older = (res && res.data) || [];
          if (!older.length) {
            loadOlderBtn.hidden = true;
            global.ClarityUI.showToast('Semua riwayat pesan sudah ditampilkan.', 'info');
            return;
          }
          messages = older.concat(messages);
          renderMessages(false);
        })
        .finally(function () {
          loadOlderBtn.disabled = false;
        });
    });

    sendForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!activeRoom) return;
      var body = msgInput.value.trim();
      if (!body) return;

      sendBtn.disabled = true;
      global.ClarityAPI.post(getEndpoint(), { body: body })
        .then(function (res) {
          if (res && res.data) {
            messages.push(res.data);
            renderMessages(true);
          }
          msgInput.value = '';
          charCounter.textContent = '0/1000';
        })
        .catch(function (err) {
          global.ClarityUI.showToast((err && err.message) || 'Gagal mengirim pesan.', 'danger');
        })
        .finally(function () {
          sendBtn.disabled = false;
          msgInput.focus();
        });
    });

    msgInput.addEventListener('input', function () {
      charCounter.textContent = msgInput.value.length + '/1000';
    });

    msgInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendForm.dispatchEvent(new Event('submit'));
      }
    });

    tabBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        tabBtns.forEach(function (b) {
          b.classList.remove('is-active');
          b.setAttribute('aria-selected', 'false');
        });
        btn.classList.add('is-active');
        btn.setAttribute('aria-selected', 'true');
        activeTab = btn.getAttribute('data-chat-tab');
        renderSidebar();
      });
    });

    searchInput.addEventListener('input', renderSidebar);

    Promise.all([
      global.ClarityAPI.get('/courses?per_page=100'),
      global.ClarityAPI.get('/contacts')
    ]).then(function (results) {
      coursesCache = (results[0] && results[0].data) || [];
      contactsCache = (results[1] && results[1].data) || [];
      renderSidebar();
      if (coursesCache.length) {
        openRoom({
          type: 'course',
          id: coursesCache[0].id,
          title: coursesCache[0].name,
          subtitle: 'Grup Kelas · ' + coursesCache[0].code
        });
      }
    }).catch(function (err) {
      sidebarList.innerHTML = '<div class="p-4 text-sm text-accent">' + esc((err && err.message) || 'Gagal memuat daftar percakapan.') + '</div>';
    });
  });
})(window);
