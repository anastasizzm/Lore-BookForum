/**
 * Список жалоб в админке: GET /api/reports, solve/discard.
 * Тип жалобы задаёт страница (data-reports-type), без вкладок.
 */
import { apiError, apiFetch } from '../../core/http.js';
import { t, tx } from '../../core/i18n.js';
import { esc } from '../../core/utils.js';
import { listFrom } from '../../core/payload.js';
import { confirmModal, notify } from '../../core/ui.js';

var COLS = 7;

var state = {
  root: null,
  tbody: null,
  statusText: null,
  count: null,
  statusDropdown: null,
  statusLabel: null,
  search: null,
  more: null,
  type: 'user',
  status: '',
  query: '',
  page: 1,
  ps: 20,
  total: null,
  hasMore: false,
  items: [],
  seq: 0,
  loading: false
};

function dateOf(v) {
  if (!v) return '';
  var s = typeof v === 'object' ? String(v.date || '') : String(v);
  return /^\d{4}-\d{2}-\d{2}/.test(s) ? s.slice(0, 10) : s;
}

function reasonLabel(code) {
  return tx('reports.reason.' + code, String(code || ''));
}

function statusLabel(status) {
  return tx('admin.reports_status_' + status, String(status || ''));
}

function statusBadge(status) {
  var cls = status === 'solved' ? 'success' : status === 'discarded' ? 'muted' : 'danger';
  return '<span class="admin-badge admin-badge--' + cls + '">' + esc(statusLabel(status)) + '</span>';
}

function solveLabel(type) {
  if (type === 'user') return t('admin.report_solve_block');
  if (type === 'post') return t('admin.report_solve_post');
  return t('admin.report_solve_publication');
}

function rowHtml(r) {
  var open = r.status === 'open';
  var actions = '';
  if (open) {
    actions = '<button type="button" class="btn btn--danger" data-report-solve="' + r.id + '">' +
      esc(solveLabel(r.targetType)) + '</button>' +
      '<button type="button" class="btn btn--secondary" data-report-discard="' + r.id + '">' +
      esc(t('admin.report_discard')) + '</button>';
  }

  var label = function (key) { return ' data-label="' + esc(t(key)) + '"'; };
  var target = esc(r.targetTitle || '');
  var subtitle = r.targetSubtitle
    ? '<span class="admin-table__sub" title="' + esc(r.targetSubtitle) + '">' + esc(r.targetSubtitle) + '</span>'
    : '';
  var reason = '<span class="admin-table__reason-label">' + esc(reasonLabel(r.reasonCode)) + '</span>';
  if (r.message) {
    reason += '<span class="admin-table__reason-text">' + esc(r.message) + '</span>';
  }

  return '<tr data-report-id="' + r.id + '" data-report-target-type="' + esc(r.targetType) + '">' +
    '<td class="admin-table__id" data-col="id"' + label('admin.col_id') + '>' + r.id + '</td>' +
    '<td class="admin-table__target" data-col="target"' + label('admin.reports_col_target') + '>' + target + subtitle + '</td>' +
    '<td data-col="reporter"' + label('admin.reports_col_reporter') + '>' + esc(r.reporterName || '') + '</td>' +
    '<td class="admin-table__reason" data-col="reason"' + label('admin.reports_col_reason') + '>' + reason + '</td>' +
    '<td data-col="created"' + label('admin.reports_col_created') + '>' + esc(dateOf(r.createdAt)) + '</td>' +
    '<td data-col="status"' + label('admin.reports_col_status') + '>' + statusBadge(r.status) + '</td>' +
    '<td data-col="actions"' + label('admin.col_actions') + '><div class="admin-actions">' + actions + '</div></td>' +
  '</tr>';
}

function setStatus(text) {
  if (!state.statusText) return;
  state.statusText.textContent = text || '';
  state.statusText.hidden = !text;
}

function render() {
  if (!state.tbody) return;
  if (!state.items.length) {
    state.tbody.innerHTML = '<tr class="admin-table__empty"><td colspan="' + COLS + '">' +
      esc(state.query ? t('admin.no_results', { query: state.query }) : t('admin.report_empty')) + '</td></tr>';
  } else {
    state.tbody.innerHTML = state.items.map(rowHtml).join('');
  }
  if (state.count) state.count.textContent = String(state.total !== null ? state.total : state.items.length);
  if (state.more) state.more.hidden = !state.hasMore;
}

function parse(payload) {
  var list = listFrom(payload);
  if (!list) return null;
  var meta = payload && typeof payload === 'object' && payload.meta ? payload.meta : {};
  return {
    items: list.map(function (raw) {
      return {
        id: Number(raw.id),
        reporterName: String(raw.reporterName || ''),
        targetType: String(raw.targetType || ''),
        targetTitle: String(raw.targetTitle || ''),
        targetSubtitle: String(raw.targetSubtitle || ''),
        reasonCode: String(raw.reasonCode || ''),
        message: raw.message ? String(raw.message) : '',
        status: String(raw.status || ''),
        createdAt: raw.createdAt || null
      };
    }),
    total: meta.total != null ? Number(meta.total) : null,
    hasNext: typeof meta.hasNext === 'boolean' ? meta.hasNext : null
  };
}

function apply(parsed, reset) {
  var base = reset ? [] : state.items;
  var known = {};
  base.forEach(function (r) { known[r.id] = true; });
  var fresh = parsed.items.filter(function (r) { return !known[r.id]; });

  state.items = base.concat(fresh);
  state.total = parsed.total;
  if (parsed.hasNext !== null) state.hasMore = parsed.hasNext && fresh.length > 0;
  else state.hasMore = fresh.length > 0 && (parsed.total !== null ? state.items.length < parsed.total : parsed.items.length >= state.ps);

  setStatus('');
  render();
}

function load(reset) {
  if (!state.tbody) return Promise.resolve();
  if (reset) state.page = 1;
  var seq = ++state.seq;
  state.loading = true;
  if (state.more) state.more.disabled = true;
  setStatus(tx('admin.report_loading', 'Loading reports…'));

  var qs = 'type=' + encodeURIComponent(state.type) +
    '&page=' + state.page + '&ps=' + state.ps +
    (state.status ? '&status=' + encodeURIComponent(state.status) : '') +
    (state.query ? '&q=' + encodeURIComponent(state.query) : '');

  return apiFetch('GET', '/api/reports?' + qs).then(function (r) {
    if (seq !== state.seq) return;
    state.loading = false;
    if (state.more) state.more.disabled = false;

    var parsed = r.ok ? parse(r.data) : null;
    if (!parsed) {
      if (!reset) state.page = Math.max(1, state.page - 1);
      setStatus(tx('admin.report_load_error', 'Failed to load reports') + ': ' +
        (r.ok ? tx('errors.common.server_error', 'Server error. Please try again later.') : apiError(r)));
      if (reset) { state.items = []; state.total = null; state.hasMore = false; render(); }
      return;
    }
    apply(parsed, reset);
  });
}

function action(btn, kind) {
  var id = btn.getAttribute(kind === 'solve' ? 'data-report-solve' : 'data-report-discard');
  if (!id || btn.disabled) return;

  var isSolve = kind === 'solve';
  confirmModal({
    title: isSolve ? t('admin.report_solve_title') : t('admin.report_discard_title'),
    text: isSolve ? t('admin.report_solve_text') : t('admin.report_discard_text'),
    confirmText: isSolve ? t('admin.report_solve_confirm') : t('admin.report_discard_confirm'),
    danger: isSolve
  }).then(function (confirmed) {
    if (!confirmed) return;
    btn.disabled = true;

    return apiFetch('POST', '/api/reports/' + encodeURIComponent(id) + '/' + kind).then(function (r) {
      if (r.ok) {
        notify(t(isSolve ? 'admin.report_solved' : 'admin.report_discarded'), 'success');
        load(true);
        return;
      }
      btn.disabled = false;
      notify(apiError(r), 'error');
    });
  });
}

function initStatusDropdown() {
  if (!state.statusDropdown) return;
  state.statusLabel = state.statusDropdown.querySelector('[data-dropdown-label]');

  state.statusDropdown.querySelectorAll('[data-filter-value]').forEach(function (item) {
    item.addEventListener('click', function (e) {
      e.preventDefault();
      state.status = item.getAttribute('data-filter-value') || '';
      if (state.statusLabel) state.statusLabel.textContent = String(item.textContent || '').trim();
      state.statusDropdown.querySelectorAll('[data-filter-value]').forEach(function (node) {
        node.classList.toggle('is-active', node === item);
      });
      state.statusDropdown.classList.remove('is-open');
      load(true);
    });
  });
}

export function initReportsList() {
  var root = document.querySelector('[data-reports]');
  if (!root) return;

  state.root = root;
  state.tbody = root.querySelector('[data-reports-rows]');
  state.statusText = root.querySelector('[data-reports-status-text]');
  state.count = root.querySelector('[data-reports-count]');
  state.statusDropdown = root.querySelector('[data-reports-status-dropdown] .dropdown');
  state.search = root.querySelector('[data-reports-search]');
  state.more = root.querySelector('[data-reports-more]');
  state.type = root.getAttribute('data-reports-type') || 'user';

  initStatusDropdown();

  if (state.search) {
    state.search.addEventListener('keydown', function (e) {
      if (e.key !== 'Enter') return;
      e.preventDefault();
      state.query = state.search.value.trim();
      load(true);
    });
    state.search.addEventListener('search', function () {
      if ((state.search.value || '').trim() === '' && state.query !== '') {
        state.query = '';
        load(true);
      }
    });
  }

  if (state.more) {
    state.more.addEventListener('click', function () {
      if (state.loading) return;
      state.page += 1;
      load(false);
    });
  }

  if (state.tbody) {
    state.tbody.addEventListener('click', function (e) {
      var solve = e.target.closest && e.target.closest('[data-report-solve]');
      if (solve) { action(solve, 'solve'); return; }
      var discard = e.target.closest && e.target.closest('[data-report-discard]');
      if (discard) { action(discard, 'discard'); return; }
    });
  }

  load(true);
}
