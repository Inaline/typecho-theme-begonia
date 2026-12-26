<?php
/**
 * 评论查询（文章评论线程、侧栏近期评论与头像）
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 评论头像 URL（按「功能设置 → 头像 / 评论」配置生成，按 160px 请求保证高分屏清晰）
 */
function begonia_query_gravatar_url($mail, $size = 160)
{
    $mail = trim((string)$mail);
    if ($mail === '' || !(bool)begonia_option('commentsAvatar', '1')) {
        return '';
    }
    try {
        return begonia_avatar_url($mail, (int)$size);
    } catch (\Throwable $e) {
        return '';
    }
}

/**
 * 用 Typecho 原生评论渲染流程生成评论正文 HTML
 *
 * 复用 Widget\Base\Comments 的 content 属性：Markdown / 自动段落、评论内容
 * 插件过滤器与 commentsHTMLTagAllowed 白名单均与 Typecho 原生一致。
 * 极端环境（CLI / 组件不可用）下回退到同样的渲染与过滤规则。
 */
function begonia_query_comment_content_html(array $row)
{
    try {
        $widget = \Widget\Base\Comments::alloc();
        $widget->push($row);
        return (string)$widget->content;
    } catch (\Throwable $e) {
        $text = (string)($row['text'] ?? '');
        $markdown = (bool)begonia_option('commentsMarkdown', '0');
        if ($markdown) {
            $html = \Utils\Markdown::convert($text);
        } else {
            $html = (new \Utils\AutoP())->parse($text);
        }
        $allowedTags = '<p><br>' . (string)begonia_option('commentsHTMLTagAllowed', '');
        try {
            return \Typecho\Common::stripTags($html, $allowedTags);
        } catch (\Throwable $e2) {
            return htmlspecialchars(strip_tags($html), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
    }
}

/**
 * 评论相对时间文案
 */
function begonia_query_comment_relative($created, $dt = null)
{
    $created = (int)$created;
    if (!$dt instanceof \DateTimeImmutable) {
        $dt = begonia_timestamp_datetime($created);
    }
    $seconds = max(0, time() - $created);
    if ($seconds < 60) {
        return '刚刚';
    }
    if ($seconds < 3600) {
        return intdiv($seconds, 60) . ' 分钟前';
    }
    if ($seconds < 86400) {
        return intdiv($seconds, 3600) . ' 小时前';
    }
    if ($seconds < 604800) {
        return intdiv($seconds, 86400) . ' 天前';
    }
    return $dt->format('Y年n月j日');
}

/**
 * 把单条评论数据行格式化为前台使用的公开结构
 * （不暴露邮箱 / IP / 原始 UA，只输出设备与粗粒度属地）
 *
 * @param array $row
 * @param string $replyToAuthor 回复对象昵称（顶层评论为空）
 * @return array<string, mixed>
 */
function begonia_query_comment_payload(array $row, $replyToAuthor = '')
{
    $coid = (int)($row['coid'] ?? 0);
    $created = (int)($row['created'] ?? 0);
    $dt = begonia_timestamp_datetime($created);

    $author = trim(html_entity_decode((string)($row['author'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($author === '') {
        $author = '匿名';
    }

    $contentHtml = begonia_query_comment_content_html($row);
    $replyToAuthor = trim((string)$replyToAuthor);
    if ($replyToAuthor !== '') {
        $mention = '<span class="post-comment-mention">@' . begonia_e($replyToAuthor) . '</span>';
        if (preg_match('/<p([^>]*)>/i', $contentHtml, $m, PREG_OFFSET_CAPTURE)) {
            $pos = $m[0][1] + strlen($m[0][0]);
            $contentHtml = substr($contentHtml, 0, $pos) . $mention . ' ' . substr($contentHtml, $pos);
        } else {
            $contentHtml = $mention . ' ' . $contentHtml;
        }
    }

    $mail = trim((string)($row['mail'] ?? ''));
    $role = begonia_comment_role_for_row($row);
    $meta = function_exists('begonia_comment_meta_for_row')
        ? begonia_comment_meta_for_row($row)
        : ['addr' => '', 'os' => '', 'browser' => ''];
    return [
        'coid'            => $coid,
        'parent'          => (int)($row['parent'] ?? 0),
        'author'          => $author,
        'initial'         => mb_substr($author, 0, 1, 'UTF-8') ?: '?',
        'role'            => $role,
        'role_label'      => begonia_comment_role_label($role),
        'addr'            => $meta['addr'],
        'os'              => $meta['os'],
        'browser'         => $meta['browser'],
        'avatar'          => begonia_query_gravatar_url($mail, 160),
        'avatar_small'    => begonia_query_gravatar_url($mail, 160),
        'content_html'    => $contentHtml,
        'created'         => $created,
        'time_iso'        => $dt->format('c'),
        'time_title'      => $dt->format('Y年n月j日 H:i'),
        'relative'        => begonia_query_comment_relative($created, $dt),
        'status'          => (string)($row['status'] ?? 'approved'),
        'reply_to_author' => $replyToAuthor,
        'replies'         => [],
    ];
}

/**
 * 单篇文章的评论（顶层分页，回复按时间正序；最多展示一层回复）
 *
 * 参数：
 *   page       当前页（默认 1）
 *   page_size  每页顶层评论数（默认取 Typecho commentsPageSize）
 *   sort       newest | oldest（默认取 Typecho commentsOrder）
 *
 * 返回：cid / page / page_size / total / total_pages / sort / threaded / threads
 * total 为可见评论总数（含回复），total_pages 按顶层评论数计算；
 * 当前浏览器自己的待审核评论通过 Typecho 同名 Cookie 识别并显示。
 */
function begonia_query_post_comments($cid, array $args = [])
{
    $cid = (int)$cid;
    $settings = begonia_comment_settings();
    $pageSize = isset($args['page_size']) && (int)$args['page_size'] > 0
        ? (int)$args['page_size']
        : (int)$settings['page_size'];
    $pageSize = max(1, $pageSize);

    $sort = isset($args['sort']) ? (string)$args['sort'] : '';
    if ($sort !== 'newest' && $sort !== 'oldest') {
        $sort = (string)$settings['order'];
    }
    $page = isset($args['page']) ? max(1, (int)$args['page']) : 1;
    $threaded = (bool)$settings['threaded'];

    $empty = [
        'cid'         => $cid,
        'page'        => 1,
        'page_size'   => $pageSize,
        'total'       => 0,
        'total_pages' => 0,
        'sort'        => $sort,
        'threaded'    => $threaded,
        'threads'     => [],
    ];
    if ($cid <= 0) {
        return $empty;
    }

    try {
        $db = begonia_db();
        $unapprovedId = (int)\Typecho\Cookie::get('__typecho_unapproved_comment', 0);
        $select = $db->select()->from('table.comments')
            ->where('table.comments.cid = ?', $cid)
            ->where('table.comments.type = ?', 'comment')
            ->order('table.comments.created', \Typecho\Db::SORT_ASC)
            ->order('table.comments.coid', \Typecho\Db::SORT_ASC);
        if ($unapprovedId > 0) {
            $select->where(
                'table.comments.status = ? OR (table.comments.coid = ? AND table.comments.status <> ?)',
                'approved',
                $unapprovedId,
                'approved'
            );
        } else {
            $select->where('table.comments.status = ?', 'approved');
        }
        $rows = $db->fetchAll($select);
    } catch (\Throwable $e) {
        $rows = [];
    }
    if (!$rows) {
        return $empty;
    }

    $parsed = [];
    foreach ($rows as $row) {
        $coid = (int)$row['coid'];
        $parsed[$coid] = [
            'row'     => $row,
            'parent'  => (int)($row['parent'] ?? 0),
            'created' => (int)($row['created'] ?? 0),
        ];
    }

    $roots = [];
    $children = [];
    foreach ($parsed as $id => $entry) {
        if (!$threaded) {
            $roots[] = $id;
            continue;
        }

        $rootId = $id;
        $parent = $entry['parent'];
        $guard = 0;
        while ($parent > 0 && isset($parsed[$parent]) && $parent !== $id && $guard < 100) {
            $rootId = $parent;
            $parent = $parsed[$parent]['parent'];
            $guard++;
        }

        if ($rootId === $id) {
            $roots[] = $id;
            continue;
        }

        $replyToAuthor = '';
        if ($entry['parent'] > 0 && isset($parsed[$entry['parent']])) {
            $replyToAuthor = trim(html_entity_decode(
                (string)($parsed[$entry['parent']]['row']['author'] ?? ''),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            ));
        }
        if ($replyToAuthor === '') {
            $replyToAuthor = '匿名';
        }
        $children[$rootId][$id] = $replyToAuthor;
    }

    usort($roots, function ($a, $b) use ($parsed, $sort) {
        $createdA = $parsed[$a]['created'];
        $createdB = $parsed[$b]['created'];
        if ($createdA !== $createdB) {
            return $sort === 'oldest' ? $createdA <=> $createdB : $createdB <=> $createdA;
        }
        return $sort === 'oldest' ? $a <=> $b : $b <=> $a;
    });

    $total = count($parsed);
    $totalRoots = count($roots);
    $totalPages = $totalRoots > 0 ? (int)ceil($totalRoots / $pageSize) : 0;
    if ($totalPages > 0 && $page > $totalPages) {
        $page = $totalPages;
    }

    $pageRoots = array_slice($roots, ($page - 1) * $pageSize, $pageSize);
    $threads = [];
    foreach ($pageRoots as $rootId) {
        $thread = begonia_query_comment_payload($parsed[$rootId]['row'], '');
        $replyIds = isset($children[$rootId]) ? array_keys($children[$rootId]) : [];
        if ($replyIds) {
            usort($replyIds, function ($a, $b) use ($parsed) {
                $createdA = $parsed[$a]['created'];
                $createdB = $parsed[$b]['created'];
                if ($createdA !== $createdB) {
                    return $createdA <=> $createdB;
                }
                return $a <=> $b;
            });
            foreach ($replyIds as $replyId) {
                $thread['replies'][] = begonia_query_comment_payload(
                    $parsed[$replyId]['row'],
                    (string)$children[$rootId][$replyId]
                );
            }
        }
        $threads[] = $thread;
    }

    return [
        'cid'         => $cid,
        'page'        => $page,
        'page_size'   => $pageSize,
        'total'       => $total,
        'total_pages' => $totalPages,
        'sort'        => $sort,
        'threaded'    => $threaded,
        'threads'     => $threads,
    ];
}

/**
 * 侧栏近期评论：最新已审核评论（关联已发布文章）
 */
function begonia_query_recent_comments($limit = 5)
{
    $limit = max(1, (int)$limit);
    $db = begonia_db();
    $rows = [];
    try {
        $rows = $db->fetchAll($db->select(
            'table.comments.coid',
            'table.comments.cid',
            'table.comments.author',
            'table.comments.authorId',
            'table.comments.ownerId',
            'table.comments.mail',
            'table.comments.url',
            'table.comments.text',
            'table.comments.created',
            'table.contents.slug AS content_slug',
            'table.contents.created AS content_created'
        )
            ->from('table.comments')
            ->join('table.contents', 'table.contents.cid = table.comments.cid')
            ->where('table.comments.status = ?', 'approved')
            ->where('table.comments.type = ?', 'comment')
            ->where('table.contents.status = ?', 'publish')
            ->where('table.contents.type = ?', 'post')
            ->order('table.comments.created', \Typecho\Db::SORT_DESC)
            ->limit($limit));
    } catch (\Throwable $e) {
        $rows = [];
    }

    $siteUrl = rtrim(begonia_option('siteUrl', begonia_config('site.base_url', '')), '/');
    $commentsMarkdown = (bool)begonia_option('commentsMarkdown', '0');

    $comments = [];
    foreach ($rows as $row) {
        $coid = (int)$row['coid'];
        $created = (int)$row['created'];
        $dt = begonia_timestamp_datetime($created);

        $rawText = (string)$row['text'];
        if ($commentsMarkdown) {
            $html = \Utils\Markdown::convert($rawText);
        } else {
            $html = (new \Utils\AutoP())->parse($rawText);
        }
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
        if ($text === '' && strpos($html, '<img') !== false) {
            $text = '[表情]';
        }

        $author = trim(html_entity_decode((string)($row['author'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($author === '') {
            $author = '匿名';
        }

        $path = '';
        try {
            $path = \Typecho\Router::url('post', [
                'cid'     => (int)$row['cid'],
                'slug'    => (string)$row['content_slug'],
                'created' => (int)$row['content_created'],
                'type'    => 'post',
            ]);
        } catch (\Throwable $e) {
            $path = '';
        }
        $href = ($path && $path !== '#') ? $path . '#comment-' . $coid : '';

        $avatar = begonia_query_gravatar_url((string)($row['mail'] ?? ''), 160);

        $seconds = max(0, time() - $created);
        if ($seconds < 60) {
            $relative = '刚刚';
        } elseif ($seconds < 3600) {
            $relative = intdiv($seconds, 60) . ' 分钟前';
        } elseif ($seconds < 86400) {
            $relative = intdiv($seconds, 3600) . ' 小时前';
        } elseif ($seconds < 604800) {
            $relative = intdiv($seconds, 86400) . ' 天前';
        } else {
            $relative = $dt->format('Y年n月j日');
        }

        $role = begonia_comment_role_for_row($row);
        $comments[] = [
            'coid'         => $coid,
            'cid'          => (int)$row['cid'],
            'author'       => $author,
            'initial'      => mb_substr($author, 0, 1, 'UTF-8') ?: '?',
            'role'         => $role,
            'role_label'   => begonia_comment_role_label($role),
            'avatar'       => $avatar,
            'text'         => $text,
            'url'          => $href,
            'permalink'    => $href !== '' ? $siteUrl . $href : '',
            'created'      => $created,
            'time_iso'     => $dt->format('c'),
            'time_title'   => $dt->format('Y年n月j日 H:i'),
            'relative'     => $relative,
        ];
    }
    return $comments;
}
