<?php $view->extends('auth'); ?>
<?php $tr = static fn(string $k, array $p = []): string => $view->e($view->t($k, $p)); ?>

<?php
$langQuery = isset($_GET['lang']) && is_string($_GET['lang']) && $_GET['lang'] !== ''
    ? $_GET['lang']
    : (method_exists($view, 'locale') ? $view->locale() : null);

$withLang = static function (string $path) use ($langQuery): string {
    if ($langQuery === null || $langQuery === '') return $path;
    // $view->url() already appends ?lang=; never add it twice.
    if (preg_match('/(?:[?&])lang=/', $path)) return rtrim($path, '&');
    return $path . (str_contains($path, '?') ? '&' : '?') . 'lang=' . urlencode($langQuery);
};
?>

<?php $view->startBlock('title'); ?><?= $tr('common.auth.verify_title') ?><?php $view->endBlock('title'); ?>

<?php $view->startBlock('head_extra'); ?>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500&display=swap">
  <link rel="stylesheet" href="<?= $view->asset('css/pages/login.css') ?>">
<?php $view->endBlock('head_extra'); ?>

<?php $view->startBlock('content'); ?>

  <header class="login-card__header">
    <span class="login-card__logo">
      <img src="/assets/img/logo.svg" alt="<?= $tr('common.auth.logo_alt') ?>" width="56" height="56">
    </span>
  </header>

  <div class="login-message login-message--<?= !empty($success) ? 'success' : 'error' ?>"
       data-verify-result
       data-verify-success="<?= !empty($success) ? '1' : '0' ?>">

    <p class="login-message__text"><?= $view->e($message ?? '') ?></p>

    <?php if (!empty($success)): ?>
      <a class="btn btn--primary" href="<?= $view->e($withLang($view->url('login'))) ?>">
        <?= $tr('common.auth.sign_in') ?>
      </a>
    <?php else:
      $path  = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
      $match = [];
      $verifyToken = preg_match('#^/auth/verify/([^/]+)#', $path, $match) === 1
        ? rawurldecode($match[1])
        : '';
    ?>
      <!-- Публичный resend: POST /api/mail/resend (api.resendmail) принимает
           token из ссылки письма, поэтому страница работает и без логина. -->
      <form class="login-message__form"
            data-verify-resend
            method="post"
            action="<?= $view->e($withLang($view->url('api.resendmail'))) ?>">
        <?= $view->csrfField() ?>
        <input type="hidden" name="token" value="<?= $view->e($verifyToken) ?>">

        <button type="submit" class="btn btn--primary" data-verify-retry>
          <?= $tr('common.auth.resend') ?>
        </button>
      </form>
    <?php endif; ?>

    <div class="messages" data-verify-messages hidden></div>

  </div>

<?php $view->endBlock('content'); ?>

<?php $view->startBlock('scripts'); ?>
  <script type="module" src="<?= $view->asset('js/features/auth/verify-result.js') ?>"></script>
<?php $view->endBlock('scripts'); ?>