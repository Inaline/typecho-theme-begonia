<?php
/**
 * 搜索页顶部大图（对应 Hugo partials/search-hero.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
$cover = begonia_cover_pool()[0] ?? '';
?>
<section class="post-hero archive-hero search-hero">
<?php if ($cover): ?>
    <img class="post-hero-image" src="<?php echo begonia_attr($cover); ?>" alt="" fetchpriority="high" decoding="async">
<?php endif; ?>

  <header class="container post-header">
    <h1 class="post-title search-hero-title">
      <i class="fa-solid fa-magnifying-glass search-title-icon" aria-hidden="true"></i>
      <span><?php echo begonia_e($page['title']); ?></span>
    </h1>
    <div class="search-hero-field">
      <div class="search-field">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input class="search-input" type="text" placeholder="搜索文章、动态或标签…" aria-label="搜索" autocomplete="off" maxlength="100" data-search-page-input>
      </div>
    </div>
  </header>
</section>
