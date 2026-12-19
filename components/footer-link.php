<?php
/**
 * 页脚链接（对应 Hugo partials/footer-link.html）
 * 参数：text / url
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$text = $vars['text'] ?? '';
$url = $vars['url'] ?? '';
if ($url) {
    $ext = stripos((string)$url, 'http') === 0;
    echo '<a class="footer-link" href="' . begonia_attr($url) . '"' . ($ext ? ' target="_blank" rel="noopener"' : '') . '>' . begonia_e($text) . '</a>';
} else {
    echo '<span>' . begonia_e($text) . '</span>';
}
