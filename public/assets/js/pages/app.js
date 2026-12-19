import { t } from '../core/i18n.js';
import { token as csrfToken } from '../core/csrf.js';
import { notify as toast } from '../core/toast.js';
import { describe } from '../core/errors.js';
import { request as httpRequest } from '../core/http.js';
import { updateSegmentIndicator } from '../features/lists/filters.js';
import './fab.js';
import './verify-banner.js';
import '../features/report/report.js';

document.addEventListener('DOMContentLoaded', () => {

  // ===== 1. Filters panel: init state from ?f= flag on page load =====
  (function initFilterPanelFromFlag() {
    const panel = document.querySelector('[data-filter-panel]');
    const btn   = document.querySelector('[data-filter-toggle]');
    if (!panel) return;

    const url = new URL(window.location.href);
    const f   = url.searchParams.get('f');

    const isOpen = !panel.hidden;

    if (btn) btn.classList.toggle('is-active', isOpen);

    if (isOpen && f !== 'open') {
      url.searchParams.set('f', 'open');
      window.history.replaceState({}, '', url.toString());
    } else if (!isOpen && f === 'open') {
      url.searchParams.set('f', 'closed');
      window.history.replaceState({}, '', url.toString());
    }

    if (isOpen && typeof updateSegmentIndicator === 'function') {
      panel.querySelectorAll('.tabs--segmented').forEach(t => updateSegmentIndicator(t, true));
    }
  })();


  // ===== 2. Dropdowns =====
  document.querySelectorAll('[data-dropdown]').forEach(dd => {
    const trigger = dd.querySelector('[data-dropdown-trigger]');
    if (!trigger) return;

    trigger.addEventListener('click', e => {
      e.stopPropagation();
      const willOpen = !dd.classList.contains('is-open');

      document.querySelectorAll('[data-dropdown].is-open').forEach(other => {
        if (other !== dd) other.classList.remove('is-open');
      });

      dd.classList.toggle('is-open', willOpen);
    });

    dd.querySelectorAll('.dropdown__item').forEach(item => {
      item.addEventListener('click', () => {
        dd.classList.remove('is-open');
      });
    });
  });

  document.addEventListener('click', () => {
    document.querySelectorAll('[data-dropdown].is-open')
      .forEach(dd => dd.classList.remove('is-open'));
  });

  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
      document.querySelectorAll('[data-dropdown].is-open')
        .forEach(dd => dd.classList.remove('is-open'));
    }
  });


  // ===== 3. Filters panel toggle =====
  document.querySelectorAll('[data-filter-toggle]').forEach(btn => {
    btn.addEventListener('click', () => {
      const panel = document.querySelector('[data-filter-panel]');
      if (!panel) return;

      panel.hidden = !panel.hidden;
      btn.classList.toggle('is-active', !panel.hidden);

      const url = new URL(window.location.href);
      if (panel.hidden) {
        url.searchParams.set('f', 'closed');
      } else {
        url.searchParams.set('f', 'open');
        if (typeof updateSegmentIndicator === 'function') {
          panel.querySelectorAll('.tabs--segmented').forEach(t => updateSegmentIndicator(t, true));
        }
      }
      window.history.replaceState({}, '', url.toString());
    });
  });


  // ===== 4. Preserve ?f=open on link clicks inside panel =====
  document.addEventListener('click', function (e) {
    const panel = document.querySelector('[data-filter-panel]');
    if (!panel || panel.hidden) return;

    const link = e.target.closest('[data-filter-panel] a[href]');
    if (!link) return;

    const href = link.getAttribute('href') || '';
    if (href === '' || href.startsWith('#')) return;

    const url = new URL(link.href, window.location.origin);
    url.searchParams.set('f', 'open');
    link.href = url.toString();
  }, true);


  // ===== 5. Burger menu =====
  const body = document.body;
  const overlay = document.querySelector('.sidebar-overlay');
  const sidebar = document.querySelector('[data-sidebar]');

  function closeMenu() { body.classList.remove('is-menu-open'); }
  function openMenu()  { body.classList.add('is-menu-open'); }

  document.addEventListener('click', function (e) {
    const burgerTarget = e.target.closest('.burger, [data-burger]');
    if (burgerTarget) {
      e.preventDefault();
      e.stopPropagation();
      if (body.classList.contains('is-menu-open')) closeMenu();
      else openMenu();
    }
  });

  if (overlay) {
    overlay.addEventListener('click', closeMenu);
  }
  if (sidebar) {
    sidebar.querySelectorAll('a').forEach(function (link) {
      link.addEventListener('click', closeMenu);
    });
  }
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeMenu();
  });


  // ===== 6. Sidebar expansion on desktop =====
  if (sidebar) {
    const desktop = window.matchMedia('(min-width: 769px)');

    const setExpanded = (value) => {
      sidebar.classList.toggle('is-expanded', value);
      body.classList.toggle('is-sidebar-expanded', value);
    };

    sidebar.addEventListener('click', (e) => {
      if (!desktop.matches) return;
      if (e.target.closest('a, button, .settings-menu')) return;
      setExpanded(!sidebar.classList.contains('is-expanded'));
    });

    document.addEventListener('click', (e) => {
      if (!sidebar.contains(e.target)) setExpanded(false);
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') setExpanded(false);
    });

    sidebar.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', () => setExpanded(false));
    });

    desktop.addEventListener('change', (e) => {
      if (!e.matches) setExpanded(false);
    });
  }


  // ===== 7. Settings menu =====
  (function () {
    var toggle = document.querySelector('[data-settings-toggle]');
    var menu = document.querySelector('[data-settings-menu]');
    if (!toggle || !menu) return;

    function closeSettings() {
      menu.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', function (e) {
      e.stopPropagation();
      if (menu.hidden) {
        menu.hidden = false;
        toggle.setAttribute('aria-expanded', 'true');
      } else {
        closeSettings();
      }
    });

    document.addEventListener('click', function (e) {
      if (menu.hidden) return;
      if (!menu.contains(e.target) && !toggle.contains(e.target)) {
        closeSettings();
      }
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !menu.hidden) closeSettings();
    });

    menu.querySelectorAll('[data-confirm]').forEach(function (el) {
      el.addEventListener('click', closeSettings);
    });
  })();


  // ===== 8. System rules =====
  (function initSystemRules() {
    var items = document.querySelectorAll('[data-system-rule]');
    if (!items.length) return;
    if (!window.LoreRules) {
      console.warn('[app] rules.js is not loaded — system-rule items stay hidden');
      return;
    }

    Array.prototype.forEach.call(items, function (el) {
      LoreRules.canSystem(el.getAttribute('data-system-rule'), false)
        .then(function (allowed) {
          if (allowed) el.hidden = false;
        });
    });
  })();
});


/* ===== Save book / article ===== */
(function () {
  var busy = new WeakSet();

  function setState(btn, saved, type) {
    btn.classList.toggle('is-active', saved);
    btn.setAttribute('aria-pressed', String(saved));
    var key = saved ? 'js.unsave' : (type === 'article' ? 'js.save_article' : 'js.save_book');
    btn.setAttribute('aria-label', t(key));
  }

  function bumpSavesCount(delta) {
    var el = document.querySelector('[data-saves-count]');
    if (el) el.textContent = Math.max(0, (parseInt(el.textContent, 10) || 0) + delta);
  }

  document.addEventListener('click', async function (e) {
    var btn = e.target.closest('[data-save-book], [data-save-article]');
    if (!btn) return;
    e.preventDefault();
    if (busy.has(btn)) return;

    var type = btn.hasAttribute('data-save-article') ? 'article' : 'book';
    var id = Number(type === 'article' ? btn.dataset.articleId : btn.dataset.bookId);
    if (!id) {
      console.error('Save ' + type + ': publication id attribute is missing');
      toast(t('errors.common.save_failed_reload'));
      return;
    }

    var wasSaved = btn.classList.contains('is-active');
    var willSave = !wasSaved;

    setState(btn, willSave, type);
    busy.add(btn);
    btn.disabled = true;

    var body = new URLSearchParams();
    var token = csrfToken();
    if (token) body.set('_token', token);

    var url = btn.dataset.saveUrl || ('/api/' + type + 's/' + id + '/save');
    var method = willSave ? 'POST' : 'DELETE';

    try {
      var result = await httpRequest(method, url, { body: body });

      if (result.ok && !/^\s*</.test(result.raw)) {
        bumpSavesCount(willSave ? 1 : -1);
        btn.dispatchEvent(new CustomEvent('save:changed', {
          bubbles: true,
          detail: { id: id, saved: willSave, type: type }
        }));
        btn.dispatchEvent(new CustomEvent(type + ':save-changed', {
          bubbles: true,
          detail: { id: id, saved: willSave }
        }));
      } else {
        setState(btn, wasSaved, type);
        toast(describe(result, t('errors.common.request_failed', { status: result.status })));
      }
    } catch (err) {
      setState(btn, wasSaved, type);
      toast(t('errors.common.network_error'));
    } finally {
      busy.delete(btn);
      btn.disabled = false;
    }
  });
})();

/* ===== Cover image fallback ===== */
(function () {
  var BOX = '.card-book__cover, .book-details__cover, .profile-publications__cover';

  function mark(img) {
    if (img.classList.contains('card-feed__book-thumb')) {
      var stub = document.createElement('span');
      stub.className = img.className + ' cover--empty';
      stub.setAttribute('aria-hidden', 'true');
      img.replaceWith(stub);
      return;
    }
    var box = img.closest ? img.closest(BOX) : null;
    if (box) box.classList.add('cover--empty');
  }

  document.addEventListener('error', function (e) {
    if (e.target && e.target.tagName === 'IMG') mark(e.target);
  }, true);

  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll(
      '.card-book__cover img, .book-details__cover img, .profile-publications__cover img, img.card-feed__book-thumb'
    ).forEach(function (img) {
      if (img.complete && img.naturalWidth === 0) mark(img);
    });
  });
})();

/* ===== Drafts: publish / delete ===== */
(function () {
  var busy = new WeakSet();

  function request(url, method) {
    var body = new URLSearchParams();
    var token = csrfToken();
    if (token) body.set('_token', token);
    return httpRequest(method, url, { body: body });
  }

  function dropCard(card) {
    if (!card) return;
    var grid = card.parentElement;
    card.remove();

    var countEl = document.querySelector('[data-library-count]') ||
                  document.querySelector('[data-drafts-count]');
    if (countEl) {
      var n = Math.max(0, (parseInt(countEl.textContent, 10) || 0) - 1);
      countEl.textContent = String(n);
    }

    if (grid && !grid.querySelector('[data-draft-id]')) {
      var empty = document.querySelector('[data-library-empty]');
      if (empty) {
        empty.hidden = false;
      } else {
        var p = document.createElement('p');
        p.className = 'empty-state__text';
        p.textContent = t('drafts.empty_books');
        grid.replaceWith(p);
      }
    }
  }

  async function handle(btn, kind) {
    if (busy.has(btn) || btn.disabled) return;
    var card = btn.closest('[data-draft-id]');
    var url = btn.dataset.draftUrl || '';
    if (!card || !url) {
      toast(t('errors.common.request_failed', { status: 0 }));
      return;
    }

    if (kind === 'delete') {
      var msg = btn.dataset.confirm || t('drafts.delete_confirm', { title: '' });
      if (!window.confirm(msg)) return;
    }

    busy.add(btn);
    btn.disabled = true;
    card.classList.add('is-busy');

    try {
      var result = await request(url, kind === 'delete' ? 'DELETE' : 'POST');

      if (result.ok && !/^\s*</.test(result.raw)) {
        dropCard(card);
        btn.dispatchEvent(new CustomEvent('draft:' + kind + 'ed', {
          bubbles: true,
          detail: { id: Number(card.dataset.draftId), type: card.dataset.draftType }
        }));
      } else {
        toast(describe(result, t('errors.common.request_failed', { status: result.status })));
      }
    } catch (err) {
      toast(t('errors.common.network_error'));
    } finally {
      busy.delete(btn);
      btn.disabled = false;
      card.classList.remove('is-busy');
    }
  }

  document.addEventListener('click', function (e) {
    var pub = e.target.closest('[data-draft-publish]');
    if (pub) { e.preventDefault(); handle(pub, 'publish'); return; }
    var del = e.target.closest('[data-draft-delete]');
    if (del) { e.preventDefault(); handle(del, 'delete'); }
  });
})();