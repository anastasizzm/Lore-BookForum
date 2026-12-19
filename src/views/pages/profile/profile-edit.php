<?php $view->extends('main'); ?>
<?php $tr = static fn(string $key, array $p = []): string => $view->e($view->t($key, $p)); ?>

<?php $view->setBlock('selectedTab', 'profile'); ?>

<?php
// Сохраняем локаль во всех ссылках и в action форм — иначе бэк после
// сохранения профиля переключится на Accept-Language и вернёт другую локаль.
$langQuery = isset($_GET['lang']) && is_string($_GET['lang']) && $_GET['lang'] !== ''
    ? $_GET['lang']
    : (method_exists($view, 'locale') ? $view->locale() : null);

$withLang = static function (string $path) use ($langQuery): string {
    if ($langQuery === null || $langQuery === '') return $path;
    // $view->url() already appends ?lang=; never add it twice.
    if (preg_match('/(?:[?&])lang=/', $path)) return rtrim($path, '&');
    return $path . (str_contains($path, '?') ? '&' : '?') . 'lang=' . urlencode($langQuery);
};

/** Скрытое поле формы: гарантирует, что PUT/GET-запрос унесёт lang на бэк. */
$langField = $langQuery !== null && $langQuery !== ''
    ? '<input type="hidden" name="lang" value="' . $view->e($langQuery) . '">'
    : '';
?>

<?php $view->startBlock('title'); ?><?= $tr('common.profile.edit') ?> - <?= $tr('common.common.app_name') ?><?php $view->endBlock('title'); ?>

<?php $view->startBlock('head_extra'); ?>
  <link rel="stylesheet" href="<?= $view->asset('css/pages/profile.css') ?>">
  <script type="module" src="<?= $view->asset('js/pages/profile-edit.js') ?>"></script>
<?php $view->endBlock('head_extra'); ?>

<?php $view->startBlock('content'); ?>

<?php
$form   = $form   ?? [];
$errors = $errors ?? [];

// Defence-in-depth: страница уже закрыта политикой profile_owner (403 на
// роуте), но на уровне вьюхи тоже проверяем владельца — чужой профиль
// не редактируем даже если как-то дотянуться до рендера.
$editUserId  = (int) ($userData->id ?? 0);
$currentUid  = (int) ($user->id ?? 0);
$isOwnerEdit = $editUserId !== 0 && $editUserId === $currentUid;
$canEdit     = $isOwnerEdit || (bool) ($user->isAdmin ?? false);
?>
<?php if (!$canEdit): ?>
  <div class="login-message" role="alert">
    <div class="login-message__status">403</div>
    <p class="login-message__text"><?= $tr('common.profile.no_edit') ?></p>
    <a class="btn btn--primary" href="<?= $view->e($withLang('/users/' . $editUserId)) ?>"><?= $tr('common.profile.back_to') ?></a>
  </div>
<?php else: ?>

<?php

$val = function (string $key, string $default = '') use ($form, $userData) {
    if (array_key_exists($key, $form) && $form[$key] !== null && $form[$key] !== '') {
        return (string)$form[$key];
    }
    return (string)($userData->$key ?? $default);
};

$currentAvatar = $val('avatar', 'default');

$avatarOptions = ['default' => null]
    + require __DIR__ . '/../../../partials/avatar-presets.php';

$initials = mb_strtoupper(
    mb_substr($userData->name    ?? '', 0, 1) .
    mb_substr($userData->surname ?? '', 0, 1)
);
if ($initials === '') {
    $initials = mb_strtoupper(mb_substr($userData->username ?? '', 0, 1));
}
?>

<?php $view->include('page-header', [
    'title'    => $view->t('common.profile.edit'),
    'subtitle' => $view->t('common.profile.edit_subtitle'),
]); ?>

<div class="profile-edit-grid">

  <!-- ============================================================
       FORM 1: Profile (avatar, name, surname, bio)
       ============================================================ -->
  <section class="profile-edit card-base">

    <form action="<?= $view->e($withLang($view->url('users.profile.edit', ['userId' => (int)$userData->id]))) ?>"
          method="POST"
          id="profileEditForm"
          data-profile-form
          data-endpoint="<?= $view->e($withLang('/api/users/' . (int)$userData->id . '/profile/edit')) ?>"
          novalidate>
      <?= $view->csrfField() ?>
      <?= $langField ?>
      <input type="hidden" name="_method" value="PUT">

      <h2 class="profile-edit__section-title"><?= $tr('common.profile.section_profile') ?></h2>

      <h3 class="profile-edit__section-subtitle"><?= $tr('common.profile.avatar') ?></h3>

      <div class="avatar-picker" role="radiogroup" aria-label="<?= $tr('common.profile.avatar_aria') ?>">
        <?php foreach ($avatarOptions as $id => $preset): ?>
          <label class="avatar-picker__option" data-avatar="<?= $view->e($id) ?>">
            <input type="radio"
                   name="avatar"
                   value="<?= $view->e($id) ?>"
                   <?= $currentAvatar === $id ? 'checked' : '' ?>
                   class="avatar-picker__radio">
            <span class="avatar-picker__visual">
              <?php if ($preset === null): ?>
                <span class="avatar-picker__initials"><?= $view->e($initials) ?></span>
              <?php else: ?>
                <span class="avatar-picker__emoji"><?= $view->e($preset['icon']) ?></span>
              <?php endif; ?>
            </span>
          </label>
        <?php endforeach; ?>
      </div>
      <p class="form-field__error" data-error-for="avatar">
        <?php if (!empty($errors['avatar'])): ?>
          <span class="field-error-icon" title="<?= $view->e($errors['avatar'][0]) ?>">!</span>
        <?php endif; ?>
      </p>

      <div class="form-row--two-cols">

        <div class="form-field">
          <label for="profileName"><?= $tr('common.profile.name') ?></label>
          <input class="form-field__input"
                 type="text"
                 id="profileName"
                 name="name"
                 value="<?= $view->e($val('name')) ?>"
                 autocomplete="given-name"
                 maxlength="64"
                 required>
          <p class="form-field__error" data-error-for="name">
            <?php if (!empty($errors['name'])): ?>
              <span class="field-error-icon" title="<?= $view->e($errors['name'][0]) ?>">!</span>
            <?php endif; ?>
          </p>
        </div>

        <div class="form-field">
          <label for="profileSurname"><?= $tr('common.profile.surname') ?></label>
          <input class="form-field__input"
                 type="text"
                 id="profileSurname"
                 name="surname"
                 value="<?= $view->e($val('surname')) ?>"
                 autocomplete="family-name"
                 maxlength="64"
                 required>
          <p class="form-field__error" data-error-for="surname">
            <?php if (!empty($errors['surname'])): ?>
              <span class="field-error-icon" title="<?= $view->e($errors['surname'][0]) ?>">!</span>
            <?php endif; ?>
          </p>
        </div>

      </div>

      <div class="form-field">
        <label for="profileBio"><?= $tr('common.profile.bio') ?></label>
        <textarea class="form-field__input form-field__input--textarea"
                  id="profileBio"
                  name="bio"
                  rows="6"
                  maxlength="500"
                  placeholder="<?= $tr('common.profile.bio_placeholder') ?>"><?= $view->e($val('bio')) ?></textarea>
        <p class="form-field__error" data-error-for="bio"></p>
      </div>

      <div class="profile-edit__actions">
        <a class="btn btn--secondary" href="<?= $view->e($withLang('/users/' . (int)$userData->id)) ?>"><?= $tr('common.common.cancel') ?></a>
        <button class="btn btn--primary" type="submit"><?= $tr('common.profile.save_changes') ?></button>
      </div>
    </form>

  </section>

  <!-- ============================================================
       FORM 2: Account credentials (username, email)
       ============================================================ -->
  <section class="profile-edit card-base">

    <form action="<?= $view->e($withLang('/users/' . (int)$userData->id . '/credits/edit')) ?>"
          method="POST"
          id="profileAccountForm"
          data-profile-form
          data-endpoint="<?= $view->e($withLang('/api/users/' . (int)$userData->id . '/credits/edit')) ?>"
          novalidate>
      <?= $view->csrfField() ?>
      <?= $langField ?>
      <input type="hidden" name="_method" value="PUT">

      <h2 class="profile-edit__section-title"><?= $tr('common.profile.account_title') ?></h2>

      <div class="form-field">
        <label for="profileUsername"><?= $tr('common.profile.username') ?></label>
        <input class="form-field__input"
               type="text"
               id="profileUsername"
               name="username"
               value="<?= $view->e($val('username')) ?>"
               autocomplete="username"
               minlength="3"
               maxlength="30"
               required>
        <p class="form-field__error" data-error-for="username">
          <?php if (!empty($errors['username'])): ?>
            <span class="field-error-icon" title="<?= $view->e($errors['username'][0]) ?>">!</span>
          <?php endif; ?>
        </p>
      </div>

      <div class="form-field">
        <label for="profileEmail"><?= $tr('common.profile.email') ?></label>
        <input class="form-field__input"
               type="email"
               id="profileEmail"
               name="email"
               value="<?= $view->e($val('email')) ?>"
               autocomplete="email"
               maxlength="255"
               required>
        <p class="form-field__error" data-error-for="email">
          <?php if (!empty($errors['email'])): ?>
            <span class="field-error-icon" title="<?= $view->e($errors['email'][0]) ?>">!</span>
          <?php endif; ?>
        </p>
      </div>

      <div class="profile-edit__actions">
        <a class="btn btn--secondary" href="<?= $view->e($withLang('/users/' . (int)$userData->id)) ?>"><?= $tr('common.common.cancel') ?></a>
        <button class="btn btn--primary" type="submit"><?= $tr('common.profile.save_changes') ?></button>
      </div>
    </form>

  </section>

</div>

<?php endif; /* $canEdit — 403 для не-владельца */ ?>

<?php $view->endBlock('content'); ?>