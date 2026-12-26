<?php
/**
 * 复选框（Begonia 阶段三组件，供 checkbox 短代码与任务列表共用）
 * 参数：checked（是否勾选）、label（无障碍名称，可空）
 *
 * 输出保持单行紧凑（{{% %}} 短代码输出会被再次按 Markdown 解析）。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$checked = !empty($vars['checked']);
$label = isset($vars['label']) ? trim((string)$vars['label']) : '';

echo '<span class="md-checkbox' . ($checked ? ' is-checked' : '') . '">'
    . '<input class="md-checkbox-input" type="checkbox"' . ($checked ? ' checked' : '') . ' disabled'
    . ($label !== '' ? ' aria-label="' . begonia_attr($label) . '"' : '') . '>'
    . '<span class="md-checkbox-box" aria-hidden="true"><i class="fa-solid fa-check" aria-hidden="true"></i></span>'
    . '</span>';
