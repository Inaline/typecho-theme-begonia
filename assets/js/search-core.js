/**
 * 搜索核心（服务端搜索）
 *
 * 相对 Hugo 原版的改动：由 Fuse.js + /index.json 客户端搜索改为调用
 * Typecho 主题接口 POST /api/search，结果卡与高亮 DOM 保持原样式（DESIGN.md §8.7）。
 *
 * 接口：POST /api/search  { q, page?, page_size? }
 * 返回：{ query, page, page_size, total, total_pages, items }
 *
 * 搜索页与全屏浮层共用 search() / createCard()。
 * 结果卡沿用首页 .post-card 样式，关键词高亮在浏览器端按文本节点安全生成。
 */
(function () {
  'use strict';

  function apiBase() {
    var meta = document.querySelector('meta[name="begonia-api-base"]');
    var base = meta ? meta.getAttribute('content') : '';
    if (!base) base = '/api';
    return base.replace(/\/+$/, '');
  }

  // 卡片退场动画时长（对应 _search.scss 的 search-card-out）
  var CARD_LEAVE_MS = 140;

  function prefersReducedMotion() {
    return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  }

  /** 取消列表正在进行的退场清理（保留卡片，供新结果 / 新搜索打断退场时使用） */
  function cancelLeave(list) {
    if (!list) return;
    if (list.__searchLeaveTimer) {
      window.clearTimeout(list.__searchLeaveTimer);
      list.__searchLeaveTimer = null;
    }
    list.classList.remove('is-leaving');
  }

  /** 立即清空结果列表 */
  function clearList(list) {
    cancelLeave(list);
    if (list) list.textContent = '';
  }

  /**
   * 让已有卡片播放退场动画后再清空列表
   * 减少动态效果、无卡片时立即清空；done 仅在真正清空后调用一次
   */
  function leaveList(list, done) {
    if (!list) {
      if (typeof done === 'function') done();
      return;
    }
    cancelLeave(list);
    if (!list.children.length || prefersReducedMotion()) {
      list.textContent = '';
      if (typeof done === 'function') done();
      return;
    }
    list.classList.add('is-leaving');
    list.__searchLeaveTimer = window.setTimeout(function () {
      list.__searchLeaveTimer = null;
      list.classList.remove('is-leaving');
      list.textContent = '';
      if (typeof done === 'function') done();
    }, CARD_LEAVE_MS);
  }

  function emptyResult(pageSize) {
    return {
      query: '',
      page: 1,
      page_size: pageSize || 10,
      total: 0,
      total_pages: 0,
      items: []
    };
  }

  /**
   * 发起搜索请求
   * @param {string} query 关键词
   * @param {{page?: number, pageSize?: number}} [options]
   * @returns {Promise<object>}
   */
  function search(query, options) {
    options = options || {};
    var q = (query || '').toString().trim();
    if (!q) return Promise.resolve(emptyResult(options.pageSize));

    var payload = { q: q };
    if (options.page) payload.page = options.page;
    if (options.pageSize) payload.page_size = options.pageSize;

    return fetch(apiBase() + '/search', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json'
      },
      body: JSON.stringify(payload)
    }).then(function (response) {
      return response.json().catch(function () {
        return null;
      }).then(function (body) {
        if (!response.ok || !body || !body.data) {
          var message = body && body.error && body.error.message
            ? body.error.message
            : '搜索失败，请稍后再试';
          var error = new Error(message);
          error.status = response.status;
          error.code = body && body.error ? body.error.code : '';
          throw error;
        }
        var data = body.data;
        if (!Array.isArray(data.items)) data.items = [];
        return data;
      });
    });
  }

  /** 把关键词拆成去重后的小写词条（用于高亮），与后端空白拆分规则保持一致 */
  function splitTerms(query) {
    var q = (query || '').toString().replace(/[\s\u3000]+/g, ' ').trim();
    if (!q) return [];
    var seen = {};
    var terms = [];
    q.split(' ').forEach(function (term) {
      var key = term.toLowerCase();
      if (!key || seen[key]) return;
      seen[key] = true;
      terms.push(term);
    });
    return terms;
  }

  // --- 结果卡（首页 .post-card 同款）-------------------------------------

  /**
   * 计算文本中所有关键词命中区间（不区分大小写，合并重叠 / 相邻区间）
   *
   * @param {string} text
   * @param {string[]} terms
   * @returns {Array<[number, number]>}
   */
  function rangesFor(text, terms) {
    var value = (text || '').toString();
    if (!value || !terms || !terms.length) return [];

    var lower = value.toLowerCase();
    var raw = [];
    terms.forEach(function (term) {
      var needle = (term || '').toString().toLowerCase();
      if (!needle) return;
      var pos = 0;
      while (raw.length < 100) {
        var found = lower.indexOf(needle, pos);
        if (found === -1) break;
        raw.push([found, found + needle.length - 1]);
        pos = found + needle.length;
      }
    });
    if (!raw.length) return [];

    raw.sort(function (a, b) {
      return a[0] - b[0] || a[1] - b[1];
    });

    var merged = [];
    raw.forEach(function (range) {
      var last = merged[merged.length - 1];
      if (last && range[0] <= last[1] + 1) {
        if (range[1] > last[1]) last[1] = range[1];
      } else {
        merged.push([range[0], range[1]]);
      }
    });
    return merged;
  }

  function appendHighlighted(parent, text, terms) {
    var value = (text || '').toString();
    var ranges = rangesFor(value, terms);
    if (!ranges.length) {
      parent.appendChild(document.createTextNode(value));
      return;
    }

    var pos = 0;
    ranges.forEach(function (range) {
      var start = Math.max(0, range[0]);
      var end = Math.min(value.length - 1, range[1]);
      if (end < pos) return;
      if (start < pos) start = pos;
      if (start > pos) parent.appendChild(document.createTextNode(value.slice(pos, start)));
      var mark = document.createElement('mark');
      mark.className = 'search-mark';
      mark.textContent = value.slice(start, end + 1);
      parent.appendChild(mark);
      pos = end + 1;
    });
    if (pos < value.length) parent.appendChild(document.createTextNode(value.slice(pos)));
  }

  function createCard(item, index, terms) {
    var isMoment = item.type === 'moment';
    var categories = Array.isArray(item.categories) ? item.categories : [];
    var typeLabel = isMoment ? '动态' : (categories[0] || '文章');
    // 分类图标取首个分类的图标（缺省文件夹）；动态用评论图标，与文章页 / 侧栏保持一致
    var typeIcon = item.category_icon || (isMoment ? 'fa-regular fa-comment-dots' : 'fa-regular fa-folder');
    var summary = item.summary || '';
    var url = item.url || '#';
    var highlightTerms = Array.isArray(terms) ? terms : [];

    var card = document.createElement('article');
    card.className = 'post-card' + (index % 2 ? ' post-card--flip' : '');
    // 卡片进场错峰序号（最多错开 6 张，避免结果多时等待过久）
    card.style.setProperty('--search-card-i', String(Math.min(Math.max(0, index), 6)));
    card.setAttribute('data-card-href', url);

    var cover = document.createElement('a');
    cover.className = 'post-card-cover';
    cover.href = url;
    cover.tabIndex = -1;
    cover.setAttribute('aria-hidden', 'true');
    if (item.cover) {
      var img = document.createElement('img');
      img.src = item.cover;
      img.alt = '';
      img.loading = 'lazy';
      img.width = 300;
      img.height = 200;
      cover.appendChild(img);
    }
    card.appendChild(cover);

    var body = document.createElement('div');
    body.className = 'post-card-body';

    var meta = document.createElement('div');
    meta.className = 'post-card-meta';

    function metaItem(icon, node) {
      var span = document.createElement('span');
      span.className = 'post-card-meta-item';
      var i = document.createElement('i');
      i.className = icon;
      i.setAttribute('aria-hidden', 'true');
      span.appendChild(i);
      span.appendChild(node);
      return span;
    }

    var type = document.createElement('span');
    type.className = 'search-result-type';
    type.textContent = typeLabel;
    meta.appendChild(metaItem(typeIcon, type));

    var date = document.createElement('time');
    date.dateTime = item.date || '';
    date.textContent = item.date_text || '';
    meta.appendChild(metaItem('fa-regular fa-calendar', date));

    var read = document.createElement('span');
    read.textContent = (item.minutes || 1) + ' 分钟';
    meta.appendChild(metaItem('fa-regular fa-clock', read));

    body.appendChild(meta);

    var title = document.createElement('h2');
    title.className = 'post-card-title';
    var titleLink = document.createElement('a');
    titleLink.href = url;
    appendHighlighted(titleLink, item.title || '', highlightTerms);
    title.appendChild(titleLink);
    body.appendChild(title);

    if (summary) {
      var summaryEl = document.createElement('p');
      summaryEl.className = 'post-card-summary';
      appendHighlighted(summaryEl, summary, highlightTerms);
      body.appendChild(summaryEl);
    }

    card.appendChild(body);
    return card;
  }

  function bindCards() {
    if (typeof window.inalineBindCards === 'function') window.inalineBindCards();
  }

  window.inalineSearchCore = {
    search: search,
    splitTerms: splitTerms,
    createCard: createCard,
    bindCards: bindCards,
    clearList: clearList,
    cancelLeave: cancelLeave,
    leaveList: leaveList,
    prefersReducedMotion: prefersReducedMotion
  };
})();
