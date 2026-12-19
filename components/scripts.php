<?php
/**
 * 全局脚本（Hugo baseof.html 末尾脚本顺序与 defer 保持不变，并追加主题自有 stats.js / categories.js）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = isset($vars['page']) && is_array($vars['page']) ? $vars['page'] : [];
$walineEnabled = begonia_waline_enabled();
$scripts = [
    'main.js',
    'lightbox.js',
    'tabs.js',
    'vendor/fuse.min.js',
    'search-core.js',
    'search.js',
];
if ($walineEnabled) {
    $scripts = array_merge($scripts, [
        'waline.js',
        'waline-stats.js',
        'emoji.js',
        'format.js',
        'comment.js',
    ]);
}
if (empty($page['is_error'])) {
    $scripts[] = 'stats.js';
}
$scripts[] = 'categories.js';
$scripts = array_merge($scripts, [
    'pages/home.js',
    'pages/post.js',
]);
if ($walineEnabled) {
    $scripts[] = 'pages/moments.js';
}
$scripts = array_merge($scripts, [
    'pages/search.js',
    'pages/archives.js',
    'vendor/swup.min.js',
    'vendor/swup-scroll-plugin.min.js',
    'vendor/swup-progress-plugin.min.js',
    'vendor/swup-preload-plugin.min.js',
    'swup-init.js',
]);
foreach ($scripts as $script):
?>
  <script src="<?php echo begonia_attr(begonia_asset('js/' . $script)); ?>" defer></script>
<?php endforeach; ?>
