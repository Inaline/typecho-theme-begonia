<?php
/**
 * Begonia 阶段一固定配置（占位）
 *
 * 结构镜像 Hugo 主题的 hugo.yaml。阶段一所有可修改文本 / 站点配置都在这里，
 * 模板通过 begonia_config() 读取；阶段二改为由 Typecho themeConfig 生成同构数组。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

// 站点标题 / 简介 / 关键词：读取 Typecho 后台「设置 → 基本设置」
$siteTitle = begonia_option('title', '');
if ($siteTitle === '') {
    $siteTitle = 'Typecho';
}
$siteDescription = begonia_option('description', '');
$siteKeywords = begonia_option('keywords', '');
$siteUrl = begonia_option('siteUrl', 'https://inaline.net/');
$siteUrl = $siteUrl !== '' ? rtrim($siteUrl, '/') . '/' : 'https://inaline.net/';

$config = [
    'site' => [
        'title'       => $siteTitle,
        'description' => $siteDescription,
        'keywords'    => $siteKeywords,
        'author'      => 'Inaline',
        'lang'        => 'zh-cn',
        'locale'      => 'zh_CN',
        'timezone'    => 'Asia/Shanghai',
        'base_url'    => $siteUrl,
        'favicon'     => 'https://inaline.net/images/favicon.12e03f169ce022a2d5a3b524cc16cd8228743436141b71e41b45faaad2d46dda.png',
        'seo'         => [
            'mirror_of' => '',
        ],
    ],

    'header' => [
        'logo_type'  => 'text',
        'logo_text'  => $siteTitle,
        'logo_image' => '',
    ],

    'article_meta' => [
        'license' => [
            'name' => 'CC BY-NC-SA 4.0',
            'url'  => 'https://creativecommons.org/licenses/by-nc-sa/4.0/deed.zh',
        ],
    ],

    // 评论头像（后台「功能设置 → 头像」覆写）：默认使用国内可访问的 WeAvatar
    'avatar' => [
        'base_url' => 'https://weavatar.com/avatar/',
        'default'  => 'monsterid',
        'params'   => '',
    ],

    // 评论（后台「功能设置 → 评论」覆写）：设备信息 / IP 属地、QQ 邮箱头像与各角色评论者标签
    'comments' => [
        'qq_avatar'       => true,
        'show_device'     => true,
        'record_location' => true,
        'show_location'   => true,
        'ip_api'          => 'ip258',
        'roles'           => [
            'author'        => '博主',
            'administrator' => '管理员',
            'editor'        => '编辑',
            'contributor'   => '贡献者',
            'subscriber'    => '关注者',
            'visitor'       => '',
        ],
    ],

    // 评论区已切换为 Typecho 原生评论；此段保留表情等配置供后续功能参考，不再加载 Waline 脚本
    'waline' => [
        'enable'        => false,
        'server'        => 'https://waline.inaline.net',
        'page_size'     => 10,
        'avatar_prefix' => 'https://weavatar.com/avatar/',
        'avatar_params' => '?d=monsterid',
        'emoji'         => [
            ['preset' => 'qq', 'name' => 'QQ'],
            ['preset' => 'bilibili', 'name' => 'Bilibili'],
            [
                'name'  => '颜文字',
                'type'  => 'text',
                'items' => [
                    '(๑•̀ㅂ•́)و✧',
                    '(*/ω＼*)',
                    '(´▽｀)ʃ♡ƪ',
                    '(￣▽￣)~*',
                    '(╯°□°）╯︵ ┻━┻',
                    '┬─┬ ノ( ゜-゜ノ)',
                    '(・ω・)ノ',
                    '✧(≖ ◡ ≖✿)',
                    '(。・ω・。)',
                    '(๑•́ ₃ •̀๑)',
                    '( ´ ▽ ｀ )ﾉ',
                    '(づ｡◕‿‿◕｡)づ',
                    'ヽ(•‿•)ノ',
                    '(≧∇≦)ﾉ',
                    '(｡•́︿•̀｡)',
                    '(๑•́ ∀ •̀๑)',
                    'ヽ(￣ω￣(￣ω￣〃)ゝ',
                    '(´･ω･｀)',
                    '( ˘ω˘ )',
                    '（￣へ￣）',
                    '(๑¯ω¯๑)',
                    '( •̀ ω •́ )✧',
                    '(´,,•ω•,,)♡',
                    '(＠_＠;)',
                    '(°ー°〃)',
                    '(ー_ー)!!',
                    '( ﾟДﾟ)',
                    '(゜-゜)',
                    '(；ω；)',
                    '(•̀ᴗ•́)و',
                ],
            ],
        ],
    ],

    'hero' => [
        'covers' => [
            'https://inaline.net/images/cover/cover1.jpg',
            'https://inaline.net/images/cover/cover2.jpg',
            'https://inaline.net/images/cover/cover3.jpg',
        ],
        'initial_cover' => 'random',
        'avatar'        => 'https://inaline.net/images/avatar.jpg',
        'hitokoto'      => [
            '我希望成为的幸福，仅仅为此我会在你身边。',
            '愿你的道路漫长，充满奇迹，充满发现。',
            '所有的日子都去吧，在生活中我快乐地向前。',
        ],
    ],

    'moments' => [
        'cover'        => 'https://inaline.net/images/cover/cover1.jpg',
        'bio'          => '此情可待成追忆，只是当时已惘然',
        'link_pattern' => '/moments/{cid}.html',
    ],

    // 主题链接（后台「功能设置 → 永久链接」覆写）
    'permalink' => [
        'rss_url'         => '/feed/',
        'sitemap_url'     => '/sitemap.xml',
        'sitemap_txt_url' => '/sitemap.txt',
        'robots_url'      => '/robots.txt',
    ],

    // Sitemap（后台「功能设置 → Sitemap」覆写）
    'sitemap' => [
        'paginate'   => false,
        'page_size'  => 1000,
        'txt_enable' => true,
        'weights'    => [
            'home'       => 1.0,
            'posts'      => 0.8,
            'pages'      => 0.6,
            'categories' => 0.5,
            'tags'       => 0.4,
            'moments'    => 0.5,
        ],
    ],

    // Robots.txt（后台「功能设置 → Robots.txt」覆写）：预设 default / block，或 custom 自写内容
    'robots' => [
        'mode'   => 'default',
        'custom' => '',
    ],

    'carousel' => [
        'enable'   => true,
        'autoplay' => true,
        'interval' => 6000,
        'items'    => [],
    ],

    'footer' => [
        'filings' => [
            ['text' => '', 'url' => 'https://beian.miit.gov.cn/'],
            ['text' => '', 'url' => ''],
        ],
        'powered_by'      => true,
        'stats'           => true,
        // 建站时间；留空时使用网站搭建时间（最早用户 / 最早发布内容）
        'since'           => '',
        // 页脚「RSS | Sitemap」之后的自定义链接（固定链接由 permalink.rss_url / sitemap_url 生成）
        'links'           => [],
        'copyright_since' => 2026,
        'copyright'       => 'Copyright {year} {site}. All Rights Reserved.',
    ],

    'custom_html' => [
        'head'         => '',
        'footer'       => '',
        'footer_links' => '',
    ],

    'sidebar' => [
        'toc' => [
            'enable'       => true,
            'title'        => '文章目录',
            'min_headings' => 2,
        ],
        'profile' => [
            'enable' => true,
            'avatar' => '',
            'name'   => '',
            'socials' => [
                ['name' => 'github', 'url' => 'https://github.com/inaline'],
                ['name' => 'rss', 'url' => '/index.xml'],
                ['name' => 'email', 'url' => 'mailto:inaline@example.com'],
                ['name' => 'wechat', 'url' => 'https://example.com/wechat'],
                ['name' => 'qq', 'url' => 'https://example.com/qq'],
            ],
        ],
        'latest' => [
            'enable' => true,
            'title'  => '最新文章',
            'count'  => 5,
        ],
        'comments' => [
            'enable' => true,
            'title'  => '近期评论',
            'count'  => 5,
        ],
        'categories' => [
            'enable' => true,
            'title'  => '分类',
            'count'  => 8,
        ],
        'tags' => [
            'enable' => true,
            'title'  => '标签',
            'count'  => 20,
        ],
    ],

    // 与 hugo.yaml menu.main 同构（weight 顺序即数组顺序）
    'menu' => [
        [
            'name'     => '首页',
            'url'      => '/',
            'icon'     => 'fa-solid fa-house',
            'children' => [],
        ],
        [
            'name'     => '动态',
            'url'      => '/moments/',
            'icon'     => 'fa-solid fa-comment-dots',
            'children' => [],
        ],
        [
            'name'     => '友链',
            'url'      => '/links/',
            'icon'     => 'fa-solid fa-link',
            'children' => [],
        ],
        [
            'name'     => '关于',
            'url'      => '/about/',
            'icon'     => 'fa-solid fa-circle-info',
            'children' => [],
        ],
        [
            'name'     => '更多',
            'url'      => '',
            'icon'     => 'fa-solid fa-ellipsis',
            'children' => [
                [
                    'name'     => '归档',
                    'url'      => '/archives/',
                    'icon'     => 'fa-solid fa-box-archive',
                    'children' => [],
                ],
                [
                    'name'     => '标签',
                    'url'      => '/tags/',
                    'icon'     => 'fa-solid fa-tag',
                    'children' => [],
                ],
            ],
        ],
    ],

    // 搜索（后台「功能设置 → 搜索」覆写）：指定搜索独立页（0 = 自动）与搜索页每页结果数
    'search' => [
        'page_cid'  => 0,
        'page_size' => 10,
    ],

    'pagination' => [
        'page_size' => 10,
    ],
];

if (function_exists('begonia_theme_config_overlay')) {
    $config = begonia_theme_config_overlay($config);
}

return $config;
