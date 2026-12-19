(function () {
    'use strict';

    var root = document.querySelector('[data-begonia-settings]');
    if (!root) {
        return;
    }

    /* ---------- 设置分组切换 ---------- */

    var tabs = Array.prototype.slice.call(root.querySelectorAll('[data-begonia-tab]'));
    var panels = Array.prototype.slice.call(root.querySelectorAll('[data-begonia-panel]'));

    function activatePanel(name, updateHash) {
        var found = false;

        tabs.forEach(function (tab) {
            var active = tab.getAttribute('data-begonia-tab') === name;
            if (active) {
                found = true;
            }
            tab.classList.toggle('is-active', active);
            if (active) {
                tab.setAttribute('aria-current', 'true');
            } else {
                tab.removeAttribute('aria-current');
            }
        });

        if (!found) {
            return false;
        }

        panels.forEach(function (panel) {
            var active = panel.getAttribute('data-begonia-panel') === name;
            panel.classList.toggle('is-active', active);
            panel.hidden = !active;
        });

        if (updateHash) {
            try {
                window.history.replaceState(null, '', '#begonia-panel-' + name);
            } catch (e) {
                // ignore
            }
        }

        return true;
    }

    function activatePanelFromHash() {
        var hash = window.location.hash || '';
        if (hash.indexOf('#begonia-panel-') !== 0) {
            return false;
        }
        return activatePanel(hash.substring('#begonia-panel-'.length), false);
    }

    if (tabs.length && panels.length) {
        tabs.forEach(function (tab, index) {
            tab.addEventListener('click', function (event) {
                event.preventDefault();
                activatePanel(tab.getAttribute('data-begonia-tab'), true);
            });

            tab.addEventListener('keydown', function (event) {
                var next = -1;
                if (event.key === 'ArrowDown' || event.key === 'ArrowRight') {
                    next = (index + 1) % tabs.length;
                } else if (event.key === 'ArrowUp' || event.key === 'ArrowLeft') {
                    next = (index - 1 + tabs.length) % tabs.length;
                } else if (event.key === 'Home') {
                    next = 0;
                } else if (event.key === 'End') {
                    next = tabs.length - 1;
                }
                if (next >= 0) {
                    event.preventDefault();
                    tabs[next].focus();
                    activatePanel(tabs[next].getAttribute('data-begonia-tab'), true);
                }
            });
        });

        window.addEventListener('hashchange', activatePanelFromHash);
        activatePanelFromHash();
    }

    /* ---------- 标题栏 Logo 类型切换 ---------- */

    var logoTypeSelect = root.querySelector('[data-begonia-logo-type]');
    var logoImageField = root.querySelector('[data-begonia-logo-image]');

    function syncLogoFields() {
        if (!logoTypeSelect || !logoImageField) {
            return;
        }
        logoImageField.hidden = logoTypeSelect.value !== 'image';
    }

    if (logoTypeSelect) {
        logoTypeSelect.addEventListener('change', syncLogoFields);
        syncLogoFields();
    }

    /* ---------- 标签页可视化编辑器 ---------- */

    var editor = root.querySelector('[data-begonia-menu-editor]');
    if (!editor) {
        return;
    }

    var menuInput = root.querySelector('[data-begonia-menu-input]');
    var menuList = editor.querySelector('[data-begonia-menu-list]');
    var menuEmpty = editor.querySelector('[data-begonia-menu-empty]');
    var addMenuButton = editor.querySelector('[data-begonia-menu-add]');

    var pages = [];
    var pagesEl = root.querySelector('[data-begonia-pages]');
    if (pagesEl) {
        try {
            pages = JSON.parse(pagesEl.textContent || '[]') || [];
        } catch (e) {
            pages = [];
        }
    }
    if (!Array.isArray(pages)) {
        pages = [];
    }

    var initialMenu = [];
    if (menuInput) {
        try {
            initialMenu = JSON.parse(menuInput.value || '[]') || [];
        } catch (e) {
            initialMenu = [];
        }
    }
    if (!Array.isArray(initialMenu)) {
        initialMenu = [];
    }

    function createElement(tag, className) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        return node;
    }

    function normalizePath(url) {
        var value = String(url || '').trim();
        if (!value) {
            return '';
        }
        if (/^(https?:)?\/\//i.test(value) || /^[a-z][a-z0-9+.-]*:/i.test(value) || value.charAt(0) === '#') {
            return value;
        }
        var path = value.split(/[?#]/)[0];
        path = '/' + path.replace(/^\/+/, '');
        if (path.length > 1) {
            path = path.replace(/\/+$/, '');
        }
        return path;
    }

    function findPageUrl(url) {
        var target = normalizePath(url);
        if (!target) {
            return '';
        }
        for (var i = 0; i < pages.length; i++) {
            var pageUrl = pages[i] && pages[i].url ? String(pages[i].url) : '';
            if (pageUrl && normalizePath(pageUrl) === target) {
                return pageUrl;
            }
        }
        return '';
    }

    function ownChildrenContainer(itemEl) {
        for (var i = 0; i < itemEl.children.length; i++) {
            if (itemEl.children[i].hasAttribute('data-menu-children')) {
                return itemEl.children[i];
            }
        }
        return null;
    }

    function ownField(itemEl, field) {
        var fieldsEl = itemEl.querySelector('.begonia-menu-fields');
        return fieldsEl ? fieldsEl.querySelector('[data-menu-field="' + field + '"]') : null;
    }

    function ownPageSelect(itemEl) {
        var fieldsEl = itemEl.querySelector('.begonia-menu-fields');
        return fieldsEl ? fieldsEl.querySelector('[data-menu-page-select]') : null;
    }

    function updatePreview(itemEl) {
        var iconInput = ownField(itemEl, 'icon');
        var preview = itemEl.querySelector('.begonia-menu-fields [data-menu-icon-preview]');
        if (iconInput && preview) {
            preview.className = iconInput.value.trim();
        }
        var nameInput = ownField(itemEl, 'name');
        var title = itemEl.querySelector('[data-menu-title]');
        if (title) {
            var fallback = itemEl.getAttribute('data-level') === '1' ? '标签页' : '子项';
            title.textContent = nameInput && nameInput.value.trim() ? nameInput.value.trim() : fallback;
        }
    }

    function syncPageSelect(itemEl) {
        var urlInput = ownField(itemEl, 'url');
        var select = ownPageSelect(itemEl);
        if (!urlInput || !select) {
            return;
        }
        var matched = findPageUrl(urlInput.value);
        select.value = matched;
        if (select.value !== matched) {
            select.value = '';
        }
    }

    function createPageSelect() {
        var select = createElement('select');
        select.setAttribute('data-menu-page-select', '');
        select.setAttribute('aria-label', '从自定义页面选择链接');

        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = '选择自定义页面…';
        select.appendChild(placeholder);

        pages.forEach(function (page) {
            if (!page || !page.url) {
                return;
            }
            var option = document.createElement('option');
            option.value = String(page.url);
            option.textContent = String(page.title || page.slug || '') + ' · ' + String(page.url);
            select.appendChild(option);
        });

        return select;
    }

    function createField(labelText, className) {
        var field = createElement('div', 'begonia-menu-field' + (className ? ' ' + className : ''));
        var label = createElement('label');
        label.textContent = labelText;
        field.appendChild(label);
        return field;
    }

    function createItem(item, level) {
        item = item && typeof item === 'object' ? item : {};

        var itemEl = createElement('div', 'begonia-menu-item' + (level > 1 ? ' begonia-menu-item--child' : ''));
        itemEl.setAttribute('data-menu-item', '');
        itemEl.setAttribute('data-level', String(level));

        var head = createElement('div', 'begonia-menu-item-head');
        var title = createElement('span', 'begonia-menu-item-title');
        title.setAttribute('data-menu-title', '');
        title.textContent = String(item.name || '').trim() || (level > 1 ? '子项' : '标签页');
        head.appendChild(title);

        var actions = createElement('div', 'begonia-menu-item-actions');
        [
            ['up', '上移', ''],
            ['down', '下移', ''],
            ['add-child', '添加子项', ''],
            ['delete', '删除', 'begonia-menu-btn--danger']
        ].forEach(function (spec) {
            var button = createElement('button', 'begonia-menu-btn' + (spec[2] ? ' ' + spec[2] : ''));
            button.type = 'button';
            button.setAttribute('data-menu-action', spec[0]);
            button.textContent = spec[1];
            actions.appendChild(button);
        });
        head.appendChild(actions);
        itemEl.appendChild(head);

        var fields = createElement('div', 'begonia-menu-fields');

        var iconField = createField('图标');
        var iconRow = createElement('div', 'begonia-menu-icon-row');
        var iconPreview = createElement('span', 'begonia-menu-icon-preview');
        var iconPreviewIcon = createElement('i');
        iconPreviewIcon.setAttribute('data-menu-icon-preview', '');
        iconPreviewIcon.setAttribute('aria-hidden', 'true');
        iconPreviewIcon.className = String(item.icon || '');
        iconPreview.appendChild(iconPreviewIcon);

        var iconInput = document.createElement('input');
        iconInput.type = 'text';
        iconInput.setAttribute('data-menu-field', 'icon');
        iconInput.setAttribute('list', 'begonia-menu-icon-list');
        iconInput.setAttribute('aria-label', '图标');
        iconInput.placeholder = 'fa-solid fa-house';
        iconInput.value = String(item.icon || '');
        iconRow.appendChild(iconPreview);
        iconRow.appendChild(iconInput);
        iconField.appendChild(iconRow);
        fields.appendChild(iconField);

        var nameField = createField('名称');
        var nameInput = document.createElement('input');
        nameInput.type = 'text';
        nameInput.setAttribute('data-menu-field', 'name');
        nameInput.setAttribute('aria-label', '名称');
        nameInput.placeholder = '首页';
        nameInput.value = String(item.name || '');
        nameField.appendChild(nameInput);
        fields.appendChild(nameField);

        var linkField = createField('链接', 'begonia-menu-field--full');
        var linkRow = createElement('div', 'begonia-menu-link-row');
        var urlInput = document.createElement('input');
        urlInput.type = 'text';
        urlInput.setAttribute('data-menu-field', 'url');
        urlInput.setAttribute('aria-label', '链接');
        urlInput.placeholder = '/ 或 https://example.com';
        urlInput.value = String(item.url || '');
        linkRow.appendChild(urlInput);
        linkRow.appendChild(createPageSelect());
        linkField.appendChild(linkRow);
        fields.appendChild(linkField);
        itemEl.appendChild(fields);

        var childrenWrap = createElement('div', 'begonia-menu-children');
        childrenWrap.setAttribute('data-menu-children', '');
        var children = Array.isArray(item.children) ? item.children : [];
        children.forEach(function (child) {
            childrenWrap.appendChild(createItem(child, level + 1));
        });
        itemEl.appendChild(childrenWrap);

        syncPageSelect(itemEl);
        updatePreview(itemEl);

        return itemEl;
    }

    function serializeItem(itemEl) {
        function valueOf(fieldName) {
            var input = ownField(itemEl, fieldName);
            return input ? input.value.trim() : '';
        }

        var children = [];
        var childrenWrap = ownChildrenContainer(itemEl);
        if (childrenWrap) {
            Array.prototype.forEach.call(childrenWrap.children, function (childEl) {
                if (childEl.hasAttribute && childEl.hasAttribute('data-menu-item')) {
                    children.push(serializeItem(childEl));
                }
            });
        }

        return {
            name: valueOf('name'),
            url: valueOf('url'),
            icon: valueOf('icon'),
            children: children
        };
    }

    function serializeMenu() {
        var items = [];
        Array.prototype.forEach.call(menuList.children, function (itemEl) {
            if (itemEl.hasAttribute && itemEl.hasAttribute('data-menu-item')) {
                items.push(serializeItem(itemEl));
            }
        });
        return items;
    }

    function syncMenu() {
        var data = serializeMenu();
        if (menuInput) {
            menuInput.value = JSON.stringify(data);
        }
        if (menuEmpty) {
            menuEmpty.hidden = data.length > 0;
        }
    }

    initialMenu.forEach(function (item) {
        menuList.appendChild(createItem(item, 1));
    });
    syncMenu();

    if (addMenuButton) {
        addMenuButton.addEventListener('click', function () {
            var itemEl = createItem({name: '', url: '', icon: '', children: []}, 1);
            menuList.appendChild(itemEl);
            syncMenu();
            var nameInput = ownField(itemEl, 'name');
            if (nameInput) {
                nameInput.focus();
            }
        });
    }

    editor.addEventListener('click', function (event) {
        var button = event.target.closest ? event.target.closest('[data-menu-action]') : null;
        if (!button) {
            return;
        }
        var itemEl = button.closest('[data-menu-item]');
        if (!itemEl) {
            return;
        }
        var action = button.getAttribute('data-menu-action');
        var parent = itemEl.parentNode;

        if (action === 'delete') {
            var childrenWrap = ownChildrenContainer(itemEl);
            if (parent === menuList && childrenWrap && childrenWrap.children.length > 0) {
                if (!window.confirm('确定删除该标签页及其子项吗？')) {
                    return;
                }
            }
            parent.removeChild(itemEl);
        } else if (action === 'up' || action === 'down') {
            if (action === 'up') {
                var previous = itemEl.previousElementSibling;
                if (previous && previous.hasAttribute('data-menu-item')) {
                    parent.insertBefore(itemEl, previous);
                }
            } else {
                var next = itemEl.nextElementSibling;
                if (next && next.hasAttribute('data-menu-item')) {
                    parent.insertBefore(next, itemEl);
                }
            }
        } else if (action === 'add-child') {
            var container = ownChildrenContainer(itemEl);
            if (!container) {
                container = createElement('div', 'begonia-menu-children');
                container.setAttribute('data-menu-children', '');
                itemEl.appendChild(container);
            }
            var level = parseInt(itemEl.getAttribute('data-level') || '1', 10) + 1;
            var childEl = createItem({name: '', url: '', icon: '', children: []}, level);
            container.appendChild(childEl);
            syncMenu();
            var childName = ownField(childEl, 'name');
            if (childName) {
                childName.focus();
            }
            return;
        }

        syncMenu();
    });

    editor.addEventListener('input', function (event) {
        var target = event.target;
        if (!target || !target.getAttribute) {
            return;
        }
        var itemEl = target.closest ? target.closest('[data-menu-item]') : null;
        if (!itemEl) {
            return;
        }
        var field = target.getAttribute('data-menu-field');
        if (field === 'url') {
            syncPageSelect(itemEl);
        } else if (field === 'icon' || field === 'name') {
            updatePreview(itemEl);
        }
        if (field) {
            syncMenu();
        }
    });

    editor.addEventListener('change', function (event) {
        var target = event.target;
        if (!target || !target.matches || !target.matches('[data-menu-page-select]')) {
            return;
        }
        var itemEl = target.closest('[data-menu-item]');
        if (!itemEl) {
            return;
        }
        if (target.value !== '') {
            var urlInput = ownField(itemEl, 'url');
            if (urlInput) {
                urlInput.value = target.value;
            }
        }
        syncMenu();
    });

    var settingsForm = root.querySelector('.begonia-settings-form');
    if (settingsForm) {
        settingsForm.addEventListener('submit', syncMenu);
    }
})();
