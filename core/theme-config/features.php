<?php
/**
 * 功能设置分组、字段定义与存取
 *
 * 永久链接分组管理动态（说说）详情链接样式（配置路径 moments.link_pattern）
 * 以及 RSS / Sitemap / Sitemap.txt / Robots.txt 链接（permalink.*），
 * 写入 theme:begonia；文章 / 页面 / 分类等永久链接沿用 Typecho 原生设置。
 * Sitemap 分组管理权重、拆分多个 Sitemap、Sitemap.txt 开关（配置路径 sitemap.*）；
 * Robots.txt 分组管理预设 / 自定义内容（配置路径 robots.*）。
 * 头像分组管理评论头像服务地址、默认头像与附加参数
 * （配置路径 avatar.*），默认使用国内可访问的 WeAvatar。评论分组管理
 * 设备信息与 IP 属地开关、属地查询服务预设、QQ 邮箱头像开关与各角色
 * 评论者标签（配置路径 comments.*）。搜索分组管理搜索页指定与每页结果数
 * （配置路径 search.*）。
 * 面向用户的 label / description 只写作用与填写格式，不写实现细节。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 「搜索」分组的搜索页面候选项（cid => 显示标题）
 *
 * 仅列出已发布且模板为「搜索页」的独立页面；0 表示自动选择。
 *
 * @return array<string, string>
 */
function begonia_feature_search_page_options()
{
    $options = ['0' => '自动选择（默认）'];
    if (!function_exists('begonia_query_search_page_candidates')) {
        return $options;
    }
    $rows = begonia_query_search_page_candidates();
    $titles = [];
    foreach ($rows as $row) {
        $cid = (int)($row['cid'] ?? 0);
        if ($cid <= 0) {
            continue;
        }
        $title = trim((string)($row['title'] ?? ''));
        if ($title === '') {
            $title = '未命名页面';
        }
        $titles[$cid] = $title;
    }
    $counts = array_count_values($titles);
    $seen = [];
    foreach ($titles as $cid => $title) {
        if (isset($counts[$title]) && $counts[$title] > 1) {
            $seen[$title] = isset($seen[$title]) ? $seen[$title] + 1 : 1;
            $title .= '（' . $seen[$title] . '）';
        }
        $options[(string)$cid] = $title;
    }
    return $options;
}

/**
 * 功能设置页分组与字段定义
 *
 * @return array<string, array{title: string, fields: array<string, array<string, mixed>>}>
 */
function begonia_feature_config_schema()
{
    return [
        'permalink' => [
            'title'  => '永久链接',
            'fields' => [
                'moments_link_pattern' => [
                    'type'        => 'moment_link',
                    'label'       => '说说详情链接',
                    'description' => '选择说说详情页的链接样式，也可以自己填写。可用 {cid} 说说编号、{datetime} 说说发布时间（如 2026-12-20-14-30；同一分钟有多条时依次加 -1、-2）；链接以 / 开头。',
                    'presets'     => begonia_moment_link_presets(),
                    'mode_name'   => 'moments_link_mode',
                    'custom_name' => 'moments_link_custom',
                    'placeholder' => '例如 /shuoshuo/{cid}.html',
                    'config'      => 'moments.link_pattern',
                ],
                'rss_url' => [
                    'type'        => 'link_picker',
                    'label'       => 'RSS 链接',
                    'description' => '页脚中「RSS」链接打开的页面，默认即可；也可以选择自定义后填写其他链接。',
                    'presets'     => begonia_rss_link_presets(),
                    'mode_name'   => 'rss_url_mode',
                    'custom_name' => 'rss_url_custom',
                    'placeholder' => '例如 /feed/',
                    'config'      => 'permalink.rss_url',
                ],
                'sitemap_url' => [
                    'type'        => 'link_picker',
                    'label'       => 'Sitemap 链接',
                    'description' => 'Sitemap 文件的链接，同时显示在页脚；以 / 开头，默认即可，也可以选择自定义后填写其他链接。',
                    'presets'     => begonia_sitemap_link_presets(),
                    'mode_name'   => 'sitemap_url_mode',
                    'custom_name' => 'sitemap_url_custom',
                    'placeholder' => '例如 /sitemap.xml',
                    'config'      => 'permalink.sitemap_url',
                ],
                'sitemap_txt_url' => [
                    'type'        => 'link_picker',
                    'label'       => 'Sitemap.txt 链接',
                    'description' => 'Sitemap.txt 文件的链接；以 / 开头，默认即可，也可以选择自定义后填写其他链接。',
                    'presets'     => begonia_sitemap_txt_link_presets(),
                    'mode_name'   => 'sitemap_txt_url_mode',
                    'custom_name' => 'sitemap_txt_url_custom',
                    'placeholder' => '例如 /sitemap.txt',
                    'config'      => 'permalink.sitemap_txt_url',
                ],
                'robots_url' => [
                    'type'        => 'link_picker',
                    'label'       => 'Robots.txt 链接',
                    'description' => 'Robots.txt 文件的链接；以 / 开头，默认即可，也可以选择自定义后填写其他链接。',
                    'presets'     => begonia_robots_link_presets(),
                    'mode_name'   => 'robots_url_mode',
                    'custom_name' => 'robots_url_custom',
                    'placeholder' => '例如 /robots.txt',
                    'config'      => 'permalink.robots_url',
                ],
            ],
        ],
        'sitemap' => [
            'title'  => 'Sitemap',
            'fields' => [
                'sitemap_paginate' => [
                    'type'        => 'toggle',
                    'label'       => '拆分多个 Sitemap',
                    'description' => '开启后会把链接分散到多个 Sitemap 文件，适合链接较多的网站；关闭时所有链接都在一个文件里。',
                    'config'      => 'sitemap.paginate',
                ],
                'sitemap_page_size' => [
                    'type'        => 'number',
                    'label'       => '每个 Sitemap 的链接数量',
                    'description' => '拆分多个 Sitemap 时，每个文件最多包含多少个链接，默认 1000。',
                    'min'         => 1,
                    'max'         => 50000,
                    'step'        => 1,
                    'config'      => 'sitemap.page_size',
                ],
                'sitemap_txt_enable' => [
                    'type'        => 'toggle',
                    'label'       => '生成 Sitemap.txt',
                    'description' => '开启后可以通过 Sitemap.txt 链接访问，每行一个链接，权重高的排在前面。',
                    'config'      => 'sitemap.txt_enable',
                ],
                'sitemap_weight_home' => [
                    'type'        => 'priority',
                    'label'       => '首页权重',
                    'description' => '0 到 1 之间，数字越大越重要；默认 1.0。',
                    'min'         => 0,
                    'max'         => 1,
                    'step'        => 0.1,
                    'config'      => 'sitemap.weights.home',
                ],
                'sitemap_weight_posts' => [
                    'type'        => 'priority',
                    'label'       => '文章权重',
                    'description' => '0 到 1 之间，数字越大越重要；默认 0.8。',
                    'min'         => 0,
                    'max'         => 1,
                    'step'        => 0.1,
                    'config'      => 'sitemap.weights.posts',
                ],
                'sitemap_weight_pages' => [
                    'type'        => 'priority',
                    'label'       => '独立页面权重',
                    'description' => '0 到 1 之间，数字越大越重要；默认 0.6。',
                    'min'         => 0,
                    'max'         => 1,
                    'step'        => 0.1,
                    'config'      => 'sitemap.weights.pages',
                ],
                'sitemap_weight_categories' => [
                    'type'        => 'priority',
                    'label'       => '分类权重',
                    'description' => '0 到 1 之间，数字越大越重要；默认 0.5。',
                    'min'         => 0,
                    'max'         => 1,
                    'step'        => 0.1,
                    'config'      => 'sitemap.weights.categories',
                ],
                'sitemap_weight_tags' => [
                    'type'        => 'priority',
                    'label'       => '标签权重',
                    'description' => '0 到 1 之间，数字越大越重要；默认 0.4。',
                    'min'         => 0,
                    'max'         => 1,
                    'step'        => 0.1,
                    'config'      => 'sitemap.weights.tags',
                ],
                'sitemap_weight_moments' => [
                    'type'        => 'priority',
                    'label'       => '动态权重',
                    'description' => '0 到 1 之间，数字越大越重要；默认 0.5。',
                    'min'         => 0,
                    'max'         => 1,
                    'step'        => 0.1,
                    'config'      => 'sitemap.weights.moments',
                ],
            ],
        ],
        'robots' => [
            'title'  => 'Robots.txt',
            'fields' => [
                'robots_mode' => [
                    'type'        => 'robots',
                    'label'       => 'Robots.txt 内容',
                    'description' => '选择预设会自动生成规则，也可以选择自定义自行编写；自定义内容中可用 {sitemap} 自动填入 Sitemap 链接。',
                    'presets'     => begonia_robots_presets(),
                    'mode_name'   => 'robots_mode',
                    'custom_name' => 'robots_custom',
                    'rows'        => 10,
                ],
            ],
        ],
        'search' => [
            'title'  => '搜索',
            'fields' => [
                'search_page' => [
                    'type'        => 'page_select',
                    'label'       => '搜索页面',
                    'description' => '选择用作搜索页的独立页面，搜索页会显示该页面的标题和描述。可选页面是创建页面时把「自定义模板」设为「搜索页」的页面；有多个时以这里选择的为准，选择「自动选择」时会使用最早创建的一个；没有可用页面时会自动使用默认搜索页。',
                    'options'     => begonia_feature_search_page_options(),
                    'config'      => 'search.page_cid',
                ],
                'search_page_size' => [
                    'type'        => 'number',
                    'label'       => '每页结果数量',
                    'description' => '搜索页每页显示多少条结果，填写 1 到 50 之间的整数，默认 10。',
                    'min'         => 1,
                    'max'         => 50,
                    'step'        => 1,
                    'config'      => 'search.page_size',
                ],
            ],
        ],
        'avatar' => [
            'title'  => '头像',
            'fields' => [
                'avatar_base' => [
                    'type'        => 'text',
                    'label'       => '头像服务地址',
                    'description' => '评论头像从哪个网站加载，默认使用 WeAvatar，一般不用修改。',
                    'placeholder' => 'https://weavatar.com/avatar/',
                    'config'      => 'avatar.base_url',
                ],
                'avatar_default' => [
                    'type'        => 'text',
                    'label'       => '默认头像',
                    'description' => '访客没有设置头像时显示的图案，默认 monsterid（小怪物）。可填写常用名称，或一张图片的网址。',
                    'placeholder' => 'monsterid',
                    'suggestions' => [
                        'monsterid' => '小怪物（默认）',
                        'identicon' => '几何图案',
                        'mp'        => '人物剪影',
                        'wavatar'   => '卡通人脸',
                        'retro'     => '像素人脸',
                        'robohash'  => '机器人',
                        'color'     => '纯色图案',
                        'blank'     => '透明',
                    ],
                    'config'      => 'avatar.default',
                ],
                'avatar_params' => [
                    'type'        => 'text',
                    'label'       => '附加参数',
                    'description' => '额外追加在头像地址后面的内容，一般留空。例如填 f=y 会始终显示默认头像；填写多项时用 & 连接。',
                    'placeholder' => '例如 f=y',
                    'config'      => 'avatar.params',
                ],
            ],
        ],
        'comments' => [
            'title'  => '评论',
            'fields' => [
                'comment_show_device' => [
                    'type'        => 'toggle',
                    'label'       => '显示设备信息',
                    'description' => '在评论下方显示评论者使用的操作系统和浏览器。',
                    'config'      => 'comments.show_device',
                ],
                'comment_record_location' => [
                    'type'        => 'toggle',
                    'label'       => '记录 IP 属地',
                    'description' => '记录评论者所在的地区，方便在后台查看。关闭后不再查询和保存。',
                    'config'      => 'comments.record_location',
                ],
                'comment_show_location' => [
                    'type'        => 'toggle',
                    'label'       => '显示 IP 属地',
                    'description' => '在评论下方显示评论者所在的大致地区，国内显示到省份，国外显示到国家。需要开启「记录 IP 属地」。',
                    'config'      => 'comments.show_location',
                ],
                'comment_ip_api' => [
                    'type'        => 'choice',
                    'label'       => '属地查询服务',
                    'description' => '查询评论者所在地区时使用的服务，默认即可；首选没有结果时会自动换用另一个。',
                    'options'     => [
                        'ip258' => '默认服务（ip258）',
                        'ip9'   => '备用服务（ip9）',
                    ],
                    'config'      => 'comments.ip_api',
                ],
                'comment_qq_avatar' => [
                    'type'        => 'toggle',
                    'label'       => 'QQ 邮箱头像',
                    'description' => '开启后，评论者填写数字 QQ 邮箱（如 123456@qq.com）时，会自动显示对应 QQ 号的头像，不再使用头像服务。',
                    'config'      => 'comments.qq_avatar',
                ],
                'comment_roles' => [
                    'type'        => 'role_labels',
                    'label'       => '评论者标签',
                    'description' => '填写显示在评论者昵称后面的标签，留空则不显示；每个标签最多 12 个字。',
                    'roles'       => begonia_comment_roles(),
                    'config'      => 'comments.roles',
                ],
            ],
        ],
    ];
}

/**
 * 保存在 theme:begonia 选项中的功能设置字段（供 store.php 覆写与保存）
 *
 * @return array<string, array<string, mixed>>
 */
function begonia_feature_config_option_fields()
{
    return [
        'moments_link_pattern' => [
            'type'   => 'text',
            'config' => 'moments.link_pattern',
        ],
        'rss_url' => [
            'type'   => 'text',
            'config' => 'permalink.rss_url',
        ],
        'sitemap_url' => [
            'type'   => 'text',
            'config' => 'permalink.sitemap_url',
        ],
        'sitemap_txt_url' => [
            'type'   => 'text',
            'config' => 'permalink.sitemap_txt_url',
        ],
        'robots_url' => [
            'type'   => 'text',
            'config' => 'permalink.robots_url',
        ],
        'sitemap_paginate' => [
            'type'   => 'toggle',
            'config' => 'sitemap.paginate',
        ],
        'sitemap_page_size' => [
            'type'   => 'number',
            'min'    => 1,
            'max'    => 50000,
            'config' => 'sitemap.page_size',
        ],
        'sitemap_txt_enable' => [
            'type'   => 'toggle',
            'config' => 'sitemap.txt_enable',
        ],
        'sitemap_weight_home' => [
            'type'   => 'priority',
            'config' => 'sitemap.weights.home',
        ],
        'sitemap_weight_posts' => [
            'type'   => 'priority',
            'config' => 'sitemap.weights.posts',
        ],
        'sitemap_weight_pages' => [
            'type'   => 'priority',
            'config' => 'sitemap.weights.pages',
        ],
        'sitemap_weight_categories' => [
            'type'   => 'priority',
            'config' => 'sitemap.weights.categories',
        ],
        'sitemap_weight_tags' => [
            'type'   => 'priority',
            'config' => 'sitemap.weights.tags',
        ],
        'sitemap_weight_moments' => [
            'type'   => 'priority',
            'config' => 'sitemap.weights.moments',
        ],
        'robots_mode' => [
            'type'   => 'text',
            'config' => 'robots.mode',
        ],
        'robots_custom' => [
            'type'   => 'text',
            'config' => 'robots.custom',
        ],
        'search_page' => [
            'type'   => 'page_select',
            'config' => 'search.page_cid',
        ],
        'search_page_size' => [
            'type'   => 'number',
            'min'    => 1,
            'max'    => 50,
            'config' => 'search.page_size',
        ],
        'avatar_base' => [
            'type'   => 'text',
            'config' => 'avatar.base_url',
        ],
        'avatar_default' => [
            'type'   => 'text',
            'config' => 'avatar.default',
        ],
        'avatar_params' => [
            'type'   => 'text',
            'config' => 'avatar.params',
        ],
        'comment_show_device' => [
            'type'   => 'toggle',
            'config' => 'comments.show_device',
        ],
        'comment_record_location' => [
            'type'   => 'toggle',
            'config' => 'comments.record_location',
        ],
        'comment_show_location' => [
            'type'   => 'toggle',
            'config' => 'comments.show_location',
        ],
        'comment_ip_api' => [
            'type'   => 'choice',
            'config' => 'comments.ip_api',
        ],
        'comment_qq_avatar' => [
            'type'   => 'toggle',
            'config' => 'comments.qq_avatar',
        ],
        'comment_roles' => [
            'type'   => 'role_labels',
            'config' => 'comments.roles',
        ],
    ];
}

/**
 * 功能设置页当前值（用于表单回显）
 *
 * @return array<string, mixed>
 */
function begonia_feature_config_values()
{
    return [
        'moments_link_pattern' => begonia_moment_link_pattern(),
        'rss_url'              => begonia_rss_link_pattern(),
        'sitemap_url'          => begonia_sitemap_link_pattern(),
        'sitemap_txt_url'      => begonia_sitemap_txt_link_pattern(),
        'robots_url'           => begonia_robots_link_pattern(),
        'sitemap_paginate'     => begonia_sitemap_paginate_enabled() ? '1' : '0',
        'sitemap_page_size'    => (string)begonia_sitemap_page_size(),
        'sitemap_txt_enable'   => begonia_sitemap_txt_enabled() ? '1' : '0',
        'sitemap_weight_home'       => number_format(begonia_sitemap_weight('home'), 1, '.', ''),
        'sitemap_weight_posts'      => number_format(begonia_sitemap_weight('posts'), 1, '.', ''),
        'sitemap_weight_pages'      => number_format(begonia_sitemap_weight('pages'), 1, '.', ''),
        'sitemap_weight_categories' => number_format(begonia_sitemap_weight('categories'), 1, '.', ''),
        'sitemap_weight_tags'       => number_format(begonia_sitemap_weight('tags'), 1, '.', ''),
        'sitemap_weight_moments'    => number_format(begonia_sitemap_weight('moments'), 1, '.', ''),
        'robots_mode'          => begonia_robots_mode(),
        'robots_custom'        => begonia_robots_custom(),
        'search_page'          => (string)max(0, (int)begonia_config('search.page_cid', 0)),
        'search_page_size'     => (string)begonia_search_page_size(),
        'avatar_base'          => begonia_avatar_base_url(),
        'avatar_default'       => begonia_avatar_default_value(),
        'avatar_params'        => begonia_avatar_params(),
        'comment_show_device'     => begonia_comment_show_device() ? '1' : '0',
        'comment_record_location' => begonia_comment_record_location() ? '1' : '0',
        'comment_show_location'   => begonia_comment_show_location() ? '1' : '0',
        'comment_ip_api'          => begonia_comment_ip_api(),
        'comment_qq_avatar'       => begonia_avatar_qq_enabled() ? '1' : '0',
        'comment_roles'           => begonia_comment_role_labels(),
    ];
}

/**
 * 从请求读取功能设置（预设选项 / 自填输入合并成最终样式）
 *
 * @param \Widget\Request|\Typecho\Request $request
 * @return array<string, mixed>
 */
function begonia_feature_config_read_request($request)
{
    $readLinkPicker = function ($modeKey, $customKey) use ($request) {
        $mode = $request->get($modeKey, '');
        $mode = is_string($mode) ? trim($mode) : '';
        if ($mode === 'custom') {
            $custom = $request->get($customKey, '');
            return is_string($custom) ? trim($custom) : '';
        }
        return $mode;
    };

    $pattern = $readLinkPicker('moments_link_mode', 'moments_link_custom');
    $rssUrl = $readLinkPicker('rss_url_mode', 'rss_url_custom');
    $sitemapUrl = $readLinkPicker('sitemap_url_mode', 'sitemap_url_custom');
    $sitemapTxtUrl = $readLinkPicker('sitemap_txt_url_mode', 'sitemap_txt_url_custom');
    $robotsUrl = $readLinkPicker('robots_url_mode', 'robots_url_custom');

    $readText = function ($key) use ($request) {
        $value = $request->get($key, '');
        return is_string($value) ? trim($value) : '';
    };

    $readToggle = function ($key) use ($request) {
        $raw = $request->get($key, '0');
        return in_array($raw, ['1', 1, true, 'true', 'on'], true) ? '1' : '0';
    };

    $qqAvatar = $readToggle('comment_qq_avatar');
    $ipApi = $readText('comment_ip_api');

    $sitemapPaginate = $readToggle('sitemap_paginate');
    $sitemapTxtEnable = $readToggle('sitemap_txt_enable');
    $sitemapPageSize = $readText('sitemap_page_size');
    $sitemapWeights = [];
    foreach (array_keys(begonia_sitemap_weight_defaults()) as $weightType) {
        $sitemapWeights[$weightType] = $readText('sitemap_weight_' . $weightType);
    }

    $robotsMode = $readText('robots_mode');
    $robotsCustomRaw = $request->get('robots_custom', '');
    $robotsCustom = is_string($robotsCustomRaw)
        ? trim(str_replace(["\r\n", "\r"], "\n", $robotsCustomRaw))
        : '';

    $rolesRaw = $request->get('comment_roles', []);
    if (!is_array($rolesRaw)) {
        $rolesRaw = [];
    }
    $roles = [];
    foreach (array_keys(begonia_comment_roles()) as $role) {
        $label = isset($rolesRaw[$role]) && is_scalar($rolesRaw[$role]) ? (string)$rolesRaw[$role] : '';
        $roles[$role] = trim($label);
    }

    $searchPage = $readText('search_page');
    if ($searchPage === '') {
        $searchPage = '0';
    }
    $searchPageSize = $readText('search_page_size');

    $result = [
        'moments_link_pattern'    => $pattern,
        'rss_url'                 => $rssUrl,
        'sitemap_url'             => $sitemapUrl,
        'sitemap_txt_url'         => $sitemapTxtUrl,
        'robots_url'              => $robotsUrl,
        'sitemap_paginate'        => $sitemapPaginate,
        'sitemap_page_size'       => $sitemapPageSize,
        'sitemap_txt_enable'      => $sitemapTxtEnable,
        'robots_mode'             => $robotsMode,
        'robots_custom'           => $robotsCustom,
        'search_page'             => $searchPage,
        'search_page_size'        => $searchPageSize,
        'avatar_base'             => $readText('avatar_base'),
        'avatar_default'          => $readText('avatar_default'),
        'avatar_params'           => $readText('avatar_params'),
        'comment_show_device'     => $readToggle('comment_show_device'),
        'comment_record_location' => $readToggle('comment_record_location'),
        'comment_show_location'   => $readToggle('comment_show_location'),
        'comment_ip_api'          => $ipApi,
        'comment_qq_avatar'       => $qqAvatar,
        'comment_roles'           => $roles,
    ];
    foreach ($sitemapWeights as $weightType => $weightValue) {
        $result['sitemap_weight_' . $weightType] = $weightValue;
    }
    return $result;
}

/**
 * 校验并保存功能设置
 *
 * 返回 ['ok' => bool, 'errors' => string[], 'values' => array]；
 * 失败时不保存，$values 为提交的原值便于表单回显。
 *
 * @param \Widget\Request|\Typecho\Request $request
 * @return array{ok: bool, errors: array<int, string>, values: array<string, mixed>}
 */
function begonia_feature_config_save_request($request)
{
    $values = begonia_feature_config_read_request($request);
    $errors = [];

    $linkError = begonia_moment_link_validate($values['moments_link_pattern']);
    if ($linkError !== '') {
        $errors[] = '说说详情链接：' . $linkError;
    }
    $rssError = begonia_link_url_validate($values['rss_url']);
    if ($rssError !== '') {
        $errors[] = 'RSS 链接：' . $rssError;
    }
    $sitemapError = begonia_local_path_validate($values['sitemap_url']);
    if ($sitemapError !== '') {
        $errors[] = 'Sitemap 链接：' . $sitemapError;
    }
    $sitemapTxtError = begonia_local_path_validate($values['sitemap_txt_url']);
    if ($sitemapTxtError !== '') {
        $errors[] = 'Sitemap.txt 链接：' . $sitemapTxtError;
    }
    $robotsUrlError = begonia_local_path_validate($values['robots_url']);
    if ($robotsUrlError !== '') {
        $errors[] = 'Robots.txt 链接：' . $robotsUrlError;
    }
    if ($sitemapError === '' && $sitemapTxtError === '' && $robotsUrlError === '') {
        $sitemapPath = begonia_local_path_canonical($values['sitemap_url']);
        $sitemapTxtPath = begonia_local_path_canonical($values['sitemap_txt_url']);
        $robotsPath = begonia_local_path_canonical($values['robots_url']);
        if ($sitemapPath === $sitemapTxtPath) {
            $errors[] = 'Sitemap.txt 链接不能与 Sitemap 链接相同。';
        }
        if ($sitemapPath === $robotsPath) {
            $errors[] = 'Robots.txt 链接不能与 Sitemap 链接相同。';
        }
        if ($sitemapTxtPath === $robotsPath) {
            $errors[] = 'Robots.txt 链接不能与 Sitemap.txt 链接相同。';
        }
    }

    $pageSizeRaw = trim((string)$values['sitemap_page_size']);
    if (!preg_match('/^\d+$/', $pageSizeRaw) || (int)$pageSizeRaw < 1 || (int)$pageSizeRaw > 50000) {
        $errors[] = '每个 Sitemap 的链接数量：请填写 1 到 50000 之间的整数。';
    } else {
        $values['sitemap_page_size'] = (string)(int)$pageSizeRaw;
    }

    $weightLabels = [
        'home'       => '首页权重',
        'posts'      => '文章权重',
        'pages'      => '独立页面权重',
        'categories' => '分类权重',
        'tags'       => '标签权重',
        'moments'    => '动态权重',
    ];
    foreach ($weightLabels as $weightType => $weightLabel) {
        $key = 'sitemap_weight_' . $weightType;
        $weightRaw = isset($values[$key]) ? trim((string)$values[$key]) : '';
        $weightNum = str_replace(',', '.', $weightRaw);
        if ($weightRaw === '' || !is_numeric($weightNum) || (float)$weightNum < 0 || (float)$weightNum > 1) {
            $errors[] = $weightLabel . '：请填写 0 到 1 之间的数字。';
        } else {
            $values[$key] = number_format(round((float)$weightNum, 1), 1, '.', '');
        }
    }

    $robotsPresets = begonia_robots_presets();
    if ($values['robots_mode'] !== 'custom' && !isset($robotsPresets[$values['robots_mode']])) {
        $errors[] = 'Robots.txt 内容：请选择一个可用的选项。';
    } elseif ($values['robots_mode'] === 'custom') {
        $robotsContent = (string)$values['robots_custom'];
        if ($robotsContent === '') {
            $errors[] = 'Robots.txt 内容：请填写内容。';
        } elseif (mb_strlen($robotsContent, 'UTF-8') > 10000) {
            $errors[] = 'Robots.txt 内容：内容太长了。';
        } elseif (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $robotsContent)) {
            $errors[] = 'Robots.txt 内容：包含无法识别的字符。';
        }
    }

    $searchPageRaw = trim((string)$values['search_page']);
    if ($searchPageRaw === '') {
        $searchPageRaw = '0';
    }
    $searchPageOptions = begonia_feature_search_page_options();
    if (!ctype_digit($searchPageRaw) || !isset($searchPageOptions[(string)(int)$searchPageRaw])) {
        $errors[] = '搜索页面：请选择一个可用的搜索页面。';
    } else {
        $values['search_page'] = (string)(int)$searchPageRaw;
    }
    $searchPageSizeRaw = trim((string)$values['search_page_size']);
    if (!preg_match('/^\d+$/', $searchPageSizeRaw) || (int)$searchPageSizeRaw < 1 || (int)$searchPageSizeRaw > 50) {
        $errors[] = '每页结果数量：请填写 1 到 50 之间的整数。';
    } else {
        $values['search_page_size'] = (string)(int)$searchPageSizeRaw;
    }

    $baseError = begonia_avatar_validate_base($values['avatar_base']);
    if ($baseError !== '') {
        $errors[] = '头像服务地址：' . $baseError;
    }
    $defaultError = begonia_avatar_validate_default($values['avatar_default']);
    if ($defaultError !== '') {
        $errors[] = '默认头像：' . $defaultError;
    }
    $paramsError = begonia_avatar_validate_params($values['avatar_params']);
    if ($paramsError !== '') {
        $errors[] = '附加参数：' . $paramsError;
    }
    $ipApiOptions = begonia_comment_ip_api_presets();
    if (!isset($ipApiOptions[$values['comment_ip_api']])) {
        $errors[] = '属地查询服务：请选择一个可用的服务。';
    }
    foreach (begonia_comment_roles() as $role => $meta) {
        $label = isset($values['comment_roles'][$role]) ? (string)$values['comment_roles'][$role] : '';
        if (preg_match('/[\x00-\x1F\x7F]/', $label)) {
            $errors[] = $meta['name'] . '标签格式不正确。';
        } elseif (mb_strlen($label, 'UTF-8') > 12) {
            $errors[] = $meta['name'] . '标签最多 12 个字。';
        }
    }

    if ($errors) {
        return [
            'ok'     => false,
            'errors' => $errors,
            'values' => $values,
        ];
    }

    $values['sitemap_url'] = begonia_local_path_canonical($values['sitemap_url']);
    $values['sitemap_txt_url'] = begonia_local_path_canonical($values['sitemap_txt_url']);
    $values['robots_url'] = begonia_local_path_canonical($values['robots_url']);
    $values['avatar_base'] = begonia_avatar_normalize_base($values['avatar_base']);
    $values['avatar_default'] = begonia_avatar_normalize_default($values['avatar_default']);
    $values['avatar_params'] = begonia_avatar_normalize_params($values['avatar_params']);
    $values['comment_qq_avatar'] = $values['comment_qq_avatar'] === '1' ? '1' : '0';

    try {
        begonia_theme_config_save([
            'moments_link_pattern'    => $values['moments_link_pattern'],
            'rss_url'                 => $values['rss_url'],
            'sitemap_url'             => $values['sitemap_url'],
            'sitemap_txt_url'         => $values['sitemap_txt_url'],
            'robots_url'              => $values['robots_url'],
            'sitemap_paginate'        => $values['sitemap_paginate'],
            'sitemap_page_size'       => $values['sitemap_page_size'],
            'sitemap_txt_enable'      => $values['sitemap_txt_enable'],
            'sitemap_weight_home'     => $values['sitemap_weight_home'],
            'sitemap_weight_posts'    => $values['sitemap_weight_posts'],
            'sitemap_weight_pages'    => $values['sitemap_weight_pages'],
            'sitemap_weight_categories' => $values['sitemap_weight_categories'],
            'sitemap_weight_tags'     => $values['sitemap_weight_tags'],
            'sitemap_weight_moments'  => $values['sitemap_weight_moments'],
            'robots_mode'             => $values['robots_mode'],
            'robots_custom'           => $values['robots_custom'],
            'search_page'             => $values['search_page'],
            'search_page_size'        => $values['search_page_size'],
            'avatar_base'             => $values['avatar_base'],
            'avatar_default'          => $values['avatar_default'],
            'avatar_params'           => $values['avatar_params'],
            'comment_show_device'     => $values['comment_show_device'],
            'comment_record_location' => $values['comment_record_location'],
            'comment_show_location'   => $values['comment_show_location'],
            'comment_ip_api'          => $values['comment_ip_api'],
            'comment_qq_avatar'       => $values['comment_qq_avatar'],
            'comment_roles'           => $values['comment_roles'],
        ]);
    } catch (\Throwable $e) {
        return [
            'ok'     => false,
            'errors' => ['保存失败，请稍后再试。'],
            'values' => $values,
        ];
    }

    return ['ok' => true, 'errors' => [], 'values' => $values];
}
