<?php
/**
 * 提示块（对应 Hugo partials/notice.html）
 * 参数：
 *   type   类型 note / tip / important / warning / caution，未知回退 note
 *   title  null（或未传）时使用类型中文名；字符串按已渲染 HTML 输出；空串隐藏标题行
 *   icon   可选的 Font Awesome 类名，覆盖类型默认图标
 *   body   已渲染的正文 HTML，可空
 *
 * GFM Alerts 渲染钩子与后续 notice 短代码共用本组件。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$meta = begonia_notice_meta((string)($vars['type'] ?? 'note'));
$type = $meta['type'];
$icon = isset($vars['icon']) && trim((string)$vars['icon']) !== ''
    ? trim((string)$vars['icon'])
    : $meta['icon'];

$showTitle = true;
if (array_key_exists('title', $vars) && $vars['title'] !== null) {
    $titleHtml = (string)$vars['title'];
    if ($titleHtml === '') {
        $showTitle = false;
    }
} else {
    $titleHtml = begonia_e($meta['label']);
}

$body = isset($vars['body']) ? (string)$vars['body'] : '';
?>
<div class="md-notice md-notice--<?php echo begonia_attr($type); ?>" role="note">
<?php if ($showTitle): ?>
  <p class="md-notice-title">
    <i class="<?php echo begonia_attr($icon); ?>" aria-hidden="true"></i>
    <span><?php echo $titleHtml; ?></span>
  </p>
<?php endif; ?>
<?php if ($body !== ''): ?>
  <div class="md-notice-body">
    <?php echo $body; ?>
  </div>
<?php endif; ?>
</div>
