/**
 * dashboard.js — блоки и пустое состояние админ-дашборда.
 *
 * Карточки рендерятся скрытыми с data-requires. Блоки тоже скрыты, пока
 * внутри не появится хотя бы одна видимая карточка (fail-closed).
 */
(function () {
  'use strict';

  function sync() {
    var blocks = document.querySelectorAll('[data-admin-block]');
    var visible = 0;

    blocks.forEach(function (block) {
      var shown = 0;
      block.querySelectorAll('[data-admin-card]').forEach(function (card) {
        if (!card.hidden) shown++;
      });
      block.hidden = shown === 0;
      visible += shown;
    });

    var empty = document.querySelector('[data-admin-dashboard-empty]');
    if (empty) empty.hidden = visible > 0;
  }

  document.addEventListener('permissions:applied', sync);

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', sync);
  } else {
    sync();
  }
})();
