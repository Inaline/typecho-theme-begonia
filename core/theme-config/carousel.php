<?php
/**
 * 首页轮播数据（后台文章候选与轮播项规范化）
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 后台轮播编辑器可选的文章列表（已发布、不含动态）
 *
 * @return array<int, array{slug: string, title: string, date_iso: string}>
 */
function begonia_theme_carousel_posts()
{
    if (!function_exists('begonia_query_collect_posts')) {
        return [];
    }

    try {
        $posts = begonia_query_collect_posts(['pinned_first' => false]);
    } catch (\Throwable $e) {
        return [];
    }

    $options = [];
    foreach ($posts as $post) {
        $slug = trim((string)($post['slug'] ?? ''));
        if ($slug === '') {
            continue;
        }
        $title = trim((string)($post['title'] ?? ''));
        $options[] = [
            'slug'     => $slug,
            'title'    => $title !== '' ? $title : '未命名文章',
            'date_iso' => (string)($post['date_iso'] ?? ''),
        ];
    }
    return $options;
}

/**
 * 清洗轮播项里的链接 / 图片地址，拒绝脚本协议
 */
function begonia_theme_carousel_clean_url($value)
{
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }
    $compact = preg_replace('/\s+/', '', $value);
    if (preg_match('/^(?:javascript|vbscript|data):/i', $compact)) {
        return '';
    }
    return $value;
}

/**
 * 规范化轮播项（数组 / JSON 字符串 → 统一结构）
 *
 * 每项：
 *   kind    post 引用文章 / link 外部链接（旧配置只有 slug 时按文章处理）
 *   slug    引用文章缩略名
 *   title / summary / image / url / date  手动填写内容；文章项可留空自动取文章数据
 *
 * @param mixed $raw
 * @return array<int, array{kind: string, slug: string, title: string, summary: string, image: string, url: string, date: string}>
 */
function begonia_theme_carousel_normalize($raw)
{
    if (is_string($raw)) {
        $decoded = json_decode($raw, true);
        $raw = is_array($decoded) ? $decoded : [];
    }
    if (!is_array($raw)) {
        return [];
    }

    $items = [];
    foreach ($raw as $item) {
        if (!is_array($item)) {
            continue;
        }

        $slug = trim((string)($item['slug'] ?? ''));
        $kind = strtolower(trim((string)($item['kind'] ?? '')));
        if ($kind !== 'post' && $kind !== 'link') {
            $kind = $slug !== '' ? 'post' : 'link';
        }

        $title = trim((string)($item['title'] ?? ''));
        $summary = trim((string)($item['summary'] ?? ''));
        $image = begonia_theme_carousel_clean_url($item['image'] ?? '');
        $url = begonia_theme_carousel_clean_url($item['url'] ?? '');
        $date = trim((string)($item['date'] ?? ''));
        if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $ts = strtotime($date);
            $date = $ts ? date('Y-m-d', $ts) : '';
        }

        if ($kind === 'post') {
            if ($slug === '') {
                continue;
            }
        } else {
            $slug = '';
            if ($title === '' && $summary === '' && $image === '' && $url === '' && $date === '') {
                continue;
            }
        }

        $items[] = [
            'kind'    => $kind,
            'slug'    => $slug,
            'title'   => $title,
            'summary' => $summary,
            'image'   => $image,
            'url'     => $url,
            'date'    => $date,
        ];
    }
    return $items;
}
