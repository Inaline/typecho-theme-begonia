<?php
/**
 * 归档页
 *
 * @package custom
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = begonia_page_archives();
$posts = begonia_placeholder_posts_ordered();

$categories = begonia_placeholder_categories();
$catMap = [];
foreach ($categories as $c) {
    $catMap[$c['title']] = $c;
}
$tags = begonia_placeholder_tags();
$tagMap = [];
foreach ($tags as $t) {
    $tagMap[$t['title']] = $t;
}

// 按年分组（年份倒序，年内保持发布日期倒序）
$groups = [];
foreach ($posts as $post) {
    $year = substr((string)$post['date_iso'], 0, 4);
    $groups[$year][] = $post;
}
krsort($groups);

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
begonia_component('archive-hero.php', []);
?>
  <div class="container container--wide layout layout--sidebar-flow archive-layout">
    <div class="layout-main">
<?php if ($posts): ?>
      <?php begonia_component('post-heatmap.php', []); ?>
      <div class="archive-card">
        <section class="archive-timeline" aria-label="文章归档时间线">
<?php foreach ($groups as $year => $yearPosts): ?>
          <section class="archive-year">
            <header class="archive-year-head">
              <h2 class="archive-year-title"><?php echo begonia_e($year); ?></h2>
              <span class="archive-year-count"><?php echo count($yearPosts); ?> 篇</span>
            </header>

            <ol class="archive-list">
<?php $seenDates = []; foreach ($yearPosts as $post):
    $dateKey = $post['date_iso'];
    $isFirstOfDay = !isset($seenDates[$dateKey]);
    $seenDates[$dateKey] = true;
    $categoryNames = $post['categories'] ?? [];
    $tagNames = $post['tags'] ?? [];
?>
              <li class="archive-item"<?php echo $isFirstOfDay ? ' id="archive-' . begonia_attr($dateKey) . '"' : ''; ?>>
                <time class="archive-date" datetime="<?php echo begonia_attr($dateKey); ?>"><?php echo date('m-d', strtotime($dateKey)); ?></time>
                <span class="archive-dot" aria-hidden="true"></span>
                <div class="archive-body">
                  <a class="archive-link" href="<?php echo begonia_attr($post['url']); ?>"><?php echo begonia_e($post['title']); ?></a>
<?php if ($categoryNames || $tagNames): ?>
                  <div class="archive-item-meta">
<?php if ($categoryNames): ?>
                    <span class="archive-taxonomy-group">
<?php foreach ($categoryNames as $ci => $name):
    $cat = $catMap[$name] ?? null;
    $icon = $cat['icon'] ?? 'fa-regular fa-folder';
    $href = $cat['url'] ?? '#';
?>
<?php if ($ci): ?><span class="archive-meta-sep">·</span><?php endif; ?>
                      <span class="archive-category">
                        <i class="<?php echo begonia_attr($icon); ?>" aria-hidden="true"></i>
                        <a href="<?php echo begonia_attr($href); ?>"><?php echo begonia_e($name); ?></a>
                      </span>
<?php endforeach; ?>
                    </span>
<?php endif; ?>
<?php if ($tagNames): ?>
                    <span class="archive-taxonomy-group archive-taxonomy-group--tags">
                      <i class="fa-solid fa-tags" aria-hidden="true"></i>
<?php foreach ($tagNames as $ti => $name):
    $href = $tagMap[$name]['url'] ?? '#';
?>
<?php if ($ti): ?><span class="archive-meta-sep">·</span><?php endif; ?>
                      <a href="<?php echo begonia_attr($href); ?>">#<?php echo begonia_e($name); ?></a>
<?php endforeach; ?>
                    </span>
<?php endif; ?>
                  </div>
<?php endif; ?>
                </div>
              </li>
<?php endforeach; ?>
            </ol>
          </section>
<?php endforeach; ?>
        </section>
      </div>
<?php else: ?>
      <p class="empty-hint">暂无文章</p>
<?php endif; ?>
    </div>
    <?php begonia_component('sidebar.php', ['page' => $page]); ?>
  </div>
<?php
begonia_component('page-end.php', ['page' => $page]);
