<?php
/**
 * 移动端抽屉菜单（对应 Hugo partials/mobile-menu.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
$menu = begonia_config('menu', []);
?>
<div class="mobile-menu-root" id="swup-mobile-menu" data-mobile-menu>
  <div class="mobile-menu-overlay" data-mobile-menu-close aria-hidden="true"></div>

  <aside class="mobile-menu" id="mobile-menu" role="dialog" aria-modal="true" aria-labelledby="mobile-menu-title" aria-hidden="true" tabindex="-1" inert>
    <h2 class="visually-hidden" id="mobile-menu-title">站点菜单</h2>

    <button type="button" class="mobile-menu-close" data-mobile-menu-close aria-label="关闭菜单">
      <i class="fa-solid fa-xmark" aria-hidden="true"></i>
    </button>

    <div class="mobile-menu-head">
      <?php begonia_component('sidebar-profile.php', ['page' => $page]); ?>

      <div class="mobile-menu-tabs" role="tablist" aria-label="菜单视图">
        <button type="button" class="mobile-menu-tab is-active" id="mobile-menu-tab-pages" role="tab" aria-selected="true" aria-controls="mobile-menu-pane-pages" data-menu-tab="pages" tabindex="0">页面</button>
        <button type="button" class="mobile-menu-tab" id="mobile-menu-tab-categories" role="tab" aria-selected="false" aria-controls="mobile-menu-pane-categories" data-menu-tab="categories" tabindex="-1">分类</button>
      </div>
    </div>

    <div class="mobile-menu-scroll">
      <div class="mobile-menu-pane is-active" id="mobile-menu-pane-pages" role="tabpanel" aria-labelledby="mobile-menu-tab-pages" data-menu-pane="pages">
        <nav aria-label="页面导航">
<?php if ($menu): ?>
<?php begonia_component('mobile-menu-nav.php', ['page' => $page, 'items' => $menu, 'level' => 1]); ?>
<?php else: ?>
            <p class="mobile-menu-empty">暂无页面</p>
<?php endif; ?>
        </nav>
      </div>

      <div class="mobile-menu-pane" id="mobile-menu-pane-categories" role="tabpanel" aria-labelledby="mobile-menu-tab-categories" data-menu-pane="categories" hidden>
        <nav aria-label="分类导航">
          <?php begonia_component('mobile-menu-categories.php', ['page' => $page]); ?>
        </nav>
      </div>
    </div>
  </aside>
</div>
