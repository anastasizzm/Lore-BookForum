/**
 * Fetch-слой справочника названий ролей: /api/additional/roles.
 */
import { httpRequest } from '../../core/http.js';
import { currentLang, normalizeColor } from '../../core/utils.js';
import { parseFieldErrors } from '../roles/field-errors.js';
import { listFrom, unwrapItem } from '../../core/payload.js';
import { takeBootstrap } from '../../core/bootstrap.js';

export var allRolesApi = (function () {
  var BASE = '/api/additional/roles';
  var status = 'unknown';

  function table() { return document.querySelector('[data-allroles-table]'); }
  function setStatus(next) {
    if (status === next) return;
    status = next;
    var el = table();
    if (el) el.setAttribute('data-allroles-api', next);
  }

  function request(method, path, body) {
    return httpRequest(method, BASE + (path || ''), body);
  }

  function classify(r) {
    if (r.networkError) return 'mock';
    var looksHtml = /^\s*</.test(r.raw || '');
    if (r.ok) return looksHtml ? 'mock' : 'ok';
    if (looksHtml || !r.isJson) return 'mock';
    if (r.status === 404 || r.status === 405) return 'mock';
    if (r.status === 403) return 'forbidden';
    return 'error';
  }

  function serverMessage(r) {
    var e = r && r.data && r.data.error;
    if (e && e.details && typeof e.details === 'object') {
      var k = Object.keys(e.details)[0];
      if (k && e.details[k] && e.details[k][0]) return String(e.details[k][0]);
    }
    return (e && e.message) ? String(e.message) : '';
  }

  var warnedVisibility = false;

  /** visibility роли: строка (public/private) или булев флаг; бывает и во вложенном role */
  function visibilityOf(raw) {
    var nodes = [raw, raw.role, raw.item];
    for (var i = 0; i < nodes.length; i++) {
      var o = nodes[i];
      if (!o || typeof o !== 'object') continue;
      var v = o.visibility != null ? o.visibility
            : o.status != null ? o.status
            : o.access != null ? o.access
            : o.scope != null ? o.scope : null;
      if (typeof v === 'string' && v) {
        v = v.toLowerCase();
        if (v.indexOf('priv') !== -1 || v === 'hidden') return 'private';
        if (v.indexOf('pub') !== -1) return 'public';
        return v;
      }
      var pub = o.isPublic != null ? o.isPublic : o.is_public != null ? o.is_public : o.public;
      var priv = o.isPrivate != null ? o.isPrivate : o.is_private != null ? o.is_private : o.private;
      // булево может прийти строкой/числом ("t", "f", 1, 0, "true")
      var asBool = function (x) {
        if (x === true || x === 1 || x === '1' || x === 't' || x === 'true') return true;
        if (x === false || x === 0 || x === '0' || x === 'f' || x === 'false') return false;
        return null;
      };
      var pb = asBool(pub), rb = asBool(priv);
      if (pb !== null) return pb ? 'public' : 'private';
      if (rb !== null) return rb ? 'private' : 'public';
    }
    if (!warnedVisibility) {
      warnedVisibility = true;
      console.warn('[admin] all-roles: no visibility field in role item, keys:', Object.keys(raw), raw);
    }
    return '';
  }

  function translationsOf(raw) {
    var out = {};
    var source = raw && raw.translations;
    if (!source) return out;
    if (Array.isArray(source)) {
      source.forEach(function (row) {
        if (!row || typeof row !== 'object') return;
        var code = String(row.langCode || row.lang_code || row.lang || '').toLowerCase();
        var title = row.title || row.name || '';
        if (code && title) out[code] = title;
      });
      return out;
    }
    if (typeof source === 'object') {
      Object.keys(source).forEach(function (code) {
        if (source[code] != null) out[String(code).toLowerCase()] = String(source[code]);
      });
    }
    return out;
  }

  function normalize(raw) {
    raw = unwrapItem(raw);
    if (!raw || typeof raw !== 'object') return null;
    var id = Number(raw.id);
    if (!id && id !== 0) return null;

    var translations = translationsOf(raw);
    var title = raw.title || raw.name || '';

    if (!title) {
      var lang = currentLang().slice(0, 2).toLowerCase();
      var langKey = Object.keys(translations).find(function (code) {
        return String(code).slice(0, 2).toLowerCase() === lang;
      });
      title = langKey ? translations[langKey] : (Object.keys(translations).length ? translations[Object.keys(translations)[0]] : '');
    }

    var p = raw.permissions || {};
    var systemPermissions = raw.systemPermissions || p.system || p.systemPermissions || {};
    var postPermissions = raw.postPermissions || p.posts || p.postPermissions || {};
    var pubPermissions = raw.pubPermissions || p.pubs || p.publications || p.pubPermissions || {};
    var visibility = visibilityOf(raw);

    return {
      id: id,
      title: String(title || ''),
      visibility: visibility,
      isPublic: raw.isPublic != null ? !!raw.isPublic : visibility !== 'private',
      color: normalizeColor(raw.color),
      canManage: raw.canManage !== false,
      isSystem: raw.isSystem === true || raw.is_system === true,
      translations: translations,
      version: raw.version != null ? raw.version : 1,
      systemPermissions: typeof systemPermissions === 'object' ? systemPermissions : {},
      postPermissions: typeof postPermissions === 'object' ? postPermissions : {},
      pubPermissions: typeof pubPermissions === 'object' ? pubPermissions : {}
    };
  }

  function fromPayload(payload) {
    var list = listFrom(payload, ['roles']);
    if (!list) return null;
    return list.map(normalize).filter(function (x) { return x !== null; });
  }

  var MAX_PAGES = 20;

  function hasNext(payload) {
    var meta = payload && typeof payload === 'object' ? payload.meta : null;
    return !!(meta && meta.hasNext);
  }

  /**
   * Все страницы (ps=50) — фильтр Public/Private и сортировка по visibility
   * выполняются на клиенте, поэтому неполная первая страница дала бы
   * неверный результат.
   */
  function fetchPages(query, page, acc) {
    var parts = ['ps=50', 'page=' + page];
    if (query) parts.push('q=' + encodeURIComponent(query));
    return request('GET', '?' + parts.join('&')).then(function (r) {
      var kind = classify(r);
      if (kind === 'ok') {
        var items = fromPayload(r.data);
        if (items === null) return null;
        acc = acc.concat(items);
        setStatus('live');
        if (hasNext(r.data) && page < MAX_PAGES) return fetchPages(query, page + 1, acc);
        return acc;
      }
      if (kind === 'mock') { setStatus('mock'); return null; }
      // Поздняя страница упала — отдаём уже загруженное, а не пустой список.
      if (acc.length) {
        setStatus('live');
        console.warn('[admin] all-roles: some pages failed to load');
        return acc;
      }
      return null;
    });
  }

  return {
    get status() { return status; },
    list: function (query) {
      // Первая загрузка без поиска — из данных страницы (meta с сервера).
      if (!query) {
        var boot = takeBootstrap('all-roles');
        if (boot !== null) {
          var seeded = fromPayload(boot);
          var meta = (boot && typeof boot === 'object' && boot.meta) || {};
          if (seeded) {
            setStatus('live');
            var page = Number(meta.page);
            var pageSize = Number(meta.pageSize);
            // Продолжать с page=2 можно только если bootstrap — это page=1
            // с максимальным размером. Иначе перечитываем всё с ps=50
            // (иначе пропустим строки или задвоим страницу).
            if (!pageSize || page !== 1) return fetchPages(query, 1, []);
            if (meta.hasNext && pageSize !== 50) return fetchPages(query, 1, []);
            if (meta.hasNext) return fetchPages(query, 2, seeded);
            return Promise.resolve(seeded);
          }
        }
      }
      // ?status= на бэке падает (B-24: RolesScriptDirector::addStatusTempFilter
      // использует undefined $order), поэтому фильтр Public/Private и
      // сортировку по visibility делаем на клиенте в page.js.
      return fetchPages(query, 1, []);
    },
    retrieve: function (id) {
      return request('GET', '/' + id).then(function (r) {
        if (classify(r) !== 'ok') return null;
        var raw = r.data;
        // jsonObject() приходит как { data: { ... } }
        if (raw && typeof raw === 'object' && raw.data && typeof raw.data === 'object') {
          raw = raw.data;
        }
        return normalize(raw);
      });
    },
    update: function (id, body) {
      return request('PUT', '/' + id, body).then(function (r) {
        var kind = classify(r);
        if (kind === 'ok') { setStatus('live'); return { mode: 'api', status: r.status }; }
        if (kind === 'forbidden') return { mode: 'forbidden', status: r.status, message: serverMessage(r) };
        return {
          mode: 'error',
          status: r.status,
          message: serverMessage(r) || ('HTTP ' + r.status),
          fields: parseFieldErrors(r.data)
        };
      });
    },
    remove: function (id) {
      return request('DELETE', '/' + id).then(function (r) {
        var kind = classify(r);
        if (kind === 'ok') { setStatus('live'); return { mode: 'api', status: r.status }; }
        if (kind === 'forbidden') return { mode: 'forbidden', status: r.status, message: serverMessage(r) };
        // 404/405/HTML/сеть — это НЕ успех: роль на сервере не удалена, строку локально не убираем
        return { mode: 'error', status: r.status, message: serverMessage(r) || ('HTTP ' + r.status) };
      });
    }
  };
})();