/**
 * 后台评论列表：在 IP 下方保持显示完整 IP 属地与设备信息
 *
 * 初始 HTML 由 core/comment-meta.php 的输出缓冲注入；这里负责在后台内联
 * 编辑评论、.comment-meta 被重新渲染后补回属地与设备行。
 */
(function () {
    'use strict';

    var map = window.begoniaCommentLocations || {};

    function entryFor(row) {
        var id = row && row.id ? String(row.id) : '';
        var match = id.match(/^comment-(\d+)$/);
        if (!match) {
            return null;
        }
        var entry = map[match[1]];
        if (!entry) {
            return null;
        }
        if (typeof entry === 'string') {
            entry = { location: entry, device: '' };
        }
        return entry;
    }

    function appendLine(meta, className, prefix, text) {
        if (!text || meta.querySelector('.' + className)) {
            return;
        }
        var br = document.createElement('br');
        var span = document.createElement('span');
        span.className = className;
        span.textContent = prefix + text;
        meta.appendChild(br);
        meta.appendChild(span);
    }

    function decorateRow(row) {
        var entry = entryFor(row);
        if (!entry) {
            return;
        }
        var meta = row.querySelector('.comment-meta');
        if (!meta) {
            return;
        }
        appendLine(meta, 'begonia-comment-location', '属地：', entry.location || '');
        appendLine(meta, 'begonia-comment-device', '设备：', entry.device || '');
    }

    function decorateAll() {
        var rows = document.querySelectorAll('table.typecho-list-table tr[id^="comment-"]');
        Array.prototype.forEach.call(rows, decorateRow);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', decorateAll);
    } else {
        decorateAll();
    }

    var table = document.querySelector('table.typecho-list-table');
    if (table && window.MutationObserver) {
        new MutationObserver(function () {
            decorateAll();
        }).observe(table, { childList: true, subtree: true });
    }
})();
