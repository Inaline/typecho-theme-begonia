<?php
/**
 * 分类 / 标签与全站统计查询
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 各分类 / 标签下的已发布文章数（mid => 文章数，不含动态）
 *
 * table.metas.count 由 Typecho 维护，会把 type=moment 的动态也算进去；
 * 前台分类、标签计数需要与归档页保持一致，因此直接按关联关系统计。
 *
 * @return array<int, int>
 */
function begonia_query_term_post_counts()
{
    static $counts = null;
    if ($counts !== null) {
        return $counts;
    }
    $db = begonia_db();
    $options = begonia_options();
    $now = $options ? (int)$options->time : time();
    $rows = $db->fetchAll($db->select('table.relationships.mid', ['COUNT(*)' => 'num'])
        ->from('table.relationships')
        ->join('table.contents', 'table.contents.cid = table.relationships.cid')
        ->join(
            'table.fields',
            "table.fields.cid = table.contents.cid AND table.fields.name = 'type'",
            \Typecho\Db::LEFT_JOIN
        )
        ->where('table.contents.type = ?', 'post')
        ->where('table.contents.status = ?', 'publish')
        ->where('table.contents.created < ?', $now)
        ->where('(table.fields.str_value IS NULL OR table.fields.str_value <> ?)', 'moment')
        ->group('table.relationships.mid'));
    $counts = [];
    foreach ($rows as $row) {
        $counts[(int)$row['mid']] = (int)$row['num'];
    }
    return $counts;
}

/**
 * 分类原始数据（已解析图标 / 简介与链接，含父子关系，未组装树）
 *
 * @return array<int, array<string, mixed>>
 */
function begonia_query_category_rows()
{
    static $rows = null;
    if ($rows !== null) {
        return $rows;
    }
    $db = begonia_db();
    $rawRows = $db->fetchAll($db->select()->from('table.metas')
        ->where('table.metas.type = ?', 'category'));
    $postCounts = begonia_query_term_post_counts();
    $siteUrl = rtrim(begonia_option('siteUrl', begonia_config('site.base_url', '')), '/');
    $rows = [];
    foreach ($rawRows as $row) {
        $meta = begonia_query_category_meta($row['description'] ?? '');
        $path = begonia_query_meta_path($row);
        $mid = (int)$row['mid'];
        $rows[] = [
            'mid'         => $mid,
            'title'       => (string)$row['name'],
            'name'        => (string)$row['name'],
            'slug'        => (string)$row['slug'],
            'count'       => (int)($postCounts[$mid] ?? 0),
            'description' => $meta['description'],
            'icon'        => $meta['icon'] !== '' ? $meta['icon'] : 'fa-regular fa-folder',
            'parent'      => (int)($row['parent'] ?? 0),
            'order'       => (int)($row['order'] ?? 0),
            'url'         => $path,
            'permalink'   => $path !== '' ? $siteUrl . $path : '',
        ];
    }
    return $rows;
}

/**
 * 分类节点排序：文章数（含子分类）降序，同数按 mid 升序
 */
function begonia_query_category_sort($a, $b)
{
    if ((int)$a['count'] !== (int)$b['count']) {
        return (int)$b['count'] <=> (int)$a['count'];
    }
    return (int)$a['mid'] <=> (int)$b['mid'];
}

/**
 * 分类树（支持多级；每层按文章数降序）
 *
 * 节点 count 为自身 + 所有后代分类的文章数之和，与 Typecho 父分类归档页包含
 * 子分类文章的行为一致；own_count 为直接归属该分类的文章数。
 * 默认过滤掉整棵子树都没有文章的分类；分类索引页等需要展示全部分类时传 true。
 *
 * @param bool $includeEmpty
 * @return array<int, array<string, mixed>>
 */
function begonia_query_category_tree($includeEmpty = false)
{
    $rows = begonia_query_category_rows();
    $byMid = [];
    foreach ($rows as $row) {
        $row['own_count'] = (int)$row['count'];
        $row['level'] = 0;
        $row['has_children'] = false;
        $row['children'] = [];
        $byMid[$row['mid']] = $row;
    }

    $childIds = [];
    $roots = [];
    foreach ($byMid as $mid => $row) {
        $parent = (int)$row['parent'];
        if ($parent > 0 && $parent !== $mid && isset($byMid[$parent])) {
            $childIds[$parent][] = $mid;
        } else {
            $roots[] = $mid;
        }
    }

    $visited = [];
    $build = function ($mid, $level) use (&$build, &$visited, $byMid, $childIds, $includeEmpty) {
        if (!isset($byMid[$mid]) || isset($visited[$mid])) {
            return null;
        }
        $visited[$mid] = true;

        $node = $byMid[$mid];
        $node['level'] = (int)$level;
        $children = [];
        foreach ($childIds[$mid] ?? [] as $childId) {
            $child = $build($childId, $level + 1);
            if ($child !== null) {
                $children[] = $child;
            }
        }
        usort($children, 'begonia_query_category_sort');

        $total = (int)$node['own_count'];
        foreach ($children as $child) {
            $total += (int)$child['count'];
        }
        if (!$includeEmpty && $total <= 0) {
            return null;
        }

        $node['count'] = $total;
        $node['children'] = $children;
        $node['has_children'] = !empty($children);
        return $node;
    };

    $tree = [];
    foreach ($roots as $rootId) {
        $node = $build($rootId, 0);
        if ($node !== null) {
            $tree[] = $node;
        }
    }
    // 数据异常（循环父子 / 父级缺失）时的兜底：未访问节点按顶层输出
    foreach (array_keys($byMid) as $mid) {
        if (!isset($visited[$mid])) {
            $node = $build($mid, 0);
            if ($node !== null) {
                $tree[] = $node;
            }
        }
    }
    usort($tree, 'begonia_query_category_sort');
    return $tree;
}

/**
 * 把分类树展开为前序遍历的一维列表（保留 level / has_children）
 *
 * @param array $tree
 * @return array<int, array<string, mixed>>
 */
function begonia_query_category_flat(array $tree)
{
    $flat = [];
    foreach ($tree as $node) {
        $children = $node['children'] ?? [];
        unset($node['children']);
        $flat[] = $node;
        if ($children) {
            foreach (begonia_query_category_flat($children) as $child) {
                $flat[] = $child;
            }
        }
    }
    return $flat;
}

/**
 * 分类树节点总数
 *
 * @param array $tree
 * @return int
 */
function begonia_query_category_tree_count(array $tree)
{
    $count = 0;
    foreach ($tree as $node) {
        $count++;
        if (!empty($node['children'])) {
            $count += begonia_query_category_tree_count($node['children']);
        }
    }
    return $count;
}

/**
 * 给定分类 slug / 名称，返回其自身及全部后代分类的 mid 列表
 *
 * @param string $filter
 * @return int[]|null 未匹配到分类时返回 null
 */
function begonia_query_category_descendant_mids($filter)
{
    $filter = trim((string)$filter);
    if ($filter === '') {
        return null;
    }
    $rows = begonia_query_category_rows();
    $target = null;
    foreach ($rows as $row) {
        if ($row['slug'] === $filter || $row['name'] === $filter) {
            $target = (int)$row['mid'];
            break;
        }
    }
    if ($target === null) {
        return null;
    }

    $childrenMap = [];
    foreach ($rows as $row) {
        if ((int)$row['parent'] > 0) {
            $childrenMap[(int)$row['parent']][] = (int)$row['mid'];
        }
    }

    $result = [];
    $stack = [$target];
    while ($stack) {
        $mid = array_pop($stack);
        if (isset($result[$mid])) {
            continue;
        }
        $result[$mid] = true;
        foreach ($childrenMap[$mid] ?? [] as $childId) {
            $stack[] = $childId;
        }
    }
    return array_map('intval', array_keys($result));
}

/**
 * 分类 / 标签列表（按文章数降序）
 *
 * 分类返回前序遍历的一维列表（支持多级，附带 level / has_children）；
 * 需要完整树结构请使用 begonia_query_categories()。
 */
function begonia_query_terms($type = 'category')
{
    if ($type === 'category') {
        return begonia_query_category_flat(begonia_query_category_tree(false));
    }

    static $cache = [];
    if (isset($cache[$type])) {
        return $cache[$type];
    }
    $db = begonia_db();
    $rows = $db->fetchAll($db->select()->from('table.metas')
        ->where('table.metas.type = ?', $type));
    $postCounts = begonia_query_term_post_counts();
    $siteUrl = rtrim(begonia_option('siteUrl', begonia_config('site.base_url', '')), '/');
    $terms = [];
    foreach ($rows as $row) {
        $mid = (int)$row['mid'];
        $count = (int)($postCounts[$mid] ?? 0);
        if ($count <= 0) {
            continue;
        }
        $path = begonia_query_meta_path($row);
        $terms[] = [
            'mid'       => (int)$row['mid'],
            'title'     => (string)$row['name'],
            'name'      => (string)$row['name'],
            'slug'      => (string)$row['slug'],
            'count'     => $count,
            'description' => (string)$row['description'],
            'url'       => $path,
            'permalink' => $path !== '' ? $siteUrl . $path : '',
            'icon'      => '',
        ];
    }
    usort($terms, function ($a, $b) {
        if ($a['count'] !== $b['count']) {
            return $b['count'] <=> $a['count'];
        }
        return $a['mid'] <=> $b['mid'];
    });
    $cache[$type] = $terms;
    return $terms;
}

/**
 * 分类树（默认只保留有文章的子树；传 true 可包含无文章分类）
 *
 * @param bool $includeEmpty
 * @return array<int, array<string, mixed>>
 */
function begonia_query_categories($includeEmpty = false)
{
    return begonia_query_category_tree($includeEmpty);
}

function begonia_query_tags()
{
    return begonia_query_terms('tag');
}

/**
 * 全站统计（仅文章，不含动态）
 */
function begonia_query_stats()
{
    $posts = begonia_query_collect_posts(['pinned_first' => false]);
    $words = 0;
    $chars = 0;
    $latest = 0;
    foreach ($posts as $post) {
        $words += $post['words'];
        $chars += $post['chars'];
        if ($post['modified'] > $latest) {
            $latest = $post['modified'];
        }
    }
    $latestIso = '';
    $latestText = '';
    if ($latest > 0) {
        $dt = begonia_timestamp_datetime($latest);
        $latestIso = $dt->format('Y-m-d');
        $latestText = $dt->format('Y年n月j日');
    }
    $totalComments = 0;
    try {
        $db = begonia_db();
        $row = $db->fetchObject($db->select(['COUNT(*)' => 'num'])
            ->from('table.comments')
            ->where('table.comments.status = ?', 'approved'));
        $totalComments = (int)($row->num ?? 0);
    } catch (\Throwable $e) {
        $totalComments = 0;
    }
    return [
        'post_count'         => count($posts),
        'words'              => $words,
        'total_chars'        => $chars,
        'total_comments'     => $totalComments,
        'latest_update'      => $latestIso,
        'latest_update_text' => $latestText,
    ];
}

/**
 * 分类 / 标签词条页数据（含该词条下的文章与统计）
 *
 * 分类词条包含所有后代分类的文章（与 Typecho 分类归档行为一致）。
 */
function begonia_query_term($kind, $slug)
{
    $kind = $kind === 'tag' ? 'tag' : 'category';
    $db = begonia_db();
    $row = $db->fetchRow($db->select()->from('table.metas')
        ->where('table.metas.type = ?', $kind)
        ->where('table.metas.slug = ?', $slug)
        ->limit(1));
    if (!$row) {
        return null;
    }

    $description = (string)$row['description'];
    $icon = 'fa-solid fa-tags';
    if ($kind === 'category') {
        $meta = begonia_query_category_meta($description);
        $description = $meta['description'];
        $icon = $meta['icon'] !== '' ? $meta['icon'] : 'fa-regular fa-folder';
    }

    $args = $kind === 'tag' ? ['tag' => $slug, 'pinned_first' => true] : ['category' => $slug, 'pinned_first' => true];
    $posts = begonia_query_collect_posts($args);
    $chars = 0;
    $latest = 0;
    foreach ($posts as $post) {
        $chars += $post['chars'];
        if ($post['modified'] > $latest) {
            $latest = $post['modified'];
        }
    }
    $latestIso = '';
    $latestText = '';
    if ($latest > 0) {
        $dt = begonia_timestamp_datetime($latest);
        $latestIso = $dt->format('Y-m-d');
        $latestText = $dt->format('Y年n月j日');
    }
    $path = begonia_query_meta_path($row);
    $siteUrl = rtrim(begonia_option('siteUrl', begonia_config('site.base_url', '')), '/');
    return [
        'kind'        => $kind,
        'mid'         => (int)$row['mid'],
        'slug'        => (string)$row['slug'],
        'title'       => (string)$row['name'],
        'description' => $description,
        'icon'        => $icon,
        'url'         => $path,
        'permalink'   => $path !== '' ? $siteUrl . $path : '',
        'posts'       => $posts,
        'count'       => count($posts),
        'chars'       => $chars,
        'latest_iso'  => $latestIso,
        'latest_text' => $latestText,
    ];
}
