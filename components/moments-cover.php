<?php
/**
 * 动态页封面（对应 Hugo partials/moments-cover.html）
 *
 * 背景大图 / 用户头像 / 用户名 / 个人签名来自动态列表页（模板 page-moments.php）
 * 的页面设置，留空时回退主题默认值。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$config = function_exists('begonia_query_moments_page_config')
    ? begonia_query_moments_page_config()
    : begonia_moments_page_resolve_config('');
$coverSource = $config['cover'] ?? '';
$cover = $coverSource !== '' ? begonia_moments_page_image_url($coverSource) : '';
if ($cover === '') {
    $pool = begonia_cover_pool();
    $cover = $pool[0] ?? '';
}
$avatar = begonia_moments_page_image_url($config['avatar'] ?? '');
$name = $config['name'] ?? '';
$bio = $config['bio'] ?? '';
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
