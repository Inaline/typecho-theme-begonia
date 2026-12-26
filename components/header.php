<?php
/**
 * Header 外壳（对应 Hugo partials/header.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
$site = begonia_config('site', []);
$headerCfg = begonia_config('header', []);
$menu = begonia_config('menu', []);
$logoType = ($headerCfg['logo_type'] ?? 'text') === 'image' ? 'image' : 'text';
$logoText = trim((string)($headerCfg['logo_text'] ?? ''));
if ($logoText === '') {
    $logoText = (string)($site['title'] ?? '');
}
$logoImage = trim((string)($headerCfg['logo_image'] ?? ''));
$logoImageDark = trim((string)($headerCfg['logo_image_dark'] ?? ''));
$showLogoImage = $logoType === 'image' && $logoImage !== '';
$hasDarkLogo = $showLogoImage && $logoImageDark !== '' && $logoImageDark !== $logoImage;
?>
<header class="site-header" id="swup-header">
  <div class="header-inner">

    <div class="header-left">
      <button type="button" class="action-btn menu-toggle" aria-label="打开菜单" aria-controls="mobile-menu" aria-expanded="false" aria-haspopup="dialog">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
      </button>
      <a class="site-logo<?php echo $showLogoImage ? ' site-logo--image' : ''; ?><?php echo $hasDarkLogo ? ' site-logo--has-dark' : ''; ?>" href="/"><?php if ($showLogoImage): ?><img class="site-logo-image site-logo-image--light" src="<?php echo begonia_attr($logoImage); ?>" alt="<?php echo begonia_attr($logoText); ?>"><?php if ($hasDarkLogo): ?><img class="site-logo-image site-logo-image--dark" src="<?php echo begonia_attr($logoImageDark); ?>" alt="<?php echo begonia_attr($logoText); ?>"><?php endif; ?><?php else: ?><?php echo begonia_e($logoText); ?><?php endif; ?></a>
    </div>

    <nav class="site-nav" aria-label="主导航">
      <ul class="nav-list">
<?php foreach ($menu as $item): ?>
<?php begonia_component('nav-item.php', ['item' => $item, 'level' => 1, 'page' => $page]); ?>
<?php endforeach; ?>
      </ul>
    </nav>

    <div class="header-actions">
      <button type="button" class="action-btn theme-toggle" aria-label="切换深浅色主题">
        <i class="fa-solid fa-moon icon-when-light" aria-hidden="true"></i>
        <i class="fa-solid fa-sun icon-when-dark" aria-hidden="true"></i>
      </button>
      <button type="button" class="action-btn search-toggle" aria-label="搜索" aria-controls="search-overlay" aria-expanded="false" title="搜索（Ctrl / ⌘ K）">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
      </button>
    </div>

  </div>
</header>
