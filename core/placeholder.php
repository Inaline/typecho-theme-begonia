<?php
/**
 * Begonia 阶段一固定占位数据
 *
 * 内容来源：Hugo 现站 content/ 与现网 https://inaline.net/ 的渲染结果。
 * 阶段二由 core/query/ 的真实 Typecho 查询替换；模板结构不变。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 读取预渲染正文 HTML 片段
 */
function begonia_placeholder_fragment($name)
{
    $file = BEGONIA_CORE_DIR . '/placeholder/' . $name;
    if (!is_file($file)) {
        return '';
    }
    $html = trim((string)file_get_contents($file));
    if ($html === '') {
        return '';
    }
    // 占位正文里的旧站远程图片改为主题内置图片
    $html = str_replace(
        'https://inaline.net/images/cover/cover1.jpg',
        begonia_asset('images/backgrounds/background1.webp'),
        $html
    );
    $covers = [
        begonia_asset('images/links/cover-1.svg'),
        begonia_asset('images/links/cover-2.svg'),
        begonia_asset('images/links/cover-3.svg'),
        begonia_asset('images/links/cover-4.svg'),
        begonia_asset('images/links/cover-5.svg'),
        begonia_asset('images/links/cover-6.svg'),
    ];
    $index = 0;
    $html = preg_replace_callback(
        '#https://inaline\.net/images/links/[A-Za-z0-9._-]+\.jpg#',
        function () use (&$index, $covers) {
            $cover = $covers[$index % count($covers)];
            $index++;
            return $cover;
        },
        $html
    );
    return $html;
}

/**
 * 文章占位数据（按首页排序：置顶优先，其余日期倒序；同日期保持现网顺序）
 */
function begonia_placeholder_posts()
{
    static $posts = null;
    if ($posts !== null) {
        return $posts;
    }

    $posts = [
        'markdown-showcase' => [
            'slug'        => 'markdown-showcase',
            'title'       => '主题 Markdown 渲染演示',
            'summary'     => '演示主题对 Markdown（GFM）语法与 bilibili、tabs、notice 短代码的渲染效果，并作为写作时的语法查询文档。',
            'date'        => '2026-02-10T05:20:00+08:00',
            'date_iso'    => '2026-02-10',
            'date_text'   => '2026年2月10日',
            'lastmod'     => '2026-02-10T05:20:00+08:00',
            'lastmod_iso' => '2026-02-10',
            'url'         => '/posts/markdown-showcase/',
            'permalink'   => 'https://example.com/posts/markdown-showcase/',
            'cover'       => begonia_asset('images/backgrounds/background1.webp'),
            'categories'  => ['技术'],
            'tags'        => ['演示', '排版', '主题'],
            'pinned'      => false,
            'chars'       => 5338,
            'minutes'     => 14,
            'headings'    => [
                ['level' => 2, 'id' => '1-markdown-自带语法', 'title' => '1. Markdown 自带语法'],
                ['level' => 3, 'id' => '11-标题与段落', 'title' => '1.1 标题与段落'],
                ['level' => 3, 'id' => '12-行内样式', 'title' => '1.2 行内样式'],
                ['level' => 3, 'id' => '13-列表', 'title' => '1.3 列表'],
                ['level' => 3, 'id' => '14-引用块', 'title' => '1.4 引用块'],
                ['level' => 3, 'id' => '15-表格', 'title' => '1.5 表格'],
                ['level' => 3, 'id' => '16-代码块', 'title' => '1.6 代码块'],
                ['level' => 3, 'id' => '17-链接与图片', 'title' => '1.7 链接与图片'],
                ['level' => 3, 'id' => '18-分隔线', 'title' => '1.8 分隔线'],
                ['level' => 3, 'id' => '19-数学公式', 'title' => '1.9 数学公式'],
                ['level' => 3, 'id' => '110-gfm-alerts提示块', 'title' => '1.10 GFM Alerts（提示块）'],
                ['level' => 2, 'id' => '2-主题短代码', 'title' => '2. 主题短代码'],
                ['level' => 3, 'id' => '21-bilibili-视频嵌入', 'title' => '2.1 Bilibili 视频嵌入'],
                ['level' => 3, 'id' => '22-tabs-标签页', 'title' => '2.2 Tabs 标签页'],
                ['level' => 3, 'id' => '23-notice-提示块', 'title' => '2.3 Notice 提示块'],
            ],
            'body_html'   => begonia_placeholder_fragment('markdown-showcase.html'),
            'prev'        => null,
            'next'        => 'shop-opening',
        ],
        'shop-opening' => [
            'slug'        => 'shop-opening',
            'title'       => '凌栖の杂货铺开业咯',
            'summary'     => '凌栖の杂货铺开张营业了，虽然招牌挂得有点儿晚。 这篇文章日期标在2月10日，算是个正式开张纪念的日子。不过实际写在12月1日。 为什么叫杂货铺 叫「杂货铺」的原因其实非常简单，并没有什么宏大的理由。就是因为博客里的东西比较杂乱无章，形似垃圾桶杂货铺。什么日常的记录、技术笔记、资源分享、自己写的一些诗文之类，发牢骚碎碎念什么的，都会往这里面塞。',
            'date'        => '2026-02-10T05:20:00+08:00',
            'date_iso'    => '2026-02-10',
            'date_text'   => '2026年2月10日',
            'lastmod'     => '2026-02-10T05:20:00+08:00',
            'lastmod_iso' => '2026-02-10',
            'url'         => '/posts/shop-opening/',
            'permalink'   => 'https://example.com/posts/shop-opening/',
            'cover'       => '',
            'categories'  => ['日常'],
            'tags'        => ['随笔', 'Hugo'],
            'pinned'      => false,
            'chars'       => 1771,
            'minutes'     => 5,
            'headings'    => [
                ['level' => 2, 'id' => '为什么叫杂货铺', 'title' => '为什么叫杂货铺'],
                ['level' => 2, 'id' => '我的博客发展史', 'title' => '我的博客发展史'],
                ['level' => 2, 'id' => 'hugo-好在哪里', 'title' => 'Hugo 好在哪里？'],
                ['level' => 2, 'id' => '铺子里有点啥', 'title' => '铺子里有点啥'],
                ['level' => 2, 'id' => '废话', 'title' => '废话'],
                ['level' => 2, 'id' => '欢迎来逛', 'title' => '欢迎来逛'],
            ],
            'body_html'   => begonia_placeholder_fragment('shop-opening.html'),
            'prev'        => 'markdown-showcase',
            'next'        => null,
        ],
    ];
    return $posts;
}

/**
 * 文章列表（首页 / 最新文章 / 归档共用顺序）
 */
function begonia_placeholder_posts_ordered()
{
    $posts = begonia_placeholder_posts();
    return [$posts['markdown-showcase'], $posts['shop-opening']];
}

/**
 * 分类占位数据（按文章数降序，同数与现网同序）
 */
function begonia_placeholder_categories()
{
    return [
        ['title' => '技术', 'slug' => 'tech',  'url' => '/categories/tech/',  'icon' => 'fa-solid fa-code',    'count' => 1],
        ['title' => '日常', 'slug' => 'daily', 'url' => '/categories/daily/', 'icon' => 'fa-solid fa-mug-hot', 'count' => 1],
    ];
}

/**
 * 标签占位数据（按文章数降序）
 */
function begonia_placeholder_tags()
{
    return [
        ['title' => 'Hugo', 'slug' => 'hugo',       'url' => '/tags/hugo/',       'count' => 1],
        ['title' => '主题', 'slug' => 'theme',      'url' => '/tags/theme/',      'count' => 1],
        ['title' => '排版', 'slug' => 'typography', 'url' => '/tags/typography/', 'count' => 1],
        ['title' => '演示', 'slug' => 'demo',       'url' => '/tags/demo/',       'count' => 1],
        ['title' => '随笔', 'slug' => 'essay',      'url' => '/tags/essay/',      'count' => 1],
    ];
}

/**
 * 动态占位数据（按日期倒序）
 */
function begonia_placeholder_moments()
{
    return [
        '2026-12-06-194854' => [
            'slug'        => '2026-12-06-194854',
            'title'       => '2026-12-06 11:48 的动态',
            'date'        => '2026-12-06T11:48:54Z',
            'date_text'   => '2026-12-06 11:48',
            'url'         => '/moments/2026-12-06-194854/',
            'content_html' => '<p>「凌栖の杂货铺」更新咯，最近加了404页面、分类图标，可配置favicon、Open Graph/JSON-LD/robots.txt 等 SEO,引入 Swup 页面过渡,并把发布指南改写成了写作指南。</p>',
            'images'      => [],
        ],
        'test-2026-11-29' => [
            'slug'        => 'test-2026-11-29',
            'title'       => '2026-11-29 11:30 的动态',
            'date'        => '2026-11-29T11:30:00+08:00',
            'date_text'   => '2026-11-29 11:30',
            'url'         => '/moments/test-2026-11-29/',
            'content_html' => '<p>这是一条测试动态。动态区已经重新启用，之后会在这里记录一些短内容。</p>',
            'images'      => [],
        ],
    ];
}

/**
 * 侧栏 / 站内汇总统计占位
 */
function begonia_placeholder_stats()
{
    return [
        'post_count'    => 2,
        'words'         => 4804, // Hugo 侧栏 .WordCount 合计（现网显示 4,804）
        'total_chars'   => 7109, // 文章页字符数口径合计（现网归档显示 7,109）
        'latest_update' => '2026-02-10',
        'latest_update_text' => '2026年2月10日',
    ];
}

/**
 * 分类 / 标签词条页占位（tech / daily / hugo / theme / typography / demo / essay）
 */
function begonia_placeholder_term($kind, $slug)
{
    $posts = begonia_placeholder_posts();
    $map = [
        'category' => [
            'tech'  => ['title' => '技术', 'icon' => 'fa-solid fa-code',    'posts' => ['markdown-showcase']],
            'daily' => ['title' => '日常', 'icon' => 'fa-solid fa-mug-hot', 'posts' => ['shop-opening']],
        ],
        'tag' => [
            'hugo'       => ['title' => 'Hugo', 'icon' => 'fa-solid fa-tags', 'posts' => ['shop-opening']],
            'theme'      => ['title' => '主题', 'icon' => 'fa-solid fa-tags', 'posts' => ['markdown-showcase']],
            'typography' => ['title' => '排版', 'icon' => 'fa-solid fa-tags', 'posts' => ['markdown-showcase']],
            'demo'       => ['title' => '演示', 'icon' => 'fa-solid fa-tags', 'posts' => ['markdown-showcase']],
            'essay'      => ['title' => '随笔', 'icon' => 'fa-solid fa-tags', 'posts' => ['shop-opening']],
        ],
    ];
    $table = $map[$kind] ?? $map['category'];
    if (!isset($table[$slug])) {
        $slug = array_key_first($table);
    }
    $term = $table[$slug];
    $list = [];
    foreach ($term['posts'] as $postSlug) {
        if (isset($posts[$postSlug])) {
            $list[] = $posts[$postSlug];
        }
    }
    $chars = 0;
    $latest = '';
    foreach ($list as $post) {
        $chars += (int)$post['chars'];
        if ($post['lastmod_iso'] > $latest) {
            $latest = $post['lastmod_iso'];
        }
    }
    return [
        'kind'        => $kind,
        'slug'        => $slug,
        'title'       => $term['title'],
        'icon'        => $term['icon'],
        'posts'       => $list,
        'count'       => count($list),
        'chars'       => $chars,
        'latest_iso'  => $latest,
        'latest_text' => $latest !== '' ? date('Y年n月j日', strtotime($latest)) : '',
        'url'         => ($kind === 'category' ? '/categories/' : '/tags/') . $slug . '/',
    ];
}

/* -------------------------------------------------------------------------
 * 页面上下文（供 head / footer / sidebar / 公共骨架使用）
 * ---------------------------------------------------------------------- */

function begonia_page_base(array $overrides = [])
{
    $site = begonia_config('site', []);
    $pool = begonia_cover_pool();
    $base = [
        'route'                  => 'home',
        'title'                  => '',
        'description'            => begonia_truncate($site['description'] ?? '', 160),
        'keywords'               => $site['keywords'] ?? '',
        'author'                 => $site['author'] ?? '',
        'is_home'                => false,
        'is_404'                 => false,
        'is_article'             => false,
        'og_type'                => 'website',
        'section'                => '',
        'canonical_path'         => '/',
        'cover'                  => $pool[0],
        'body_class'             => '',
        'main_class'             => '',
        'page_bg'                => false,
        'page_bg_kind'           => 'home',
        'show_footer_cover'      => false,
        'footer_plain'           => false,
        'menu_active'            => '',
        'active_category'        => '',
        'sidebar_toc'            => false,
        'toc_headings'           => [],
        'hide_sidebar_categories' => false,
        'hide_sidebar_tags'      => false,
        'comments_enabled'       => false,
        'date_iso'               => '',
        'lastmod_iso'            => '',
        'tags'                   => [],
        'lang'                   => $site['lang'] ?? 'zh-cn',
        'site_url'               => rtrim($site['base_url'] ?? '', '/') . '/',
    ];
    return array_merge($base, $overrides);
}

function begonia_page_home()
{
    return begonia_page_base([
        'route'          => 'home',
        'is_home'        => true,
        'body_class'     => 'has-hero',
        'main_class'     => 'main--home',
        'page_bg'        => true,
        'page_bg_kind'   => 'home',
        'menu_active'    => '/',
        'canonical_path' => '/',
    ]);
}

/**
 * 文章页页面上下文（传入真实文章数组；传 slug 时按 slug 查询，查不到回退占位）
 */
function begonia_page_post($post = null)
{
    if (!is_array($post)) {
        $slug = is_string($post) && $post !== '' ? $post : 'markdown-showcase';
        $resolved = begonia_query_post_by_slug($slug);
        if ($resolved) {
            return begonia_page_post($resolved);
        }
        $posts = begonia_placeholder_posts();
        if (!isset($posts[$slug])) {
            $slug = 'markdown-showcase';
        }
        $post = $posts[$slug];
    }

    $descriptionSource = trim((string)($post['seo_description'] ?? ''));
    if ($descriptionSource === '') {
        $descriptionSource = trim((string)($post['summary'] ?? ''));
    }
    if ($descriptionSource === '') {
        $descriptionSource = trim((string)begonia_config('site.description', ''));
    }
    $keywords = trim((string)($post['seo_keywords'] ?? ''));
    if ($keywords === '') {
        $keywords = trim((string)begonia_config('site.keywords', ''));
    }
    $author = trim((string)($post['author'] ?? ''));
    if ($author === '') {
        $author = (string)begonia_config('site.author', '');
    }

    return begonia_page_base([
        'route'          => 'post:' . ($post['slug'] ?? ''),
        'title'          => (string)($post['title'] ?? ''),
        'description'    => begonia_truncate($descriptionSource, 160),
        'keywords'       => $keywords,
        'author'         => $author,
        'is_article'     => true,
        'og_type'        => 'article',
        'section'        => 'posts',
        'canonical_path' => (string)($post['url'] ?? '/'),
        'cover'          => begonia_post_cover($post, 0),
        'body_class'     => 'has-post-hero',
        'main_class'     => 'main--post',
        'show_footer_cover' => true,
        'sidebar_toc'    => true,
        'toc_headings'   => $post['headings'] ?? [],
        'comments_enabled' => true,
        'allow_comment'  => array_key_exists('allow_comment', $post) ? (bool)$post['allow_comment'] : true,
        'date_iso'       => $post['date'] ?? '',
        'lastmod_iso'    => $post['lastmod'] ?? '',
        'tags'           => $post['tags'] ?? [],
        'active_category' => $post['categories'][0] ?? '',
        'post_cid'       => isset($post['cid']) ? (int)$post['cid'] : 0,
        'post'           => $post,
    ]);
}

function begonia_page_page_hero($post = null)
{
    if (is_array($post)) {
        return begonia_page_page_hero_post($post);
    }
    $post = [
        'title'        => '关于',
        'summary'      => '',
        'url'          => '/about/',
        'permalink'    => 'https://example.com/about/',
        'cover'        => '',
        'date'         => '2026-10-03T21:00:00+08:00',
        'date_iso'     => '2026-10-03',
        'date_text'    => '2026年10月3日',
        'lastmod'      => '2026-11-29T11:55:00+08:00',
        'lastmod_iso'  => '2026-11-29',
        'chars'        => 1169,
        'minutes'      => 3,
        'categories'   => [],
        'tags'         => [],
        'headings'     => [
            ['level' => 2, 'id' => '我-o_o', 'title' => '我? ∑(O_O;)'],
            ['level' => 2, 'id' => 'inalinegetinfo', 'title' => 'Inaline.getInfo();'],
            ['level' => 2, 'id' => '技术栈--stack', 'title' => '技术栈 / Stack'],
            ['level' => 2, 'id' => '项目--project', 'title' => '项目 / Project'],
            ['level' => 2, 'id' => '关于-inalinenet', 'title' => '关于 inaline.net'],
            ['level' => 2, 'id' => '最后关于你', 'title' => '最后，关于你'],
        ],
        'body_html'    => begonia_placeholder_fragment('about.html'),
        'has_taxonomies' => false,
    ];
    return begonia_page_base([
        'route'          => 'page:hero',
        'title'          => '关于',
        'description'    => '关于 Inaline（凌栖）与凌栖の杂货铺。',
        'section'        => 'custom',
        'canonical_path' => '/about/',
        'body_class'     => 'has-post-hero',
        'main_class'     => 'main--post',
        'show_footer_cover' => true,
        'menu_active'    => '/about/',
        'sidebar_toc'    => true,
        'toc_headings'   => $post['headings'],
        'comments_enabled' => true,
        'post'           => $post,
    ]);
}

/**
 * 「带顶部大图的自定义页」页面上下文（由真实 Typecho 独立页构造）
 */
function begonia_page_page_hero_post(array $post)
{
    $descriptionSource = trim((string)($post['seo_description'] ?? ''));
    if ($descriptionSource === '') {
        $descriptionSource = trim((string)($post['summary'] ?? ''));
    }
    if ($descriptionSource === '') {
        $descriptionSource = trim((string)begonia_config('site.description', ''));
    }
    $keywords = trim((string)($post['seo_keywords'] ?? ''));
    if ($keywords === '') {
        $keywords = trim((string)begonia_config('site.keywords', ''));
    }
    $author = trim((string)($post['author'] ?? ''));
    if ($author === '') {
        $author = (string)begonia_config('site.author', '');
    }
    $path = (string)($post['url'] ?? '/');
    if ($path === '') {
        $path = '/';
    }
    return begonia_page_base([
        'route'             => 'page:hero',
        'title'             => trim((string)($post['title'] ?? '')),
        'description'       => begonia_truncate($descriptionSource, 160),
        'keywords'          => $keywords,
        'author'            => $author,
        'section'           => 'custom',
        'canonical_path'    => $path,
        'cover'             => begonia_post_cover($post, 0),
        'body_class'        => 'has-post-hero',
        'main_class'        => 'main--post',
        'show_footer_cover' => true,
        'menu_active'       => $path,
        'sidebar_toc'       => true,
        'toc_headings'      => $post['headings'] ?? [],
        'comments_enabled'  => true,
        'allow_comment'     => array_key_exists('allow_comment', $post) ? (bool)$post['allow_comment'] : true,
        'date_iso'          => (string)($post['date'] ?? ''),
        'lastmod_iso'       => (string)($post['lastmod'] ?? ''),
        'tags'              => $post['tags'] ?? [],
        'post_cid'          => isset($post['cid']) ? (int)$post['cid'] : 0,
        'post'              => $post,
    ]);
}

function begonia_page_page_plain($post = null)
{
    if (is_array($post)) {
        return begonia_page_page_plain_post($post);
    }
    $post = [
        'title'        => '友链',
        'url'          => '/links/',
        'permalink'    => 'https://example.com/links/',
        'cover'        => '',
        'date'         => '2026-10-04T00:00:00+08:00',
        'lastmod'      => '2026-12-05T16:43:00+08:00',
        'body_html'    => begonia_placeholder_fragment('links.html'),
    ];
    return begonia_page_base([
        'route'          => 'page:plain',
        'title'          => '友链',
        'description'    => '凌栖の杂货铺的友链页与申请说明。',
        'section'        => 'custom',
        'canonical_path' => '/links/',
        'show_footer_cover' => true,
        'menu_active'    => '/links/',
        'comments_enabled' => true,
        'post'           => $post,
    ]);
}

/**
 * 「无顶部大图的自定义页」页面上下文（由真实 Typecho 独立页构造）
 */
function begonia_page_page_plain_post(array $post)
{
    $title = trim((string)($post['title'] ?? ''));
    if ($title === '') {
        $title = '友链';
    }
    $descriptionSource = trim((string)($post['seo_description'] ?? ''));
    if ($descriptionSource === '') {
        $descriptionSource = trim((string)($post['summary'] ?? ''));
    }
    if ($descriptionSource === '') {
        $descriptionSource = (string)begonia_config('site.description', '');
    }
    $keywords = trim((string)($post['seo_keywords'] ?? ''));
    if ($keywords === '') {
        $keywords = (string)begonia_config('site.keywords', '');
    }
    $author = trim((string)($post['author'] ?? ''));
    if ($author === '') {
        $author = (string)begonia_config('site.author', '');
    }
    $path = (string)($post['url'] ?? '');
    if ($path === '') {
        $path = '/links/';
    }
    return begonia_page_base([
        'route'             => 'page:plain',
        'title'             => $title,
        'description'       => begonia_truncate($descriptionSource, 160),
        'keywords'          => $keywords,
        'author'            => $author,
        'section'           => 'custom',
        'canonical_path'    => $path,
        'show_footer_cover' => true,
        'menu_active'       => $path,
        'comments_enabled'  => true,
        'allow_comment'     => array_key_exists('allow_comment', $post) ? (bool)$post['allow_comment'] : true,
        'date_iso'          => (string)($post['date'] ?? ''),
        'lastmod_iso'       => (string)($post['lastmod'] ?? ''),
        'tags'              => $post['tags'] ?? [],
        'post_cid'          => isset($post['cid']) ? (int)$post['cid'] : 0,
        'post'              => $post,
    ]);
}

function begonia_page_page_default()
{
    $post = [
        'title'        => '示例页面',
        'url'          => '/sample-page/',
        'permalink'    => 'https://example.com/sample-page/',
        'date'         => '2026-01-01T00:00:00+08:00',
        'date_iso'     => '2026-01-01',
        'date_text'    => '2026年1月1日',
        'tags'         => [],
        'body_html'    => '<p>这是默认独立页面的占位内容。</p>',
    ];
    return begonia_page_base([
        'route'          => 'page:default',
        'title'          => '示例页面',
        'section'        => '',
        'canonical_path' => '/sample-page/',
        'post'           => $post,
    ]);
}

function begonia_page_archives($post = null)
{
    if (is_array($post)) {
        return begonia_page_archives_post($post);
    }
    return begonia_page_base([
        'route'          => 'archives',
        'title'          => '归档',
        'section'        => 'archives',
        'canonical_path' => '/archives/',
        'body_class'     => 'has-post-hero',
        'main_class'     => 'main--archive',
        'show_footer_cover' => true,
        'menu_active'    => '/archives/',
    ]);
}

/**
 * 归档页页面上下文（由真实 Typecho 独立页构造）
 */
function begonia_page_archives_post(array $post)
{
    $title = trim((string)($post['title'] ?? ''));
    if ($title === '') {
        $title = '归档';
    }
    $descriptionSource = trim((string)($post['seo_description'] ?? ''));
    if ($descriptionSource === '') {
        $descriptionSource = trim((string)($post['summary'] ?? ''));
    }
    if ($descriptionSource === '') {
        $descriptionSource = trim((string)begonia_config('site.description', ''));
    }
    $keywords = trim((string)($post['seo_keywords'] ?? ''));
    if ($keywords === '') {
        $keywords = trim((string)begonia_config('site.keywords', ''));
    }
    $author = trim((string)($post['author'] ?? ''));
    if ($author === '') {
        $author = (string)begonia_config('site.author', '');
    }
    $path = (string)($post['url'] ?? '/archives');
    if ($path === '') {
        $path = '/archives';
    }
    return begonia_page_base([
        'route'             => 'archives',
        'title'             => $title,
        'description'       => begonia_truncate($descriptionSource, 160),
        'keywords'          => $keywords,
        'author'            => $author,
        'section'           => 'archives',
        'canonical_path'    => $path,
        'body_class'        => 'has-post-hero',
        'main_class'        => 'main--archive',
        'show_footer_cover' => true,
        'menu_active'       => $path,
    ]);
}

function begonia_page_search($post = null)
{
    if (is_array($post)) {
        return begonia_page_search_post($post);
    }
    $path = function_exists('begonia_query_search_page_path')
        ? begonia_query_search_page_path()
        : '/search/';
    return begonia_page_base([
        'route'          => 'search',
        'title'          => '搜索',
        'description'    => '在凌栖の杂货铺的文章、动态与标签里搜索。',
        'section'        => 'search',
        'canonical_path' => $path,
        'body_class'     => 'has-post-hero',
        'main_class'     => 'main--search',
        'show_footer_cover' => true,
        'menu_active'    => $path,
    ]);
}

/**
 * 搜索页页面上下文（由真实 Typecho 独立页构造）
 */
function begonia_page_search_post(array $post)
{
    $title = trim((string)($post['title'] ?? ''));
    if ($title === '') {
        $title = '搜索';
    }
    $descriptionSource = trim((string)($post['seo_description'] ?? ''));
    if ($descriptionSource === '') {
        $descriptionSource = trim((string)($post['summary'] ?? ''));
    }
    if ($descriptionSource === '') {
        $descriptionSource = (string)begonia_config('site.description', '');
    }
    $keywords = trim((string)($post['seo_keywords'] ?? ''));
    if ($keywords === '') {
        $keywords = (string)begonia_config('site.keywords', '');
    }
    $author = trim((string)($post['author'] ?? ''));
    if ($author === '') {
        $author = (string)begonia_config('site.author', '');
    }
    $path = (string)($post['url'] ?? '');
    if ($path === '') {
        $path = function_exists('begonia_query_search_page_path')
            ? begonia_query_search_page_path()
            : '/search/';
    }
    return begonia_page_base([
        'route'             => 'search',
        'title'             => $title,
        'description'       => begonia_truncate($descriptionSource, 160),
        'keywords'          => $keywords,
        'author'            => $author,
        'section'           => 'search',
        'canonical_path'    => $path,
        'body_class'        => 'has-post-hero',
        'main_class'        => 'main--search',
        'show_footer_cover' => true,
        'menu_active'       => $path,
    ]);
}

function begonia_page_moments($currentPage = 1)
{
    $currentPage = max(1, (int)$currentPage);
    $canonicalPath = function_exists('begonia_query_moments_page_path')
        ? begonia_query_moments_page_path($currentPage)
        : ($currentPage > 1 ? '/moments/page/' . $currentPage . '/' : '/moments/');
    return begonia_page_base([
        'route'          => 'moments',
        'title'          => '动态',
        'description'    => '记录一些不成篇的短念头。',
        'section'        => 'moments',
        'canonical_path' => $canonicalPath,
        'show_footer_cover' => true,
        'menu_active'    => begonia_page_moments_list_path(),
    ]);
}

/**
 * 动态列表首页路径（菜单高亮用，跟随独立页面链接样式）
 */
function begonia_page_moments_list_path()
{
    if (function_exists('begonia_query_moments_page_path')) {
        return begonia_query_moments_page_path(1);
    }
    return '/moments/';
}

function begonia_page_moment_detail($slug = '2026-12-06-194854')
{
    $moments = begonia_placeholder_moments();
    if (!isset($moments[$slug])) {
        $slug = '2026-12-06-194854';
    }
    $moment = $moments[$slug];
    return begonia_page_base([
        'route'          => 'moment:' . $slug,
        'title'          => $moment['title'],
        'description'    => begonia_truncate(strip_tags($moment['content_html']), 160),
        'is_article'     => true,
        'og_type'        => 'article',
        'section'        => 'moments',
        'canonical_path' => $moment['url'],
        'show_footer_cover' => true,
        'menu_active'    => begonia_page_moments_list_path(),
        'comments_enabled' => true,
        'date_iso'       => $moment['date'],
        'lastmod_iso'    => $moment['date'],
        'tags'           => [],
        'moment'         => $moment,
    ]);
}

/**
 * 动态详情页面上下文（由真实 Typecho 文章 type=moment 构造）
 */
function begonia_page_moment_detail_post(array $post)
{
    $moment = begonia_query_moment_item($post);
    $title = $moment['title'];
    $descriptionSource = trim((string)($post['seo_description'] ?? ''));
    if ($descriptionSource === '') {
        $descriptionSource = trim((string)($post['summary'] ?? ''));
    }
    if ($descriptionSource === '') {
        $descriptionSource = trim(strip_tags((string)($post['body_html'] ?? '')));
    }
    if ($descriptionSource === '') {
        $descriptionSource = (string)begonia_config('site.description', '');
    }
    $keywords = trim((string)($post['seo_keywords'] ?? ''));
    if ($keywords === '') {
        $keywords = trim((string)begonia_config('site.keywords', ''));
    }
    $author = trim((string)($post['author'] ?? ''));
    if ($author === '') {
        $author = (string)begonia_config('site.author', '');
    }
    return begonia_page_base([
        'route'          => 'moment:' . ($post['slug'] ?? ''),
        'title'          => $title,
        'description'    => begonia_truncate($descriptionSource, 160),
        'keywords'       => $keywords,
        'author'         => $author,
        'is_article'     => true,
        'og_type'        => 'article',
        'section'        => 'moments',
        'canonical_path' => (string)($post['url'] ?? '/'),
        'cover'          => begonia_post_cover($post, 0),
        'show_footer_cover' => true,
        'menu_active'    => begonia_page_moments_list_path(),
        'comments_enabled' => true,
        'allow_comment'  => array_key_exists('allow_comment', $post) ? (bool)$post['allow_comment'] : true,
        'date_iso'       => (string)($post['date'] ?? ''),
        'lastmod_iso'    => (string)($post['lastmod'] ?? ''),
        'tags'           => $post['tags'] ?? [],
        'moment'         => $moment,
        'post_cid'       => isset($post['cid']) ? (int)$post['cid'] : 0,
        'post'           => $post,
    ]);
}

function begonia_page_categories()
{
    return begonia_page_base([
        'route'          => 'categories',
        'title'          => '分类',
        'description'    => '按分类浏览全部文章。',
        'section'        => 'categories',
        'canonical_path' => '/categories/',
        'body_class'     => 'has-post-hero',
        'main_class'     => 'main--taxonomy',
        'show_footer_cover' => true,
        'hide_sidebar_categories' => true,
    ]);
}

function begonia_page_tags($post = null)
{
    if (is_array($post)) {
        return begonia_page_tags_post($post);
    }
    return begonia_page_base([
        'route'          => 'tags',
        'title'          => '标签',
        'description'    => '按标签浏览全部文章。',
        'section'        => 'tags',
        'canonical_path' => '/tags/',
        'body_class'     => 'has-post-hero',
        'main_class'     => 'main--taxonomy',
        'show_footer_cover' => true,
        'hide_sidebar_tags' => true,
        'menu_active'    => '/tags/',
    ]);
}

/**
 * 标签索引页页面上下文（由真实 Typecho 独立页构造）
 */
function begonia_page_tags_post(array $post)
{
    $title = trim((string)($post['title'] ?? ''));
    if ($title === '') {
        $title = '标签';
    }
    $descriptionSource = trim((string)($post['seo_description'] ?? ''));
    if ($descriptionSource === '') {
        $descriptionSource = trim((string)($post['summary'] ?? ''));
    }
    if ($descriptionSource === '') {
        $descriptionSource = trim((string)begonia_config('site.description', ''));
    }
    $keywords = trim((string)($post['seo_keywords'] ?? ''));
    if ($keywords === '') {
        $keywords = trim((string)begonia_config('site.keywords', ''));
    }
    $author = trim((string)($post['author'] ?? ''));
    if ($author === '') {
        $author = (string)begonia_config('site.author', '');
    }
    $path = (string)($post['url'] ?? '/tags');
    if ($path === '') {
        $path = '/tags';
    }
    return begonia_page_base([
        'route'             => 'tags',
        'title'             => $title,
        'description'       => begonia_truncate($descriptionSource, 160),
        'keywords'          => $keywords,
        'author'            => $author,
        'section'           => 'tags',
        'canonical_path'    => $path,
        'body_class'        => 'has-post-hero',
        'main_class'        => 'main--taxonomy',
        'show_footer_cover' => true,
        'hide_sidebar_tags' => true,
        'menu_active'       => $path,
    ]);
}

function begonia_page_term($kind = 'category', $slug = 'tech')
{
    $term = begonia_query_term($kind, $slug);
    if (!$term) {
        $term = begonia_placeholder_term($kind, $slug);
    }
    $description = !empty($term['description'])
        ? begonia_truncate($term['description'], 160)
        : begonia_truncate((string)begonia_config('site.description', ''), 160);
    return begonia_page_base([
        'route'          => 'term:' . $kind . ':' . $term['slug'],
        'title'          => $term['title'],
        'description'    => $description,
        'section'        => $kind . 's',
        'canonical_path' => $term['url'],
        'body_class'     => 'has-hero',
        'main_class'     => 'main--term',
        'page_bg'        => true,
        'page_bg_kind'   => 'term',
        'active_category' => $kind === 'category' ? $term['title'] : '',
        'term'           => $term,
    ]);
}

function begonia_page_404()
{
    return begonia_page_base([
        'route'          => '404',
        'title'          => '页面未找到',
        'description'    => '你访问的页面不存在，可能已被移动或删除。',
        'is_404'         => true,
        'canonical_path' => '/404.html',
        'footer_plain'   => true,
    ]);
}
