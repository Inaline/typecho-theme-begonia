<?php
/**
 * 后台「Begonia → 功能设置」页面视图
 *
 * 由 core/admin.php 的 begonia_admin_handle_features() 引入，作用域内已有
 * $options / $user / $security / $menu / $request / $response / $schema / $values / $formAction。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$adminDir = __TYPECHO_ROOT_DIR__ . '/admin/';
require $adminDir . 'header.php';
require $adminDir . 'menu.php';

$groupKeys = array_keys($schema);
$firstGroupKey = $groupKeys ? (string)$groupKeys[0] : '';
$sampleMomentCid = '1006';
$sampleMomentDatetime = '2026-12-20-14-30';
?>

<main class="main begonia-admin-settings">
    <div class="body container">
        <?php require $adminDir . 'page-title.php'; ?>
        <div data-begonia-settings>
            <div class="begonia-settings-layout" role="main">
                <aside class="begonia-settings-sidebar">
                    <nav class="begonia-settings-nav" aria-label="功能设置分组">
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
<?php foreach ($group['fields'] as $key => $field): ?>
<?php
    $id = 'begonia-' . $key;
    $type = $field['type'];
    $rawValue = array_key_exists($key, $values) ? $values[$key] : '';
    $isPatternPicker = in_array($type, ['moment_link', 'link_picker', 'robots'], true);
    $isRoleLabels = ($type === 'role_labels');
    $isToggle = ($type === 'toggle');
    $isChoice = ($type === 'choice');
    $isPageSelect = ($type === 'page_select');
    $isNumber = ($type === 'number' || $type === 'priority');
    $value = ($isRoleLabels || is_array($rawValue)) ? '' : (string)$rawValue;
    $roleLabels = $isRoleLabels && is_array($rawValue) ? $rawValue : [];
    $toggleChecked = $rawValue === '1' || $rawValue === 1 || $rawValue === true;
    $presets = isset($field['presets']) && is_array($field['presets']) ? $field['presets'] : [];
    $modeName = isset($field['mode_name']) ? (string)$field['mode_name'] : ($key . '_mode');
    $customName = isset($field['custom_name']) ? (string)$field['custom_name'] : ($key . '_custom');
    $customValue = isset($values[$customName]) && is_scalar($values[$customName]) ? (string)$values[$customName] : $value;
    $isPreset = isset($presets[$value]);
    $previewPath = strtr($value, [
        '{cid}'      => $sampleMomentCid,
        '{datetime}' => $sampleMomentDatetime,
    ]);
?>
                            <ul class="typecho-option" id="typecho-option-item-<?php echo begonia_attr($key); ?>">
                                <li>
                                    <label class="typecho-label"<?php echo ($isPatternPicker || $isToggle || $isRoleLabels || $isChoice) ? '' : ' for="' . begonia_attr($id) . '"'; ?>><?php echo begonia_e($field['label']); ?></label>
<?php if ($isPatternPicker): ?>
                                    <div class="begonia-pattern-picker" data-begonia-pattern-picker>
<?php foreach ($presets as $pattern => $presetLabel): ?>
                                        <label class="begonia-pattern-option<?php echo $value === (string)$pattern ? ' is-checked' : ''; ?>">
                                            <input type="radio" name="<?php echo begonia_attr($modeName); ?>" value="<?php echo begonia_attr($pattern); ?>"<?php echo $value === (string)$pattern ? ' checked' : ''; ?> />
                                            <span class="begonia-pattern-label"><?php echo begonia_e($presetLabel); ?></span>
<?php if ($type !== 'robots'): ?>
                                            <code class="begonia-pattern-code"><?php echo begonia_e($pattern); ?></code>
<?php endif; ?>
                                        </label>
<?php endforeach; ?>
                                        <label class="begonia-pattern-option<?php echo $isPreset ? '' : ' is-checked'; ?>">
                                            <input type="radio" name="<?php echo begonia_attr($modeName); ?>" value="custom"<?php echo $isPreset ? '' : ' checked'; ?> />
                                            <span class="begonia-pattern-label">自定义</span>
                                        </label>
                                        <div class="begonia-pattern-custom-row" data-begonia-pattern-custom-row>
<?php if ($type === 'robots'): ?>
                                            <textarea id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($customName); ?>" class="w-100 mono" rows="<?php echo (int)($field['rows'] ?? 10); ?>" placeholder="在此填写内容"><?php echo begonia_e($customValue); ?></textarea>
<?php else: ?>
                                            <input id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($customName); ?>" type="text" class="w-100 mono" value="<?php echo begonia_attr($customValue); ?>" placeholder="<?php echo begonia_attr($field['placeholder'] ?? ''); ?>" autocomplete="off" />
<?php endif; ?>
                                        </div>
<?php if ($type === 'moment_link'): ?>
                                        <p class="begonia-pattern-preview" data-begonia-moment-preview data-sample-cid="<?php echo begonia_attr($sampleMomentCid); ?>" data-sample-datetime="<?php echo begonia_attr($sampleMomentDatetime); ?>">示例：<code><?php echo begonia_e($previewPath); ?></code></p>
<?php endif; ?>
                                    </div>
<?php elseif ($isNumber): ?>
                                    <input id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($key); ?>" type="number" class="text" value="<?php echo begonia_attr($value); ?>"<?php if (isset($field['min'])): ?> min="<?php echo begonia_attr((string)$field['min']); ?>"<?php endif; ?><?php if (isset($field['max'])): ?> max="<?php echo begonia_attr((string)$field['max']); ?>"<?php endif; ?> step="<?php echo begonia_attr((string)($field['step'] ?? 1)); ?>" />
<?php elseif ($isToggle): ?>
                                    <span>
                                        <input id="<?php echo begonia_attr($id . '-1'); ?>" name="<?php echo begonia_attr($key); ?>" type="radio" value="1"<?php echo $toggleChecked ? ' checked' : ''; ?> />
                                        <label for="<?php echo begonia_attr($id . '-1'); ?>">开启</label>
                                    </span>
                                    <span>
                                        <input id="<?php echo begonia_attr($id . '-0'); ?>" name="<?php echo begonia_attr($key); ?>" type="radio" value="0"<?php echo $toggleChecked ? '' : ' checked'; ?> />
                                        <label for="<?php echo begonia_attr($id . '-0'); ?>">关闭</label>
                                    </span>
<?php elseif ($isChoice): ?>
<?php $choices = isset($field['options']) && is_array($field['options']) ? $field['options'] : []; ?>
                                    <div class="begonia-choice-group" data-begonia-choice-group role="radiogroup" aria-label="<?php echo begonia_attr($field['label']); ?>">
<?php foreach ($choices as $choiceValue => $choiceLabel): ?>
<?php $choiceId = $id . '-' . $choiceValue; $choiceChecked = ($value === (string)$choiceValue); ?>
                                        <label class="begonia-choice-option<?php echo $choiceChecked ? ' is-checked' : ''; ?>" for="<?php echo begonia_attr($choiceId); ?>">
                                            <input id="<?php echo begonia_attr($choiceId); ?>" name="<?php echo begonia_attr($key); ?>" type="radio" value="<?php echo begonia_attr((string)$choiceValue); ?>"<?php echo $choiceChecked ? ' checked' : ''; ?> />
                                            <span><?php echo begonia_e((string)$choiceLabel); ?></span>
                                        </label>
<?php endforeach; ?>
                                    </div>
<?php elseif ($isRoleLabels): ?>
<?php $roles = isset($field['roles']) && is_array($field['roles']) ? $field['roles'] : []; ?>
                                    <div class="begonia-role-labels" data-begonia-role-labels>
<?php foreach ($roles as $roleKey => $roleMeta): ?>
<?php
    $roleFieldId = $id . '-' . $roleKey;
    $roleValue = isset($roleLabels[$roleKey]) ? (string)$roleLabels[$roleKey] : (string)($roleMeta['default'] ?? '');
?>
                                        <div class="begonia-role-row">
                                            <label class="begonia-role-name" for="<?php echo begonia_attr($roleFieldId); ?>">
                                                <span class="begonia-role-title"><?php echo begonia_e((string)($roleMeta['name'] ?? $roleKey)); ?></span>
<?php if (!empty($roleMeta['note'])): ?>
                                                <span class="begonia-role-note"><?php echo begonia_e((string)$roleMeta['note']); ?></span>
<?php endif; ?>
                                            </label>
                                            <input id="<?php echo begonia_attr($roleFieldId); ?>" name="<?php echo begonia_attr($key . '[' . $roleKey . ']'); ?>" type="text" class="text" value="<?php echo begonia_attr($roleValue); ?>" placeholder="留空不显示" maxlength="12" autocomplete="off" />
                                        </div>
<?php endforeach; ?>
                                    </div>
<?php elseif ($isPageSelect): ?>
<?php
    $pageOptions = isset($field['options']) && is_array($field['options']) ? $field['options'] : [];
    if ($value !== '' && !isset($pageOptions[$value])) {
        $pageOptions[$value] = '当前页面不可用，请重新选择';
    }
?>
                                    <select id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($key); ?>" class="w-100">
<?php foreach ($pageOptions as $optionValue => $optionLabel): ?>
                                        <option value="<?php echo begonia_attr((string)$optionValue); ?>"<?php echo (string)$optionValue === $value ? ' selected' : ''; ?>><?php echo begonia_e((string)$optionLabel); ?></option>
<?php endforeach; ?>
                                    </select>
<?php else: ?>
<?php $suggestions = isset($field['suggestions']) && is_array($field['suggestions']) ? $field['suggestions'] : []; ?>
                                    <input id="<?php echo begonia_attr($id); ?>" name="<?php echo begonia_attr($key); ?>" type="text" class="w-100" value="<?php echo begonia_attr($value); ?>" placeholder="<?php echo begonia_attr($field['placeholder'] ?? ''); ?>" autocomplete="off"<?php echo $suggestions ? ' list="' . begonia_attr($id . '-suggestions') . '"' : ''; ?> />
<?php if ($suggestions): ?>
                                    <datalist id="<?php echo begonia_attr($id . '-suggestions'); ?>">
<?php foreach ($suggestions as $suggestionValue => $suggestionLabel): ?>
                                        <option value="<?php echo begonia_attr((string)$suggestionValue); ?>"><?php echo begonia_e((string)$suggestionLabel); ?></option>
<?php endforeach; ?>
                                    </datalist>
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
$tabScriptUrl = begonia_admin_asset_url('theme-settings.js');
$featureScriptUrl = begonia_admin_asset_url('feature-settings.js');
?>
<script src="<?php echo begonia_attr($tabScriptUrl); ?>" defer></script>
<script src="<?php echo begonia_attr($featureScriptUrl); ?>" defer></script>
<?php
require $adminDir . 'copyright.php';
require $adminDir . 'common-js.php';
require $adminDir . 'form-js.php';
require $adminDir . 'footer.php';
