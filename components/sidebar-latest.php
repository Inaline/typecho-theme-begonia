<?php
/**
 * 侧栏 · 最新文章（对应 Hugo partials/sidebar-latest.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$l = begonia_config('sidebar.latest', []);
if (empty($l['enable'])) {
    return;
}
$title = !empty($l['title']) ? $l['title'] : '最新文章';
$count = (int)($l['count'] ?? 5);
$posts = begonia_query_latest_posts($count);
if (!$posts) {
    return;
}
?>
  <div class="sidebar-card sidebar-latest">
    <h2 class="sidebar-title">
      <i class="fa-regular fa-clock" aria-hidden="true"></i>
      <span><?php echo begonia_e($title); ?></span>
    </h2>

    <ul class="latest-list">
<?php foreach ($posts as $i => $post): ?>
<?php $cover = begonia_post_cover($post, $i); ?>
      <li>
        <a class="latest-item" href="<?php echo begonia_attr($post['url']); ?>">
<?php if ($cover): ?>          <span class="latest-cover"><img src="<?php echo begonia_attr($cover); ?>" alt="" loading="lazy" width="60" height="60"></span>
<?php endif; ?>          <span class="latest-body">
            <span class="latest-title"><?php echo begonia_e($post['title']); ?></span>
            <time class="latest-date" datetime="<?php echo begonia_attr($post['date_iso']); ?>"><?php echo begonia_e($post['date_text']); ?></time>
          </span>
        </a>
      </li>
<?php endforeach; ?>
    </ul>
  </div>
