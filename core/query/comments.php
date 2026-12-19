<?php
/**
 * 评论查询（文章评论线程、侧栏近期评论与头像）
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 评论头像 URL（Gravatar）
 */
function begonia_query_gravatar_url($mail, $size = 40)
{
    $mail = trim((string)$mail);
    if ($mail === '' || !(bool)begonia_option('commentsAvatar', '1')) {
        return '';
    }
    try {
        $rating = begonia_option('commentsAvatarRating', 'G');
        return html_entity_decode(
            \Typecho\Common::gravatarUrl($mail, (int)$size, $rating, 'identicon', true),
            ENT_QUOTES | ENT_HTML5,
            'UTF-8'
        );
    } catch (\Throwable $e) {
        return '';
    }
}


/**
 * 单篇文章的已审核评论（含一层回复，顶层按最新、回复按时间正序）
 */
function begonia_query_post_comments($cid)
{
    $cid = (int)$cid;
    $result = ['total' => 0, 'threads' => []];
    if ($cid <= 0) {
        return $result;
    }
    try {
        $db = begonia_db();
        $rows = $db->fetchAll($db->select()->from('table.comments')
            ->where('table.comments.cid = ?', $cid)
            ->where('table.comments.status = ?', 'approved')
            ->where('table.comments.type = ?', 'comment')
            ->order('table.comments.created', \Typecho\Db::SORT_ASC)
            ->order('table.comments.coid', \Typecho\Db::SORT_ASC));
    } catch (\Throwable $e) {
        $rows = [];
    }
    if (!$rows) {
        return $result;
    }

    $commentsMarkdown = (bool)begonia_option('commentsMarkdown', '0');
    $parsed = [];
    foreach ($rows as $row) {
        $coid = (int)$row['coid'];
        $created = (int)$row['created'];
        $dt = begonia_timestamp_datetime($created);

        $author = trim(html_entity_decode((string)($row['author'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($author === '') {
            $author = '匿名';
        }
        $rawText = (string)$row['text'];
        $contentHtml = $commentsMarkdown
            ? \Utils\Markdown::convert($rawText)
            : (new \Utils\AutoP())->parse($rawText);
        $allowedTags = '<p><br>' . (string)begonia_option('commentsHTMLTagAllowed', '');
        try {
            $contentHtml = \Typecho\Common::stripTags($contentHtml, $allowedTags);
        } catch (\Throwable $e) {
            $contentHtml = htmlspecialchars(strip_tags($contentHtml), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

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

        $parsed[$coid] = [
            'coid'          => $coid,
            'parent'        => (int)($row['parent'] ?? 0),
            'author'        => $author,
            'initial'       => mb_substr($author, 0, 1, 'UTF-8') ?: '?',
            'mail'          => trim((string)($row['mail'] ?? '')),
            'url'           => trim((string)($row['url'] ?? '')),
            'content_html'  => $contentHtml,
            'created'       => $created,
            'time_iso'      => $dt->format('c'),
            'time_title'    => $dt->format('Y年n月j日 H:i'),
            'relative'      => $relative,
            'replies'       => [],
        ];
    }

    $roots = [];
    foreach ($parsed as $id => $comment) {
        $parent = $comment['parent'];
        $rootId = $id;
        $guard = 0;
        while ($parent > 0 && isset($parsed[$parent]) && $guard < 100) {
            $rootId = $parent;
            $parent = $parsed[$parent]['parent'];
            $guard++;
        }
        if ($rootId === $id) {
            $roots[] = $id;
            continue;
        }
        $reply = $comment;
        $directParent = $comment['parent'];
        $reply['reply_to_author'] = $directParent > 0 && isset($parsed[$directParent])
            ? $parsed[$directParent]['author']
            : '';
        $parsed[$rootId]['replies'][] = $reply;
    }

    usort($roots, function ($a, $b) use ($parsed) {
        if ($parsed[$a]['created'] !== $parsed[$b]['created']) {
            return $parsed[$b]['created'] <=> $parsed[$a]['created'];
        }
        return $b <=> $a;
    });
    $threads = [];
    foreach ($roots as $id) {
        $thread = $parsed[$id];
        usort($thread['replies'], function ($a, $b) {
            if ($a['created'] !== $b['created']) {
                return $a['created'] <=> $b['created'];
            }
            return $a['coid'] <=> $b['coid'];
        });
        $threads[] = $thread;
    }

    return [
        'total'   => count($parsed),
        'threads' => $threads,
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
    $avatarEnabled = (bool)begonia_option('commentsAvatar', '1');
    $avatarRating = begonia_option('commentsAvatarRating', 'G');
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

        $avatar = '';
        $mail = trim((string)($row['mail'] ?? ''));
        if ($avatarEnabled && $mail !== '') {
            try {
                $avatar = html_entity_decode(
                    \Typecho\Common::gravatarUrl($mail, 32, $avatarRating, 'identicon', true),
                    ENT_QUOTES | ENT_HTML5,
                    'UTF-8'
                );
            } catch (\Throwable $e) {
                $avatar = '';
            }
        }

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

        $comments[] = [
            'coid'         => $coid,
            'cid'          => (int)$row['cid'],
            'author'       => $author,
            'initial'      => mb_substr($author, 0, 1, 'UTF-8') ?: '?',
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
