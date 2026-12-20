<?php
/**
 * 永久链接辅助
 *
 * 主题自己的永久链接设置只管理说说（moments）详情链接：
 * 可配置包含 {cid}、{datetime} 的样式，{datetime} 为 YYYY-MM-DD-HH-MM，
 * 同一分钟多条时按发布时间与 cid 顺序依次追加 -1、-2…
 * 文章 / 独立页面 / 分类等永久链接沿用 Typecho 原生设置。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/* ---------- 说说（moments）详情链接 ---------- */

/**
 * 说说详情链接默认样式
 */
function begonia_moment_link_default_pattern()
{
    return '/moments/{cid}.html';
}

/**
 * 说说详情链接预设（样式 => 名称）
 *
 * @return array<string, string>
 */
function begonia_moment_link_presets()
{
    return [
        '/moments/{cid}.html'      => '按编号',
        '/moments/{datetime}.html' => '按时间',
    ];
}

/**
 * 是否占用了主题 / Typecho 的系统路径前缀
 */
function begonia_moment_link_reserved_prefix($pattern)
{
    return (bool)preg_match('#^/(?:api|action|admin|usr)(?:/|$)#i', (string)$pattern);
}

/**
 * 校验说说详情链接样式，返回错误文案；合法返回空字符串
 *
 * @param string $pattern
 * @return string
 */
function begonia_moment_link_validate($pattern)
{
    $pattern = trim((string)$pattern);
    if ($pattern === '') {
        return '请填写链接样式。';
    }
    if ($pattern[0] !== '/') {
        return '链接必须以 / 开头。';
    }
    if (preg_match('/\s/u', $pattern)) {
        return '链接中不能有空格。';
    }
    if (strpos($pattern, '?') !== false || strpos($pattern, '#') !== false) {
        return '链接中不能包含 ? 或 #。';
    }
    if (strpos($pattern, '//') !== false) {
        return '链接中不能出现连续的两个斜杠。';
    }
    if (strpos($pattern, '..') !== false) {
        return '链接中不能包含 ..。';
    }
    if (begonia_moment_link_reserved_prefix($pattern)) {
        return '不能使用这段链接开头。';
    }
    if (mb_strlen($pattern, 'UTF-8') > 200) {
        return '链接太长了。';
    }

    $stripped = preg_replace('/\{(?:cid|datetime)\}/', '', $pattern);
    if (strpos((string)$stripped, '{') !== false || strpos((string)$stripped, '}') !== false) {
        return '只能用 {cid} 和 {datetime} 这两种写法。';
    }
    if (strpos($pattern, '{cid}') === false && strpos($pattern, '{datetime}') === false) {
        return '链接中需要包含 {cid} 或 {datetime}。';
    }
    return '';
}

/**
 * 当前生效的说说详情链接样式（配置缺失或非法时回退默认值）
 */
function begonia_moment_link_pattern()
{
    $default = begonia_moment_link_default_pattern();
    $pattern = (string)begonia_config('moments.link_pattern', $default);
    if (begonia_moment_link_validate($pattern) !== '') {
        return $default;
    }
    return $pattern;
}

/**
 * 把说说链接样式编译成正则（捕获组顺序与返回的 tokens 一致）
 *
 * @param string $pattern
 * @return array{regex: string, tokens: array<int, string>}|null
 */
function begonia_moment_link_compile($pattern)
{
    $parts = preg_split('/(\{[a-z]+\})/', (string)$pattern, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parts)) {
        return null;
    }
    $regexMap = [
        '{cid}'      => '[0-9]+',
        '{datetime}' => '[0-9]{4}-[0-9]{2}-[0-9]{2}-[0-9]{2}-[0-9]{2}(?:-[0-9]+)?',
    ];
    $tokens = [];
    $body = '';
    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        if (isset($regexMap[$part])) {
            $tokens[] = substr($part, 1, -1);
            $body .= '(' . $regexMap[$part] . ')';
        } else {
            $body .= preg_quote($part, '#');
        }
    }
    if (!$tokens) {
        return null;
    }
    // 与 Typecho 路由保持一致：末尾斜杠可有可无
    $body = rtrim($body, '/');
    return [
        'regex'  => '#^' . $body . '/?$#',
        'tokens' => $tokens,
    ];
}

/**
 * 按配置的说说详情链接样式匹配请求路径
 *
 * @param string $path
 * @return int|null 匹配到的说说 cid；不匹配返回 null
 */
function begonia_moment_link_match($path)
{
    $pattern = begonia_moment_link_pattern();
    $compiled = begonia_moment_link_compile($pattern);
    if (!$compiled) {
        return null;
    }
    if (!preg_match($compiled['regex'], (string)$path, $matches)) {
        return null;
    }
    $params = [];
    foreach ($compiled['tokens'] as $index => $token) {
        if (!isset($matches[$index + 1])) {
            return null;
        }
        $params[$token] = $matches[$index + 1];
    }

    $cid = isset($params['cid']) ? (int)$params['cid'] : 0;
    $datetime = isset($params['datetime']) ? (string)$params['datetime'] : '';

    if ($cid > 0) {
        if ($datetime !== '') {
            $map = begonia_moment_datetime_map();
            if (isset($map[$cid]) && $map[$cid] !== $datetime) {
                return null;
            }
        }
        return $cid;
    }
    if ($datetime !== '') {
        $map = begonia_moment_datetime_map();
        $flipped = array_flip($map);
        if (isset($flipped[$datetime])) {
            return (int)$flipped[$datetime];
        }
    }
    return null;
}

/**
 * 说说发布时间的基础标记（YYYY-MM-DD-HH-MM）
 *
 * @param int $created
 * @return string
 */
function begonia_moment_datetime_base($created)
{
    return begonia_timestamp_datetime((int)$created)->format('Y-m-d-H-i');
}

/**
 * 全部已发布说说的 cid => 时间标记（同一分钟多条依次追加 -1、-2…）
 *
 * @return array<int, string>
 */
function begonia_moment_datetime_map()
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }
    $map = [];
    try {
        $db = begonia_db();
        $options = begonia_options();
        $now = $options ? (int)$options->time : time();
        $rows = $db->fetchAll($db->select('table.contents.cid', 'table.contents.created')
            ->from('table.contents')
            ->join(
                'table.fields',
                "table.fields.cid = table.contents.cid AND table.fields.name = 'type'"
            )
            ->where('table.contents.type = ?', 'post')
            ->where('table.contents.status = ?', 'publish')
            ->where('table.contents.created < ?', $now)
            ->where('table.fields.str_value = ?', 'moment')
            ->order('table.contents.created', \Typecho\Db::SORT_ASC)
            ->order('table.contents.cid', \Typecho\Db::SORT_ASC));
        $counters = [];
        foreach ($rows as $row) {
            $cid = (int)$row['cid'];
            $base = begonia_moment_datetime_base((int)$row['created']);
            $count = isset($counters[$base]) ? $counters[$base] : 0;
            $map[$cid] = $count === 0 ? $base : $base . '-' . $count;
            $counters[$base] = $count + 1;
        }
    } catch (\Throwable $e) {
        $map = [];
    }
    return $map;
}

/**
 * 单条说说的发布时间标记（带同分钟序号）
 *
 * @param int $created
 * @param int $cid
 * @return string
 */
function begonia_moment_datetime_slug($created, $cid = 0)
{
    $cid = (int)$cid;
    if ($cid > 0) {
        $map = begonia_moment_datetime_map();
        if (isset($map[$cid])) {
            return $map[$cid];
        }
    }
    return begonia_moment_datetime_base($created);
}

/**
 * 生成说说详情页的站内路径（按当前配置的链接样式）
 *
 * @param int $cid
 * @param int $created
 * @return string
 */
function begonia_moment_url_path($cid, $created)
{
    $path = strtr(begonia_moment_link_pattern(), [
        '{cid}'      => (string)(int)$cid,
        '{datetime}' => begonia_moment_datetime_slug($created, $cid),
    ]);
    return function_exists('begonia_route_url') ? begonia_route_url($path) : '/' . ltrim($path, '/');
}

/* ---------- 页脚 RSS / Sitemap 链接与主题路径 ---------- */

/**
 * RSS 链接默认值
 */
function begonia_rss_link_default_pattern()
{
    return '/feed/';
}

/**
 * RSS 链接预设（链接 => 名称）
 *
 * @return array<string, string>
 */
function begonia_rss_link_presets()
{
    return [
        '/feed/' => '默认',
    ];
}

/**
 * 校验可直接放在 footer / 外部的链接：站内路径以 / 开头，或完整 http(s) 链接
 *
 * @param string $url
 * @return string
 */
function begonia_link_url_validate($url)
{
    $url = trim((string)$url);
    if ($url === '') {
        return '请填写链接。';
    }
    if (preg_match('/\s/u', $url)) {
        return '链接中不能有空格。';
    }
    if (mb_strlen($url, 'UTF-8') > 300) {
        return '链接太长了。';
    }
    if (preg_match('#^/(?!/)#', $url)) {
        return '';
    }
    if (preg_match('#^https?://[^/\s]+#i', $url)) {
        return '';
    }
    return '链接需要以 / 开头，或以 http:// 或 https:// 开头。';
}

/**
 * 校验由主题直接提供内容的本站路径（Sitemap / Sitemap.txt / Robots.txt）
 *
 * @param string $path
 * @return string
 */
function begonia_local_path_validate($path)
{
    $path = trim((string)$path);
    if ($path === '') {
        return '请填写链接。';
    }
    if ($path[0] !== '/') {
        return '链接需要以 / 开头。';
    }
    if (preg_match('/\s/u', $path)) {
        return '链接中不能有空格。';
    }
    if (strpos($path, '?') !== false || strpos($path, '#') !== false) {
        return '链接中不能包含 ? 或 #。';
    }
    if (strpos($path, '//') !== false) {
        return '链接中不能出现连续的两个斜杠。';
    }
    if (strpos($path, '..') !== false) {
        return '链接中不能包含 ..。';
    }
    if (begonia_moment_link_reserved_prefix($path)
        || preg_match('#^/feed(?:/|$)#i', $path)) {
        return '不能使用这段链接开头。';
    }
    if (mb_strlen($path, 'UTF-8') > 200) {
        return '链接太长了。';
    }
    $canonical = rtrim($path, '/');
    if ($canonical === '') {
        return '不能使用首页链接。';
    }
    return '';
}

/**
 * 规范化本站路径：去掉末尾斜杠（首页除外）
 *
 * @param string $path
 * @return string
 */
function begonia_local_path_canonical($path)
{
    $path = trim((string)$path);
    if ($path === '') {
        return '/';
    }
    if ($path[0] !== '/') {
        $path = '/' . $path;
    }
    if ($path !== '/') {
        $path = rtrim($path, '/');
    }
    return $path === '' ? '/' : $path;
}

/**
 * 读取配置中的链接，非法或为空时回退默认值
 *
 * @param string $key 配置路径
 * @param string $default 默认值
 * @return string
 */
function begonia_link_configured_url($key, $default)
{
    $url = trim((string)begonia_config($key, $default));
    if (begonia_link_url_validate($url) !== '') {
        return $default;
    }
    return $url;
}

/**
 * 读取配置中的本站路径，非法或为空时回退默认值
 *
 * @param string $key 配置路径
 * @param string $default 默认值
 * @return string
 */
function begonia_local_path_configured($key, $default)
{
    $path = trim((string)begonia_config($key, $default));
    if (begonia_local_path_validate($path) !== '') {
        return begonia_local_path_canonical($default);
    }
    return begonia_local_path_canonical($path);
}

/**
 * 读取配置中的链接并补全站内子目录前缀，用于前台输出
 *
 * @param string $key 配置路径
 * @param string $default 默认值
 * @return string
 */
function begonia_link_resolved_url($key, $default)
{
    $url = begonia_link_configured_url($key, $default);
    if (isset($url[0]) && $url[0] === '/' && function_exists('begonia_route_url')) {
        return begonia_route_url($url);
    }
    return $url;
}

/**
 * 本站路径转为浏览器访问地址（带子目录前缀）
 */
function begonia_local_path_resolved($path)
{
    return function_exists('begonia_route_url') ? begonia_route_url($path) : $path;
}

/**
 * 本站路径转为完整外链地址（用于 Sitemap / Robots.txt 内容）
 */
function begonia_local_path_absolute($path)
{
    return function_exists('begonia_absolute_url') ? begonia_absolute_url($path) : $path;
}

/**
 * 当前生效的 RSS 链接（配置值，未补全子目录前缀）
 */
function begonia_rss_link_pattern()
{
    return begonia_link_configured_url('permalink.rss_url', begonia_rss_link_default_pattern());
}

/**
 * 当前生效的 RSS 链接地址（用于前台输出）
 */
function begonia_rss_url()
{
    return begonia_link_resolved_url('permalink.rss_url', begonia_rss_link_default_pattern());
}

/* ---------- Sitemap / Sitemap.txt / Robots.txt 路径 ---------- */

/**
 * Sitemap 链接默认值
 */
function begonia_sitemap_link_default_pattern()
{
    return '/sitemap.xml';
}

/**
 * Sitemap 链接预设（链接 => 名称）
 *
 * @return array<string, string>
 */
function begonia_sitemap_link_presets()
{
    return [
        '/sitemap.xml' => '默认',
    ];
}

/**
 * 当前生效的 Sitemap 路径（本站路径）
 */
function begonia_sitemap_link_pattern()
{
    return begonia_local_path_configured('permalink.sitemap_url', begonia_sitemap_link_default_pattern());
}

/**
 * 当前生效的 Sitemap 访问地址（用于页脚等站内链接）
 */
function begonia_sitemap_url()
{
    return begonia_local_path_resolved(begonia_sitemap_link_pattern());
}

/**
 * 当前生效的 Sitemap 完整地址（用于 Sitemap / Robots.txt 内容）
 */
function begonia_sitemap_absolute_url()
{
    return begonia_local_path_absolute(begonia_sitemap_link_pattern());
}

/**
 * Sitemap.txt 链接默认值
 */
function begonia_sitemap_txt_link_default_pattern()
{
    return '/sitemap.txt';
}

/**
 * Sitemap.txt 链接预设（链接 => 名称）
 *
 * @return array<string, string>
 */
function begonia_sitemap_txt_link_presets()
{
    return [
        '/sitemap.txt' => '默认',
    ];
}

/**
 * 当前生效的 Sitemap.txt 路径（本站路径）
 */
function begonia_sitemap_txt_link_pattern()
{
    return begonia_local_path_configured('permalink.sitemap_txt_url', begonia_sitemap_txt_link_default_pattern());
}

/**
 * 当前生效的 Sitemap.txt 访问地址
 */
function begonia_sitemap_txt_url()
{
    return begonia_local_path_resolved(begonia_sitemap_txt_link_pattern());
}

/**
 * 当前生效的 Sitemap.txt 完整地址
 */
function begonia_sitemap_txt_absolute_url()
{
    return begonia_local_path_absolute(begonia_sitemap_txt_link_pattern());
}

/**
 * Robots.txt 链接默认值
 */
function begonia_robots_link_default_pattern()
{
    return '/robots.txt';
}

/**
 * Robots.txt 链接预设（链接 => 名称）
 *
 * @return array<string, string>
 */
function begonia_robots_link_presets()
{
    return [
        '/robots.txt' => '默认',
    ];
}

/**
 * 当前生效的 Robots.txt 路径（本站路径）
 */
function begonia_robots_link_pattern()
{
    return begonia_local_path_configured('permalink.robots_url', begonia_robots_link_default_pattern());
}

/**
 * 当前生效的 Robots.txt 访问地址
 */
function begonia_robots_url()
{
    return begonia_local_path_resolved(begonia_robots_link_pattern());
}

/**
 * 当前生效的 Robots.txt 完整地址
 */
function begonia_robots_absolute_url()
{
    return begonia_local_path_absolute(begonia_robots_link_pattern());
}
