<?php
/**
 * 后台「Begonia → 主题设置」页面视图
 *
 * 由 core/admin.php 的 begonia_admin_handle_settings() 引入，作用域内已有
 * $options / $user / $security / $menu / $request / $response / $schema / $values / $formAction。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$adminDir = __TYPECHO_ROOT_DIR__ . '/admin/';
require $adminDir . 'header.php';
require $adminDir . 'menu.php';

$groupKeys = array_keys($schema);
$firstGroupKey = $groupKeys ? (string)$groupKeys[0] : '';
$pages = begonia_theme_custom_pages();
$carouselPosts = begonia_theme_carousel_posts();
?>

<main class="main begonia-admin-settings">
    <div class="body container">
        <?php require $adminDir . 'page-title.php'; ?>
        <div data-begonia-settings>
            <div class="begonia-settings-layout" role="main">
                <aside class="begonia-settings-sidebar">
                    <nav class="begonia-settings-nav" aria-label="主题设置分组">
<?php foreach ($schema as $groupKey => $group): ?>
<?php $isActive = (string)$groupKey === $firstGroupKey; ?>
                        <a class="begonia-settings-tab<?php echo $isActive ? ' is-active' : ''; ?>"
                           id="<?php echo begonia_attr('begonia-tab-' . $groupKey); ?>"
                           href="<?php echo begonia_attr('#begonia-panel-' . $groupKey); ?>"
                           data-begonia-tab="<?php echo begonia_attr($groupKey); ?>"
                           aria-controls="<?php echo begonia_attr('begonia-panel-' . $groupKey); ?>"<?php echo $isActive ? ' aria-current="true"' : ''; ?>><?php echo begonia_e($group['title']); ?></a>
<?php endforeach; ?>
                    </nav>
                </aside>
                <form class="begonia-settings-form" action="<?php echo begonia_attr($formAction); ?>" method="post">
                    <div class="begonia-settings-panels">
<?php foreach ($schema as $groupKey => $group): ?>
<?php $isActive = (string)$groupKey === $firstGroupKey; ?>
                        <section class="begonia-settings-panel<?php echo $isActive ? ' is-active' : ''; ?>"
                                 id="<?php echo begonia_attr('begonia-panel-' . $groupKey); ?>"
                                 data-begonia-panel="<?php echo begonia_attr($groupKey); ?>"
                                 aria-labelledby="<?php echo begonia_attr('begonia-tab-' . $groupKey); ?>"<?php echo $isActive ? '' : ' hidden'; ?>>
                            <h3 class="begonia-admin-group"><?php echo begonia_e($group['title']); ?></h3>
<?php if (($group['type'] ?? '') === 'about'): ?>
<?php $about = begonia_about_info(); ?>
                            <div class="begonia-about">
                                <div class="begonia-about-header">
                                    <img class="begonia-about-logo" src="<?php echo begonia_attr(begonia_theme_url($about['logo'])); ?>" alt="<?php echo begonia_attr($about['name']); ?>" width="617" height="170">
                                    <span class="begonia-about-version">v<?php echo begonia_e($about['version']); ?></span>
                                </div>
                                <p class="begonia-about-desc"><?php echo begonia_e($about['description']); ?></p>
                                <ul class="begonia-about-list">
                                    <li>
                                        <span class="begonia-about-label">主题名称</span>
                                        <span class="begonia-about-value"><?php echo begonia_e($about['name']); ?></span>
                                    </li>
                                    <li>
                                        <span class="begonia-about-label">版本</span>
                                        <span class="begonia-about-value"><?php echo begonia_e($about['version']); ?></span>
                                    </li>
                                    <li>
                                        <span class="begonia-about-label">作者</span>
                                        <a class="begonia-about-value" href="<?php echo begonia_attr($about['homepage']); ?>" target="_blank" rel="noopener noreferrer"><?php echo begonia_e($about['author']); ?></a>
                                    </li>
                                    <li>
                                        <span class="begonia-about-label">GitHub</span>
                                        <a class="begonia-about-value" href="<?php echo begonia_attr($about['github']); ?>" target="_blank" rel="noopener noreferrer"><?php echo begonia_e($about['github']); ?></a>
                                    </li>
                                    <li>
                                        <span class="begonia-about-label">开源协议</span>
                                        <a class="begonia-about-value" href="<?php echo begonia_attr($about['license_url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo begonia_e($about['license']); ?></a>
                                    </li>
                                </ul>
                            </div>
<?php else: ?>
<?php foreach ($group['fields'] as $key => $field): ?>
<?php
    $id = 'begonia-' . $key;
    $value = $values[$key] ?? '';
    if ($key === 'hero_initial_cover' && trim((string)$value) === 'random') {
        // 内部默认值 random 不展示给用户，留空即随机
        $value = '';
    }
    $type = $field['type'];
?>
<?php $logoImageFieldKeys = ['header_logo_image', 'header_logo_image_dark']; ?>
<?php $isLogoImageField = in_array($key, $logoImageFieldKeys, true); ?>
<?php $logoImageHidden = $isLogoImageField && (string)($values['header_logo_type'] ?? 'text') !== 'image'; ?>
                            <ul class="typecho-option" id="typecho-option-item-<?php echo begonia_attr($key); ?>"<?php echo $isLogoImageField ? ' data-begonia-logo-image' . ($logoImageHidden ? ' hidden' : '') : ''; ?>>
                                <li>
<?php if ($type === 'toggle'): ?>
                                    <label class="typecho-label"><?php echo begonia_e($field['label']); ?></label>
<?php $checked = !empty($value); ?>
                                    <span>
                                        <input id="<?php echo begonia_attr($id . '-1'); ?>" name="<?php echo begonia_attr($key); ?>" type="radio" value="1"<?php echo $checked ? ' checked' : ''; ?> />
                                        <label for="<?php echo begonia_attr($id . '-1'); ?>">开启</label>
                                    </span>
                                    <span>
                                        <input id="<?php echo begonia_attr($id . '-0'); ?>" name="<?php echo begonia_attr($key); ?>" type="radio" value="0"<?php echo $checked ? '' : ' checked'; ?> />
                                        <label for="<?php echo begonia_attr($id . '-0'); ?>">关闭</label>
                                    </span>
<?php else: ?>
                                    <label class="typecho-label"<?php echo ($type === 'menu' || $type === 'carousel' || $type === 'socials' || $type === 'links') ? '' : ' for="' . begonia_attr($id) . '"'; ?>><?php echo begonia_e($field['label']); ?></label>
<?php if ($type === 'lines'): ?>
<?php $lines = is_array($value) ? implode("\n", $value) : (string)$value; ?>
                                    <textarea id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($key); ?>" class="w-100" rows="<?php echo (int)($field['rows'] ?? 4); ?>"><?php echo begonia_e($lines); ?></textarea>
<?php elseif ($type === 'textarea'): ?>
                                    <textarea id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($key); ?>" class="w-100" rows="<?php echo (int)($field['rows'] ?? 5); ?>"><?php echo begonia_e(is_array($value) ? '' : (string)$value); ?></textarea>
<?php elseif ($type === 'number'): ?>
                                    <input id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($key); ?>" type="number" class="text" value="<?php echo begonia_attr((string)(int)$value); ?>" min="<?php echo (int)($field['min'] ?? 0); ?>" step="<?php echo (int)($field['step'] ?? 1); ?>" />
<?php elseif ($type === 'select'): ?>
                                    <select id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($key); ?>"<?php echo $key === 'header_logo_type' ? ' data-begonia-logo-type' : ''; ?>>
<?php foreach (($field['options'] ?? []) as $optionValue => $optionLabel): ?>
                                        <option value="<?php echo begonia_attr((string)$optionValue); ?>"<?php echo (string)$value === (string)$optionValue ? ' selected' : ''; ?>><?php echo begonia_e($optionLabel); ?></option>
<?php endforeach; ?>
                                    </select>
<?php elseif ($type === 'datetime_local'): ?>
                                    <input id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($key); ?>" type="datetime-local" class="text" step="60" value="<?php echo begonia_attr(begonia_datetime_local_input_value(is_array($value) ? '' : (string)$value)); ?>" />
<?php elseif ($type === 'menu'): ?>
<?php
    $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
    $menuJson = json_encode(is_array($value) ? $value : [], $jsonFlags);
    $pagesJson = json_encode(array_values($pages), $jsonFlags);
?>
                                    <div class="begonia-menu-editor" data-begonia-menu-editor>
                                        <div class="begonia-menu-list" data-begonia-menu-list></div>
                                        <p class="begonia-menu-empty" data-begonia-menu-empty>暂无菜单项，点击下方按钮添加。</p>
                                        <button type="button" class="btn" data-begonia-menu-add>添加菜单项</button>
                                        <datalist id="begonia-menu-icon-list">
<?php foreach (begonia_theme_icon_suggestions() as $iconOption): ?>
                                            <option value="<?php echo begonia_attr($iconOption); ?>"></option>
<?php endforeach; ?>
                                        </datalist>
                                    </div>
                                    <input type="hidden" id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($key); ?>" value="<?php echo begonia_attr($menuJson); ?>" data-begonia-menu-input />
                                    <script type="application/json" data-begonia-pages><?php echo $pagesJson; ?></script>
<?php elseif ($type === 'carousel'): ?>
<?php
    $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
    $carouselJson = json_encode(is_array($value) ? array_values($value) : [], $jsonFlags);
    $carouselPostsJson = json_encode(array_values($carouselPosts), $jsonFlags);
?>
                                    <div class="begonia-menu-editor" data-begonia-carousel-editor>
                                        <div class="begonia-menu-list" data-begonia-carousel-list></div>
                                        <p class="begonia-menu-empty" data-begonia-carousel-empty>暂无轮播项，点击下方按钮添加。</p>
                                        <button type="button" class="btn" data-begonia-carousel-add>添加轮播项</button>
                                    </div>
                                    <input type="hidden" id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($key); ?>" value="<?php echo begonia_attr($carouselJson); ?>" data-begonia-carousel-input />
                                    <script type="application/json" data-begonia-carousel-posts><?php echo $carouselPostsJson; ?></script>
<?php elseif ($type === 'socials'): ?>
<?php
    $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
    $socialsJson = json_encode(begonia_theme_socials_normalize(is_array($value) ? $value : []), $jsonFlags);
    $socialPlatformsJson = json_encode($field['platforms'] ?? begonia_theme_social_platforms(), $jsonFlags);
?>
                                    <div class="begonia-menu-editor" data-begonia-socials-editor>
                                        <div class="begonia-menu-list" data-begonia-socials-list></div>
                                        <p class="begonia-menu-empty" data-begonia-socials-empty>暂无社交链接，点击下方按钮添加。</p>
                                        <button type="button" class="btn" data-begonia-socials-add>添加社交链接</button>
                                    </div>
                                    <input type="hidden" id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($key); ?>" value="<?php echo begonia_attr($socialsJson); ?>" data-begonia-socials-input />
                                    <script type="application/json" data-begonia-socials-platforms><?php echo $socialPlatformsJson; ?></script>
<?php elseif ($type === 'links'): ?>
<?php
    $jsonFlags = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE;
    $footerLinksJson = json_encode(begonia_theme_footer_links_normalize(is_array($value) ? $value : []), $jsonFlags);
    $fixedFooterLinksJson = json_encode(begonia_theme_footer_fixed_links(), $jsonFlags);
?>
                                    <div class="begonia-menu-editor" data-begonia-links-editor>
                                        <div class="begonia-menu-list" data-begonia-links-list></div>
                                        <p class="begonia-menu-empty" data-begonia-links-empty>暂无其他链接，点击下方按钮添加。</p>
                                        <button type="button" class="btn" data-begonia-links-add>添加链接</button>
                                    </div>
                                    <input type="hidden" id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($key); ?>" value="<?php echo begonia_attr($footerLinksJson); ?>" data-begonia-links-input />
                                    <script type="application/json" data-begonia-links-fixed><?php echo $fixedFooterLinksJson; ?></script>
<?php else: ?>
                                    <input id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($key); ?>" type="text" class="w-100" value="<?php echo begonia_attr(is_array($value) ? '' : (string)$value); ?>"<?php echo $key === 'hero_initial_cover' ? ' placeholder="留空随机"' : ''; ?> />
<?php endif; ?>
<?php endif; ?>
<?php if (!empty($field['description'])): ?>
                                    <p class="description"><?php echo begonia_e($field['description']); ?></p>
<?php endif; ?>
                                </li>
                            </ul>
<?php endforeach; ?>
                            <ul class="typecho-option typecho-option-submit">
                                <li>
                                    <button type="submit" class="btn primary">保存设置</button>
                                </li>
                            </ul>
<?php endif; ?>
                        </section>
<?php endforeach; ?>
                    </div>
                </form>
            </div>
        </div>
        <noscript>
            <style>.begonia-settings-panel{display:block!important}.begonia-settings-panel[hidden]{display:block!important}</style>
        </noscript>
    </div>
</main>

<?php
$iconScriptUrl = begonia_admin_asset_url('icon-picker.js');
$scriptUrl = begonia_admin_asset_url('theme-settings.js');
?>
<script src="<?php echo begonia_attr($iconScriptUrl); ?>" defer></script>
<script src="<?php echo begonia_attr($scriptUrl); ?>" defer></script>
<?php
require $adminDir . 'copyright.php';
require $adminDir . 'common-js.php';
require $adminDir . 'form-js.php';
require $adminDir . 'footer.php';
