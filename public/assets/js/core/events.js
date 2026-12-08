/**
 * events.js — имена событий, которыми фичи общаются между собой.
 * Строки оставлены прежними, чтобы не ломать существующих слушателей.
 */

export var Events = Object.freeze({
  saveChanged: 'save:changed',
  bookSaveChanged: 'book:save-changed',
  articleSaveChanged: 'article:save-changed',
  commentCreated: 'comment:created',
  draftPublished: 'draft:published',
  draftDeleted: 'draft:deleted',
  bookFormLeave: 'bookform:leave',
  permissionsApplied: 'permissions:applied'
});

export function emit(target, name, detail) {
  if (!target) return;
  target.dispatchEvent(new CustomEvent(name, { bubbles: true, detail: detail || {} }));
}
