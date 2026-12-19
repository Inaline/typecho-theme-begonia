/**
 * 分类添加 / 编辑页扩展字段
 *
 * Typecho 没有分类自定义字段钩子，这里在原有「分类描述」表单项上做渐进增强：
 *   · 隐藏原生 description 文本框（保留在 DOM 中参与提交）
 *   · 插入「分类图标」（Font Awesome 类名 + 实时预览 + 候选列表）与「分类简介」两个字段
 *   · 提交时把两者序列化为紧凑 JSON 写回 description 字段：
 *       {"i":"fa-solid fa-code","d":"分类简介"}
 *     （Typecho 分类描述字段为 varchar(150)，紧凑键名减少 JSON 占用；
 *       内容超过字段上限时会按可用长度截断简介，避免保存失败）
 *   · 读取时兼容完整键名 icon / description、旧纯文本（整体作为简介）与空值
 */
(function () {
    'use strict';

    var FIELD_LIMIT = 150;
    var ICON_LIMIT = 80;
    var config = window.begoniaCategoryFields || {};
    var suggestions = Array.isArray(config.icons) ? config.icons : [];
    var defaultIcon = typeof config.defaultIcon === 'string' && config.defaultIcon
        ? config.defaultIcon
        : 'fa-regular fa-folder';

    function sanitizeIcon(value) {
        return String(value == null ? '' : value)
            .replace(/\s+/g, ' ')
            .replace(/[^A-Za-z0-9_\-\s]/g, '')
            .replace(/\s+/g, ' ')
            .trim()
            .slice(0, ICON_LIMIT)
            .trim();
    }

    function parseValue(raw) {
        var text = String(raw == null ? '' : raw);
        var trimmed = text.trim();
        if (!trimmed) {
            return { icon: '', description: '' };
        }
        if (trimmed.charAt(0) === '{') {
            try {
                var parsed = JSON.parse(trimmed);
                if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)
                    && (Object.prototype.hasOwnProperty.call(parsed, 'icon')
                        || Object.prototype.hasOwnProperty.call(parsed, 'description')
                        || Object.prototype.hasOwnProperty.call(parsed, 'i')
                        || Object.prototype.hasOwnProperty.call(parsed, 'd'))) {
                    var icon = parsed.icon !== undefined ? parsed.icon : parsed.i;
                    var description = parsed.description !== undefined ? parsed.description : parsed.d;
                    return {
                        icon: typeof icon === 'string' ? icon : '',
                        description: typeof description === 'string' ? description : ''
                    };
                }
            } catch (e) {
                // 不是本主题写入的 JSON，按旧纯文本简介处理
            }
        }
        return { icon: '', description: text };
    }

    function fitValue(icon, description) {
        var cleanIcon = sanitizeIcon(icon);
        var cleanDescription = String(description == null ? '' : description).trim();
        if (!cleanIcon && !cleanDescription) {
            return { json: '', description: '' };
        }
        var json = JSON.stringify({ i: cleanIcon, d: cleanDescription });
        while (json.length > FIELD_LIMIT && cleanDescription.length > 0) {
            var overflow = json.length - FIELD_LIMIT;
            cleanDescription = cleanDescription
                .slice(0, Math.max(0, cleanDescription.length - Math.max(1, overflow)))
                .replace(/\s+$/, '');
            json = JSON.stringify({ i: cleanIcon, d: cleanDescription });
        }
        return { json: json, description: cleanDescription };
    }

    function createElement(tag, className) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        return node;
    }

    function closestOption(node) {
        var current = node;
        while (current && current !== document) {
            if (current.nodeType === 1
                && current.classList
                && current.classList.contains('typecho-option')) {
                return current;
            }
            current = current.parentNode;
        }
        return null;
    }

    function initForm(form) {
        if (!form || form.getAttribute('data-begonia-category-fields') === 'true') {
            return;
        }
        var textarea = form.querySelector('textarea[name="description"]');
        if (!textarea) {
            return;
        }
        form.setAttribute('data-begonia-category-fields', 'true');

        var initial = parseValue(textarea.value);
        var originalOption = closestOption(textarea);
        if (originalOption) {
            originalOption.style.display = 'none';
        }

        var datalist = document.createElement('datalist');
        datalist.id = 'begonia-category-icon-list';
        suggestions.forEach(function (icon) {
            if (!icon) {
                return;
            }
            var option = document.createElement('option');
            option.value = String(icon);
            datalist.appendChild(option);
        });

        /* ---------- 分类图标 ---------- */

        var iconOption = createElement('ul', 'typecho-option begonia-category-option');
        iconOption.id = 'typecho-option-item-begonia-category-icon';
        var iconItem = document.createElement('li');
        var iconLabel = createElement('label', 'typecho-label');
        iconLabel.setAttribute('for', 'begonia-category-icon');
        iconLabel.textContent = '分类图标';

        var iconRow = createElement('div', 'begonia-category-icon-row');
        var iconPreview = createElement('span', 'begonia-category-icon-preview');
        var iconPreviewGlyph = document.createElement('i');
        iconPreviewGlyph.setAttribute('aria-hidden', 'true');
        iconPreview.appendChild(iconPreviewGlyph);

        var iconInput = document.createElement('input');
        iconInput.type = 'text';
        iconInput.id = 'begonia-category-icon';
        iconInput.className = 'w-100';
        iconInput.setAttribute('list', 'begonia-category-icon-list');
        iconInput.setAttribute('autocomplete', 'off');
        iconInput.placeholder = defaultIcon;
        iconInput.value = initial.icon;

        iconRow.appendChild(iconPreview);
        iconRow.appendChild(iconInput);

        var iconHelp = createElement('p', 'description');
        iconHelp.textContent = 'Font Awesome 图标类名，如 fa-solid fa-code；留空使用默认文件夹图标。';

        iconItem.appendChild(iconLabel);
        iconItem.appendChild(iconRow);
        iconItem.appendChild(iconHelp);
        iconOption.appendChild(iconItem);

        /* ---------- 分类简介 ---------- */

        var descOption = createElement('ul', 'typecho-option begonia-category-option');
        descOption.id = 'typecho-option-item-begonia-category-description';
        var descItem = document.createElement('li');
        var descLabel = createElement('label', 'typecho-label');
        descLabel.setAttribute('for', 'begonia-category-description');
        descLabel.textContent = '分类简介';

        var descInput = document.createElement('textarea');
        descInput.id = 'begonia-category-description';
        descInput.className = 'w-100';
        descInput.rows = 4;
        descInput.value = initial.description;

        var descHelp = createElement('p', 'description');
        descHelp.textContent = '显示在分类词条页标题下方，并作为页面 meta 描述；留空时使用站点简介。图标与简介以 JSON 存储在 Typecho 分类描述字段中（上限 150 字符，超出时保存会截断简介）。';

        var counter = createElement('p', 'begonia-category-counter');
        counter.setAttribute('aria-live', 'polite');

        descItem.appendChild(descLabel);
        descItem.appendChild(descInput);
        descItem.appendChild(descHelp);
        descItem.appendChild(counter);
        descOption.appendChild(descItem);

        if (originalOption && originalOption.parentNode) {
            originalOption.parentNode.insertBefore(iconOption, originalOption.nextSibling);
            originalOption.parentNode.insertBefore(descOption, iconOption.nextSibling);
        } else {
            form.appendChild(iconOption);
            form.appendChild(descOption);
        }
        form.appendChild(datalist);

        function updateState() {
            var icon = sanitizeIcon(iconInput.value);
            iconPreviewGlyph.className = icon || defaultIcon;
            iconPreview.classList.toggle('is-default', icon === '');

            var description = String(descInput.value || '').trim();
            var used = (icon || description)
                ? JSON.stringify({ i: icon, d: description }).length
                : 0;
            counter.textContent = '已用 ' + used + ' / ' + FIELD_LIMIT + ' 字符';
            counter.classList.toggle('is-over', used > FIELD_LIMIT);
        }

        iconInput.addEventListener('input', updateState);
        descInput.addEventListener('input', updateState);
        updateState();

        form.addEventListener('submit', function () {
            var fitted = fitValue(iconInput.value, descInput.value);
            if (fitted.description !== descInput.value) {
                descInput.value = fitted.description;
            }
            textarea.value = fitted.json;
        });
    }

    function init() {
        var forms = document.querySelectorAll('form');
        Array.prototype.forEach.call(forms, function (form) {
            if (form.querySelector('textarea[name="description"]')) {
                initForm(form);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
