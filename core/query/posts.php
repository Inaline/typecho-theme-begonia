<?php
/**
 * 文章查询（列表、筛选、分页、详情、相邻文章与阅读量）
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 当前站点全部已发布文章（含动态），已规范化并按时间倒序
 */
function begonia_query_all_posts()
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $options = begonia_options();
    $now = $options ? (int)$options->time : time();
    $db = begonia_db();
    $rows = $db->fetchAll($db->select('table.contents.*')->from('table.contents')
        ->where('table.contents.type = ?', 'post')
        ->where('table.contents.status = ?', 'publish')
        ->where('table.contents.created < ?', $now)
        ->order('table.contents.created', \Typecho\Db::SORT_DESC)
        ->order('table.contents.cid', \Typecho\Db::SORT_DESC));
    if (!$rows) {
        $cache = [];
        return $cache;
    }
    $cids = array_map(function ($r) {
        return (int)$r['cid'];
    }, $rows);
    $fieldsMap = begonia_query_fields_map($cids);
    $relationsMap = begonia_query_relations_map($cids);
    $posts = [];
    foreach ($rows as $row) {
        $cid = (int)$row['cid'];
        $posts[] = begonia_query_normalize_post(
            $row,
            $fieldsMap[$cid] ?? [],
            $relationsMap[$cid] ?? []
        );
    }
    $cache = $posts;
    return $cache;
}

/**
 * 取满足条件的文章（不截断），默认排除动态、置顶优先
 */
function begonia_query_collect_posts(array $args = [])
{
    $posts = begonia_query_all_posts();
    $includeMoments = !empty($args['include_moments']);
    $filterCategory = $args['category'] ?? null;
    $filterTag = $args['tag'] ?? null;
    $search = isset($args['search']) ? trim((string)$args['search']) : '';
    $categoryMids = null;
    if ($filterCategory !== null && $filterCategory !== '' && function_exists('begonia_query_category_descendant_mids')) {
        $categoryMids = begonia_query_category_descendant_mids($filterCategory);
    }

    $filtered = [];
    foreach ($posts as $post) {
        if (!$includeMoments && $post['type'] === 'moment') {
            continue;
        }
        if ($filterCategory !== null && $filterCategory !== '') {
            $match = false;
            foreach ($post['category_terms'] as $term) {
                if ($categoryMids !== null) {
                    if (in_array((int)$term['mid'], $categoryMids, true)) {
                        $match = true;
                        break;
                    }
                } elseif ($term['slug'] === $filterCategory || $term['title'] === $filterCategory) {
                    $match = true;
                    break;
                }
            }
            if (!$match) {
                continue;
            }
        }
        if ($filterTag !== null && $filterTag !== '') {
            $match = false;
            foreach ($post['tag_terms'] as $term) {
                if ($term['slug'] === $filterTag || $term['title'] === $filterTag) {
                    $match = true;
                    break;
                }
            }
            if (!$match) {
                continue;
            }
        }
        if ($search !== '') {
            $haystack = mb_strtolower($post['title'] . ' ' . $post['summary'] . ' ' . $post['plain'], 'UTF-8');
            if (mb_strpos($haystack, mb_strtolower($search, 'UTF-8')) === false) {
                continue;
            }
        }
        $filtered[] = $post;
    }

    $pinnedFirst = array_key_exists('pinned_first', $args) ? (bool)$args['pinned_first'] : true;
    usort($filtered, function ($a, $b) use ($pinnedFirst) {
        if ($pinnedFirst && $a['pinned'] !== $b['pinned']) {
            return $b['pinned'] <=> $a['pinned'];
        }
        if ($a['created'] !== $b['created']) {
            return $b['created'] <=> $a['created'];
        }
        return $b['cid'] <=> $a['cid'];
    });
    return $filtered;
}

/**
 * 解析每页条数参数（默认取 Typecho pageSize 设置，其次主题分页配置）
 */
function begonia_query_page_size(array $args = [])
{
    $pageSize = isset($args['page_size']) ? (int)$args['page_size'] : 0;
    if ($pageSize <= 0) {
        $pageSize = (int)begonia_option('pageSize', 0);
    }
    if ($pageSize <= 0) {
        $pageSize = (int)begonia_config('pagination.page_size', 10);
    }
    if ($pageSize <= 0) {
        $pageSize = 10;
    }
    return $pageSize;
}

/**
 * 对已排序的条目列表分页
 *
 * @return array{items: array, total: int, page: int, page_size: int, total_pages: int}
 */
function begonia_query_paginate_items(array $items, array $args = [])
{
    $pageSize = begonia_query_page_size($args);
    $total = count($items);
    $totalPages = max(1, (int)ceil($total / $pageSize));
    $page = max(1, (int)($args['page'] ?? 1));
    $offset = ($page - 1) * $pageSize;

    return [
        'items'       => array_slice($items, $offset, $pageSize),
        'total'       => $total,
        'page'        => $page,
        'page_size'   => $pageSize,
        'total_pages' => $totalPages,
    ];
}

/**
 * 分页查询文章
 *
 * 参数：
 *   page           当前页（默认 1）
 *   page_size      每页条数（默认取 Typecho pageSize 设置）
 *   category       分类 slug 或名称
 *   tag            标签 slug 或名称
 *   search         关键词
 *   include_moments 是否包含动态（默认 false）
 *   pinned_first   置顶优先（默认 true）
 *
 * 返回：posts / total / page / page_size / total_pages
 */
function begonia_query_posts(array $args = [])
{
    $result = begonia_query_paginate_items(begonia_query_collect_posts($args), $args);
    return [
        'posts'       => $result['items'],
        'total'       => $result['total'],
        'page'        => $result['page'],
        'page_size'   => $result['page_size'],
        'total_pages' => $result['total_pages'],
    ];
}

/**
 * 取全部已发布动态（type=moment，按发布时间倒序）
 */
function begonia_query_collect_moments()
{
    $moments = [];
    foreach (begonia_query_all_posts() as $post) {
        if (($post['type'] ?? 'post') === 'moment') {
            $moments[] = $post;
        }
    }
    usort($moments, function ($a, $b) {
        if ($a['created'] !== $b['created']) {
            return $b['created'] <=> $a['created'];
        }
        return $b['cid'] <=> $a['cid'];
    });
    return $moments;
}

/**
 * 把规范化文章转换为单条动态组件使用的结构
 */
function begonia_query_moment_item(array $post)
{
    $dt = begonia_timestamp_datetime((int)($post['created'] ?? time()));
    $title = trim((string)($post['title'] ?? ''));
    if ($title === '') {
        $title = $dt->format('Y-m-d H:i') . ' 的动态';
    }
    $columns = (int)($post['columns'] ?? 3);
    if ($columns !== 2) {
        $columns = 3;
    }
    return [
        'cid'          => (int)($post['cid'] ?? 0),
        'slug'         => (string)($post['slug'] ?? ''),
        'title'        => $title,
        'date'         => (string)($post['date'] ?? ''),
        'date_text'    => $dt->format('Y-m-d H:i'),
        'url'          => (string)($post['url'] ?? ''),
        'content_html' => (string)($post['body_html'] ?? ''),
        'images'       => isset($post['images']) && is_array($post['images']) ? $post['images'] : [],
        'columns'      => $columns,
        'comments_num' => (int)($post['comments_num'] ?? 0),
    ];
}

/**
 * 分页查询动态列表（按发布时间倒序）
 *
 * 参数：page 当前页（默认 1）、page_size 每页条数
 * 返回：moments / total / page / page_size / total_pages
 */
function begonia_query_moments(array $args = [])
{
    $result = begonia_query_paginate_items(begonia_query_collect_moments(), $args);
    $moments = array_map('begonia_query_moment_item', $result['items']);
    return [
        'moments'     => $moments,
        'total'       => $result['total'],
        'page'        => $result['page'],
        'page_size'   => $result['page_size'],
        'total_pages' => $result['total_pages'],
    ];
}

/**
 * 最新文章（按发布时间倒序，不按置顶排序）
 */
function begonia_query_latest_posts($limit = 5)
{
    $limit = max(1, (int)$limit);
    $posts = begonia_query_collect_posts(['pinned_first' => false]);
    return array_slice($posts, 0, $limit);
}


/**
 * 按 slug 查找一篇文章（含动态）
 */
function begonia_query_post_by_slug($slug)
{
    $slug = (string)$slug;
    foreach (begonia_query_all_posts() as $post) {
        if ($post['slug'] === $slug) {
            return $post;
        }
    }
    try {
        $db = begonia_db();
        $row = $db->fetchRow($db->select()->from('table.contents')
            ->where('table.contents.slug = ?', $slug)
            ->where('table.contents.type = ?', 'post')
            ->where('table.contents.status = ?', 'publish')
            ->limit(1));
    } catch (\Throwable $e) {
        $row = null;
    }
    return $row ? begonia_query_normalize_row($row) : null;
}

/**
 * 按 cid 查找一篇文章（含动态；当前访问的文章可能不在已发布列表中）
 */
function begonia_query_post_by_cid($cid)
{
    $cid = (int)$cid;
    if ($cid <= 0) {
        return null;
    }
    foreach (begonia_query_all_posts() as $post) {
        if ($post['cid'] === $cid) {
            return $post;
        }
    }
    try {
        $db = begonia_db();
        $row = $db->fetchRow($db->select()->from('table.contents')
            ->where('table.contents.cid = ?', $cid)
            ->where('table.contents.type = ?', 'post')
            ->limit(1));
    } catch (\Throwable $e) {
        $row = null;
    }
    return $row ? begonia_query_normalize_row($row) : null;
}

/**
 * 按 cid 查找已发布的动态（仅 type=moment，用于说说详情专属路由）
 */
function begonia_query_published_moment_by_cid($cid)
{
    $cid = (int)$cid;
    if ($cid <= 0) {
        return null;
    }
    $options = begonia_options();
    $now = $options ? (int)$options->time : time();
    try {
        $db = begonia_db();
        $row = $db->fetchRow($db->select()->from('table.contents')
            ->where('table.contents.cid = ?', $cid)
            ->where('table.contents.type = ?', 'post')
            ->where('table.contents.status = ?', 'publish')
            ->where('table.contents.created < ?', $now)
            ->limit(1));
    } catch (\Throwable $e) {
        $row = null;
    }
    if (!$row) {
        return null;
    }
    $post = begonia_query_normalize_row($row);
    if (($post['type'] ?? 'post') !== 'moment') {
        return null;
    }
    return $post;
}

/**
 * 文章页上一篇 / 下一篇（仅普通文章，不含动态；按站点最新列表顺序相邻）
 *
 * prev = 列表中靠前一篇（更新的一篇），next = 列表中靠后一篇（更早的一篇），
 * 对应 Hugo `.PrevInSection` / `.NextInSection` 在模板中的语义。
 */
function begonia_query_adjacent_posts($post)
{
    $result = ['prev' => null, 'next' => null];
    $cid = (int)($post['cid'] ?? 0);
    if ($cid <= 0 || (($post['type'] ?? 'post') === 'moment')) {
        return $result;
    }
    $posts = begonia_query_collect_posts(['pinned_first' => false]);
    $index = null;
    foreach ($posts as $i => $item) {
        if ($item['cid'] === $cid) {
            $index = $i;
            break;
        }
    }
    if ($index === null) {
        return $result;
    }
    $result['prev'] = $index > 0 ? $posts[$index - 1] : null;
    $result['next'] = ($index + 1 < count($posts)) ? $posts[$index + 1] : null;
    return $result;
}
