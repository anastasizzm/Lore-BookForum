/**
 * article-form.js — точка входа страницы создания/редактирования статьи.
 *
 * article/text.js (UMD) должен выполниться раньше формы: форма читает
 * window.LoreArticleText при инициализации.
 */
import '../features/article/text.js';
import '../features/publication/roles-panel.js';
import '../features/article/publish.js';
import '../features/publication/roles.js';
import '../features/article/form.js';
import '../features/publication/details-menu.js';
