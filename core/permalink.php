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
