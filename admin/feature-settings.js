/**
 * 功能设置页交互：链接样式预设 / 自定义输入切换与示例预览
 */
(function () {
    'use strict';

    var root = document.querySelector('[data-begonia-settings]');
    if (!root) {
        return;
    }

    var pickers = Array.prototype.slice.call(root.querySelectorAll('[data-begonia-pattern-picker]'));

    pickers.forEach(function (picker) {
        var radios = Array.prototype.slice.call(picker.querySelectorAll('input[type="radio"]'));
        var customRow = picker.querySelector('[data-begonia-pattern-custom-row]');
        var customInput = customRow ? customRow.querySelector('input') : null;
        var previewEl = picker.querySelector('[data-begonia-moment-preview]');
        var previewCode = previewEl ? previewEl.querySelector('code') : null;

        function checkedRadio() {
            var checked = null;
            radios.forEach(function (radio) {
                if (radio.checked) {
                    checked = radio;
                }
            });
            return checked;
        }

        function currentPattern() {
            var checked = checkedRadio();
            if (!checked) {
                return '';
            }
            if (checked.value === 'custom') {
                return customInput ? String(customInput.value || '').trim() : '';
            }
            return String(checked.value || '');
        }

        function updatePreview() {
            if (!previewEl || !previewCode) {
                return;
            }
            var pattern = currentPattern();
            if (pattern === '') {
                previewCode.textContent = '—';
                return;
            }
            var cid = previewEl.getAttribute('data-sample-cid') || '1006';
            var datetime = previewEl.getAttribute('data-sample-datetime') || '2026-12-20-14-30';
            previewCode.textContent = pattern
                .replace(/\{cid\}/g, cid)
                .replace(/\{datetime\}/g, datetime);
        }

        function sync() {
            var checked = checkedRadio();
            radios.forEach(function (radio) {
                var option = radio.closest ? radio.closest('.begonia-pattern-option') : null;
                if (option) {
                    option.classList.toggle('is-checked', radio.checked);
                }
            });
            var custom = !checked || checked.value === 'custom';
            if (customRow) {
                customRow.hidden = !custom;
            }
            if (customInput) {
                customInput.disabled = !custom;
            }
            updatePreview();
        }

        radios.forEach(function (radio) {
            radio.addEventListener('change', function () {
                sync();
                if (radio.checked && radio.value === 'custom' && customInput) {
                    customInput.focus();
                }
            });
        });

        if (customInput) {
            customInput.addEventListener('input', updatePreview);
            customInput.addEventListener('change', updatePreview);
        }

        sync();
    });

    // 单选预设：同步选中态样式
    Array.prototype.forEach.call(root.querySelectorAll('[data-begonia-choice-group]'), function (group) {
        var options = Array.prototype.slice.call(group.querySelectorAll('.begonia-choice-option'));
        Array.prototype.forEach.call(group.querySelectorAll('input[type="radio"]'), function (radio) {
            radio.addEventListener('change', function () {
                options.forEach(function (option) {
                    var input = option.querySelector('input[type="radio"]');
                    option.classList.toggle('is-checked', !!(input && input.checked));
                });
            });
        });
    });
})();
