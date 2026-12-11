/**
 * «Завершить все сессии» в таблице пользователей.
 * POST /api/users/{id}/logout-all → token blocker по пользователю (по времени).
 */
import { t, tx } from '../../core/i18n.js';
import { apiError, apiFetch } from '../../core/http.js';
import { confirmModal, notify } from '../../core/ui.js';

export function logoutAllUser(btn) {
  var id = btn.getAttribute('data-user-id') || '';
  var name = btn.getAttribute('data-user-name') || '';
  if (!id || btn.disabled) return;

  confirmModal({
    title: t('admin.logout_all_title'),
    text: t('admin.logout_all_text', { user: name }),
    confirmText: t('admin.logout_all_confirm'),
    danger: true
  }).then(function (confirmed) {
    if (!confirmed) return;
    if (btn.disabled || btn.dataset.sending === '1') return;

    btn.dataset.sending = '1';
    btn.disabled = true;

    apiFetch('POST', '/api/users/' + encodeURIComponent(id) + '/logout-all').then(function (r) {
      delete btn.dataset.sending;

      if (!r.ok) {
        btn.disabled = false;
        notify(apiError(r), 'error');
        return;
      }

      notify(tx('admin.logout_all_success', 'All sessions have been logged out.'), 'success');

      var table = document.querySelector('[data-users-table]');
      var currentUserId = Number(table && table.getAttribute('data-users-current-id')) || 0;
      if (currentUserId && Number(id) === currentUserId) {
        window.setTimeout(function () { window.location.assign('/auth/login'); }, 500);
      }
    });
  });
}
