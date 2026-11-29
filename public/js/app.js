/* SCHOOL OS — global frontend behaviour (vanilla JS, no build step) */
(function () {
  'use strict';

  /* ---------- Theme ---------- */
  var root = document.documentElement;
  var storedTheme = null;
  try { storedTheme = localStorage.getItem('sos-theme'); } catch (e) {}
  if (storedTheme) { root.setAttribute('data-theme', storedTheme); }
  function setTheme(theme) {
    root.setAttribute('data-theme', theme);
    try { localStorage.setItem('sos-theme', theme); } catch (e) {}
    document.querySelectorAll('[data-theme-toggle] .theme-icon-sun, [data-theme-toggle] .theme-icon-moon').forEach(function (el) {
      el.classList.toggle('d-none', (theme === 'dark') === el.classList.contains('theme-icon-sun'));
    });
  }
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-theme-toggle]');
    if (!btn) return;
    setTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark');
  });
  // Initialise toggle icon state on load
  setTheme(root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');

  /* ---------- Sidebar collapse (desktop) / off-canvas (mobile) ---------- */
  var collapsed = false;
  try { collapsed = localStorage.getItem('sos-sidebar-collapsed') === '1'; } catch (e) {}
  if (collapsed && window.innerWidth >= 992) { document.body.classList.add('sos-sidebar-collapsed'); }
  document.addEventListener('click', function (e) {
    var toggle = e.target.closest('[data-sidebar-toggle]');
    if (toggle) {
      if (window.innerWidth < 992) {
        document.body.classList.toggle('sos-sidebar-open');
      } else {
        var nowCollapsed = document.body.classList.toggle('sos-sidebar-collapsed');
        try { localStorage.setItem('sos-sidebar-collapsed', nowCollapsed ? '1' : '0'); } catch (err) {}
      }
      return;
    }
    if (e.target.closest('.sos-sidebar-backdrop')) { document.body.classList.remove('sos-sidebar-open'); }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.body.classList.remove('sos-sidebar-open');
      closeSearch();
      document.querySelectorAll('.sos-drawer.open').forEach(function (d) { d.classList.remove('open'); });
      var bd = document.querySelector('.sos-drawer-backdrop'); if (bd) bd.remove();
    }
  });

  /* ---------- Global search ---------- */
  var searchInput = document.querySelector('[data-global-search]');
  var searchResults = document.querySelector('[data-search-results]');
  var searchTimer = null;
  function closeSearch() { if (searchResults) { searchResults.innerHTML = ''; searchResults.classList.add('d-none'); } }
  if (searchInput && searchResults) {
    searchInput.addEventListener('input', function () {
      var q = searchInput.value.trim();
      clearTimeout(searchTimer);
      if (q.length < 2) { closeSearch(); return; }
      searchTimer = setTimeout(function () { runSearch(q); }, 250);
    });
    searchInput.addEventListener('focus', function () {
      if (searchInput.value.trim().length >= 2 && searchResults.innerHTML.trim()) searchResults.classList.remove('d-none');
    });
    document.addEventListener('click', function (e) {
      if (!e.target.closest('.sos-search')) closeSearch();
    });
  }
  function runSearch(q) {
    fetch('/search?q=' + encodeURIComponent(q), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.ok ? r.json() : Promise.reject(r); })
      .then(function (data) { renderSearchResults(data); })
      .catch(function () {
        searchResults.innerHTML = '<div class="sos-search-empty">Search is unavailable right now. Try again later.</div>';
        searchResults.classList.remove('d-none');
      });
  }
  function renderSearchResults(data) {
    var items = Array.isArray(data) ? data : (data.results || data.data || []);
    if (!items.length) {
      searchResults.innerHTML = '<div class="sos-search-empty">No results found.</div>';
    } else {
      searchResults.innerHTML = items.slice(0, 8).map(function (item) {
        var label = item.label || item.name || item.title || '';
        var meta = item.type || item.module || '';
        var url = item.url || '#';
        return '<a href="' + escapeHtml(url) + '"><i data-lucide="search"></i><span>' + escapeHtml(label) + '</span>' +
          (meta ? '<span class="sos-search-meta">' + escapeHtml(meta) + '</span>' : '') + '</a>';
      }).join('');
      if (window.lucide) lucide.createIcons();
    }
    searchResults.classList.remove('d-none');
  }
  function escapeHtml(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  /* ---------- Toasts: auto-dismiss ---------- */
  document.querySelectorAll('[data-toast]').forEach(function (toast) {
    var delay = parseInt(toast.getAttribute('data-toast-delay') || '5000', 10);
    setTimeout(function () { dismissToast(toast); }, delay);
  });
  document.addEventListener('click', function (e) {
    var close = e.target.closest('[data-toast-close]');
    if (close) { var toast = close.closest('[data-toast]'); if (toast) dismissToast(toast); }
  });
  function dismissToast(toast) {
    toast.style.transition = 'opacity .25s ease';
    toast.style.opacity = '0';
    setTimeout(function () { toast.remove(); }, 260);
  }
  window.SOS = window.SOS || {};
  window.SOS.toast = function (message, type) {
    type = type || 'info';
    var stack = document.querySelector('.sos-toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'sos-toast-stack';
      document.body.appendChild(stack);
    }
    var icon = { success: 'check-circle-2', error: 'alert-circle', warning: 'alert-triangle', info: 'info' }[type] || 'info';
    var el = document.createElement('div');
    el.className = 'sos-toast sos-toast-' + type;
    el.setAttribute('data-toast', '');
    el.innerHTML = '<i data-lucide="' + icon + '"></i><span></span><button type="button" class="sos-toast-close" data-toast-close aria-label="Dismiss">&times;</button>';
    el.querySelector('span').textContent = message;
    stack.appendChild(el);
    if (window.lucide) lucide.createIcons();
    setTimeout(function () { dismissToast(el); }, 5000);
  };

  /* ---------- Drawers ---------- */
  document.addEventListener('click', function (e) {
    var openBtn = e.target.closest('[data-drawer-open]');
    if (openBtn) {
      var drawer = document.querySelector(openBtn.getAttribute('data-drawer-open'));
      if (drawer) {
        drawer.classList.add('open');
        var backdrop = document.createElement('div');
        backdrop.className = 'sos-drawer-backdrop';
        backdrop.setAttribute('data-drawer-backdrop', '');
        backdrop.addEventListener('click', closeDrawers);
        document.body.appendChild(backdrop);
      }
      return;
    }
    if (e.target.closest('[data-drawer-close]') || e.target.closest('[data-drawer-backdrop]')) closeDrawers();
  });
  function closeDrawers() {
    document.querySelectorAll('.sos-drawer.open').forEach(function (d) { d.classList.remove('open'); });
    document.querySelectorAll('[data-drawer-backdrop]').forEach(function (b) { b.remove(); });
  }

  /* ---------- Confirm dialogs (data-confirm) ---------- */
  document.addEventListener('click', function (e) {
    var el = e.target.closest('[data-confirm]');
    if (!el) return;
    var message = el.getAttribute('data-confirm') || 'Are you sure?';
    if (!window.confirm(message)) { e.preventDefault(); e.stopPropagation(); }
  });

  /* ---------- Tabs (data-tabs) ---------- */
  document.addEventListener('click', function (e) {
    var tab = e.target.closest('[data-tab-target]');
    if (!tab) return;
    var group = tab.closest('[data-tabs]');
    if (!group) return;
    group.querySelectorAll('[data-tab-target]').forEach(function (t) { t.classList.toggle('active', t === tab); });
    var panes = document.querySelectorAll('[data-tab-pane]');
    panes.forEach(function (p) { p.classList.toggle('d-none', p.id !== tab.getAttribute('data-tab-target')); });
  });

  /* ---------- Notification mark-all-read (dropdown action) ---------- */
  document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-mark-all-read]');
    if (!btn) return;
    var form = btn.closest('form');
    if (form) return; // let the form submit normally
    fetch(btn.getAttribute('data-mark-all-read'), { method: 'POST', headers: { 'X-CSRF-TOKEN': csrfToken(), 'X-Requested-With': 'XMLHttpRequest' } })
      .then(function (r) { return r.json().catch(function () { return {}; }); })
      .then(function () {
        document.querySelectorAll('.sos-notif-item.unread').forEach(function (n) { n.classList.remove('unread'); });
        document.querySelectorAll('.sos-dot').forEach(function (d) { d.remove(); });
        window.SOS.toast('All notifications marked as read.', 'success');
      })
      .catch(function () { window.SOS.toast('Could not mark notifications as read.', 'error'); });
  });
  function csrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  /* ---------- Lucide icons ---------- */
  if (window.lucide) { lucide.createIcons(); }
})();
