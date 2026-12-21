/**
 * 文章撰写页扩展：动态（type=moment）标题 / 缩略名 / 正文 / 配图栏
 *
 *   · 选择「动态」时：
 *       - 标题输入框隐藏，改为展示自动生成的「YYYY-MM-DD HH:MM 的动态」
 *       - 缩略名自动生成 moment-YYYY-MM-DD-HH-MM（只读）
 *       - 链接展示改为「功能设置 → 永久链接」配置的样式（新文章显示 {cid} 占位，
 *         {datetime} 按发布日期生成，同一分钟有多条时同步追加 -1、-2…）
 *       - 隐藏的自定义字段 fields[moment] 存放动态结构化 JSON：
 *         {"content":"…","images":[…],"columns":2|3,"markdown":true|false}
 *       - 显示「动态配图」栏目：按需增删的图片链接行（默认 1 行，可点 + 添加到上限，
 *         每行带删除图标）+ 每行 2/3 个布局选择
 *       - 编辑已有动态时读取 fields[moment] 回填正文输入框、配图行与布局
 *   · 保存时配图与布局经隐藏字段 begonia_moment_json 提交，由服务端把正文、
 *     配图与布局重新组装为 JSON 写回 fields[moment]，并清空正文列
 *   · 切回「文章」时恢复原标题 / 缩略名 / 链接显示，并禁用 fields[moment]
 */
(function () {
    'use strict';

    var config = window.begoniaPostFields || {};
    var MAX_IMAGES = parseInt(config.maxImages, 10);
    if (!(MAX_IMAGES > 0)) MAX_IMAGES = 36;
    var DEFAULT_NOW = typeof config.now === 'string' ? config.now : '';
    var MOMENT_PATTERN = typeof config.momentPattern === 'string' && config.momentPattern
        ? config.momentPattern
        : '/moments/{cid}.html';
    var MOMENT_DATETIMES = (config.momentDatetimes && typeof config.momentDatetimes === 'object' && !Array.isArray(config.momentDatetimes))
        ? config.momentDatetimes
        : {};

    function pad2(value) {
        return value < 10 ? '0' + value : String(value);
    }

    function localNowText() {
        var now = new Date();
        return now.getFullYear() + '-' + pad2(now.getMonth() + 1) + '-' + pad2(now.getDate())
            + ' ' + pad2(now.getHours()) + ':' + pad2(now.getMinutes());
    }

    function normalizeDateText(value) {
        var text = String(value == null ? '' : value).trim();
        return /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/.test(text) ? text : '';
    }

    function buildTitle(dateText) {
        return dateText + ' 的动态';
    }

    function buildSlug(dateText) {
        return 'moment-' + dateText.replace(' ', '-').replace(':', '-');
    }

    function isValidImageUrl(url) {
        return /^(https?:\/\/|\/)/i.test(url);
    }

    function normalizeMomentData(parsed) {
        var images = [];
        var list = parsed && Array.isArray(parsed.images) ? parsed.images : [];
        list.forEach(function (item) {
            if (typeof item !== 'string') return;
            var url = item.trim();
            if (!url) return;
            images.push(url);
        });
        images = images.slice(0, MAX_IMAGES);
        var columnsRaw = parsed ? parsed.columns : undefined;
        var columns = Number(columnsRaw) === 2 ? 2 : 3;
        var content = parsed && typeof parsed.content === 'string' ? parsed.content : '';
        var markdownRaw = parsed ? parsed.markdown : false;
        var markdown = markdownRaw === true || markdownRaw === 1 || markdownRaw === '1';
        return {
            content: content,
            images: images,
            columns: columns,
            markdown: markdown
        };
    }

    /**
     * 解析自定义字段 fields[moment] 中的动态结构化 JSON
     * 返回 { content, images, columns, markdown }，无合法数据返回 null
     */
    function parseMomentData(raw) {
        var text = String(raw == null ? '' : raw).trim();
        if (!text) return null;
        try {
            var parsed = JSON.parse(text);
            if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) return null;
            if (!('content' in parsed)
                && !('images' in parsed)
                && !('columns' in parsed)) {
                return null;
            }
            return normalizeMomentData(parsed);
        } catch (e) {
            return null;
        }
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

    function initForm(form) {
        if (form.getAttribute('data-begonia-post-fields') === 'true') {
            return;
        }
        var typeSelect = form.querySelector('select[name="fields[type]"]');
        var titleInput = form.querySelector('#title');
        var slugInput = form.querySelector('#slug');
        var dateInput = form.querySelector('#date');
        var textarea = form.querySelector('#text');
        if (!typeSelect || !titleInput || !slugInput || !dateInput || !textarea) {
            return;
        }
        form.setAttribute('data-begonia-post-fields', 'true');

        /* ---------- 动态结构化数据字段（隐藏） ---------- */

        var momentField = form.querySelector('input[name="fields[moment]"]');
        if (momentField) {
            var momentFieldRow = momentField.closest('li.field');
            if (momentFieldRow) {
                setHidden(momentFieldRow, true);
            }
        }

        /* ---------- 标题展示（动态模式替代输入框） ---------- */

        var titleWrap = titleInput.closest('p.title') || titleInput.parentNode;
        var titleDisplay = createElement('div', 'begonia-moment-title');
        titleDisplay.id = 'begonia-moment-title';
        titleDisplay.setAttribute('aria-live', 'polite');
        setHidden(titleDisplay, true);
        if (titleWrap && titleWrap.parentNode) {
            titleWrap.parentNode.insertBefore(titleDisplay, titleWrap.nextSibling);
        } else {
            titleInput.parentNode.insertBefore(titleDisplay, titleInput.nextSibling);
        }

        /* ---------- 链接展示（动态模式按配置的说说链接样式显示） ---------- */

        var slugLine = form.querySelector('.url-slug');
        var permalinkDisplay = createElement('p', 'mono begonia-moment-permalink');
        permalinkDisplay.id = 'begonia-moment-permalink';
        setHidden(permalinkDisplay, true);
        if (slugLine && slugLine.parentNode) {
            slugLine.parentNode.insertBefore(permalinkDisplay, slugLine.nextSibling);
        } else {
            slugInput.parentNode.insertBefore(permalinkDisplay, slugInput.nextSibling);
        }

        var cidInput = form.querySelector('input[name="cid"]');
        function currentCidNumber() {
            var cid = cidInput ? parseInt(cidInput.value, 10) : 0;
            return cid > 0 ? cid : 0;
        }

        function momentDatetimeSlug(dateText, cidNumber) {
            var base = dateText.replace(' ', '-').replace(':', '-');
            var existing = cidNumber > 0 ? String(MOMENT_DATETIMES[String(cidNumber)] || '') : '';
            if (existing && (existing === base || existing.indexOf(base + '-') === 0)) {
                return existing;
            }
            var count = 0;
            Object.keys(MOMENT_DATETIMES).forEach(function (key) {
                if (cidNumber > 0 && String(key) === String(cidNumber)) {
                    return;
                }
                var value = String(MOMENT_DATETIMES[key] || '');
                if (value === base || value.indexOf(base + '-') === 0) {
                    count++;
                }
            });
            return count > 0 ? base + '-' + count : base;
        }

        function buildMomentLink(dateText, cidNumber) {
            var cidText = cidNumber > 0 ? String(cidNumber) : '{cid}';
            var link = MOMENT_PATTERN.replace(/\{cid\}/g, cidText);
            if (link.indexOf('{datetime}') !== -1) {
                link = link.replace(/\{datetime\}/g, momentDatetimeSlug(dateText, cidNumber));
            }
            return link;
        }

        /* ---------- 动态配图栏目 ---------- */

        var panel = createElement('section', 'begonia-moment-panel typecho-post-option');
        panel.id = 'begonia-moment-panel';
        setHidden(panel, true);

        var heading = createElement('label', 'typecho-label');
        heading.textContent = '动态配图';
        var help = createElement('p', 'description');
        help.textContent = '最多 ' + MAX_IMAGES + ' 张图片，填写图片链接即可。';

        var imageGrid = createElement('div', 'begonia-moment-image-grid');
        var imageToolbar = createElement('div', 'begonia-moment-image-toolbar');
        var addButton = createElement('button', 'begonia-moment-image-add');
        addButton.type = 'button';
        var addPlus = createElement('span', 'begonia-moment-image-add-icon');
        addPlus.setAttribute('aria-hidden', 'true');
        addPlus.textContent = '+';
        addButton.appendChild(addPlus);
        addButton.appendChild(document.createTextNode(' 添加图片'));
        var imageCount = createElement('span', 'begonia-moment-image-count');
        imageToolbar.appendChild(addButton);
        imageToolbar.appendChild(imageCount);

        var layoutRow = createElement('div', 'begonia-moment-layout');
        var layoutLabel = createElement('label', 'begonia-moment-layout-label');
        layoutLabel.setAttribute('for', 'begonia-moment-columns');
        layoutLabel.textContent = '每行图片数';
        var columnsSelect = createElement('select');
        columnsSelect.id = 'begonia-moment-columns';
        [
            { value: '3', text: '一行 3 个' },
            { value: '2', text: '一行 2 个' }
        ].forEach(function (item) {
            var option = document.createElement('option');
            option.value = item.value;
            option.textContent = item.text;
            columnsSelect.appendChild(option);
        });
        columnsSelect.value = '3';
        layoutRow.appendChild(layoutLabel);
        layoutRow.appendChild(columnsSelect);

        panel.appendChild(heading);
        panel.appendChild(help);
        panel.appendChild(imageGrid);
        panel.appendChild(imageToolbar);
        panel.appendChild(layoutRow);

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

        var hiddenJson = createElement('input');
        hiddenJson.type = 'hidden';
        hiddenJson.name = 'begonia_moment_json';
        hiddenJson.id = 'begonia-moment-json';
        hiddenJson.value = '';
        form.appendChild(hiddenJson);

        /* ---------- 状态与交互 ---------- */

        var isMoment = false;
        var momentLoaded = false;
        var savedTitle = titleInput.value;
        var savedSlug = slugInput.value;
        var imageInputs = [];

        function momentDateText() {
            return normalizeDateText(dateInput.value)
                || normalizeDateText(DEFAULT_NOW)
                || normalizeDateText(localNowText());
        }

        function refreshTitleAndSlug() {
            if (!isMoment) return;
            var dateText = momentDateText();
            var title = buildTitle(dateText);
            titleInput.value = title;
            titleDisplay.textContent = title;
            slugInput.value = buildSlug(dateText);
            permalinkDisplay.textContent = buildMomentLink(dateText, currentCidNumber());
        }

        function collectImages() {
            var images = [];
            imageInputs.forEach(function (input) {
                var url = String(input.value || '').trim();
                if (url && isValidImageUrl(url)) {
                    images.push(url);
                }
            });
            return images.slice(0, MAX_IMAGES);
        }

        function updateImageState() {
            imageInputs.forEach(function (input) {
                var url = String(input.value || '').trim();
                input.classList.toggle('is-invalid', url !== '' && !isValidImageUrl(url));
            });
        }

        function syncHiddenJson() {
            if (!isMoment) {
                hiddenJson.value = '';
                return;
            }
            var columns = Number(columnsSelect.value) === 2 ? 2 : 3;
            hiddenJson.value = JSON.stringify({
                images: collectImages(),
                columns: columns
            });
        }

        function renumberRows() {
            imageInputs.forEach(function (input, idx) {
                var field = input.parentNode;
                if (field) {
                    var badge = field.querySelector('.begonia-moment-image-index');
                    if (badge) badge.textContent = String(idx + 1);
                }
                input.setAttribute('aria-label', '动态配图 ' + (idx + 1));
            });
        }

        function updateAddState() {
            addButton.disabled = imageInputs.length >= MAX_IMAGES;
            imageCount.textContent = imageInputs.length + ' / ' + MAX_IMAGES;
        }

        function removeImageRow(input) {
            var index = imageInputs.indexOf(input);
            if (index === -1) return;
            var field = input.parentNode;
            if (field && field.parentNode) {
                field.parentNode.removeChild(field);
            }
            imageInputs.splice(index, 1);
            renumberRows();
            updateAddState();
            syncHiddenJson();
        }

        function addImageRow(value) {
            if (imageInputs.length >= MAX_IMAGES) return null;

            var field = createElement('div', 'begonia-moment-image-field');
            var badge = createElement('span', 'begonia-moment-image-index');
            var input = createElement('input', 'text w-100');
            input.type = 'text';
            input.autocomplete = 'off';
            input.placeholder = '粘贴图片链接';
            input.value = value == null ? '' : String(value);

            var removeButton = createElement('button', 'begonia-moment-image-remove');
            removeButton.type = 'button';
            removeButton.setAttribute('aria-label', '删除这张图片');
            removeButton.setAttribute('title', '删除');
            removeButton.textContent = '×';
            removeButton.addEventListener('click', function () {
                removeImageRow(input);
            });

            input.addEventListener('input', function () {
                updateImageState();
                syncHiddenJson();
            });
            input.addEventListener('change', function () {
                updateImageState();
                syncHiddenJson();
            });

            field.appendChild(badge);
            field.appendChild(input);
            field.appendChild(removeButton);
            imageGrid.appendChild(field);
            imageInputs.push(input);

            renumberRows();
            updateAddState();
            updateImageState();
            syncHiddenJson();
            return input;
        }

        function setImageValues(images) {
            imageGrid.textContent = '';
            imageInputs = [];
            var list = Array.isArray(images) ? images.slice(0, MAX_IMAGES) : [];
            list.forEach(function (url) {
                addImageRow(url);
            });
            if (!imageInputs.length) {
                addImageRow('');
            }
            updateAddState();
            updateImageState();
            syncHiddenJson();
        }

        function ensureMarkdownInput() {
            if (form.querySelector('input[name="markdown"]')) return;
            var input = createElement('input');
            input.type = 'hidden';
            input.name = 'markdown';
            input.value = '1';
            form.appendChild(input);
        }

        function loadMomentDataOnce() {
            if (momentLoaded) return;
            momentLoaded = true;
            if (!momentField) return;
            var parsed = parseMomentData(momentField.value);
            if (!parsed) return;
            textarea.value = parsed.content;
            setImageValues(parsed.images);
            columnsSelect.value = String(parsed.columns);
            if (parsed.markdown) {
                ensureMarkdownInput();
            }
        }

        function applyMode() {
            var moment = typeSelect.value === 'moment';
            if (moment) {
                if (!isMoment) {
                    savedTitle = titleInput.value;
                    savedSlug = slugInput.value;
                }
                isMoment = true;
                if (momentField) momentField.disabled = false;
                setHidden(titleWrap, true);
                setHidden(titleDisplay, false);
                setHidden(slugLine, true);
                setHidden(permalinkDisplay, false);
                slugInput.readOnly = true;
                setHidden(panel, false);
                loadMomentDataOnce();
                if (!imageInputs.length) {
                    addImageRow('');
                }
                refreshTitleAndSlug();
                syncHiddenJson();
            } else {
                if (momentField) momentField.disabled = true;
                if (isMoment) {
                    isMoment = false;
                    setHidden(titleWrap, false);
                    setHidden(titleDisplay, true);
                    titleInput.value = savedTitle;
                    setHidden(slugLine, false);
                    setHidden(permalinkDisplay, true);
                    slugInput.readOnly = false;
                    slugInput.value = savedSlug;
                    setHidden(panel, true);
                    hiddenJson.value = '';
                }
            }
        }

        typeSelect.addEventListener('change', applyMode);
        dateInput.addEventListener('input', refreshTitleAndSlug);
        dateInput.addEventListener('change', refreshTitleAndSlug);
        dateInput.addEventListener('blur', refreshTitleAndSlug);

        addButton.addEventListener('click', function () {
            var input = addImageRow('');
            if (input) input.focus();
        });
        columnsSelect.addEventListener('change', syncHiddenJson);

        form.addEventListener('submit', function () {
            if (!isMoment) return;
            refreshTitleAndSlug();
            syncHiddenJson();
        });

        updateAddState();
        applyMode();
    }

    function init() {
        var forms = document.querySelectorAll('form[name="write_post"]');
        Array.prototype.forEach.call(forms, function (form) {
            if (form.querySelector('select[name="fields[type]"]')) {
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
