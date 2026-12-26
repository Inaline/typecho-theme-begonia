<?php
/**
 * 站内搜索（服务端检索，POST /api/search 使用）
 *
 * 搜索范围：已发布且未受密码保护的文章与动态。
 * 命中字段：标题、摘要、正文纯文本、分类名、标签名；多个关键词需全部命中（AND），
 * 英文不区分大小写。排序按匹配字段权重（标题 > 标签 / 分类 > 摘要 > 正文），
 * 同分按发布时间倒序、cid 倒序。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 规范化搜索词：合并空白并去首尾空白
 */
function begonia_query_search_normalize_query($query)
{
    $query = trim((string)$query);
    if ($query === '') {
        return '';
    }
    $normalized = preg_replace('/[\s\x{3000}]+/u', ' ', $query);
    return $normalized === null ? $query : trim($normalized);
}

/**
 * 拆分关键词并转小写（去重，保持出现顺序）
 *
 * @return string[]
 */
function begonia_query_search_terms($query)
{
    $query = begonia_query_search_normalize_query($query);
    if ($query === '') {
        return [];
    }
    $terms = [];
    foreach (explode(' ', $query) as $term) {
        $term = mb_strtolower(trim($term), 'UTF-8');
        if ($term === '' || isset($terms[$term])) {
            continue;
        }
        $terms[$term] = true;
    }
    return array_keys($terms);
}

/**
 * 计算一篇文章 / 动态的搜索得分
 *
 * @param array $post 已规范化的文章数据
 * @param string[] $terms 小写关键词
 * @param string $query 小写整句（用于标题整句命中加权）
 * @return int|null 未全部命中时返回 null
 */
function begonia_query_search_score_post(array $post, array $terms, $query)
{
    $title = mb_strtolower((string)($post['title'] ?? ''), 'UTF-8');
    $summary = mb_strtolower((string)($post['summary'] ?? ''), 'UTF-8');
    $plain = mb_strtolower((string)($post['plain'] ?? ''), 'UTF-8');

    $tags = [];
    foreach (($post['tags'] ?? []) as $tag) {
        $tags[] = (string)$tag;
    }
    $categories = [];
    foreach (($post['categories'] ?? []) as $category) {
        $categories[] = (string)$category;
    }
    $tagsText = mb_strtolower(implode(' ', $tags), 'UTF-8');
    $categoriesText = mb_strtolower(implode(' ', $categories), 'UTF-8');

    $haystack = implode(' ', [$title, $summary, $plain, $tagsText, $categoriesText]);
    foreach ($terms as $term) {
        if (mb_strpos($haystack, $term) === false) {
            return null;
        }
    }

    $score = 0;
    foreach ($terms as $term) {
        if ($title !== '' && mb_strpos($title, $term) !== false) {
            $score += 10;
        }
        if ($tagsText !== '' && mb_strpos($tagsText, $term) !== false) {
            $score += 6;
        }
        if ($categoriesText !== '' && mb_strpos($categoriesText, $term) !== false) {
            $score += 4;
        }
        if ($summary !== '' && mb_strpos($summary, $term) !== false) {
            $score += 3;
        }
        if ($plain !== '' && mb_strpos($plain, $term) !== false) {
            $score += 1;
        }
    }

    if ($title !== '' && $query !== '') {
        if (mb_strpos($title, $query) !== false) {
            $score += 10;
        }
        if ($title === $query) {
            $score += 10;
        }
    }

    return $score;
}

/**
 * 把规范化文章转换为搜索结果条目
 */
function begonia_query_search_item(array $post, $index = 0)
{
    $isMoment = ($post['type'] ?? 'post') === 'moment';
    $title = trim((string)($post['title'] ?? ''));
    if ($title === '') {
        $title = (string)($post['date_text'] ?? '');
    }

    $categories = [];
    foreach (($post['categories'] ?? []) as $category) {
        $categories[] = (string)$category;
    }
    $tags = [];
    foreach (($post['tags'] ?? []) as $tag) {
        $tags[] = (string)$tag;
    }

    $categoryIcon = 'fa-regular fa-comment-dots';
    if (!$isMoment) {
        $categoryIcon = (string)($post['category_terms'][0]['icon'] ?? '');
        if ($categoryIcon === '') {
            $categoryIcon = 'fa-regular fa-folder';
        }
    }

    return [
        'cid'           => (int)($post['cid'] ?? 0),
        'title'         => $title,
        'url'           => (string)($post['url'] ?? ''),
        'type'          => $isMoment ? 'moment' : 'post',
        'date'          => (string)($post['date_iso'] ?? ''),
        'date_text'     => (string)($post['date_text'] ?? ''),
        'minutes'       => max(1, (int)($post['minutes'] ?? 1)),
        'summary'       => begonia_truncate((string)($post['summary'] ?? ''), 120),
        'categories'    => $categories,
        'tags'          => $tags,
        'category_icon' => $categoryIcon,
        'cover'         => (string)begonia_post_cover($post, (int)$index),
    ];
}

/**
 * 搜索分页结果
 *
 * 参数：
 *   q          关键词（必填）
 *   page       当前页（默认 1）
 *   page_size  每页条数（默认 10，范围 1–50）
 *
 * 返回：query / page / page_size / total / total_pages / items
 */
function begonia_query_search(array $args = [])
{
    // 搜索只需正文纯文本，跳过代码高亮与数学公式渲染
    if (function_exists('begonia_highlight_enabled')) {
        begonia_highlight_enabled(false);
    }
    if (function_exists('begonia_math_enabled')) {
        begonia_math_enabled(false);
    }
    $query = begonia_query_search_normalize_query($args['q'] ?? '');
    $pageSize = isset($args['page_size']) ? (int)$args['page_size'] : 10;
    if ($pageSize <= 0) {
        $pageSize = 10;
    }
    if ($pageSize > 50) {
        $pageSize = 50;
    }
    $page = isset($args['page']) ? max(1, (int)$args['page']) : 1;
    $terms = begonia_query_search_terms($query);
    $lowerQuery = mb_strtolower($query, 'UTF-8');

    $matched = [];
    if ($query !== '' && $terms) {
        foreach (begonia_query_all_posts() as $post) {
            // 密码保护内容不进入搜索结果，避免泄露标题 / 摘要 / 正文
            if (!empty($post['is_protected'])) {
                continue;
            }
            if ((string)($post['url'] ?? '') === '') {
                continue;
            }
            $score = begonia_query_search_score_post($post, $terms, $lowerQuery);
            if ($score === null) {
                continue;
            }
            $matched[] = [
                'post'    => $post,
                'score'   => $score,
                'created' => (int)($post['created'] ?? 0),
                'cid'     => (int)($post['cid'] ?? 0),
            ];
        }
    }

    usort($matched, function ($a, $b) {
        if ($a['score'] !== $b['score']) {
            return $b['score'] <=> $a['score'];
        }
        if ($a['created'] !== $b['created']) {
            return $b['created'] <=> $a['created'];
        }
        return $b['cid'] <=> $a['cid'];
    });

    $total = count($matched);
    $totalPages = $total > 0 ? (int)ceil($total / $pageSize) : 0;
    if ($totalPages > 0 && $page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $pageSize;
    $slice = $total > 0 ? array_slice($matched, $offset, $pageSize) : [];
    $items = [];
    foreach ($slice as $i => $entry) {
        $items[] = begonia_query_search_item($entry['post'], $offset + $i);
    }

    return [
        'query'       => $query,
        'page'        => $page,
        'page_size'   => $pageSize,
        'total'       => $total,
        'total_pages' => $totalPages,
        'items'       => $items,
    ];
}
