/**
 * api.js — сахар над core/http.js + разбор конвертов бэка.
 *
 * Контракт (app/Extensions/ResponseTemplates.php):
 *   список  → { items: [...], meta: { page, pageSize, hasNext } }
 *   объект  → { data: ... }
 *   создано → { createdId: ... }
 *   ошибка  → { error: { code, message, details? } }
 */

export { request, get, post, patch, put, del, upload } from './http.js';

var DEFAULT_KEYS = ['items', 'data', 'results', 'result', 'list', 'rows', 'records', 'content'];

/** Достаёт массив-список из любого известного конверта (включая {data:{items}}). */
export function items(payload, keys) {
  var names = (keys || []).concat(DEFAULT_KEYS);

  function walk(node, depth) {
    if (Array.isArray(node)) return node;
    if (!node || typeof node !== 'object' || depth > 3) return null;
    for (var i = 0; i < names.length; i++) {
      var value = node[names[i]];
      if (value === undefined || value === null) continue;
      var found = walk(value, depth + 1);
      if (found) return found;
    }
    return null;
  }

  var list = walk(payload, 0);
  if (list) return list;

  if (payload && typeof payload === 'object') {
    var all = Object.keys(payload);
    for (var j = 0; j < all.length; j++) {
      if (Array.isArray(payload[all[j]])) return payload[all[j]];
    }
  }
  return null;
}

/** { item, context } → плоский объект (context + item, поля item главнее). */
export function item(raw) {
  if (raw && typeof raw === 'object' && !Array.isArray(raw) && raw.item && typeof raw.item === 'object') {
    return Object.assign({}, raw.context || {}, raw.item);
  }
  return raw;
}

export function meta(payload) {
  return payload && typeof payload === 'object' && payload.meta && typeof payload.meta === 'object'
    ? payload.meta
    : {};
}

/** id из ответа на создание: { createdId } (напрямую, без data-обёртки). */
export function createdId(result) {
  var data = result && result.data !== undefined ? result.data : result;
  if (!data || typeof data !== 'object') return null;
  if (data.createdId !== undefined) return data.createdId;
  if (data.data && data.data.createdId !== undefined) return data.data.createdId;
  return null;
}
