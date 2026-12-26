<?php
/**
 * 主题设置分组与字段定义
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 设置页分组与字段定义
 *
 * 字段键名即后台表单 name，也是 theme:begonia JSON 中的键；
 * `config` 指向 core/config.php 中的配置路径，`type` 决定渲染与保存时的转换方式。
 * 面向用户的 label / description 只写作用与操作方式，不写实现细节。
 *
 * @return array<string, array{title: string, fields: array<string, array<string, mixed>>}>
 */
function begonia_theme_config_schema()
{
    static $schema = null;
    if ($schema !== null) {
        return $schema;
    }

    $schema = [
        'site' => [
            'title'  => '站点信息',
            'fields' => [
                'site_author' => [
                    'type'        => 'text',
                    'config'      => 'site.author',
                    'label'       => '博主名称',
                    'description' => '显示在首页、文章页和页脚等位置。',
                ],
                'site_favicon' => [
                    'type'        => 'text',
                    'config'      => 'site.favicon',
                    'label'       => '站点图标(Favicon)',
                    'description' => '显示在浏览器标签页和分享卡片上的小图标，填写图片链接。',
                ],
            ],
        ],
        'header' => [
            'title'  => '标题栏',
            'fields' => [
                'header_logo_type' => [
                    'type'        => 'select',
                    'config'      => 'header.logo_type',
                    'label'       => '标题栏显示方式',
                    'description' => '选择用文字还是图片显示站点名称。',
                    'options'     => [
                        'text'  => '文字',
                        'image' => '图片',
                    ],
                ],
                'header_logo_text' => [
                    'type'        => 'text',
                    'config'      => 'header.logo_text',
                    'label'       => '标题栏文字',
                    'description' => '显示在标题栏的文字；留空时使用站点名称。使用图片时，这段文字会作为图片说明。',
                ],
                'header_logo_image' => [
                    'type'        => 'text',
                    'config'      => 'header.logo_image',
                    'label'       => '标题栏图片（浅色背景）',
                    'description' => '浅色界面和普通页面顶部使用的图片链接。',
                ],
                'header_logo_image_dark' => [
                    'type'        => 'text',
                    'config'      => 'header.logo_image_dark',
                    'label'       => '标题栏图片（深色背景）',
                    'description' => '深色界面和首页顶部背景图上使用的图片链接，一般使用白色文字的版本；留空时使用上面的图片。',
                ],
                'header_menu' => [
                    'type'        => 'menu',
                    'config'      => 'menu',
                    'label'       => '导航菜单',
                    'description' => '网站顶部的导航菜单，可添加子项，用右侧按钮调整顺序和层级。',
                ],
            ],
        ],
        'hero' => [
            'title'  => '首页顶部',
            'fields' => [
                'hero_avatar' => [
                    'type'        => 'text',
                    'config'      => 'hero.avatar',
                    'label'       => '首页头像',
                    'description' => '显示在首页顶部的头像图片链接。',
                ],
                'hero_covers' => [
                    'type'        => 'lines',
                    'config'      => 'hero.covers',
                    'label'       => '封面图片',
                    'description' => '每行填写一个图片链接，用于首页背景和文章默认封面。',
                    'rows'        => 4,
                ],
                'hero_hitokoto' => [
                    'type'        => 'lines',
                    'config'      => 'hero.hitokoto',
                    'label'       => '首页短句',
                    'description' => '每行一句，每次打开首页随机显示一句。',
                    'rows'        => 4,
                ],
                'hero_initial_cover' => [
                    'type'        => 'text',
                    'config'      => 'hero.initial_cover',
                    'label'       => '初始封面',
                    'description' => '留空时随机显示一张封面，也可以填写某张封面的链接。',
                ],
                'hero_height' => [
                    'type'        => 'select',
                    'config'      => 'hero.height',
                    'label'       => '首页顶部高度',
                    'description' => '选择首页顶部区域占满整个屏幕，还是使用固定高度；固定高度能让下方的文章内容在同一屏内显示出来。',
                    'options'     => [
                        'full'  => '全屏',
                        'fixed' => '固定高度',
                    ],
                ],
            ],
        ],
        'carousel' => [
            'title'  => '首页轮播',
            'fields' => [
                'carousel_enable' => [
                    'type'        => 'toggle',
                    'config'      => 'carousel.enable',
                    'label'       => '启用轮播',
                    'description' => '关闭后首页不显示轮播图。',
                ],
                'carousel_autoplay' => [
                    'type'        => 'toggle',
                    'config'      => 'carousel.autoplay',
                    'label'       => '自动播放',
                    'description' => '开启后轮播图会自动切换。',
                ],
                'carousel_interval' => [
                    'type'        => 'number',
                    'config'      => 'carousel.interval',
                    'label'       => '切换间隔（毫秒）',
                    'description' => '每张图片停留多久，6000 表示 6 秒。',
                    'min'         => 1000,
                    'step'        => 500,
                ],
                'carousel_items' => [
                    'type'        => 'carousel',
                    'config'      => 'carousel.items',
                    'label'       => '轮播内容',
                    'description' => '添加要展示的文章或外部链接，用右侧按钮调整顺序；没有内容时首页不显示轮播图。',
                ],
            ],
        ],
        'article' => [
            'title'  => '文章',
            'fields' => [
                'article_license_name' => [
                    'type'        => 'text',
                    'config'      => 'article_meta.license.name',
                    'label'       => '许可协议名称',
                    'description' => '显示在文章底部的版权说明中，例如 CC BY-NC-SA 4.0。',
                ],
                'article_license_url' => [
                    'type'        => 'text',
                    'config'      => 'article_meta.license.url',
                    'label'       => '许可协议链接',
                    'description' => '点击许可协议名称后打开的网页。',
                ],
            ],
        ],
        'sidebar' => [
            'title'  => '侧边栏',
            'fields' => [
                'sidebar_profile_enable' => [
                    'type'        => 'toggle',
                    'config'      => 'sidebar.profile.enable',
                    'label'       => '显示博主信息卡',
                    'description' => '关闭后侧栏和手机端菜单不再显示博主信息卡。',
                ],
                'sidebar_profile_avatar' => [
                    'type'        => 'text',
                    'config'      => 'sidebar.profile.avatar',
                    'label'       => '博主头像',
                    'description' => '显示在博主信息卡上的头像图片链接，留空时使用首页头像。',
                ],
                'sidebar_profile_name' => [
                    'type'        => 'text',
                    'config'      => 'sidebar.profile.name',
                    'label'       => '显示名称',
                    'description' => '显示在博主信息卡上的名称，留空时使用站点信息中的博主名称。',
                ],
                'sidebar_profile_socials' => [
                    'type'        => 'socials',
                    'config'      => 'sidebar.profile.socials',
                    'label'       => '社交链接',
                    'description' => '显示在博主信息卡上的联系方式，可添加多个、调整顺序或删除；点击图标后打开链接或复制内容。',
                    'platforms'   => begonia_theme_social_platforms(),
                ],
                'sidebar_toc_enable' => [
                    'type'        => 'toggle',
                    'config'      => 'sidebar.toc.enable',
                    'label'       => '显示文章目录',
                    'description' => '关闭后侧栏不再显示文章目录。',
                ],
                'sidebar_toc_title' => [
                    'type'        => 'text',
                    'config'      => 'sidebar.toc.title',
                    'label'       => '目录标题',
                    'description' => '显示在目录上方的标题，留空时显示「文章目录」。',
                ],
                'sidebar_toc_min_headings' => [
                    'type'        => 'number',
                    'config'      => 'sidebar.toc.min_headings',
                    'label'       => '至少有几个小标题时显示',
                    'description' => '文章中的小标题达到这个数量时，才在侧栏显示目录。',
                    'min'         => 1,
                ],
                'sidebar_latest_enable' => [
                    'type'        => 'toggle',
                    'config'      => 'sidebar.latest.enable',
                    'label'       => '显示最新文章',
                    'description' => '关闭后侧栏不显示最新文章列表。',
                ],
                'sidebar_latest_title' => [
                    'type'        => 'text',
                    'config'      => 'sidebar.latest.title',
                    'label'       => '最新文章标题',
                    'description' => '显示在最新文章列表上方的标题，留空时显示「最新文章」。',
                ],
                'sidebar_latest_count' => [
                    'type'        => 'number',
                    'config'      => 'sidebar.latest.count',
                    'label'       => '最新文章数量',
                    'description' => '最多显示几篇文章。',
                    'min'         => 1,
                ],
                'sidebar_comments_enable' => [
                    'type'        => 'toggle',
                    'config'      => 'sidebar.comments.enable',
                    'label'       => '显示近期评论',
                    'description' => '关闭后侧栏不显示近期评论列表。',
                ],
                'sidebar_comments_title' => [
                    'type'        => 'text',
                    'config'      => 'sidebar.comments.title',
                    'label'       => '近期评论标题',
                    'description' => '显示在近期评论列表上方的标题，留空时显示「近期评论」。',
                ],
                'sidebar_comments_count' => [
                    'type'        => 'number',
                    'config'      => 'sidebar.comments.count',
                    'label'       => '近期评论数量',
                    'description' => '最多显示几条评论。',
                    'min'         => 1,
                ],
                'sidebar_categories_enable' => [
                    'type'        => 'toggle',
                    'config'      => 'sidebar.categories.enable',
                    'label'       => '显示分类',
                    'description' => '关闭后侧栏不显示分类列表。',
                ],
                'sidebar_categories_title' => [
                    'type'        => 'text',
                    'config'      => 'sidebar.categories.title',
                    'label'       => '分类标题',
                    'description' => '显示在分类列表上方的标题，留空时显示「分类」。',
                ],
                'sidebar_categories_count' => [
                    'type'        => 'number',
                    'config'      => 'sidebar.categories.count',
                    'label'       => '分类数量',
                    'description' => '最多显示几个分类，子分类会跟随父分类一起显示。',
                    'min'         => 1,
                ],
                'sidebar_tags_enable' => [
                    'type'        => 'toggle',
                    'config'      => 'sidebar.tags.enable',
                    'label'       => '显示标签',
                    'description' => '关闭后侧栏不显示标签列表。',
                ],
                'sidebar_tags_title' => [
                    'type'        => 'text',
                    'config'      => 'sidebar.tags.title',
                    'label'       => '标签标题',
                    'description' => '显示在标签列表上方的标题，留空时显示「标签」。',
                ],
                'sidebar_tags_count' => [
                    'type'        => 'number',
                    'config'      => 'sidebar.tags.count',
                    'label'       => '标签数量',
                    'description' => '最多显示几个标签。',
                    'min'         => 1,
                ],
            ],
        ],
        'footer' => [
            'title'  => '页脚',
            'fields' => [
                'footer_powered_by' => [
                    'type'        => 'toggle',
                    'config'      => 'footer.powered_by',
                    'label'       => '显示技术支持信息',
                    'description' => '在页脚显示 Typecho 和主题名称。',
                ],
                'footer_stats' => [
                    'type'        => 'toggle',
                    'config'      => 'footer.stats',
                    'label'       => '显示站点统计',
                    'description' => '在页脚显示访问量等统计信息。',
                ],
                'footer_since' => [
                    'type'        => 'datetime_local',
                    'config'      => 'footer.since',
                    'label'       => '建站时间',
                    'description' => '页脚「本站已流畅运行」从什么时候开始计算，也用作版权信息的起始年份。留空时使用网站搭建的时间。',
                ],
                'footer_copyright' => [
                    'type'        => 'text',
                    'config'      => 'footer.copyright',
                    'label'       => '版权信息',
                    'description' => '显示在页脚最下方。可用 {year} 显示年份，用 {site} 显示站点名称链接；留空则显示默认版权信息。',
                ],
                'footer_links' => [
                    'type'        => 'links',
                    'config'      => 'footer.links',
                    'label'       => '更多链接',
                    'description' => '显示在「RSS | Sitemap」后面的链接，可添加多个、调整顺序或删除；RSS 和 Sitemap 的链接可在「功能设置」的「永久链接」中修改。',
                ],
            ],
        ],
        'custom_html' => [
            'title'  => '自定义 HTML',
            'fields' => [
                'custom_html_head' => [
                    'type'        => 'textarea',
                    'config'      => 'custom_html.head',
                    'label'       => '头部 HTML',
                    'description' => '放在页面头部，填写 HTML 代码。',
                    'rows'        => 5,
                ],
                'custom_html_footer' => [
                    'type'        => 'textarea',
                    'config'      => 'custom_html.footer',
                    'label'       => '页脚 HTML',
                    'description' => '放在页脚最下方，填写 HTML 代码。',
                    'rows'        => 5,
                ],
                'custom_html_footer_links' => [
                    'type'        => 'textarea',
                    'config'      => 'custom_html.footer_links',
                    'label'       => '页脚链接下方 HTML',
                    'description' => '放在页脚「RSS | Sitemap」链接的下方，填写 HTML 代码。',
                    'rows'        => 5,
                ],
            ],
        ],
        'about' => [
            'title'  => '关于',
            'type'   => 'about',
            'fields' => [],
        ],
    ];

    return $schema;
}

/**
 * 展平后的字段定义（键为表单 name）
 *
 * @return array<string, array<string, mixed>>
 */
function begonia_theme_config_fields()
{
    static $fields = null;
    if ($fields !== null) {
        return $fields;
    }

    $fields = [];
    foreach (begonia_theme_config_schema() as $group) {
        foreach ($group['fields'] as $key => $field) {
            $fields[$key] = $field;
        }
    }
    return $fields;
}
