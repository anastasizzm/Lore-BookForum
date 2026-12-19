/**
 * likes.js — shared like-button state.
 *
 * `data-liked` is the source of truth on the server-rendered markup. These
 * helpers apply it to the visual state (class + aria) and are used both by
 * the feed/card handlers and by dynamically created comments/replies.
 */

export function setLikedUI(btn, liked) {
  if (!btn) return;
  btn.classList.toggle('is-liked', !!liked);
  btn.setAttribute('aria-pressed', String(!!liked));
  btn.dataset.liked = liked ? '1' : '0';
}

export function applyLikedState(root) {
  (root || document).querySelectorAll('[data-like-btn]').forEach((btn) => {
    if (btn.dataset.liked === undefined) return;
    setLikedUI(btn, btn.dataset.liked === '1');
  });
}
