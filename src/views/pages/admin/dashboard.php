<?php
/**
 * admin/dashboard — админ-дашборд (блоки разделов).
 *
 * Блоки: Content / Reports / Permissions / Dictionaries. Внутри блока —
 * сетка карточек. Блок показывается, только если у пользователя есть доступ
 * хотя бы к одной карточке (fail-closed: карточки скрыты до permissions.js).
 *
 * Права на карточки отчётов приходят с сервера ($allowed), потому что
 * publication.delete / post.delete в permissions.js owner-scoped и не
 * описывают системное право удалять чужие публикации/посты.
 *
 * Счётчики API админки не отдаёт — цифры не показываем.
 *
 * Стили — public/assets/css/admin.css (.admin-block, .admin-grid, .admin-card).
 */

$view->extends('main');
$tr = static fn(string $key, array $p = []): string => $view->e($view->t($key, $p));

// ---- Блоки и карточки. 'requires' — ключ permissions.js. ----
$blocks = [
    [
        'title' => $tr('common.admin.block_content'),
        'cards' => [
            ['route' => 'admin.users',    'requires' => 'system.managePeople',      'title' => $tr('common.admin.card_users'),    'hint' => $tr('common.admin.card_users_hint')],
            ['route' => 'admin.books',    'requires' => 'publication.control',      'title' => $tr('common.admin.card_books'),    'hint' => $tr('common.admin.card_books_hint')],
            ['route' => 'admin.articles', 'requires' => 'publication.control',      'title' => $tr('common.admin.card_articles'), 'hint' => $tr('common.admin.card_articles_hint')],
            ['route' => 'admin.posts',    'requires' => 'post.control',             'title' => $tr('common.admin.card_posts'),    'hint' => $tr('common.admin.card_posts_hint')],
        ],
    ],
    [
        'title' => $tr('common.admin.block_reports'),
        'cards' => [
            ['route' => 'admin.reports.users',        'title' => $tr('common.admin.card_user_reports'),        'hint' => $tr('common.admin.card_user_reports_hint')],
            ['route' => 'admin.reports.posts',        'title' => $tr('common.admin.card_post_reports'),        'hint' => $tr('common.admin.card_post_reports_hint')],
            ['route' => 'admin.reports.publications', 'title' => $tr('common.admin.card_publication_reports'), 'hint' => $tr('common.admin.card_publication_reports_hint')],
        ],
    ],
    [
        'title' => $tr('common.admin.block_permissions'),
        'cards' => [
            ['route' => 'admin.all-roles', 'requires' => 'system.manageRoles', 'title' => $tr('common.admin.all_roles_card_title'), 'hint' => $tr('common.admin.all_roles_card_text')],
            ['route' => 'admin.roles',     'requires' => 'system.manageRoles', 'title' => $tr('common.admin.roles_title'),          'hint' => $tr('common.admin.roles_subtitle')],
        ],
    ],
    [
        'title' => $tr('common.admin.block_dictionaries'),
        'cards' => [
            ['route' => 'admin.genres',     'requires' => 'system.manageAdditionals', 'title' => $tr('common.admin.card_genres'),     'hint' => $tr('common.admin.card_genres_hint')],
            ['route' => 'admin.categories', 'requires' => 'system.manageAdditionals', 'title' => $tr('common.admin.card_categories'), 'hint' => $tr('common.admin.card_categories_hint')],
            ['route' => 'admin.types',      'requires' => 'system.manageAdditionals', 'title' => $tr('common.admin.card_types'),      'hint' => $tr('common.admin.card_types_hint')],
        ],
    ],
];

// Необязательная серверная карта доступов. Ключи, которых в ней нет,
// не фильтруются (их видимость решает permissions.js).
$allowed = $allowed ?? null;
if (is_array($allowed)) {
    foreach ($blocks as &$block) {
        $block['cards'] = array_values(array_filter($block['cards'], static function (array $card) use ($allowed): bool {
            if (empty($card['route']) || !array_key_exists($card['route'], $allowed)) return true;
            return !empty($allowed[$card['route']]);
        }));
    }
    unset($block);
}
$blocks = array_values(array_filter($blocks, static fn(array $block): bool => !empty($block['cards'])));

/** Адрес карточки: по имени роута. */
$cardHref = static function (array $card) use ($view): string {
    return (string) $view->url((string) $card['route']);
};
?>

<?php $view->setBlock('selectedTab', 'admin'); ?>

<?php $view->startBlock('title'); ?><?= $tr('common.admin.dashboard_title') ?> - <?= $tr('common.common.app_name') ?><?php $view->endBlock('title'); ?>

<?php $view->startBlock('head_extra'); ?>
  <link rel="stylesheet" href="<?= $view->asset('css/admin.css') ?>">
<?php $view->endBlock('head_extra'); ?>

<?php $view->startBlock('content'); ?>

<?php $view->include('page-header', [
    'title'    => $view->t('common.admin.dashboard_title'),
    'subtitle' => $view->t('common.admin.dashboard_subtitle'),
]); ?>

<?php if (!$blocks): ?>
  <p class="admin-note"><?= $view->e($view->t('common.admin.dashboard_empty') === 'common.admin.dashboard_empty'
      ? 'No sections are available for your account'
      : $view->t('common.admin.dashboard_empty')) ?></p>
<?php endif; ?>

<div class="admin-dashboard">
  <?php foreach ($blocks as $block): ?>
    <section class="admin-block" data-admin-block hidden>
      <h2 class="admin-block__title"><?= $block['title'] ?></h2>
      <div class="admin-grid">
        <?php foreach ($block['cards'] as $card): ?>
          <?php
            $requires     = !empty($card['requires']) ? (string) $card['requires'] : '';
            $requiresKind = str_starts_with($requires, 'publication.') ? 'book' : '';
          ?>
          <a class="admin-card"
             data-admin-card
             href="<?= $view->e($cardHref($card)) ?>"
             <?= $requires !== '' ? 'data-requires="' . $view->e($requires) . '"' : '' ?>
             <?= $requiresKind !== '' ? 'data-requires-kind="' . $view->e($requiresKind) . '"' : '' ?>
             <?= $requires !== '' ? 'hidden' : '' ?>>
            <div class="admin-card__head">
              <h3 class="admin-card__title"><?= $card['title'] ?></h3>
            </div>
            <p class="admin-card__hint"><?= $card['hint'] ?></p>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endforeach; ?>
</div>

<p class="admin-note" data-admin-dashboard-empty hidden>
  <?= $view->e($view->t('common.admin.dashboard_empty') === 'common.admin.dashboard_empty'
      ? 'No sections are available for your account'
      : $view->t('common.admin.dashboard_empty')) ?>
</p>

<?php $view->endBlock('content'); ?>

<?php $view->startBlock('scripts'); ?>
  <script src="<?= $view->asset('js/features/admin/dashboard.js') ?>"></script>
<?php $view->endBlock('scripts'); ?>
