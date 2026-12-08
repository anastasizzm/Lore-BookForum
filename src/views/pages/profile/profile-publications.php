<?php $view->extends('main'); ?>
<?php $tr = static fn(string $key, array $p = []): string => $view->e($view->t($key, $p)); ?>

<?php
// Сохраняем локаль — иначе клик по табу Book/Articles или Reset уводит
// на URL без ?lang= и бэк переключается на Accept-Language.
$langQuery = isset($_GET['lang']) && is_string($_GET['lang']) && $_GET['lang'] !== ''
    ? $_GET['lang']
    : (method_exists($view, 'locale') ? $view->locale() : null);

$withLang = static function (string $path) use ($langQuery): string {
    if ($langQuery === null || $langQuery === '') return $path;
    if (preg_match('/(?:[?&])lang=/', $path)) return rtrim($path, '&');
    return $path . (str_contains($path, '?') ? '&' : '?') . 'lang=' . urlencode($langQuery);
};

/** Язык уже добавляет RouteUrlGenerator — не дублируем. */
$url = static function (string $name, array $params = []) use ($view): string {
    return rtrim($view->url($name, $params), '&');
};

// userId из URL: /users/{id}/books или /users/{id}/articles
$uri    = $_SERVER['REQUEST_URI'] ?? '/';
$path   = parse_url($uri, PHP_URL_PATH);
$userId = 0;
if (preg_match('#^/users/(\d+)/(books|articles)#', $path, $m)) {
    $userId = (int)$m[1];
}

$isArticles = str_contains($path, '/articles');

// Имя пользователя
$userName = '';
if (isset($user) && is_object($user) && (int)($user->id ?? 0) === $userId) {
    $userName = trim(($user->name ?? '') . ' ' . ($user->surname ?? ''));
    if ($userName === '') $userName = $user->username ?? '';
}
if ($userName === '') $userName = $view->t('common.profile.user_fallback', ['id' => $userId]);

// По умолчанию открыта; закрыта только при ?f=closed (то же правило, что в library-filters)
$fRaw        = $_GET['f'] ?? null;
$filter_open = !(is_string($fRaw) && strtolower($fRaw) === 'closed');

parse_str($_SERVER['QUERY_STRING'] ?? '', $q);
$searchQuery = $q['q'] ?? '';

$page    = max(1, (int) ($meta['page'] ?? 1));
$hasNext = (bool) ($meta['hasNext'] ?? false);

// Ссылка пагинации: сохраняет поиск/фильтр текущего query, подменяет page;
// lang добавляет $withLang, поэтому из $q его убираем
$link = static function (?int $pageN) use ($q, $userId, $isArticles, $withLang): string {
    $params = $q;
    unset($params['lang']);
    if ($pageN === null) {
        unset($params['page']);
    } else {
        $params['page'] = $pageN;
    }
    $base = '/users/' . $userId . ($isArticles ? '/articles' : '/books');
    $qs = http_build_query($params);
    return $withLang($base . ($qs !== '' ? '?' . $qs : ''));
};

// Имя параметра, которым API (/api/books, /api/articles) фильтрует публикации по автору.
// API читает именно ?creator=<id>; при неверном имени filters.js увидит чужие
// публикации в ответе. Полную перезагрузку страницы в этом случае не делаем —
// это раньше приводило к бесконечному циклу.
$apiUserParam = 'creator';

$view->setBlock('selectedTab', 'profile');
?>

<?php $view->startBlock('title'); ?><?= $tr('common.profile.publications_of', ['name' => $userName]) ?> - <?= $tr('common.common.app_name') ?><?php $view->endBlock('title'); ?>

<?php $view->startBlock('head_extra'); ?>
  <link rel="stylesheet" href="<?= $view->asset('css/pages/profile.css') ?>">
<?php $view->endBlock('head_extra'); ?>

<?php $view->startBlock('content'); ?>

<?php
ob_start();
$view->include('input', [
    'type'        => 'search',
    'name'        => 'q',
    'placeholder' => $view->t('common.feed.search'),
    'value'       => $searchQuery,
]);
?>
<button type="button"
        class="btn-icon filter-toggle <?= $filter_open ? 'is-active' : '' ?>"
        data-filter-toggle
        aria-label="<?= $tr('common.common.filters') ?>">
  <span>&#9776;</span>
</button>
<?php
$pageActions = ob_get_clean();

$view->include('page-header', [
    'title'   => $view->t('common.profile.publications'),
    'actions' => $pageActions,
]);

$view->include('library-filters', [
    'isArticles'  => $isArticles,
    'basePath'    => $path,
    'bookHref'    => $url('users.profile.books',    ['userId' => $userId]),
    'articleHref' => $url('users.profile.articles', ['userId' => $userId]),
]);
?>

<section class="books-panel"
         data-list="profile"
         data-list-hydrate
         data-list-user="<?= (int) $userId ?>"
         data-list-user-param="<?= $view->e($apiUserParam) ?>"
         data-list-name="<?= $view->e($userName) ?>">

  <header class="books-panel__head">
    <div class="books-panel__title-wrap">
      <div class="book-panel-library__icon">
        <?php if ($isArticles): ?>
          <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <rect x="4" y="4" width="16" height="16" rx="2" stroke="currentColor" stroke-width="1.6" fill="none"/>
            <line x1="8" y1="9"  x2="16" y2="9"  stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            <line x1="8" y1="13" x2="16" y2="13" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
            <line x1="8" y1="17" x2="13" y2="17" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
          </svg>
        <?php else: ?>
          <svg width="24" height="24" viewBox="0 0 25 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <g clip-path="url(#book-panel-library__icon)">
              <path d="M0.00146484 21.1979C0.00146484 22.6736 0.701482 23.428 2.17477 23.428H16.3786C17.8438 23.428 18.5438 22.6736 18.5438 21.1979V2.23005C18.5438 0.754403 17.8438 0 16.3786 0H14.2704C12.7971 0 12.0971 0.754403 12.0971 2.23005V6.57408C11.8611 6.49948 11.5925 6.45802 11.2913 6.45802H6.6842C6.37488 6.45802 6.10627 6.49948 5.87022 6.57408V5.05699C5.87022 3.57305 5.1702 2.82695 3.70504 2.82695H2.17477C0.701482 2.82695 0.00146484 3.57305 0.00146484 5.05699V21.1979ZM1.3608 21.0819V5.15647C1.3608 4.53472 1.67011 4.21139 2.31315 4.21139H3.56666C4.20972 4.21139 4.51088 4.53472 4.51088 5.15647V22.0435H2.31315C1.67011 22.0435 1.3608 21.7202 1.3608 21.0819ZM5.87022 22.0435V8.79585C5.87022 8.16579 6.17952 7.84248 6.82256 7.84248H11.1448C11.7959 7.84248 12.0971 8.16579 12.0971 8.79585V22.0435H5.87022ZM13.4565 22.0435V2.33782C13.4565 1.70777 13.7576 1.38446 14.4007 1.38446H16.2321C16.8833 1.38446 17.1845 1.70777 17.1845 2.33782V21.0819C17.1845 21.7202 16.8833 22.0435 16.2321 22.0435H13.4565ZM6.87954 9.88187C6.87954 10.2052 7.12373 10.4622 7.45747 10.4622H10.518C10.8436 10.4622 11.0878 10.2052 11.0878 9.88187C11.0878 9.56684 10.8436 9.31813 10.518 9.31813H7.45747C7.12373 9.31813 6.87954 9.56684 6.87954 9.88187ZM6.87954 19.9958C6.87954 20.3191 7.12373 20.5762 7.45747 20.5762H10.518C10.8436 20.5762 11.0878 20.3191 11.0878 19.9958C11.0878 19.6809 10.8436 19.4321 10.518 19.4321H7.45747C7.12373 19.4321 6.87954 19.6809 6.87954 19.9958ZM19.4961 21.4797C19.6671 22.9389 20.4241 23.6353 21.8892 23.4363L23.0695 23.2953C24.5346 23.0963 25.137 22.3088 24.9742 20.8331L23.2567 4.78342C23.0939 3.31606 22.3206 2.61139 20.8555 2.81865L19.6751 2.95959C18.2019 3.16684 17.5914 3.9544 17.7624 5.42176L19.4961 21.4797ZM20.8229 21.1979L19.1299 5.36373C19.0647 4.73367 19.3334 4.40207 19.9763 4.31916L20.8718 4.21139C21.5148 4.12021 21.8567 4.42695 21.9217 5.04041L23.6149 20.8829C23.6881 21.5212 23.4195 21.8528 22.7765 21.9357L21.8648 22.0435C21.2299 22.1347 20.8962 21.8363 20.8229 21.1979Z" fill="currentColor"/>
            </g>
            <defs>
              <clipPath id="book-panel-library__icon">
                <rect width="25" height="24" fill="white"/>
              </clipPath>
            </defs>
          </svg>
        <?php endif; ?>
      </div>
      <div>
        <h2 class="books-panel__title"><?= $view->e($userName) ?></h2>
        <p class="books-panel__meta"><span><?= $view->e(count($items ?? [])) ?></span> <?= $tr('common.common.items') ?></p>
      </div>
    </div>

    <?php $view->include('list-sort'); ?>
  </header>

  <?php /* empty-state и сетка рендерятся всегда: filters.js переключает их без перезагрузки */ ?>
    <div class="empty-state" <?= empty($items) ? '' : 'hidden' ?>>
      <p class="empty-state__text">
        <?= $isArticles ? $tr('common.library.no_articles') : $tr('common.library.no_books') ?>
      </p>
    </div>

    <div class="grid-books" <?= empty($items) ? 'hidden' : '' ?>>
      <?php foreach (($items ?? []) as $item): ?>
        <?php
          $year = $item->createdAt ? $item->createdAt->format('Y') : '';

          $itemUrl = $isArticles
            ? '/articles/' . (int)$item->id
            : '/books/' . (int)$item->id;
          $itemUrl = $withLang($itemUrl);

          // Обложка: если у item есть coverUrl/cover — используем; иначе сразу cover--empty
          $coverUrl = $item->coverUrl ?? ($item->cover ?? null);
          $hasCover = !empty($coverUrl);

          // Тип публикации: у статьи — type, у книги — category (BasicModel).
          $metaModel = $isArticles ? ($item->type ?? null) : ($item->category ?? null);
          $metaTitle = is_object($metaModel)
            ? (string) ($metaModel->title ?? $metaModel->name ?? '')
            : (string) ($metaModel ?? '');
        ?>
        <article class="card-base card-book">
          <a class="card-book__link" href="<?= $view->e($itemUrl) ?>">
            <div class="card-book__cover <?= $hasCover ? '' : 'cover--empty' ?>">
              <?php if ($hasCover): ?>
                <img src="<?= $view->e($coverUrl) ?>" alt="" loading="lazy">
              <?php endif; ?>
              <?php /* Черновик статьи: бейдж «Draft», как в card-book.php.
                       Данных о статусе в списке нет — идём по активному
                       фильтру ?p_status=draft (вкладка показывает черновики) */ ?>
              <?php if ($isArticles && strtolower((string) ($q['p_status'] ?? '')) === 'draft'): ?>
                <span class="card-book__status card-book__status--draft"><?= $tr('common.drafts.badge') ?></span>
              <?php endif; ?>
            </div>
            <h3 class="card-book__title"><?= $view->e($item->title) ?></h3>
          </a>
          <p class="card-book__author"><?= $view->e($userName) ?></p>
          <?php if ($metaTitle !== ''): ?>
            <p class="card-book__author card-book__meta"><?= $view->e($metaTitle) ?></p>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>

  <?php if ($page > 1 || $hasNext): ?>
    <nav class="books-panel__pager" aria-label="<?= $tr('common.common.pagination') ?>">
      <?php if ($page > 1): ?>
        <a class="btn btn--secondary"
           href="<?= $view->e($link($page > 2 ? $page - 1 : null)) ?>"><?= $tr('common.common.prev') ?></a>
      <?php endif; ?>
      <?php if ($hasNext): ?>
        <a class="btn btn--secondary"
           href="<?= $view->e($link($page + 1)) ?>"><?= $tr('common.common.next') ?></a>
      <?php endif; ?>
    </nav>
  <?php endif; ?>

</section>

<?php $view->endBlock('content'); ?>

<?php $view->startBlock('scripts'); ?>
<script type="module" src="<?= $view->asset('js/pages/library.js') ?>"></script>
<?php $view->endBlock('scripts'); ?>