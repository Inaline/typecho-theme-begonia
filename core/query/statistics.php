<?php
/**
 * 后台「数据统计」查询（站点概览、访问、发布与评论）
 *
 * 汇总数优先使用 Typecho 自带 Widget\Stat，复杂查询全部走 Typecho 查询构建器；
 * 时间分桶统一在 PHP 中按站点时区完成，不手写 SQL 或使用特定数据库的日期函数。
 * 所有读取均为只读：统计表尚未创建时返回 0 / 空状态，不在后台页面执行建表语句。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 可选统计时间范围（天数 => 文案）
 *
 * @return array<int, string>
 */
function begonia_query_statistics_ranges()
{
    return [
        7  => '近 7 天',
        30 => '近 30 天',
        90 => '近 90 天',
    ];
}

/**
 * 规范化时间范围参数（仅接受 7 / 30 / 90，其余回退 7 天）
 *
 * @param mixed $value
 * @return int
 */
function begonia_query_statistics_normalize_range($value)
{
    $raw = is_scalar($value) ? (string)$value : '';
    $days = (int)$raw;
    $ranges = begonia_query_statistics_ranges();
    return isset($ranges[$days]) ? $days : 7;
}

/**
 * 规范化分页参数（正整数，其余回退第 1 页）
 *
 * @param mixed $value
 * @return int
 */
function begonia_query_statistics_normalize_page($value)
{
    $raw = is_scalar($value) ? trim((string)$value) : '';
    if (!preg_match('/^[1-9][0-9]*$/', $raw)) {
        return 1;
    }
    return (int)$raw;
}

/**
 * 计算分页状态：超出末页时自动落到最后一页，总数为 0 时固定第 1 页
 *
 * @param mixed $requestedPage
 * @param int $total
 * @param int $perPage
 * @return array{page: int, per_page: int, total: int, total_pages: int, offset: int}
 */
function begonia_query_statistics_page_state($requestedPage, $total, $perPage = 10)
{
    $perPage = max(1, (int)$perPage);
    $total = max(0, (int)$total);
    $totalPages = $total > 0 ? (int)ceil($total / $perPage) : 0;
    $page = begonia_query_statistics_normalize_page($requestedPage);

    if ($totalPages === 0) {
        $page = 1;
    } elseif ($page > $totalPages) {
        $page = $totalPages;
    }

    return [
        'page'        => $page,
        'per_page'    => $perPage,
        'total'       => $total,
        'total_pages' => $totalPages,
        'offset'      => ($page - 1) * $perPage,
    ];
}

/**
 * 时间范围上下文：连续日期键、当天零点与当前时间戳
 *
 * 起止时间使用站点时区（随 Typecho 时区设置）计算，本周期的最后一天为今天，
 * 发布 / 评论统计只计入当前时间之前的内容。
 *
 * @param int|string $days
 * @param int|null $now 用于测试或固定时间，默认当前时间
 * @return array<string, mixed>
 */
function begonia_query_statistics_range_context($days, $now = null)
{
    $days = begonia_query_statistics_normalize_range($days);
    // 使用当前时间；与 Typecho 的 $options->time 一样均取 PHP time()
    $now = $now === null ? time() : (int)$now;
    $today = (new DateTimeImmutable('@' . $now))->setTimezone(begonia_site_timezone());
    $todayStart = $today->setTime(0, 0, 0);
    $start = $todayStart->modify('-' . ($days - 1) . ' days');
    $tomorrow = $todayStart->modify('+1 day');

    $keys = [];
    for ($i = 0; $i < $days; $i++) {
        $keys[] = $start->modify('+' . $i . ' days')->format('Y-m-d');
    }

    return [
        'days'       => $days,
        'now'        => $now,
        'start_ts'   => $start->getTimestamp(),
        'end_ts'     => $tomorrow->getTimestamp(),
        'start_date' => $start->format('Y-m-d'),
        'end_date'   => $today->format('Y-m-d'),
        'date_keys'  => $keys,
    ];
}

/**
 * 已发布动态数量（type=post、status=publish 且自定义字段 type=moment）
 *
 * @return int
 */
function begonia_query_statistics_moment_count()
{
    try {
        $db = begonia_db();
        $row = $db->fetchRow(
            $db->select(['COUNT(table.contents.cid)' => 'num'])
                ->from('table.contents')
                ->join('table.fields', "table.fields.cid = table.contents.cid AND table.fields.name = 'type'")
                ->where('table.contents.type = ?', 'post')
                ->where('table.contents.status = ?', 'publish')
                ->where('table.fields.str_value = ?', 'moment')
        );
        return (int)($row['num'] ?? 0);
    } catch (\Throwable $e) {
        return 0;
    }
}

/**
 * 待审核独立页面数量（页面及页面草稿中 status=waiting 的记录）
 *
 * @return int
 */
function begonia_query_statistics_waiting_page_count()
{
    try {
        $db = begonia_db();
        $row = $db->fetchRow(
            $db->select(['COUNT(table.contents.cid)' => 'num'])
                ->from('table.contents')
                ->where('table.contents.type IN ?', ['page', 'page_draft'])
                ->where('table.contents.status = ?', 'waiting')
        );
        return (int)($row['num'] ?? 0);
    } catch (\Throwable $e) {
        return 0;
    }
}

/**
 * 站点内容与评论汇总（Typecho Stat 模型 + 动态 / 待审核页面补充计数）
 *
 * @return array<string, int>
 */
function begonia_query_statistics_stat_counts()
{
    static $counts = null;
    if ($counts !== null) {
        return $counts;
    }

    $counts = [
        'published_posts_total' => 0,
        'published_posts'       => 0,
        'published_moments'     => 0,
        'published_pages'       => 0,
        'published_comments'    => 0,
        'categories'            => 0,
        'tags'                  => 0,
        'draft_posts'           => 0,
        'draft_pages'           => 0,
        'drafts'                => 0,
        'waiting_posts'         => 0,
        'waiting_pages'         => 0,
        'waiting'               => 0,
        'waiting_comments'      => 0,
        'spam_comments'         => 0,
    ];

    try {
        $stat = \Widget\Stat::alloc();
        $counts['published_posts_total'] = (int)$stat->publishedPostsNum;
        $counts['published_pages'] = (int)$stat->publishedPagesNum;
        $counts['published_comments'] = (int)$stat->publishedCommentsNum;
        $counts['categories'] = (int)$stat->categoriesNum;
        $counts['tags'] = (int)$stat->tagsNum;
        $counts['draft_posts'] = (int)$stat->draftPostsNum;
        $counts['draft_pages'] = (int)$stat->draftPagesNum;
        $counts['waiting_posts'] = (int)$stat->waitingPostsNum;
        $counts['waiting_comments'] = (int)$stat->waitingCommentsNum;
        $counts['spam_comments'] = (int)$stat->spamCommentsNum;
    } catch (\Throwable $e) {
        // 统计模型不可用时保持 0，页面仍可显示空状态
    }

    $moments = begonia_query_statistics_moment_count();
    $waitingPages = begonia_query_statistics_waiting_page_count();

    $counts['published_moments'] = $moments;
    $counts['published_posts'] = max(0, $counts['published_posts_total'] - $moments);
    $counts['drafts'] = $counts['draft_posts'] + $counts['draft_pages'];
    $counts['waiting_pages'] = $waitingPages;
    $counts['waiting'] = $counts['waiting_posts'] + $waitingPages;

    return $counts;
}

/**
 * 总览：全站内容计数与累计访问 / 访客
 *
 * @return array<string, mixed>
 */
function begonia_query_statistics_overview()
{
    $counts = begonia_query_statistics_stat_counts();
    $site = [
        'today_views'    => 0,
        'today_visitors' => 0,
        'total_views'    => 0,
        'total_visitors' => 0,
    ];

    try {
        $summary = begonia_stats_summary();
        foreach ($site as $key => $value) {
            $site[$key] = (int)($summary[$key] ?? 0);
        }
    } catch (\Throwable $e) {
        // 统计表尚未创建时显示 0
    }

    return array_merge($counts, $site);
}

/**
 * 访问统计：区间汇总、每日明细与访客趋势
 *
 * @param int|string $days
 * @return array<string, mixed>
 */
function begonia_query_statistics_visits($days)
{
    $context = begonia_query_statistics_range_context($days);
    $ranges = begonia_query_statistics_ranges();
    $byDate = [];
    $available = true;

    try {
        $db = begonia_db();
        $rows = $db->fetchAll(
            $db->select('date_key', 'views', 'visitors')
                ->from('table.begonia_stats_daily')
                ->where('date_key >= ?', $context['start_date'])
                ->where('date_key <= ?', $context['end_date'])
                ->order('date_key', \Typecho\Db::SORT_ASC)
        );
        foreach ($rows as $row) {
            $byDate[(string)$row['date_key']] = [
                'views'    => max(0, (int)($row['views'] ?? 0)),
                'visitors' => max(0, (int)($row['visitors'] ?? 0)),
            ];
        }
    } catch (\Throwable $e) {
        $available = false;
    }

    $daily = [];
    $seriesViews = [];
    $seriesVisitors = [];
    $totalViews = 0;
    $totalVisitors = 0;
    $peakViews = 0;
    $peakDate = '';

    foreach ($context['date_keys'] as $key) {
        $views = isset($byDate[$key]) ? $byDate[$key]['views'] : 0;
        $visitors = isset($byDate[$key]) ? $byDate[$key]['visitors'] : 0;
        $daily[] = [
            'date'     => $key,
            'views'    => $views,
            'visitors' => $visitors,
        ];
        $seriesViews[] = $views;
        $seriesVisitors[] = $visitors;
        $totalViews += $views;
        $totalVisitors += $visitors;
        if ($views > $peakViews) {
            $peakViews = $views;
            $peakDate = $key;
        }
    }

    return [
        'days'            => $context['days'],
        'range_label'     => $ranges[$context['days']],
        'start_date'      => $context['start_date'],
        'end_date'        => $context['end_date'],
        'available'       => $available,
        'daily'           => $daily,
        'total_views'     => $totalViews,
        'total_visitors'  => $totalVisitors,
        'average_views'   => $context['days'] > 0 ? $totalViews / $context['days'] : 0,
        'peak_views'      => $peakViews,
        'peak_date'       => $peakDate,
        'has_data'        => $totalViews > 0 || $totalVisitors > 0,
        'chart'           => [
            'labels' => $context['date_keys'],
            'series' => [
                'views'    => $seriesViews,
                'visitors' => $seriesVisitors,
            ],
        ],
    ];
}

/**
 * 把内容行规范化成后台统计列表项
 *
 * @param array<string, mixed> $row
 * @param string $kind post|moment|page
 * @param string $timeField created|modified
 * @return array<string, mixed>
 */
function begonia_query_statistics_content_item(array $row, $kind, $timeField)
{
    $cid = (int)($row['cid'] ?? 0);
    $timestamp = (int)($row[$timeField] ?? 0);
    $dt = begonia_timestamp_datetime($timestamp);
    $title = trim(html_entity_decode((string)($row['title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($title === '') {
        $title = $kind === 'moment'
            ? $dt->format('Y-m-d H:i') . ' 的动态'
            : '（无标题）';
    }

    $kindLabels = [
        'post'   => '文章',
        'moment' => '动态',
        'page'   => '页面',
    ];

    return [
        'cid'         => $cid,
        'title'       => $title,
        'kind'        => $kind,
        'kind_label'  => $kindLabels[$kind] ?? '文章',
        'created'     => (int)($row['created'] ?? 0),
        'modified'    => (int)($row['modified'] ?? 0),
        'time_text'   => $dt->format('Y-m-d H:i'),
    ];
}

/**
 * 发布统计：区间汇总、每日趋势、已发布内容与草稿 / 待审核分页列表
 *
 * @param int|string $days
 * @param mixed $publishedPage 已发布内容当前页
 * @param mixed $pendingPage 草稿与待审核当前页
 * @param int $perPage 每页条数（默认 10）
 * @return array<string, mixed>
 */
function begonia_query_statistics_publishing($days, $publishedPage = 1, $pendingPage = 1, $perPage = 10)
{
    $context = begonia_query_statistics_range_context($days);
    $ranges = begonia_query_statistics_ranges();
    $counts = begonia_query_statistics_stat_counts();
    $now = $context['now'];

    $postsByDate = array_fill_keys($context['date_keys'], 0);
    $momentsByDate = array_fill_keys($context['date_keys'], 0);

    try {
        $db = begonia_db();
        $rows = $db->fetchAll(
            $db->select('table.contents.created', 'table.fields.str_value AS content_type')
                ->from('table.contents')
                ->join(
                    'table.fields',
                    "table.fields.cid = table.contents.cid AND table.fields.name = 'type'",
                    \Typecho\Db::LEFT_JOIN
                )
                ->where('table.contents.type = ?', 'post')
                ->where('table.contents.status = ?', 'publish')
                ->where('table.contents.created >= ?', $context['start_ts'])
                ->where('table.contents.created <= ?', $now)
        );
        foreach ($rows as $row) {
            $key = begonia_timestamp_datetime((int)$row['created'])->format('Y-m-d');
            if (!array_key_exists($key, $postsByDate)) {
                continue;
            }
            if ((string)($row['content_type'] ?? '') === 'moment') {
                $momentsByDate[$key]++;
            } else {
                $postsByDate[$key]++;
            }
        }
    } catch (\Throwable $e) {
        // 查询失败时按 0 展示
    }

    $daily = [];
    $seriesPosts = [];
    $seriesMoments = [];
    $totalPosts = 0;
    $totalMoments = 0;

    foreach ($context['date_keys'] as $key) {
        $posts = (int)$postsByDate[$key];
        $moments = (int)$momentsByDate[$key];
        $daily[] = [
            'date'    => $key,
            'posts'   => $posts,
            'moments' => $moments,
        ];
        $seriesPosts[] = $posts;
        $seriesMoments[] = $moments;
        $totalPosts += $posts;
        $totalMoments += $moments;
    }

    $publishedContents = [];
    $publishedPager = begonia_query_statistics_page_state($publishedPage, 0, $perPage);

    try {
        $db = begonia_db();
        $countRow = $db->fetchRow(
            $db->select(['COUNT(table.contents.cid)' => 'num'])
                ->from('table.contents')
                ->where('table.contents.type IN ?', ['post', 'page'])
                ->where('table.contents.status = ?', 'publish')
                ->where('table.contents.created <= ?', $now)
        );
        $publishedPager = begonia_query_statistics_page_state(
            $publishedPage,
            (int)($countRow['num'] ?? 0),
            $perPage
        );

        $select = $db->select(
            'table.contents.cid',
            'table.contents.title',
            'table.contents.type',
            'table.contents.status',
            'table.contents.created',
            'table.contents.modified',
            'table.fields.str_value AS content_type'
        )
            ->from('table.contents')
            ->join(
                'table.fields',
                "table.fields.cid = table.contents.cid AND table.fields.name = 'type'",
                \Typecho\Db::LEFT_JOIN
            )
            ->where('table.contents.type IN ?', ['post', 'page'])
            ->where('table.contents.status = ?', 'publish')
            ->where('table.contents.created <= ?', $now)
            ->order('table.contents.created', \Typecho\Db::SORT_DESC)
            ->order('table.contents.cid', \Typecho\Db::SORT_DESC)
            ->limit($publishedPager['per_page']);
        if ($publishedPager['offset'] > 0) {
            $select->offset($publishedPager['offset']);
        }
        $rows = $db->fetchAll($select);
        foreach ($rows as $row) {
            $rowType = (string)($row['type'] ?? '');
            if ($rowType === 'page') {
                $kind = 'page';
            } elseif ((string)($row['content_type'] ?? '') === 'moment') {
                $kind = 'moment';
            } else {
                $kind = 'post';
            }
            $publishedContents[] = begonia_query_statistics_content_item($row, $kind, 'created');
        }
    } catch (\Throwable $e) {
        $publishedContents = [];
    }

    $pendingContents = [];
    $pendingPager = begonia_query_statistics_page_state($pendingPage, 0, $perPage);

    try {
        $db = begonia_db();
        $countRow = $db->fetchRow(
            $db->select(['COUNT(table.contents.cid)' => 'num'])
                ->from('table.contents')
                ->where('table.contents.type IN ?', ['post', 'post_draft', 'page', 'page_draft'])
                ->where(
                    '(table.contents.type IN ? OR table.contents.status = ?)',
                    ['post_draft', 'page_draft'],
                    'waiting'
                )
        );
        $pendingPager = begonia_query_statistics_page_state(
            $pendingPage,
            (int)($countRow['num'] ?? 0),
            $perPage
        );

        $select = $db->select(
            'table.contents.cid',
            'table.contents.title',
            'table.contents.type',
            'table.contents.status',
            'table.contents.created',
            'table.contents.modified',
            'table.fields.str_value AS content_type'
        )
            ->from('table.contents')
            ->join(
                'table.fields',
                "table.fields.cid = table.contents.cid AND table.fields.name = 'type'",
                \Typecho\Db::LEFT_JOIN
            )
            ->where('table.contents.type IN ?', ['post', 'post_draft', 'page', 'page_draft'])
            ->where(
                '(table.contents.type IN ? OR table.contents.status = ?)',
                ['post_draft', 'page_draft'],
                'waiting'
            )
            ->order('table.contents.modified', \Typecho\Db::SORT_DESC)
            ->order('table.contents.cid', \Typecho\Db::SORT_DESC)
            ->limit($pendingPager['per_page']);
        if ($pendingPager['offset'] > 0) {
            $select->offset($pendingPager['offset']);
        }
        $rows = $db->fetchAll($select);
        foreach ($rows as $row) {
            $rowType = (string)($row['type'] ?? '');
            if (strpos($rowType, 'page') === 0) {
                $kind = 'page';
            } elseif ((string)($row['content_type'] ?? '') === 'moment') {
                $kind = 'moment';
            } else {
                $kind = 'post';
            }
            $item = begonia_query_statistics_content_item($row, $kind, 'modified');
            $isWaiting = (string)($row['status'] ?? '') === 'waiting';
            $item['status'] = $isWaiting ? 'waiting' : 'draft';
            $item['status_label'] = $isWaiting ? '待审核' : '草稿';
            $pendingContents[] = $item;
        }
    } catch (\Throwable $e) {
        $pendingContents = [];
    }

    $newTotal = $totalPosts + $totalMoments;

    return [
        'days'                => $context['days'],
        'range_label'         => $ranges[$context['days']],
        'start_date'          => $context['start_date'],
        'end_date'            => $context['end_date'],
        'published_posts'     => $counts['published_posts'],
        'published_moments'   => $counts['published_moments'],
        'drafts'              => $counts['drafts'],
        'waiting'             => $counts['waiting'],
        'total_new_posts'     => $totalPosts,
        'total_new_moments'   => $totalMoments,
        'total_new'           => $newTotal,
        'has_data'            => $newTotal > 0,
        'daily'               => $daily,
        'published_items'     => $publishedContents,
        'published_pager'     => $publishedPager,
        'pending_items'       => $pendingContents,
        'pending_pager'       => $pendingPager,
        'chart'               => [
            'labels' => $context['date_keys'],
            'series' => [
                'posts'   => $seriesPosts,
                'moments' => $seriesMoments,
            ],
        ],
    ];
}

/**
 * 评论列表（非垃圾评论，含所属内容标题、角色标签与头像）
 *
 * @param int $limit
 * @param int $offset
 * @return array<int, array<string, mixed>>
 */
function begonia_query_statistics_recent_comments($limit = 10, $offset = 0)
{
    $limit = max(1, (int)$limit);
    $offset = max(0, (int)$offset);

    try {
        $db = begonia_db();
        $select = $db->select(
            'table.comments.coid',
            'table.comments.cid',
            'table.comments.author',
            'table.comments.authorId',
            'table.comments.ownerId',
            'table.comments.mail',
            'table.comments.url',
            'table.comments.text',
            'table.comments.status',
            'table.comments.created',
            'table.contents.title AS content_title',
            'table.contents.type AS content_type'
        )
            ->from('table.comments')
            ->join('table.contents', 'table.contents.cid = table.comments.cid', \Typecho\Db::LEFT_JOIN)
            ->where('table.comments.type = ?', 'comment')
            ->where('table.comments.status <> ?', 'spam')
            ->order('table.comments.created', \Typecho\Db::SORT_DESC)
            ->order('table.comments.coid', \Typecho\Db::SORT_DESC)
            ->limit($limit);
        if ($offset > 0) {
            $select->offset($offset);
        }
        $rows = $db->fetchAll($select);
    } catch (\Throwable $e) {
        return [];
    }

    $statusLabels = [
        'approved' => '已通过',
        'waiting'  => '待审核',
        'spam'     => '垃圾',
    ];
    $comments = [];

    foreach ($rows as $row) {
        $created = (int)($row['created'] ?? 0);
        $dt = begonia_timestamp_datetime($created);
        $author = trim(html_entity_decode((string)($row['author'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($author === '') {
            $author = '匿名';
        }

        $html = begonia_query_comment_content_html($row);
        $excerpt = trim(preg_replace(
            '/\s+/u',
            ' ',
            html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')
        ));
        if ($excerpt === '') {
            $excerpt = strpos($html, '<img') !== false ? '[图片]' : '';
        }
        if (mb_strlen($excerpt, 'UTF-8') > 80) {
            $excerpt = mb_substr($excerpt, 0, 80, 'UTF-8') . '…';
        }

        $role = begonia_comment_role_for_row($row);
        $status = (string)($row['status'] ?? 'approved');
        $hasContent = !empty($row['content_type']);
        $contentTitle = trim(html_entity_decode((string)($row['content_title'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($contentTitle === '') {
            $contentTitle = $hasContent ? '（无标题）' : '内容已删除';
        }

        $comments[] = [
            'coid'           => (int)($row['coid'] ?? 0),
            'cid'            => (int)($row['cid'] ?? 0),
            'author'         => $author,
            'initial'        => mb_substr($author, 0, 1, 'UTF-8') ?: '?',
            'role'           => $role,
            'role_label'     => begonia_comment_role_label($role),
            'avatar'         => begonia_query_gravatar_url((string)($row['mail'] ?? ''), 160),
            'excerpt'        => $excerpt,
            'content_title'  => $contentTitle,
            'content_exists' => $hasContent,
            'status'         => $status,
            'status_label'   => $statusLabels[$status] ?? $status,
            'created'        => $created,
            'created_text'   => $dt->format('Y-m-d H:i'),
        ];
    }

    return $comments;
}

/**
 * 评论统计：汇总、每日新增趋势（排除垃圾评论）与评论分页列表
 *
 * @param int|string $days
 * @param mixed $commentPage 评论列表当前页
 * @param int $perPage 每页条数（默认 10）
 * @return array<string, mixed>
 */
function begonia_query_statistics_comments($days, $commentPage = 1, $perPage = 10)
{
    $context = begonia_query_statistics_range_context($days);
    $ranges = begonia_query_statistics_ranges();
    $counts = begonia_query_statistics_stat_counts();

    $commentsByDate = array_fill_keys($context['date_keys'], 0);

    try {
        $db = begonia_db();
        $rows = $db->fetchAll(
            $db->select('table.comments.created')
                ->from('table.comments')
                ->where('table.comments.type = ?', 'comment')
                ->where('table.comments.status <> ?', 'spam')
                ->where('table.comments.created >= ?', $context['start_ts'])
                ->where('table.comments.created <= ?', $context['now'])
        );
        foreach ($rows as $row) {
            $key = begonia_timestamp_datetime((int)$row['created'])->format('Y-m-d');
            if (array_key_exists($key, $commentsByDate)) {
                $commentsByDate[$key]++;
            }
        }
    } catch (\Throwable $e) {
        // 查询失败时按 0 展示
    }

    $daily = [];
    $series = [];
    $total = 0;
    $peak = 0;
    $peakDate = '';

    foreach ($context['date_keys'] as $key) {
        $count = (int)$commentsByDate[$key];
        $daily[] = [
            'date'  => $key,
            'count' => $count,
        ];
        $series[] = $count;
        $total += $count;
        if ($count > $peak) {
            $peak = $count;
            $peakDate = $key;
        }
    }

    $commentPager = begonia_query_statistics_page_state($commentPage, 0, $perPage);
    $commentItems = [];

    try {
        $db = begonia_db();
        $countRow = $db->fetchRow(
            $db->select(['COUNT(table.comments.coid)' => 'num'])
                ->from('table.comments')
                ->where('table.comments.type = ?', 'comment')
                ->where('table.comments.status <> ?', 'spam')
        );
        $commentPager = begonia_query_statistics_page_state(
            $commentPage,
            (int)($countRow['num'] ?? 0),
            $perPage
        );
    } catch (\Throwable $e) {
        $commentPager = begonia_query_statistics_page_state($commentPage, 0, $perPage);
    }

    if ($commentPager['total'] > 0) {
        $commentItems = begonia_query_statistics_recent_comments(
            $commentPager['per_page'],
            $commentPager['offset']
        );
    }

    return [
        'days'             => $context['days'],
        'range_label'      => $ranges[$context['days']],
        'start_date'       => $context['start_date'],
        'end_date'         => $context['end_date'],
        'approved_comments' => $counts['published_comments'],
        'waiting_comments' => $counts['waiting_comments'],
        'spam_comments'    => $counts['spam_comments'],
        'new_comments'     => $total,
        'average_comments' => $context['days'] > 0 ? $total / $context['days'] : 0,
        'peak_comments'    => $peak,
        'peak_date'        => $peakDate,
        'has_data'         => $total > 0,
        'daily'            => $daily,
        'comment_items'    => $commentItems,
        'comment_pager'    => $commentPager,
        'chart'            => [
            'labels' => $context['date_keys'],
            'series' => [
                'comments' => $series,
            ],
        ],
    ];
}
