<?php
/**
 * list-pagination — общие кнопки Previous/Next для Library, Drafts и Saved.
 *
 * @param string $position  'top' | 'bottom'
 * @param bool   $hasPrev
 * @param bool   $hasNext
 * @param string $prevAttr  data-атрибут кнопки Previous
 * @param string $nextAttr  data-атрибут кнопки Next
 */
$position = $position ?? 'top';
$hasPrev  = (bool) ($hasPrev ?? false);
$hasNext  = (bool) ($hasNext ?? false);
$prevAttr = $prevAttr ?? 'data-list-prev';
$nextAttr = $nextAttr ?? 'data-list-next';
?>
<nav class="list-pagination list-pagination--<?= $view->e($position) ?>"
     aria-label="<?= $view->e($view->t('common.common.pagination')) ?>"
     <?= ($hasPrev || $hasNext) ? '' : 'hidden' ?>>
    <button type="button"
            class="btn btn--secondary list-pagination__prev"
            <?= $prevAttr ?> <?= $hasPrev ? '' : 'hidden' ?>>
        <?= $view->e($view->t('common.common.prev')) ?>
    </button>
    <button type="button"
            class="btn btn--secondary list-pagination__next"
            <?= $nextAttr ?> <?= $hasNext ? '' : 'hidden' ?>>
        <?= $view->e($view->t('common.common.next')) ?>
    </button>
</nav>
