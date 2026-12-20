<?php
/**
 * 整页背景：固定封面图层 + 压暗遮罩（对应 Hugo partials/page-background.html）
 * 渲染在 #swup-page-bg 内；仅首页与分类 / 标签词条页使用。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
$covers = begonia_cover_pool();

$initial = 0;
$random = false;
$initialSetting = trim((string)begonia_config('hero.initial_cover', ''));
if ($covers) {
    if ($initialSetting === '' || $initialSetting === 'random') {
        // 留空或填写 random 时，每次打开随机显示一张封面
        $random = true;
        $initial = random_int(0, count($covers) - 1);
    } else {
        $want = ltrim($initialSetting, '/');
        foreach ($covers as $i => $img) {
            if (ltrim((string)$img, '/') === $want) {
                $initial = $i;
                break;
            }
        }
    }
}
$kind = $page['page_bg_kind'] ?? 'home';
?>
<div class="page-bg" data-page-bg="<?php echo $kind === 'home' ? 'home' : 'term'; ?>"<?php echo $random ? ' data-cover-random="true"' : ''; ?>>
<?php foreach ($covers as $i => $img): ?>
  <div class="page-bg-layer<?php echo $i === $initial ? ' is-active' : ''; ?>" data-cover="<?php echo begonia_attr($img); ?>" style="background-image: url('<?php echo begonia_attr($img); ?>')"></div>
<?php endforeach; ?>
</div>
