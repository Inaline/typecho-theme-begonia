<?php
/**
 * 标签页数据（自定义页面候选、图标建议与菜单规范化）
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 当前已发布的自定义页面（供标签页链接选择器使用）
 *
 * @return array<int, array{title: string, slug: string, url: string, template: string}>
 */
function begonia_theme_custom_pages()
{
    if (!function_exists('begonia_db') || !function_exists('begonia_options')) {
        return [];
    }

    try {
        $db = begonia_db();
        $options = begonia_options();
        $now = $options ? (int)$options->time : time();
        $rows = $db->fetchAll(
            $db->select(
                'table.contents.cid',
                'table.contents.title',
                'table.contents.slug',
                'table.contents.template'
            )->from('table.contents')
                ->where('table.contents.type = ?', 'page')
                ->where('table.contents.status = ?', 'publish')
                ->where('table.contents.created < ?', $now)
                ->order('table.contents.created', \Typecho\Db::SORT_ASC)
                ->order('table.contents.cid', \Typecho\Db::SORT_ASC)
        );

        $pages = [];
        foreach ($rows as $row) {
            $slug = trim((string)($row['slug'] ?? ''));
            try {
                $path = \Typecho\Router::url('page', ['slug' => $slug]);
            } catch (\Throwable $e) {
                $path = '';
            }
            if (!$path || $path === '#') {
                $path = '/' . $slug;
            }
            $title = trim((string)($row['title'] ?? ''));
            if ($title === '') {
                $title = $slug;
            }
            $pages[] = [
                'title'    => $title,
                'slug'     => $slug,
                'url'      => $path,
                'template' => (string)($row['template'] ?? ''),
            ];
        }
        return $pages;
    } catch (\Throwable $e) {
        return [];
    }
}

/**
 * 标签页图标类名建议（Font Awesome）
 *
 * @return string[]
 */
function begonia_theme_icon_suggestions()
{
    return [
        'fa-regular fa-folder',
        'fa-regular fa-folder-open',
        'fa-solid fa-folder',
        'fa-solid fa-folder-open',
        'fa-solid fa-house',
        'fa-solid fa-comment-dots',
        'fa-solid fa-link',
        'fa-solid fa-circle-info',
        'fa-solid fa-ellipsis',
        'fa-solid fa-box-archive',
        'fa-solid fa-tag',
        'fa-solid fa-tags',
        'fa-solid fa-mug-hot',
        'fa-solid fa-code',
        'fa-solid fa-book',
        'fa-solid fa-user',
        'fa-solid fa-envelope',
        'fa-solid fa-rss',
        'fa-brands fa-github',
        'fa-solid fa-file-lines',
        'fa-solid fa-star',
    ];
}

/**
 * 规范化标签页数据（递归支持父项 / 子项）
 *
 * @param mixed $raw 数组或 JSON 字符串
 * @param int $depth
 * @return array<int, array{name: string, url: string, icon: string, children: array}>
 */
function begonia_theme_menu_normalize($raw, $depth = 0)
{
    if (is_string($raw)) {
        $decoded = json_decode($raw, true);
        $raw = is_array($decoded) ? $decoded : [];
    }
    if (!is_array($raw) || $depth > 5) {
        return [];
    }

    $items = [];
    foreach ($raw as $item) {
        if (!is_array($item)) {
            continue;
        }

        $name = trim((string)($item['name'] ?? ''));
        $url = trim((string)($item['url'] ?? ''));
        if ($url !== '' && preg_match('/^(?:javascript|vbscript|data):/i', preg_replace('/\s+/', '', $url))) {
            $url = '';
        }
        if ($url !== '' && !preg_match('#^(?:[a-z][a-z0-9+.-]*:|//|\#|/)#i', $url)) {
            $url = '/' . $url;
        }

        $icon = preg_replace('/\s+/', ' ', trim((string)($item['icon'] ?? '')));
        $icon = preg_replace('/[^A-Za-z0-9_\-\s]/', '', $icon);
        $children = begonia_theme_menu_normalize($item['children'] ?? [], $depth + 1);

        if ($name === '' && $url === '' && $icon === '' && empty($children)) {
            continue;
        }

        $items[] = [
            'name'     => $name,
            'url'      => $url,
            'icon'     => $icon,
            'children' => $children,
        ];
    }
    return $items;
}
