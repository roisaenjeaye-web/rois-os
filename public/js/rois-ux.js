/* ROIS-OS Studio UX Interaction Engine
 * - Accessible Dialog / Drawer Focus Trap + Esc Focus Return
 * - Cursor Specular Spotlight for .rs-spotlight cards
 * - Quick Capture Drawer + Ecosystem Drawer controllers
 * - Anti-Double-Submit Guard for POST/PUT/PATCH/DELETE forms
 * - Unified Theme Switcher + Custom Event Notification
 */
(function () {
  const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
  const stack = [];

  function getFocusable(root) {
    return Array.from(root.querySelectorAll(FOCUSABLE)).filter((el) => el.offsetParent !== null);
  }

  window.RoisDialog = {
    open(container, onClose) {
      if (!container) return;
      const trigger = document.activeElement instanceof HTMLElement ? document.activeElement : null;
      stack.push({ container, trigger, onClose });
      setTimeout(() => {
        const items = getFocusable(container);
        if (items[0]) items[0].focus();
      }, 30);
    },
    close(container) {
      const idx = stack.findIndex((s) => s.container === container);
      if (idx === -1) return;
      const [item] = stack.splice(idx, 1);
      if (item.trigger && item.trigger.isConnected) {
        try { item.trigger.focus(); } catch (e) {}
      }
    }
  };

  document.addEventListener('keydown', (e) => {
    if (!stack.length) return;
    const top = stack[stack.length - 1];
    if (e.key === 'Escape') {
      e.preventDefault();
      if (typeof top.onClose === 'function') top.onClose();
      return;
    }
    if (e.key === 'Tab') {
      const items = getFocusable(top.container);
      if (!items.length) return;
      const first = items[0], last = items[items.length - 1];
      if (e.shiftKey && document.activeElement === first) {
        e.preventDefault(); last.focus();
      } else if (!e.shiftKey && document.activeElement === last) {
        e.preventDefault(); first.focus();
      }
    }
  });

  // Unified Theme Toggle
  window.roisToggleTheme = function () {
    const root = document.documentElement;
    const nextDark = !root.classList.contains('dark');
    const theme = nextDark ? 'dark' : 'light';
    root.classList.toggle('dark', nextDark);
    root.dataset.theme = theme;
    try { localStorage.setItem('rois_theme', theme); } catch (e) {}
    const meta = document.getElementById('metaThemeColor');
    if (meta) meta.setAttribute('content', nextDark ? '#0a0b0e' : '#f5f6f8');
    window.dispatchEvent(new CustomEvent('rois:theme-changed', { detail: { theme } }));
  };
  window.toggleRoisTheme = window.roisToggleTheme;

  // Quick Capture Drawer (Personal OS)
  window.openQuickCapture = function (tabName) {
    const bd = document.getElementById('rsQuickBackdrop');
    const dr = document.getElementById('rsQuickDrawer');
    if (!bd || !dr) return;
    bd.classList.add('is-open');
    dr.classList.add('is-open');
    dr.setAttribute('aria-hidden', 'false');
    if (tabName) window.switchQuickTab(tabName);
    window.RoisDialog.open(dr, window.closeQuickCapture);
  };

  window.closeQuickCapture = function () {
    const bd = document.getElementById('rsQuickBackdrop');
    const dr = document.getElementById('rsQuickDrawer');
    if (!bd || !dr) return;
    bd.classList.remove('is-open');
    dr.classList.remove('is-open');
    dr.setAttribute('aria-hidden', 'true');
    window.RoisDialog.close(dr);
  };

  window.switchQuickTab = function (name) {
    ['task', 'cashflow', 'note'].forEach((t) => {
      const panel = document.getElementById('rsQcPanel-' + t);
      const btn = document.querySelector(`[data-qc-tab="${t}"]`);
      const active = t === name;
      if (panel) panel.classList.toggle('hidden', !active);
      if (btn) {
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
        btn.classList.toggle('is-active', active);
      }
    });
  };

  // Ecosystem & SSO Launcher Drawer
  window.openEcoDrawer = function () {
    const bd = document.getElementById('rsEcoBackdrop');
    const dr = document.getElementById('rsEcoDrawer');
    if (!bd || !dr) return;
    bd.classList.add('is-open');
    dr.classList.add('is-open');
    dr.setAttribute('aria-hidden', 'false');
    window.RoisDialog.open(dr, window.closeEcoDrawer);
  };

  window.closeEcoDrawer = function () {
    const bd = document.getElementById('rsEcoBackdrop');
    const dr = document.getElementById('rsEcoDrawer');
    if (!bd || !dr) return;
    bd.classList.remove('is-open');
    dr.classList.remove('is-open');
    dr.setAttribute('aria-hidden', 'true');
    window.RoisDialog.close(dr);
  };

  // Global Keyboard Shortcuts: Ctrl+J for Quick Capture (when available)
  document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'j') {
      const dr = document.getElementById('rsQuickDrawer');
      if (dr) {
        e.preventDefault();
        if (dr.classList.contains('is-open')) window.closeQuickCapture();
        else window.openQuickCapture('task');
      }
    }
  });

  // Specular Cursor Spotlight (desktop pointer only, reduced-motion aware)
  const canHover = window.matchMedia && window.matchMedia('(hover: hover)').matches;
  const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (canHover && !reduced) {
    document.addEventListener('pointermove', (e) => {
      const card = e.target instanceof Element ? e.target.closest('.rs-spotlight') : null;
      if (!card) return;
      const r = card.getBoundingClientRect();
      card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
      card.style.setProperty('--my', (e.clientY - r.top) + 'px');
    }, { passive: true });
  }

  // Anti-Double-Submit Guard on HTML forms
  document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (e.defaultPrevented) return;
    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method === 'GET' || form.dataset.noLock === '1') return;
    if (form.dataset.confirm && form.dataset.confirmed !== '1') return;
    if (form.dataset.submitting === '1') { e.preventDefault(); return; }
    form.dataset.submitting = '1';
    const btn = form.querySelector('button[type="submit"]:not([disabled])');
    if (btn) {
      btn.setAttribute('disabled', 'disabled');
      btn.dataset.origHtml = btn.innerHTML;
      const label = btn.dataset.loadingLabel || 'Memproses…';
      btn.innerHTML = `<span class="inline-block h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent"></span><span>${label}</span>`;
    }
  });
})();

// Tactile 3D Perspective Tilt Physics for .rs-tilt visual cards (desktop pointer, reduced-motion safe)
(function initTiltCards() {
  const canHover = window.matchMedia && window.matchMedia('(hover: hover)').matches;
  const reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (!canHover || reduced) return;

  document.addEventListener('pointermove', (e) => {
    const el = e.target instanceof Element ? e.target.closest('.rs-tilt') : null;
    if (!el) return;
    const r = el.getBoundingClientRect();
    const nx = (e.clientX - r.left) / Math.max(1, r.width) - 0.5;
    const ny = (e.clientY - r.top) / Math.max(1, r.height) - 0.5;
    const rx = (-ny * 6).toFixed(2);
    const ry = (nx * 6).toFixed(2);
    el.style.transform = `perspective(900px) rotateX(${rx}deg) rotateY(${ry}deg) translateY(-2px)`;
  }, { passive: true });

  document.addEventListener('pointerout', (e) => {
    const el = e.target instanceof Element ? e.target.closest('.rs-tilt') : null;
    if (!el) return;
    if (e.relatedTarget && el.contains(e.relatedTarget)) return;
    el.style.transform = '';
  });
})();
