/* Pop-up windows: a button with data-open-modal="id" opens the .modal-backdrop with that id;
   [data-close-modal], a click on the dark background, or Escape closes it.
   If the button has data-read-url, the notification behind it is marked as read (best effort). */
(function () {
  'use strict';

  function close(modal) {
    modal.hidden = true;
    document.body.classList.remove('modal-open');
  }

  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-open-modal]');
    if (opener) {
      var modal = document.getElementById(opener.getAttribute('data-open-modal'));
      if (!modal) return;
      modal.hidden = false;
      document.body.classList.add('modal-open');
      var focus = modal.querySelector('textarea, button[type=submit], [data-close-modal]');
      if (focus) focus.focus();

      var readUrl = opener.getAttribute('data-read-url');
      if (readUrl && !opener.dataset.read) {
        opener.dataset.read = '1';
        var data = new FormData();
        data.append('csrf_token', opener.getAttribute('data-csrf') || '');
        fetch(readUrl, { method: 'POST', body: data, credentials: 'same-origin', redirect: 'manual' }).then(function () {
          var item = opener.closest('.notif-item');
          if (item) item.classList.remove('is-unread');
          var dot = opener.querySelector('.notif-dot');
          if (dot) dot.remove();
          var bell = document.querySelector('.bell');
          if (bell && bell.getAttribute('data-count-url')) {
            fetch(bell.getAttribute('data-count-url'), { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (j) {
              var badge = bell.querySelector('.bell-badge');
              if (badge) { badge.textContent = j.unread > 99 ? '99+' : j.unread; badge.hidden = !(j.unread > 0); }
            }).catch(function () {});
          }
        }).catch(function () {});
      }
      return;
    }
    var closer = e.target.closest('[data-close-modal]');
    if (closer) {
      var m = closer.closest('.modal-backdrop');
      if (m) close(m);
      return;
    }
    if (e.target.classList && e.target.classList.contains('modal-backdrop')) close(e.target);
  });

  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    document.querySelectorAll('.modal-backdrop:not([hidden])').forEach(close);
  });
})();
