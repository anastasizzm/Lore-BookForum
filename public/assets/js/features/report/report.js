/**
 * report.js — общее окно жалобы.
 *
 * Кнопки: [data-report-open] с data-report-type (user|post|publication),
 * data-report-id и необязательным data-report-label.
 * Отправка: POST /api/reports { targetType, targetId, reasonCode, message }.
 */
import { t, tx } from '../../core/i18n.js';
import { post } from '../../core/http.js';
import { describe } from '../../core/errors.js';
import { notify } from '../../core/toast.js';

(function () {
  'use strict';

  var root = null;
  var form = null;
  var targetEl = null;
  var errorEl = null;
  var messageWrap = null;
  var messageEl = null;
  var submitBtn = null;
  var groups = [];
  var lastFocus = null;
  var current = { type: '', id: 0, label: '' };
  var sending = false;

  function el(sel, scope) {
    return (scope || root || document).querySelector(sel);
  }

  function open(btn) {
    if (!root) return;
    var type = String(btn.getAttribute('data-report-type') || '');
    var id = Number(btn.getAttribute('data-report-id') || 0);
    if (!type || !id) return;

    current = {
      type: type,
      id: id,
      label: String(btn.getAttribute('data-report-label') || '')
    };

    reset();
    if (targetEl) {
      targetEl.textContent = current.label;
      targetEl.hidden = current.label === '';
    }

    groups.forEach(function (group) {
      group.hidden = group.getAttribute('data-report-reasons') !== type;
    });

    root.hidden = false;
    document.body.classList.add('is-modal-open');
    lastFocus = document.activeElement;

    var first = el('[data-report-reasons]:not([hidden]) input[type="radio"]');
    if (first) {
      try { first.focus(); } catch (_) {}
    }
  }

  function close() {
    if (!root || root.hidden) return;
    root.hidden = true;
    document.body.classList.remove('is-modal-open');
    if (lastFocus && lastFocus.isConnected && lastFocus.offsetParent !== null) {
      try { lastFocus.focus(); } catch (_) {}
    }
  }

  function reset() {
    if (form) form.reset();
    if (errorEl) errorEl.textContent = '';
    if (messageWrap) messageWrap.hidden = true;
    if (messageEl) messageEl.value = '';
    if (submitBtn) submitBtn.disabled = true;
    sending = false;
  }

  function selectedReason() {
    if (!root) return null;
    return el('[data-report-reasons]:not([hidden]) input[type="radio"]:checked');
  }

  function syncReason() {
    var selected = selectedReason();
    var other = !!(selected && selected.getAttribute('data-report-other') === '1');
    if (messageWrap) messageWrap.hidden = !other;
    if (errorEl) errorEl.textContent = '';
    if (submitBtn) submitBtn.disabled = !selected || sending;
    if (other && messageEl) {
      try { messageEl.focus(); } catch (_) {}
    }
  }

  function showError(text) {
    if (errorEl) errorEl.textContent = text || '';
  }

  function submit() {
    if (sending) return;
    var selected = selectedReason();
    if (!selected) {
      showError(t('js.report_reason_required'));
      return;
    }

    var reason = selected.value;
    var message = messageEl ? String(messageEl.value || '').trim() : '';
    if (reason === 'other' && message.length < 5) {
      showError(t('js.report_message_required'));
      return;
    }

    sending = true;
    if (submitBtn) submitBtn.disabled = true;
    showError('');

    post('/api/reports', {
      targetType: current.type,
      targetId: current.id,
      reasonCode: reason,
      message: message
    }).then(function (r) {
      sending = false;
      if (r.ok) {
        close();
        notify(t('js.report_sent'), 'success');
        return;
      }
      if (submitBtn) submitBtn.disabled = false;
      showError(describe(r, tx('js.report_failed', 'Could not send the report.')));
    });
  }

  function init() {
    root = el('[data-report-modal]');
    if (!root) return;

    form = el('[data-report-form]', root);
    targetEl = el('[data-report-target]', root);
    errorEl = el('[data-report-error]', root);
    messageWrap = el('[data-report-message-wrap]', root);
    messageEl = el('[data-report-message]', root);
    submitBtn = el('[data-report-submit]', root);
    groups = Array.prototype.slice.call(root.querySelectorAll('[data-report-reasons]'));

    root.addEventListener('click', function (e) {
      if (e.target.closest('[data-report-dismiss], [data-report-cancel]')) {
        e.preventDefault();
        close();
      }
    });

    root.addEventListener('change', function (e) {
      if (e.target.closest('input[type="radio"]')) syncReason();
    });

    if (form) {
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        submit();
      });
    }

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && !root.hidden) {
        e.preventDefault();
        close();
      }
    });

    document.addEventListener('click', function (e) {
      var btn = e.target.closest && e.target.closest('[data-report-open]');
      if (!btn) return;
      e.preventDefault();
      e.stopPropagation();
      open(btn);
    }, true);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
