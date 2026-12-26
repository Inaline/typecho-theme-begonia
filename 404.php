<?php
/**
 * 404 页面
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = begonia_page_404();

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
?>
<div class="container container--wide not-found-page">
  <section class="not-found-card" aria-labelledby="not-found-title">
    <div class="not-found-art" aria-hidden="true">
      <img src="<?php echo begonia_attr(begonia_asset('images/404.svg')); ?>" alt="" width="1024" height="1024" decoding="async">
    </div>
    <div class="not-found-body">
      <p class="not-found-code" aria-hidden="true">404</p>
      <h1 class="md-h1 not-found-title" id="not-found-title">页面未找到</h1>
      <p class="not-found-text">你访问的地址不存在，可能已被移动或删除。检查一下链接，或者从下面重新出发。</p>
      <div class="not-found-actions">
        <a class="not-found-btn not-found-btn--primary" href="/">
          <i class="fa-solid fa-house" aria-hidden="true"></i>
          <span>返回首页</span>
        </a>
        <button class="not-found-btn" type="button" data-search-open aria-haspopup="dialog" aria-controls="search-overlay">
          <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
          <span>搜索文章</span>
        </button>
      </div>
    </div>
  </section>
</div>
<?php
begonia_component('page-end.php', ['page' => $page]);
