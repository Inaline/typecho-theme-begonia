/**
 * 搜索页（服务端搜索）
 *
 * 相对 Hugo 原版的改动：由浏览器内全量结果分页改为每次翻页请求
 * POST /api/search 并在服务端分页（DESIGN.md §8.7）。
 *
 * 默认空态；输入变化 300ms 防抖后调用 POST /api/search（共用 search-core.js）。
 * 结果沿用首页 .post-card，分页由服务端完成；?q= 用于承接浮层跳转。
 * 分页翻页不改变 URL。
 */
(function () {
  'use strict';

  var DEBOUNCE = 300;

  // Swup 切页后旧请求 / 防抖可能才落地：用令牌与监听清理作废旧页面
  var requestToken = 0;
  var activeCleanup = null;

  function init(context) {
    var input = document.querySelector('[data-search-page-input]');
    var page = document.querySelector('[data-search-page]');
    if (!input || !page) return;
    if (page.dataset.searchPageBound === 'true') return; // 同一 DOM 不重复绑定
    page.dataset.searchPageBound = 'true';

    var initToken = ++requestToken;
    var results = page.querySelector('[data-search-page-results]');
    var empty = page.querySelector('[data-search-page-empty]');
    var list = page.querySelector('[data-search-page-list]');
    var pager = page.querySelector('[data-search-page-pager]');
    var count = page.querySelector('[data-search-page-count]');
    var status = page.querySelector('[data-search-page-status]');
    var core = window.inalineSearchCore;
    if (!results || !empty || !list) return;

    var pageSize = parseInt(list.getAttribute('data-page-size'), 10) || 10;
    var stateData = {
      query: '',
      page: 1,
      total: 0,
      totalPages: 0,
      items: []
    };
    var timer = null;
    var hideTimer = null;
    var searchToken = 0;
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function readQuery() {
      // Swup 传入的 url 是目标地址；首次整页加载时回退到当前 location
      var source = context && context.url ? context.url : window.location.href;
      try {
        return (new URL(source, window.location.href).searchParams.get('q') || '').trim();
      } catch (e) {
        return '';
      }
    }

    function writeQuery(q) {
      try {
        var url = new URL(window.location.href);
        if (q) url.searchParams.set('q', q);
        else url.searchParams.delete('q');
        var next = url.pathname + url.search + url.hash;

        // 保留 Swup 写入的 history.state（source / index），只更新 url，
        // 否则后退 / 前进要么被当成外部历史，要么回到旧的 ?q=。
        var historyState = window.history.state;
        if (historyState && typeof historyState === 'object') {
          historyState = Object.assign({}, historyState, { url: next });
        }
        window.history.replaceState(historyState, '', next);
      } catch (e) {
        /* 隐私模式 / 旧浏览器：忽略 URL 同步 */
      }
    }

    function setStatus(text) {
      if (!status) return;
      status.textContent = text || '';
      status.hidden = !text;
    }

    function hidePager() {
      if (pager) {
        pager.hidden = true;
        pager.innerHTML = '';
      }
    }

    function scrollToResults() {
      results.scrollIntoView({
        behavior: reduced ? 'auto' : 'smooth',
        block: 'start'
      });
    }

    function stepLink(pageNo, icon, label) {
      var a = document.createElement('a');
      a.className = 'pager-link pager-link--step';
      a.href = '#';
      a.setAttribute('aria-label', label);
      a.innerHTML = '<i class="fa-solid ' + icon + '" aria-hidden="true"></i>';
      a.addEventListener('click', function (e) {
        e.preventDefault();
        go(pageNo);
      });
      return a;
    }

    function buildPager() {
      if (!pager) return;
      var pages = Math.max(0, stateData.totalPages);
      pager.innerHTML = '';
      if (pages <= 1) {
        pager.hidden = true;
        return;
      }
      pager.hidden = false;
      var current = stateData.page;
      if (current > 1) pager.appendChild(stepLink(current - 1, 'fa-chevron-left', '上一页'));
      for (var i = 1; i <= pages; i++) {
        if (i === current) {
          var span = document.createElement('span');
          span.className = 'pager-link is-current';
          span.setAttribute('aria-current', 'page');
          span.textContent = String(i);
          pager.appendChild(span);
        } else {
          (function (pageNo) {
            var a = document.createElement('a');
            a.className = 'pager-link';
            a.href = '#';
            a.textContent = String(pageNo);
            a.addEventListener('click', function (e) {
              e.preventDefault();
              go(pageNo);
            });
            pager.appendChild(a);
          })(i);
        }
      }
      if (current < pages) pager.appendChild(stepLink(current + 1, 'fa-chevron-right', '下一页'));
    }

    function cancelHide() {
      window.clearTimeout(hideTimer);
      hideTimer = null;
      if (results) results.classList.remove('is-leaving');
    }

    function finishHide() {
      cancelHide();
      results.hidden = true;
      empty.hidden = false;
      if (core) core.clearList(list);
      else list.textContent = '';
      stateData.query = '';
      stateData.page = 1;
      stateData.total = 0;
      stateData.totalPages = 0;
      stateData.items = [];
      hidePager();
      setStatus('');
      if (count) count.textContent = '共 0 条';
      writeQuery('');
    }

    function render(scroll) {
      if (core) core.clearList(list);
      else list.textContent = '';
      if (count) count.textContent = '共 ' + stateData.total + ' 条';

      if (!stateData.total || !stateData.items.length) {
        setStatus('没有找到相关内容');
        hidePager();
        return;
      }

      setStatus('');
      var terms = core ? core.splitTerms(stateData.query) : [];
      for (var i = 0; i < stateData.items.length; i++) {
        list.appendChild(core.createCard(stateData.items[i], i, terms));
      }
      core.bindCards();
      buildPager();
      if (scroll) scrollToResults();
    }

    function go(pageNo) {
      if (!stateData.query) return;
      var pages = Math.max(1, stateData.totalPages);
      var target = Math.min(Math.max(1, pageNo), pages);
      runSearch(stateData.query, target, true);
    }

    function runSearch(query, pageNo, scrollAfter) {
      if (!core) {
        cancelHide();
        results.hidden = false;
        empty.hidden = true;
        setStatus('搜索暂时不可用，请稍后再试');
        return;
      }

      var token = ++searchToken;
      var targetPage = Math.max(1, parseInt(pageNo, 10) || 1);
      cancelHide();
      results.hidden = false;
      empty.hidden = true;
      hidePager();

      // 旧卡片先快速淡出再清空，避免页面高度突然塌陷；请求够快时直接由新结果接管
      var showLoading = function () {
        if (token !== searchToken || initToken !== requestToken || !input.isConnected) return;
        setStatus('正在搜索…');
      };
      if (list.children.length) {
        setStatus('');
        core.leaveList(list, showLoading);
      } else {
        core.clearList(list);
        showLoading();
      }

      core.search(query, { page: targetPage, pageSize: pageSize }).then(function (data) {
        if (token !== searchToken || initToken !== requestToken || !input.isConnected) return;
        stateData.query = query;
        stateData.page = parseInt(data.page, 10) || targetPage;
        stateData.total = parseInt(data.total, 10) || 0;
        stateData.totalPages = parseInt(data.total_pages, 10) || 0;
        stateData.items = Array.isArray(data.items) ? data.items : [];
        writeQuery(query);
        render(!!scrollAfter);
      }).catch(function () {
        if (token !== searchToken || initToken !== requestToken || !input.isConnected) return;
        stateData.page = 1;
        stateData.total = 0;
        stateData.totalPages = 0;
        stateData.items = [];
        core.clearList(list);
        hidePager();
        if (count) count.textContent = '共 0 条';
        setStatus('搜索失败，请稍后再试');
      });
    }

    function hideResults(immediate) {
      searchToken++;
      window.clearTimeout(timer);
      cancelHide();

      var reducedMotion = core && core.prefersReducedMotion ? core.prefersReducedMotion() : reduced;
      if (immediate || results.hidden || reducedMotion) {
        finishHide();
        return;
      }

      // 整块结果区淡出时由容器统一负责，卡片不再单独播放退场
      if (core) core.cancelLeave(list);
      var token = searchToken;
      results.classList.add('is-leaving');
      hideTimer = window.setTimeout(function () {
        hideTimer = null;
        if (token !== searchToken) return;
        finishHide();
      }, 140);
    }

    function onInput() {
      window.clearTimeout(timer);
      // 作废正在进行的请求与旧动画回调，避免旧结果闪回
      searchToken++;
      var query = input.value.trim();
      if (!query) {
        hideResults();
        return;
      }
      // 若结果区正因清空输入而淡出，重新输入时先让它恢复显示
      cancelHide();
      timer = window.setTimeout(function () {
        if (!input.isConnected) return;
        runSearch(query, 1, false);
      }, DEBOUNCE);
    }

    input.addEventListener('input', onInput);

    activeCleanup = function () {
      requestToken++;
      searchToken++;
      window.clearTimeout(timer);
      cancelHide();
      if (core) core.cancelLeave(list);
    };

    var initial = readQuery();
    if (initial) {
      input.value = initial;
      runSearch(initial, 1, false);
    } else {
      hideResults(true);
    }
  }

  function teardown() {
    requestToken++;
    if (activeCleanup) {
      activeCleanup();
      activeCleanup = null;
    }
  }

  // Swup 在 page:view / visit:start 统一调度（§4.3）
  if (window.inalineRegisterPageModule) {
    window.inalineRegisterPageModule(init, teardown);
  }
  init();
  window.inalineSearchPageInit = init;
})();
