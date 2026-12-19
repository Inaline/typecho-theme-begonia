<?php
/**
 * 标签词条页
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$slug = '';
try {
    if (is_object($this) && method_exists($this, 'getArchiveSlug') && $this->getArchiveSlug()) {
        $slug = $this->getArchiveSlug();
    }
} catch (\Throwable $e) {
    // 使用占位标签
}
if ($slug === '') {
    $slug = 'theme';
}

$page = begonia_page_term('tag', $slug);
$term = $page['term'];

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
begonia_component('term-hero.php', ['term' => $term]);
?>
<div class="container container--wide layout layout--sidebar-flow">
  <div class="layout-main">
<?php if ($term['posts']): ?>
    <section class="post-list">
<?php foreach ($term['posts'] as $i => $post): ?>
      <?php begonia_component('post-card.php', ['post' => $post, 'index' => $i]); ?>
<?php endforeach; ?>
    </section>
    <?php begonia_component('pager.php', ['paginator' => ['total' => 1, 'current' => 1]]); ?>
<?php endif; ?>
  </div>
  <?php begonia_component('sidebar.php', ['page' => $page]); ?>
</div>
<?php
begonia_component('page-end.php', ['page' => $page]);
