/**
 * 后台通用图标选择器（Font Awesome）
 *
 *   · 图标预览框 + 可手工填写 Font Awesome 图标类名的输入框 + 「选择图标」候选网格 + 清除按钮
 *   · 输入框实时预览（覆盖选择器候选外的复杂图标），候选网格选中后写回输入框并触发 input 事件，
 *     便于外部表单（如主题设置菜单编辑器）同步预览与隐藏字段
 *   · 支持 fallbackIcon：输入框留空时以浅色预览默认图标（如提示块类型自带图标）
 *   · 点击选择器外部或打开另一个选择器时自动收起已展开的候选网格
 *   · 供文章 / 页面编辑页的短代码弹窗与主题设置菜单编辑器共用
 *
 * 暴露 window.begoniaIconPicker：
 *   create(options) -> { el, input, preview, previewIcon, getValue, setValue, setFallbackIcon }
 *     options: { value, fallbackIcon, placeholder, inputId, inputLabel, inputAttributes }
 */
(function () {
    'use strict';

    if (window.begoniaIconPicker) {
        return;
    }

    var ICON_CHOICES = [
        { value: 'fa-regular fa-folder', label: '文件夹' },
        { value: 'fa-regular fa-folder-open', label: '打开的文件夹' },
        { value: 'fa-solid fa-folder', label: '文件夹（实心）' },
        { value: 'fa-solid fa-folder-open', label: '打开的文件夹（实心）' },
        { value: 'fa-solid fa-house', label: '首页' },
        { value: 'fa-solid fa-comment-dots', label: '评论' },
        { value: 'fa-solid fa-link', label: '链接' },
        { value: 'fa-solid fa-circle-info', label: '信息' },
        { value: 'fa-solid fa-lightbulb', label: '灯泡' },
        { value: 'fa-solid fa-triangle-exclamation', label: '警告' },
        { value: 'fa-solid fa-circle-exclamation', label: '提醒' },
        { value: 'fa-solid fa-square-check', label: '勾选' },
        { value: 'fa-solid fa-play', label: '播放' },
        { value: 'fa-solid fa-code', label: '代码' },
        { value: 'fa-solid fa-file-lines', label: '文章' },
        { value: 'fa-solid fa-book', label: '书籍' },
        { value: 'fa-solid fa-box-archive', label: '归档' },
        { value: 'fa-solid fa-list', label: '列表' },
        { value: 'fa-solid fa-table-columns', label: '分栏' },
        { value: 'fa-solid fa-sliders', label: '设置' },
        { value: 'fa-solid fa-image', label: '图片' },
        { value: 'fa-solid fa-download', label: '下载' },
        { value: 'fa-solid fa-star', label: '星标' },
        { value: 'fa-solid fa-tag', label: '标签' },
        { value: 'fa-solid fa-tags', label: '标签组' },
        { value: 'fa-solid fa-mug-hot', label: '热饮' },
        { value: 'fa-solid fa-user', label: '用户' },
        { value: 'fa-solid fa-envelope', label: '邮件' },
        { value: 'fa-solid fa-rss', label: '订阅' },
        { value: 'fa-brands fa-github', label: 'GitHub' },
        { value: 'fa-solid fa-clock', label: '时钟' },
        { value: 'fa-solid fa-question', label: '问号' },
        { value: 'fa-solid fa-ellipsis', label: '更多' }
    ];

    var openPanels = [];

    function createElement(tag, className) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        return node;
    }

    function setHidden(node, hidden) {
        if (!node) return;
        node.hidden = !!hidden;
        node.classList.toggle('begonia-is-hidden', !!hidden);
    }

    function normalizeIcon(value) {
        return String(value == null ? '' : value).replace(/\s+/g, ' ').trim();
    }

    function emitInput(input) {
        var event;
        try {
            event = new Event('input', { bubbles: true });
        } catch (e) {
            event = document.createEvent('Event');
            event.initEvent('input', true, true);
        }
        input.dispatchEvent(event);
    }

    function closeAllExcept(root) {
        for (var i = openPanels.length - 1; i >= 0; i--) {
            if (openPanels[i].root !== root) {
                openPanels[i].close();
            }
        }
    }

    document.addEventListener('mousedown', function (event) {
        var target = event.target;
        // 在选择器内部点击时由各自的开关处理，避免收起上方网格造成页面位移、导致下一次点击落空
        if (target && target.closest && target.closest('.begonia-icon-picker')) {
            return;
        }
        for (var i = openPanels.length - 1; i >= 0; i--) {
            openPanels[i].close();
        }
    }, true);

    function create(options) {
        options = options || {};

        var root = createElement('div', 'begonia-icon-picker');
        var control = createElement('div', 'begonia-icon-control');

        var preview = createElement('span', 'begonia-icon-preview');
        preview.setAttribute('aria-hidden', 'true');
        var previewIcon = document.createElement('i');
        preview.appendChild(previewIcon);
        control.appendChild(preview);

        var input = document.createElement('input');
        input.type = 'text';
        input.className = 'text begonia-icon-input';
        input.autocomplete = 'off';
        input.spellcheck = false;
        if (options.inputId) {
            input.id = String(options.inputId);
        }
        input.placeholder = options.placeholder || '选择或填写图标类名';
        input.setAttribute('aria-label', options.inputLabel || '图标类名');
        input.value = typeof options.value === 'string' ? options.value : '';
        if (options.inputAttributes && typeof options.inputAttributes === 'object') {
            Object.keys(options.inputAttributes).forEach(function (name) {
                var attrValue = options.inputAttributes[name];
                if (attrValue === false || attrValue == null) return;
                input.setAttribute(name, attrValue === true ? '' : String(attrValue));
            });
        }
        control.appendChild(input);

        var toggle = createElement('button', 'btn btn-xs begonia-icon-toggle');
        toggle.type = 'button';
        toggle.setAttribute('aria-expanded', 'false');
        var toggleIcon = document.createElement('i');
        toggleIcon.className = 'fa-solid fa-icons';
        toggleIcon.setAttribute('aria-hidden', 'true');
        var toggleText = document.createElement('span');
        toggleText.textContent = '选择图标';
        toggle.appendChild(toggleIcon);
        toggle.appendChild(toggleText);
        control.appendChild(toggle);

        var clearBtn = createElement('button', 'begonia-icon-clear');
        clearBtn.type = 'button';
        clearBtn.textContent = '清除';
        clearBtn.title = '清除图标';
        control.appendChild(clearBtn);
        root.appendChild(control);

        var panel = createElement('div', 'begonia-icon-panel');
        setHidden(panel, true);
        var grid = createElement('div', 'begonia-icon-grid');
        ICON_CHOICES.forEach(function (choice) {
            var btn = createElement('button', 'begonia-icon-choice');
            btn.type = 'button';
            btn.title = choice.label;
            btn.setAttribute('aria-label', choice.label);
            btn.setAttribute('data-begonia-icon-value', choice.value);
            var icon = document.createElement('i');
            icon.className = choice.value;
            icon.setAttribute('aria-hidden', 'true');
            btn.appendChild(icon);
            btn.addEventListener('click', function () {
                applyValue(choice.value, false);
                closePanel();
                input.focus();
            });
            grid.appendChild(btn);
        });
        panel.appendChild(grid);

        var hint = createElement('p', 'begonia-icon-hint');
        hint.textContent = '找不到合适的图标时，可以直接在上方填写 Font Awesome 图标类名，例如 fa-solid fa-pen-nib。';
        panel.appendChild(hint);
        root.appendChild(panel);

        var value = normalizeIcon(input.value);
        var fallbackIcon = typeof options.fallbackIcon === 'string' ? options.fallbackIcon : '';
        var entry = { root: root, close: closePanel };

        function render() {
            var shown = value || fallbackIcon;
            previewIcon.className = shown;
            preview.classList.toggle('is-default', !value && !!fallbackIcon);
            preview.classList.toggle('is-empty', !shown);
            preview.title = value ? '已选择图标' : (fallbackIcon ? '未选择时使用的默认图标' : '未选择图标');
            setHidden(clearBtn, value === '');
            var children = grid.children;
            for (var i = 0; i < children.length; i++) {
                children[i].classList.toggle(
                    'is-selected',
                    children[i].getAttribute('data-begonia-icon-value') === value
                );
            }
        }

        function applyValue(next, fromInput) {
            if (!fromInput) {
                input.value = next;
            }
            value = normalizeIcon(next);
            render();
            if (!fromInput) {
                emitInput(input);
            }
        }

        function closePanel() {
            setHidden(panel, true);
            toggle.setAttribute('aria-expanded', 'false');
            var index = openPanels.indexOf(entry);
            if (index !== -1) {
                openPanels.splice(index, 1);
            }
        }

        function openPanel() {
            closeAllExcept(root);
            setHidden(panel, false);
            toggle.setAttribute('aria-expanded', 'true');
            if (openPanels.indexOf(entry) === -1) {
                openPanels.push(entry);
            }
        }

        input.addEventListener('input', function () {
            value = normalizeIcon(input.value);
            render();
        });
        input.addEventListener('change', function () {
            var cleaned = normalizeIcon(input.value);
            if (cleaned !== input.value) {
                input.value = cleaned;
                value = cleaned;
                render();
                emitInput(input);
            }
        });
        toggle.addEventListener('click', function () {
            if (panel.hidden || panel.classList.contains('begonia-is-hidden')) {
                openPanel();
            } else {
                closePanel();
            }
        });
        clearBtn.addEventListener('click', function () {
            applyValue('', false);
            input.focus();
        });

        render();
        return {
            el: root,
            input: input,
            preview: preview,
            previewIcon: previewIcon,
            getValue: function () {
                return value;
            },
            setValue: function (next) {
                applyValue(next, false);
            },
            setFallbackIcon: function (icon) {
                fallbackIcon = typeof icon === 'string' ? icon : '';
                render();
            }
        };
    }

    window.begoniaIconPicker = {
        create: create,
        choices: ICON_CHOICES
    };
})();
