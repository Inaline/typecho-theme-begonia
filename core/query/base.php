<?php
/**
 * Typecho 数据查询公共基础（数据库连接、时间/字数工具、字段与关联批量读取）
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

function begonia_db()
{
    return \Typecho\Db::get();
}

/**
 * 站点时区（按 Typecho「设置 → 基本设置」的时区偏移，默认东八区）
 */
function begonia_site_timezone()
{
    $offset = (int)begonia_option('timezone', 28800);
    $sign = $offset < 0 ? '-' : '+';
    $abs = abs($offset);
    $tzName = sprintf('%s%02d:%02d', $sign, intdiv($abs, 3600), intdiv($abs % 3600, 60));
    try {
        $tz = new DateTimeZone($tzName);
    } catch (\Throwable $e) {
        $tz = new DateTimeZone('Asia/Shanghai');
    }
    return $tz;
}

/**
 * 按站点时区格式化 Unix 时间戳
 */
function begonia_timestamp_datetime($timestamp)
{
    return (new DateTimeImmutable('@' . (int)$timestamp))->setTimezone(begonia_site_timezone());
}

/**
 * 网站搭建时间（未设置建站时间时的回退）
 *
 * Typecho 不保存安装时间，优先取最早用户（安装时创建的管理员）的注册时间，
 * 其次取最早发布的文章 / 页面时间，都没有时使用当前时间。
 *
 * @return int
 */
function begonia_query_site_build_timestamp()
{
    static $timestamp = null;
    if ($timestamp !== null) {
        return $timestamp;
    }
    $timestamp = 0;

    try {
        $db = begonia_db();
        $row = $db->fetchRow(
            $db->select(['MIN(created)' => 'min_created'])->from('table.users')
        );
        if ($row && !empty($row['min_created'])) {
            $timestamp = (int)$row['min_created'];
        }
    } catch (\Throwable $e) {
        $timestamp = 0;
    }

    if ($timestamp <= 0) {
        try {
            $db = begonia_db();
            $row = $db->fetchRow(
                $db->select(['MIN(created)' => 'min_created'])
                    ->from('table.contents')
                    ->where('type IN ?', ['post', 'page'])
                    ->where('status = ?', 'publish')
            );
            if ($row && !empty($row['min_created'])) {
                $timestamp = (int)$row['min_created'];
            }
        } catch (\Throwable $e) {
            $timestamp = 0;
        }
    }

    if ($timestamp <= 0) {
        $timestamp = time();
    }
    return $timestamp;
}

/**
 * 估算字数：CJK 逐字计数，拉丁语 / 数字按词计数（与 Hugo .WordCount 口径接近）
 */
function begonia_count_words($text)
{
    $text = (string)$text;
    $count = 0;
    if (preg_match_all('/[\x{4e00}-\x{9fff}\x{3400}-\x{4dbf}]/u', $text, $m)) {
        $count += count($m[0]);
    }
    if (preg_match_all('/[A-Za-z0-9_]+/', $text, $m)) {
        $count += count($m[0]);
    }
    return $count;
}

/**
 * 用户组映射（uid => group），用于评论者角色标签
 *
 * @return array<int, string>
 */
function begonia_query_user_groups_map()
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }
    $map = [];
    try {
        $db = begonia_db();
        $rows = $db->fetchAll($db->select('uid', 'group')->from('table.users'));
        foreach ($rows as $row) {
            $map[(int)$row['uid']] = trim((string)($row['group'] ?? ''));
        }
    } catch (\Throwable $e) {
        $map = [];
    }
    return $map;
}

/**
 * 读取一批文章的自定义字段（cid => [name => value]）
 */
function begonia_query_fields_map(array $cids)
{
    if (!$cids) {
        return [];
    }
    $db = begonia_db();
    $in = implode(',', array_map('intval', $cids));
    $rows = $db->fetchAll($db->select()->from('table.fields')
        ->where("table.fields.cid IN ($in)"));
    $map = [];
    foreach ($rows as $row) {
        $type = $row['type'] ?? 'str';
        if ($type === 'json') {
            $value = json_decode((string)$row['str_value'], true);
        } elseif ($type === 'int') {
            $value = (int)$row['int_value'];
        } elseif ($type === 'float') {
            $value = (float)$row['float_value'];
        } else {
            $value = $row['str_value'];
        }
        $map[(int)$row['cid']][$row['name']] = $value;
    }
    return $map;
}

/**
 * 读取一批文章关联的分类 / 标签（cid => [meta rows...]）
 */
function begonia_query_relations_map(array $cids)
{
    if (!$cids) {
        return [];
    }
    $db = begonia_db();
    $in = implode(',', array_map('intval', $cids));
    $rows = $db->fetchAll($db->select(
        'table.relationships.cid',
        'table.metas.mid',
        'table.metas.name',
        'table.metas.slug',
        'table.metas.type',
        'table.metas.count',
        'table.metas.description',
        'table.metas.parent'
    )
        ->from('table.relationships')
        ->join('table.metas', 'table.metas.mid = table.relationships.mid')
        ->where("table.relationships.cid IN ($in)"));
    $map = [];
    foreach ($rows as $row) {
        $map[(int)$row['cid']][] = $row;
    }
    return $map;
}

/**
 * 分类从顶级到自身的 slug 链（用于 {directory} 多级分类参数）
 *
 * @param int $mid
 * @return array<int, string>
 */
function begonia_query_category_slug_chain($mid)
{
    static $map = null;
    if ($map === null) {
        $map = [];
        try {
            $db = begonia_db();
            $rows = $db->fetchAll($db->select('mid', 'slug', 'parent')->from('table.metas')
                ->where('table.metas.type = ?', 'category'));
            foreach ($rows as $row) {
                $map[(int)$row['mid']] = [
                    'slug'   => (string)$row['slug'],
                    'parent' => (int)($row['parent'] ?? 0),
                ];
            }
        } catch (\Throwable $e) {
            $map = [];
        }
    }

    $chain = [];
    $seen = [];
    $current = (int)$mid;
    while ($current > 0 && isset($map[$current]) && !isset($seen[$current])) {
        $seen[$current] = true;
        array_unshift($chain, $map[$current]['slug']);
        $current = $map[$current]['parent'];
    }
    return $chain;
}

/**
 * 生成分类 / 标签词条的站内路径
 */
function begonia_query_meta_path(array $meta)
{
    $type = $meta['type'] ?? '';
    if ($type !== 'category' && $type !== 'tag') {
        return '';
    }
    $params = $meta;
    if (isset($params['slug'])) {
        $params['slug'] = urlencode((string)$params['slug']);
    }
    if ($type === 'category') {
        $mid = (int)($meta['mid'] ?? 0);
        $chain = $mid > 0 ? begonia_query_category_slug_chain($mid) : [];
        $params['directory'] = $chain ? implode('/', array_map('urlencode', $chain)) : '';
    }
    try {
        $path = \Typecho\Router::url($type, $params);
    } catch (\Throwable $e) {
        return '';
    }
    return ($path && $path !== '#') ? $path : '';
}

/**
 * 解析分类自定义数据（table.metas.description 中存储的 JSON：icon / description）
 *
 * 新数据使用紧凑键名 {"i":"fa-solid fa-code","d":"分类简介"}（Typecho 分类描述字段
 * 为 varchar(150)，紧凑键名可以给简介多留一些空间）；同时兼容完整键名
 * icon / description 与早期纯文本（整体视为「简介」）。若字段被截断导致 JSON 不完整，
 * 会尽量从已保存的前缀中恢复图标与简介，避免页面直接显示原始 JSON。
 * 图标类名只保留 Font Awesome 类名合法字符，避免拼接 class 属性注入。
 *
 * @param mixed $raw
 * @return array{icon: string, description: string}
 */
function begonia_query_category_meta($raw)
{
    $raw = (string)$raw;
    $trimmed = trim($raw);
    $icon = '';
    $description = '';

    if ($trimmed !== '' && $trimmed[0] === '{') {
        $decoded = json_decode($trimmed, true);
        if (is_array($decoded)
            && (array_key_exists('icon', $decoded) || array_key_exists('description', $decoded)
                || array_key_exists('i', $decoded) || array_key_exists('d', $decoded))) {
            $iconValue = $decoded['icon'] ?? ($decoded['i'] ?? '');
            $descriptionValue = $decoded['description'] ?? ($decoded['d'] ?? '');
            $icon = is_scalar($iconValue) ? (string)$iconValue : '';
            $description = is_scalar($descriptionValue) ? (string)$descriptionValue : '';
        } elseif (preg_match('/"(?:icon|i|description|d)"\s*:/', $trimmed)) {
            // JSON 不完整（可能被数据库字段长度截断）：按已保存前缀尽量恢复
            if (preg_match('/"(?:icon|i)"\s*:\s*"((?:[^"\\\\]|\\\\.)*)"/', $trimmed, $m)) {
                $decodedIcon = json_decode('"' . $m[1] . '"');
                $icon = is_string($decodedIcon) ? $decodedIcon : $m[1];
            }
            if (preg_match('/"(?:description|d)"\s*:\s*"((?:[^"\\\\]|\\\\.)*)/s', $trimmed, $m)) {
                $rawDesc = $m[1];
                $decodedDesc = json_decode('"' . $rawDesc . '"');
                if (!is_string($decodedDesc)) {
                    $decodedDesc = json_decode('"' . rtrim($rawDesc, "\\") . '"');
                }
                $description = is_string($decodedDesc) ? $decodedDesc : $rawDesc;
            }
        } else {
            $description = $raw;
        }
    } else {
        $description = $raw;
    }

    $icon = trim((string)preg_replace('/\s+/', ' ', trim($icon)));
    $icon = preg_replace('/[^A-Za-z0-9_\-\s]/', '', (string)$icon);
    $icon = trim((string)preg_replace('/\s+/', ' ', (string)$icon));

    return [
        'icon'        => $icon,
        'description' => trim($description),
    ];
}

/**
 * 用户显示名映射（uid => screenName / name）
 */
function begonia_query_users_map()
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }
    $map = [];
    try {
        $db = begonia_db();
        $rows = $db->fetchAll($db->select('uid', 'name', 'screenName')->from('table.users'));
        foreach ($rows as $row) {
            $name = trim((string)($row['screenName'] ?? ''));
            if ($name === '') {
                $name = trim((string)($row['name'] ?? ''));
            }
            $map[(int)$row['uid']] = $name;
        }
    } catch (\Throwable $e) {
        $map = [];
    }
    return $map;
}
