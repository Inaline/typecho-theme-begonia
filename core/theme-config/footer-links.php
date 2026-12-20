<?php
/**
 * 页脚底部链接：固定 RSS / Sitemap 与自定义链接规范化
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 固定在页脚最前面的两个链接
 *
 * URL 来自「功能设置 → 永久链接」的 RSS / Sitemap 链接设置。
 *
 * @return array<int, array{name: string, url: string}>
 */
function begonia_theme_footer_fixed_links()
{
    return [
        ['name' => 'RSS', 'url' => begonia_rss_url()],
        ['name' => 'Sitemap', 'url' => begonia_sitemap_url()],
    ];
}

/**
 * 规范化页脚自定义链接（数组 / JSON 字符串 → 统一结构）
 *
 * 每项：name 显示文字，url 点击打开的链接；空名称丢弃，
 * 脚本协议链接会被清空，站内相对路径自动补前导 /。
 *
 * @param mixed $raw
 * @return array<int, array{name: string, url: string}>
 */
function begonia_theme_footer_links_normalize($raw)
{
    if (is_string($raw)) {
        $decoded = json_decode($raw, true);
        $raw = is_array($decoded) ? $decoded : [];
    }
    if (!is_array($raw)) {
        return [];
    }

    $items = [];
    foreach ($raw as $item) {
        if (!is_array($item)) {
            continue;
        }

        $name = trim((string)($item['name'] ?? ''));
        if ($name === '') {
            continue;
        }

        $url = trim((string)($item['url'] ?? ''));
        if ($url !== '' && preg_match('/^(?:javascript|vbscript|data):/i', preg_replace('/\s+/', '', $url))) {
            $url = '';
        }
        if ($url !== '' && !preg_match('#^(?:[a-z][a-z0-9+.-]*:|//|\#|/)#i', $url)) {
            $url = '/' . $url;
        }

        $items[] = [
            'name' => $name,
            'url'  => $url,
        ];
    }
    return $items;
}

/**
 * 页脚底部全部链接：固定 RSS / Sitemap 在前，自定义链接在后
 *
 * @param mixed $raw 自定义链接
 * @return array<int, array{name: string, url: string}>
 */
function begonia_theme_footer_links($raw)
{
    return array_merge(begonia_theme_footer_fixed_links(), begonia_theme_footer_links_normalize($raw));
}
