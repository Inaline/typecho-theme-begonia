<?php
/**
 * 分页 URL 与 pager 参数构造
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 当前站点首页的分页 URL（第 1 页为首页路径）
 */
function begonia_query_page_url($page, $route = 'index')
{
    $page = max(1, (int)$page);
    if ($route === 'moments') {
        // 动态列表分页：跟随动态列表独立页的当前链接样式，其余为 <列表页>/page/{n}/
        $path = function_exists('begonia_query_moments_page_path')
            ? begonia_query_moments_page_path($page)
            : ($page <= 1 ? '/moments/' : '/moments/page/' . $page . '/');
        return function_exists('begonia_route_url') ? begonia_route_url($path) : $path;
    }
    $siteUrl = rtrim(begonia_option('siteUrl', begonia_config('site.base_url', '')), '/');
    $rootPath = parse_url($siteUrl, PHP_URL_PATH);
    $rootPath = $rootPath ? rtrim($rootPath, '/') . '/' : '/';
    if ($page <= 1) {
        return $rootPath;
    }
    try {
        $url = \Typecho\Router::url($route . '_page', ['page' => $page], begonia_option('index', ''));
    } catch (\Throwable $e) {
        return $rootPath . 'page/' . $page . '/';
    }
    if (!$url || $url === '#') {
        return $rootPath . 'page/' . $page . '/';
    }
    $parts = parse_url($url);
    $path = $parts['path'] ?? $rootPath . 'page/' . $page . '/';
    return $path . (isset($parts['query']) ? '?' . $parts['query'] : '');
}

/**
 * 把分页查询结果转换为 pager 组件参数
 */
function begonia_query_pager(array $result, $route = 'index')
{
    $total = (int)$result['total_pages'];
    $current = (int)$result['page'];
    $urls = [];
    for ($n = 1; $n <= $total; $n++) {
        $urls[$n] = begonia_query_page_url($n, $route);
    }
    return [
        'total'   => $total,
        'current' => $current,
        'urls'    => $urls,
        'prev'    => $current > 1 ? $urls[$current - 1] : null,
        'next'    => $current < $total ? $urls[$current + 1] : null,
    ];
}
