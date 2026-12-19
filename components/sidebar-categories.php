<?php
/**
 * 侧栏 · 分类（对应 Hugo partials/sidebar-categories.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$c = begonia_config('sidebar.categories', []);
if (empty($c['enable'])) {
    return;
}
$title = !empty($c['title']) ? $c['title'] : '分类';
$count = (int)($c['count'] ?? 8);
// 多级分类：限制顶层分类数量，子分类跟随父分类完整展示
$terms = array_slice(begonia_query_categories(), 0, $count);
if (!$terms) {
    return;
}
$renderCategoryItems = function (array $items) use (&$renderCategoryItems) {
    foreach ($items as $term):
        $icon = !empty($term['icon']) ? $term['icon'] : 'fa-regular fa-folder';
        $children = $term['children'] ?? [];
?>
      <li class="category-node<?php echo $children ? ' category-node--parent' : ''; ?>">
<?php if ($children): ?>
        <div class="category-row">
          <a class="category-item" href="<?php echo begonia_attr($term['url']); ?>">
            <i class="<?php echo begonia_attr($icon); ?> category-icon" aria-hidden="true"></i>
            <span class="category-name"><?php echo begonia_e($term['title']); ?></span>
            <span class="category-count"><?php echo (int)$term['count']; ?></span>
          </a>
          <button type="button" class="category-toggle" data-category-tree-toggle aria-expanded="false" aria-label="<?php echo begonia_attr('展开或收起「' . $term['title'] . '」的子分类'); ?>">
            <i class="fa-solid fa-chevron-right category-caret" aria-hidden="true"></i>
          </button>
        </div>
        <ul class="category-sublist" hidden>
<?php $renderCategoryItems($children); ?>
        </ul>
<?php else: ?>
        <a class="category-item" href="<?php echo begonia_attr($term['url']); ?>">
          <i class="<?php echo begonia_attr($icon); ?> category-icon" aria-hidden="true"></i>
          <span class="category-name"><?php echo begonia_e($term['title']); ?></span>
          <span class="category-count"><?php echo (int)$term['count']; ?></span>
        </a>
<?php endif; ?>
      </li>
<?php
    endforeach;
};
?>
  <div class="sidebar-card sidebar-categories">
    <h2 class="sidebar-title">
      <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
      <span><?php echo begonia_e($title); ?></span>
    </h2>

    <ul class="category-list">
<?php $renderCategoryItems($terms); ?>
    </ul>
  </div>
