/**
 * 站点访问统计（前端上报）
 *
 * 页面渲染时 PHP 只读取统计快照，不写计数；真实访问由本脚本调用：
 *   POST /api/stats/visits  { path, post_id? }
 * 触发条件：
 *  - 首次整页加载执行一次
 *  - Swup 每次 page:view（真正切换页面）执行一次，遵循 page 模块调度
 *  - 爬虫不执行 JS、Swup 预加载只抓 HTML，都不会产生上报
 *  - 同一 path 在初始化与 page:view 间去重，避免一次访问发两次
 */
(function () {
  'use strict';

  var lastTrackedPath = null;

  function apiBase() {
    var meta = document.querySelector('meta[name="begonia-api-base"]');
    var base = meta ? meta.getAttribute('content') : '';
    if (!base) base = '/api';
    return base.replace(/\/+$/, '');
  }

  function pagePath(context) {
    if (context && context.url) {
      try {
        var url = new URL(context.url, window.location.href);
        if (url.origin === window.location.origin) return url.pathname || '/';
      } catch (e) {
        /* 使用当前地址兜底 */
      }
    }
    return window.location.pathname || '/';
  }

  function currentPostId() {
    var el = document.querySelector('[data-post-cid]');
    if (!el) return null;
    var cid = parseInt(el.getAttribute('data-post-cid'), 10);
    return cid > 0 ? cid : null;
  }

  function formatCount(value) {
    var number = Math.max(0, Math.floor(Number(value) || 0));
    return String(number).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  function applySiteStats(site) {
    if (!site) return;
    var mapping = {
      'today-visitors': 'today_visitors',
      'today-views': 'today_views',
      'total-visitors': 'total_visitors',
      'total-views': 'total_views'
    };
    Object.keys(mapping).forEach(function (name) {
      var value = site[mapping[name]];
      if (value === undefined || value === null) return;
      var el = document.querySelector('[data-footer-stat="' + name + '"]');
      if (el) el.textContent = formatCount(value);
    });
  }

  function track(context) {
    var path = pagePath(context);
    if (lastTrackedPath === path) return;
    lastTrackedPath = path;

    var payload = { path: path };
    var cid = currentPostId();
    if (cid) payload.post_id = cid;

    fetch(apiBase() + '/stats/visits', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify(payload),
      keepalive: true
    }).then(function (response) {
      return response.json().catch(function () {
        return null;
      }).then(function (body) {
        if (!response.ok || !body || !body.data) {
          var message = body && body.error && body.error.message
            ? body.error.message
            : 'HTTP ' + response.status;
          throw new Error(message);
        }
        return body.data;
      });
    }).then(function (data) {
      applySiteStats(data.site);
    }).catch(function (error) {
      console.warn('[begonia-stats] 统计上报失败', error);
    });
  }

  function init(context) {
    track(context);
  }

  // 与 main.js 的页面模块注册表协作：Swup page:view 时自动调用 init
  if (window.inalineRegisterPageModule) {
    window.inalineRegisterPageModule(init, null);
  }
  init();
})();
