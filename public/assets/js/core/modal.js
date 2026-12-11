/**
 * modal.js — ES-обёртка над глобальным ConfirmModal.
 */

export function confirmModal(options) {
  return window.ConfirmModal
    ? window.ConfirmModal.confirm(options)
    : Promise.resolve(false);
}

export function openModal(options) {
  return window.ConfirmModal && typeof window.ConfirmModal.open === 'function'
    ? window.ConfirmModal.open(options)
    : null;
}
