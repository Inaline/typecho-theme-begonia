<?php
/**
 * 全屏搜索浮层（对应 Hugo partials/search-overlay.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
$cover = $page['cover'] ?? '';
$searchPagePath = function_exists('begonia_query_search_page_path')
    ? begonia_query_search_page_path()
    : '/search/';
?>
<div class="search-overlay" id="search-overlay" role="dialog" aria-modal="true" aria-labelledby="search-overlay-title" tabindex="-1" data-search-overlay hidden<?php if ($cover): ?> style="--search-cover: url('<?php echo begonia_attr($cover); ?>')"<?php endif; ?>>
  <div class="search-overlay-bg" aria-hidden="true"></div>
  <div class="search-overlay-veil" aria-hidden="true"></div>
  <h2 class="visually-hidden" id="search-overlay-title">搜索</h2>

  <div class="search-overlay-main">
    <div class="search-field">
      <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
      <input class="search-input" type="text" placeholder="搜索文章、动态或标签…" aria-label="搜索" autocomplete="off" maxlength="100" data-search-input>
      <button type="button" class="search-close" data-search-close aria-label="关闭搜索">
        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
      </button>
    </div>

    <div class="search-overlay-results" id="search-results" data-search-results hidden>
      <p class="search-status" data-search-status hidden></p>
      <div class="post-list search-post-list" data-search-result-list></div>
      <div class="search-overlay-more" data-search-more-wrap hidden>
        <a class="search-more-link" href="<?php echo begonia_attr($searchPagePath); ?>" data-search-more>查看全部文章 <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
      </div>
    </div>
  </div>
</div>
