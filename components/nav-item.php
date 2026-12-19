<?php
/**
 * 导航项递归渲染（对应 Hugo partials/nav-item.html）
 * 参数：item（菜单项数组）、level（1 为顶级，≥2 为下拉项）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$item = $vars['item'];
$level = (int)($vars['level'] ?? 1);
$children = $item['children'] ?? [];
$href = $item['url'] ?? '';
$name = $item['name'] ?? '';
$icon = $item['icon'] ?? '';
?>
<?php if ($level === 1): ?>
  <li class="nav-item<?php echo $children ? ' nav-item--has-children' : ''; ?>">
<?php if ($children): ?>
    <button type="button" class="nav-link nav-link--parent" aria-haspopup="true">
      <span class="nav-label">
<?php if ($icon): ?>        <i class="<?php echo begonia_attr($icon); ?> nav-icon" aria-hidden="true"></i>
<?php endif; ?>        <span class="nav-text"><?php echo begonia_e($name); ?></span>
        <i class="fa-solid fa-chevron-down nav-caret" aria-hidden="true"></i>
      </span>
    </button>
    <ul class="nav-dropdown">
<?php foreach ($children as $child): ?>
<?php begonia_component('nav-item.php', ['item' => $child, 'level' => 2, 'page' => $vars['page'] ?? null]); ?>
<?php endforeach; ?>
    </ul>
<?php else: ?>
    <a class="nav-link" href="<?php echo begonia_attr($href); ?>">
      <span class="nav-label">
<?php if ($icon): ?>        <i class="<?php echo begonia_attr($icon); ?> nav-icon" aria-hidden="true"></i>
<?php endif; ?>        <span class="nav-text"><?php echo begonia_e($name); ?></span>
      </span>
    </a>
<?php endif; ?>
  </li>
<?php else: ?>
  <li class="nav-dropdown-item<?php echo $children ? ' nav-dropdown-item--has-children' : ''; ?>">
<?php if ($children && $href): ?>
    <a class="nav-dropdown-link" href="<?php echo begonia_attr($href); ?>">
<?php if ($icon): ?>      <i class="<?php echo begonia_attr($icon); ?> nav-icon" aria-hidden="true"></i>
<?php endif; ?>      <span><?php echo begonia_e($name); ?></span>
      <i class="fa-solid fa-chevron-right nav-caret nav-caret--nested" aria-hidden="true"></i>
    </a>
<?php elseif ($children): ?>
    <button type="button" class="nav-dropdown-link" aria-haspopup="true">
<?php if ($icon): ?>      <i class="<?php echo begonia_attr($icon); ?> nav-icon" aria-hidden="true"></i>
<?php endif; ?>      <span><?php echo begonia_e($name); ?></span>
      <i class="fa-solid fa-chevron-right nav-caret nav-caret--nested" aria-hidden="true"></i>
    </button>
<?php else: ?>
    <a class="nav-dropdown-link" href="<?php echo begonia_attr($href); ?>">
<?php if ($icon): ?>      <i class="<?php echo begonia_attr($icon); ?> nav-icon" aria-hidden="true"></i>
<?php endif; ?>      <span><?php echo begonia_e($name); ?></span>
    </a>
<?php endif; ?>
<?php if ($children): ?>
    <ul class="nav-submenu">
<?php foreach ($children as $child): ?>
<?php begonia_component('nav-item.php', ['item' => $child, 'level' => $level + 1, 'page' => $vars['page'] ?? null]); ?>
<?php endforeach; ?>
    </ul>
<?php endif; ?>
  </li>
<?php endif; ?>
