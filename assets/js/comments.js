/**
 * 评论区（Typecho 原生评论，DESIGN.md §8.6）
 *
 * 与 Waline 版 comment.js 的界面与交互保持一致，但数据来自主题自身的
 * REST 接口（core/api/comments.php）：
 *  - GET  /api/comments?cid=&page=&page_size=&sort=newest|oldest
 *  - POST /api/comments  { cid, author?, mail?, url?, text, parent?, token }
 *
 * 首屏评论由服务端直接渲染（无脚本也能看到），本脚本负责接管后续交互：
 *  1. 排序、分页、刷新
 *  2. 发表 / 回复（不刷新页面），提交成功后刷新列表并定位
 *  3. Markdown 预览、字数统计、评论者信息本机回填
 *  4. 评论者角色标签与表单头像实时预览（按邮箱或登录用户）
 *  5. 动态列表页每条动态下最新评论预览（[data-moment-comments]）
 *
 * 表情选择器结构保留在模板中，等后续接入表情脚本后再启用。
 */
(function () {
  'use strict';

  var USER_KEY = 'inaline-comment-user';

  // Swup 换页后评论区 DOM 整体替换，每次 init() 重新指向新 section
  var section = null;
  var data = null;
  var els = {};
  var fields = {};
  var state = null;

  var requestSeq = 0;
  var generation = 0;
  var momentToken = 0;
  var timesTimer = null;
  var avatarTimer = null;
  var reducedMotion = !!(window.matchMedia &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches);

  // -------------------------------------------------------------------------
  // 基础设施
  // -------------------------------------------------------------------------

  function apiBase() {
    var meta = document.querySelector('meta[name="begonia-api-base"]');
    var base = meta ? meta.getAttribute('content') : '';
    if (!base) base = '/api';
    return base.replace(/\/+$/, '');
  }

  function request(method, path, payload) {
    var options = {
      method: method,
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json' }
    };
    if (payload !== undefined) {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(payload);
    }

    return fetch(apiBase() + path, options).then(function (response) {
      return response.json().catch(function () {
        return null;
      }).then(function (body) {
        if (!response.ok || !body || body.data === undefined) {
          var message = body && body.error && body.error.message
            ? body.error.message
            : '请求失败（HTTP ' + response.status + '）';
          var error = new Error(message);
          error.status = response.status;
          error.code = body && body.error ? body.error.code : '';
          throw error;
        }
        return body.data;
      });
    });
  }

  /** 把模块级引用指向当前 section；关键 DOM 缺失时返回 false */
  function setup() {
    data = section.dataset;

    var cid = parseInt(data.commentCid, 10) || 0;
    // 尚未迁入真实数据的占位页面（无 cid）不接管
    if (cid <= 0) return false;

    els = {
      form: section.querySelector('[data-comment-form]'),
      list: section.querySelector('[data-comment-list]'),
      count: section.querySelector('[data-comment-count]'),
      pager: section.querySelector('[data-comment-pager]'),
      refresh: section.querySelector('[data-comment-refresh]'),
      sorts: section.querySelectorAll('[data-comment-sort]'),
      status: section.querySelector('[data-comment-status]'),
      counter: section.querySelector('[data-comment-counter]'),
      replyHint: section.querySelector('[data-comment-reply]'),
      replyNick: section.querySelector('[data-comment-reply-nick]'),
      replyCancel: section.querySelector('[data-comment-reply-cancel]'),
      submit: section.querySelector('[data-comment-submit]'),
      editor: section.querySelector('[data-comment-editor]'),
      preview: section.querySelector('[data-comment-preview]'),
      previewBody: section.querySelector('[data-comment-preview-body]'),
      previewToggle: section.querySelector('[data-comment-preview-toggle]'),
      formAvatar: section.querySelector('[data-comment-avatar]')
    };

    if (!els.list) return false;

    fields = {
      author: els.form && els.form.elements.author ? els.form.elements.author : null,
      mail: els.form && els.form.elements.mail ? els.form.elements.mail : null,
      url: els.form && els.form.elements.url ? els.form.elements.url : null,
      text: els.form && els.form.elements.text ? els.form.elements.text : null
    };
    if (els.form && !fields.text) return false;

    var page = parseInt(data.commentPage, 10);
    var pageSize = parseInt(data.commentPageSize, 10);
    var total = parseInt(data.commentTotal, 10);
    var totalPages = parseInt(data.commentTotalPages, 10);

    state = {
      cid: cid,
      page: page > 0 ? page : 1,
      pageSize: pageSize > 0 ? pageSize : 10,
      total: total > 0 ? total : 0,
      totalPages: totalPages > 0 ? totalPages : 0,
      sort: data.commentSort === 'oldest' ? 'oldest' : 'newest',
      comments: [],
      threaded: data.commentThreaded === '1',
      allowComment: data.commentAllow === '1',
      loggedIn: data.commentLoggedIn === '1',
      requireMail: data.commentRequireMail === '1',
      requireUrl: data.commentRequireUrl === '1',
      avatarEnabled: data.avatarEnabled === '1',
      avatarBase: data.avatarBase || '',
      avatarDefault: data.avatarDefault || '',
      avatarParams: data.avatarParams || '',
      avatarQq: data.avatarQq === '1',
      formAvatarUrl: '',
      token: data.commentToken || '',
      loading: false,
      sending: false,
      previewing: false,
      reply: null
    };

    return true;
  }

  /** 离开评论页 / 换文章：停掉定时器、作废旧请求 */
  function teardown() {
    generation++;
    requestSeq++;
    momentToken++;

    if (timesTimer) {
      clearInterval(timesTimer);
      timesTimer = null;
    }
    if (avatarTimer) {
      clearTimeout(avatarTimer);
      avatarTimer = null;
    }

    section = null;
    data = null;
    els = {};
    fields = {};
    state = null;
  }

  // -------------------------------------------------------------------------
  // 加载与渲染
  // -------------------------------------------------------------------------

  function load(options) {
    options = options || {};
    if (!state) return;

    var seq = ++requestSeq;
    setLoading(true);

    var query = '?cid=' + encodeURIComponent(state.cid) +
      '&page=' + encodeURIComponent(state.page) +
      '&sort=' + encodeURIComponent(state.sort);

    request('GET', '/comments' + query).then(function (result) {
      if (!state || seq !== requestSeq) return;

      // 评论增减后当前页可能越界：回到最后一页重新取
      if (result.total_pages > 0 && state.page > result.total_pages) {
        state.page = result.total_pages;
        load(options);
        return;
      }

      state.page = result.page > 0 ? result.page : state.page;
      state.pageSize = result.page_size > 0 ? result.page_size : state.pageSize;
      state.total = parseInt(result.total, 10) || 0;
      state.totalPages = parseInt(result.total_pages, 10) || 0;
      state.comments = Array.isArray(result.comments) ? result.comments : [];
      if (result.threaded !== undefined) state.threaded = !!result.threaded;
      if (result.allow_comment !== undefined) state.allowComment = !!result.allow_comment;
      render();

      if (options.scroll) scrollToComments();
      if (options.focusId) focusComment(options.focusId);
    }, function (error) {
      if (!state || seq !== requestSeq) return;

      console.error('[comments] 加载失败', error);
      state.comments = [];
      state.totalPages = 0;
      if (els.count) els.count.textContent = '评论加载失败';
      showState('评论加载失败，点击右上角刷新重试。');
      if (els.pager) els.pager.hidden = true;
    }).then(function () {
      if (state && seq === requestSeq) setLoading(false);
    });
  }

  function render() {
    if (!els.list) return;
    els.list.textContent = '';

    if (!state.comments.length) {
      els.list.appendChild(create('p', 'post-comments-state', '还没有评论，来抢沙发吧。'));
    } else {
      state.comments.forEach(function (comment) {
        els.list.appendChild(renderComment(comment, false, comment.coid));
      });
    }

    if (els.count) els.count.textContent = formatCount(state.total) + ' 条评论';
    renderPager();
  }

  /** 单条评论。顶层评论渲染 replies，二级回复不再向下嵌套 */
  function renderComment(comment, isReply, rootId) {
    var article = create(
      'article',
      'post-comment ' + (isReply ? 'post-comment--reply' : 'post-comment--thread')
    );
    article.id = 'comment-' + comment.coid;
    article.appendChild(renderAvatar(comment, isReply));

    var main = create('div', 'post-comment-main');

    var head = create('header', 'post-comment-head');
    var identity = create('span', 'post-comment-identity');
    identity.appendChild(create('span', 'post-comment-author', comment.author || '匿名'));
    if (comment.role_label) {
      var roleKey = String(comment.role || '').replace(/[^a-z-]/g, '');
      identity.appendChild(create(
        'span',
        'post-comment-label' + (roleKey ? ' post-comment-label--' + roleKey : ''),
        comment.role_label
      ));
    }
    head.appendChild(identity);
    head.appendChild(renderTime(comment));
    main.appendChild(head);

    var bubble = create('div', 'post-comment-bubble');
    bubble.appendChild(renderContent(comment));

    if (comment.status && comment.status !== 'approved') {
      bubble.appendChild(create('p', 'post-comment-awaiting', '您的评论正等待审核。'));
    }

    var meta = renderMeta(comment);
    var showActions = state.threaded && state.allowComment;
    if (meta || showActions) {
      var foot = create('div', 'post-comment-bubble-foot');
      if (meta) foot.appendChild(meta);
      if (showActions) {
        var actions = create('div', 'post-comment-actions');
        actions.appendChild(renderReplyButton(comment, rootId));
        foot.appendChild(actions);
      }
      bubble.appendChild(foot);
    }
    main.appendChild(bubble);

    if (!isReply) {
      var replies = (comment.replies || []).slice().sort(function (a, b) {
        var ca = Number(a.created) || 0;
        var cb = Number(b.created) || 0;
        if (ca !== cb) return ca - cb;
        return (Number(a.coid) || 0) - (Number(b.coid) || 0);
      });
      if (replies.length) {
        var repliesBox = create('div', 'post-comment-replies');
        replies.forEach(function (reply) {
          repliesBox.appendChild(renderComment(reply, true, rootId));
        });
        main.appendChild(repliesBox);
      }
    }

    article.appendChild(main);
    return article;
  }

  function renderAvatar(comment, isReply) {
    var size = isReply ? 32 : 40;
    var box = create('span', 'post-comment-avatar');
    box.setAttribute('aria-hidden', 'true');

    function fallback() {
      var name = String(comment.author || '').trim();
      var first = Array.from ? Array.from(name)[0] : name.charAt(0);
      box.textContent = first || '?';
    }

    var avatar = isReply
      ? (comment.avatar_small || comment.avatar || '')
      : (comment.avatar || '');
    if (avatar) {
      var img = document.createElement('img');
      img.src = avatar;
      img.alt = '';
      img.loading = 'lazy';
      img.width = size;
      img.height = size;
      img.addEventListener('error', fallback, { once: true });
      box.appendChild(img);
    } else {
      fallback();
    }
    return box;
  }

  function renderContent(comment) {
    var content = create('div', 'post-comment-content');
    content.setAttribute('data-lightbox-group', '');
    // 服务端已按 Typecho 规则渲染并过滤 HTML，回复 @ 提及也由服务端拼好
    content.innerHTML = String(comment.content_html || '');
    return content;
  }

  function renderTime(comment) {
    var time = create('time', 'post-comment-time');
    var iso = comment.time_iso || '';
    if (iso) time.dateTime = iso;
    if (comment.time_title) time.title = comment.time_title;
    time.textContent = comment.relative || relativeTimeFromIso(iso);
    return time;
  }

  function normalizeBrowser(value) {
    return String(value).replace(/([A-Za-z])(\d+(?:\.\d+)?)$/, '$1 $2');
  }

  function browserIcon(value) {
    var name = String(value).toLowerCase();
    if (name.indexOf('edge') !== -1) return 'fa-brands fa-edge';
    if (name.indexOf('firefox') !== -1) return 'fa-brands fa-firefox-browser';
    if (name.indexOf('safari') !== -1) return 'fa-brands fa-safari';
    if (name.indexOf('chrome') !== -1 || name.indexOf('chromium') !== -1) return 'fa-brands fa-chrome';
    return 'fa-solid fa-globe';
  }

  function osIcon(value) {
    var name = String(value).toLowerCase();
    if (name.indexOf('windows') !== -1) return 'fa-brands fa-windows';
    if (name.indexOf('android') !== -1) return 'fa-brands fa-android';
    if (name.indexOf('ios') !== -1 || name.indexOf('mac') !== -1 || name.indexOf('apple') !== -1) {
      return 'fa-brands fa-apple';
    }
    if (name.indexOf('linux') !== -1) return 'fa-brands fa-linux';
    return 'fa-solid fa-desktop';
  }

  function metaItem(iconClass, title, text) {
    var item = create('li', 'post-comment-meta-item');
    item.title = title;
    var icon = create('i', iconClass);
    icon.setAttribute('aria-hidden', 'true');
    item.appendChild(icon);
    item.appendChild(create('span', '', text));
    return item;
  }

  function renderMeta(comment) {
    var items = [];
    if (comment.addr) {
      items.push(metaItem('fa-solid fa-location-dot', 'IP 归属地', comment.addr));
    }
    if (comment.os) {
      items.push(metaItem(osIcon(comment.os), '操作系统', comment.os));
    }
    if (comment.browser) {
      items.push(metaItem(browserIcon(comment.browser), '浏览器', normalizeBrowser(comment.browser)));
    }
    if (!items.length) return null;

    var list = create('ul', 'post-comment-meta');
    items.forEach(function (item) { list.appendChild(item); });
    return list;
  }

  function renderReplyButton(comment, rootId) {
    var link = create('a', 'post-comment-reply');
    link.href = '?replyTo=' + encodeURIComponent(comment.coid) + '#comments';
    link.setAttribute('data-comment-reply-id', String(comment.coid));
    link.setAttribute('data-comment-reply-root', String(rootId || comment.coid));
    link.setAttribute('data-comment-reply-author', comment.author || '');
    link.setAttribute('aria-label', '回复 ' + (comment.author || ''));
    link.innerHTML = '<i class="fa-solid fa-reply" aria-hidden="true"></i><span>回复</span>';
    return link;
  }

  // -------------------------------------------------------------------------
  // 分页
  // -------------------------------------------------------------------------

  function renderPager() {
    if (!els.pager) return;
    els.pager.textContent = '';

    if (!state || state.totalPages <= 1) {
      els.pager.hidden = true;
      return;
    }
    els.pager.hidden = false;

    if (state.page > 1) {
      els.pager.appendChild(stepButton(state.page - 1, '上一页', 'fa-chevron-left'));
    }

    pageNumbers(state.page, state.totalPages).forEach(function (page) {
      if (page === '…') {
        var ellipsis = create('span', 'post-comments-page-ellipsis', '…');
        ellipsis.setAttribute('aria-hidden', 'true');
        els.pager.appendChild(ellipsis);
        return;
      }

      if (page === state.page) {
        var current = create('span', 'post-comments-page is-current', String(page));
        current.setAttribute('aria-current', 'page');
        els.pager.appendChild(current);
        return;
      }

      var button = create('button', 'post-comments-page', String(page));
      button.type = 'button';
      button.addEventListener('click', function () {
        goToPage(page);
      });
      els.pager.appendChild(button);
    });

    if (state.page < state.totalPages) {
      els.pager.appendChild(stepButton(state.page + 1, '下一页', 'fa-chevron-right'));
    }
  }

  function stepButton(page, label, iconClass) {
    var button = create('button', 'post-comments-page post-comments-page--step');
    button.type = 'button';
    button.setAttribute('aria-label', label);
    button.innerHTML = '<i class="fa-solid ' + iconClass + '" aria-hidden="true"></i>';
    button.addEventListener('click', function () {
      goToPage(page);
    });
    return button;
  }

  function goToPage(page) {
    if (!state || page === state.page) return;
    state.page = page;
    load({ scroll: true });
  }

  /** 首尾页固定，当前页左右各一页，跳过的页码用省略号收拢 */
  function pageNumbers(current, total) {
    var pages = [1];
    var start = Math.max(2, current - 1);
    var end = Math.min(total - 1, current + 1);

    if (start > 2) pages.push('…');
    for (var i = start; i <= end; i += 1) pages.push(i);
    if (end < total - 1) pages.push('…');
    if (total > 1) pages.push(total);
    return pages;
  }

  // -------------------------------------------------------------------------
  // 排序 / 刷新 / 滚动
  // -------------------------------------------------------------------------

  function bindSort() {
    Array.prototype.forEach.call(els.sorts, function (button) {
      button.addEventListener('click', function () {
        if (!state) return;
        var sort = button.getAttribute('data-comment-sort');
        if (!sort || sort === state.sort) return;

        state.sort = sort;
        state.page = 1;
        syncSortButtons();
        load({ scroll: true });
      });
    });
  }

  function syncSortButtons() {
    if (!state) return;
    Array.prototype.forEach.call(els.sorts || [], function (button) {
      var active = button.getAttribute('data-comment-sort') === state.sort;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-pressed', String(active));
    });
  }

  function bindRefresh() {
    if (!els.refresh) return;
    els.refresh.addEventListener('click', function () {
      if (!state || state.loading) return;
      load();
    });
  }

  function setLoading(loading) {
    if (!state) return;
    state.loading = loading;
    if (els.refresh) {
      els.refresh.disabled = loading;
      els.refresh.classList.toggle('is-loading', loading);
    }
    if (els.list) els.list.setAttribute('aria-busy', String(loading));
  }

  function showState(text) {
    if (!els.list) return;
    els.list.textContent = '';
    els.list.appendChild(create('p', 'post-comments-state', text));
  }

  function scrollToComments() {
    if (!section || !section.scrollIntoView) return;
    section.scrollIntoView({
      behavior: reducedMotion ? 'auto' : 'smooth',
      block: 'start'
    });
  }

  function focusComment(id) {
    if (!id) return;
    var target = document.getElementById('comment-' + id);
    if (!target || !target.scrollIntoView) return;
    target.scrollIntoView({
      behavior: reducedMotion ? 'auto' : 'smooth',
      block: 'center'
    });
  }

  // -------------------------------------------------------------------------
  // 发布表单
  // -------------------------------------------------------------------------

  function bindForm() {
    if (els.list) els.list.addEventListener('click', onListClick);
    if (!els.form) return;

    els.form.addEventListener('submit', onSubmit);
    if (fields.text) fields.text.addEventListener('input', onEditorInput);
    if (fields.mail) {
      fields.mail.addEventListener('input', scheduleFormAvatar);
      fields.mail.addEventListener('change', scheduleFormAvatar);
    }
    if (els.previewToggle) els.previewToggle.addEventListener('click', togglePreview);
    if (els.replyCancel) els.replyCancel.addEventListener('click', cancelReply);

    if (state && state.loggedIn && els.formAvatar) {
      var existingAvatar = els.formAvatar.querySelector('img');
      if (existingAvatar) {
        bindFormAvatarImageError(existingAvatar);
      }
    }
  }

  function onListClick(event) {
    var target = event.target;
    if (!target || !target.closest) return;
    var trigger = target.closest('.post-comment-reply');
    if (!trigger || !els.list.contains(trigger)) return;
    event.preventDefault();

    if (!state || !state.allowComment || !els.form) return;
    var id = parseInt(trigger.getAttribute('data-comment-reply-id'), 10) || 0;
    var rootId = parseInt(trigger.getAttribute('data-comment-reply-root'), 10) || id;
    var author = trigger.getAttribute('data-comment-reply-author') || '';
    if (id > 0) startReply(id, rootId, author);
  }

  function onEditorInput() {
    updateCounter();
    if (state && state.previewing) renderPreview();
  }

  function togglePreview() {
    if (!state) return;
    setPreview(!state.previewing);
    if (!state.previewing && fields.text) {
      try {
        fields.text.focus({ preventScroll: true });
      } catch (e) {
        fields.text.focus();
      }
    }
  }

  /** 预览与编辑共用一块空间：隐藏 textarea，显示渲染结果 */
  function setPreview(on) {
    if (!state) return;
    var showing = !!on;
    var editorHeight = !state.previewing && showing && fields.text ? fields.text.offsetHeight : 0;

    state.previewing = showing;
    if (els.editor) els.editor.hidden = showing;
    if (els.preview) {
      els.preview.hidden = !showing;
      if (showing && editorHeight) els.preview.style.height = editorHeight + 'px';
    }

    if (els.previewToggle) {
      els.previewToggle.classList.toggle('is-active', showing);
      els.previewToggle.setAttribute('aria-pressed', String(showing));
      var label = els.previewToggle.querySelector('span');
      if (label) label.textContent = showing ? '编辑' : '预览';
    }

    if (showing) renderPreview();
  }

  function renderPreview() {
    if (!state || !state.previewing || !els.previewBody || !fields.text) return;

    var raw = fields.text.value;
    var html = window.InalineFormat && window.InalineFormat.markdown
      ? window.InalineFormat.markdown(raw)
      : escapeHtml(raw).replace(/\n/g, '<br>');
    els.previewBody.innerHTML = html ||
      '<p class="post-comment-preview-empty">还没有可预览的内容。</p>';
  }

  function onSubmit(event) {
    event.preventDefault();
    if (!state || state.sending || !els.form) return;

    var author = fields.author ? fields.author.value.trim() : '';
    var mail = fields.mail ? fields.mail.value.trim() : '';
    var url = fields.url ? fields.url.value.trim() : '';
    var content = fields.text ? fields.text.value.trim() : '';

    if (!state.loggedIn) {
      if (!author) return showFormError('请填写昵称。', fields.author);
      if (state.requireMail && !mail) return showFormError('请填写邮箱。', fields.mail);
      if (state.requireUrl && !url) return showFormError('请填写网址。', fields.url);
    }
    if (!content) return showFormError('评论内容不能为空。', fields.text);

    var reply = state.reply;
    var payload = {
      cid: state.cid,
      text: content
    };
    if (!state.loggedIn) {
      payload.author = author;
      payload.mail = mail;
      if (url) payload.url = url;
    }
    if (reply) payload.parent = reply.parentId;
    if (state.token) payload.token = state.token;

    var gen = generation;
    setSending(true);
    setStatus('', false);

    request('POST', '/comments', payload).then(function (result) {
      if (gen !== generation || !result) return;

      if (!state.loggedIn) saveUser({ nick: author, mail: mail, link: url });
      resetEditor();

      var status = result.status || (result.comment && result.comment.status) || 'approved';
      var message = result.message || (status === 'approved'
        ? '评论已发布。'
        : '评论已提交，审核通过后会显示。');
      setStatus(message, false);

      if (reply) {
        // 回复留在当前页，回到父评论位置
        load({ focusId: reply.rootId || reply.parentId });
      } else {
        // 顶层新评论切到最新第 1 页，并滚到这条评论
        state.sort = 'newest';
        state.page = 1;
        syncSortButtons();
        load({ focusId: result.comment && result.comment.coid });
      }
    }, function (error) {
      if (gen !== generation) return;
      console.error('[comments] 发送失败', error);
      setStatus(friendlySubmitError(error), true);
    }).then(function () {
      if (gen === generation) setSending(false);
    });
  }

  function startReply(commentId, rootId, author) {
    if (!state || !state.allowComment || !els.form) return;
    if (state.previewing) setPreview(false);

    state.reply = {
      parentId: commentId,
      rootId: rootId,
      author: author
    };

    if (els.replyHint) {
      els.replyHint.hidden = false;
      if (els.replyNick) els.replyNick.textContent = '@' + author;
    }
    if (fields.text) {
      fields.text.placeholder = '回复 @' + author + '…';
      try {
        fields.text.focus({ preventScroll: true });
      } catch (e) {
        fields.text.focus();
      }
    }

    var header = document.querySelector('.site-header');
    var headerHeight = header ? header.offsetHeight : 0;
    var rect = els.form.getBoundingClientRect();
    if (rect.top < headerHeight || rect.bottom > window.innerHeight) {
      els.form.scrollIntoView({
        behavior: reducedMotion ? 'auto' : 'smooth',
        block: 'center'
      });
    }
  }

  function cancelReply() {
    if (state) state.reply = null;
    if (els.replyHint) els.replyHint.hidden = true;
    if (els.replyNick) els.replyNick.textContent = '';
    if (fields.text) fields.text.placeholder = '说点什么吧…';
  }

  function resetEditor() {
    if (fields.text) fields.text.value = '';
    updateCounter();
    cancelReply();
    setPreview(false);
  }

  function updateCounter() {
    if (!els.counter || !fields.text) return;
    els.counter.textContent = Array.from(fields.text.value).length + ' 字';
  }

  function setSending(sending) {
    if (state) state.sending = sending;
    if (!els.submit) return;

    els.submit.disabled = sending;
    els.submit.setAttribute('aria-busy', String(sending));
    var label = els.submit.querySelector('span');
    if (label) label.textContent = sending ? '发送中' : '发送';
  }

  function setStatus(message, isError) {
    if (!els.status) return;
    els.status.textContent = message;
    els.status.hidden = !message;
    els.status.classList.toggle('is-error', !!isError);
  }

  function showFormError(message, field) {
    setStatus(message, true);
    if (field && field.focus) field.focus();
  }

  function friendlySubmitError(error) {
    if (error && error.code && error.message) return error.message;
    return '发送失败，请稍后重试。';
  }

  // 评论者信息留在本机，下次打开文章自动回填；邮箱只用于取头像，不会展示给其他人
  function readUser() {
    try {
      var raw = localStorage.getItem(USER_KEY);
      return raw ? JSON.parse(raw) : null;
    } catch (e) {
      return null;
    }
  }

  function saveUser(user) {
    try {
      localStorage.setItem(USER_KEY, JSON.stringify(user));
    } catch (e) {
      /* 隐私模式下不可用，忽略 */
    }
  }

  function prefillUser() {
    if (!state || state.loggedIn) {
      updateCounter();
      return;
    }
    var saved = readUser();
    if (saved && fields.author && !fields.author.value && saved.nick) {
      fields.author.value = saved.nick;
    }
    if (saved && fields.mail && !fields.mail.value && saved.mail) {
      fields.mail.value = saved.mail;
    }
    if (saved && fields.url && !fields.url.value && saved.link) {
      fields.url.value = saved.link;
    }
    updateCounter();
    updateFormAvatar();
  }

  // -------------------------------------------------------------------------
  // 表单头像实时预览（按填写邮箱或登录用户）
  // -------------------------------------------------------------------------

  /** 与 PHP md5() 一致的 MD5，用作邮箱头像哈希 */
  function md5(input) {
    function add(x, y) {
      var lsw = (x & 0xffff) + (y & 0xffff);
      var msw = (x >> 16) + (y >> 16) + (lsw >> 16);
      return (msw << 16) | (lsw & 0xffff);
    }
    function rol(num, cnt) {
      return (num << cnt) | (num >>> (32 - cnt));
    }
    function cmn(q, a, b, x, s, t) {
      return add(rol(add(add(a, q), add(x, t)), s), b);
    }
    function ff(a, b, c, d, x, s, t) {
      return cmn((b & c) | (~b & d), a, b, x, s, t);
    }
    function gg(a, b, c, d, x, s, t) {
      return cmn((b & d) | (c & ~d), a, b, x, s, t);
    }
    function hh(a, b, c, d, x, s, t) {
      return cmn(b ^ c ^ d, a, b, x, s, t);
    }
    function ii(a, b, c, d, x, s, t) {
      return cmn(c ^ (b | ~d), a, b, x, s, t);
    }

    var str = unescape(encodeURIComponent(String(input)));
    var len = str.length;
    var words = [];
    for (var i = 0; i < len; i += 1) {
      words[i >> 2] = (words[i >> 2] | 0) | (str.charCodeAt(i) << ((i % 4) * 8));
    }
    words[len >> 2] = (words[len >> 2] | 0) | (0x80 << ((len % 4) * 8));
    var blockWords = (((len + 8) >> 6) + 1) * 16;
    words[blockWords - 2] = len * 8;
    words[blockWords - 1] = Math.floor(len / 0x20000000);

    var a = 1732584193;
    var b = -271733879;
    var c = -1732584194;
    var d = 271733878;

    for (var j = 0; j < blockWords; j += 16) {
      var oa = a, ob = b, oc = c, od = d;
      a = ff(a, b, c, d, words[j] | 0, 7, -680876936);
      d = ff(d, a, b, c, words[j + 1] | 0, 12, -389564586);
      c = ff(c, d, a, b, words[j + 2] | 0, 17, 606105819);
      b = ff(b, c, d, a, words[j + 3] | 0, 22, -1044525330);
      a = ff(a, b, c, d, words[j + 4] | 0, 7, -176418897);
      d = ff(d, a, b, c, words[j + 5] | 0, 12, 1200080426);
      c = ff(c, d, a, b, words[j + 6] | 0, 17, -1473231341);
      b = ff(b, c, d, a, words[j + 7] | 0, 22, -45705983);
      a = ff(a, b, c, d, words[j + 8] | 0, 7, 1770035416);
      d = ff(d, a, b, c, words[j + 9] | 0, 12, -1958414417);
      c = ff(c, d, a, b, words[j + 10] | 0, 17, -42063);
      b = ff(b, c, d, a, words[j + 11] | 0, 22, -1990404162);
      a = ff(a, b, c, d, words[j + 12] | 0, 7, 1804603682);
      d = ff(d, a, b, c, words[j + 13] | 0, 12, -40341101);
      c = ff(c, d, a, b, words[j + 14] | 0, 17, -1502002290);
      b = ff(b, c, d, a, words[j + 15] | 0, 22, 1236535329);

      a = gg(a, b, c, d, words[j + 1] | 0, 5, -165796510);
      d = gg(d, a, b, c, words[j + 6] | 0, 9, -1069501632);
      c = gg(c, d, a, b, words[j + 11] | 0, 14, 643717713);
      b = gg(b, c, d, a, words[j] | 0, 20, -373897302);
      a = gg(a, b, c, d, words[j + 5] | 0, 5, -701558691);
      d = gg(d, a, b, c, words[j + 10] | 0, 9, 38016083);
      c = gg(c, d, a, b, words[j + 15] | 0, 14, -660478335);
      b = gg(b, c, d, a, words[j + 4] | 0, 20, -405537848);
      a = gg(a, b, c, d, words[j + 9] | 0, 5, 568446438);
      d = gg(d, a, b, c, words[j + 14] | 0, 9, -1019803690);
      c = gg(c, d, a, b, words[j + 3] | 0, 14, -187363961);
      b = gg(b, c, d, a, words[j + 8] | 0, 20, 1163531501);
      a = gg(a, b, c, d, words[j + 13] | 0, 5, -1444681467);
      d = gg(d, a, b, c, words[j + 2] | 0, 9, -51403784);
      c = gg(c, d, a, b, words[j + 7] | 0, 14, 1735328473);
      b = gg(b, c, d, a, words[j + 12] | 0, 20, -1926607734);

      a = hh(a, b, c, d, words[j + 5] | 0, 4, -378558);
      d = hh(d, a, b, c, words[j + 8] | 0, 11, -2022574463);
      c = hh(c, d, a, b, words[j + 11] | 0, 16, 1839030562);
      b = hh(b, c, d, a, words[j + 14] | 0, 23, -35309556);
      a = hh(a, b, c, d, words[j + 1] | 0, 4, -1530992060);
      d = hh(d, a, b, c, words[j + 4] | 0, 11, 1272893353);
      c = hh(c, d, a, b, words[j + 7] | 0, 16, -155497632);
      b = hh(b, c, d, a, words[j + 10] | 0, 23, -1094730640);
      a = hh(a, b, c, d, words[j + 13] | 0, 4, 681279174);
      d = hh(d, a, b, c, words[j] | 0, 11, -358537222);
      c = hh(c, d, a, b, words[j + 3] | 0, 16, -722521979);
      b = hh(b, c, d, a, words[j + 6] | 0, 23, 76029189);
      a = hh(a, b, c, d, words[j + 9] | 0, 4, -640364487);
      d = hh(d, a, b, c, words[j + 12] | 0, 11, -421815835);
      c = hh(c, d, a, b, words[j + 15] | 0, 16, 530742520);
      b = hh(b, c, d, a, words[j + 2] | 0, 23, -995338651);

      a = ii(a, b, c, d, words[j] | 0, 6, -198630844);
      d = ii(d, a, b, c, words[j + 7] | 0, 10, 1126891415);
      c = ii(c, d, a, b, words[j + 14] | 0, 15, -1416354905);
      b = ii(b, c, d, a, words[j + 5] | 0, 21, -57434055);
      a = ii(a, b, c, d, words[j + 12] | 0, 6, 1700485571);
      d = ii(d, a, b, c, words[j + 3] | 0, 10, -1894986606);
      c = ii(c, d, a, b, words[j + 10] | 0, 15, -1051523);
      b = ii(b, c, d, a, words[j + 1] | 0, 21, -2054922799);
      a = ii(a, b, c, d, words[j + 8] | 0, 6, 1873313359);
      d = ii(d, a, b, c, words[j + 15] | 0, 10, -30611744);
      c = ii(c, d, a, b, words[j + 6] | 0, 15, -1560198380);
      b = ii(b, c, d, a, words[j + 13] | 0, 21, 1309151649);
      a = ii(a, b, c, d, words[j + 4] | 0, 6, -145523070);
      d = ii(d, a, b, c, words[j + 11] | 0, 10, -1120210379);
      c = ii(c, d, a, b, words[j + 2] | 0, 15, 718787259);
      b = ii(b, c, d, a, words[j + 9] | 0, 21, -343485551);

      a = add(a, oa);
      b = add(b, ob);
      c = add(c, oc);
      d = add(d, od);
    }

    function hex(num) {
      var out = '';
      for (var k = 0; k < 4; k += 1) {
        out += ('0' + ((num >> (k * 8)) & 0xff).toString(16)).slice(-2);
      }
      return out;
    }
    return hex(a) + hex(b) + hex(c) + hex(d);
  }

  /** 按当前邮箱配置生成头像地址，规则与 PHP begonia_avatar_url() 一致 */
  function avatarUrlForMail(mail) {
    if (!state || !state.avatarEnabled) return '';
    var normalized = String(mail || '').trim().toLowerCase();
    if (!normalized) return '';

    if (state.avatarQq) {
      var qq = normalized.match(/^([0-9]+)@qq\.com$/);
      if (qq) return 'https://q.qlogo.cn/g?b=qq&nk=' + qq[1] + '&s=100';
    }

    if (!state.avatarBase) return '';
    var url = state.avatarBase + md5(normalized);
    // 显示尺寸 40px，但按 100px 请求，避免高分屏缩放时模糊
    var query = 's=100';
    if (state.avatarDefault) {
      query += '&d=' + encodeURIComponent(state.avatarDefault);
    }
    if (state.avatarParams) {
      query += '&' + state.avatarParams;
    }
    return url + '?' + query;
  }

  function setFormAvatarPlaceholder() {
    if (!els.formAvatar) return;
    els.formAvatar.textContent = '';
    els.formAvatar.appendChild(create('i', 'fa-solid fa-user'));
  }

  function bindFormAvatarImageError(img) {
    img.addEventListener('error', function () {
      if (!els.formAvatar || img.parentNode !== els.formAvatar) return;
      setFormAvatarPlaceholder();
    }, { once: true });
  }

  function updateFormAvatar() {
    if (!state || state.loggedIn || !els.formAvatar) return;
    var url = avatarUrlForMail(fields.mail ? fields.mail.value : '');
    if (url === state.formAvatarUrl) return;
    state.formAvatarUrl = url;

    if (!url) {
      setFormAvatarPlaceholder();
      return;
    }

    els.formAvatar.textContent = '';
    var img = document.createElement('img');
    img.src = url;
    img.alt = '';
    img.width = 40;
    img.height = 40;
    bindFormAvatarImageError(img);
    els.formAvatar.appendChild(img);
  }

  function scheduleFormAvatar() {
    if (avatarTimer) clearTimeout(avatarTimer);
    avatarTimer = setTimeout(function () {
      avatarTimer = null;
      updateFormAvatar();
    }, 200);
  }

  // -------------------------------------------------------------------------
  // 动态列表页：每条动态下的最新评论预览
  // -------------------------------------------------------------------------

  function flattenComments(comments) {
    var flat = [];
    (comments || []).forEach(function (comment) {
      flat.push(comment);
      if (Array.isArray(comment.replies)) {
        comment.replies.forEach(function (reply) {
          flat.push(reply);
        });
      }
    });
    return flat;
  }

  function commentText(html) {
    var holder = null;
    try {
      holder = new DOMParser().parseFromString(String(html || ''), 'text/html').body;
    } catch (error) {
      holder = null;
    }

    if (!holder) {
      return String(html || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
    }

    Array.prototype.forEach.call(holder.querySelectorAll('script, style'), function (node) {
      node.remove();
    });
    Array.prototype.forEach.call(holder.querySelectorAll('br'), function (node) {
      node.replaceWith(document.createTextNode(' '));
    });
    Array.prototype.forEach.call(
      holder.querySelectorAll('p, div, li, blockquote, pre, h1, h2, h3, h4, h5, h6, tr'),
      function (node) {
        node.appendChild(document.createTextNode(' '));
      }
    );

    var text = (holder.textContent || '').replace(/\s+/g, ' ').trim();
    if (!text && holder.querySelector('img')) text = '[图片]';
    return text;
  }

  function renderMomentPreview(box, comments) {
    var items = flattenComments(comments)
      .sort(function (a, b) {
        return (Number(b && b.created) || 0) - (Number(a && a.created) || 0);
      })
      .slice(0, 5);
    if (!items.length) return;

    box.textContent = '';
    items.forEach(function (comment) {
      var row = document.createElement('div');
      row.className = 'moment-comment';
      row.appendChild(create('span', 'moment-comment-user', comment.author || '匿名'));
      if (comment.role_label) {
        row.appendChild(create('span', 'moment-comment-role', comment.role_label));
      }
      row.appendChild(document.createTextNode('：'));
      row.appendChild(create('span', 'moment-comment-text', commentText(comment.content_html)));
      box.appendChild(row);
    });
    box.hidden = false;
  }

  function initMomentPreviews() {
    var boxes = document.querySelectorAll('[data-moment-comments]');
    if (!boxes.length) return;

    var token = momentToken;
    Array.prototype.forEach.call(boxes, function (box) {
      if (box.dataset.momentBound === 'true') return;
      box.dataset.momentBound = 'true';

      var cid = parseInt(box.getAttribute('data-comment-cid'), 10) || 0;
      var count = parseInt(box.getAttribute('data-comment-count'), 10) || 0;
      if (cid <= 0 || count <= 0) return;

      var query = '?cid=' + encodeURIComponent(cid) +
        '&page=1&page_size=10&sort=newest';
      request('GET', '/comments' + query).then(function (result) {
        if (token !== momentToken || !box.isConnected) return;
        renderMomentPreview(box, result.comments || []);
      }, function (error) {
        console.warn('[comments] 动态评论预览加载失败', error);
      });
    });
  }

  // -------------------------------------------------------------------------
  // 小工具
  // -------------------------------------------------------------------------

  function create(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined && text !== null) node.textContent = text;
    return node;
  }

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, function (ch) {
      return {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
      }[ch];
    });
  }

  /** 千分位逗号：文章页评论总数等局部数字用，不折成 k / M */
  function formatCount(value) {
    var number = Math.max(0, Math.floor(Number(value) || 0));
    return String(number).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
  }

  function relativeTime(ms) {
    var seconds = Math.max(0, Math.floor((Date.now() - ms) / 1000));

    if (seconds < 60) return '刚刚';
    if (seconds < 3600) return Math.floor(seconds / 60) + ' 分钟前';
    if (seconds < 86400) return Math.floor(seconds / 3600) + ' 小时前';
    if (seconds < 604800) return Math.floor(seconds / 86400) + ' 天前';
    return formatDate(ms);
  }

  function relativeTimeFromIso(iso) {
    var ms = Date.parse(iso);
    return isNaN(ms) ? '' : relativeTime(ms);
  }

  function formatDate(ms) {
    var date = new Date(ms);
    return date.getFullYear() + '年' + (date.getMonth() + 1) + '月' + date.getDate() + '日';
  }

  // 评论里的相对时间在页面停留时也要继续走，每分钟重算一次
  function refreshTimes() {
    if (!state || !els.list || !els.list.isConnected) return;
    var times = els.list.querySelectorAll('time[datetime]');
    Array.prototype.forEach.call(times, function (time) {
      var ms = Date.parse(time.getAttribute('datetime'));
      if (!isNaN(ms)) time.textContent = relativeTime(ms);
    });
  }

  // -------------------------------------------------------------------------
  // 启动
  // -------------------------------------------------------------------------

  function init() {
    var next = document.querySelector('[data-post-comments]');

    // 同一份 DOM 重复 init：保留现有状态，不重复绑事件
    if (next && next.dataset.commentBound === 'true') {
      initMomentPreviews();
      return;
    }

    teardown();

    if (next) {
      next.dataset.commentBound = 'true';
      section = next;
      if (setup()) {
        bindSort();
        bindRefresh();
        bindForm();
        prefillUser();
        updateCounter();
        syncSortButtons();
        renderPager();

        if (window.location.hash) {
          var match = window.location.hash.match(/^#comment-([0-9]+)$/);
          if (match) focusComment(match[1]);
        }
        timesTimer = setInterval(refreshTimes, 60000);
      }
    }

    initMomentPreviews();
  }

  // 无评论区页面也导出 init：Swup 每次 page:view 都会调它来 teardown 旧状态
  window.inalineCommentInit = init;
  init();
})();
