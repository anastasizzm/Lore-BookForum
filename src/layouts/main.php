<!DOCTYPE html>
<html lang="<?= $view->e($view->locale()) ?>">
<?php $view->include('head'); ?>

<!-- Аватар-пресеты (эмодзи из настроек) для JS-рендера комментариев -->
<script src="<?= $view->asset('js/core/global/avatar.js') ?>"></script>
<!-- Профили: ник автора и @упоминания -> /users/{id} (используют book.js и card-feed.js) -->
<script src="<?= $view->asset('js/core/global/users.js') ?>"></script>

<body>

  <div class="sidebar-overlay" data-sidebar-overlay></div>

  <button type="button" class="burger" data-burger aria-label="Menu">
    <span></span>
    <span></span>
    <span></span>
  </button>

  <!-- $me — текущий пользователь: сайдбар рисует его аватар вместо иконки -->
  <?php $view->include('sidebar', ['me' => $user ?? null]); ?>

  <!-- Универсальная плашка подтверждения (Log out, удаление поста и т.п.) -->
  <?php $view->include('confirm-modal'); ?>

  <!-- Окно жалобы: открывается кнопками [data-report-open] на постах/профилях/публикациях -->
  <?php $view->include('report-dialog'); ?>

  <?php /* Плавающая «+» (создать статью / книгу). Скрыть на странице: $view->setBlock('hideFab', '1') */ ?>
  <?php $view->include('fab'); ?>

  <main class="content">
    <?php /* Плашка «подтвердите почту» — поверх всех страниц авторизованным без подтверждения */ ?>
    <?php $view->include('verify-banner'); ?>

    <div class="content__inner">

      <?php if (!empty($innerMessages)): ?>
        <div class="messages">
          <?php foreach ($innerMessages as $msg): ?>
            <div class="message message--<?= $view->e($msg->type->value) ?>">
              <?php if (!empty($msg->title)): ?>
                <div class="message__title"><?= $view->e($msg->title) ?></div>
              <?php endif; ?>
              <div class="message__body"><?= $view->e($msg->message) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <?= $view->block('content') ?>
    </div>
  </main>

  <script src="<?= $view->asset('js/core/global/modal.js') ?>"></script>
  <script src="<?= $view->asset('js/core/global/permissions.js') ?>"></script>
  <script type="module" src="<?= $view->asset('js/pages/app.js') ?>"></script>
  <?= $view->block('scripts') ?>
</body>
</html>