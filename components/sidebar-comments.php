<?php
/**
 * 侧栏 · 近期评论（对应 Hugo partials/sidebar-comments.html，数据读取 Typecho 评论）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$c = begonia_config('sidebar.comments', []);
if (empty($c['enable'])) {
    return;
}
$title = !empty($c['title']) ? $c['title'] : '近期评论';
$count = (int)($c['count'] ?? 5);
$comments = begonia_query_recent_comments($count);
?>
  <div class="sidebar-card sidebar-comments" data-sidebar-comments data-sidebar-comments-count="<?php echo $count; ?>">
    <h2 class="sidebar-title">
      <i class="fa-regular fa-comment" aria-hidden="true"></i>
      <span><?php echo begonia_e($title); ?></span>
    </h2>

    <ul class="comment-list" data-sidebar-comment-list>
<?php if (!$comments): ?>
      <li class="sidebar-comments-state">还没有评论，来抢沙发吧。</li>
<?php else: ?>
<?php foreach ($comments as $comment): ?>
      <li>
<?php if ($comment['url'] !== ''): ?>
        <a class="comment-item" href="<?php echo begonia_attr($comment['url']); ?>">
<?php else: ?>
        <div class="comment-item">
<?php endif; ?>
          <span class="comment-avatar" aria-hidden="true">
<?php if ($comment['avatar'] !== ''): ?>
            <img src="<?php echo begonia_attr($comment['avatar']); ?>" alt="" loading="lazy" width="32" height="32">
<?php else: ?>
            <?php echo begonia_e($comment['initial']); ?>
<?php endif; ?>
          </span>
          <span class="comment-body">
            <span class="comment-meta">
              <span class="comment-name"><?php echo begonia_e($comment['author']); ?></span>
<?php if (!empty($comment['role_label'])): ?>
              <span class="comment-role"><?php echo begonia_e($comment['role_label']); ?></span>
<?php endif; ?>
              <time class="comment-time" datetime="<?php echo begonia_attr($comment['time_iso']); ?>" title="<?php echo begonia_attr($comment['time_title']); ?>"><?php echo begonia_e($comment['relative']); ?></time>
            </span>
            <span class="comment-text"><?php echo begonia_e($comment['text']); ?></span>
          </span>
<?php if ($comment['url'] !== ''): ?>
        </a>
<?php else: ?>
        </div>
<?php endif; ?>
      </li>
<?php endforeach; ?>
<?php endif; ?>
    </ul>

    <noscript>
      <style>[data-sidebar-comment-list] { display: none; }</style>
      <p class="sidebar-comments-state">近期评论需要启用 JavaScript 才能加载。</p>
    </noscript>
  </div>
