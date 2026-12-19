/**
 * i18n.js — ES-обёртка над глобальным LoreI18n.
 *
 * Сам словарь и реализация живут в core/global/i18n.js (классический
 * скрипт из <head>): он должен выполниться до любых модулей. Здесь только
 * именованные экспорты, чтобы фичи не объявляли собственные t()/tOr().
 */

export function t(key, params) {
  return window.LoreI18n ? window.LoreI18n.t(key, params) : key;
}

/** Как t(), но при отсутствии ключа возвращает fallback. */
export function tx(key, fallback, params) {
  if (window.LoreI18n && typeof window.LoreI18n.tOr === 'function') {
    return window.LoreI18n.tOr(key, fallback, params);
  }
  var value = t(key, params);
  return value && value !== key ? value : (fallback != null ? fallback : key);
}

export function has(key) {
  return !!(window.LoreI18n && window.LoreI18n.has && window.LoreI18n.has(key));
}

/** Текущая локаль. В LoreI18n это свойство, а не функция. */
export function locale() {
  if (window.LoreI18n && typeof window.LoreI18n.locale === 'string') {
    return window.LoreI18n.locale;
  }
  return String(window.LORE_LOCALE || document.documentElement.lang || 'en');
}

export function withLang(url) {
  return window.LoreI18n && typeof window.LoreI18n.withLang === 'function'
    ? window.LoreI18n.withLang(url)
    : url;
}

export function enumValue(group, id) {
  return window.LoreI18n && typeof window.LoreI18n.enumValue === 'function'
    ? window.LoreI18n.enumValue(group, id)
    : (id == null ? '' : String(id));
}

/** Локализованная дата из i18n.js (для новых мест; старый формат — format.js). */
export function localizedDate(value) {
  return window.LoreI18n && typeof window.LoreI18n.formatDate === 'function'
    ? window.LoreI18n.formatDate(value)
    : '';
}
