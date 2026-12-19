<?php
/**
 * 分类 / 标签索引页顶部（对应 Hugo partials/taxonomy-hero.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
$isCategory = ($page['section'] ?? '') === 'categories';
$iconClass = $isCategory ? 'fa-regular fa-folder-open' : 'fa-solid fa-tags';
$termLabel = $isCategory ? '分类' : '标签';
$latest = '';
$latestText = '';

if ($isCategory) {
    // 分类索引页已接入真实数据（含多级分类；与索引页一致只统计有文章的分类）
    $terms = begonia_query_categories();
    $termCount = begonia_query_category_tree_count($terms);

    $posts = begonia_query_collect_posts(['pinned_first' => false]);
    $tagged = 0;
    $latestTs = 0;
    foreach ($posts as $post) {
        if (!empty($post['category_terms'])) {
            $tagged++;
            if ((int)$post['modified'] > $latestTs) {
                $latestTs = (int)$post['modified'];
            }
        }
    }
    if ($latestTs > 0) {
        $latestDt = begonia_timestamp_datetime($latestTs);
        $latest = $latestDt->format('Y-m-d');
        $latestText = $latestDt->format('Y年n月j日');
    }
} else {
    $terms = begonia_placeholder_tags();
    $termCount = count($terms);

    $posts = begonia_placeholder_posts_ordered();
    $tagged = 0;
    foreach ($posts as $post) {
        if (!empty($post['tags'])) {
            $tagged++;
            if ($post['lastmod_iso'] > $latest) {
                $latest = $post['lastmod_iso'];
            }
        }
    }
    $latestText = $latest !== '' ? date('Y年n月j日', strtotime($latest)) : '';
}
$cover = begonia_cover_pool()[0] ?? '';
?>
<section class="post-hero archive-hero taxonomy-hero">
<?php if ($cover): ?>
    <img class="post-hero-image" src="<?php echo begonia_attr($cover); ?>" alt="" fetchpriority="high" decoding="async">
<?php endif; ?>

  <header class="container post-header">
    <h1 class="post-title">
      <i class="<?php echo $iconClass; ?> archive-title-icon" aria-hidden="true"></i>
      <span><?php echo begonia_e($page['title']); ?></span>
    </h1>
    <div class="post-meta">
      <span class="post-meta-item">
        <i class="<?php echo $iconClass; ?>" aria-hidden="true"></i>
        <span>共 <?php echo $termCount; ?> 个<?php echo $termLabel; ?></span>
      </span>
      <div class="post-meta-sep" aria-hidden="true"></div>
      <span class="post-meta-item">
        <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
        <span>共 <?php echo $tagged; ?> 篇文章</span>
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
