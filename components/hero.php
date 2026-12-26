<?php
/**
 * 首页 Hero（对应 Hugo partials/hero.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$covers = begonia_cover_pool();
$hero = begonia_config('hero', []);
$hitokoto = $hero['hitokoto'] ?? [];
$avatar = $hero['avatar'] ?? '';
$author = begonia_config('site.author', '');
if ($avatar && !preg_match('#^(?:https?:)?//#i', $avatar)) {
    $avatar = begonia_absolute_url('/' . ltrim($avatar, '/'));
}
$heroHeight = ($hero['height'] ?? 'fixed') === 'full' ? 'full' : 'fixed';
?>
<section class="hero<?php echo $heroHeight === 'fixed' ? ' hero--fixed' : ''; ?>">
<?php if ($hero && $hitokoto): ?>
  <div class="hero-stage">
<?php if ($avatar): ?>
    <div class="hero-profile">
      <img class="hero-avatar" src="<?php echo begonia_attr($avatar); ?>" alt="<?php echo begonia_attr($author); ?>" width="72" height="72" referrerpolicy="no-referrer">
      <span class="hero-profile-name"><?php echo begonia_e($author); ?></span>
    </div>
<?php endif; ?>

    <div class="hero-quote" data-hitokoto="<?php echo begonia_attr(json_encode(array_values($hitokoto), JSON_UNESCAPED_UNICODE)); ?>">
      <?php echo begonia_icon(['name' => 'quote', 'size' => '2rem', 'class' => 'hero-quote-mark hero-quote-mark--open']); ?>

      <p class="hero-quote-text">
        <span class="hero-quote-typed"><?php echo begonia_e($hitokoto[0] ?? ''); ?></span><span class="hero-quote-cursor" aria-hidden="true"></span>
      </p>
      <?php echo begonia_icon(['name' => 'quote', 'size' => '2rem', 'rotate' => 180, 'class' => 'hero-quote-mark hero-quote-mark--close']); ?>

<?php if (count($covers) > 1): ?>
      <div class="hero-cover-nav">
        <button type="button" class="hero-cover-btn hero-cover-btn--prev" aria-label="上一张背景图">
          <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>
        <button type="button" class="hero-cover-btn hero-cover-btn--next" aria-label="下一张背景图">
          <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
        </button>
      </div>
<?php endif; ?>
    </div>
  </div>
<?php endif; ?>

  <a class="hero-arrow" href="#home-content" aria-label="向下滚动">
    <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
  </a>
</section>
