<?php
/**
 * 分类 / 标签词条页顶部（对应 Hugo partials/term-hero.html）
 * 参数：term（begonia_placeholder_term 返回值）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$term = $vars['term'];
$count = (int)$term['count'];
$chars = (int)$term['chars'];
$latest = $term['latest_iso'];
$description = trim((string)($term['description'] ?? ''));
?>
<header class="term-hero">
  <div class="container term-header">
    <h1 class="term-title">
      <i class="<?php echo begonia_attr($term['icon']); ?> term-title-icon" aria-hidden="true"></i>
      <span><?php echo begonia_e($term['title']); ?></span>
    </h1>
<?php if ($description !== ''): ?>
    <p class="term-description"><?php echo begonia_e($description); ?></p>
<?php endif; ?>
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
        <span>最近更新：<time datetime="<?php echo begonia_attr($latest); ?>"><?php echo begonia_e($term['latest_text']); ?></time></span>
      </span>
<?php endif; ?>
    </div>
  </div>
</header>
