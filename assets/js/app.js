/* Shared shell behavior: mobile nav, responsive tables, dismissible alerts,
   confirm modal, and submit-button loading state. Loaded on every admin/
   teacher/student page via the shared header/footer includes. */
(function () {
  'use strict';

  /* ---------- Mobile sidebar toggle ---------- */
  var layout = document.querySelector('.layout');
  var navToggle = document.querySelector('.nav-toggle');
  var backdrop = document.querySelector('.sidebar-backdrop');

  function closeNav() {
    if (layout) layout.classList.remove('nav-open');
  }

  if (navToggle && layout) {
    navToggle.addEventListener('click', function () {
      layout.classList.toggle('nav-open');
    });
  }
  if (backdrop) backdrop.addEventListener('click', closeNav);
  document.querySelectorAll('.sidebar-nav a').forEach(function (link) {
    link.addEventListener('click', closeNav);
  });

  /* ---------- Wrap data tables for horizontal scroll on small screens ---------- */
  document.querySelectorAll('table.data-table').forEach(function (table) {
    if (table.parentElement && table.parentElement.classList.contains('table-responsive')) return;
    var wrapper = document.createElement('div');
    wrapper.className = 'table-responsive';
    table.parentNode.insertBefore(wrapper, table);
    wrapper.appendChild(table);
  });

  /* ---------- Phones: label every cell with its column name so tables can show as cards (CSS @media 640px) ---------- */
  document.querySelectorAll('table.data-table').forEach(function (table) {
    if (table.classList.contains('no-stack')) return;
    var head = table.querySelector('thead tr');
    if (!head) return;
    var labels = Array.prototype.map.call(head.children, function (th) { return th.textContent.trim(); });
    table.querySelectorAll('tbody tr').forEach(function (tr) {
      Array.prototype.forEach.call(tr.children, function (td, i) {
        if (!td.hasAttribute('data-label')) td.setAttribute('data-label', labels[i] || '');
      });
    });
    table.classList.add('is-stackable');
  });

  /* ---------- "Add new …" panels start closed (open when editing or after a form error) ---------- */
  var hasFormError = !!document.querySelector('.alert-error');
  document.querySelectorAll('.panel[data-collapsible]').forEach(function (panel) {
    var header = panel.querySelector('.panel-header');
    if (!header) return;
    if (panel.getAttribute('data-open') === '1' || hasFormError) panel.classList.add('is-open');
    header.setAttribute('role', 'button');
    header.setAttribute('tabindex', '0');
    header.setAttribute('aria-expanded', panel.classList.contains('is-open') ? 'true' : 'false');
    var toggle = function () {
      panel.classList.toggle('is-open');
      header.setAttribute('aria-expanded', panel.classList.contains('is-open') ? 'true' : 'false');
      if (panel.classList.contains('is-open')) {
        var first = panel.querySelector('input:not([type=hidden]), select, textarea');
        if (first) first.focus();
      }
    };
    header.addEventListener('click', function (e) { if (!e.target.closest('a, button, select, input')) toggle(); });
    header.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); } });
  });

  /* ---------- Unsaved changes: forms marked data-dirty-guard warn before leaving the page ---------- */
  var dirty = false, submitting = false;
  document.querySelectorAll('form[data-dirty-guard]').forEach(function (form) {
    form.addEventListener('input', function (e) {
      dirty = true;
      if (e.target.classList && e.target.classList.contains('grade-input')) e.target.classList.add('is-changed');
    });
    form.addEventListener('submit', function () { submitting = true; });
  });
  window.addEventListener('beforeunload', function (e) {
    if (dirty && !submitting) { e.preventDefault(); e.returnValue = ''; }
  });

  /* ---------- Dismissible alerts ---------- */
  document.querySelectorAll('.alert').forEach(function (alert) {
    var closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'alert-close';
    closeBtn.setAttribute('aria-label', 'Dismiss');
    closeBtn.innerHTML = '&times;';
    closeBtn.addEventListener('click', function () {
      alert.style.display = 'none';
    });
    alert.appendChild(closeBtn);

    if (alert.classList.contains('alert-success')) {
      setTimeout(function () { alert.style.display = 'none'; }, 6000);
    }
  });

  /* ---------- Confirm modal (replaces window.confirm for a nicer look) ---------- */
  var pendingAction = null;
  var backdropEl = document.createElement('div');
  backdropEl.className = 'confirm-backdrop';
  backdropEl.innerHTML =
    '<div class="confirm-modal" role="alertdialog" aria-modal="true" aria-labelledby="confirmModalTitle">' +
    '  <h3 id="confirmModalTitle">Please confirm</h3>' +
    '  <p class="confirm-modal-message"></p>' +
    '  <div class="confirm-modal-actions">' +
    '    <button type="button" class="btn btn-outline" data-role="cancel">Cancel</button>' +
    '    <button type="button" class="btn btn-primary" data-role="ok">Confirm</button>' +
    '  </div>' +
    '</div>';
  document.body.appendChild(backdropEl);

  var modalMessage = backdropEl.querySelector('.confirm-modal-message');
  var okBtn = backdropEl.querySelector('[data-role="ok"]');
  var cancelBtn = backdropEl.querySelector('[data-role="cancel"]');

  function openConfirm(message, onConfirm) {
    modalMessage.textContent = message;
    pendingAction = onConfirm;
    backdropEl.classList.add('is-open');
    okBtn.focus();
  }

  function closeConfirm() {
    backdropEl.classList.remove('is-open');
    pendingAction = null;
  }

  okBtn.addEventListener('click', function () {
    var action = pendingAction;
    closeConfirm();
    if (action) action();
  });
  cancelBtn.addEventListener('click', closeConfirm);
  backdropEl.addEventListener('click', function (e) {
    if (e.target === backdropEl) closeConfirm();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && backdropEl.classList.contains('is-open')) closeConfirm();
  });

  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-confirm]');
    if (!el) return;
    e.preventDefault();
    openConfirm(el.getAttribute('data-confirm'), function () {
      if (el.tagName === 'A') {
        window.location.href = el.href;
      } else if (el.tagName === 'BUTTON' && el.form) {
        // requestSubmit(el) keeps the button's own formaction; submit() would post to the form's action
        if (typeof el.form.requestSubmit === 'function') el.form.requestSubmit(el);
        else el.form.submit();
      }
    });
  });

  document.querySelectorAll('form[data-confirm-submit]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (form.dataset.confirmed === 'true') return;
      e.preventDefault();
      openConfirm(form.getAttribute('data-confirm-submit'), function () {
        form.dataset.confirmed = 'true';
        form.submit();
      });
    });
  });

  /* ---------- Prevent double-submit: disable + spinner on form submit ---------- */
  document.querySelectorAll('form').forEach(function (form) {
    form.addEventListener('submit', function () {
      if (form.hasAttribute('data-confirm-submit') && form.dataset.confirmed !== 'true') return;
      var submitBtn = form.querySelector('button[type="submit"], input[type="submit"]');
      if (!submitBtn || submitBtn.classList.contains('is-loading')) return;
      if (typeof form.checkValidity === 'function' && !form.checkValidity()) return;
      submitBtn.classList.add('is-loading');
      submitBtn.disabled = true;
      var spinner = document.createElement('span');
      spinner.className = 'btn-spinner';
      submitBtn.prepend(spinner);
    });
  });
})();
