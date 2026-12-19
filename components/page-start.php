<?php
/**
 * 页面公共骨架开始（对应 Hugo baseof.html 的 <head> 到 <main> 开标签）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
$archive = isset($vars['archive']) ? $vars['archive'] : null;
?>
<!DOCTYPE html>
<html lang="<?php echo begonia_e($page['lang']); ?>">
<head>
<?php begonia_component('head.php', ['page' => $page, 'archive' => $archive]); ?>
</head>
<body<?php if (!empty($page['body_class'])): ?> class="<?php echo begonia_attr($page['body_class']); ?>"<?php endif; ?>>
  <div id="swup-page-bg"><?php if (!empty($page['page_bg'])) begonia_component('page-background.php', ['page' => $page]); ?></div>
  <?php begonia_component('header.php', ['page' => $page]); ?>
  <?php begonia_component('mobile-menu.php', ['page' => $page]); ?>
  <?php begonia_component('search-overlay.php', ['page' => $page]); ?>
  <div id="swup-main">
    <main class="main<?php if (!empty($page['main_class'])): ?> <?php echo begonia_attr($page['main_class']); ?><?php endif; ?>"<?php if (!empty($page['post_cid'])): ?> data-post-cid="<?php echo (int)$page['post_cid']; ?>"<?php endif; ?> tabindex="-1">
