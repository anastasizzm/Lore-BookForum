/**
 * toast.js — единая точка показа плашек.
 *
 * Реализация остаётся в core/global/messages.js (window.Messages):
 * у неё очереди, иконки, автоскрытие и ограничение MAX_TOASTS. Локальные
 * notify()/toast() из фич теперь просто зовут этот модуль.
 */

export function notify(text, type) {
  if (window.Messages && typeof window.Messages.show === 'function') {
    return window.Messages.show(text, { type: type || 'error' });
  }
  console.warn(text);
  return null;
}

/** Совместимость со старыми вызовами toast(text). */
export function toast(text) {
  return notify(text, 'error');
}

export function success(text) {
  return notify(text, 'success');
}
