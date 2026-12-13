/**
 * submit-lock.js — блокировка повторной отправки формы.
 *
 * Используется в формах, которые отправляются нативно (обычный POST):
 * после успешной клиентской валидации кнопка отключается до перехода
 * на следующую страницу. Если браузер восстановил страницу из bfcache,
 * блокировка снимается, чтобы кнопка не осталась навсегда неактивной.
 */

export function createSubmitLock(form) {
  var locked = false;

  function submitButtons() {
    return form.querySelectorAll('button[type="submit"], input[type="submit"]');
  }

  function lock() {
    if (locked) return false;
    locked = true;
    form.setAttribute('aria-busy', 'true');
    submitButtons().forEach(function (button) {
      button.disabled = true;
    });
    return true;
  }

  function unlock() {
    locked = false;
    form.removeAttribute('aria-busy');
    submitButtons().forEach(function (button) {
      button.disabled = false;
    });
  }

  function isLocked() {
    return locked;
  }

  window.addEventListener('pageshow', function (event) {
    // bfcache: пользователь вернулся назад после отправки — форма снова
    // должна быть доступна для повторной попытки.
    if (event.persisted) unlock();
  });
  return { lock: lock, unlock: unlock, isLocked: isLocked };
}
