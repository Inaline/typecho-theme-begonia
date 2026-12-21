/**
 * 独立页面编辑扩展：动态页（模板 page-moments.php）设置
 *
 *   · 当「自定义模板」选中 page-moments.php 时：
 *       - 隐藏页面内容输入框（及 Markdown 工具栏 / 预览区），该页面不显示正文
 *       - 显示「动态页设置」面板：背景大图 / 用户头像 / 用户名 / 个人签名
 *       - 头像默认使用首页头像，用户名默认使用首页用户名，个人签名默认
 *         「此情可待成追忆，只是当时已惘然」（由服务端 window.begoniaPageFields 提供）
 *   · 隐藏的自定义字段 fields[moments] 存放结构化 JSON：
 *       {"cover":"…","avatar":"…","name":"…","bio":"…"}
 *     编辑时读取该字段回填四个输入框；提交时序列化写回该字段，由 Typecho 存入数据库
 *   · 切回其他模板时隐藏面板、恢复内容输入框并禁用 fields[moments]
 *     （保存后移除不再适用的动态页设置）
 */
(function () {
    'use strict';

    var config = window.begoniaPageFields || {};
    var TARGET_TEMPLATE = typeof config.template === 'string' && config.template
        ? config.template
        : 'page-moments.php';
    var defaults = (config.defaults && typeof config.defaults === 'object' && !Array.isArray(config.defaults))
        ? config.defaults
        : {};

    var FIELDS = [
        {
            key: 'cover',
            label: '背景大图',
            placeholder: '粘贴图片链接',
            description: '显示在动态页顶部的背景图片；留空时使用默认封面。'
        },
        {
            key: 'avatar',
            label: '用户头像',
            placeholder: '粘贴图片链接',
            description: '显示在动态页顶部的头像；留空时使用首页头像。'
        },
        {
            key: 'name',
            label: '用户名',
            placeholder: '留空时使用首页用户名',
            description: '显示在动态页顶部的名称；留空时使用首页用户名。'
        },
        {
            key: 'bio',
            label: '个人签名',
            placeholder: '留空时使用默认签名',
            description: '显示在动态页顶部的一句话；留空时使用默认签名。'
        }
    ];

    function defaultValue(key) {
        return typeof defaults[key] === 'string' ? defaults[key] : '';
    }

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

    function parseConfig(raw) {
        var text = String(raw == null ? '' : raw).trim();
        if (!text) return {};
        try {
            var parsed = JSON.parse(text);
            if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
                return {};
            }
            return parsed;
        } catch (e) {
            return {};
        }
    }

    function fieldValue(parsed, key) {
        var value = parsed && typeof parsed[key] === 'string' ? parsed[key].trim() : '';
        return value !== '' ? value : defaultValue(key);
    }

    function initForm(form) {
        if (form.getAttribute('data-begonia-page-fields') === 'true') {
            return;
        }
        var templateSelect = form.querySelector('select[name="template"]');
        var textarea = form.querySelector('#text');
        if (!templateSelect || !textarea) {
            return;
        }
        form.setAttribute('data-begonia-page-fields', 'true');

        /* ---------- 动态页设置结构化字段（隐藏） ---------- */

        var momentsField = form.querySelector('input[name="fields[moments]"]');
        if (momentsField) {
            var momentsFieldRow = momentsField.closest('li.field');
            if (momentsFieldRow) {
                setHidden(momentsFieldRow, true);
            }
        }

        /* ---------- 动态页设置面板 ---------- */

        var panel = createElement('section', 'begonia-page-moments-panel typecho-post-option');
        panel.id = 'begonia-page-moments-panel';
        setHidden(panel, true);

        var heading = createElement('h3', 'begonia-page-moments-heading');
        heading.textContent = '动态页设置';
        panel.appendChild(heading);

        var inputs = {};
        FIELDS.forEach(function (field) {
            var option = createElement('ul', 'typecho-option');
            option.id = 'typecho-option-item-begonia-page-moments-' + field.key;
            var item = document.createElement('li');

            var inputId = 'begonia-page-moments-' + field.key;
            var label = createElement('label', 'typecho-label');
            label.setAttribute('for', inputId);
            label.textContent = field.label;

            var input = createElement('input', 'text w-100');
            input.type = 'text';
            input.id = inputId;
            input.autocomplete = 'off';
            input.placeholder = field.placeholder;

            var help = createElement('p', 'description');
            help.textContent = field.description;

            item.appendChild(label);
            item.appendChild(input);
            item.appendChild(help);
            option.appendChild(item);
            panel.appendChild(option);
            inputs[field.key] = input;
        });

        var customField = form.querySelector('#custom-field');
        if (customField && customField.parentNode) {
            customField.parentNode.insertBefore(panel, customField);
        } else {
            var submit = form.querySelector('p.submit');
            if (submit && submit.parentNode) {
                submit.parentNode.insertBefore(panel, submit);
            } else {
                form.appendChild(panel);
            }
        }

        /* ---------- 状态与交互 ---------- */

        var loaded = false;

        function loadOnce() {
            if (loaded) return;
            loaded = true;
            var parsed = momentsField ? parseConfig(momentsField.value) : {};
            Object.keys(inputs).forEach(function (key) {
                inputs[key].value = fieldValue(parsed, key);
            });
        }

        function syncConfig() {
            if (!momentsField) return;
            var data = {};
            Object.keys(inputs).forEach(function (key) {
                data[key] = String(inputs[key].value || '').trim();
            });
            momentsField.value = JSON.stringify(data);
        }

        function applyMode() {
            var active = templateSelect.value === TARGET_TEMPLATE;
            form.classList.toggle('begonia-page-moments-mode', active);
            setHidden(panel, !active);
            if (momentsField) {
                momentsField.disabled = !active;
            }
            if (active) {
                loadOnce();
                syncConfig();
            }
        }

        Object.keys(inputs).forEach(function (key) {
            inputs[key].addEventListener('input', function () {
                if (templateSelect.value === TARGET_TEMPLATE) {
                    syncConfig();
                }
            });
            inputs[key].addEventListener('change', function () {
                if (templateSelect.value === TARGET_TEMPLATE) {
                    syncConfig();
                }
            });
        });

        templateSelect.addEventListener('change', applyMode);
        form.addEventListener('submit', function () {
            if (templateSelect.value === TARGET_TEMPLATE) {
                loadOnce();
                syncConfig();
            }
        });

        applyMode();
    }

    function init() {
        var forms = document.querySelectorAll('form[name="write_page"]');
        Array.prototype.forEach.call(forms, function (form) {
            if (form.querySelector('select[name="template"]') && form.querySelector('#text')) {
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
