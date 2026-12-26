<?php
/**
 * checkbox 短代码：渲染只读复选框
 *
 * 用法：
 *   {{< checkbox >}}
 *   {{< checkbox checked >}}
 *   {{< checkbox checked="false" >}}
 *   {{< checkbox checked label="已完成" >}}
 *
 * 任务列表语法（- [x] / - [ ]）由 Markdown 渲染器映射到同一个短代码。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

begonia_shortcode_register('checkbox', [
    'description' => '只读复选框（任务列表复用同一渲染）',
    'params' => [
        'checked' => ['type' => 'bool', 'default' => false, 'description' => '是否勾选'],
        'label'   => ['type' => 'string', 'default' => '', 'description' => '无障碍名称，留空按状态使用「已完成 / 未完成」'],
    ],
    'render' => function (array $params, string $inner, array $context): string {
        $checked = !empty($params['checked']);
        $label = isset($params['label']) ? trim((string)$params['label']) : '';
        if ($label === '') {
            $label = $checked ? '已完成' : '未完成';
        }
        return begonia_component_html('checkbox.php', [
            'checked' => $checked,
            'label'   => $label,
        ]);
    },
]);
