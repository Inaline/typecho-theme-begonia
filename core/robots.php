<?php
/**
 * Robots.txt 预设与内容生成
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * Robots.txt 预设（标识 => 名称）
 *
 * @return array<string, string>
 */
function begonia_robots_presets()
{
    return [
        'default' => '默认（允许抓取，屏蔽搜索页）',
        'block'   => '禁止全部抓取',
    ];
}

/**
 * 当前生效的 Robots.txt 模式（预设标识或 custom）
 */
function begonia_robots_mode()
{
    $mode = trim((string)begonia_config('robots.mode', 'default'));
    $presets = begonia_robots_presets();
    if ($mode === 'custom' || isset($presets[$mode])) {
        return $mode;
    }
    return 'default';
}

/**
 * 当前自定义 Robots.txt 内容（统一换行并去掉首尾空白）
 */
function begonia_robots_custom()
{
    $custom = str_replace(["\r\n", "\r"], "\n", (string)begonia_config('robots.custom', ''));
    return trim($custom);
}

/**
 * 生成最终 Robots.txt 内容
 *
 * 预设按当前 Sitemap 完整地址与搜索页实际地址自动生成；自定义内容支持 {sitemap} 占位符。
 */
function begonia_robots_content()
{
    $sitemapUrl = function_exists('begonia_sitemap_absolute_url') ? begonia_sitemap_absolute_url() : '';
    $mode = begonia_robots_mode();
    if ($mode === 'custom') {
        $content = str_replace('{sitemap}', $sitemapUrl, begonia_robots_custom());
        if (trim($content) === '') {
            $mode = 'default';
        }
    }
    if ($mode === 'block') {
        $content = "User-agent: *\nDisallow: /";
    } elseif ($mode === 'custom') {
        // 已在上方计算
    } else {
        $searchPath = function_exists('begonia_query_search_page_path')
            ? trim((string)begonia_query_search_page_path())
            : '/search/';
        if ($searchPath === '') {
            $searchPath = '/search/';
        }
        $content = "User-agent: *\nAllow: /\nDisallow: " . $searchPath . "\n\nSitemap: " . $sitemapUrl;
    }
    $content = rtrim((string)$content, "\r\n");
    return $content === '' ? '' : $content . "\n";
}
