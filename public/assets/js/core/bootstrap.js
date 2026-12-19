/**
 * bootstrap.js — данные, которые сервер уже положил в страницу:
 *   <script type="application/json" data-admin-data="users">…</script>
 *
 * Блок одноразовый: после чтения удаляется, повторный вызов вернёт null.
 *
 * @param {string} name значение data-admin-data
 * @returns {any} разобранный JSON или null
 */
export function takeBootstrap(name) {
  var el = document.querySelector('script[type="application/json"][data-admin-data="' + name + '"]');
  if (!el) return null;
  var text = el.textContent;
  el.parentNode.removeChild(el);
  try {
    var data = JSON.parse(text);
    return data === undefined ? null : data;
  } catch (err) {
    console.warn('[bootstrap] "' + name + '" is not valid JSON:', err);
    return null;
  }
}
