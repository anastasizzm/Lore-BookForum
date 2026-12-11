/**
 * csrf.js — ES-обёртка над глобальным LoreCsrf (core/global/csrf.js).
 * Токен читается из cookie csrf_token, заголовок — X-CSRF-Token.
 */

export function token() {
  return window.LoreCsrf && typeof window.LoreCsrf.token === 'function'
    ? window.LoreCsrf.token()
    : '';
}

/** Заголовки для небезопасного запроса (можно дополнить своими). */
export function headers(extra) {
  return Object.assign({ 'X-CSRF-Token': token() }, extra || {});
}

/** fetch с автоматическим CSRF-заголовком. */
export function csrfFetch(url, options) {
  return window.LoreCsrf && typeof window.LoreCsrf.fetch === 'function'
    ? window.LoreCsrf.fetch(url, options)
    : window.fetch(url, options);
}
