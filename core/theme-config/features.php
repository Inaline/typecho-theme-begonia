<?php
/**
 * 功能设置分组、字段定义与存取
 *
 * 永久链接分组只管理动态（说说）详情的链接样式，写入 theme:begonia
 * （配置路径 moments.link_pattern）；文章 / 页面 / 分类等永久链接沿用
 * Typecho 原生设置。头像分组管理评论头像服务地址、默认头像与附加参数
 * （配置路径 avatar.*），默认使用国内可访问的 WeAvatar。评论分组管理
 * 设备信息与 IP 属地开关、属地查询服务预设、QQ 邮箱头像开关与各角色
 * 评论者标签（配置路径 comments.*）。
 * 面向用户的 label / description 只写作用与填写格式，不写实现细节。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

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
    $mode = $request->get('moments_link_mode', '');
    $mode = is_string($mode) ? trim($mode) : '';
    if ($mode === 'custom') {
        $custom = $request->get('moments_link_custom', '');
        $pattern = is_string($custom) ? trim($custom) : '';
    } else {
        $pattern = $mode;
    }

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

    $rolesRaw = $request->get('comment_roles', []);
    if (!is_array($rolesRaw)) {
        $rolesRaw = [];
    }
    $roles = [];
    foreach (array_keys(begonia_comment_roles()) as $role) {
        $label = isset($rolesRaw[$role]) && is_scalar($rolesRaw[$role]) ? (string)$rolesRaw[$role] : '';
        $roles[$role] = trim($label);
    }

    return [
        'moments_link_pattern'    => $pattern,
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

    $values['avatar_base'] = begonia_avatar_normalize_base($values['avatar_base']);
    $values['avatar_default'] = begonia_avatar_normalize_default($values['avatar_default']);
    $values['avatar_params'] = begonia_avatar_normalize_params($values['avatar_params']);
    $values['comment_qq_avatar'] = $values['comment_qq_avatar'] === '1' ? '1' : '0';

    try {
        begonia_theme_config_save([
            'moments_link_pattern'    => $values['moments_link_pattern'],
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
