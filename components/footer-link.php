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
    // RSS / Sitemap / XML 等非页面链接交给浏览器直接打开，避免被 Swup 当作页面拦截
    $path = parse_url((string)$url, PHP_URL_PATH);
    $rawVisit = is_string($path) && (
        preg_match('#^/feed(?:/|$)#i', $path)
        || preg_match('/\.(?:xml|json)$/i', $path)
    );
    if (!$rawVisit) {
        // 主题生成的 RSS / Sitemap / Sitemap.txt / Robots.txt 链接即使自定义路径没有扩展名也交给浏览器直接打开
        $generatedUrls = [];
        foreach (['begonia_rss_url', 'begonia_sitemap_url', 'begonia_sitemap_txt_url', 'begonia_robots_url'] as $generator) {
            if (function_exists($generator)) {
                $generated = (string)call_user_func($generator);
                if ($generated !== '') {
                    $generatedUrls[] = rtrim($generated, '/');
                }
            }
        }
        if (in_array(rtrim((string)$url, '/'), $generatedUrls, true)) {
            $rawVisit = true;
        }
    }
    echo '<a class="footer-link" href="' . begonia_attr($url) . '"'
        . ($ext ? ' target="_blank" rel="noopener"' : '')
        . ($rawVisit ? ' data-no-swup' : '')
        . '>' . begonia_e($text) . '</a>';
} else {
    echo '<span>' . begonia_e($text) . '</span>';
}
