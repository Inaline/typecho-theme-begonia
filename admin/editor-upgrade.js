/**
 * 文章 / 独立页面编辑页编辑器增强：行号与自动折行 / 横向滚动切换
 *
 *   · 在 Markdown 工具栏右侧（「撰写 / 预览」切换标签旁）追加「自动折行 / 横向滚动」切换按钮；
 *     站点关闭 Markdown 时没有工具栏，改为在正文输入框上方生成一条独立的小工具栏
 *   · 在正文输入框左侧显示行号：自动折行时按每个逻辑行实际占用的视觉行数撑开编号高度
 *     （续行留空），横向滚动时每个逻辑行占一行；行号随输入框滚动同步
 *   · 折行偏好保存在 localStorage，下次打开编辑页沿用；默认自动折行（与原生一致）
 *   · 通过重写输入框实例的 value 赋值入口捕获脚本写入（动态回填正文、插入友链位置等），
 *     并监听输入事件与尺寸变化（拖拽调高、窗口缩放、全屏切换），保持行号与布局同步
 *   · 兼容全屏编辑、预览模式与页面编辑页的「动态页」模式（隐藏正文时随父容器一起隐藏）
 */
(function () {
    'use strict';

    var STORAGE_KEY = 'begonia-editor-wrap';
    var LABEL_TO_SCROLL = '切换为横向滚动';
    var LABEL_TO_WRAP = '切换为自动折行';

    var ICON_WRAP = '<svg class="begonia-editor-icon begonia-editor-icon--wrap" viewBox="0 0 16 16"'
        + ' width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.4"'
        + ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        + '<path d="M2.5 4h11"/>'
        + '<path d="M2.5 7.5h8a2.25 2.25 0 0 1 0 4.5H7"/>'
        + '<path d="M8.7 10.4 7 12l1.7 1.6"/>'
        + '<path d="M2.5 12h2.5"/>'
        + '</svg>';

    var ICON_NOWRAP = '<svg class="begonia-editor-icon begonia-editor-icon--nowrap" viewBox="0 0 16 16"'
        + ' width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.4"'
        + ' stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        + '<path d="M2.5 4h11"/>'
        + '<path d="M2.5 8h11"/>'
        + '<path d="M11.2 5.8 13.4 8l-2.2 2.2"/>'
        + '<path d="M2.5 12h11"/>'
        + '</svg>';

    var FONT_PROPS = ['fontFamily', 'fontSize', 'fontWeight', 'fontStyle', 'lineHeight', 'letterSpacing', 'wordSpacing', 'textTransform'];

    function readWrapPreference() {
        try {
            var value = window.localStorage.getItem(STORAGE_KEY);
            if (value === 'off') return false;
            if (value === 'on') return true;
        } catch (e) {
            // 浏览器禁用本地存储时使用默认值
        }
        return true;
    }

    function saveWrapPreference(on) {
        try {
            window.localStorage.setItem(STORAGE_KEY, on ? 'on' : 'off');
        } catch (e) {
            // ignore
        }
    }

    function createElement(tag, className) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        return node;
    }

    function setStyleIfChanged(node, prop, value) {
        if (!value && value !== '') return;
        if (node.style[prop] !== value) {
            node.style[prop] = value;
        }
    }

    function copyTextMetrics(target, style) {
        FONT_PROPS.forEach(function (prop) {
            setStyleIfChanged(target, prop, style[prop]);
        });
        try {
            setStyleIfChanged(target, 'tabSize', style.tabSize);
        } catch (e) {
            // 老浏览器不支持 tab-size
        }
    }

    function initEditor(form, textarea) {
        if (textarea.getAttribute('data-begonia-editor-upgrade') === 'true') {
            return;
        }
        textarea.setAttribute('data-begonia-editor-upgrade', 'true');

        var wrapOn = readWrapPreference();
        var lineNodes = [];
        var renderedHeights = [];
        var cache = { value: null, width: -1, heights: null };
        var frame = 0;

        /* ---------- 结构：行号栏 + 输入框 ---------- */

        var wrapper = createElement('span', 'begonia-editor-field');
        var gutter = createElement('span', 'begonia-editor-gutter');
        gutter.setAttribute('aria-hidden', 'true');
        var linesBox = createElement('span', 'begonia-editor-lines');
        gutter.appendChild(linesBox);
        textarea.parentNode.insertBefore(wrapper, textarea);
        wrapper.appendChild(gutter);
        wrapper.appendChild(textarea);

        var mirror = createElement('span', 'begonia-editor-mirror');
        mirror.setAttribute('aria-hidden', 'true');
        document.body.appendChild(mirror);

        /* ---------- 折行切换按钮 ---------- */

        var tool = createElement('span', 'begonia-editor-tool');
        var button = createElement('button', 'begonia-editor-tool-btn');
        button.type = 'button';
        button.innerHTML = ICON_WRAP + ICON_NOWRAP;
        tool.appendChild(button);

        var bar = form.querySelector('#wmd-button-bar');
        if (bar) {
            // 放在「撰写 / 预览」切换标签左侧，窄屏下不会随工具栏按钮行折行被遮挡
            var editTab = bar.querySelector('.wmd-edittab');
            if (editTab) {
                bar.insertBefore(tool, editTab);
            } else {
                bar.appendChild(tool);
            }
        } else {
            var standalone = createElement('span', 'begonia-editor-standalone-bar');
            standalone.appendChild(tool);
            wrapper.parentNode.insertBefore(standalone, wrapper);
        }

        /* ---------- 行号渲染与尺寸测量 ---------- */

        function resolveLineHeight(style) {
            var value = parseFloat(style.lineHeight);
            if (isFinite(value) && value > 0) {
                return value;
            }
            copyTextMetrics(mirror, style);
            mirror.style.whiteSpace = 'pre';
            mirror.style.width = 'auto';
            mirror.textContent = '';
            var probe = createElement('span', 'begonia-editor-mirror-line');
            probe.textContent = '\u200b';
            mirror.appendChild(probe);
            var height = probe.getBoundingClientRect().height;
            mirror.textContent = '';
            if (height > 0) {
                return height;
            }
            var fontSize = parseFloat(style.fontSize);
            return (isFinite(fontSize) && fontSize > 0 ? fontSize : 14) * 1.5;
        }

        function measureHeights(lines, width, style) {
            copyTextMetrics(mirror, style);
            mirror.style.whiteSpace = 'pre-wrap';
            setStyleIfChanged(mirror, 'overflowWrap', style.overflowWrap || style.wordWrap || 'break-word');
            setStyleIfChanged(mirror, 'wordBreak', style.wordBreak || 'normal');
            mirror.style.width = Math.max(0, width) + 'px';
            mirror.textContent = '';

            var fragment = document.createDocumentFragment();
            var nodes = [];
            for (var i = 0; i < lines.length; i++) {
                var lineNode = createElement('span', 'begonia-editor-mirror-line');
                lineNode.textContent = lines[i] === '' ? '\u200b' : lines[i];
                fragment.appendChild(lineNode);
                nodes.push(lineNode);
            }
            mirror.appendChild(fragment);

            var heights = [];
            for (var j = 0; j < nodes.length; j++) {
                heights.push(nodes[j].getBoundingClientRect().height);
            }
            mirror.textContent = '';
            return heights;
        }

        function renderLines(count, heights, lineHeight) {
            if (lineNodes.length !== count) {
                linesBox.textContent = '';
                lineNodes = [];
                renderedHeights = [];
                var fragment = document.createDocumentFragment();
                for (var i = 0; i < count; i++) {
                    var node = createElement('span', 'begonia-editor-line');
                    node.textContent = String(i + 1);
                    fragment.appendChild(node);
                    lineNodes.push(node);
                }
                linesBox.appendChild(fragment);
            }
            for (var j = 0; j < lineNodes.length; j++) {
                var height = heights ? heights[j] : lineHeight;
                if (!(height > 0)) {
                    height = lineHeight;
                }
                if (renderedHeights[j] !== height) {
                    lineNodes[j].style.height = height + 'px';
                    renderedHeights[j] = height;
                }
            }
        }

        function syncGutterHeight() {
            var height = textarea.offsetHeight;
            if (height > 0) {
                gutter.style.height = height + 'px';
            }
        }

        function syncScroll() {
            gutter.scrollTop = textarea.scrollTop;
        }

        function refresh() {
            if (textarea.getClientRects().length === 0) {
                // 预览模式、动态页模板等隐藏状态下不测量
                return;
            }

            var style = window.getComputedStyle(textarea);
            copyTextMetrics(gutter, style);
            var lineHeight = resolveLineHeight(style);
            var width = textarea.clientWidth
                - (parseFloat(style.paddingLeft) || 0)
                - (parseFloat(style.paddingRight) || 0);
            if (width < 0) {
                width = 0;
            }

            var value = textarea.value;
            var lines = value.split('\n');
            var heights = null;

            if (wrapOn) {
                if (cache.value !== value || cache.width !== width || !cache.heights || cache.heights.length !== lines.length) {
                    cache.heights = measureHeights(lines, width, style);
                    cache.value = value;
                    cache.width = width;
                }
                heights = cache.heights;
            } else {
                cache.value = null;
                cache.width = -1;
                cache.heights = null;
            }

            renderLines(lines.length, heights, lineHeight);
            syncGutterHeight();
            syncScroll();
            wrapper.style.setProperty('--begonia-editor-gutter-width', gutter.offsetWidth + 'px');
        }

        function scheduleRefresh() {
            if (frame) return;
            frame = window.requestAnimationFrame(function () {
                frame = 0;
                refresh();
            });
        }

        /* ---------- 折行状态 ---------- */

        function applyWrapState() {
            if (wrapOn) {
                textarea.classList.remove('begonia-editor-nowrap');
                textarea.removeAttribute('wrap');
                button.classList.remove('is-nowrap');
                button.setAttribute('aria-pressed', 'true');
                button.setAttribute('aria-label', LABEL_TO_SCROLL);
                button.title = LABEL_TO_SCROLL;
            } else {
                textarea.classList.add('begonia-editor-nowrap');
                textarea.setAttribute('wrap', 'off');
                button.classList.add('is-nowrap');
                button.setAttribute('aria-pressed', 'false');
                button.setAttribute('aria-label', LABEL_TO_WRAP);
                button.title = LABEL_TO_WRAP;
            }
        }

        function focusTextarea() {
            try {
                textarea.focus({ preventScroll: true });
            } catch (e) {
                textarea.focus();
            }
        }

        button.addEventListener('click', function () {
            wrapOn = !wrapOn;
            saveWrapPreference(wrapOn);
            cache.value = null;
            cache.width = -1;
            cache.heights = null;
            applyWrapState();
            refresh();
            focusTextarea();
        });

        /* ---------- 事件与监听 ---------- */

        textarea.addEventListener('input', scheduleRefresh);
        textarea.addEventListener('change', scheduleRefresh);
        textarea.addEventListener('scroll', syncScroll, { passive: true });

        gutter.addEventListener('mousedown', function (event) {
            event.preventDefault();
        });
        gutter.addEventListener('click', focusTextarea);

        // 捕获脚本直接写入 textarea.value（动态回填正文、插入占位符等）
        (function hookValueSetter() {
            var descriptor = Object.getOwnPropertyDescriptor(window.HTMLTextAreaElement.prototype, 'value');
            if (!descriptor || typeof descriptor.set !== 'function') {
                return;
            }
            try {
                Object.defineProperty(textarea, 'value', {
                    configurable: true,
                    get: function () {
                        return descriptor.get.call(this);
                    },
                    set: function (value) {
                        descriptor.set.call(this, value);
                        scheduleRefresh();
                    }
                });
            } catch (e) {
                // 无法重写时至少仍可靠输入事件刷新
            }
        })();

        if (typeof window.ResizeObserver === 'function') {
            var resizeObserver = new ResizeObserver(function () {
                scheduleRefresh();
            });
            resizeObserver.observe(textarea);
        } else {
            window.addEventListener('resize', scheduleRefresh);
        }

        if (typeof window.MutationObserver === 'function') {
            // 全屏切换会改动 body 的 class
            var bodyWatcher = new MutationObserver(function () {
                scheduleRefresh();
            });
            bodyWatcher.observe(document.body, { attributes: true, attributeFilter: ['class'] });
        }

        applyWrapState();
        refresh();
    }

    function init() {
        var forms = document.querySelectorAll('form.typecho-post-area');
        Array.prototype.forEach.call(forms, function (form) {
            var textarea = form.querySelector('#text');
            if (textarea) {
                initEditor(form, textarea);
            }
        });
    }

    // 使用 jQuery ready：保证在 editor-js.php 的 ready 回调构建 Markdown 工具栏之后执行
    if (typeof window.jQuery === 'function') {
        window.jQuery(init);
    } else if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
