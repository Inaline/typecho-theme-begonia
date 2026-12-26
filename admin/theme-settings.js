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

        try {
            root.dispatchEvent(new CustomEvent('begonia:panelchange', { detail: { name: name } }));
        } catch (e) {
            // 旧浏览器不支持 CustomEvent 时忽略，图表在首次显示时仍会初始化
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
    var logoImageFields = root.querySelectorAll('[data-begonia-logo-image]');

    function syncLogoFields() {
        if (!logoTypeSelect || !logoImageFields.length) {
            return;
        }
        var hidden = logoTypeSelect.value !== 'image';
        for (var i = 0; i < logoImageFields.length; i++) {
            logoImageFields[i].hidden = hidden;
        }
    }

    if (logoTypeSelect) {
        logoTypeSelect.addEventListener('change', syncLogoFields);
        syncLogoFields();
    }

    /* ---------- 首页轮播可视化编辑器 ---------- */

    (function () {
        var carouselEditor = root.querySelector('[data-begonia-carousel-editor]');
        if (!carouselEditor) {
            return;
        }

        var carouselInput = root.querySelector('[data-begonia-carousel-input]');
        var carouselList = carouselEditor.querySelector('[data-begonia-carousel-list]');
        var carouselEmpty = carouselEditor.querySelector('[data-begonia-carousel-empty]');
        var carouselAdd = carouselEditor.querySelector('[data-begonia-carousel-add]');

        var carouselPosts = [];
        var postsEl = root.querySelector('[data-begonia-carousel-posts]');
        if (postsEl) {
            try {
                carouselPosts = JSON.parse(postsEl.textContent || '[]') || [];
            } catch (e) {
                carouselPosts = [];
            }
        }
        if (!Array.isArray(carouselPosts)) {
            carouselPosts = [];
        }

        var initialCarousel = [];
        if (carouselInput) {
            try {
                initialCarousel = JSON.parse(carouselInput.value || '[]') || [];
            } catch (e) {
                initialCarousel = [];
            }
        }
        if (!Array.isArray(initialCarousel)) {
            initialCarousel = [];
        }

        function carouselEl(tag, className) {
            var node = document.createElement(tag);
            if (className) {
                node.className = className;
            }
            return node;
        }

        function carouselField(itemEl, field) {
            return itemEl.querySelector('[data-carousel-field="' + field + '"]');
        }

        function carouselFieldValue(itemEl, field) {
            var input = carouselField(itemEl, field);
            return input ? String(input.value || '').trim() : '';
        }

        function createCarouselField(labelText, className) {
            var field = carouselEl('div', 'begonia-menu-field' + (className ? ' ' + className : ''));
            var label = carouselEl('label');
            label.textContent = labelText;
            field.appendChild(label);
            return field;
        }

        function createCarouselPostSelect(currentSlug) {
            var select = document.createElement('select');
            select.setAttribute('data-carousel-field', 'slug');
            select.setAttribute('aria-label', '选择文章');

            var placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = '选择文章…';
            select.appendChild(placeholder);

            var found = currentSlug === '';
            carouselPosts.forEach(function (post) {
                if (!post || !post.slug) {
                    return;
                }
                var option = document.createElement('option');
                option.value = String(post.slug);
                var title = String(post.title || '未命名文章');
                var date = String(post.date_iso || '');
                option.textContent = date !== '' ? title + '（' + date + '）' : title;
                if (String(post.slug) === currentSlug) {
                    found = true;
                    option.selected = true;
                }
                select.appendChild(option);
            });

            if (!found && currentSlug !== '') {
                var missing = document.createElement('option');
                missing.value = currentSlug;
                missing.textContent = '原文章已不存在或不可用';
                missing.selected = true;
                select.appendChild(missing);
            }

            return select;
        }

        function updateCarouselKind(itemEl) {
            var kindSelect = carouselField(itemEl, 'kind');
            var kind = kindSelect && kindSelect.value === 'link' ? 'link' : 'post';
            Array.prototype.forEach.call(itemEl.querySelectorAll('[data-carousel-kind-field]'), function (el) {
                el.hidden = el.getAttribute('data-carousel-kind-field') !== kind;
            });
        }

        function updateCarouselTitle(itemEl) {
            var kindSelect = carouselField(itemEl, 'kind');
            var kind = kindSelect && kindSelect.value === 'link' ? 'link' : 'post';
            var title = '';
            if (kind === 'post') {
                var slugSelect = carouselField(itemEl, 'slug');
                if (slugSelect && slugSelect.value !== '') {
                    var selected = slugSelect.options[slugSelect.selectedIndex];
                    title = selected ? String(selected.textContent || '') : '';
                }
            } else {
                title = carouselFieldValue(itemEl, 'title');
            }
            var titleEl = itemEl.querySelector('[data-carousel-title]');
            if (titleEl) {
                titleEl.textContent = title !== '' ? title : '轮播项';
            }
        }

        function createCarouselItem(item) {
            item = item && typeof item === 'object' ? item : {};
            var kind = item.kind === 'link'
                ? 'link'
                : (item.kind === 'post'
                    ? 'post'
                    : (String(item.slug || '').trim() !== '' ? 'post' : 'link'));

            var itemEl = carouselEl('div', 'begonia-menu-item begonia-carousel-item');
            itemEl.setAttribute('data-carousel-item', '');

            var head = carouselEl('div', 'begonia-menu-item-head');
            var titleEl = carouselEl('span', 'begonia-menu-item-title');
            titleEl.setAttribute('data-carousel-title', '');
            titleEl.textContent = '轮播项';
            head.appendChild(titleEl);

            var actions = carouselEl('div', 'begonia-menu-item-actions');
            [
                ['up', '上移', ''],
                ['down', '下移', ''],
                ['delete', '删除', 'begonia-menu-btn--danger']
            ].forEach(function (spec) {
                var button = carouselEl('button', 'begonia-menu-btn' + (spec[2] ? ' ' + spec[2] : ''));
                button.type = 'button';
                button.setAttribute('data-carousel-action', spec[0]);
                button.textContent = spec[1];
                actions.appendChild(button);
            });
            head.appendChild(actions);
            itemEl.appendChild(head);

            var fields = carouselEl('div', 'begonia-menu-fields');

            var kindField = createCarouselField('内容类型');
            var kindSelect = document.createElement('select');
            kindSelect.setAttribute('data-carousel-field', 'kind');
            kindSelect.setAttribute('aria-label', '内容类型');
            [['post', '文章'], ['link', '外部链接']].forEach(function (opt) {
                var option = document.createElement('option');
                option.value = opt[0];
                option.textContent = opt[1];
                if (opt[0] === kind) {
                    option.selected = true;
                }
                kindSelect.appendChild(option);
            });
            kindField.appendChild(kindSelect);
            fields.appendChild(kindField);

            var postField = createCarouselField('选择文章');
            postField.setAttribute('data-carousel-kind-field', 'post');
            postField.appendChild(createCarouselPostSelect(String(item.slug || '')));
            fields.appendChild(postField);

            [
                ['title', '标题', 'text', '显示在轮播图上的标题', ''],
                ['url', '链接', 'text', '以 https:// 开头的网址', 'begonia-menu-field--full'],
                ['image', '图片链接', 'text', '留空时使用默认封面', 'begonia-menu-field--full'],
                ['summary', '简介', 'textarea', '选填，显示在标题下方', 'begonia-menu-field--full'],
                ['date', '日期（选填）', 'date', '', '']
            ].forEach(function (def) {
                var field = createCarouselField(def[1], def[4]);
                field.setAttribute('data-carousel-kind-field', 'link');
                var input;
                if (def[2] === 'textarea') {
                    input = document.createElement('textarea');
                    input.rows = 2;
                } else {
                    input = document.createElement('input');
                    input.type = def[2];
                }
                input.setAttribute('data-carousel-field', def[0]);
                input.setAttribute('aria-label', def[1]);
                if (def[3]) {
                    input.placeholder = def[3];
                }
                input.value = String(item[def[0]] || '');
                field.appendChild(input);
                fields.appendChild(field);
            });

            itemEl.appendChild(fields);

            updateCarouselKind(itemEl);
            updateCarouselTitle(itemEl);
            return itemEl;
        }

        function serializeCarouselItem(itemEl) {
            var kind = carouselFieldValue(itemEl, 'kind') === 'link' ? 'link' : 'post';
            if (kind === 'post') {
                return {
                    kind: 'post',
                    slug: carouselFieldValue(itemEl, 'slug'),
                    title: '',
                    summary: '',
                    image: '',
                    url: '',
                    date: ''
                };
            }
            return {
                kind: 'link',
                slug: '',
                title: carouselFieldValue(itemEl, 'title'),
                summary: carouselFieldValue(itemEl, 'summary'),
                image: carouselFieldValue(itemEl, 'image'),
                url: carouselFieldValue(itemEl, 'url'),
                date: carouselFieldValue(itemEl, 'date')
            };
        }

        function serializeCarousel() {
            var items = [];
            Array.prototype.forEach.call(carouselList.children, function (itemEl) {
                if (itemEl.hasAttribute && itemEl.hasAttribute('data-carousel-item')) {
                    items.push(serializeCarouselItem(itemEl));
                }
            });
            return items;
        }

        function syncCarousel() {
            var data = serializeCarousel();
            if (carouselInput) {
                carouselInput.value = JSON.stringify(data);
            }
            if (carouselEmpty) {
                carouselEmpty.hidden = data.length > 0;
            }
        }

        initialCarousel.forEach(function (item) {
            carouselList.appendChild(createCarouselItem(item));
        });
        syncCarousel();

        if (carouselAdd) {
            carouselAdd.addEventListener('click', function () {
                var itemEl = createCarouselItem({kind: 'post', slug: ''});
                carouselList.appendChild(itemEl);
                syncCarousel();
                var kindSelect = carouselField(itemEl, 'kind');
                if (kindSelect) {
                    kindSelect.focus();
                }
            });
        }

        carouselEditor.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('[data-carousel-action]') : null;
            if (!button) {
                return;
            }
            var itemEl = button.closest('[data-carousel-item]');
            if (!itemEl) {
                return;
            }
            var action = button.getAttribute('data-carousel-action');
            if (action === 'delete') {
                itemEl.parentNode.removeChild(itemEl);
            } else if (action === 'up') {
                var previous = itemEl.previousElementSibling;
                if (previous && previous.hasAttribute('data-carousel-item')) {
                    itemEl.parentNode.insertBefore(itemEl, previous);
                }
            } else if (action === 'down') {
                var next = itemEl.nextElementSibling;
                if (next && next.hasAttribute('data-carousel-item')) {
                    itemEl.parentNode.insertBefore(next, itemEl);
                }
            }
            syncCarousel();
        });

        function handleCarouselChange(event) {
            var target = event.target;
            if (!target || !target.getAttribute) {
                return;
            }
            var itemEl = target.closest ? target.closest('[data-carousel-item]') : null;
            if (!itemEl) {
                return;
            }
            if (target.getAttribute('data-carousel-field') === 'kind') {
                updateCarouselKind(itemEl);
            }
            updateCarouselTitle(itemEl);
            syncCarousel();
        }

        carouselEditor.addEventListener('input', handleCarouselChange);
        carouselEditor.addEventListener('change', handleCarouselChange);

        var carouselForm = root.querySelector('.begonia-settings-form');
        if (carouselForm) {
            carouselForm.addEventListener('submit', syncCarousel);
        }
    })();

    /* ---------- 社交链接可视化编辑器 ---------- */

    (function () {
        var socialsEditor = root.querySelector('[data-begonia-socials-editor]');
        if (!socialsEditor) {
            return;
        }

        var socialsInput = root.querySelector('[data-begonia-socials-input]');
        var socialsList = socialsEditor.querySelector('[data-begonia-socials-list]');
        var socialsEmpty = socialsEditor.querySelector('[data-begonia-socials-empty]');
        var socialsAdd = socialsEditor.querySelector('[data-begonia-socials-add]');

        var platforms = [];
        var platformsEl = root.querySelector('[data-begonia-socials-platforms]');
        if (platformsEl) {
            try {
                platforms = JSON.parse(platformsEl.textContent || '[]') || [];
            } catch (e) {
                platforms = [];
            }
        }
        if (!Array.isArray(platforms)) {
            platforms = [];
        }
        platforms = platforms.filter(function (platform) {
            return platform && typeof platform === 'object' && String(platform.name || '') !== '';
        });
        if (!platforms.length) {
            platforms = [
                {name: 'github', label: 'GitHub', placeholder: '填写 GitHub 主页链接'},
                {name: 'rss', label: 'RSS', placeholder: '填写 RSS 链接'},
                {name: 'email', label: '邮箱', placeholder: 'name@example.com'},
                {name: 'wechat', label: '微信', placeholder: '填写微信号或链接'},
                {name: 'bilibili', label: 'Bilibili', placeholder: '填写 Bilibili 主页链接'},
                {name: 'qq', label: 'QQ', placeholder: '填写 QQ 号或链接'}
            ];
        }

        var initialSocials = [];
        if (socialsInput) {
            try {
                initialSocials = JSON.parse(socialsInput.value || '[]') || [];
            } catch (e) {
                initialSocials = [];
            }
        }
        if (!Array.isArray(initialSocials)) {
            initialSocials = [];
        }

        function socialEl(tag, className) {
            var node = document.createElement(tag);
            if (className) {
                node.className = className;
            }
            return node;
        }

        function socialPlatform(name) {
            for (var i = 0; i < platforms.length; i++) {
                if (String(platforms[i].name) === name) {
                    return platforms[i];
                }
            }
            return null;
        }

        function socialField(itemEl, field) {
            return itemEl.querySelector('[data-social-field="' + field + '"]');
        }

        function socialFieldValue(itemEl, field) {
            var input = socialField(itemEl, field);
            return input ? String(input.value || '').trim() : '';
        }

        function ensureSocialUrl(name, value) {
            value = String(value || '').trim();
            if (value === '') {
                return '';
            }
            if (/^[a-z][a-z0-9+.-]*:/i.test(value) || value.charAt(0) === '/' || value.charAt(0) === '#') {
                return value;
            }
            return (name === 'email' ? 'mailto:' : '/') + value;
        }

        function stripSocialMailto(itemEl) {
            var name = socialFieldValue(itemEl, 'name');
            var mode = socialFieldValue(itemEl, 'mode');
            var input = socialField(itemEl, 'value');
            if (input && name === 'email' && mode !== 'copy') {
                input.value = String(input.value || '').replace(/^mailto:/i, '');
            }
        }

        function updateSocialField(itemEl) {
            var name = socialFieldValue(itemEl, 'name');
            var mode = socialFieldValue(itemEl, 'mode') === 'copy' ? 'copy' : 'link';
            var platform = socialPlatform(name) || platforms[0];

            var titleEl = itemEl.querySelector('[data-social-title]');
            if (titleEl) {
                titleEl.textContent = platform && platform.label ? String(platform.label) : '社交链接';
            }

            var labelText = '链接';
            var placeholder = platform && platform.placeholder ? String(platform.placeholder) : '填写链接';
            if (mode === 'copy') {
                labelText = '复制内容';
                placeholder = '填写点击后要复制的内容';
            } else if (name === 'email') {
                labelText = '邮箱地址';
                placeholder = 'name@example.com';
            }

            var valueField = itemEl.querySelector('[data-social-value-field]');
            var labelEl = valueField ? valueField.querySelector('label') : null;
            if (labelEl) {
                labelEl.textContent = labelText;
            }
            var valueInput = socialField(itemEl, 'value');
            if (valueInput) {
                valueInput.setAttribute('aria-label', labelText);
                valueInput.placeholder = placeholder;
            }
        }

        function createSocialItem(item) {
            item = item && typeof item === 'object' ? item : {};
            var name = String(item.name || '').toLowerCase();
            var matched = socialPlatform(name);
            if (!matched) {
                name = String(platforms[0].name);
                matched = platforms[0];
            }

            var url = String(item.url || '').trim();
            var copy = String(item.copy || '').trim();
            var mode = copy !== '' && url === '' ? 'copy' : 'link';
            var value = mode === 'copy' ? copy : url;
            if (mode === 'link' && name === 'email') {
                value = value.replace(/^mailto:/i, '');
            }

            var itemEl = socialEl('div', 'begonia-menu-item begonia-social-item');
            itemEl.setAttribute('data-social-item', '');

            var head = socialEl('div', 'begonia-menu-item-head');
            var titleEl = socialEl('span', 'begonia-menu-item-title');
            titleEl.setAttribute('data-social-title', '');
            titleEl.textContent = matched.label || '社交链接';
            head.appendChild(titleEl);

            var actions = socialEl('div', 'begonia-menu-item-actions');
            [
                ['up', '上移', ''],
                ['down', '下移', ''],
                ['delete', '删除', 'begonia-menu-btn--danger']
            ].forEach(function (spec) {
                var button = socialEl('button', 'begonia-menu-btn' + (spec[2] ? ' ' + spec[2] : ''));
                button.type = 'button';
                button.setAttribute('data-social-action', spec[0]);
                button.textContent = spec[1];
                actions.appendChild(button);
            });
            head.appendChild(actions);
            itemEl.appendChild(head);

            var fields = socialEl('div', 'begonia-menu-fields');

            var platformField = socialEl('div', 'begonia-menu-field');
            var platformLabel = socialEl('label');
            platformLabel.textContent = '平台';
            platformField.appendChild(platformLabel);
            var platformSelect = socialEl('select');
            platformSelect.setAttribute('data-social-field', 'name');
            platformSelect.setAttribute('aria-label', '平台');
            platforms.forEach(function (platform) {
                var option = document.createElement('option');
                option.value = String(platform.name);
                option.textContent = String(platform.label || platform.name);
                if (String(platform.name) === name) {
                    option.selected = true;
                }
                platformSelect.appendChild(option);
            });
            platformField.appendChild(platformSelect);
            fields.appendChild(platformField);

            var modeField = socialEl('div', 'begonia-menu-field');
            var modeLabel = socialEl('label');
            modeLabel.textContent = '点击后';
            modeField.appendChild(modeLabel);
            var modeSelect = socialEl('select');
            modeSelect.setAttribute('data-social-field', 'mode');
            modeSelect.setAttribute('aria-label', '点击后');
            [
                ['link', '打开链接'],
                ['copy', '复制内容']
            ].forEach(function (opt) {
                var option = document.createElement('option');
                option.value = opt[0];
                option.textContent = opt[1];
                if (opt[0] === mode) {
                    option.selected = true;
                }
                modeSelect.appendChild(option);
            });
            modeField.appendChild(modeSelect);
            fields.appendChild(modeField);

            var valueField = socialEl('div', 'begonia-menu-field begonia-menu-field--full');
            valueField.setAttribute('data-social-value-field', '');
            var valueLabel = socialEl('label');
            valueLabel.textContent = '链接';
            valueField.appendChild(valueLabel);
            var valueInput = socialEl('input');
            valueInput.type = 'text';
            valueInput.setAttribute('data-social-field', 'value');
            valueInput.setAttribute('aria-label', '链接');
            valueInput.value = value;
            valueField.appendChild(valueInput);
            fields.appendChild(valueField);

            itemEl.appendChild(fields);
            updateSocialField(itemEl);
            return itemEl;
        }

        function serializeSocialItem(itemEl) {
            var name = socialFieldValue(itemEl, 'name') || String(platforms[0].name);
            var mode = socialFieldValue(itemEl, 'mode') === 'copy' ? 'copy' : 'link';
            var value = socialFieldValue(itemEl, 'value');
            var url = '';
            var copy = '';
            if (mode === 'copy') {
                copy = value;
            } else {
                url = ensureSocialUrl(name, value);
            }
            return {
                name: name,
                url: url,
                copy: copy
            };
        }

        function serializeSocials() {
            var items = [];
            Array.prototype.forEach.call(socialsList.children, function (itemEl) {
                if (itemEl.hasAttribute && itemEl.hasAttribute('data-social-item')) {
                    items.push(serializeSocialItem(itemEl));
                }
            });
            return items;
        }

        function syncSocials() {
            var data = serializeSocials();
            if (socialsInput) {
                socialsInput.value = JSON.stringify(data);
            }
            if (socialsEmpty) {
                socialsEmpty.hidden = data.length > 0;
            }
        }

        initialSocials.forEach(function (item) {
            socialsList.appendChild(createSocialItem(item));
        });
        syncSocials();

        if (socialsAdd) {
            socialsAdd.addEventListener('click', function () {
                var itemEl = createSocialItem({name: String(platforms[0].name), url: '', copy: ''});
                socialsList.appendChild(itemEl);
                syncSocials();
                var platformSelect = socialField(itemEl, 'name');
                if (platformSelect) {
                    platformSelect.focus();
                }
            });
        }

        socialsEditor.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('[data-social-action]') : null;
            if (!button) {
                return;
            }
            var itemEl = button.closest('[data-social-item]');
            if (!itemEl) {
                return;
            }
            var action = button.getAttribute('data-social-action');
            if (action === 'delete') {
                itemEl.parentNode.removeChild(itemEl);
            } else if (action === 'up') {
                var previous = itemEl.previousElementSibling;
                if (previous && previous.hasAttribute('data-social-item')) {
                    itemEl.parentNode.insertBefore(itemEl, previous);
                }
            } else if (action === 'down') {
                var next = itemEl.nextElementSibling;
                if (next && next.hasAttribute('data-social-item')) {
                    itemEl.parentNode.insertBefore(next, itemEl);
                }
            }
            syncSocials();
        });

        function handleSocialChange(event) {
            var target = event.target;
            if (!target || !target.getAttribute) {
                return;
            }
            var itemEl = target.closest ? target.closest('[data-social-item]') : null;
            if (!itemEl) {
                return;
            }
            var field = target.getAttribute('data-social-field');
            if (field === 'name' || field === 'mode') {
                stripSocialMailto(itemEl);
            }
            if (field) {
                updateSocialField(itemEl);
                syncSocials();
            }
        }

        socialsEditor.addEventListener('input', handleSocialChange);
        socialsEditor.addEventListener('change', handleSocialChange);

        var socialsForm = root.querySelector('.begonia-settings-form');
        if (socialsForm) {
            socialsForm.addEventListener('submit', syncSocials);
        }
    })();

    /* ---------- 页脚更多链接可视化编辑器 ---------- */

    (function () {
        var linksEditor = root.querySelector('[data-begonia-links-editor]');
        if (!linksEditor) {
            return;
        }

        var linksInput = root.querySelector('[data-begonia-links-input]');
        var linksList = linksEditor.querySelector('[data-begonia-links-list]');
        var linksEmpty = linksEditor.querySelector('[data-begonia-links-empty]');
        var linksAdd = linksEditor.querySelector('[data-begonia-links-add]');

        var fixedLinks = [];
        var fixedEl = root.querySelector('[data-begonia-links-fixed]');
        if (fixedEl) {
            try {
                fixedLinks = JSON.parse(fixedEl.textContent || '[]') || [];
            } catch (e) {
                fixedLinks = [];
            }
        }
        if (!Array.isArray(fixedLinks)) {
            fixedLinks = [];
        }

        var initialLinks = [];
        if (linksInput) {
            try {
                initialLinks = JSON.parse(linksInput.value || '[]') || [];
            } catch (e) {
                initialLinks = [];
            }
        }
        if (!Array.isArray(initialLinks)) {
            initialLinks = [];
        }

        function linksEl(tag, className) {
            var node = document.createElement(tag);
            if (className) {
                node.className = className;
            }
            return node;
        }

        function linksField(itemEl, field) {
            return itemEl.querySelector('[data-footer-link-field="' + field + '"]');
        }

        function linksFieldValue(itemEl, field) {
            var input = linksField(itemEl, field);
            return input ? String(input.value || '').trim() : '';
        }

        function createLinksFixedItem(item) {
            item = item && typeof item === 'object' ? item : {};
            var name = String(item.name || '链接');
            var url = String(item.url || '');

            var itemEl = linksEl('div', 'begonia-menu-item begonia-footer-link-item begonia-footer-link-item--fixed');
            itemEl.setAttribute('data-footer-link-fixed', '');

            var head = linksEl('div', 'begonia-menu-item-head');
            var titleEl = linksEl('span', 'begonia-menu-item-title');
            titleEl.textContent = name;
            head.appendChild(titleEl);
            var tagEl = linksEl('span', 'begonia-footer-link-fixed-tag');
            tagEl.textContent = '固定';
            head.appendChild(tagEl);
            itemEl.appendChild(head);

            var fields = linksEl('div', 'begonia-menu-fields');
            [
                ['名称', name, ''],
                ['链接', url, 'begonia-menu-field--full']
            ].forEach(function (def) {
                var field = linksEl('div', 'begonia-menu-field' + (def[2] ? ' ' + def[2] : ''));
                var label = linksEl('label');
                label.textContent = def[0];
                var input = linksEl('input');
                input.type = 'text';
                input.value = def[1];
                input.readOnly = true;
                input.tabIndex = -1;
                input.setAttribute('aria-label', def[0]);
                field.appendChild(label);
                field.appendChild(input);
                fields.appendChild(field);
            });
            itemEl.appendChild(fields);
            return itemEl;
        }

        function updateLinksTitle(itemEl) {
            var nameInput = linksField(itemEl, 'name');
            var titleEl = itemEl.querySelector('[data-footer-link-title]');
            if (titleEl) {
                var value = nameInput ? String(nameInput.value || '').trim() : '';
                titleEl.textContent = value !== '' ? value : '链接';
            }
        }

        function createLinksItem(item) {
            item = item && typeof item === 'object' ? item : {};

            var itemEl = linksEl('div', 'begonia-menu-item begonia-footer-link-item');
            itemEl.setAttribute('data-footer-link-item', '');

            var head = linksEl('div', 'begonia-menu-item-head');
            var titleEl = linksEl('span', 'begonia-menu-item-title');
            titleEl.setAttribute('data-footer-link-title', '');
            head.appendChild(titleEl);
            var actions = linksEl('div', 'begonia-menu-item-actions');
            [
                ['up', '上移', ''],
                ['down', '下移', ''],
                ['delete', '删除', 'begonia-menu-btn--danger']
            ].forEach(function (spec) {
                var button = linksEl('button', 'begonia-menu-btn' + (spec[2] ? ' ' + spec[2] : ''));
                button.type = 'button';
                button.setAttribute('data-footer-link-action', spec[0]);
                button.textContent = spec[1];
                actions.appendChild(button);
            });
            head.appendChild(actions);
            itemEl.appendChild(head);

            var fields = linksEl('div', 'begonia-menu-fields');
            [
                ['name', '名称', '例如 友链', ''],
                ['url', '链接', '填写链接', 'begonia-menu-field--full']
            ].forEach(function (def) {
                var field = linksEl('div', 'begonia-menu-field' + (def[3] ? ' ' + def[3] : ''));
                var label = linksEl('label');
                label.textContent = def[1];
                var input = linksEl('input');
                input.type = 'text';
                input.setAttribute('data-footer-link-field', def[0]);
                input.setAttribute('aria-label', def[1]);
                input.placeholder = def[2];
                input.value = String(item[def[0]] || '');
                field.appendChild(label);
                field.appendChild(input);
                fields.appendChild(field);
            });
            itemEl.appendChild(fields);

            updateLinksTitle(itemEl);
            return itemEl;
        }

        function serializeLinks() {
            var items = [];
            Array.prototype.forEach.call(linksList.children, function (itemEl) {
                if (itemEl.hasAttribute && itemEl.hasAttribute('data-footer-link-item')) {
                    items.push({
                        name: linksFieldValue(itemEl, 'name'),
                        url: linksFieldValue(itemEl, 'url')
                    });
                }
            });
            return items;
        }

        function syncLinks() {
            var data = serializeLinks();
            if (linksInput) {
                linksInput.value = JSON.stringify(data);
            }
            if (linksEmpty) {
                linksEmpty.hidden = data.length > 0;
            }
        }

        fixedLinks.forEach(function (item) {
            linksList.appendChild(createLinksFixedItem(item));
        });
        initialLinks.forEach(function (item) {
            linksList.appendChild(createLinksItem(item));
        });
        syncLinks();

        if (linksAdd) {
            linksAdd.addEventListener('click', function () {
                var itemEl = createLinksItem({name: '', url: ''});
                linksList.appendChild(itemEl);
                syncLinks();
                var nameInput = linksField(itemEl, 'name');
                if (nameInput) {
                    nameInput.focus();
                }
            });
        }

        linksEditor.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('[data-footer-link-action]') : null;
            if (!button) {
                return;
            }
            var itemEl = button.closest('[data-footer-link-item]');
            if (!itemEl) {
                return;
            }
            var action = button.getAttribute('data-footer-link-action');
            if (action === 'delete') {
                itemEl.parentNode.removeChild(itemEl);
            } else if (action === 'up') {
                var previous = itemEl.previousElementSibling;
                if (previous && previous.hasAttribute('data-footer-link-item')) {
                    itemEl.parentNode.insertBefore(itemEl, previous);
                }
            } else if (action === 'down') {
                var next = itemEl.nextElementSibling;
                if (next && next.hasAttribute('data-footer-link-item')) {
                    itemEl.parentNode.insertBefore(next, itemEl);
                }
            }
            syncLinks();
        });

        function handleLinksChange(event) {
            var target = event.target;
            if (!target || !target.getAttribute) {
                return;
            }
            var itemEl = target.closest ? target.closest('[data-footer-link-item]') : null;
            if (!itemEl) {
                return;
            }
            if (target.getAttribute('data-footer-link-field') === 'name') {
                updateLinksTitle(itemEl);
            }
            syncLinks();
        }

        linksEditor.addEventListener('input', handleLinksChange);
        linksEditor.addEventListener('change', handleLinksChange);

        var linksForm = root.querySelector('.begonia-settings-form');
        if (linksForm) {
            linksForm.addEventListener('submit', syncLinks);
        }
    })();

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
            var fallback = itemEl.getAttribute('data-level') === '1' ? '菜单项' : '子项';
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
        select.setAttribute('aria-label', '从已有页面选择链接');

        var placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = '选择已有页面…';
        select.appendChild(placeholder);

        pages.forEach(function (page) {
            if (!page || !page.url) {
                return;
            }
            var option = document.createElement('option');
            option.value = String(page.url);
            option.textContent = String(page.title || '未命名页面');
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
        title.textContent = String(item.name || '').trim() || (level > 1 ? '子项' : '菜单项');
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
        if (window.begoniaIconPicker && typeof window.begoniaIconPicker.create === 'function') {
            var iconPicker = window.begoniaIconPicker.create({
                value: String(item.icon || ''),
                placeholder: '选择或填写图标类名',
                inputLabel: '图标',
                inputAttributes: {
                    'data-menu-field': 'icon',
                    'list': 'begonia-menu-icon-list'
                }
            });
            iconPicker.previewIcon.setAttribute('data-menu-icon-preview', '');
            iconField.appendChild(iconPicker.el);
        } else {
            // 图标选择器脚本未加载时的兼容回退：保留手写类名与预览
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
            iconInput.placeholder = '选择或填写图标类名';
            iconInput.value = String(item.icon || '');
            iconRow.appendChild(iconPreview);
            iconRow.appendChild(iconInput);
            iconField.appendChild(iconRow);
        }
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
        urlInput.placeholder = '填写链接';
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
                if (!window.confirm('确定删除这个菜单项及其子项吗？')) {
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
