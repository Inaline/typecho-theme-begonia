<?php
/**
 * 分类索引页
 *
 * @package custom
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = begonia_page_categories();
// 分类索引页展示真实分类（多级层级，仅包含有文章的分类）
$terms = begonia_query_categories();
$renderCategoryTree = function (array $nodes) use (&$renderCategoryTree) {
    foreach ($nodes as $node):
        $children = $node['children'] ?? [];
?>
          <li class="taxonomy-tree-node">
            <a class="taxonomy-chip taxonomy-chip--category" href="<?php echo begonia_attr($node['url']); ?>">
              <i class="<?php echo begonia_attr($node['icon']); ?> taxonomy-chip-icon" aria-hidden="true"></i>
              <span class="taxonomy-chip-name"><?php echo begonia_e($node['title']); ?></span>
              <span class="taxonomy-chip-count"><?php echo (int)$node['count']; ?></span>
            </a>
<?php if ($children): ?>
            <ul class="taxonomy-tree-children">
<?php $renderCategoryTree($children); ?>
            </ul>
<?php endif; ?>
          </li>
<?php
    endforeach;
};

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
begonia_component('taxonomy-hero.php', ['page' => $page]);
?>
  <div class="container container--wide layout layout--sidebar-flow taxonomy-layout">
    <div class="layout-main">
      <section class="taxonomy-card" aria-labelledby="taxonomy-card-title">
        <header class="taxonomy-head">
          <h2 class="taxonomy-title md-h1" id="taxonomy-card-title">
            <span>全部分类</span>
          </h2>
          <span class="taxonomy-hint">按文章数排序</span>
        </header>

<?php if ($terms): ?>
        <ul class="taxonomy-cloud taxonomy-cloud--tree">
<?php $renderCategoryTree($terms); ?>
        </ul>
<?php else: ?>
        <p class="empty-hint">暂无分类</p>
<?php endif; ?>
      </section>
    </div>
    <?php begonia_component('sidebar.php', ['page' => $page]); ?>
  </div>
<?php
begonia_component('page-end.php', ['page' => $page]);
