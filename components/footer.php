<?php
/**
 * 页脚六行（对应 Hugo partials/footer.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
$f = begonia_config('footer', []);
$site = begonia_config('site', []);
$year = (int)begonia_timestamp_datetime(time())->format('Y');
// 建站时间（留空或无效时回退到网站搭建时间），供运行时长与版权起始年份共用
$siteStart = begonia_footer_start_timestamp($f['since'] ?? '');

$coverURLs = [];
if (!empty($page['show_footer_cover'])) {
    $coverURLs = begonia_cover_pool();
}

$footerClass = 'site-footer' . (!empty($page['footer_plain']) ? ' site-footer--plain' : '');

$siteStats = [
    'today_visitors' => 0,
    'today_views'    => 0,
    'total_visitors' => 0,
    'total_views'    => 0,
];
if (!empty($f['stats'])) {
    try {
        $siteStats = begonia_stats_summary();
    } catch (\Throwable $e) {
        // 统计表不可用时不影响页面渲染，由前端脚本稍后重试
    }
}
?>
<footer class="<?php echo $footerClass; ?>"<?php if ($coverURLs): ?> data-footer-covers="<?php echo begonia_attr(implode(' ', $coverURLs)); ?>"<?php endif; ?>>
  <div class="container">

<?php
$filings = [];
foreach (($f['filings'] ?? []) as $item) {
    if (!empty($item['text'])) {
        $filings[] = $item;
    }
}
if ($filings):
?>
    <p class="footer-line">
<?php foreach ($filings as $i => $item): ?>
<?php if ($i): ?><span class="footer-sep">|</span><?php endif; ?>
<?php begonia_component('footer-link.php', ['text' => $item['text'], 'url' => $item['url'] ?? '']); ?>
<?php endforeach; ?>
    </p>
<?php endif; ?>

<?php if (!empty($f['powered_by'])): ?>
    <p class="footer-line">
      Powered by <a class="footer-link" href="https://typecho.org/" target="_blank" rel="noopener">Typecho</a>
      &amp; theme <a class="footer-link" href="https://github.com/Inaline/typecho-theme-begonia" target="_blank" rel="noopener">Begonia</a>
    </p>
<?php endif; ?>

<?php if (!empty($f['stats'])): ?>
    <p class="footer-line">
      <span class="footer-stat">今日访客: <span class="footer-num" data-footer-stat="today-visitors"><?php echo begonia_format_number($siteStats['today_visitors'], false); ?></span></span>
      <span class="footer-sep">|</span>
      <span class="footer-stat">今日访问: <span class="footer-num" data-footer-stat="today-views"><?php echo begonia_format_number($siteStats['today_views'], false); ?></span></span>
      <span class="footer-sep">|</span>
      <span class="footer-stat">累计访客: <span class="footer-num" data-footer-stat="total-visitors"><?php echo begonia_format_number($siteStats['total_visitors'], false); ?></span></span>
      <span class="footer-sep">|</span>
      <span class="footer-stat">累计访问: <span class="footer-num" data-footer-stat="total-views"><?php echo begonia_format_number($siteStats['total_views'], false); ?></span></span>
    </p>
<?php endif; ?>

<?php if ($siteStart > 0):
    $elapsed = time() - $siteStart;
    if ($elapsed < 0) {
        $elapsed = 0;
    }
?>
    <p class="footer-line" data-uptime-start="<?php echo (int)$siteStart; ?>">
      本站已流畅运行
      <span class="footer-num" data-uptime-part="days"><?php echo intdiv($elapsed, 86400); ?></span> 天
      <span class="footer-num" data-uptime-part="hours"><?php echo intdiv($elapsed % 86400, 3600); ?></span> 小时
      <span class="footer-num" data-uptime-part="minutes"><?php echo intdiv($elapsed % 3600, 60); ?></span> 分
      <span class="footer-num" data-uptime-part="seconds"><?php echo $elapsed % 60; ?></span> 秒
    </p>
<?php endif; ?>

<?php
// 底部链接行：固定 RSS / Sitemap 在前，其后追加主题设置「页脚 → 更多链接」中的自定义链接
$footerLinks = begonia_theme_footer_links($f['links'] ?? []);
if ($footerLinks):
?>
    <p class="footer-line">
<?php foreach ($footerLinks as $i => $item): ?>
<?php if ($i): ?><span class="footer-sep">|</span><?php endif; ?>
<?php begonia_component('footer-link.php', ['text' => $item['name'], 'url' => $item['url'] ?? '']); ?>
<?php endforeach; ?>
    </p>
<?php endif; ?>

<?php
// 主题设置「自定义 HTML → 页脚链接下方 HTML」：放在 RSS | Sitemap 链接下方
$footerLinksHtml = (string)begonia_config('custom_html.footer_links', '');
if (trim($footerLinksHtml) !== '') {
    echo $footerLinksHtml . "\n";
}
?>

<?php
$copyrightStartYear = 0;
if ($siteStart > 0) {
    $copyrightStartYear = (int)begonia_timestamp_datetime($siteStart)->format('Y');
}
if ($copyrightStartYear <= 0 && !empty($f['copyright_since'])) {
    $copyrightStartYear = (int)$f['copyright_since'];
}
$copyrightYear = ($copyrightStartYear > 0 && $copyrightStartYear < $year)
    ? $copyrightStartYear . '-' . $year
    : (string)$year;
$copyrightTemplate = trim((string)($f['copyright'] ?? ''));
if ($copyrightTemplate === '') {
    $copyrightTemplate = 'Copyright {year} {site}. All Rights Reserved.';
}
$siteUrl = (string)($site['base_url'] ?? '/');
$siteTitle = (string)($site['title'] ?? '');
$copyrightParts = preg_split('/(\{year\}|\{site\})/', $copyrightTemplate, -1, PREG_SPLIT_DELIM_CAPTURE);
if (!is_array($copyrightParts)) {
    $copyrightParts = [$copyrightTemplate];
}
$copyrightHtml = '';
foreach ($copyrightParts as $part) {
    if ($part === '{year}') {
        $copyrightHtml .= begonia_e($copyrightYear);
    } elseif ($part === '{site}') {
        $copyrightHtml .= '<a class="footer-link footer-site" href="' . begonia_attr($siteUrl) . '">' . begonia_e($siteTitle) . '</a>';
    } else {
        $copyrightHtml .= begonia_e($part);
    }
}
?>
    <p class="footer-line">
      <?php echo $copyrightHtml; ?>

    </p>

  </div>
</footer>
<?php
// 主题设置「自定义 HTML → 页脚 HTML」：放在 </footer> 闭合标签之后
$customFooterHtml = (string)begonia_config('custom_html.footer', '');
if (trim($customFooterHtml) !== '') {
    echo "\n" . $customFooterHtml . "\n";
}
?>

