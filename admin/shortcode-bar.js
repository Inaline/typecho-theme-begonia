/**
 * 文章 / 独立页面编辑页：短代码标签栏与可视化插入弹窗
 *
 *   · 在 Typecho 原生 Markdown 工具栏（#wmd-button-bar）追加第二行短代码按钮，
 *     与原生工具图标同样的悬浮底色、无边框无文字，仅显示图标；点击后在弹窗中填写参数并插入正文
 *   · 内置短代码提供可视化表单：
 *       checkbox 勾选状态 / 朗读文字
 *       bilibili 视频链接或 BV / av 号（自动识别链接中的编号与分 P）、分 P、标题与播放选项
 *       tabs     多个标签页（名称、图标、内容），支持增删与调整顺序
 *       notice   类型、标题（可隐藏）、图标与内容
 *     图标选择复用 admin/icon-picker.js（候选网格 + 可手工填写 Font Awesome 图标类名）；
 *     其他已注册的短代码按服务端提供的参数定义生成通用表单
 *   · 选中的正文会自动填入提示块正文或第一个标签页内容；成对短代码按块级插入并补齐上下空行，
 *     非成对短代码在当前光标处插入；插入后聚焦正文并触发 input 事件（行号、预览与自动保存同步）
 *   · 仅在启用 Markdown 的编辑表单显示（表单已有隐藏的 markdown 标记）；编辑旧版非 Markdown
 *     内容时，点击「是」转换为 Markdown 后再显示；预览标签页、全屏与「动态页」模板下随编辑器隐藏
 *   · 图标使用 Font Awesome 6（样式由服务端在编辑页加载）
 */
(function () {
    'use strict';

    var config = window.begoniaShortcodes || {};
    var SHORTCODES = (config.shortcodes && typeof config.shortcodes === 'object' && !Array.isArray(config.shortcodes))
        ? config.shortcodes
        : {};

    var DEFAULT_NOTICE_TYPES = [
        { value: 'note', label: '备注', icon: 'fa-solid fa-circle-info' },
        { value: 'tip', label: '提示', icon: 'fa-solid fa-lightbulb' },
        { value: 'important', label: '重要', icon: 'fa-solid fa-circle-exclamation' },
        { value: 'warning', label: '警告', icon: 'fa-solid fa-triangle-exclamation' },
        { value: 'caution', label: '危险', icon: 'fa-solid fa-circle-xmark' }
    ];
    var NOTICE_TYPES = Array.isArray(config.noticeTypes) && config.noticeTypes.length
        ? config.noticeTypes
        : DEFAULT_NOTICE_TYPES;

    var BUILTIN_ORDER = ['checkbox', 'bilibili', 'tabs', 'notice'];
    var BUILTIN_UI = {
        checkbox: {
            label: '复选框',
            icon: 'fa-regular fa-square-check',
            description: '在正文中插入一个小方框，可勾选或留空'
        },
        bilibili: {
            label: 'B 站视频',
            icon: 'fa-brands fa-bilibili',
            description: '在正文中嵌入 B 站视频'
        },
        tabs: {
            label: '标签页',
            icon: 'fa-solid fa-table-columns',
            description: '把内容整理成可切换的标签页'
        },
        notice: {
            label: '提示块',
            icon: 'fa-solid fa-circle-info',
            description: '插入提示、说明或警告等醒目内容'
        }
    };

    var CN_NUMBERS = ['一', '二', '三', '四', '五', '六', '七', '八', '九', '十'];
    var uidSeq = 0;

    /* ---------- 通用小工具 ---------- */

    function createElement(tag, className) {
        var node = document.createElement(tag);
        if (className) node.className = className;
        return node;
    }

    function setHidden(node, hidden) {
        if (!node) return;
        node.hidden = !!hidden;
        node.classList.toggle('begonia-is-hidden', !!hidden);
    }

    function nextId(prefix) {
        uidSeq += 1;
        return 'begonia-sc-' + prefix + '-' + uidSeq;
    }

    function noticeTypeMeta(value) {
        for (var i = 0; i < NOTICE_TYPES.length; i++) {
            if (NOTICE_TYPES[i] && NOTICE_TYPES[i].value === value) {
                return NOTICE_TYPES[i];
            }
        }
        return NOTICE_TYPES[0] || DEFAULT_NOTICE_TYPES[0];
    }

    function defaultTabName(index) {
        if (index >= 1 && index <= CN_NUMBERS.length) {
            return '标签' + CN_NUMBERS[index - 1];
        }
        return '标签 ' + index;
    }

    function normalizeContent(text) {
        return String(text == null ? '' : text)
            .replace(/\r\n?/g, '\n')
            .replace(/^\n+/, '')
            .replace(/\s+$/, '');
    }

    /**
     * 转义短代码命名参数的引号值：反斜杠与双引号前加反斜杠，换行替换为空格
     */
    function escapeArg(value) {
        return String(value == null ? '' : value)
            .replace(/\r\n?|\n/g, ' ')
            .trim()
            .replace(/\\/g, '\\\\')
            .replace(/"/g, '\\"');
    }

    function captureSelection(textarea) {
        var value = String(textarea.value || '');
        var start = typeof textarea.selectionStart === 'number' ? textarea.selectionStart : value.length;
        var end = typeof textarea.selectionEnd === 'number' ? textarea.selectionEnd : start;
        if (start > end) {
            var tmp = start;
            start = end;
            end = tmp;
        }
        start = Math.max(0, Math.min(start, value.length));
        end = Math.max(start, Math.min(end, value.length));
        return { start: start, end: end, text: value.slice(start, end) };
    }

    function restoreSelection(textarea, selection) {
        if (!textarea) return;
        textarea.focus();
        if (textarea.setSelectionRange) {
            try {
                var length = String(textarea.value || '').length;
                textarea.setSelectionRange(Math.min(selection.start, length), Math.min(selection.end, length));
            } catch (e) {
                // ignore
            }
        }
    }

    function makeTarget(textarea) {
        var selection = captureSelection(textarea);
        return {
            textarea: textarea,
            selection: selection,
            restore: function () {
                restoreSelection(textarea, selection);
            }
        };
    }

    function dispatchInput(textarea) {
        var event;
        try {
            event = new Event('input', { bubbles: true });
        } catch (e) {
            event = document.createEvent('Event');
            event.initEvent('input', true, true);
        }
        textarea.dispatchEvent(event);
    }

    function blockPadding(before, after) {
        var prefix = '';
        if (before !== '') {
            if (/\n[ \t]*\n$/.test(before)) {
                prefix = '';
            } else if (/\n$/.test(before)) {
                prefix = '\n';
            } else {
                prefix = '\n\n';
            }
        }
        var suffix;
        if (after === '') {
            suffix = '\n\n';
        } else if (/^[ \t]*\n[ \t]*\n/.test(after)) {
            suffix = '';
        } else if (/^\n/.test(after)) {
            suffix = '\n';
        } else {
            suffix = '\n\n';
        }
        return { prefix: prefix, suffix: suffix };
    }

    /**
     * 把生成的短代码写入正文，并把光标移到短代码之后（块级短代码补齐上下空行）
     */
    function insertShortcode(textarea, selection, snippet, options) {
        options = options || {};
        var value = String(textarea.value || '');
        var start = Math.max(0, Math.min(selection.start, value.length));
        var end = Math.max(start, Math.min(selection.end, value.length));
        var before = value.slice(0, start);
        var after = value.slice(end);

        var prefix = '';
        var suffix = '';
        if (options.block) {
            var pad = blockPadding(before, after);
            prefix = pad.prefix;
            suffix = pad.suffix;
        }

        var inserted = prefix + snippet + suffix;
        var caret = start + inserted.length;
        var nextValue = before + inserted + after;
        if (options.block && nextValue.charAt(caret) === '\n') {
            caret += 1;
        }

        textarea.value = nextValue;
        textarea.focus();
        if (textarea.setSelectionRange) {
            try {
                textarea.setSelectionRange(caret, caret);
            } catch (e) {
                // ignore
            }
        }
        dispatchInput(textarea);
    }

    /* ---------- 弹窗表单控件 ---------- */

    function createField(labelText, control, description, forId) {
        var field = createElement('div', 'begonia-sc-field');
        var label = document.createElement('label');
        label.className = 'begonia-sc-label';
        if (forId) {
            label.setAttribute('for', forId);
        }
        label.textContent = labelText;
        field.appendChild(label);
        field.appendChild(control);
        if (description) {
            var desc = createElement('p', 'begonia-sc-desc');
            desc.textContent = description;
            field.appendChild(desc);
        }
        return field;
    }

    function createTextInput(id, placeholder, value) {
        var input = document.createElement('input');
        input.className = 'text w-100';
        input.type = 'text';
        input.autocomplete = 'off';
        if (id) input.id = id;
        if (placeholder) input.placeholder = placeholder;
        if (value != null) input.value = String(value);
        return input;
    }

    function createNumberInput(id, placeholder, value, min) {
        var input = document.createElement('input');
        input.className = 'text w-100';
        input.type = 'number';
        input.step = '1';
        if (min != null) input.min = String(min);
        if (id) input.id = id;
        if (placeholder) input.placeholder = placeholder;
        if (value != null) input.value = String(value);
        return input;
    }

    function createTextarea(id, placeholder, rows, value) {
        var area = document.createElement('textarea');
        area.className = 'text w-100 mono begonia-sc-textarea';
        if (id) area.id = id;
        area.rows = rows || 4;
        if (placeholder) area.placeholder = placeholder;
        if (value != null) area.value = String(value);
        return area;
    }

    function createCheckRow(labelText, checked) {
        var row = createElement('label', 'begonia-sc-check');
        var input = document.createElement('input');
        input.type = 'checkbox';
        input.checked = !!checked;
        var text = document.createElement('span');
        text.textContent = labelText;
        row.appendChild(input);
        row.appendChild(text);
        return { el: row, input: input, text: text };
    }

    /**
     * 图标选择器：使用后台共享的 admin/icon-picker.js（预览 + 手写类名输入框 + 候选网格）
     * 脚本未加载时退回为仅手写类名的输入框，保证弹窗仍可完成插入
     */
    function createIconPicker(options) {
        options = options || {};
        if (window.begoniaIconPicker && typeof window.begoniaIconPicker.create === 'function') {
            return window.begoniaIconPicker.create(options);
        }
        var wrap = createElement('div', 'begonia-icon-picker');
        var input = createTextInput('', options.placeholder || '选择或填写图标类名', options.value || '');
        input.className = 'text begonia-icon-input';
        wrap.appendChild(input);
        return {
            el: wrap,
            getValue: function () {
                return String(input.value || '').replace(/\s+/g, ' ').trim();
            },
            setFallbackIcon: function () {}
        };
    }

    /* ---------- 弹窗框架 ---------- */

    function openDialog(options) {
        options = options || {};

        var overlay = createElement('div', 'begonia-sc-overlay');
        var dialog = createElement('div', 'begonia-sc-dialog');
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        var titleId = nextId('dialog-title');
        dialog.setAttribute('aria-labelledby', titleId);

        var header = createElement('div', 'begonia-sc-header');
        var heading = createElement('h2', 'begonia-sc-title');
        heading.id = titleId;
        if (options.icon) {
            var headingIcon = document.createElement('i');
            headingIcon.className = options.icon;
            headingIcon.setAttribute('aria-hidden', 'true');
            heading.appendChild(headingIcon);
        }
        var headingText = document.createElement('span');
        headingText.textContent = options.title || '插入短代码';
        heading.appendChild(headingText);
        var closeBtn = createElement('button', 'begonia-sc-close');
        closeBtn.type = 'button';
        closeBtn.setAttribute('aria-label', '关闭');
        closeBtn.title = '关闭';
        closeBtn.innerHTML = '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
        header.appendChild(heading);
        header.appendChild(closeBtn);
        dialog.appendChild(header);

        var body = createElement('div', 'begonia-sc-body');
        dialog.appendChild(body);

        var footer = createElement('div', 'begonia-sc-footer');
        var error = createElement('p', 'begonia-sc-error');
        error.setAttribute('role', 'alert');
        setHidden(error, true);
        var cancelBtn = createElement('button', 'btn begonia-sc-cancel');
        cancelBtn.type = 'button';
        cancelBtn.textContent = '取消';
        var insertBtn = createElement('button', 'btn primary begonia-sc-insert');
        insertBtn.type = 'button';
        insertBtn.textContent = '插入';
        footer.appendChild(error);
        footer.appendChild(cancelBtn);
        footer.appendChild(insertBtn);
        dialog.appendChild(footer);

        overlay.appendChild(dialog);
        document.body.appendChild(overlay);
        document.body.classList.add('begonia-sc-open');

        var closed = false;

        function showError(message) {
            error.textContent = message || '';
            setHidden(error, !message);
        }

        function clearError() {
            showError('');
        }

        function focusableNodes() {
            var candidates = dialog.querySelectorAll('button, input, select, textarea, [href], [tabindex]:not([tabindex="-1"])');
            var visible = [];
            for (var i = 0; i < candidates.length; i++) {
                var node = candidates[i];
                if (node.disabled || node.type === 'hidden') continue;
                if (node.getClientRects().length === 0) continue;
                visible.push(node);
            }
            return visible;
        }

        function close(inserted) {
            if (closed) return;
            closed = true;
            document.removeEventListener('keydown', onKeydown, true);
            if (overlay.parentNode) {
                overlay.parentNode.removeChild(overlay);
            }
            document.body.classList.remove('begonia-sc-open');
            if (!inserted && typeof options.onCancel === 'function') {
                options.onCancel();
            }
        }

        function onKeydown(event) {
            var key = event.key || '';
            if (key === 'Escape' || key === 'Esc' || event.keyCode === 27) {
                event.preventDefault();
                event.stopPropagation();
                close(false);
                return;
            }
            if (key !== 'Tab' && event.keyCode !== 9) return;
            var list = focusableNodes();
            if (!list.length) {
                event.preventDefault();
                return;
            }
            var first = list[0];
            var last = list[list.length - 1];
            var current = document.activeElement;
            if (!dialog.contains(current)) {
                event.preventDefault();
                first.focus();
                return;
            }
            if (event.shiftKey) {
                if (current === first) {
                    event.preventDefault();
                    last.focus();
                }
            } else if (current === last) {
                event.preventDefault();
                first.focus();
            }
        }

        var api = {
            body: body,
            insertButton: insertBtn,
            showError: showError,
            clearError: clearError
        };

        document.addEventListener('keydown', onKeydown, true);
        overlay.addEventListener('mousedown', function (event) {
            if (event.target === overlay) {
                close(false);
            }
        });
        closeBtn.addEventListener('click', function () {
            close(false);
        });
        cancelBtn.addEventListener('click', function () {
            close(false);
        });
        insertBtn.addEventListener('click', function () {
            if (closed) return;
            if (typeof options.onInsert === 'function') {
                var result = options.onInsert(api);
                if (result === false) return;
            }
            close(true);
        });
        body.addEventListener('input', clearError);
        body.addEventListener('change', clearError);

        if (typeof options.build === 'function') {
            options.build(body, api);
        }

        var initial = body.querySelector('input[type="text"], input[type="number"], select, textarea');
        if (initial && initial.getClientRects().length > 0) {
            initial.focus();
        } else {
            insertBtn.focus();
        }
    }

    /* ---------- 复选框 ---------- */

    function openCheckboxDialog(target) {
        var stateRow = null;
        var labelInput = null;

        openDialog({
            title: '插入复选框',
            icon: BUILTIN_UI.checkbox.icon,
            build: function (body) {
                stateRow = createCheckRow('插入时处于勾选状态', false);
                var stateField = createElement('div', 'begonia-sc-field');
                stateField.appendChild(stateRow.el);
                var stateDesc = createElement('p', 'begonia-sc-desc');
                stateDesc.textContent = '不勾选时显示为未完成的小方框。';
                stateField.appendChild(stateDesc);
                body.appendChild(stateField);

                var labelId = nextId('checkbox-label');
                labelInput = createTextInput(labelId, '例如：已完成', '');
                body.appendChild(createField(
                    '朗读文字（选填）',
                    labelInput,
                    '读屏软件会朗读这段文字；留空时按勾选状态使用「已完成」或「未完成」。',
                    labelId
                ));
            },
            onInsert: function () {
                var args = [];
                if (stateRow.input.checked) {
                    args.push('checked');
                }
                var label = labelInput.value.trim();
                if (label !== '') {
                    args.push('label="' + escapeArg(label) + '"');
                }
                var snippet = '{{< checkbox' + (args.length ? ' ' + args.join(' ') : '') + ' >}}';
                var selection = target.selection;
                insertShortcode(
                    target.textarea,
                    { start: selection.end, end: selection.end },
                    snippet,
                    { block: false }
                );
                return true;
            },
            onCancel: target.restore
        });
    }

    /* ---------- Bilibili 视频 ---------- */

    function parseBilibili(raw) {
        var text = String(raw == null ? '' : raw).trim();
        var result = { bvid: '', aid: '', page: 0, valid: false };
        if (!text) return result;

        var bvMatch = text.match(/BV[0-9A-Za-z]{10}/);
        if (bvMatch) {
            result.bvid = bvMatch[0];
        } else {
            var aidMatch = text.match(/(?:^|[^0-9A-Za-z])av(\d+)/i)
                || text.match(/[?&](?:aid|avid)=(\d+)/i);
            if (aidMatch) {
                result.aid = aidMatch[1];
            } else if (/^\d+$/.test(text)) {
                result.aid = text;
            }
        }
        var pageMatch = text.match(/[?&]p=(\d+)/i);
        if (pageMatch) {
            var page = parseInt(pageMatch[1], 10);
            if (page > 0) result.page = page;
        }
        result.valid = !!(result.bvid || result.aid);
        return result;
    }

    function openBilibiliDialog(target) {
        var addressInput = null;
        var pageInput = null;
        var titleInput = null;
        var autoplayRow = null;
        var danmakuRow = null;
        var qualityRow = null;

        openDialog({
            title: '插入 B 站视频',
            icon: BUILTIN_UI.bilibili.icon,
            build: function (body) {
                var addressId = nextId('bilibili-address');
                addressInput = createTextInput(addressId, '粘贴视频链接，或填写 BV 号 / av 号', '');
                body.appendChild(createField(
                    '视频地址或编号',
                    addressInput,
                    '可以直接粘贴 B 站视频链接，会自动识别视频编号与分 P。',
                    addressId
                ));

                var grid = createElement('div', 'begonia-sc-grid');
                var pageId = nextId('bilibili-page');
                pageInput = createNumberInput(pageId, '1', '1', 1);
                grid.appendChild(createField(
                    '分 P（第几集）',
                    pageInput,
                    '合集视频填第几集；普通视频保持 1 即可。',
                    pageId
                ));
                var titleId = nextId('bilibili-title');
                titleInput = createTextInput(titleId, '留空时使用「Bilibili 视频」', '');
                grid.appendChild(createField(
                    '朗读名称（选填）',
                    titleInput,
                    '读屏软件会朗读这段文字。',
                    titleId
                ));
                body.appendChild(grid);

                autoplayRow = createCheckRow('自动播放', false);
                danmakuRow = createCheckRow('开启弹幕', true);
                qualityRow = createCheckRow('高画质', true);
                var optionsField = createElement('div', 'begonia-sc-field');
                var optionsLabel = createElement('span', 'begonia-sc-label');
                optionsLabel.textContent = '播放选项';
                optionsField.appendChild(optionsLabel);
                var checks = createElement('div', 'begonia-sc-checks');
                checks.appendChild(autoplayRow.el);
                checks.appendChild(danmakuRow.el);
                checks.appendChild(qualityRow.el);
                optionsField.appendChild(checks);
                var optionsDesc = createElement('p', 'begonia-sc-desc');
                optionsDesc.textContent = '弹幕与高画质默认开启；自动播放可能会被浏览器拦截。';
                optionsField.appendChild(optionsDesc);
                body.appendChild(optionsField);

                var pageAuto = true;
                pageInput.addEventListener('input', function () {
                    pageAuto = false;
                });
                addressInput.addEventListener('input', function () {
                    var parsed = parseBilibili(addressInput.value);
                    if (pageAuto && parsed.page > 0) {
                        pageInput.value = String(parsed.page);
                    }
                });
            },
            onInsert: function (api) {
                var parsed = parseBilibili(addressInput.value);
                if (!parsed.valid) {
                    api.showError('没有识别到视频编号，请粘贴 B 站视频链接，或填写 BV 号 / av 号。');
                    addressInput.focus();
                    return false;
                }
                var page = parseInt(pageInput.value, 10);
                if (!(page > 0)) {
                    page = 1;
                }
                var args = [];
                if (parsed.bvid) {
                    args.push('bvid="' + escapeArg(parsed.bvid) + '"');
                } else {
                    args.push('aid="' + escapeArg(parsed.aid) + '"');
                }
                if (page !== 1) {
                    args.push('page="' + page + '"');
                }
                if (autoplayRow.input.checked) {
                    args.push('autoplay="1"');
                }
                if (!danmakuRow.input.checked) {
                    args.push('danmaku="0"');
                }
                if (!qualityRow.input.checked) {
                    args.push('high_quality="0"');
                }
                var title = titleInput.value.trim();
                if (title !== '' && title !== 'Bilibili 视频') {
                    args.push('title="' + escapeArg(title) + '"');
                }
                var snippet = '{{< bilibili ' + args.join(' ') + ' >}}';
                var selection = target.selection;
                insertShortcode(
                    target.textarea,
                    { start: selection.end, end: selection.end },
                    snippet,
                    { block: true }
                );
                return true;
            },
            onCancel: target.restore
        });
    }

    /* ---------- 标签页 ---------- */

    function openTabsDialog(target) {
        var list = null;
        var addBtn = null;

        function cards() {
            return Array.prototype.slice.call(list.querySelectorAll('[data-begonia-sc-tab]'));
        }

        function refreshTabs() {
            var items = cards();
            items.forEach(function (card, index) {
                var state = card.__begoniaTab;
                var name = state.nameInput.value.trim();
                state.title.textContent = name !== '' ? name : '标签';
                state.upBtn.disabled = index === 0;
                state.downBtn.disabled = index === items.length - 1;
                state.removeBtn.disabled = items.length <= 1;
            });
        }

        function nextTabName() {
            var used = {};
            cards().forEach(function (card) {
                used[card.__begoniaTab.nameInput.value.trim()] = true;
            });
            for (var i = 1; i <= CN_NUMBERS.length; i++) {
                if (!used[defaultTabName(i)]) {
                    return defaultTabName(i);
                }
            }
            var n = CN_NUMBERS.length + 1;
            while (used[defaultTabName(n)]) {
                n++;
            }
            return defaultTabName(n);
        }

        function handleAction(event) {
            var button = event.target && event.target.closest
                ? event.target.closest('[data-begonia-sc-tab-action]')
                : null;
            if (!button || !list.contains(button)) return;
            var card = button.closest('[data-begonia-sc-tab]');
            if (!card) return;
            var action = button.getAttribute('data-begonia-sc-tab-action');
            if (action === 'up') {
                var previous = card.previousElementSibling;
                if (previous) list.insertBefore(card, previous);
            } else if (action === 'down') {
                var next = card.nextElementSibling;
                if (next) list.insertBefore(next, card);
            } else if (action === 'delete') {
                if (cards().length <= 1) return;
                var fallback = card.nextElementSibling || card.previousElementSibling;
                list.removeChild(card);
                refreshTabs();
                var focusTarget = fallback && fallback.__begoniaTab
                    ? fallback.__begoniaTab.nameInput
                    : addBtn;
                if (focusTarget) focusTarget.focus();
                return;
            } else {
                return;
            }
            refreshTabs();
            button.focus();
        }

        function createTabCard(initial) {
            initial = initial || {};
            var card = createElement('div', 'begonia-sc-tab-card');
            card.setAttribute('data-begonia-sc-tab', '');

            var head = createElement('div', 'begonia-sc-tab-head');
            var title = createElement('span', 'begonia-sc-tab-title');
            head.appendChild(title);

            var actions = createElement('div', 'begonia-sc-tab-actions');
            function actionButton(action, label, iconClass, extraClass) {
                var btn = createElement('button', 'begonia-sc-icon-btn' + (extraClass ? ' ' + extraClass : ''));
                btn.type = 'button';
                btn.setAttribute('data-begonia-sc-tab-action', action);
                btn.setAttribute('aria-label', label);
                btn.title = label;
                btn.innerHTML = '<i class="' + iconClass + '" aria-hidden="true"></i>';
                return btn;
            }
            var upBtn = actionButton('up', '上移', 'fa-solid fa-arrow-up');
            var downBtn = actionButton('down', '下移', 'fa-solid fa-arrow-down');
            var removeBtn = actionButton('delete', '删除', 'fa-solid fa-trash', 'begonia-sc-icon-btn--danger');
            actions.appendChild(upBtn);
            actions.appendChild(downBtn);
            actions.appendChild(removeBtn);
            head.appendChild(actions);
            card.appendChild(head);

            var row = createElement('div', 'begonia-sc-tab-row');
            var nameId = nextId('tab-name');
            var nameInput = createTextInput(nameId, '例如：基本用法', initial.name || '');
            nameInput.setAttribute('data-begonia-sc-tab-name', '');
            row.appendChild(createField('名称', nameInput, '', nameId));

            var picker = createIconPicker({
                value: initial.icon || '',
                placeholder: '选择或填写类名'
            });
            row.appendChild(createField('图标（选填）', picker.el, ''));
            card.appendChild(row);

            var contentId = nextId('tab-content');
            var contentArea = createTextarea(
                contentId,
                '这个标签页里显示的内容，支持 Markdown 格式',
                3,
                initial.content || ''
            );
            contentArea.setAttribute('data-begonia-sc-tab-content', '');
            card.appendChild(createField('内容', contentArea, '', contentId));

            card.__begoniaTab = {
                title: title,
                nameInput: nameInput,
                contentArea: contentArea,
                picker: picker,
                upBtn: upBtn,
                downBtn: downBtn,
                removeBtn: removeBtn
            };
            return card;
        }

        openDialog({
            title: '插入标签页',
            icon: BUILTIN_UI.tabs.icon,
            build: function (body) {
                var intro = createElement('p', 'begonia-sc-intro');
                intro.textContent = '为每个标签页填写名称和内容，读者点击标签名即可切换查看。';
                body.appendChild(intro);

                var wrap = createElement('div', 'begonia-sc-field');
                var label = createElement('span', 'begonia-sc-label');
                label.textContent = '标签页';
                wrap.appendChild(label);

                list = createElement('div', 'begonia-sc-tab-list');
                wrap.appendChild(list);

                addBtn = createElement('button', 'btn btn-xs begonia-sc-tab-add');
                addBtn.type = 'button';
                addBtn.innerHTML = '<i class="fa-solid fa-plus" aria-hidden="true"></i><span>添加标签页</span>';
                addBtn.addEventListener('click', function () {
                    var card = createTabCard({ name: nextTabName(), icon: '', content: '' });
                    list.appendChild(card);
                    refreshTabs();
                    card.__begoniaTab.nameInput.focus();
                });
                wrap.appendChild(addBtn);
                body.appendChild(wrap);

                // 有选中文字时填进第一个标签页的内容，否则默认给出两个空标签页
                var selected = normalizeContent(target.selection.text);
                if (selected !== '') {
                    list.appendChild(createTabCard({ name: defaultTabName(1), icon: '', content: selected }));
                } else {
                    list.appendChild(createTabCard({ name: defaultTabName(1), icon: '', content: '' }));
                    list.appendChild(createTabCard({ name: defaultTabName(2), icon: '', content: '' }));
                }
                list.addEventListener('click', handleAction);
                list.addEventListener('input', function (event) {
                    if (event.target && event.target.hasAttribute
                        && event.target.hasAttribute('data-begonia-sc-tab-name')) {
                        refreshTabs();
                    }
                });
                refreshTabs();
            },
            onInsert: function (api) {
                var items = cards();
                if (!items.length) {
                    api.showError('至少需要保留一个标签页。');
                    return false;
                }
                var lines = ['{{< tabs >}}'];
                items.forEach(function (card) {
                    var state = card.__begoniaTab;
                    var name = state.nameInput.value.trim() || '标签';
                    var icon = state.picker.getValue();
                    var args = 'name="' + escapeArg(name) + '"';
                    if (icon !== '') {
                        args += ' icon="' + escapeArg(icon) + '"';
                    }
                    lines.push('{{< tab ' + args + ' >}}');
                    var content = normalizeContent(state.contentArea.value);
                    if (content !== '') {
                        content.split('\n').forEach(function (line) {
                            lines.push(line);
                        });
                    }
                    lines.push('{{< /tab >}}');
                });
                lines.push('{{< /tabs >}}');
                insertShortcode(target.textarea, target.selection, lines.join('\n'), { block: true });
                return true;
            },
            onCancel: target.restore
        });
    }

    /* ---------- 提示块 ---------- */

    function openNoticeDialog(target) {
        var typeSelect = null;
        var titleInput = null;
        var hideTitleRow = null;
        var picker = null;
        var contentArea = null;

        openDialog({
            title: '插入提示块',
            icon: BUILTIN_UI.notice.icon,
            build: function (body) {
                var typeId = nextId('notice-type');
                typeSelect = document.createElement('select');
                typeSelect.id = typeId;
                NOTICE_TYPES.forEach(function (item) {
                    var option = document.createElement('option');
                    option.value = item.value;
                    option.textContent = item.label;
                    typeSelect.appendChild(option);
                });
                typeSelect.value = typeSelect.options.length ? typeSelect.options[0].value : 'note';
                body.appendChild(createField('类型', typeSelect, '不同类型使用不同的颜色和图标。', typeId));

                var titleId = nextId('notice-title');
                titleInput = createTextInput(titleId, '留空时使用类型名称', '');
                body.appendChild(createField(
                    '标题（选填）',
                    titleInput,
                    '留空时显示类型名称作为标题，支持 Markdown 格式。',
                    titleId
                ));

                hideTitleRow = createCheckRow('不显示标题', false);
                hideTitleRow.input.addEventListener('change', function () {
                    titleInput.disabled = hideTitleRow.input.checked;
                });
                body.appendChild(hideTitleRow.el);

                picker = createIconPicker({
                    value: '',
                    fallbackIcon: noticeTypeMeta(typeSelect.value).icon,
                    placeholder: '选择或填写类名'
                });
                body.appendChild(createField('图标（选填）', picker.el, '留空时使用类型自带的图标。'));
                typeSelect.addEventListener('change', function () {
                    picker.setFallbackIcon(noticeTypeMeta(typeSelect.value).icon);
                });

                var contentId = nextId('notice-content');
                contentArea = createTextarea(
                    contentId,
                    '输入提示内容，支持 Markdown 格式',
                    5,
                    target.selection.text
                );
                body.appendChild(createField('内容', contentArea, '支持 Markdown 格式，可以留空。', contentId));
            },
            onInsert: function () {
                var type = typeSelect.value;
                var args = ['type="' + escapeArg(type) + '"'];
                if (hideTitleRow.input.checked) {
                    args.push('title=""');
                } else {
                    var title = titleInput.value.trim();
                    if (title !== '') {
                        args.push('title="' + escapeArg(title) + '"');
                    }
                }
                var icon = picker.getValue();
                if (icon !== '') {
                    args.push('icon="' + escapeArg(icon) + '"');
                }
                var bodyText = normalizeContent(contentArea.value);
                var snippet = '{{< notice ' + args.join(' ') + ' >}}\n'
                    + (bodyText !== '' ? bodyText + '\n' : '')
                    + '{{< /notice >}}';
                insertShortcode(target.textarea, target.selection, snippet, { block: true });
                return true;
            },
            onCancel: target.restore
        });
    }

    /* ---------- 其他已注册短代码：通用表单 ---------- */

    function openGenericDialog(target, name) {
        var definition = SHORTCODES[name] || {};
        var rawParams = definition.params && typeof definition.params === 'object' ? definition.params : {};
        var fields = [];
        var contentArea = null;

        function isTruthyDefault(value) {
            return value === true || value === 1 || value === '1';
        }

        openDialog({
            title: '插入 ' + name,
            icon: 'fa-solid fa-puzzle-piece',
            build: function (body) {
                if (definition.description) {
                    var intro = createElement('p', 'begonia-sc-intro');
                    intro.textContent = definition.description;
                    body.appendChild(intro);
                }
                var keys = Object.keys(rawParams);
                if (!keys.length && !definition.paired) {
                    if (!definition.description) {
                        var empty = createElement('p', 'begonia-sc-intro');
                        empty.textContent = '这个短代码没有可设置的项目，直接点击「插入」即可。';
                        body.appendChild(empty);
                    }
                    return;
                }
                keys.forEach(function (key) {
                    var spec = rawParams[key] && typeof rawParams[key] === 'object' ? rawParams[key] : {};
                    var type = spec.type || 'string';
                    var labelText = spec.description ? spec.description : key;
                    if (type === 'bool') {
                        var check = createCheckRow(labelText, isTruthyDefault(spec.default));
                        var boolField = createElement('div', 'begonia-sc-field');
                        boolField.appendChild(check.el);
                        body.appendChild(boolField);
                        fields.push({ key: key, type: type, spec: spec, input: check.input, label: labelText });
                        return;
                    }
                    var id = nextId('generic-' + key);
                    var input;
                    if (type === 'int' || type === 'float') {
                        input = document.createElement('input');
                        input.className = 'text w-100';
                        input.type = 'number';
                        input.step = type === 'int' ? '1' : 'any';
                        input.id = id;
                        input.value = spec.default == null ? '' : String(spec.default);
                    } else {
                        input = createTextInput(
                            id,
                            spec.required ? '必填' : '',
                            spec.default == null ? '' : String(spec.default)
                        );
                    }
                    body.appendChild(createField(
                        labelText + (spec.required ? ' *' : ''),
                        input,
                        '',
                        id
                    ));
                    fields.push({ key: key, type: type, spec: spec, input: input, label: labelText });
                });
                if (definition.paired) {
                    var contentId = nextId('generic-content');
                    contentArea = createTextarea(contentId, '支持 Markdown 格式，可留空', 5, target.selection.text);
                    body.appendChild(createField('内容', contentArea, '', contentId));
                }
            },
            onInsert: function (api) {
                var args = [];
                for (var i = 0; i < fields.length; i++) {
                    var field = fields[i];
                    var spec = field.spec || {};
                    if (field.type === 'bool') {
                        var checked = field.input.checked;
                        if (checked !== isTruthyDefault(spec.default)) {
                            args.push(field.key + '="' + (checked ? '1' : '0') + '"');
                        }
                        continue;
                    }
                    var text = String(field.input.value == null ? '' : field.input.value).trim();
                    if (text === '' && spec.required) {
                        api.showError('请填写「' + field.label + '」。');
                        field.input.focus();
                        return false;
                    }
                    if (text === '') continue;
                    var defaultText = spec.default == null ? '' : String(spec.default);
                    if (!spec.required && text === defaultText) continue;
                    args.push(field.key + '="' + escapeArg(text) + '"');
                }
                var open = '{{< ' + name + (args.length ? ' ' + args.join(' ') : '') + ' >}}';
                var snippet = open;
                var selection = { start: target.selection.end, end: target.selection.end };
                if (definition.paired) {
                    var content = contentArea ? normalizeContent(contentArea.value) : '';
                    snippet = open + '\n' + (content !== '' ? content + '\n' : '') + '{{< /' + name + ' >}}';
                    selection = target.selection;
                }
                insertShortcode(target.textarea, selection, snippet, { block: true });
                return true;
            },
            onCancel: target.restore
        });
    }

    var BUILTIN_OPENERS = {
        checkbox: openCheckboxDialog,
        bilibili: openBilibiliDialog,
        tabs: openTabsDialog,
        notice: openNoticeDialog
    };

    /* ---------- 短代码工具栏第二行 ---------- */

    function availableShortcodes() {
        var names = [];
        BUILTIN_ORDER.forEach(function (name) {
            if (Object.prototype.hasOwnProperty.call(SHORTCODES, name)) {
                names.push(name);
            }
        });
        Object.keys(SHORTCODES).forEach(function (name) {
            if (names.indexOf(name) === -1) {
                names.push(name);
            }
        });
        return names;
    }

    function buildShortcodeRow(form, textarea) {
        var names = availableShortcodes();
        if (!names.length) return null;

        var row = createElement('div', 'begonia-shortcode-row');
        row.setAttribute('role', 'toolbar');
        row.setAttribute('aria-label', '插入短代码');
        row.setAttribute('data-begonia-shortcode-row', '');

        names.forEach(function (name) {
            var definition = SHORTCODES[name] || {};
            var meta = BUILTIN_UI[name] || {
                label: name,
                icon: 'fa-solid fa-puzzle-piece',
                description: definition.description || '插入这个短代码'
            };
            var button = createElement('button', 'begonia-shortcode-btn');
            button.type = 'button';
            button.setAttribute('data-begonia-shortcode', name);
            var label = meta.label + '：' + meta.description;
            button.title = label;
            button.setAttribute('aria-label', label);

            var icon = document.createElement('i');
            icon.className = meta.icon;
            icon.setAttribute('aria-hidden', 'true');
            button.appendChild(icon);
            row.appendChild(button);
        });

        // 追加到 Typecho 原生 Markdown 工具栏，作为第二行（工具栏容器改为可换行）
        var toolbar = form.querySelector('#wmd-button-bar') || form.querySelector('.editor');
        if (toolbar) {
            toolbar.classList.add('begonia-has-shortcode-row');
            toolbar.appendChild(row);
            form.classList.add('begonia-has-shortcode-row');
        } else if (textarea.closest && textarea.closest('p')) {
            row.classList.add('begonia-shortcode-row--standalone');
            var anchor = textarea.closest('p');
            if (anchor.parentNode) {
                anchor.parentNode.insertBefore(row, anchor);
            }
        } else {
            form.appendChild(row);
        }
        return row;
    }

    function setupForm(form, textarea) {
        var row = buildShortcodeRow(form, textarea);
        if (!row) return;

        var toolbar = row.parentNode && row.parentNode.id === 'wmd-button-bar' ? row.parentNode : null;
        var editareaWatched = null;
        var watcher = null;

        function syncToolbarHeight() {
            if (!toolbar) return;
            var height = toolbar.offsetHeight;
            if (height > 0) {
                form.style.setProperty('--begonia-editor-toolbar-height', height + 'px');
            }
        }

        function syncVisibility() {
            // 旧版非 Markdown 内容转换为 Markdown 时工具栏会动态重建，保证短代码行始终排在最后
            if (toolbar && row.parentNode === toolbar && row.nextElementSibling) {
                toolbar.appendChild(row);
            }
            var editarea = form.querySelector('#wmd-editarea');
            if (editarea && editarea !== editareaWatched
                && typeof window.MutationObserver === 'function') {
                editareaWatched = editarea;
                if (watcher) watcher.disconnect();
                watcher = new MutationObserver(syncVisibility);
                watcher.observe(editarea, { attributes: true, attributeFilter: ['class'] });
            }
            var hasMarkdown = !!form.querySelector('input[name="markdown"]');
            var previewTab = !!(editarea && editarea.classList.contains('wmd-hidetab'));
            setHidden(row, !hasMarkdown || previewTab);
            syncToolbarHeight();
        }

        // 全屏 / 预览模式下工具栏高度会变化（含窄屏折行），同步给正文与行号栏让出位置
        if (toolbar) {
            if (typeof window.ResizeObserver === 'function') {
                new ResizeObserver(syncToolbarHeight).observe(toolbar);
            } else {
                window.addEventListener('resize', syncToolbarHeight);
            }
            if (typeof window.MutationObserver === 'function') {
                new MutationObserver(syncToolbarHeight).observe(document.body, {
                    attributes: true,
                    attributeFilter: ['class']
                });
            }
        }

        row.addEventListener('click', function (event) {
            var trigger = event.target && event.target.closest
                ? event.target.closest('[data-begonia-shortcode]')
                : null;
            if (!trigger || !row.contains(trigger)) return;
            event.preventDefault();
            var name = trigger.getAttribute('data-begonia-shortcode');
            var target = makeTarget(textarea);
            if (BUILTIN_OPENERS[name]) {
                BUILTIN_OPENERS[name](target);
            } else {
                openGenericDialog(target, name);
            }
        });

        // 旧版非 Markdown 内容点击「是」转换为 Markdown 后，表单会动态追加 markdown 标记
        form.addEventListener('click', syncVisibility);

        syncVisibility();
    }

    function init() {
        if (!availableShortcodes().length) return;
        var forms = document.querySelectorAll('form.typecho-post-area');
        Array.prototype.forEach.call(forms, function (form) {
            var textarea = form.querySelector('#text');
            if (!textarea || form.getAttribute('data-begonia-shortcode-bar') === 'true') {
                return;
            }
            form.setAttribute('data-begonia-shortcode-bar', 'true');
            setupForm(form, textarea);
        });
    }

    // 使用 jQuery ready：保证在 editor-js.php 创建 Markdown 工具栏与 editor-upgrade.js 包裹文本域之后执行
    if (typeof window.jQuery === 'function') {
        window.jQuery(init);
    } else if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
