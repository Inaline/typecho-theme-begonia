<?php
/**
 * 动态列表页
 *
 * @package custom
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = begonia_page_moments();
$moments = array_values(begonia_placeholder_moments());

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
?>
<h1 class="visually-hidden"><?php echo begonia_e($page['title']); ?></h1>

<div class="container container--wide layout layout--sidebar-flow moments-layout">
  <div class="layout-main">
    <div class="moments-card">
      <?php begonia_component('moments-cover.php', ['page' => $page]); ?>

<?php if ($moments): ?>
      <div class="moments-list">
<?php foreach ($moments as $i => $moment): ?>
        <?php begonia_component('moment-item.php', ['moment' => $moment, 'detail' => false]); ?>
<?php if ($i + 1 < count($moments)): ?>
        <hr class="moment-divider" aria-hidden="true">
<?php endif; ?>
<?php endforeach; ?>
      </div>
<?php if (count($moments) > (int)begonia_config('pagination.page_size', 10)): ?>
      <div class="moments-footer">
        <?php begonia_component('pager.php', ['paginator' => ['total' => 1, 'current' => 1]]); ?>
      </div>
<?php endif; ?>
<?php else: ?>
      <div class="moments-empty">
        <i class="fa-regular fa-comment-dots" aria-hidden="true"></i>
        <p>还没有动态，去记录一点什么吧。</p>
      </div>
<?php endif; ?>
    </div>
  </div>

  <?php begonia_component('sidebar.php', ['page' => $page]); ?>
</div>
<?php
begonia_component('page-end.php', ['page' => $page]);
