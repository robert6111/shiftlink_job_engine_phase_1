/* ShiftLink TZ - the small amount of JavaScript the interface genuinely needs.
   Everything here is progressive: with JavaScript disabled every page still
   renders, every form still submits and every link still navigates. */
(function () {
  'use strict';

  /* ---------- dialogs ---------- */

  function openDialog(id) {
    var el = document.getElementById(id);
    if (!el) return;
    el.classList.add('is-open');
    document.body.style.overflow = 'hidden';
    var focusable = el.querySelector('[autofocus], input, select, textarea, button');
    if (focusable) focusable.focus();
  }

  function closeDialog(el) {
    if (!el) return;
    el.classList.remove('is-open');
    if (!document.querySelector('.scrim.is-open, .w-overlay.is-open')) {
      document.body.style.overflow = '';
    }
  }

  document.addEventListener('click', function (e) {
    var opener = e.target.closest('[data-open]');
    if (opener) {
      e.preventDefault();
      openDialog(opener.getAttribute('data-open'));
      return;
    }

    var closer = e.target.closest('[data-close]');
    if (closer) {
      e.preventDefault();
      closeDialog(closer.closest('.scrim, .w-overlay'));
      return;
    }

    // Clicking the backdrop itself closes the dialog.
    if (e.target.classList && (e.target.classList.contains('scrim') || e.target.classList.contains('w-overlay'))) {
      closeDialog(e.target);
    }
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      var open = document.querySelector('.scrim.is-open, .w-overlay.is-open');
      if (open) closeDialog(open);
    }
  });

  /* ---------- portal sidebar drawer / public nav ---------- */

  document.addEventListener('click', function (e) {
    if (e.target.closest('[data-side-toggle]')) {
      e.preventDefault();
      var app = document.querySelector('.app');
      if (app) app.classList.toggle('nav-open');
      return;
    }

    if (e.target.closest('[data-nav-toggle]')) {
      e.preventDefault();
      var nav = document.querySelector('.nav');
      if (nav) nav.classList.toggle('menu-open');
      return;
    }

    // Tapping the page area closes an open drawer on small screens.
    var app = document.querySelector('.app.nav-open');
    if (app && !e.target.closest('.side') && !e.target.closest('[data-side-toggle]')) {
      app.classList.remove('nav-open');
    }
  });

  /* ---------- tabs that only switch panels on the same page ---------- */

  document.addEventListener('click', function (e) {
    var tab = e.target.closest('[data-tab]');
    if (!tab) return;
    e.preventDefault();

    var group = tab.closest('[data-tabs]');
    if (!group) return;

    group.querySelectorAll('[data-tab]').forEach(function (t) { t.classList.remove('on'); });
    tab.classList.add('on');

    var target = tab.getAttribute('data-tab');
    var scope = group.getAttribute('data-tabs');
    document.querySelectorAll('[data-panel="' + scope + '"]').forEach(function (p) {
      p.hidden = p.getAttribute('data-panel-key') !== target;
    });
  });

  /* ---------- forms ---------- */

  // Submit-once, so a slow connection cannot create two bookings.
  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.hasAttribute('data-allow-resubmit')) return;

    var button = form.querySelector('button[type="submit"]');
    if (button) {
      setTimeout(function () {
        button.classList.add('is-disabled');
        button.setAttribute('aria-busy', 'true');
      }, 0);
    }
  });

  // Anything marked data-confirm asks first. Uses an inline dialog rather than
  // window.confirm so the page keeps its own look and never blocks.
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-confirm-dialog]');
    if (!el) return;
    e.preventDefault();
    openDialog(el.getAttribute('data-confirm-dialog'));
  });

  // Filter bars submit when a select changes, so filters need no extra click.
  document.addEventListener('change', function (e) {
    var el = e.target;
    if (el.matches('[data-autosubmit]')) {
      var form = el.closest('form');
      if (form) form.requestSubmit ? form.requestSubmit() : form.submit();
    }
  });

  /* ---------- character counters ---------- */

  document.querySelectorAll('[data-count-for]').forEach(function (counter) {
    var field = document.getElementById(counter.getAttribute('data-count-for'));
    if (!field) return;
    var max = field.getAttribute('maxlength');
    var update = function () {
      counter.textContent = field.value.length + (max ? ' / ' + max : '') + ' characters';
    };
    field.addEventListener('input', update);
    update();
  });

  /* ---------- flash messages fade after a while ---------- */

  document.querySelectorAll('.flash-stack .alert').forEach(function (el) {
    setTimeout(function () { el.remove(); }, 8000);
  });

  /* ---------- OTP inputs advance automatically ---------- */

  var otp = document.querySelectorAll('.otp input');
  otp.forEach(function (input, i) {
    input.addEventListener('input', function () {
      if (input.value.length >= 1 && otp[i + 1]) otp[i + 1].focus();
      var joined = '';
      otp.forEach(function (o) { joined += o.value; });
      var hidden = document.getElementById('otp-code');
      if (hidden) hidden.value = joined;
    });
    input.addEventListener('keydown', function (e) {
      if (e.key === 'Backspace' && !input.value && otp[i - 1]) otp[i - 1].focus();
    });
  });

  /* ---------- service worker ---------- */

  if ('serviceWorker' in navigator && document.body.classList.contains('pwa')) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register('/service-worker.js').catch(function () { /* offline support is optional */ });
    });
  }
})();
