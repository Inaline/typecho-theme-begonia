<?php
/**
 * 发布热力图（对应 Hugo partials/post-heatmap.html）
 * 参数：posts（归档文章列表）、archive_path（归档页路径）、current_year（当前展示年份）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$posts = $vars['posts'] ?? begonia_placeholder_posts_ordered();
$archivePath = (string)($vars['archive_path'] ?? '');
$currentYear = (string)($vars['current_year'] ?? '');
$heatmap = begonia_heatmap($posts);
$total = $heatmap['total'];
$active = $heatmap['active'];
$longest = $heatmap['longest'];
?>
<section class="heatmap-card" aria-labelledby="heatmap-title">
  <header class="heatmap-head">
    <h2 class="heatmap-title" id="heatmap-title">
      <i class="fa-regular fa-calendar-check" aria-hidden="true"></i>
      <span>发布热力图</span>
    </h2>
    <p class="heatmap-summary">
<?php if ($total > 0): ?>
      近一年发布 <strong><?php echo $total; ?></strong> 篇 · 活跃 <?php echo $active; ?> 天 · 最长连续 <?php echo $longest; ?> 天
<?php else: ?>
      近一年暂无发布
<?php endif; ?>
    </p>
  </header>

  <div class="heatmap-scroll" data-heatmap-scroll>
    <div class="heatmap-months-row" aria-hidden="true">
      <span class="heatmap-corner"></span>
      <div class="heatmap-months">
<?php foreach ($heatmap['months'] as $label): ?>
        <span class="heatmap-month"><?php echo begonia_e($label); ?></span>
<?php endforeach; ?>
      </div>
    </div>

    <div class="heatmap-body">
      <div class="heatmap-weekdays" aria-hidden="true">
        <span>一</span><span></span><span>三</span><span></span><span>五</span><span></span><span></span>
      </div>
      <div class="heatmap-grid" role="group" aria-label="<?php echo begonia_attr($heatmap['summary']); ?>。有发布的日期可点击跳到时间线对应位置。">
<?php foreach ($heatmap['days'] as $day): ?>
<?php if (!$day['future'] && $day['count'] > 0): ?>
<?php
    $dayYear = substr((string)$day['date'], 0, 4);
    $dayHref = '#archive-' . $day['date'];
    if ($archivePath !== '' && $currentYear !== '' && $dayYear !== $currentYear) {
        // 热力图窗口跨年时，其他年份的格子先带参数切到对应年份，再定位到当天条目
        $sep = strpos($archivePath, '?') === false ? '?' : '&';
        $dayHref = $archivePath . $sep . 'archive_year=' . rawurlencode($dayYear) . $dayHref;
    }
?>
        <a class="heatmap-cell heatmap-cell--l<?php echo (int)$day['level']; ?>" href="<?php echo begonia_attr($dayHref); ?>" title="<?php echo begonia_attr($day['label']); ?>" aria-label="<?php echo begonia_attr($day['label']); ?>，跳到时间线对应位置" tabindex="-1"></a>
<?php else: ?>
        <span class="heatmap-cell heatmap-cell--l<?php echo (int)$day['level']; ?><?php echo $day['future'] ? ' is-future' : ''; ?>" aria-hidden="true"<?php echo $day['future'] ? '' : ' title="' . begonia_attr($day['label']) . '"'; ?>></span>
<?php endif; ?>
<?php endforeach; ?>
      </div>
    </div>
  </div>

  <div class="heatmap-legend" aria-hidden="true">
    <span>少</span>
<?php for ($level = 0; $level <= 4; $level++): ?>
    <span class="heatmap-cell heatmap-cell--l<?php echo $level; ?>"></span>
<?php endfor; ?>
    <span>多</span>
  </div>
</section>
