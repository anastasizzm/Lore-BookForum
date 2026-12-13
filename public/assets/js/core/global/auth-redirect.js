/**
 * auth-redirect.js — global 401 handling for API requests.
 *
 * A page navigation is redirected by the backend. AJAX calls, however, get a
 * JSON 401 and would otherwise just show an "Unauthorized" toast. This wrapper
 * sends the user to login as well and preserves the current internal page
 * (path + query + hash) so they come back after signing in.
 *
 * It is deliberately limited to /api/ requests and never redirects while the
 * user is already on an auth page (prevents redirect loops).
 */
(function () {
  'use strict';

  if (!window.fetch || window.__loreAuthRedirectPatched) return;
  window.__loreAuthRedirectPatched = true;

  var originalFetch = window.fetch.bind(window);
  var redirecting = false;

  function requestUrl(input) {
    if (typeof input === 'string') return input;
    if (typeof URL !== 'undefined' && input instanceof URL) return input.toString();
    if (input && typeof input.url === 'string') return input.url;
    return '';
  }

  function isApi(url) {
    try {
      return new URL(url, window.location.origin).pathname.indexOf('/api/') === 0;
    } catch (_) {
      return false;
    }
  }

  function onAuthPage() {
    return window.location.pathname === '/auth'
      || window.location.pathname.indexOf('/auth/') === 0;
  }

  function redirectToLogin() {
    if (redirecting || onAuthPage()) return;
    redirecting = true;

    var target = window.location.pathname + window.location.search + window.location.hash;
    var params = new URLSearchParams();
    params.set('redirect', target);
    var locale = window.LoreI18n && window.LoreI18n.locale;
    if (typeof locale === 'function') locale = locale();
    if (locale) params.set('lang', locale);

    // replace() so the expired page does not stay in history and produce a
    // redirect loop when the user presses Back from the login screen.
    window.location.replace('/auth/login?' + params.toString());
  }

  window.fetch = function (input, init) {
    var url = requestUrl(input);
    return originalFetch(input, init).then(function (res) {
      if (res && res.status === 401 && isApi(url)) redirectToLogin();
      return res;
    });
  };
})();
