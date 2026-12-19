<?php
/**
 * 搜索页
 *
 * @package custom
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = begonia_page_search();

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
begonia_component('search-hero.php', ['page' => $page]);
?>
  <div class="container container--wide layout layout--sidebar-flow search-page-layout" id="search-page-results" data-search-page>
    <div class="layout-main">
      <div class="search-page-empty" data-search-page-empty>
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <p>输入关键词，开始搜索。</p>
      </div>

      <section class="search-page-results" data-search-page-results hidden aria-labelledby="search-page-results-title">
        <header class="search-page-head">
          <h2 class="search-page-title" id="search-page-results-title">搜索结果</h2>
          <span class="search-page-count" data-search-page-count>共 0 条</span>
        </header>

        <p class="search-status" data-search-page-status hidden></p>
        <div class="post-list search-page-post-list" data-search-page-list data-page-size="10"></div>
        <nav class="pager search-page-pager" data-search-page-pager aria-label="搜索结果分页" hidden></nav>
      </section>
    </div>

    <?php begonia_component('sidebar.php', ['page' => $page]); ?>
  </div>
<?php
begonia_component('page-end.php', ['page' => $page]);
