<?php
/**
 * article-reader — оверлей чтения standalone-статьи.
 *
 * Открывается кнопкой «Читать статью» на /articles/{id}
 * (data-article-reader-open, public/assets/js/features/article/reader.js).
 * Для отрывка из книги кнопка вместо оверлея ведёт на /books/{id}
 * (см. article-details.php).
 *
 * @param int    $articleId — id статьи (для ленивой загрузки текста)
 * @param string $title   — заголовок статьи
 * @param string $content — полный текст статьи (многострочный)
 */
$articleId = (int) ($articleId ?? 0);
$title     = (string) ($title   ?? '');
$content   = (string) ($content ?? '');
$tr        = static fn(string $key, array $p = []): string => $view->e($view->t($key, $p));

// Серверный HTML редактора нельзя выводить через $view->e(): теги стали бы
// видимым текстом. Такой контент не рендерим вовсе — article-reader.js
// лениво загрузит его из GET /api/articles/{id}/content и очистит sanitizeHtml().
// (Текущий article-details.php передаёт пустой $content, поведение не меняется.)
$contentTrim  = trim($content);
$contentIsHtml = $contentTrim !== '' && preg_match('/<\/?[a-z][^>]*>/i', $contentTrim) === 1;
$hasServerContent = $contentTrim !== '' && !$contentIsHtml;
?>
<div class="modal article-reader"
     data-article-reader
     data-article-id="<?= $articleId ?>"
     <?= $hasServerContent ? 'data-article-loaded="1"' : '' ?>
     hidden>
  <div class="modal__backdrop" data-article-reader-dismiss></div>

  <div class="modal__dialog article-reader__dialog"
       role="dialog"
       aria-modal="true"
       aria-labelledby="articleReaderTitle">
    <div class="article-reader__head">
      <h2 class="modal__title article-reader__title" id="articleReaderTitle">
        <?= $view->e($title) ?>
      </h2>
      <button type="button"
              class="btn-icon article-reader__close"
              data-article-reader-close
              aria-label="<?= $tr('common.common.close') ?>">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none" aria-hidden="true">
          <path d="M3 3l10 10M13 3L3 13" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        </svg>
      </button>
    </div>

    <div class="article-reader__body article-content" data-article-reader-body>
      <?php if (!$hasServerContent): ?>
        <p class="article-body__loading"><?= $tr('common.common.loading') ?></p>
      <?php else: ?>
        <?php foreach (preg_split('/\R{2,}/u', $contentTrim) as $para): ?>
          <?php if (trim($para) === '') continue; ?>
          <p><?= nl2br($view->e(trim($para))) ?></p>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

    <div class="modal__actions">
      <button type="button" class="btn btn--secondary" data-article-reader-close>
        <?= $tr('common.common.close') ?>
      </button>
    </div>
  </div>
</div>
