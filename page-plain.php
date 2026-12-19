<?php
/**
 * 无顶部大图的自定义页
 *
 * @package custom
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = begonia_page_page_plain();
$post = $page['post'];

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
?>
<article class="custom-page container container--wide layout layout--sidebar-flow">
  <div class="layout-main">
    <div class="custom-content">
<?php if (!empty($post['body_html'])): ?>
      <div class="markdown"><?php echo $post['body_html']; ?></div>
<?php endif; ?>
<?php if (!empty($page['comments_enabled'])): ?>
      <?php begonia_component('post-comments.php', ['page' => $page]); ?>
<?php endif; ?>
    </div>
  </div>
  <?php begonia_component('sidebar.php', ['page' => $page]); ?>
</article>
<?php
begonia_component('page-end.php', ['page' => $page]);
