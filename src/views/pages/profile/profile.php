<?php $view->extends('main'); ?>
<?php $tr = static fn(string $key, array $p = []): string => $view->e($view->t($key, $p)); ?>

<?php
$view->setBlock('selectedTab', 'profile');

// Сохраняем текущую локаль во всех ссылках — бэк читает язык из ?lang=,
// иначе переход на другую страницу переключит его на Accept-Language.
$langQuery = isset($_GET['lang']) && is_string($_GET['lang']) && $_GET['lang'] !== ''
    ? $_GET['lang']
    : (method_exists($view, 'locale') ? $view->locale() : null);

/** Обёртка над $view->url(): язык уже добавляет RouteUrlGenerator. */
$url = static function (string $name, array $params = []) use ($view): string {
    return rtrim($view->url($name, $params), '&');
};

/** Для произвольного пути — добавляем язык, только если его ещё нет. */
$withLang = static function (string $path) use ($langQuery): string {
    if ($langQuery === null || $langQuery === '') return $path;
    if (preg_match('/(?:[?&])lang=/', $path)) return rtrim($path, '&');
    return $path . (str_contains($path, '?') ? '&' : '?') . 'lang=' . urlencode($langQuery);
};

$displayName = trim(($userData->name ?? '') . ' ' . ($userData->surname ?? ''));
if ($displayName === '') $displayName = $userData->username;

$initials = mb_strtoupper(
    mb_substr($userData->name    ?? '', 0, 1) .
    mb_substr($userData->surname ?? '', 0, 1)
);
if ($initials === '') {
    $initials = mb_strtoupper(mb_substr($userData->username ?? '', 0, 1));
}

// Ключ аватара из БД ('cat', 'fox', 'default'...). Как его показать — решает partial avatar.php.
$avatarKey = (string) ($userData->avatar ?? '');

$isOwner = (int) ($user->id ?? 0) === (int) ($userData->id ?? 0);

// Кнопка Edit: владелец профиля ИЛИ админ (админ редактирует любые профили —
// ту же проверку делает политика profile_owner: context->isAdmin || owner;
// обычный пользователь, как и раньше, видит кнопку только у себя)
$canEdit = $isOwner || (bool) ($user->isAdmin ?? false);

// CSRF-токен для форм комментариев в карточках постов (карточки рендерит
// profile.js в JS — поле _token заполняется из data-posts-csrf)
$csrfToken = '';
if (preg_match('/value="([^"]*)"/', $view->csrfField(), $m)) {
    $csrfToken = html_entity_decode($m[1], ENT_QUOTES);
}

// Текущий пользователь — для карточек постов (те же data-cu-*, что в card-feed.php:
// их читает card-feed.js для оптимистичной вставки своих комментариев)
$cuInitials = mb_strtoupper(
    mb_substr($user?->name    ?? '', 0, 1) . mb_substr($user?->surname ?? '', 0, 1)
);
if ($cuInitials === '') {
    $cuInitials = mb_strtoupper(mb_substr($user?->username ?? '', 0, 1));
}
?>

<?php $view->startBlock('title'); ?><?= $tr('common.profile.tab_title', ['name' => $displayName]) ?><?php $view->endBlock('title'); ?>

<?php $view->startBlock('head_extra'); ?>
  <link rel="stylesheet" href="/assets/css/pages/profile.css">
  <!-- Профиль: карточки постов (comments.js + card-feed.js) и сайдбар
       публикаций (features/profile/page.js). Порядок — в pages/profile.js. -->
  <script type="module" src="<?= $view->asset('js/pages/profile.js') ?>"></script>
<?php $view->endBlock('head_extra'); ?>

<?php $view->startBlock('content'); ?>

<div class="profile-layout">

  <div class="profile-layout__main">

    <header class="profile-header card-base">
      <div class="profile-header__avatar">
        <?php $view->include('avatar', [
            'size'     => 'lg',
            'initials' => $initials,
            'icon'     => $avatarKey,
        ]); ?>
      </div>

      <div class="profile-header__info">
        <h1 class="profile-header__name"><?= $view->e($displayName) ?></h1>
        <p class="profile-header__username">@<?= $view->e($userData->username ?? '') ?></p>
      </div>

      <?php if (!$isOwner && $user): ?>
        <button type="button" class="btn-icon profile-header__report"
                data-report-open
                data-report-type="user"
                data-report-id="<?= (int) ($userData->id ?? 0) ?>"
                data-report-label="<?= $view->e($displayName) ?>"
                aria-label="<?= $tr('common.js.report') ?>"
                title="<?= $tr('common.js.report') ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
            <path d="M5 21V4.5C8.5 2.5 11.5 6.5 19 4.5V14.5C11.5 16.5 8.5 12.5 5 14.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M5 21v-6.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
          </svg>
        </button>
      <?php endif; ?>

      <?php if ($canEdit): ?>
        <!-- Роут users.profile.edit (с develop: /users/{userId}/edit);
             $url — обёртка, добавляющая ?lang= к ссылке -->
        <a class="btn-icon profile-header__edit"
           href="<?= $view->e($url('users.profile.edit', ['userId' => (int)$userData->id])) ?>"
           aria-label="<?= $tr('common.profile.edit') ?>"
           title="<?= $tr('common.profile.edit') ?>">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M4 20h4l10-10-4-4L4 16v4z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M13.5 6.5l4 4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
          </svg>
        </a>
      <?php endif; ?>
    </header>

    <!-- Посты — карточки ТАКИЕ ЖЕ, как в ленте (разметка card-feed.php):
         пост = корневой комментарий, под ним плоский список комментариев
         (без вложенности, как на book/article details). Грузит profile.js
         из GET /api/posts?creator={userId}&include=creator%2Bpublication -->
    <section class="profile-posts">
      <!-- Заголовок локализован; «пока нет постов» показывает сам profile.js
           (emptyText('No posts yet.')) — их статический <p> не нужен -->
      <h2 class="profile-posts__title"><?= $tr('common.profile.posts') ?></h2>
      <div class="profile-posts__list"
           data-posts
           data-posts-user-id="<?= (int)($userData->id ?? 0) ?>"
           data-posts-author-username="<?= $view->e($userData->username ?? '') ?>"
           data-posts-cu-id="<?= (int)($user?->id ?? 0) ?>"
           data-posts-cu-name="<?= $view->e($user?->username ?? '') ?>"
           data-posts-cu-initials="<?= $view->e($cuInitials) ?>"
           data-posts-cu-avatar="<?= $view->e($user?->avatar ?? '') ?>"
           data-posts-csrf="<?= $view->e($csrfToken) ?>">
        <p class="profile-sidebar-box__text profile-sidebar-box__text--muted">
          Loading...
        </p>
      </div>
    </section>

    <!-- Шаблоны комментариев — ТЕ ЖЕ, что в ленте (клонирует comments.js:
         без #comment-card-template его commentNode возвращает null) -->
<template id="comment-card-template">
  <div class="comment-card">
    <div class="comment-card__inner">
      <div class="avatar avatar--sm"></div>
      <div class="comment-card__content">
        <!-- Текст слева, «три точки» справа (на месте бывшего сердечка) -->
        <div class="comment-card__main">
          <div class="comment-card__head">
            <div class="comment-card__author" data-c-author></div>
            <div class="comment-card__text" data-c-text></div>
          </div>

          <!-- Меню «три точки»: только удаление автором. Жалоб в UI нет
               (B-10); видимость пунктов гонит comments.js. -->
          <?php $view->include('comment-menu', ['variant' => 'comment']); ?>
        </div>

        <!-- Под текстом: сердечко + Reply слева, дата справа
             (на одном уровне, под «тремя точками») -->
        <div class="comment-card__footer">
          <div class="comment-card__meta">
            <!-- Лайк комментария: общий обработчик card-feed.js (POST/DELETE /api/posts/{id}/like) -->
            <button type="button" class="btn-icon-small btn-like comment-card__like"
                    data-like-btn
                    data-like-id=""
                    data-liked="0"
                    aria-pressed="false" aria-label="<?= $tr('common.comments.like') ?>">
              <svg width="16" height="15" viewBox="0 0 22 20" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                <path d="M11 18.5C11 18.5 1 12.5 1 6.2C1 3.3 3.3 1 6.1 1C8.2 1 10 2.2 11 4C12.2 2.2 13.8 1 15.9 1C18.7 1 21 3.3 21 6.2C21 12.5 11 18.5 11 18.5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <span data-like-count>0</span>
            </button>
            <button type="button" class="comment-card__reply" data-reply-toggle
                    aria-expanded="false" aria-label="<?= $tr('common.comments.reply') ?>"><?= $tr('common.comments.reply') ?></button>
          </div>
          <span class="comment-card__date" data-c-date></span>
        </div>

        <!-- Ещё ниже: «View N more replies» / «Show less» (comments.js) -->
        <button type="button" class="comment-card__more" data-replies-toggle hidden></button>

        <form class="comment-reply-form" data-reply-form hidden>
          <input type="text" class="comment-reply-form__input" placeholder="<?= $tr('common.comments.reply_placeholder') ?>" maxlength="2000" autocomplete="off">
          <button type="submit" class="comment-reply-form__submit" disabled aria-label="<?= $tr('common.comments.reply_send') ?>">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
              <path d="M5 12.5L9.5 17L19 7.5" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </button>
          <p class="form-field__error" data-reply-error role="alert" hidden
             style="color: red; margin-top: 8px; font-size: 14px; width: 100%;"></p>
        </form>

        <!-- Ответы: скрыты до нажатия «View N more replies» -->
        <div class="comment-replies" data-replies hidden></div>
      </div>
    </div>
  </div>
</template>

<template id="reply-template">
  <div class="comment-reply">
    <div class="avatar avatar--sm"></div>
    <div class="comment-reply__content">
      <!-- Текст слева, «три точки» справа (на месте бывшего сердечка) -->
      <div class="comment-reply__row">
        <div class="comment-reply__body">
          <div class="comment-reply__author"></div>
          <div class="comment-reply__text"></div>
        </div>
        <!-- Меню ответа «три точки»: только удаление автором. Жалоб в UI
             нет (B-10); видимость пунктов гонит comments.js. -->
        <?php $view->include('comment-menu', ['variant' => 'reply']); ?>
      </div>
      <!-- Под текстом: сердечко + Reply слева, дата справа (под «тремя точками») -->
      <div class="comment-card__footer comment-reply__footer">
        <div class="comment-card__meta">
          <!-- Лайк ответа — как у комментария -->
          <button type="button" class="btn-icon-small btn-like comment-reply__like"
                  data-like-btn
                  data-like-id=""
                  data-liked="0"
                  aria-pressed="false" aria-label="<?= $tr('common.comments.like') ?>">
            <svg width="16" height="15" viewBox="0 0 22 20" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
              <path d="M11 18.5C11 18.5 1 12.5 1 6.2C1 3.3 3.3 1 6.1 1C8.2 1 10 2.2 11 4C12.2 2.2 13.8 1 15.9 1C18.7 1 21 3.3 21 6.2C21 12.5 11 18.5 11 18.5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span data-like-count>0</span>
          </button>
          <!-- Ответ на ответ идёт в тот же плоский список (без вложенности) -->
          <button type="button" class="comment-card__reply" data-reply-toggle
                  aria-expanded="false" aria-label="<?= $tr('common.comments.reply') ?>"><?= $tr('common.comments.reply') ?></button>
        </div>
        <span class="comment-card__date" data-reply-date></span>
      </div>
    </div>
  </div>
</template>

  </div>

  <aside class="profile-layout__sidebar">

    <section class="card-base profile-sidebar-box">
      <h2 class="profile-sidebar-box__title"><?= $tr('common.profile.bio') ?></h2>
      <?php if (!empty($userData->bio)): ?>
        <p class="profile-sidebar-box__text"><?= nl2br($view->e($userData->bio)) ?></p>
      <?php else: ?>
        <p class="profile-sidebar-box__text profile-sidebar-box__text--muted">
          <?= $tr('common.profile.no_bio') ?>
        </p>
      <?php endif; ?>
    </section>

    <section class="card-base profile-sidebar-box">
      <h2 class="profile-sidebar-box__title"><?= $tr('common.profile.publications') ?></h2>
      <div class="profile-publications"
           data-publications
           data-publications-user-id="<?= (int)$userData->id ?>"
           data-publications-limit="5"
           data-publications-more-url="<?= $view->e($url('users.profile.books', ['userId' => (int) $userData->id])) ?>">
        <p class="profile-sidebar-box__text profile-sidebar-box__text--muted">
          <?= $tr('common.common.loading') ?>
        </p>
      </div>
    </section>

  </aside>

</div>

<?php $view->endBlock('content'); ?>