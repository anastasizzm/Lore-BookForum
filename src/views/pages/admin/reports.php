<?php
/**
 * admin/reports — модерация жалоб (отдельная страница на тип объекта).
 *
 * Роуты: /admin/reports/users | posts | publications.
 * Список и действия — JS (features/admin/features/reports/list.js):
 *   GET  /api/reports?type=…&status=…&q=…&page=…
 *   POST /api/reports/{id}/solve
 *   POST /api/reports/{id}/discard
 */

$view->extends('main');
$tr = static fn(string $key, array $p = []): string => $view->e($view->t($key, $p));

$reportType = $reportType ?? 'user';
$pageMeta = [
    'user' => [
        'title'    => 'common.admin.reports_users_title',
        'subtitle' => 'common.admin.reports_users_subtitle',
        'search'   => 'common.admin.reports_search_users_ph',
    ],
    'post' => [
        'title'    => 'common.admin.reports_posts_title',
        'subtitle' => 'common.admin.reports_posts_subtitle',
        'search'   => 'common.admin.reports_search_posts_ph',
    ],
    'publication' => [
        'title'    => 'common.admin.reports_publications_title',
        'subtitle' => 'common.admin.reports_publications_subtitle',
        'search'   => 'common.admin.reports_search_publications_ph',
    ],
][$reportType] ?? [
    'title'    => 'common.admin.reports_title',
    'subtitle' => 'common.admin.reports_subtitle',
    'search'   => 'common.admin.reports_search_ph',
];

$statusOptions = [
    ['label' => $view->t('common.admin.reports_status_all'),       'value' => '',          'active' => true,  'href' => '#'],
    ['label' => $view->t('common.admin.reports_status_open'),      'value' => 'open',      'active' => false, 'href' => '#'],
    ['label' => $view->t('common.admin.reports_status_solved'),    'value' => 'solved',    'active' => false, 'href' => '#'],
    ['label' => $view->t('common.admin.reports_status_discarded'), 'value' => 'discarded', 'active' => false, 'href' => '#'],
];
?>

<?php $view->setBlock('selectedTab', 'admin'); ?>

<?php $view->startBlock('title'); ?><?= $tr($pageMeta['title']) ?> - <?= $tr('common.common.app_name') ?><?php $view->endBlock('title'); ?>

<?php $view->startBlock('head_extra'); ?>
  <link rel="stylesheet" href="<?= $view->asset('css/admin.css') ?>">
<?php $view->endBlock('head_extra'); ?>

<?php $view->startBlock('content'); ?>

<?php $view->include('admin-back'); ?>

<?php $view->include('page-header', [
    'title'    => $view->t($pageMeta['title']),
    'subtitle' => $view->t($pageMeta['subtitle']),
]); ?>

<div data-reports data-reports-type="<?= $view->e($reportType) ?>">

  <div class="admin-toolbar">
    <div data-reports-status-dropdown>
      <?php $view->include('dropdown', [
          'label'   => $view->t('common.admin.reports_status_all'),
          'options' => $statusOptions,
      ]); ?>
    </div>

    <input class="admin-toolbar__search"
           type="search"
           data-reports-search
           placeholder="<?= $tr($pageMeta['search']) ?>"
           aria-label="<?= $tr($pageMeta['search']) ?>"
           enterkeyhint="search"
           autocomplete="off">
    <span class="admin-toolbar__count" data-reports-count>0</span>
  </div>

  <p class="admin-toolbar__status" data-reports-status-text role="status" aria-live="polite"></p>

  <div class="admin-table-wrap">
    <table class="admin-table admin-table--reports" data-admin-table="reports" data-reports-table>
      <colgroup>
        <col class="admin-reports__col-id">
        <col class="admin-reports__col-target">
        <col class="admin-reports__col-reporter">
        <col class="admin-reports__col-reason">
        <col class="admin-reports__col-created">
        <col class="admin-reports__col-status">
        <col class="admin-reports__col-actions">
      </colgroup>
      <thead>
        <tr>
          <th scope="col"><?= $tr('common.admin.col_id') ?></th>
          <th scope="col"><?= $tr('common.admin.reports_col_target') ?></th>
          <th scope="col"><?= $tr('common.admin.reports_col_reporter') ?></th>
          <th scope="col"><?= $tr('common.admin.reports_col_reason') ?></th>
          <th scope="col"><?= $tr('common.admin.reports_col_created') ?></th>
          <th scope="col"><?= $tr('common.admin.reports_col_status') ?></th>
          <th scope="col"><?= $tr('common.admin.col_actions') ?></th>
        </tr>
      </thead>
      <tbody data-reports-rows></tbody>
    </table>
  </div>

  <div class="admin-users__more">
    <button type="button" class="btn btn--secondary" data-reports-more hidden>
      <?= $tr('common.admin.users_load_more') ?>
    </button>
  </div>
</div>

<?php $view->endBlock('content'); ?>

<?php $view->startBlock('scripts'); ?>
<script type="module" src="<?= $view->asset('js/features/admin/main.js') ?>"></script>
<?php $view->endBlock('scripts'); ?>
