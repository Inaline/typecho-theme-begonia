<?php
/**
 * 侧栏 · 目录卡片（对应 Hugo partials/sidebar-toc.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
$t = begonia_config('sidebar.toc', []);
if (empty($t['enable'])) {
    return;
}
$title = !empty($t['title']) ? $t['title'] : '文章目录';
$min = (int)($t['min_headings'] ?? 2);
$headings = [];
foreach (($page['toc_headings'] ?? []) as $h) {
    if ($h['level'] >= 2 && $h['level'] <= 3) {
        $headings[] = $h;
    }
}
if (count($headings) < $min) {
    return;
}
?>
  <div class="sidebar-card sidebar-toc">
    <h2 class="sidebar-title">
      <i class="fa-solid fa-list-ul" aria-hidden="true"></i>
      <span><?php echo begonia_e($title); ?></span>
      <span class="toc-progress" aria-hidden="true">0%</span>
    </h2>
    <nav class="article-toc" aria-label="<?php echo begonia_attr($title); ?>">
      <?php echo begonia_toc_list_html($headings, 'toc-list'); ?>
    </nav>
  </div>
