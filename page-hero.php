<?php
/**
 * 带顶部大图的自定义页
 *
 * @package custom
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = begonia_page_page_hero();
$post = $page['post'];

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
?>
<article class="post-page">
  <?php begonia_component('post-hero.php', ['post' => $post]); ?>

  <div class="container container--wide layout layout--post">
    <div class="layout-main">
      <div class="post-content">
        <div class="markdown"><?php echo $post['body_html']; ?></div>
        <?php begonia_component('article-meta.php', ['post' => $post]); ?>
<?php if (!empty($page['comments_enabled'])): ?>
        <?php begonia_component('post-comments.php', ['page' => $page]); ?>
<?php endif; ?>
      </div>
    </div>
    <?php begonia_component('sidebar.php', ['page' => $page]); ?>
  </div>
</article>
<?php
begonia_component('page-end.php', ['page' => $page]);
