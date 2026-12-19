<?php
/**
 * 侧栏 · 标签（对应 Hugo partials/sidebar-tags.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$c = begonia_config('sidebar.tags', []);
if (empty($c['enable'])) {
    return;
}
$title = !empty($c['title']) ? $c['title'] : '标签';
$count = (int)($c['count'] ?? 20);
$terms = array_slice(begonia_query_tags(), 0, $count);
if (!$terms) {
    return;
}
?>
  <div class="sidebar-card sidebar-tags">
    <h2 class="sidebar-title">
      <i class="fa-solid fa-tags" aria-hidden="true"></i>
      <span><?php echo begonia_e($title); ?></span>
    </h2>

    <ul class="tag-cloud">
<?php foreach ($terms as $term): ?>
      <li>
        <a class="tag-chip" href="<?php echo begonia_attr($term['url']); ?>">
          <span class="tag-name"><?php echo begonia_e($term['title']); ?></span>
          <span class="tag-count"><?php echo (int)$term['count']; ?></span>
        </a>
      </li>
<?php endforeach; ?>
    </ul>
  </div>
