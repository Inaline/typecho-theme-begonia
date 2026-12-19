<?php
/**
 * 单条动态（对应 Hugo partials/moment-item.html）
 * 参数：moment（动态数组）、detail（是否详情页）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$moment = $vars['moment'];
$detail = !empty($vars['detail']);
$avatar = begonia_author_avatar();
$name = begonia_config('site.author', '');
// 阶段一评论区骨架始终展示（与现网启用 Waline 时的 DOM 一致）
$commentsEnabled = true;
$images = $moment['images'] ?? [];
?>
<article class="moment-item"
  data-lightbox-group
<?php if (!$detail): ?>
    data-post-card
    data-post-path="<?php echo begonia_attr($moment['url']); ?>"
<?php endif; ?>>
  <div class="moment-main">
    <div class="moment-avatar" data-lightbox-ignore>
<?php if ($avatar): ?>
        <img src="<?php echo begonia_attr($avatar); ?>" alt="<?php echo begonia_attr($name); ?>" width="48" height="48" loading="lazy" referrerpolicy="no-referrer">
<?php else: ?>
        <i class="fa-regular fa-user" aria-hidden="true"></i>
<?php endif; ?>
    </div>

    <div class="moment-body">
      <div class="moment-head">
<?php if ($name): ?>        <span class="moment-author"><?php echo begonia_e($name); ?></span>
<?php endif; ?>
      </div>

<?php if (!empty($moment['content_html'])): ?>
        <div class="moment-content markdown"><?php echo $moment['content_html']; ?></div>
<?php endif; ?>

<?php if ($images): ?>
        <div class="moment-images">
<?php foreach ($images as $image): ?>
<?php
    $src = is_array($image) ? ($image['src'] ?? '') : $image;
    $alt = is_array($image) ? ($image['alt'] ?? '') : '';
    if ($src !== ''):
?>
          <div class="moment-image-item">
            <img src="<?php echo begonia_attr($src); ?>" alt="<?php echo begonia_attr($alt); ?>" loading="lazy">
          </div>
<?php endif; ?>
<?php endforeach; ?>
        </div>
<?php endif; ?>

      <div class="moment-footer">
<?php if (!empty($moment['date'])): ?>
          <time class="moment-date" datetime="<?php echo begonia_attr($moment['date']); ?>"><?php echo begonia_e($moment['date_text']); ?></time>
<?php else: ?>
          <span class="moment-date"></span>
<?php endif; ?>

        <div class="moment-actions">
<?php if ($commentsEnabled): ?>
            <a class="moment-action" href="<?php echo begonia_attr($moment['url']); ?>#comments">
              <i class="fa-regular fa-comment" aria-hidden="true"></i>
<?php if ($detail): ?>
                <span>评论</span>
<?php else: ?>
                <span class="visually-hidden">评论：</span>
                <span data-post-stat="comments">—</span>
<?php endif; ?>
            </a>
<?php endif; ?>
<?php if (!$detail): ?>
            <a class="moment-action" href="<?php echo begonia_attr($moment['url']); ?>">
              <i class="fa-solid fa-link" aria-hidden="true"></i>
              <span>详情</span>
            </a>
<?php endif; ?>
        </div>
      </div>

<?php if ($commentsEnabled && !$detail): ?>
        <div class="moment-comments" data-moment-comments data-comment-path="<?php echo begonia_attr($moment['url']); ?>" hidden></div>
<?php endif; ?>
    </div>
  </div>
</article>
