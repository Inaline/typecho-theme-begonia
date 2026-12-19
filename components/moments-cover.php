<?php
/**
 * 动态页封面（对应 Hugo partials/moments-cover.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$config = begonia_config('moments', []);
$site = begonia_config('site', []);
$coverSource = $config['cover'] ?? '';
$cover = '';
if ($coverSource) {
    $cover = preg_match('#^https?://#i', $coverSource)
        ? $coverSource
        : 'https://inaline.net/' . ltrim($coverSource, '/');
} else {
    $pool = begonia_cover_pool();
    $cover = $pool[0] ?? '';
}
$avatar = begonia_author_avatar();
$name = $site['author'] ?? '';
$bio = $config['bio'] ?? '';
if (!$bio) {
    $bio = $site['description'] ?? '';
}
?>
<header class="moments-cover">
<?php if ($cover): ?>
    <img class="moments-cover-image" src="<?php echo begonia_attr($cover); ?>" alt="" fetchpriority="high" decoding="async">
<?php endif; ?>

  <div class="moments-cover-content<?php echo $bio ? '' : ' moments-cover-content--no-bio'; ?>">
    <div class="moments-cover-userinfo">
<?php if ($name): ?>      <span class="moments-cover-name"><?php echo begonia_e($name); ?></span>
<?php endif; ?>
<?php if ($bio): ?>      <span class="moments-cover-bio"><?php echo begonia_e($bio); ?></span>
<?php endif; ?>
    </div>

<?php if ($avatar): ?>
    <div class="moments-cover-avatar" data-lightbox-ignore>
      <img src="<?php echo begonia_attr($avatar); ?>" alt="<?php echo begonia_attr($name); ?>" width="64" height="64" referrerpolicy="no-referrer">
    </div>
<?php endif; ?>
  </div>
</header>
