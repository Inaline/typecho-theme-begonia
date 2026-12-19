<?php
/**
 * 轮播图卡片文字区（对应 Hugo partials/carousel-body.html）
 * 参数：$e（entry 数组：title / summary / url / datetext / dateiso）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$e = $vars['e'];
?>
<div class="carousel-body">
<?php if (!empty($e['datetext'])): ?>
  <p class="carousel-meta">
    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
    <time datetime="<?php echo begonia_attr($e['dateiso']); ?>"><?php echo begonia_e($e['datetext']); ?></time>
  </p>
<?php endif; ?>

  <h2 class="carousel-title">
<?php if (!empty($e['url'])): ?><a href="<?php echo begonia_attr($e['url']); ?>"><?php echo begonia_e($e['title']); ?></a><?php else: ?><?php echo begonia_e($e['title']); ?><?php endif; ?>
  </h2>

<?php if (!empty($e['summary'])): ?>
  <p class="carousel-summary"><?php echo begonia_e($e['summary']); ?></p>
<?php endif; ?>
</div>
