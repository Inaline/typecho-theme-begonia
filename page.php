<?php
/**
 * 默认独立页面
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = begonia_page_page_default();
$post = $page['post'];

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
?>
<article class="container post">
  <header class="post-header">
    <h1 class="post-title"><?php echo begonia_e($post['title']); ?></h1>
<?php if (!empty($post['date_iso'])): ?>
    <div class="post-meta">
      <time datetime="<?php echo begonia_attr($post['date_iso']); ?>"><?php echo begonia_e($post['date_text']); ?></time>
<?php if (!empty($post['tags'])): ?>
      ·
<?php foreach ($post['tags'] as $tag): ?>      <a class="tag" href="#">#<?php echo begonia_e($tag); ?></a> <?php endforeach; ?>
<?php endif; ?>
    </div>
<?php endif; ?>
  </header>
  <div class="post-content markdown">
    <?php echo $post['body_html']; ?>
  </div>
</article>
<?php
begonia_component('page-end.php', ['page' => $page]);
