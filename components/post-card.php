<?php
/**
 * 文章卡片（对应 Hugo partials/post-card.html）
 * 参数：post（文章数组）、index（列表序号，兜底封面按它轮换）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$post = $vars['post'];
$index = (int)($vars['index'] ?? 0);
$cover = begonia_post_cover($post, $index);
$minutes = (int)($post['minutes'] ?? 1);
$flip = ($index % 2) === 1;
$summary = $post['summary'] ?? '';
$summary = $summary !== '' ? begonia_truncate($summary, 120) : '';
?>
<article class="post-card<?php echo $flip ? ' post-card--flip' : ''; ?>" data-card-href="<?php echo begonia_attr($post['url']); ?>" data-post-card data-post-path="<?php echo begonia_attr($post['url']); ?>">
  <a class="post-card-cover" href="<?php echo begonia_attr($post['url']); ?>" tabindex="-1" aria-hidden="true">
<?php if ($cover): ?>    <img src="<?php echo begonia_attr($cover); ?>" alt="" loading="lazy" width="300" height="200">
<?php endif; ?>  </a>

<?php if (!empty($post['pinned'])): ?>
  <span class="post-card-badge">
    <i class="fa-regular fa-thumbs-up" aria-hidden="true"></i>
    <span>置顶</span>
  </span>
<?php endif; ?>

  <div class="post-card-body">
    <div class="post-card-meta">
      <span class="post-card-meta-item">
        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
        <time datetime="<?php echo begonia_attr($post['date_iso']); ?>"><?php echo begonia_e($post['date_text']); ?></time>
      </span>
      <span class="post-card-meta-item" title="预计阅读时长">
        <i class="fa-regular fa-clock" aria-hidden="true"></i>
        <span><?php echo $minutes; ?> 分钟</span>
      </span>
      <span class="post-card-meta-item" title="阅读量">
        <i class="fa-regular fa-eye" aria-hidden="true"></i>
        <span class="post-card-stat" data-post-stat="views"><?php echo begonia_format_number($post['views'] ?? 0, false); ?></span>
      </span>
      <span class="post-card-meta-item" title="评论量">
        <i class="fa-regular fa-comment" aria-hidden="true"></i>
        <span class="post-card-stat" data-post-stat="comments"><?php echo begonia_format_number($post['comments_num'] ?? 0, false); ?></span>
      </span>
    </div>

    <h2 class="post-card-title"><a href="<?php echo begonia_attr($post['url']); ?>"><?php echo begonia_e($post['title']); ?></a></h2>
<?php if ($summary !== ''): ?>    <p class="post-card-summary"><?php echo begonia_e($summary); ?></p>
<?php endif; ?>  </div>
</article>
