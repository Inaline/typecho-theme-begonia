<?php
/**
 * 右侧栏容器（对应 Hugo partials/sidebar.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
?>
<aside class="sidebar" aria-label="侧栏">
<?php if (!empty($page['sidebar_toc'])): ?>
  <?php begonia_component('sidebar-profile.php', ['page' => $page]); ?>
  <div class="sidebar-sticky">
    <?php begonia_component('sidebar-toc.php', ['page' => $page]); ?>
    <?php begonia_component('sidebar-latest.php', ['page' => $page]); ?>
  </div>
<?php else: ?>
  <?php begonia_component('sidebar-profile.php', ['page' => $page]); ?>
  <?php begonia_component('sidebar-latest.php', ['page' => $page]); ?>
  <?php begonia_component('sidebar-comments.php', ['page' => $page]); ?>
<?php if (empty($page['hide_sidebar_categories'])): ?>
  <?php begonia_component('sidebar-categories.php', ['page' => $page]); ?>
<?php endif; ?>
<?php if (empty($page['hide_sidebar_tags'])): ?>
  <?php begonia_component('sidebar-tags.php', ['page' => $page]); ?>
<?php endif; ?>
<?php endif; ?>
</aside>
