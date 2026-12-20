<?php
/**
 * 归档页顶部（对应 Hugo partials/archive-hero.html）
 * 参数：page（页面上下文）、posts（归档文章列表）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'] ?? null;
$posts = $vars['posts'] ?? begonia_placeholder_posts_ordered();
$title = is_array($page) ? trim((string)($page['title'] ?? '')) : '';
if ($title === '') {
    $title = '归档';
}
$count = count($posts);
$chars = 0;
$latest = '';
foreach ($posts as $post) {
    $chars += (int)($post['chars'] ?? 0);
    $lastmod = (string)($post['lastmod_iso'] ?? '');
    if ($lastmod === '') {
        $lastmod = substr((string)($post['date_iso'] ?? ''), 0, 10);
    }
    if ($lastmod > $latest) {
        $latest = $lastmod;
    }
}
$cover = begonia_cover_pool()[0] ?? '';
$latestText = $latest !== '' ? date('Y年n月j日', strtotime($latest)) : '';
?>
<section class="post-hero archive-hero">
<?php if ($cover): ?>
    <img class="post-hero-image" src="<?php echo begonia_attr($cover); ?>" alt="" fetchpriority="high" decoding="async">
<?php endif; ?>

  <header class="container post-header">
    <h1 class="post-title">
      <i class="fa-solid fa-box-archive archive-title-icon" aria-hidden="true"></i>
      <span><?php echo begonia_e($title); ?></span>
    </h1>
    <div class="post-meta">
      <span class="post-meta-item">
        <i class="fa-regular fa-folder-open" aria-hidden="true"></i>
        <span>共 <?php echo $count; ?> 篇文章</span>
      </span>
      <div class="post-meta-sep" aria-hidden="true"></div>
      <span class="post-meta-item">
        <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
        <span>总字数：<?php echo begonia_format_number($chars, false); ?> 字</span>
      </span>
<?php if ($latest !== ''): ?>
      <div class="post-meta-sep" aria-hidden="true"></div>
      <span class="post-meta-item">
        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
        <span>最近更新：<time datetime="<?php echo begonia_attr($latest); ?>"><?php echo begonia_e($latestText); ?></time></span>
      </span>
<?php endif; ?>
    </div>
  </header>
</section>
