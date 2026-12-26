<?php
/**
 * 独立页面查询（Typecho contents.type = page）
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 按 cid 查找独立页面
 */
function begonia_query_page_by_cid($cid)
{
    $cid = (int)$cid;
    if ($cid <= 0) {
        return null;
    }
    try {
        $db = begonia_db();
        $row = $db->fetchRow($db->select()->from('table.contents')
            ->where('table.contents.cid = ?', $cid)
            ->where('table.contents.type = ?', 'page')
            ->limit(1));
    } catch (\Throwable $e) {
        $row = null;
    }
    return $row ? begonia_query_normalize_row($row) : null;
}

/**
 * 按 slug 查找已发布的独立页面
 */
function begonia_query_page_by_slug($slug)
{
    $slug = trim((string)$slug);
    if ($slug === '') {
        return null;
    }
    try {
        $db = begonia_db();
        $row = $db->fetchRow($db->select()->from('table.contents')
            ->where('table.contents.slug = ?', $slug)
            ->where('table.contents.type = ?', 'page')
            ->where('table.contents.status = ?', 'publish')
            ->limit(1));
    } catch (\Throwable $e) {
        $row = null;
    }
    return $row ? begonia_query_normalize_row($row) : null;
}

/**
 * 独立页面从顶级到自身的 slug 链（用于 {directory} 多级页面参数）
 *
 * @param int $cid
 * @param int $parent
 * @param string $slug
 * @return array<int, string>
 */
function begonia_query_page_slug_chain($cid, $parent = 0, $slug = '')
{
    static $map = null;
    if ($map === null) {
        $map = [];
        try {
            $db = begonia_db();
            $rows = $db->fetchAll($db->select('cid', 'slug', 'parent')->from('table.contents')
                ->where('table.contents.type = ?', 'page'));
            foreach ($rows as $row) {
                $map[(int)$row['cid']] = [
                    'slug'   => (string)$row['slug'],
                    'parent' => (int)($row['parent'] ?? 0),
                ];
            }
        } catch (\Throwable $e) {
            $map = [];
        }
    }

    $cid = (int)$cid;
    if ($cid > 0 && !isset($map[$cid]) && $slug !== '') {
        $map[$cid] = [
            'slug'   => (string)$slug,
            'parent' => (int)$parent,
        ];
    }

    $chain = [];
    $seen = [];
    $current = $cid;
    while ($current > 0 && isset($map[$current]) && !isset($seen[$current])) {
        $seen[$current] = true;
        array_unshift($chain, $map[$current]['slug']);
        $current = $map[$current]['parent'];
    }
    if (!$chain && $slug !== '') {
        $chain[] = (string)$slug;
    }
    return $chain;
}

/**
 * 独立页面路由参数（与 Typecho Contents::getRouterParam 口径一致）
 *
 * @param array $row
 * @return array<string, string>
 */
function begonia_query_page_router_params(array $row)
{
    $cid = (int)($row['cid'] ?? 0);
    $slug = (string)($row['slug'] ?? '');
    $parent = (int)($row['parent'] ?? 0);
    $chain = begonia_query_page_slug_chain($cid, $parent, $slug);
    return [
        'cid'       => (string)$cid,
        'slug'      => urlencode($slug),
        'directory' => implode('/', array_map('urlencode', $chain)),
    ];
}

/**
 * 全部已发布的独立页面（按创建时间升序，已规范化）
 *
 * @return array<int, array<string, mixed>>
 */
function begonia_query_collect_pages()
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    try {
        $db = begonia_db();
        $options = begonia_options();
        $now = $options ? (int)$options->time : time();
        $rows = $db->fetchAll($db->select('table.contents.*')->from('table.contents')
            ->where('table.contents.type = ?', 'page')
            ->where('table.contents.status = ?', 'publish')
            ->where('table.contents.created < ?', $now)
            ->order('table.contents.created', \Typecho\Db::SORT_ASC)
            ->order('table.contents.cid', \Typecho\Db::SORT_ASC));
        foreach ($rows as $row) {
            $cache[] = begonia_query_normalize_row($row);
        }
    } catch (\Throwable $e) {
        $cache = [];
    }
    return $cache;
}

/**
 * 动态列表页（模板 page-moments.php）对应的独立页面行
 *
 * @return array|null
 */
function begonia_query_moments_page_row()
{
    static $row = false;
    if ($row !== false) {
        return $row;
    }
    try {
        $db = begonia_db();
        $row = $db->fetchRow($db->select()->from('table.contents')
            ->where('table.contents.type = ?', 'page')
            ->where('table.contents.status = ?', 'publish')
            ->where('table.contents.template = ?', 'page-moments.php')
            ->order('table.contents.cid', \Typecho\Db::SORT_ASC)
            ->limit(1));
        if (!$row) {
            $row = null;
        }
    } catch (\Throwable $e) {
        $row = null;
    }
    return $row;
}

/**
 * 动态列表页（模板 page-moments.php）的页面设置（背景大图 / 头像 / 用户名 / 签名）
 *
 * 读取页面自定义字段 moments 的结构化 JSON，空值回退主题默认值。
 *
 * @return array{cover: string, avatar: string, name: string, bio: string}
 */
function begonia_query_moments_page_config()
{
    static $config = null;
    if ($config !== null) {
        return $config;
    }
    $raw = '';
    $row = begonia_query_moments_page_row();
    if ($row) {
        $cid = (int)($row['cid'] ?? 0);
        $fieldsMap = $cid > 0 ? begonia_query_fields_map([$cid]) : [];
        $raw = $fieldsMap[$cid]['moments'] ?? '';
    }
    $config = begonia_moments_page_resolve_config($raw);
    return $config;
}

/**
 * 动态列表首页的站内路径（不带结尾斜杠，如 /moments 或 /moments.html）
 *
 * 跟随当前「独立页面链接」样式生成；找不到动态列表页时回退 /moments。
 */
function begonia_query_moments_list_path()
{
    $row = begonia_query_moments_page_row();
    if ($row) {
        try {
            $path = \Typecho\Router::url('page', begonia_query_page_router_params($row));
            if (is_string($path) && $path !== '' && $path !== '#') {
                $path = '/' . trim($path, '/');
                return $path === '/' ? '/moments' : $path;
            }
        } catch (\Throwable $e) {
            // 回退默认路径
        }
    }
    return '/moments';
}

/**
 * 动态列表指定页码的站内路径（不带站点子目录前缀；第 1 页带结尾斜杠，.html 结尾除外）
 *
 * @param int $page
 * @return string
 */
function begonia_query_moments_page_path($page = 1)
{
    $page = max(1, (int)$page);
    $base = begonia_query_moments_list_path();
    if ($page <= 1) {
        return strpos(basename($base), '.') !== false ? $base : $base . '/';
    }
    return $base . '/page/' . $page . '/';
}

/**
 * 所有已发布的「搜索页」模板独立页面（按创建顺序 cid 升序）
 *
 * @return array<int, array<string, mixed>>
 */
function begonia_query_search_page_candidates()
{
    static $rows = null;
    if ($rows !== null) {
        return $rows;
    }
    $rows = [];
    try {
        $db = begonia_db();
        $rows = $db->fetchAll($db->select()->from('table.contents')
            ->where('table.contents.type = ?', 'page')
            ->where('table.contents.status = ?', 'publish')
            ->where('table.contents.template = ?', 'page-search.php')
            ->order('table.contents.cid', \Typecho\Db::SORT_ASC));
    } catch (\Throwable $e) {
        $rows = [];
    }
    return $rows;
}

/**
 * 当前生效的搜索页（模板 page-search.php）对应的独立页面行
 *
 * 优先取后台「功能设置 → 搜索」指定的页面（search.page_cid）；
 * 未指定、页面已删除 / 未发布 / 不再是搜索页时，回退到最早创建的搜索页。
 * 仍没有搜索页时返回 null（前端路由会提供默认 /search 搜索页）。
 *
 * @return array|null
 */
function begonia_query_search_page_row()
{
    static $row = false;
    if ($row !== false) {
        return $row;
    }
    $rows = begonia_query_search_page_candidates();
    if (!$rows) {
        $row = null;
        return $row;
    }
    $selectedCid = (int)begonia_config('search.page_cid', 0);
    if ($selectedCid > 0) {
        foreach ($rows as $candidate) {
            if ((int)($candidate['cid'] ?? 0) === $selectedCid) {
                $row = $candidate;
                return $row;
            }
        }
    }
    $row = $rows[0];
    return $row;
}

/**
 * 搜索页的站内路径（跟随当前「独立页面链接」样式；找不到搜索页时回退 /search/）
 */
function begonia_query_search_page_path()
{
    $row = begonia_query_search_page_row();
    if ($row) {
        try {
            $path = \Typecho\Router::url('page', begonia_query_page_router_params($row));
            if (is_string($path) && $path !== '' && $path !== '#') {
                $path = '/' . trim($path, '/');
                return $path === '/' ? '/search/' : $path;
            }
        } catch (\Throwable $e) {
            // 回退默认路径
        }
    }
    return '/search/';
}

/**
 * 独立页面友链列表（自定义字段 friends 的结构化 JSON）
 *
 * @param int $cid
 * @return array<int, array{name: string, url: string, desc: string, avatar: string, cover: string, rss: string}>
 */
function begonia_query_page_friend_links($cid)
{
    $cid = (int)$cid;
    if ($cid <= 0 || !function_exists('begonia_friend_links_normalize')) {
        return [];
    }
    $fieldsMap = begonia_query_fields_map([$cid]);
    return begonia_friend_links_normalize($fieldsMap[$cid]['friends'] ?? '');
}

/**
 * 从 Typecho 当前 Archive 对象读取正在访问的独立页面
 */
function begonia_query_current_page($archive)
{
    if (!is_object($archive)) {
        return null;
    }
    try {
        $cid = isset($archive->cid) ? (int)$archive->cid : 0;
        if ($cid > 0) {
            $page = begonia_query_page_by_cid($cid);
            if ($page) {
                return $page;
            }
        }
        $slug = isset($archive->slug) ? trim((string)$archive->slug) : '';
        if ($slug !== '') {
            return begonia_query_page_by_slug($slug);
        }
    } catch (\Throwable $e) {
        return null;
    }
    return null;
}
