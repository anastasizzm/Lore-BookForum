<?php
/**
 * report-dialog — общее окно жалобы. Подключается один раз в main layout.
 *
 * Открывается кнопками [data-report-open] с data-report-type (user|post|publication)
 * и data-report-id. Логика — public/assets/js/features/report/report.js.
 */
$reportReasons = [
    'user' => ['spam', 'harassment', 'impersonation', 'other'],
    'post' => ['spam', 'harassment', 'hate', 'explicit', 'misinformation', 'other'],
    'publication' => ['spam', 'copyright', 'inappropriate', 'misleading', 'other'],
];
$tr = static fn(string $key, array $p = []): string => $view->e($view->t($key, $p));
?>
<div class="modal report-modal" data-report-modal hidden>
  <div class="modal__backdrop" data-report-dismiss></div>
  <div class="modal__dialog report-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="reportModalTitle">
    <h2 class="modal__title" id="reportModalTitle"><?= $tr('common.js.report_title') ?></h2>
    <p class="report-modal__target" data-report-target hidden></p>

    <form data-report-form novalidate>
      <?php foreach ($reportReasons as $type => $reasons): ?>
        <fieldset class="report-modal__reasons" data-report-reasons="<?= $view->e($type) ?>" hidden>
          <legend class="report-modal__legend"><?= $tr('common.js.report_reason') ?></legend>
          <?php foreach ($reasons as $code): ?>
            <label class="report-modal__reason">
              <input type="radio" name="reportReason" value="<?= $view->e($code) ?>"
                     data-report-other="<?= $code === 'other' ? '1' : '0' ?>">
              <span><?= $tr('common.reports.reason.' . $code) ?></span>
            </label>
          <?php endforeach; ?>
        </fieldset>
      <?php endforeach; ?>

      <label class="report-modal__message" data-report-message-wrap hidden>
        <span class="report-modal__legend"><?= $tr('common.js.report_message') ?></span>
        <textarea class="form-field__input form-field__input--textarea"
                  data-report-message maxlength="1000" rows="4"
                  placeholder="<?= $tr('common.js.report_message_ph') ?>"></textarea>
      </label>

      <p class="report-modal__error" data-report-error role="alert"></p>

      <div class="modal__actions">
        <button type="button" class="btn btn--secondary" data-report-cancel><?= $tr('common.cancel') ?></button>
        <button type="submit" class="btn btn--danger" data-report-submit disabled><?= $tr('common.js.report_submit') ?></button>
      </div>
    </form>
  </div>
</div>
