<?php
/**
 * 全局脚本（Hugo baseof.html 末尾脚本顺序与 defer 保持不变，并追加主题自有脚本）
 *
 * 搜索已改为服务端接口（POST /api/search），不再加载 Fuse.js 与 /index.json。
 * 评论区已切换为 Typecho 原生接口：加载 format.js（预览）与主题自有 comments.js；
 * Waline 系列脚本保留在 assets/js/ 中但不再加载。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = isset($vars['page']) && is_array($vars['page']) ? $vars['page'] : [];
$scripts = [
    'main.js',
    'lightbox.js',
    'tabs.js',
    'search-core.js',
    'search.js',
    'format.js',
    'comments.js',
];
if (empty($page['is_error'])) {
    $scripts[] = 'stats.js';
}
$scripts[] = 'categories.js';
$scripts = array_merge($scripts, [
    'pages/home.js',
    'pages/post.js',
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
