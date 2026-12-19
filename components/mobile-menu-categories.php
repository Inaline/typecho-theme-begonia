<?php
/**
 * 移动端抽屉 · 分类列表（对应 Hugo partials/mobile-menu-categories.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'] ?? null;
$terms = begonia_query_categories();
$currentPath = (string)($page['canonical_path'] ?? '');
$currentTermSlug = (string)($page['term']['slug'] ?? '');
$postCategories = $page['post']['categories'] ?? [];

/**
 * 递归渲染分类列表（复用抽屉页面树的 data-menu-tree 展开交互）
 * 返回 [HTML, 是否包含当前激活项]，供父级展开与高亮。
 */
$renderCategoryItems = function (array $items, $level) use (&$renderCategoryItems, $currentPath, $currentTermSlug, $postCategories) {
    $html = '';
    $anyActive = false;
    foreach ($items as $term) {
        $icon = !empty($term['icon']) ? $term['icon'] : 'fa-regular fa-folder';
        $children = $term['children'] ?? [];
        $current = $currentPath !== '' && $currentPath === $term['url'];
        $ownActive = $current
            || ($currentTermSlug !== '' && $currentTermSlug === (string)$term['slug'])
            || in_array($term['title'], $postCategories, true);

        $childrenHtml = '';
        $childActive = false;
        if ($children) {
            list($childrenHtml, $childActive) = $renderCategoryItems($children, $level + 1);
        }
        $active = $ownActive || $childActive;
        if ($active) {
            $anyActive = true;
        }

        $activeClass = $active ? ' is-active' : '';
        $currentAttr = $current ? ' aria-current="page"' : '';

        if ($children) {
            $html .= '      <li class="mobile-menu-item mobile-menu-item--parent">' . "\n";
            $html .= '        <div class="mobile-menu-tree' . ($childActive ? ' is-expanded' : '') . '" data-menu-tree>' . "\n";
            $html .= '          <div class="mobile-menu-category-row' . $activeClass . '">' . "\n";
            $html .= '            <a class="mobile-menu-link mobile-menu-category-link' . $activeClass . '" href="' . begonia_attr($term['url']) . '"' . $currentAttr . '>' . "\n";
            $html .= '              <i class="' . begonia_attr($icon) . ' mobile-menu-icon" aria-hidden="true"></i>' . "\n";
            $html .= '              <span class="mobile-menu-label">' . begonia_e($term['title']) . '</span>' . "\n";
            $html .= '              <span class="mobile-menu-count">' . (int)$term['count'] . '</span>' . "\n";
            $html .= '            </a>' . "\n";
            $html .= '            <button type="button" class="mobile-menu-category-toggle" data-menu-tree-toggle aria-expanded="' . ($childActive ? 'true' : 'false') . '" aria-label="' . begonia_attr('展开或收起「' . $term['title'] . '」的子分类') . '">' . "\n";
            $html .= '              <i class="fa-solid fa-chevron-right mobile-menu-caret" aria-hidden="true"></i>' . "\n";
            $html .= '            </button>' . "\n";
            $html .= '          </div>' . "\n";
            $html .= '          <div class="mobile-menu-tree-body"' . ($childActive ? '' : ' inert') . '>' . "\n";
            $html .= '            <div class="mobile-menu-tree-inner">' . "\n";
            $html .= $childrenHtml;
            $html .= '            </div>' . "\n";
            $html .= '          </div>' . "\n";
            $html .= '        </div>' . "\n";
            $html .= '      </li>' . "\n";
        } else {
            $html .= '      <li class="mobile-menu-item">' . "\n";
            $html .= '        <a class="mobile-menu-link mobile-menu-category-link' . $activeClass . '" href="' . begonia_attr($term['url']) . '"' . $currentAttr . '>' . "\n";
            $html .= '          <i class="' . begonia_attr($icon) . ' mobile-menu-icon" aria-hidden="true"></i>' . "\n";
            $html .= '          <span class="mobile-menu-label">' . begonia_e($term['title']) . '</span>' . "\n";
            $html .= '          <span class="mobile-menu-count">' . (int)$term['count'] . '</span>' . "\n";
            $html .= '        </a>' . "\n";
            $html .= '      </li>' . "\n";
        }
    }
    $html = '<ul class="mobile-menu-list mobile-menu-list--level-' . (int)$level . ' mobile-menu-category-list">' . "\n"
        . $html . '  </ul>';
    return [$html, $anyActive];
};
?>
<?php if ($terms): ?>
<?php list($categoryListHtml) = $renderCategoryItems($terms, 1); ?>
  <?php echo $categoryListHtml; ?>
<?php else: ?>
  <p class="mobile-menu-empty">暂无分类</p>
<?php endif; ?>
