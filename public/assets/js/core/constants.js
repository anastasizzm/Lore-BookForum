/**
 * constants.js — эндпоинты, лимиты и размеры страниц в одном месте.
 *
 * Значения-лимиты дублируют серверные (config/settings.php,
 * PublicationFormValidator, PostFormValidator). Если сервер начнёт отдавать
 * window.LORE_CONFIG, этот модуль подхватит его с теми же fallback-ами.
 */

var CONFIG = (typeof window !== 'undefined' && window.LORE_CONFIG) || {};

function pick(obj, key, fallback) {
  return obj && obj[key] !== undefined ? obj[key] : fallback;
}

export var LIMITS = {
  title: pick(CONFIG, 'titleMax', 200),                 // UI maxlength, сервер 255
  description: pick(CONFIG, 'descriptionMax', 4000),    // PublicationFormValidator::DESCR_MAX_LEN
  authorNotes: pick(CONFIG, 'notesMax', 2000),          // PublicationFormValidator::NOTES_MAX_LEN
  comment: pick(CONFIG, 'commentMax', 2000),            // PostFormValidator
  coverBytes: pick(CONFIG, 'coverMaxBytes', 5 * 1024 * 1024),
  bookBytes: pick(CONFIG, 'bookMaxBytes', 100 * 1024 * 1024),
  people: pick(CONFIG, 'peopleMax', 30),
  excerptPages: 30
};

export var PAGE_SIZE = pick(CONFIG, 'pageSize', 25);
export var MAX_PAGE_SIZE = pick(CONFIG, 'maxPageSize', 50);
export var REPLY_PAGE_SIZE = 50;

export var API = {
  posts: '/api/posts',
  post: function (id) { return '/api/posts/' + id; },
  postLike: function (id) { return '/api/posts/' + id + '/like'; },

  books: '/api/books',
  book: function (id) { return '/api/books/' + id; },
  bookContents: function (id) { return '/api/books/' + id + '/contents'; },
  bookContent: function (id, contentId) { return '/api/books/' + id + '/contents/' + contentId; },
  bookProgress: function (id) { return '/api/books/' + id + '/progress'; },
  bookProgressFinish: function (id) { return '/api/books/' + id + '/progress/finish'; },
  bookPublish: function (id) { return '/api/books/' + id + '/publish'; },
  bookRate: function (id) { return '/api/books/' + id + '/rate'; },
  bookSave: function (id) { return '/api/books/' + id + '/save'; },
  bookAuthors: function (id) { return '/api/books/' + id + '/authors'; },

  articles: '/api/articles',
  article: function (id) { return '/api/articles/' + id; },
  articleContent: function (id) { return '/api/articles/' + id + '/content'; },
  articlePublish: function (id) { return '/api/articles/' + id + '/publish'; },
  articleRate: function (id) { return '/api/articles/' + id + '/rate'; },
  articleSave: function (id) { return '/api/articles/' + id + '/save'; },
  articleAuthors: function (id) { return '/api/articles/' + id + '/authors'; },

  files: {
    upload: '/api/files/upload',
    file: function (id) { return '/api/files/' + id; },
    preview: function (id) { return '/api/files/' + encodeURIComponent(id) + '/preview'; },
    download: function (id) { return '/api/files/' + id + '/download'; }
  },

  additional: {
    genres: '/api/additional/genres',
    types: '/api/additional/types',
    categories: '/api/additional/categories',
    languages: '/api/additional/languages',
    languagesFallback: '/api/additional/languages/fallback',
    roles: '/api/additional/roles'
  },

  rules: {
    publications: '/api/publications/rules',
    posts: '/api/posts/rules',
    system: '/api/system/rules'
  },

  publications: {
    roles: function (id) { return '/api/publications/' + id + '/roles'; },
    role: function (id, roleId) { return '/api/publications/' + id + '/roles/' + roleId; },
    users: function (id) { return '/api/publications/' + id + '/users'; },
    user: function (id, userId) { return '/api/publications/' + id + '/users/' + userId; }
  },

  users: '/api/users',
  user: function (id) { return '/api/users/' + id; }
};
