<?php
/**
 * 侧栏 · 博主信息卡（对应 Hugo partials/sidebar-profile.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$p = begonia_config('sidebar.profile', []);
if (empty($p['enable'])) {
    return;
}
$site = begonia_config('site', []);
$avatar = begonia_author_avatar();
$name = !empty($p['name']) ? $p['name'] : ($site['author'] ?? '');
$stats = begonia_query_stats();
$labels = [
    'rss'      => 'RSS',
    'email'    => '邮箱',
    'wechat'   => '微信',
    'bilibili' => 'Bilibili',
    'github'   => 'GitHub',
    'qq'       => 'QQ',
];
?>
<div class="sidebar-card sidebar-profile">
<?php if ($avatar): ?>  <img class="profile-avatar" src="<?php echo begonia_attr($avatar); ?>" alt="<?php echo begonia_attr($name); ?>" width="96" height="96" referrerpolicy="no-referrer">
<?php endif; ?>
<?php if ($name): ?>  <p class="profile-name"><?php echo begonia_e($name); ?></p>
<?php endif; ?>

  <div class="profile-stats">
    <div class="profile-stat">
      <span class="profile-stat-num"><?php echo begonia_format_number($stats['post_count']); ?></span>
      <span class="profile-stat-label">文章</span>
    </div>
    <div class="profile-stat">
      <span class="profile-stat-num"><?php echo begonia_format_number($stats['words']); ?></span>
      <span class="profile-stat-label">字数</span>
    </div>
    <div class="profile-stat">
      <span class="profile-stat-num" data-sidebar-stat="comments"><?php echo begonia_format_number($stats['total_comments'] ?? 0); ?></span>
      <span class="profile-stat-label">评论</span>
    </div>
  </div>

<?php if (!empty($p['socials'])): ?>
  <div class="profile-socials">
<?php foreach ($p['socials'] as $social):
    $socialName = $social['name'] ?? '';
    if (!isset($labels[$socialName])) {
        continue;
    }
    $label = $labels[$socialName];
    if (!empty($social['url'])):
        $href = $social['url'];
        if (strpos($href, '/') === 0) {
            $href = $href;
        }
        $ext = stripos($href, 'http') === 0;
?>
    <a class="social-link social-link--<?php echo begonia_attr($socialName); ?>" href="<?php echo begonia_attr($href); ?>"<?php echo $ext ? ' target="_blank" rel="noopener"' : ''; ?> title="<?php echo begonia_attr($label); ?>" aria-label="<?php echo begonia_attr($label); ?>"><?php echo begonia_icon(['name' => $socialName, 'size' => '1.05em']); ?></a>
<?php elseif (!empty($social['copy'])): ?>
    <button type="button" class="social-link social-link--<?php echo begonia_attr($socialName); ?>" data-copy="<?php echo begonia_attr($social['copy']); ?>" aria-label="复制<?php echo begonia_attr($label); ?>"><?php echo begonia_icon(['name' => $socialName, 'size' => '1.05em']); ?><span class="social-tip" aria-hidden="true">已复制</span></button>
<?php endif; ?>
<?php endforeach; ?>
  </div>
<?php endif; ?>
</div>
