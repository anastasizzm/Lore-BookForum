<?php
/**
 * admin/genres — таблица справочника «Жанры».
 *
 * Данные: GET /api/additional/genres (list/retrieve), изменения —
 * POST/PUT/DELETE /api/additional/genres[/{id}], через dictApi
 * (public/assets/js/features/admin/features/dictionary/api.js). Эти же роуты
 * существуют для categories и types. Режим mock остался только
 * аварийным fallback на случай сетевой ошибки/HTML вместо JSON.
 * Проверки прав — на бэке (403 при отсутствии manageAdditionals).
 *
 * Структура записи — массив переводов, а не объект с фиксированными ключами,
 * поэтому новый язык не требует изменений схемы:
 *   ['id' => 1, 'translations' => [['langCode' => 'en', 'title' => 'Fantasy'],
 *                                  ['langCode' => 'ru', 'title' => 'Фэнтези']]]
 *
 * Поиск — серверный (?q=) через admin/features/dictionary/table.js.
 * Таблица и тулбар — прямо в этой странице; модалка формы — partial dictionary-form.
 *
 * Тест: GET /pages/test?page=admin/genres
 *
 * Стили — public/assets/css/admin.css (.admin-toolbar, .admin-table,
 * .admin-dict__*).
 */

$view->extends('main');
$tr = static fn(string $key, array $p = []): string => $view->e($view->t($key, $p));

// Данные контроллера (если он их передал) — первый рендер без запроса к API
$serverItems = $genres ?? $items ?? null;

?>

<?php $view->setBlock('selectedTab', 'admin'); ?>

<?php $view->startBlock('title'); ?><?= $tr('common.admin.genres_title') ?> - <?= $tr('common.common.app_name') ?><?php $view->endBlock('title'); ?>

<?php $view->startBlock('head_extra'); ?>
  <link rel="stylesheet" href="<?= $view->asset('css/admin.css') ?>">
<?php $view->endBlock('head_extra'); ?>

<?php $view->startBlock('content'); ?>

<?php $view->include('admin-back'); ?>

<?php $view->include('page-header', [
    'title'    => $view->t('common.admin.genres_title'),
    'subtitle' => $view->t('common.admin.genres_subtitle'),
]); ?>

<div class="admin-toolbar">
  <!-- form="dictSearchDetached" (формы с таким id нет): поле не отправляется обычным submit-ом, если страница обёрнута в <form> -->
  <input class="admin-toolbar__search"
         type="search"
         form="dictSearchDetached"
         data-dict-search
         placeholder="<?= $view->e($view->t('common.admin.search_dict_ph')) ?>"
         aria-label="<?= $view->e($view->t('common.admin.search_dict_ph')) ?>"
         enterkeyhint="search"
         autocomplete="off">

  <button type="button"
          class="btn btn--primary admin-toolbar__add admin-toolbar__add--icon"
          data-admin-dict-add
          title="<?= $view->e($view->t('common.admin.action_add')) ?>"
          aria-label="<?= $view->e($view->t('common.admin.action_add')) ?>">
    <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <line x1="9" y1="3" x2="9" y2="15"></line>
      <line x1="3" y1="9" x2="15" y2="9"></line>
    </svg>
  </button>

  <span class="admin-toolbar__count" data-dict-count>0</span>
</div>

<div class="admin-table-wrap">
  <table class="admin-table" data-dict-table data-dict-resource="genres">
    <thead>
      <tr>
        <th scope="col"><?= $tr('common.admin.col_id') ?></th>
        <th scope="col"><?= $tr('common.admin.col_title') ?></th>
        <th scope="col"><?= $tr('common.admin.col_actions') ?></th>
      </tr>
    </thead>
    <tbody data-dict-rows>
      <tr class="admin-table__empty" data-admin-empty hidden>
        <td colspan="3"><?= $tr('common.admin.empty') ?></td>
      </tr>
    </tbody>
  </table>
</div>

<!-- Служебные данные для admin/features/dictionary/* (ресурс; строки — из данных страницы / API) -->
<script type="application/json" data-dict-data>{"resource":"genres","items":[]}</script>

<?php $view->include('dictionary-form', [
    'resource' => 'genres',
    'nameOne'  => $view->t('common.admin.genre_one'),
]); ?>

<?php
/*
 * Данные страницы уже есть у контроллера — отдаём их в разметку, чтобы первая
 * загрузка таблицы не делала запрос к API (JS читает блок один раз и удаляет;
 * поиск, фильтры и «Показать ещё» дальше идут через API как раньше).
 * Нет данных / не сериализуются — блок не выводится, JS сам сходит в API.
 */
$adminBoot = static function (string $name, mixed $data): void {
    if ($data === null || $data === []) return;
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG
        | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_PARTIAL_OUTPUT_ON_ERROR);
    if (!is_string($json)) return;
    echo '<script type="application/json" data-admin-data="' . $name . '">' . $json . '</script>' . "\n";
};
if (is_array($serverItems)) {
    $adminBoot('dictionary', [
        'items' => $serverItems,
        'meta'  => is_array($meta ?? null) ? $meta : null,
    ]);
}
?>

<?php $view->endBlock('content'); ?>

<?php $view->startBlock('scripts'); ?>
<script type="module" src="<?= $view->asset('js/features/admin/main.js') ?>"></script>
<?php $view->endBlock('scripts'); ?>