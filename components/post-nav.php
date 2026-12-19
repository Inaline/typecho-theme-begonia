<?php
/**
 * 文章页底部上一篇 / 下一篇（对应 Hugo partials/post-nav.html）
 * 参数：post（含 prev / next slug）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$post = $vars['post'];
$prev = $post['prev_post'] ?? null;
$next = $post['next_post'] ?? null;
if (!array_key_exists('prev_post', $post) && !array_key_exists('next_post', $post)) {
    // 占位页面兼容：按占位 slug 查找
    $posts = begonia_placeholder_posts();
    $prev = !empty($post['prev']) && isset($posts[$post['prev']]) ? $posts[$post['prev']] : null;
    $next = !empty($post['next']) && isset($posts[$post['next']]) ? $posts[$post['next']] : null;
}
if (!$prev && !$next) {
    return;
}
$single = !($prev && $next);
?>
<nav class="post-nav<?php echo $single ? ' post-nav--single' : ''; ?>" aria-label="文章导航">
<?php if ($prev): ?>
<?php $cover = begonia_post_cover($prev, 1); ?>
  <a class="post-nav-card post-nav-card--prev" href="<?php echo begonia_attr($prev['url']); ?>">
<?php if ($cover): ?>    <img class="post-nav-bg" src="<?php echo begonia_attr($cover); ?>" alt="" loading="lazy" decoding="async">
<?php endif; ?>    <span class="post-nav-body">
      <span class="post-nav-label">
        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>上一篇
      </span>
      <span class="post-nav-title"><?php echo begonia_e($prev['title']); ?></span>
    </span>
  </a>
<?php endif; ?>

<?php if ($next): ?>
<?php $cover = begonia_post_cover($next, 2); ?>
  <a class="post-nav-card post-nav-card--next" href="<?php echo begonia_attr($next['url']); ?>">
<?php if ($cover): ?>    <img class="post-nav-bg" src="<?php echo begonia_attr($cover); ?>" alt="" loading="lazy" decoding="async">
<?php endif; ?>    <span class="post-nav-body">
      <span class="post-nav-label">
        下一篇<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
      </span>
      <span class="post-nav-title"><?php echo begonia_e($next['title']); ?></span>
    </span>
  </a>
<?php endif; ?>
</nav>
