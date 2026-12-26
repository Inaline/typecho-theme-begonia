<?php
/**
 * Sitemap / Sitemap.txt 数据收集与渲染
 *
 * 链接按各类页面权重（priority）从高到低排序；
 * 开启分页时主链接输出 sitemapindex，子文件为 <名称>-<页码><扩展名>；
 * Sitemap.txt 每行一个链接，同样权重高的在前。
 * 路由匹配与 HTTP 响应由 core/route.php 负责。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 各类页面默认权重（0 ~ 1）
 *
 * @return array<string, float>
 */
function begonia_sitemap_weight_defaults()
{
    return [
        'home'       => 1.0,
        'posts'      => 0.8,
        'pages'      => 0.6,
        'categories' => 0.5,
        'tags'       => 0.4,
        'moments'    => 0.5,
    ];
}

/**
 * 读取指定类型页面的权重（非法值回退默认并限制在 0 ~ 1）
 *
 * @param string $type home / posts / pages / categories / tags / moments
 * @return float
 */
function begonia_sitemap_weight($type)
{
    $defaults = begonia_sitemap_weight_defaults();
    $default = isset($defaults[$type]) ? (float)$defaults[$type] : 0.5;
    $weights = begonia_config('sitemap.weights', []);
    $value = is_array($weights) && array_key_exists($type, $weights)
        ? (float)$weights[$type]
        : $default;
    if (!is_finite($value) || $value < 0) {
        $value = 0.0;
    }
    if ($value > 1) {
        $value = 1.0;
    }
    return round($value, 1);
}

/**
 * 是否拆分为多个 Sitemap
 */
function begonia_sitemap_paginate_enabled()
{
    return (bool)begonia_config('sitemap.paginate', false);
}

/**
 * 拆分时每个 Sitemap 最多包含的链接数量
 */
function begonia_sitemap_page_size()
{
    $size = (int)begonia_config('sitemap.page_size', 1000);
    if ($size < 1) {
        $size = 1000;
    }
    if ($size > 50000) {
        $size = 50000;
    }
    return $size;
}

/**
 * 是否生成 Sitemap.txt
 */
function begonia_sitemap_txt_enabled()
{
    return (bool)begonia_config('sitemap.txt_enable', true);
}

/**
 * 计算拆分后的 Sitemap 文件总数（至少 1）
 */
function begonia_sitemap_page_count($total, $pageSize = null)
{
    $total = max(0, (int)$total);
    $pageSize = $pageSize === null ? begonia_sitemap_page_size() : max(1, (int)$pageSize);
    return max(1, (int)ceil($total / $pageSize));
}

/**
 * XML 转义
 */
function begonia_sitemap_xml_escape($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * 拆分后的子文件路径组成：目录 / 文件名主体 / 扩展名
 *
 * 例：/sitemap.xml → / + sitemap + .xml；/data/sitemap → /data/ + sitemap + ''
 *
 * @return array{dir: string, stem: string, ext: string}
 */
function begonia_sitemap_child_path_parts()
{
    $path = begonia_local_path_canonical(begonia_sitemap_link_pattern());
    $dirPos = strrpos($path, '/');
    $dir = $dirPos === false ? '/' : substr($path, 0, $dirPos + 1);
    $base = $dirPos === false ? $path : substr($path, $dirPos + 1);
    $dot = strrpos($base, '.');
    if ($dot !== false && $dot > 0) {
        $stem = substr($base, 0, $dot);
        $ext = substr($base, $dot);
    } else {
        $stem = $base;
        $ext = '';
    }
    return ['dir' => $dir, 'stem' => $stem, 'ext' => $ext];
}

/**
 * 第 N 个拆分 Sitemap 的站内路径
 */
function begonia_sitemap_child_path($page)
{
    $parts = begonia_sitemap_child_path_parts();
    return $parts['dir'] . $parts['stem'] . '-' . max(1, (int)$page) . $parts['ext'];
}

/**
 * 第 N 个拆分 Sitemap 的完整地址
 */
function begonia_sitemap_child_url($page)
{
    return begonia_local_path_absolute(begonia_sitemap_child_path($page));
}

/**
 * 匹配拆分 Sitemap 子文件路径的正则（已规范化的路径）
 */
function begonia_sitemap_child_path_regex()
{
    $parts = begonia_sitemap_child_path_parts();
    return '#^'
        . preg_quote($parts['dir'] . $parts['stem'] . '-', '#')
        . '([0-9]+)'
        . preg_quote($parts['ext'], '#')
        . '$#';
}

/**
 * 收集全部 Sitemap 链接并按权重从高到低排序
 *
 * @return array<int, array{type: string, url: string, lastmod: string, priority: float, modified: int}>
 */
function begonia_sitemap_collect_entries()
{
    // Sitemap 只需要链接，跳过代码高亮与数学公式渲染
    if (function_exists('begonia_highlight_enabled')) {
        begonia_highlight_enabled(false);
    }
    if (function_exists('begonia_math_enabled')) {
        begonia_math_enabled(false);
    }
    $siteUrl = rtrim(begonia_option('siteUrl', begonia_config('site.base_url', '')), '/');
    $entries = [];
    $termModified = [];
    $latestModified = 0;

    $makeLastmod = function ($timestamp) {
        $timestamp = (int)$timestamp;
        if ($timestamp <= 0) {
            return '';
        }
        return begonia_timestamp_datetime($timestamp)->format('c');
    };

    // 文章与动态（排除密码保护内容）
    $posts = function_exists('begonia_query_all_posts') ? begonia_query_all_posts() : [];
    foreach ($posts as $post) {
        if (!empty($post['is_protected'])) {
            continue;
        }
        $permalink = trim((string)($post['permalink'] ?? ''));
        if ($permalink === '') {
            continue;
        }
        $isMoment = ($post['type'] ?? 'post') === 'moment';
        $created = (int)($post['created'] ?? 0);
        $modified = max($created, (int)($post['modified'] ?? 0));
        if ($modified > $latestModified) {
            $latestModified = $modified;
        }
        if ($modified > 0) {
            $terms = array_merge(
                isset($post['category_terms']) && is_array($post['category_terms']) ? $post['category_terms'] : [],
                isset($post['tag_terms']) && is_array($post['tag_terms']) ? $post['tag_terms'] : []
            );
            foreach ($terms as $term) {
                $mid = (int)($term['mid'] ?? 0);
                if ($mid > 0 && (!isset($termModified[$mid]) || $modified > $termModified[$mid])) {
                    $termModified[$mid] = $modified;
                }
            }
        }
        $type = $isMoment ? 'moments' : 'posts';
        $entries[] = [
            'type'     => $type,
            'url'      => $permalink,
            'lastmod'  => $makeLastmod($modified),
            'priority' => begonia_sitemap_weight($type),
            'modified' => $modified,
        ];
    }

    // 独立页面（排除密码保护内容与搜索页模板页面）
    $searchPageCids = [];
    if (function_exists('begonia_query_search_page_candidates')) {
        foreach (begonia_query_search_page_candidates() as $searchRow) {
            $searchCid = (int)($searchRow['cid'] ?? 0);
            if ($searchCid > 0) {
                $searchPageCids[$searchCid] = true;
            }
        }
    }
    $pages = function_exists('begonia_query_collect_pages') ? begonia_query_collect_pages() : [];
    foreach ($pages as $page) {
        if (!empty($page['is_protected'])) {
            continue;
        }
        if (isset($searchPageCids[(int)($page['cid'] ?? 0)])) {
            continue;
        }
        $permalink = trim((string)($page['permalink'] ?? ''));
        if ($permalink === '') {
            continue;
        }
        $created = (int)($page['created'] ?? 0);
        $modified = max($created, (int)($page['modified'] ?? 0));
        if ($modified > $latestModified) {
            $latestModified = $modified;
        }
        $entries[] = [
            'type'     => 'pages',
            'url'      => $permalink,
            'lastmod'  => $makeLastmod($modified),
            'priority' => begonia_sitemap_weight('pages'),
            'modified' => $modified,
        ];
    }

    // 分类
    $categories = function_exists('begonia_query_terms') ? begonia_query_terms('category') : [];
    foreach ($categories as $term) {
        $permalink = trim((string)($term['permalink'] ?? ''));
        if ($permalink === '') {
            continue;
        }
        $mid = (int)($term['mid'] ?? 0);
        $modified = isset($termModified[$mid]) ? (int)$termModified[$mid] : 0;
        if ($modified > $latestModified) {
            $latestModified = $modified;
        }
        $entries[] = [
            'type'     => 'categories',
            'url'      => $permalink,
            'lastmod'  => $makeLastmod($modified),
            'priority' => begonia_sitemap_weight('categories'),
            'modified' => $modified,
        ];
    }

    // 标签
    $tags = function_exists('begonia_query_tags') ? begonia_query_tags() : [];
    foreach ($tags as $term) {
        $permalink = trim((string)($term['permalink'] ?? ''));
        if ($permalink === '') {
            continue;
        }
        $mid = (int)($term['mid'] ?? 0);
        $modified = isset($termModified[$mid]) ? (int)$termModified[$mid] : 0;
        if ($modified > $latestModified) {
            $latestModified = $modified;
        }
        $entries[] = [
            'type'     => 'tags',
            'url'      => $permalink,
            'lastmod'  => $makeLastmod($modified),
            'priority' => begonia_sitemap_weight('tags'),
            'modified' => $modified,
        ];
    }

    // 首页
    if ($siteUrl !== '') {
        $entries[] = [
            'type'     => 'home',
            'url'      => $siteUrl . '/',
            'lastmod'  => $makeLastmod($latestModified),
            'priority' => begonia_sitemap_weight('home'),
            'modified' => $latestModified,
        ];
    }

    // 权重从高到低；同权重按修改时间倒序（usort 稳定，保留收集顺序）
    usort($entries, function ($a, $b) {
        $pa = (float)$a['priority'];
        $pb = (float)$b['priority'];
        if ($pa !== $pb) {
            return $pb <=> $pa;
        }
        return (int)$b['modified'] <=> (int)$a['modified'];
    });

    // 去重（保留排序靠前的一项）
    $seen = [];
    $unique = [];
    foreach ($entries as $entry) {
        $url = (string)$entry['url'];
        if ($url === '' || isset($seen[$url])) {
            continue;
        }
        $seen[$url] = true;
        $unique[] = $entry;
    }
    return $unique;
}

/**
 * 渲染 <urlset> Sitemap
 */
function begonia_sitemap_render_urlset(array $entries)
{
    $out = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    $out .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    foreach ($entries as $entry) {
        $url = trim((string)($entry['url'] ?? ''));
        if ($url === '') {
            continue;
        }
        $out .= "  <url>\n";
        $out .= '    <loc>' . begonia_sitemap_xml_escape($url) . "</loc>\n";
        $lastmod = trim((string)($entry['lastmod'] ?? ''));
        if ($lastmod !== '') {
            $out .= '    <lastmod>' . begonia_sitemap_xml_escape($lastmod) . "</lastmod>\n";
        }
        $priority = (float)($entry['priority'] ?? 0.5);
        if ($priority < 0) {
            $priority = 0.0;
        } elseif ($priority > 1) {
            $priority = 1.0;
        }
        $out .= '    <priority>' . number_format($priority, 1, '.', '') . "</priority>\n";
        $out .= "  </url>\n";
    }
    $out .= "</urlset>\n";
    return $out;
}

/**
 * 渲染 <sitemapindex> 并列出所有拆分 Sitemap 地址
 */
function begonia_sitemap_render_index($totalPages)
{
    $totalPages = max(1, (int)$totalPages);
    $out = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    $out .= "<sitemapindex xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    for ($page = 1; $page <= $totalPages; $page++) {
        $out .= "  <sitemap>\n";
        $out .= '    <loc>' . begonia_sitemap_xml_escape(begonia_sitemap_child_url($page)) . "</loc>\n";
        $out .= "  </sitemap>\n";
    }
    $out .= "</sitemapindex>\n";
    return $out;
}

/**
 * 渲染 Sitemap.txt：每行一个链接（调用方已按权重降序排好）
 */
function begonia_sitemap_render_txt(array $entries)
{
    $lines = [];
    foreach ($entries as $entry) {
        $url = trim((string)($entry['url'] ?? ''));
        if ($url !== '') {
            $lines[] = $url;
        }
    }
    return $lines ? implode("\n", $lines) . "\n" : '';
}
