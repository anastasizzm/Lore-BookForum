/**
 * dom.js — общие DOM/строковые хелперы. Раньше escapeHtml был скопирован
 * в 13 файлов, а $ / $$ / debounce / clamp — почти во все формы.
 */

export function esc(value) {
  return String(value == null ? '' : value)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

/** Старое имя в фичах. */
export var escapeHtml = esc;

export function isHtml(raw) {
  return /^\s*</.test(String(raw || ''));
}

export function qs(selector, root) {
  return (root || document).querySelector(selector);
}

export function qsa(selector, root) {
  return Array.prototype.slice.call((root || document).querySelectorAll(selector));
}

export function on(target, type, handler, options) {
  if (target) target.addEventListener(type, handler, options);
  return target;
}

export function delegate(root, type, selector, handler) {
  if (!root) return root;
  root.addEventListener(type, function (event) {
    var node = event.target && event.target.closest ? event.target.closest(selector) : null;
    if (node && root.contains(node)) handler(event, node);
  });
  return root;
}

export function show(node, visible) {
  if (node) node.hidden = !visible;
}

export function debounce(fn, ms) {
  var timer = null;
  return function () {
    var args = arguments;
    if (timer) window.clearTimeout(timer);
    timer = window.setTimeout(function () {
      timer = null;
      fn.apply(null, args);
    }, ms);
  };
}

export function clamp(value, min, max) {
  return Math.min(Math.max(value, min), max);
}

/** Безопасный парсинг JSON из текста ответа/атрибута. */
export function parseJson(raw) {
  if (!raw || !/[\[{]/.test(raw)) return null;
  try { return JSON.parse(raw); } catch (_) { return null; }
}
