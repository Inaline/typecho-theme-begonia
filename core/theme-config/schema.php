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
                    'description' => '显示在首页 Hero、文章作者、页脚与结构化数据中。',
                ],
                'site_favicon' => [
                    'type'        => 'text',
                    'config'      => 'site.favicon',
                    'label'       => '站点图标 URL',
                    'description' => '浏览器标签页与分享卡片使用的 favicon 地址。',
                ],
            ],
        ],
        'header' => [
            'title'  => '标题栏',
            'fields' => [
                'header_logo_type' => [
                    'type'        => 'select',
                    'config'      => 'header.logo_type',
                    'label'       => 'Logo 类型',
                    'description' => '选择使用文字 Logo 还是图片 Logo。',
                    'options'     => [
                        'text'  => '文字',
                        'image' => '图片',
                    ],
                ],
                'header_logo_text' => [
                    'type'        => 'text',
                    'config'      => 'header.logo_text',
                    'label'       => 'Logo 文字',
                    'description' => '文字 Logo 内容；留空时使用站点名称。图片 Logo 时作为图片的替代文本（alt）。',
                ],
                'header_logo_image' => [
                    'type'        => 'text',
                    'config'      => 'header.logo_image',
                    'label'       => 'Logo 图片地址',
                    'description' => '图片 Logo 的 URL（http/https 或站内路径，如 /usr/uploads/logo.png）。',
                ],
                'header_menu' => [
                    'type'        => 'menu',
                    'config'      => 'menu',
                    'label'       => '标签页',
                    'description' => '页头导航标签页，支持父项与子项；使用右侧按钮调整顺序、层级与子项。',
                ],
            ],
        ],
        'hero' => [
            'title'  => '首页 Hero',
            'fields' => [
                'hero_avatar' => [
                    'type'        => 'text',
                    'config'      => 'hero.avatar',
                    'label'       => '头像 URL',
                    'description' => '首页 Hero 显示的头像图片地址。',
                ],
                'hero_covers' => [
                    'type'        => 'lines',
                    'config'      => 'hero.covers',
                    'label'       => '封面池',
                    'description' => '每行一个图片 URL，用于首页背景与文章缺省封面轮换。',
                    'rows'        => 4,
                ],
                'hero_hitokoto' => [
                    'type'        => 'lines',
                    'config'      => 'hero.hitokoto',
                    'label'       => '一言文案',
                    'description' => '每行一句，首页 Hero 随机展示。',
                    'rows'        => 4,
                ],
                'hero_initial_cover' => [
                    'type'        => 'text',
                    'config'      => 'hero.initial_cover',
                    'label'       => '初始封面',
                    'description' => '填 random 随机切换，或填封面池中的完整地址 / 文件名；留空使用第一张。',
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
                    'description' => '关闭后首页不渲染轮播区域。',
                ],
                'carousel_autoplay' => [
                    'type'        => 'toggle',
                    'config'      => 'carousel.autoplay',
                    'label'       => '自动播放',
                    'description' => '开启后轮播图按间隔自动切换。',
                ],
                'carousel_interval' => [
                    'type'        => 'number',
                    'config'      => 'carousel.interval',
                    'label'       => '切换间隔（毫秒）',
                    'description' => '自动播放时每张幻灯片的停留时间，例如 6000 表示 6 秒。',
                    'min'         => 1000,
                    'step'        => 500,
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
                    'description' => '显示在文章页脚部的版权声明中，例如 CC BY-NC-SA 4.0。',
                ],
                'article_license_url' => [
                    'type'        => 'text',
                    'config'      => 'article_meta.license.url',
                    'label'       => '许可协议链接',
                    'description' => '点击许可协议名称时跳转的地址。',
                ],
            ],
        ],
        'footer' => [
            'title'  => '页脚',
            'fields' => [
                'footer_powered_by' => [
                    'type'        => 'toggle',
                    'config'      => 'footer.powered_by',
                    'label'       => '显示 Powered by',
                    'description' => '在页脚显示 Typecho / 主题信息。',
                ],
                'footer_stats' => [
                    'type'        => 'toggle',
                    'config'      => 'footer.stats',
                    'label'       => '显示站点统计',
                    'description' => '在页脚显示文章数与访问量等统计信息。',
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
