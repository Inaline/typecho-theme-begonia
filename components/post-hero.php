<?php
/**
 * 文章页 / 自定义 hero 页顶部大图（对应 Hugo partials/post-hero.html）
 * 参数：post（字段：title / cover / date_iso / date_text / minutes / chars / categories / tags）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$post = $vars['post'];
$cover = begonia_post_cover($post, 0);
$categories = $post['categories'] ?? [];
$tags = $post['tags'] ?? [];

$categoryItems = [];
if (!empty($post['category_terms'])) {
    foreach ($post['category_terms'] as $term) {
        $categoryItems[] = [
            'title' => (string)($term['title'] ?? $term['name'] ?? ''),
            'url'   => (string)($term['url'] ?? '#'),
            'icon'  => (string)($term['icon'] ?? 'fa-regular fa-folder'),
        ];
    }
} else {
    $catMap = [];
    foreach (begonia_placeholder_categories() as $c) {
        $catMap[$c['title']] = $c;
    }
    foreach ($categories as $category) {
        $cat = $catMap[$category] ?? null;
        $categoryItems[] = [
            'title' => (string)$category,
            'url'   => $cat['url'] ?? '#',
            'icon'  => $cat['icon'] ?? 'fa-regular fa-folder',
        ];
    }
}

$tagItems = [];
if (!empty($post['tag_terms'])) {
    foreach ($post['tag_terms'] as $term) {
        $tagItems[] = [
            'title' => (string)($term['title'] ?? $term['name'] ?? ''),
            'url'   => (string)($term['url'] ?? '#'),
        ];
    }
} else {
    $tagMap = [];
    foreach (begonia_placeholder_tags() as $t) {
        $tagMap[$t['title']] = $t;
    }
    foreach ($tags as $tag) {
        $tagItems[] = [
            'title' => (string)$tag,
            'url'   => $tagMap[$tag]['url'] ?? '#',
        ];
    }
}
?>
<div class="post-hero">
<?php if ($cover): ?>
    <img class="post-hero-image" src="<?php echo begonia_attr($cover); ?>" alt="" fetchpriority="high" decoding="async">
<?php endif; ?>

  <header class="container post-header">
    <h1 class="post-title"><?php echo begonia_e($post['title']); ?></h1>
    <div class="post-meta">
<?php if (!empty($post['date_iso'])): ?>
        <span class="post-meta-item">
          <i class="fa-regular fa-calendar" aria-hidden="true"></i>
          <span>发布于：<time datetime="<?php echo begonia_attr($post['date_iso']); ?>"><?php echo begonia_e($post['date_text']); ?></time></span>
        </span>
        <div class="post-meta-sep" aria-hidden="true"></div>
<?php endif; ?>
      <span class="post-meta-item">
        <i class="fa-regular fa-clock" aria-hidden="true"></i>
        <span>阅读时长：<?php echo (int)$post['minutes']; ?> 分钟</span>
      </span>
      <div class="post-meta-sep" aria-hidden="true"></div>
      <span class="post-meta-item">
        <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
        <span>字数：<?php echo begonia_format_number($post['chars'] ?? 0, false); ?> 字</span>
      </span>
    </div>

<?php if ($categoryItems || $tagItems): ?>
      <div class="post-taxonomies">
<?php if ($categoryItems): ?>
          <span class="post-taxonomies-group">
<?php foreach ($categoryItems as $category): ?>
              <a class="post-category" href="<?php echo begonia_attr($category['url']); ?>">
                <i class="<?php echo begonia_attr($category['icon']); ?>" aria-hidden="true"></i><span><?php echo begonia_e($category['title']); ?></span>
              </a>
<?php endforeach; ?>
          </span>
<?php endif; ?>
<?php if ($tagItems): ?>
          <span class="post-taxonomies-group">
            <i class="fa-solid fa-tags" aria-hidden="true"></i>
<?php foreach ($tagItems as $tag): ?>
            <a class="post-tag" href="<?php echo begonia_attr($tag['url']); ?>">#<?php echo begonia_e($tag['title']); ?></a>
<?php endforeach; ?>
          </span>
<?php endif; ?>
      </div>
<?php endif; ?>
  </header>

  <div class="post-hero-wave" aria-hidden="true">
    <svg class="post-hero-wave-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 24 150 28" preserveAspectRatio="none" shape-rendering="auto" focusable="false">
      <defs>
        <path id="post-hero-wave-path" d="M -160 44 c 30 0 58 -18 88 -18 s 58 18 88 18 s 58 -18 88 -18 s 58 18 88 18 v 44 h -352 Z"></path>
      </defs>
      <g class="post-hero-wave-parallax">
        <use href="#post-hero-wave-path" x="48" y="0"></use>
        <use href="#post-hero-wave-path" x="48" y="3"></use>
        <use href="#post-hero-wave-path" x="48" y="5"></use>
        <use href="#post-hero-wave-path" x="48" y="7"></use>
      </g>
    </svg>
  </div>
</div>
