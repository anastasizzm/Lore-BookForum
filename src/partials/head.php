<head>
  <?php /* Словарь JS-локализации + локаль: window.LORE_I18N / window.LORE_LOCALE.
           Должен идти ПЕРВЫМ — до i18n.js и до всех скриптов, которые зовут LoreI18n.t() */ ?>
  <?php $view->include('i18n'); ?>

  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $view->block('title') ?></title>
  <?php
  // Описание страницы: вьюха может задать блок description (уже
  // экранированный через $view->e()), иначе берём общее описание сайта.
  $metaDescription = trim($view->block('description'));
  ?>
  <meta name="description" content="<?= $metaDescription !== '' ? $metaDescription : $view->e($view->t('common.seo.description')) ?>">
  <link rel="icon" type="image/svg+xml" href="<?= $view->asset('img/logo.svg') ?>">

  <?php /* JS-хелперы, которые нужны везде и всегда:
           - i18n.js      -> window.LoreI18n  (читает LORE_I18N выше)
           - messages.js  -> window.Messages  (плашки + describe/readError/fromPayload)
           - csrf.js      -> window.LoreCsrf  (токен из cookie, источник правды)
         Ставим до CSS-ов и до head_extra: остальные скрипты (app.js, comments.js,
         card-feed.js, login.js и т.д.) подключаются позже и уже видят их. */ ?>
  <script src="<?= $view->asset('js/core/global/i18n.js') ?>"></script>
  <script src="<?= $view->asset('js/core/global/messages.js') ?>"></script>
  <script src="<?= $view->asset('js/core/global/csrf.js') ?>"></script>
  <!-- API 401 -> login, with the current page preserved in ?redirect=. -->
  <script src="<?= $view->asset('js/core/global/auth-redirect.js') ?>"></script>
  <!-- rules.js -> window.LoreRules: Common Rules бэка (/api/publications/rules,
       /api/posts/rules, /api/system/rules). Нужен везде:
       permissions.js — надстройка над window.LoreRules (кнопки Edit / Delete /
       Publish на страницах публикаций и формах, data-requires), а sidebar
       гейтит по правилам кнопку «Админ-панель» (data-requires="admin.panel"). -->
  <script src="<?= $view->asset('js/core/global/rules.js') ?>"></script>
  <!-- rights-guard.js -> временная JS-страховка, пока бэк не отдаёт 403:
       при create:false в /api/posts/rules форма комментария/ответа физически
       не отправляется (снимает action/method, глушит submit/Enter в capture-фазе)
       и показывает тост «Нет прав». Модуль, потому что использует core/i18n.
       Держим ПОСЛЕ rules.js: он использует window.LoreRules. -->
  <script type="module" src="<?= $view->asset('js/features/auth/rights-guard.js') ?>"></script>

  <link rel="stylesheet" href="<?= $view->asset('css/base/variable.css') ?>">
  <link rel="stylesheet" href="<?= $view->asset('css/base/base.css') ?>">
  <link rel="stylesheet" href="<?= $view->asset('css/layout/layout.css') ?>">
  <link rel="stylesheet" href="<?= $view->asset('css/components/index.css') ?>">
  <link rel="stylesheet" href="<?= $view->asset('css/components/modal.css') ?>">
  <link rel="stylesheet" href="<?= $view->asset('css/components/fab.css') ?>">
  <link rel="stylesheet" href="<?= $view->asset('css/components/verify-banner.css') ?>">
  <link rel="stylesheet" href="<?= $view->asset('css/components/report.css') ?>">

  <?= $view->block('head_extra') ?>
</head>