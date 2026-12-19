/**
 * errors.js — единый разбор API-ошибок и validation details.
 * Раньше payloadError/failureText/errorText были скопированы в каждую фичу.
 */

import { t, tx } from './i18n.js';

/** Человекочитаемый текст ошибки для результата core/http.js. */
export function describe(result, fallback) {
  if (!result) return fallback || tx('errors.common.request_failed', 'Request failed', { status: 0 });
  if (result.networkError) {
    return tx('errors.common.network_error', 'Network error. Try again.');
  }
  if (result.status === 403) {
    return tx('js.no_rights', 'You do not have permission to do this');
  }
  if (window.Messages && typeof window.Messages.describe === 'function') {
    return window.Messages.describe(result.status, result.data, result.raw, fallback);
  }
  if (fallback) return fallback;
  return t('errors.common.request_failed', { status: result.status });
}

/** details из validation-ошибки: { field: ["msg"] }. */
export function details(result) {
  var error = result && result.data && result.data.error;
  return error && error.details && typeof error.details === 'object' ? error.details : null;
}

/** Первое сообщение по каждому полю: { field: "msg" }. */
export function fieldErrors(result) {
  var map = details(result);
  if (!map) return {};
  var out = {};
  Object.keys(map).forEach(function (field) {
    var value = map[field];
    if (Array.isArray(value) && value.length) out[field] = String(value[0]);
    else if (typeof value === 'string') out[field] = value;
  });
  return out;
}

/** Все сообщения из { error, errors, message, details } одной строкой. */
export function fromPayload(data) {
  if (window.Messages && typeof window.Messages.fromPayload === 'function') {
    return window.Messages.fromPayload(data);
  }
  return '';
}
