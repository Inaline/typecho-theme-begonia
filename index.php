<?php
/**
 * Begonia: a simple yet powerful CardUI theme for Typecho.
 *
 * GitHub: <a href="https://github.com/Inaline/typecho-theme-begonia" target="_blank" rel="noopener noreferrer">https://github.com/Inaline/typecho-theme-begonia</a>
 *
 * @package Begonia
 * @author Inaline Studio
 * @version 1.0.0
 * @license MIT
 * @link https://inaline.net
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/* 首页文章列表：读取 Typecho 真实文章（排除动态，置顶优先） */
$currentPage = 1;
if (is_object($this) && method_exists($this, 'getCurrentPage')) {
    $currentPage = max(1, (int)$this->getCurrentPage());
}
$result = begonia_query_posts(['page' => $currentPage]);
$posts = $result['posts'];

$page = begonia_page_home();

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
begonia_component('hero.php', []);
?>
  <div class="container container--wide layout layout--sidebar-flow" id="home-content">
    <div class="layout-main">
      <?php if ($currentPage === 1) begonia_component('carousel.php', []); ?>
      <section class="post-list">
<?php foreach ($posts as $i => $post): ?>
        <?php begonia_component('post-card.php', ['post' => $post, 'index' => $i]); ?>
<?php endforeach; ?>
      </section>
      <?php begonia_component('pager.php', ['paginator' => begonia_query_pager($result)]); ?>
    </div>
    <?php begonia_component('sidebar.php', ['page' => $page]); ?>
  </div>
<?php
begonia_component('page-end.php', ['page' => $page]);
