<?php
/**
 * 站点访问统计（每日访问 / 访客与文章阅读量）
 *
 * 计数只由前端 JS 调用的 REST API 写入，PHP 渲染页面时只读取快照，
 * 这样可以过滤不执行 JS 的爬虫，也避免 Swup 预取 / 整页请求被重复计数。
 *
 * 表结构（首次使用时创建）：
 *   begonia_stats_daily     date_key, views, visitors, updated
 *   begonia_stats_visitors  visitor, first_seen, last_date
 *
 * 业务 SQL 全部走 Typecho 查询构建器；建表是唯一需要原生 SQL 的地方，
 * 且只使用 MySQL / SQLite / PostgreSQL 均支持的标准写法（自然主键、无自增列）。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 统计表原始表名（含前缀，仅用于建表 DDL）
 *
 * @param string $name daily|visitors
 * @return string
 */
function begonia_stats_table_name($name)
{
    $db = begonia_db();
    $prefix = (string)$db->getPrefix();
    if (!preg_match('/^[A-Za-z0-9_]*$/', $prefix)) {
        throw new RuntimeException('数据库表前缀包含非法字符');
    }
    return $prefix . 'begonia_stats_' . $name;
}

/**
 * 确保统计表存在（每请求最多执行一次 DDL）
 */
function begonia_stats_ensure_tables()
{
    static $ready = false;
    if ($ready) {
        return;
    }

    $db = begonia_db();
    $daily = begonia_stats_table_name('daily');
    $visitors = begonia_stats_table_name('visitors');

    $db->query(
        'CREATE TABLE IF NOT EXISTS ' . $daily . ' ('
        . 'date_key VARCHAR(10) NOT NULL PRIMARY KEY, '
        . 'views BIGINT NOT NULL DEFAULT 0, '
        . 'visitors BIGINT NOT NULL DEFAULT 0, '
        . 'updated INT NOT NULL DEFAULT 0'
        . ')',
        \Typecho\Db::WRITE
    );
    $db->query(
        'CREATE TABLE IF NOT EXISTS ' . $visitors . ' ('
        . 'visitor VARCHAR(64) NOT NULL PRIMARY KEY, '
        . 'first_seen INT NOT NULL DEFAULT 0, '
        . 'last_date VARCHAR(10) NOT NULL DEFAULT \'\''
        . ')',
        \Typecho\Db::WRITE
    );

    $ready = true;
}

/**
 * 站点时区下的今天（YYYY-MM-DD）
 */
function begonia_stats_today()
{
    return begonia_timestamp_datetime(time())->format('Y-m-d');
}

/**
 * 读取 / 生成访客标识
 *
 * @return array{0: string, 1: bool} [访客 ID, 是否需要下发 Cookie]
 */
function begonia_stats_visitor_id()
{
    $name = 'begonia_visitor';
    $raw = isset($_COOKIE[$name]) ? (string)$_COOKIE[$name] : '';
    if (preg_match('/^[a-f0-9]{32}$/', $raw)) {
        return [$raw, false];
    }

    try {
        $id = bin2hex(random_bytes(16));
    } catch (\Throwable $e) {
        $id = md5(uniqid('', true));
    }
    return [$id, true];
}

/**
 * 下发访客 Cookie（HttpOnly + SameSite=Lax，一年有效）
 */
function begonia_stats_set_visitor_cookie($visitor)
{
    if (headers_sent()) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    setcookie('begonia_visitor', (string)$visitor, [
        'expires'  => time() + 31536000,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    $_COOKIE['begonia_visitor'] = (string)$visitor;
}

/**
 * 更新访客的最近访问日期，返回今天是否首次访问
 */
function begonia_stats_touch_visitor_day($db, $visitor, $today)
{
    $affected = $db->query(
        $db->update('table.begonia_stats_visitors')
            ->rows(['last_date' => $today])
            ->where('visitor = ?', $visitor)
            ->where('last_date <> ?', $today)
    );
    return (int)$affected > 0;
}

/**
 * 记录一次访客访问（新访客 / 跨天来访返回 true 表示今天应计访客）
 */
function begonia_stats_register_visitor($db, $visitor, $isNewCookie, $today, $now)
{
    if (!$isNewCookie) {
        if (begonia_stats_touch_visitor_day($db, $visitor, $today)) {
            return true;
        }

        // 已有 Cookie 但访客表中没有记录（例如统计表被清理）时补建，
        // 否则该访客之后的访问只会更新 0 行，永远不会再被计入访客数
        $exists = $db->fetchRow(
            $db->select('visitor')
                ->from('table.begonia_stats_visitors')
                ->where('visitor = ?', $visitor)
                ->limit(1)
        );
        if ($exists) {
            return false;
        }
    }

    try {
        $db->query($db->insert('table.begonia_stats_visitors')->rows([
            'visitor'    => $visitor,
            'first_seen' => (int)$now,
            'last_date'  => $today,
        ]));
        return true;
    } catch (\Throwable $e) {
        // 并发 / 历史数据导致主键冲突时，按已有访客继续处理；其他错误再抛
        $exists = $db->fetchRow(
            $db->select('visitor')
                ->from('table.begonia_stats_visitors')
                ->where('visitor = ?', $visitor)
                ->limit(1)
        );
        if (!$exists) {
            throw $e;
        }
        return begonia_stats_touch_visitor_day($db, $visitor, $today);
    }
}

/**
 * 当日汇总行自增（原子表达式），行不存在时插入；并发插入冲突则重试更新
 */
function begonia_stats_update_daily($db, $date, $addVisitor, $now)
{
    $query = $db->update('table.begonia_stats_daily')
        ->expression('views', 'views + 1', false);
    if ($addVisitor) {
        $query->expression('visitors', 'visitors + 1', false);
    }
    $query->rows(['updated' => (int)$now])
        ->where('date_key = ?', $date);
    return (int)$db->query($query);
}

function begonia_stats_increment_daily($db, $date, $addVisitor, $now)
{
    if (begonia_stats_update_daily($db, $date, $addVisitor, $now) > 0) {
        return;
    }

    try {
        $db->query($db->insert('table.begonia_stats_daily')->rows([
            'date_key' => $date,
            'views'    => 1,
            'visitors' => $addVisitor ? 1 : 0,
            'updated'  => (int)$now,
        ]));
    } catch (\Throwable $e) {
        // 并发下另一请求已插入当天行：重试一次原子自增
        if (begonia_stats_update_daily($db, $date, $addVisitor, $now) <= 0) {
            throw $e;
        }
    }
}

/**
 * 记录一次页面访问
 *
 * @return array{visitor: string, set_cookie: bool}
 */
function begonia_stats_record_visit()
{
    begonia_stats_ensure_tables();

    $db = begonia_db();
    $now = time();
    $today = begonia_stats_today();
    list($visitor, $isNewCookie) = begonia_stats_visitor_id();
    $isTodayVisitor = begonia_stats_register_visitor($db, $visitor, $isNewCookie, $today, $now);
    begonia_stats_increment_daily($db, $today, $isTodayVisitor, $now);

    return [
        'visitor'    => $visitor,
        'set_cookie' => $isNewCookie,
    ];
}

/**
 * 读取站点统计汇总
 *
 * 只读：不建表、不写计数；表尚未创建时由调用方（footer 组件 / API 写入流程）
 * 处理异常。API 在写入前会先调用 begonia_stats_ensure_tables()。
 *
 * 累计访客为每日访客数之和（同一访客跨天回访会再次计入累计访客），
 * 这样累计数会随每日回访增长，而不是只统计历史独立访客数。
 *
 * @return array{today_visitors: int, today_views: int, total_visitors: int, total_views: int}
 */
function begonia_stats_summary()
{
    $db = begonia_db();
    $today = begonia_stats_today();

    $todayRow = $db->fetchRow(
        $db->select('views', 'visitors')
            ->from('table.begonia_stats_daily')
            ->where('date_key = ?', $today)
            ->limit(1)
    );
    $totalRow = $db->fetchRow(
        $db->select(
            ['SUM(views)' => 'total_views'],
            ['SUM(visitors)' => 'total_visitors']
        )->from('table.begonia_stats_daily')
    );

    return [
        'today_visitors' => (int)($todayRow['visitors'] ?? 0),
        'today_views'    => (int)($todayRow['views'] ?? 0),
        'total_visitors' => (int)($totalRow['total_visitors'] ?? 0),
        'total_views'    => (int)($totalRow['total_views'] ?? 0),
    ];
}

/**
 * 指定文章是否存在且已发布（type=post，含动态）
 */
function begonia_stats_post_exists($cid)
{
    $cid = (int)$cid;
    if ($cid <= 0) {
        return false;
    }
    try {
        $db = begonia_db();
        $row = $db->fetchRow(
            $db->select('cid')
                ->from('table.contents')
                ->where('cid = ?', $cid)
                ->where('type = ?', 'post')
                ->where('status = ?', 'publish')
                ->limit(1)
        );
        return !empty($row);
    } catch (\Throwable $e) {
        return false;
    }
}

/**
 * 文章阅读量 +1（views 自定义字段；字段不存在时自动创建）
 *
 * @return int|null 失败返回 null
 */
function begonia_stats_increment_post_views($cid)
{
    $cid = (int)$cid;
    if ($cid <= 0) {
        return null;
    }

    $db = begonia_db();
    $row = $db->fetchRow(
        $db->select('str_value', 'int_value')
            ->from('table.fields')
            ->where('cid = ?', $cid)
            ->where('name = ?', 'views')
            ->limit(1)
    );

    if ($row) {
        $current = (isset($row['str_value']) && $row['str_value'] !== '')
            ? (int)$row['str_value']
            : (int)($row['int_value'] ?? 0);
        $next = $current + 1;
        $db->query(
            $db->update('table.fields')
                ->rows(['str_value' => (string)$next])
                ->where('cid = ?', $cid)
                ->where('name = ?', 'views')
        );
        return $next;
    }

    $db->query($db->insert('table.fields')->rows([
        'cid'         => $cid,
        'name'        => 'views',
        'type'        => 'str',
        'str_value'   => '1',
        'int_value'   => 0,
        'float_value' => 0,
    ]));
    return 1;
}
