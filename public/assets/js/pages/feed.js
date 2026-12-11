/**
 * feed.js — точка входа страницы ленты (/).
 *
 * Порядок важен: карточки постов рисует feed-search.js, а делегированные
 * обработчики лайков/комментариев живут в feed.js и comments.js. Поэтому
 * comments.js инициализируется первым, затем feed.js, затем поиск.
 */
import '../features/social/comments.js';
import '../features/social/feed.js';
import '../features/social/feed-search.js';
