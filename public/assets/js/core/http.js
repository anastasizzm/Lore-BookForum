/**
 * http.js — единый транспорт приложения.
 *
 * Заменяет десятки копий «fetch → text → JSON.parse → проверка на HTML».
 * Всегда резолвится: сетевые ошибки приходят как { status: 0, networkError }.
 * Поддерживает JSON, строку, FormData/Blob (Content-Type не ставится),
 * keepalive (прогресс чтения книги) и произвольные заголовки (ETag/If-Match).
 *
 * @returns {Promise<{status:number, ok:boolean, data:any, raw:string,
 *                    isJson:boolean, headers:Headers|null, networkError?:any}>}
 */

function parseRaw(raw) {
  var data = null;
  var isJson = false;
  if (raw && /^[\s]*[\[{]/.test(raw)) {
    try { data = JSON.parse(raw); isJson = true; } catch (_) { data = null; }
  }
  return { data: data, isJson: isJson };
}

function result(status, ok, raw, headers) {
  var parsed = parseRaw(raw);
  return {
    status: status,
    ok: ok,
    data: parsed.data,
    raw: raw || '',
    isJson: parsed.isJson,
    headers: headers || null
  };
}

/**
 * @param {string} method
 * @param {string} url
 * @param {{body?:any, formData?:FormData|Blob, headers?:object,
 *          keepalive?:boolean, signal?:AbortSignal}} [options]
 */
export function request(method, url, options) {
  options = options || {};
  var headers = Object.assign(
    { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    options.headers || {}
  );
  var init = {
    method: String(method || 'GET').toUpperCase(),
    credentials: 'same-origin',
    headers: headers
  };

  if (options.keepalive) init.keepalive = true;
  if (options.signal) init.signal = options.signal;

  var body = options.formData !== undefined ? options.formData : options.body;
  if (body !== undefined && body !== null) {
    if (typeof FormData !== 'undefined' && body instanceof FormData) {
      init.body = body;                       // Content-Type ставит браузер
    } else if (typeof URLSearchParams !== 'undefined' && body instanceof URLSearchParams) {
      init.body = body;
      if (!headers['Content-Type']) headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
    } else if (typeof Blob !== 'undefined' && body instanceof Blob) {
      init.body = body;
    } else if (typeof body === 'string') {
      init.body = body;
      if (!headers['Content-Type']) headers['Content-Type'] = 'application/json';
    } else {
      try {
        init.body = JSON.stringify(body);
        headers['Content-Type'] = 'application/json';
      } catch (err) {
        return Promise.resolve({
          status: 0, ok: false, data: null, raw: '', isJson: false,
          headers: null, networkError: err
        });
      }
    }
  }

  var run = (window.LoreCsrf && typeof window.LoreCsrf.fetch === 'function')
    ? window.LoreCsrf.fetch
    : window.fetch;

  return Promise.resolve()
    .then(function () { return run(url, init); })
    .then(function (res) {
      return res.text().then(
        function (raw) { return result(res.status, res.ok, raw, res.headers); },
        function () { return result(res.status, res.ok, '', res.headers); }
      );
    })
    .catch(function (err) {
      return {
        status: 0, ok: false, data: null, raw: '', isJson: false,
        headers: null, networkError: err
      };
    });
}

export function get(url, options) {
  return request('GET', url, options);
}

export function post(url, body, options) {
  return request('POST', url, Object.assign({}, options || {}, { body: body }));
}

export function patch(url, body, options) {
  return request('PATCH', url, Object.assign({}, options || {}, { body: body }));
}

export function put(url, body, options) {
  return request('PUT', url, Object.assign({}, options || {}, { body: body }));
}

export function del(url, options) {
  return request('DELETE', url, options);
}

export function upload(url, formData, options) {
  return request('POST', url, Object.assign({}, options || {}, { formData: formData }));
}

/* ---------- Совместимость с admin/core/http.js ---------- */

export function httpRequest(method, url, body, headers) {
  return request(method, url, { body: body, headers: headers });
}

/** ok=false, если вместо JSON пришла HTML-страница (логин/ошибка). */
export function apiFetch(method, url, body) {
  return httpRequest(method, url, body).then(function (r) {
    return {
      ok: r.ok && !/^\s*</.test(r.raw || ''),
      status: r.status,
      data: r.data,
      raw: r.raw,
      networkError: r.networkError
    };
  });
}

/** Текст ошибки для результата apiFetch(). */
export function apiError(r) {
  if (r.networkError) {
    return window.LoreI18n
      ? window.LoreI18n.tOr('errors.common.network_error', 'Network error. Try again.')
      : 'Network error. Try again.';
  }
  if (r.status === 403) {
    return window.LoreI18n
      ? window.LoreI18n.tOr('js.no_rights', 'You do not have permission to do this')
      : 'You do not have permission to do this';
  }
  var fallback = window.LoreI18n
    ? window.LoreI18n.t('errors.common.request_failed', { status: r.status })
    : null;
  if (window.Messages && window.Messages.describe) {
    return window.Messages.describe(r.status, r.data, r.raw, fallback);
  }
  return fallback || ('HTTP ' + r.status);
}
