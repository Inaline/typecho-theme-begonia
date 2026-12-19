<?php
/**
 * 移动端抽屉 · 页面列表（对应 Hugo partials/mobile-menu-nav.html）
 * 参数：page / items / level
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'] ?? null;
$items = $vars['items'] ?? [];
$level = (int)($vars['level'] ?? 1);
$activeUrl = $page['menu_active'] ?? '';
?>
<ul class="mobile-menu-list mobile-menu-list--level-<?php echo $level; ?>">
<?php foreach ($items as $item): ?>
<?php
    $children = $item['children'] ?? [];
    $icon = $item['icon'] ?? '';
    $active = begonia_menu_item_active($item, $activeUrl);
    $childActive = false;
    foreach ($children as $child) {
        if (begonia_menu_item_active($child, $activeUrl)) {
            $childActive = true;
            break;
        }
    }
    $active = $active || $childActive;
?>
  <li class="mobile-menu-item<?php echo $children ? ' mobile-menu-item--parent' : ''; ?>">
<?php if ($children): ?>
    <div class="mobile-menu-tree<?php echo $childActive ? ' is-expanded' : ''; ?>" data-menu-tree>
      <button type="button" class="mobile-menu-link mobile-menu-link--toggle<?php echo $active ? ' is-active' : ''; ?>" data-menu-tree-toggle aria-expanded="<?php echo $childActive ? 'true' : 'false'; ?>">
<?php if ($icon): ?>        <i class="<?php echo begonia_attr($icon); ?> mobile-menu-icon" aria-hidden="true"></i>
<?php endif; ?>        <span class="mobile-menu-label"><?php echo begonia_e($item['name'] ?? ''); ?></span>
        <i class="fa-solid fa-chevron-right mobile-menu-caret" aria-hidden="true"></i>
      </button>
      <div class="mobile-menu-tree-body"<?php echo $childActive ? '' : ' inert'; ?>>
        <div class="mobile-menu-tree-inner">
<?php begonia_component('mobile-menu-nav.php', ['page' => $page, 'items' => $children, 'level' => $level + 1]); ?>
        </div>
      </div>
    </div>
<?php else: ?>
<?php
    $href = $item['url'] ?? '';
    $external = preg_match('#^https?://#i', $href) === 1;
?>
    <a class="mobile-menu-link<?php echo $active ? ' is-active' : ''; ?>" href="<?php echo begonia_attr($href); ?>"<?php echo $active ? ' aria-current="page"' : ''; ?><?php echo $external ? ' target="_blank" rel="noopener"' : ''; ?>>
<?php if ($icon): ?>      <i class="<?php echo begonia_attr($icon); ?> mobile-menu-icon" aria-hidden="true"></i>
<?php endif; ?>      <span class="mobile-menu-label"><?php echo begonia_e($item['name'] ?? ''); ?></span>
    </a>
<?php endif; ?>
  </li>
<?php endforeach; ?>
</ul>
