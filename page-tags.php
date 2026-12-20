<?php
/**
 * 标签索引页
 *
 * @package custom
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$currentPage = null;
try {
    if (isset($this) && is_object($this)) {
        $currentPage = begonia_query_current_page($this);
    }
} catch (\Throwable $e) {
    $currentPage = null;
}
$page = begonia_page_tags($currentPage);
// 标签索引页展示真实标签（仅包含有文章的标签，按文章数降序）
$terms = begonia_query_tags();

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
begonia_component('taxonomy-hero.php', ['page' => $page]);
?>
  <div class="container container--wide layout layout--sidebar-flow taxonomy-layout">
    <div class="layout-main">
      <section class="taxonomy-card" aria-labelledby="taxonomy-card-title">
        <header class="taxonomy-head">
          <h2 class="taxonomy-title md-h1" id="taxonomy-card-title">
            <span>全部标签</span>
          </h2>
          <span class="taxonomy-hint">按文章数排序</span>
        </header>

<?php if ($terms): ?>
        <ul class="taxonomy-cloud">
<?php foreach ($terms as $term): ?>
          <li>
            <a class="taxonomy-chip" href="<?php echo begonia_attr($term['url']); ?>">
              <span class="taxonomy-chip-hash" aria-hidden="true">#</span>
              <span class="taxonomy-chip-name"><?php echo begonia_e($term['title']); ?></span>
              <span class="taxonomy-chip-count"><?php echo (int)$term['count']; ?></span>
            </a>
          </li>
<?php endforeach; ?>
        </ul>
<?php else: ?>
        <p class="empty-hint">暂无标签</p>
<?php endif; ?>
      </section>
    </div>
    <?php begonia_component('sidebar.php', ['page' => $page]); ?>
  </div>
<?php
begonia_component('page-end.php', ['page' => $page]);
