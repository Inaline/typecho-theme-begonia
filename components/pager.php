<?php
/**
 * 分页导航（对应 Hugo partials/pager.html）
 * 参数：paginator = ['total'=>总页数,'current'=>当前页,'urls'=>[页码=>URL],'prev'=>URL|null,'next'=>URL|null]
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$p = $vars['paginator'] ?? null;
if (!$p || (int)($p['total'] ?? 1) <= 1) {
    return;
}
$total = (int)$p['total'];
$current = (int)($p['current'] ?? 1);
$urls = $p['urls'] ?? [];
$prev = $p['prev'] ?? null;
$next = $p['next'] ?? null;

$start = $current - 1;
if ($start < 2) {
    $start = 2;
}
$end = $current + 1;
if ($end > $total - 1) {
    $end = $total - 1;
}
?>
<nav class="pager" aria-label="分页">
<?php if ($prev): ?>
  <a class="pager-link pager-link--step" href="<?php echo begonia_attr($prev); ?>" rel="prev" aria-label="上一页">
    <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
  </a>
<?php endif; ?>
<?php
$prevShown = 0;
for ($n = 1; $n <= $total; $n++):
    if (!($n === 1 || $n === $total || ($n >= $start && $n <= $end))) {
        continue;
    }
    if ($n - $prevShown > 1):
?>
  <span class="pager-ellipsis" aria-hidden="true">…</span>
<?php endif; ?>
<?php if ($n === $current): ?>
  <span class="pager-link is-current" aria-current="page"><?php echo $n; ?></span>
<?php else: ?>
  <a class="pager-link" href="<?php echo begonia_attr($urls[$n] ?? '#'); ?>"><?php echo $n; ?></a>
<?php endif; ?>
<?php $prevShown = $n; endfor; ?>
<?php if ($next): ?>
  <a class="pager-link pager-link--step" href="<?php echo begonia_attr($next); ?>" rel="next" aria-label="下一页">
    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
  </a>
<?php endif; ?>
</nav>
