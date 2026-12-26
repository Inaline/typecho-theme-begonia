/**
 * 独立页面编辑扩展：动态页（模板 page-moments.php）与友链页（模板 page-plain.php）设置
 *
 *   · 当「自定义模板」选中 page-moments.php 时：
 *       - 隐藏页面内容输入框（及 Markdown 工具栏 / 预览区），该页面不显示正文
 *       - 显示「动态页设置」面板：背景大图 / 用户头像 / 用户名 / 个人签名
 *       - 头像默认使用首页头像，用户名默认使用首页用户名，个人签名默认
 *         「此情可待成追忆，只是当时已惘然」（由服务端 window.begoniaPageFields 提供）
 *   · 当「自定义模板」选中 page-plain.php 时：
 *       - 保留页面内容输入框，显示「友链设置」面板：以可视化列表增删 / 排序友链
 *       - 每条友链：图标 / 名称 / 链接 / 简介必填，截图 / RSS 选填
 *       - 正文中可单独一行写占位符 {{links}} 指定显示位置（不写时显示在正文最前面）
 *   · 隐藏的自定义字段 fields[moments] / fields[friends] 存放结构化 JSON：
 *       moments: {"cover":"…","avatar":"…","name":"…","bio":"…"}
 *       friends: [{"name":"…","url":"…","desc":"…","avatar":"…","cover":"…","rss":"…"}]
 *     编辑时读取对应字段回填；提交时序列化写回，由 Typecho 存入数据库
 *   · 切回其他模板时隐藏对应面板并禁用对应隐藏字段（保存后移除不再适用的设置）
 */
(function () {
    'use strict';

    var config = window.begoniaPageFields || {};
    var MOMENTS_TEMPLATE = typeof config.template === 'string' && config.template
        ? config.template
        : 'page-moments.php';
    var PLAIN_TEMPLATE = typeof config.plainTemplate === 'string' && config.plainTemplate
        ? config.plainTemplate
        : 'page-plain.php';
    var FRIEND_PLACEHOLDER = typeof config.friendPlaceholder === 'string' && config.friendPlaceholder
        ? config.friendPlaceholder
        : '{{links}}';
    var defaults = (config.defaults && typeof config.defaults === 'object' && !Array.isArray(config.defaults))
        ? config.defaults
        : {};

    var MOMENT_FIELDS = [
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

    var FRIEND_FIELDS = [
        { key: 'name', label: '名称 *', placeholder: '站点名称', full: false },
        { key: 'avatar', label: '图标 *', placeholder: '粘贴图标图片链接', full: false },
        { key: 'url', label: '链接 *', placeholder: '填写站点链接', full: true },
        { key: 'desc', label: '简介 *', placeholder: '一句话介绍这个站点', full: true },
        { key: 'cover', label: '截图（选填）', placeholder: '粘贴截图链接，留空时自动轮换默认图片', full: false },
        { key: 'rss', label: 'RSS（选填）', placeholder: '填写 RSS 地址，留空时不显示', full: false }
    ];
    var FRIEND_REQUIRED = ['name', 'avatar', 'url', 'desc'];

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

    function parseFriendList(raw) {
        var text = String(raw == null ? '' : raw).trim();
        if (!text) return [];
        try {
            var parsed = JSON.parse(text);
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function fieldValue(parsed, key) {
        var value = parsed && typeof parsed[key] === 'string' ? parsed[key].trim() : '';
        return value !== '' ? value : defaultValue(key);
    }

    function hideFieldRow(form, selector) {
        var input = form.querySelector(selector);
        if (!input) return null;
        var row = input.closest('li.field');
        if (row) {
            setHidden(row, true);
        }
        return input;
    }

    function insertPanelBeforeField(form, panel) {
        var customField = form.querySelector('#custom-field');
        if (customField && customField.parentNode) {
            customField.parentNode.insertBefore(panel, customField);
            return;
        }
        var submit = form.querySelector('p.submit');
        if (submit && submit.parentNode) {
            submit.parentNode.insertBefore(panel, submit);
            return;
        }
        form.appendChild(panel);
    }

    /* ---------- 动态页设置面板 ---------- */

    function createMomentsPanel(form, momentsField, isActive) {
        var panel = createElement('section', 'begonia-page-moments-panel typecho-post-option');
        panel.id = 'begonia-page-moments-panel';
        setHidden(panel, true);

        var heading = createElement('h3', 'begonia-page-moments-heading');
        heading.textContent = '动态页设置';
        panel.appendChild(heading);

        var inputs = {};
        MOMENT_FIELDS.forEach(function (field) {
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

        insertPanelBeforeField(form, panel);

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

        Object.keys(inputs).forEach(function (key) {
            inputs[key].addEventListener('input', function () {
                if (isActive()) syncConfig();
            });
            inputs[key].addEventListener('change', function () {
                if (isActive()) syncConfig();
            });
        });

        return {
            panel: panel,
            load: function () {
                loadOnce();
                syncConfig();
            },
            sync: syncConfig
        };
    }

    /* ---------- 友链设置面板 ---------- */

    function createFriendsPanel(form, friendsField, textarea, isActive) {
        var panel = createElement('section', 'begonia-page-friends-panel typecho-post-option');
        panel.id = 'begonia-page-friends-panel';
        setHidden(panel, true);

        var heading = createElement('h3', 'begonia-page-friends-heading');
        heading.textContent = '友链设置';
        panel.appendChild(heading);

        var hint = createElement('p', 'description begonia-page-friends-hint');
        hint.appendChild(document.createTextNode('在页面内容中单独一行写 '));
        var hintCode = createElement('code');
        hintCode.textContent = FRIEND_PLACEHOLDER;
        hint.appendChild(hintCode);
        hint.appendChild(document.createTextNode(' 可以指定友链显示的位置；不写时显示在内容最前面。'));
        panel.appendChild(hint);

        var insertButton = createElement('button', 'btn begonia-page-friends-insert');
        insertButton.type = 'button';
        insertButton.setAttribute('data-begonia-friends-insert', '');
        insertButton.textContent = '在内容中插入显示位置';
        panel.appendChild(insertButton);

        var editor = createElement('div', 'begonia-menu-editor');
        editor.setAttribute('data-begonia-friends-editor', '');

        var list = createElement('div', 'begonia-menu-list');
        list.setAttribute('data-begonia-friends-list', '');
        editor.appendChild(list);

        var empty = createElement('p', 'begonia-menu-empty');
        empty.setAttribute('data-begonia-friends-empty', '');
        empty.textContent = '还没有添加友链，点击下方按钮添加。';
        editor.appendChild(empty);

        var addButton = createElement('button', 'btn');
        addButton.type = 'button';
        addButton.setAttribute('data-begonia-friends-add', '');
        addButton.textContent = '添加友链';
        editor.appendChild(addButton);

        panel.appendChild(editor);
        insertPanelBeforeField(form, panel);

        function friendInput(itemEl, key) {
            return itemEl.querySelector('[data-begonia-friend-field="' + key + '"]');
        }

        function friendValue(itemEl, key) {
            var input = friendInput(itemEl, key);
            return input ? String(input.value || '').trim() : '';
        }

        function updateFriendTitle(itemEl) {
            var title = itemEl.querySelector('[data-begonia-friend-title]');
            if (!title) return;
            var name = friendValue(itemEl, 'name');
            title.textContent = name !== '' ? name : '友链';
        }

        function createFriendItem(item) {
            item = item && typeof item === 'object' ? item : {};

            var itemEl = createElement('div', 'begonia-menu-item begonia-friend-item');
            itemEl.setAttribute('data-begonia-friend-item', '');

            var head = createElement('div', 'begonia-menu-item-head');
            var title = createElement('span', 'begonia-menu-item-title');
            title.setAttribute('data-begonia-friend-title', '');
            head.appendChild(title);

            var actions = createElement('div', 'begonia-menu-item-actions');
            [
                ['up', '上移', ''],
                ['down', '下移', ''],
                ['delete', '删除', 'begonia-menu-btn--danger']
            ].forEach(function (spec) {
                var button = createElement('button', 'begonia-menu-btn' + (spec[2] ? ' ' + spec[2] : ''));
                button.type = 'button';
                button.setAttribute('data-begonia-friend-action', spec[0]);
                button.textContent = spec[1];
                actions.appendChild(button);
            });
            head.appendChild(actions);
            itemEl.appendChild(head);

            var fields = createElement('div', 'begonia-menu-fields');
            FRIEND_FIELDS.forEach(function (def) {
                var field = createElement(
                    'div',
                    'begonia-menu-field' + (def.full ? ' begonia-menu-field--full' : '')
                );
                var label = createElement('label');
                label.textContent = def.label;
                var input = createElement('input');
                input.type = 'text';
                input.setAttribute('data-begonia-friend-field', def.key);
                input.setAttribute('aria-label', def.label);
                input.placeholder = def.placeholder;
                input.value = String(item[def.key] || '');
                field.appendChild(label);
                field.appendChild(input);
                fields.appendChild(field);
            });
            itemEl.appendChild(fields);

            updateFriendTitle(itemEl);
            return itemEl;
        }

        var initial = parseFriendList(friendsField ? friendsField.value : '');
        var loaded = false;

        function loadOnce() {
            if (loaded) return;
            loaded = true;
            initial.forEach(function (item) {
                list.appendChild(createFriendItem(item));
            });
        }

        function serializeFriends() {
            var items = [];
            Array.prototype.forEach.call(list.children, function (itemEl) {
                if (!itemEl.hasAttribute || !itemEl.hasAttribute('data-begonia-friend-item')) {
                    return;
                }
                var entry = {};
                FRIEND_FIELDS.forEach(function (def) {
                    entry[def.key] = friendValue(itemEl, def.key);
                });
                items.push(entry);
            });
            return items;
        }

        function syncFriends() {
            var data = serializeFriends();
            if (friendsField) {
                friendsField.value = JSON.stringify(data);
            }
            if (empty) {
                empty.hidden = data.length > 0;
            }
            return data;
        }

        function findMissingRequired() {
            var children = list.children;
            for (var i = 0; i < children.length; i++) {
                var itemEl = children[i];
                if (!itemEl.hasAttribute || !itemEl.hasAttribute('data-begonia-friend-item')) {
                    continue;
                }
                for (var j = 0; j < FRIEND_REQUIRED.length; j++) {
                    var input = friendInput(itemEl, FRIEND_REQUIRED[j]);
                    if (input && String(input.value || '').trim() === '') {
                        return input;
                    }
                }
            }
            return null;
        }

        if (addButton) {
            addButton.addEventListener('click', function () {
                loadOnce();
                var itemEl = createFriendItem({});
                list.appendChild(itemEl);
                syncFriends();
                var nameInput = friendInput(itemEl, 'name');
                if (nameInput) {
                    nameInput.focus();
                }
            });
        }

        editor.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('[data-begonia-friend-action]') : null;
            if (!button) return;
            var itemEl = button.closest('[data-begonia-friend-item]');
            if (!itemEl) return;
            var action = button.getAttribute('data-begonia-friend-action');
            if (action === 'delete') {
                itemEl.parentNode.removeChild(itemEl);
            } else if (action === 'up') {
                var previous = itemEl.previousElementSibling;
                if (previous && previous.hasAttribute('data-begonia-friend-item')) {
                    itemEl.parentNode.insertBefore(itemEl, previous);
                }
            } else if (action === 'down') {
                var next = itemEl.nextElementSibling;
                if (next && next.hasAttribute('data-begonia-friend-item')) {
                    itemEl.parentNode.insertBefore(next, itemEl);
                }
            }
            syncFriends();
        });

        function handleFriendChange(event) {
            var target = event.target;
            if (!target || !target.getAttribute) return;
            var itemEl = target.closest ? target.closest('[data-begonia-friend-item]') : null;
            if (!itemEl) return;
            if (target.getAttribute('data-begonia-friend-field') === 'name') {
                updateFriendTitle(itemEl);
            }
            syncFriends();
        }

        editor.addEventListener('input', handleFriendChange);
        editor.addEventListener('change', handleFriendChange);

        if (insertButton) {
            insertButton.addEventListener('click', function () {
                if (!textarea) return;
                var value = String(textarea.value || '');
                var existing = value.indexOf(FRIEND_PLACEHOLDER);
                if (existing !== -1) {
                    textarea.focus();
                    if (textarea.setSelectionRange) {
                        textarea.setSelectionRange(existing, existing + FRIEND_PLACEHOLDER.length);
                    }
                    return;
                }
                var start = typeof textarea.selectionStart === 'number' ? textarea.selectionStart : value.length;
                var end = typeof textarea.selectionEnd === 'number' ? textarea.selectionEnd : start;
                textarea.value = value.slice(0, start) + FRIEND_PLACEHOLDER + value.slice(end);
                var pos = start + FRIEND_PLACEHOLDER.length;
                if (textarea.setSelectionRange) {
                    textarea.setSelectionRange(pos, pos);
                }
                textarea.focus();
            });
        }

        return {
            panel: panel,
            load: function () {
                loadOnce();
                syncFriends();
            },
            sync: syncFriends,
            missingRequired: findMissingRequired
        };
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

        /* ---------- 隐藏的结构化字段 ---------- */

        var momentsField = hideFieldRow(form, 'input[name="fields[moments]"]');
        var friendsField = hideFieldRow(form, 'input[name="fields[friends]"]');

        /* ---------- 面板 ---------- */

        var moments = createMomentsPanel(form, momentsField, function () {
            return templateSelect.value === MOMENTS_TEMPLATE;
        });
        var friends = createFriendsPanel(form, friendsField, textarea, function () {
            return templateSelect.value === PLAIN_TEMPLATE;
        });

        /* ---------- 状态与交互 ---------- */

        function applyMode() {
            var template = templateSelect.value;
            var isMoments = template === MOMENTS_TEMPLATE;
            var isPlain = template === PLAIN_TEMPLATE;

            form.classList.toggle('begonia-page-moments-mode', isMoments);
            setHidden(moments.panel, !isMoments);
            if (momentsField) {
                momentsField.disabled = !isMoments;
            }
            if (isMoments) {
                moments.load();
            }

            setHidden(friends.panel, !isPlain);
            if (friendsField) {
                friendsField.disabled = !isPlain;
            }
            if (isPlain) {
                friends.load();
            }
        }

        templateSelect.addEventListener('change', applyMode);
        form.addEventListener('submit', function (event) {
            var template = templateSelect.value;
            if (template === MOMENTS_TEMPLATE) {
                moments.load();
                return;
            }
            if (template === PLAIN_TEMPLATE) {
                friends.load();
                var missing = friends.missingRequired();
                if (missing) {
                    event.preventDefault();
                    event.stopPropagation();
                    window.alert('请填写每条友链的图标、名称、链接和简介。');
                    missing.focus();
                }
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
