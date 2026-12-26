<?php
/**
 * 文章数据规范化（标题锚点、正文渲染、字段解析与文章数组结构）
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 标题转锚点 id（与 Hugo / GitHub 风格接近：小写、去标点、空格逐个转连字符）
 */
function begonia_slugify_heading($text)
{
    $text = trim(html_entity_decode(strip_tags((string)$text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^\p{L}\p{N}\s_-]+/u', '', $text);
    $text = trim((string)$text);
    $text = preg_replace_callback('/\s/u', function () {
        return '-';
    }, $text);
    return (string)$text;
}

/**
 * 给正文标题补齐 id，并提取线性标题列表（供目录 TOC 使用）
 *
 * 返回：['html' => 处理后的正文, 'headings' => [['level' => 2, 'id' => ..., 'title' => ...], ...]]
 */
function begonia_query_apply_heading_ids($html)
{
    $html = (string)$html;
    if ($html === '') {
        return ['html' => '', 'headings' => []];
    }
    $used = [];
    $headings = [];
    $processed = preg_replace_callback(
        '/<h([1-6])(\s[^>]*)?>(.*?)<\/h\1>/is',
        function ($m) use (&$used, &$headings) {
            $level = (int)$m[1];
            $attrs = isset($m[2]) ? $m[2] : '';
            $inner = $m[3];
            $title = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            // tabs 面板内的标题（短代码带 data-toc-ignore）不进文章目录
            $ignoreToc = (bool)preg_match('/\bdata-toc-ignore\b/i', $attrs);

            $id = '';
            if (preg_match('/\bid\s*=\s*(["\'])(.*?)\1/i', $attrs, $im)) {
                $id = html_entity_decode($im[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            if ($id === '') {
                $base = begonia_slugify_heading($title);
                if ($base === '') {
                    $base = 'section';
                }
                $id = $base;
                $n = 1;
                while (isset($used[$id])) {
                    $id = $base . '-' . $n++;
                }
                $attrs .= ' id="' . begonia_attr($id) . '"';
            }
            $used[$id] = true;
            if (!$ignoreToc) {
                $headings[] = [
                    'level' => $level,
                    'id'    => $id,
                    'title' => $title,
                ];
            }
            return '<h' . $level . $attrs . '>' . $inner . '</h' . $level . '>';
        },
        $html
    );
    if ($processed === null) {
        $processed = $html;
    }
    return ['html' => $processed, 'headings' => $headings];
}

/**
 * 规范化一篇文章
 */
function begonia_query_normalize_post(array $row, array $fields, array $relations)
{
    $cid = (int)$row['cid'];
    $created = (int)$row['created'];
    $modified = (int)$row['modified'];
    $dt = begonia_timestamp_datetime($created);
    $dtMod = begonia_timestamp_datetime($modified);

    $title = html_entity_decode((string)$row['title'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $isProtected = isset($row['password']) && trim((string)$row['password']) !== '';

    $postType = isset($fields['type']) ? trim((string)$fields['type']) : '';
    if ($postType === '') {
        $postType = 'post';
    }

    // 正文渲染（与 Typecho 内容输出口径一致：Markdown 或自动段落）
    $momentImages = [];
    $momentColumns = 3;
    if ($postType === 'moment') {
        // 动态正文、配图与布局统一存放在自定义字段 moment 的结构化 JSON 中
        if ($isProtected) {
            $isMarkdown = false;
            $source = '';
        } else {
            $momentData = begonia_moment_normalize_data($fields['moment'] ?? '');
            $isMarkdown = $momentData['markdown'];
            $source = $momentData['content'];
            $momentImages = $momentData['images'];
            $momentColumns = $momentData['columns'];
        }
    } else {
        $text = (string)($row['text'] ?? '');
        $isMarkdown = strpos($text, '<!--markdown-->') === 0;
        $source = $isMarkdown ? substr($text, 15) : $text;
    }
    $headings = [];
    if ($isProtected) {
        // 密码保护文章：查询层不提前输出正文，避免在列表 / meta 中泄露
        $bodyHtml = '';
        $plainRaw = '';
    } else {
        if ($isMarkdown) {
            $contentType = $postType === 'moment'
                ? 'moment'
                : ((($row['type'] ?? 'post') === 'page') ? 'page' : 'post');
            $bodyHtml = begonia_markdown_render($source, [
                'cid'          => $cid,
                'content_type' => $contentType,
            ]);
        } else {
            $bodyHtml = (new \Utils\AutoP())->parse($source);
        }
        $bodyWithIds = begonia_query_apply_heading_ids($bodyHtml);
        $bodyHtml = $bodyWithIds['html'];
        $headings = $bodyWithIds['headings'];
        $plainRaw = html_entity_decode(strip_tags($bodyHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    $plain = trim(preg_replace('/\s+/u', ' ', $plainRaw));
    $chars = mb_strlen(preg_replace('/\s+/u', '', $plainRaw), 'UTF-8');
    $minutes = max(1, (int)ceil($chars / 400));
    $words = begonia_count_words($plainRaw);

    // 自定义字段
    $summaryField = isset($fields['summary']) ? trim((string)$fields['summary']) : '';
    if ($isProtected) {
        $summary = '';
    } elseif ($summaryField !== '') {
        $summary = $summaryField;
    } else {
        $auto = '';
        if (preg_match('/<p[^>]*>(.*?)<\/p>/is', $bodyHtml, $m)) {
            $auto = trim(html_entity_decode(strip_tags($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }
        if ($auto === '') {
            $auto = $plain;
        }
        $summary = begonia_truncate($auto, 200);
    }

    $cover = isset($fields['cover']) ? trim((string)$fields['cover']) : '';
    if ($cover !== '' && !preg_match('#^(https?:)?//#i', $cover) && $cover[0] !== '/') {
        $cover = '/' . $cover;
    }

    $pinnedRaw = isset($fields['pinned']) ? strtolower(trim((string)$fields['pinned'])) : '';
    $pinned = in_array($pinnedRaw, ['1', 'true', 'yes', 'on', '是'], true);

    $seoKeywords = isset($fields['seo_keywords']) ? trim((string)$fields['seo_keywords']) : '';
    $seoDescription = isset($fields['seo_description']) ? trim((string)$fields['seo_description']) : '';
    $views = isset($fields['views']) ? (int)$fields['views'] : 0;

    // 作者：优先文章作者对应的 Typecho 用户显示名，缺省回退站点配置
    $users = begonia_query_users_map();
    $author = $users[(int)($row['authorId'] ?? 0)] ?? '';
    if ($author === '') {
        $author = (string)begonia_config('site.author', '');
    }

    // 文章页 meta 文案：seo_description / seo_keywords 优先，逐级回退
    $metaDescriptionSource = $seoDescription !== '' ? $seoDescription : $summary;
    if ($isProtected) {
        $metaDescriptionSource = '';
    }
    if (trim($metaDescriptionSource) === '') {
        $metaDescriptionSource = (string)begonia_config('site.description', '');
    }
    $metaDescription = begonia_truncate($metaDescriptionSource, 160);
    $metaKeywords = $seoKeywords !== '' ? $seoKeywords : (string)begonia_config('site.keywords', '');

    $categories = [];
    $categoryTerms = [];
    $tags = [];
    $tagTerms = [];
    $firstCategoryMid = 0;
    $firstCategorySlug = '';
    foreach ($relations as $meta) {
        $type = $meta['type'] ?? '';
        $path = begonia_query_meta_path($meta);
        $siteUrl = rtrim(begonia_option('siteUrl', begonia_config('site.base_url', '')), '/');
        $icon = '';
        $description = (string)($meta['description'] ?? '');
        if ($type === 'category') {
            $metaInfo = begonia_query_category_meta($description);
            $description = $metaInfo['description'];
            $icon = $metaInfo['icon'] !== '' ? $metaInfo['icon'] : 'fa-regular fa-folder';
            if ($firstCategoryMid === 0) {
                $firstCategoryMid = (int)($meta['mid'] ?? 0);
                $firstCategorySlug = (string)($meta['slug'] ?? '');
            }
        }
        $term = [
            'mid'       => (int)$meta['mid'],
            'title'     => (string)$meta['name'],
            'name'      => (string)$meta['name'],
            'slug'      => (string)$meta['slug'],
            'count'     => (int)($meta['count'] ?? 0),
            'description' => $description,
            'url'       => $path,
            'permalink' => $path !== '' ? $siteUrl . $path : '',
            'icon'      => $icon,
        ];
        if ($type === 'category') {
            $categories[] = (string)$meta['name'];
            $categoryTerms[] = $term;
        } elseif ($type === 'tag') {
            $tags[] = (string)$meta['name'];
            $tagTerms[] = $term;
        }
    }

    $path = '';
    $rowType = (string)($row['type'] ?? 'post');
    if ($postType === 'moment' && $cid > 0) {
        // 动态只通过「功能设置 → 永久链接」配置的详情路由访问
        $path = function_exists('begonia_moment_url_path')
            ? begonia_moment_url_path($cid, $created)
            : '/moments/' . $cid . '.html';
    } elseif ($rowType === 'page') {
        $pageParams = function_exists('begonia_query_page_router_params')
            ? begonia_query_page_router_params($row)
            : $row;
        try {
            $path = \Typecho\Router::url('page', $pageParams);
        } catch (\Throwable $e) {
            $path = '';
        }
        if (!$path || $path === '#') {
            $path = '/' . ltrim((string)($row['slug'] ?? ''), '/');
        }
    } else {
        $postParams = [
            'cid'       => (string)$cid,
            'slug'      => urlencode((string)($row['slug'] ?? '')),
            'category'  => $firstCategorySlug !== '' ? urlencode($firstCategorySlug) : '',
            'directory' => '',
            'year'      => $dt->format('Y'),
            'month'     => $dt->format('m'),
            'day'       => $dt->format('d'),
        ];
        if ($firstCategoryMid > 0 && function_exists('begonia_query_category_slug_chain')) {
            $chain = begonia_query_category_slug_chain($firstCategoryMid);
            if ($chain) {
                $postParams['directory'] = implode('/', array_map('urlencode', $chain));
            }
        }
        try {
            $path = \Typecho\Router::url('post', $postParams);
        } catch (\Throwable $e) {
            $path = '';
        }
    }
    if (!$path || $path === '#') {
        $path = '';
    }
    $siteUrl = rtrim(begonia_option('siteUrl', begonia_config('site.base_url', '')), '/');
    $permalink = $path !== '' ? $siteUrl . $path : '';

    return [
        'cid'            => $cid,
        'slug'           => (string)$row['slug'],
        'title'          => $title,
        'summary'        => $summary,
        'date'           => $dt->format('c'),
        'date_iso'       => $dt->format('Y-m-d'),
        'date_text'      => $dt->format('Y年n月j日'),
        'lastmod'        => $dtMod->format('c'),
        'lastmod_iso'    => $dtMod->format('Y-m-d'),
        'created'        => $created,
        'modified'       => $modified,
        'url'            => $path,
        'permalink'      => $permalink,
        'cover'          => $cover,
        'categories'     => $categories,
        'category_terms' => $categoryTerms,
        'tags'           => $tags,
        'tag_terms'      => $tagTerms,
        'pinned'         => $pinned,
        'type'           => $postType,
        'images'         => $momentImages,
        'columns'        => $momentColumns,
        'chars'          => $chars,
        'minutes'        => $minutes,
        'words'          => $words,
        'views'          => $views,
        'seo_keywords'   => $seoKeywords,
        'seo_description' => $seoDescription,
        'meta_description' => $metaDescription,
        'meta_keywords'  => $metaKeywords,
        'author'         => $author,
        'headings'       => $headings,
        'is_protected'   => $isProtected,
        'body_html'      => $bodyHtml,
        'plain'          => $plain,
        'comments_num'   => (int)($row['commentsNum'] ?? 0),
        'allow_comment'  => ($row['allowComment'] ?? '0') === '1',
    ];
}


/**
 * 把单条 contents 记录规范化为文章数组（直接查库，适合当前页面文章）
 */
function begonia_query_normalize_row(array $row)
{
    $cid = (int)($row['cid'] ?? 0);
    $fieldsMap = $cid > 0 ? begonia_query_fields_map([$cid]) : [];
    $relationsMap = $cid > 0 ? begonia_query_relations_map([$cid]) : [];
    return begonia_query_normalize_post($row, $fieldsMap[$cid] ?? [], $relationsMap[$cid] ?? []);
}
