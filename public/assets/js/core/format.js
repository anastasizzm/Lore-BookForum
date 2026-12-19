/**
 * format.js — даты, инициалы, размеры файлов.
 *
 * formatDate сохраняет прежний формат карточек и комментариев (dd.mm.yyyy),
 * чтобы рефакторинг не менял внешний вид. Для локализованных дат есть
 * localizedDate() в core/i18n.js.
 */

export function formatDate(value) {
  var raw = (value && typeof value === 'object' && !(value instanceof Date))
    ? (value.date || '')
    : value;
  if (raw instanceof Date) raw = raw.toISOString();
  var m = /(\d{4})-(\d{2})-(\d{2})/.exec(String(raw || ''));
  return m ? m[3] + '.' + m[2] + '.' + m[1] : '';
}

export function formatYear(value) {
  var raw = (value && typeof value === 'object' && !(value instanceof Date))
    ? (value.date || '')
    : value;
  if (raw instanceof Date) raw = raw.toISOString();
  var m = /(\d{4})/.exec(String(raw || ''));
  return m ? m[1] : '';
}

/** Инициалы: имя + фамилия, иначе первая буква ника, иначе «?». */
export function initials(user) {
  var name = String((user && user.name) || '').trim();
  var surname = String((user && user.surname) || '').trim();
  var value = (name.charAt(0) + surname.charAt(0)).toUpperCase();
  if (!value) {
    value = String((user && user.username) || '').trim().charAt(0).toUpperCase() || '?';
  }
  return value;
}

export function fileSize(bytes) {
  var size = Number(bytes) || 0;
  if (size < 1024) return size + ' B';
  if (size < 1024 * 1024) return Math.round(size / 1024) + ' KB';
  return (size / (1024 * 1024)).toFixed(1).replace(/\.0$/, '') + ' MB';
}

/* ---------- язык и цвета (перенесено из admin/core/utils.js) ---------- */

export function currentLang() {
  return String(window.LORE_LOCALE || document.documentElement.lang || 'en');
}

/** Название языка по коду: Intl.DisplayNames (без хардкода en/ru). */
export function langName(code, fallback) {
  var value = String(code || '');
  if (!value) return '';
  try {
    var names = new Intl.DisplayNames([currentLang()], { type: 'language' });
    var named = names.of(value);
    if (named) return named;
  } catch (_) { /* ignore */ }
  return fallback || value.toUpperCase();
}

export function colorForApi(value) {
  return String(value || '').replace(/^#/, '');
}

export function normalizeColor(value) {
  var c = String(value || '');
  return /^[0-9a-f]{6}$/i.test(c) ? '#' + c : c;
}
