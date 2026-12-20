<?php
/**
 * 归档页
 *
 * @package custom
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$currentPage = null;
try {
    if (isset($this) && is_object($this)) {
        $currentPage = begonia_query_current_page($this);
    }
} catch (\Throwable $e) {
    $currentPage = null;
}
$page = begonia_page_archives($currentPage);

// 已发布文章（不含动态），按发布时间倒序
$posts = begonia_query_collect_posts(['pinned_first' => false]);

// 按年分组（年份倒序，年内保持发布日期倒序）
$groups = [];
foreach ($posts as $post) {
    $dateKey = (string)($post['date_iso'] ?? '');
    $year = substr($dateKey, 0, 4);
    if ($year === '') {
        continue;
    }
    $groups[$year][] = $post;
}
krsort($groups, SORT_NUMERIC);
$years = array_map('strval', array_keys($groups));

// 当前展示年份：优先取 URL 参数，无效或未指定时默认最新一年
$requestedYear = '';
if (isset($_GET['archive_year']) && is_scalar($_GET['archive_year'])) {
    $candidate = trim((string)$_GET['archive_year']);
    if (preg_match('/^\d{4}$/', $candidate)) {
        $requestedYear = $candidate;
    }
}
$currentYear = ($requestedYear !== '' && in_array($requestedYear, $years, true))
    ? $requestedYear
    : ($years[0] ?? '');
$yearPosts = $currentYear !== '' ? ($groups[(int)$currentYear] ?? []) : [];

$archivePath = (string)($page['canonical_path'] ?? '/archives');
if ($archivePath === '') {
    $archivePath = '/archives';
}
$yearUrl = function ($year) use ($archivePath) {
    $sep = strpos($archivePath, '?') === false ? '?' : '&';
    return $archivePath . $sep . 'archive_year=' . rawurlencode((string)$year);
};
$currentIndex = $currentYear !== '' ? array_search($currentYear, $years, true) : false;
$olderYear = ($currentIndex !== false && isset($years[$currentIndex + 1])) ? $years[$currentIndex + 1] : null;
$newerYear = ($currentIndex !== false && $currentIndex > 0) ? $years[$currentIndex - 1] : null;

begonia_component('page-start.php', ['page' => $page, 'archive' => $this]);
begonia_component('archive-hero.php', ['page' => $page, 'posts' => $posts]);
?>
  <div class="container container--wide layout layout--sidebar-flow archive-layout">
    <div class="layout-main">
<?php if ($posts && $currentYear !== ''): ?>
      <?php begonia_component('post-heatmap.php', [
          'posts'        => $posts,
          'archive_path' => $archivePath,
          'current_year' => $currentYear,
      ]); ?>
      <div class="archive-card">
        <section class="archive-timeline" aria-label="文章归档时间线">
          <section class="archive-year">
            <header class="archive-year-head">
              <h2 class="archive-year-title"><?php echo begonia_e($currentYear); ?></h2>
              <span class="archive-year-count"><?php echo count($yearPosts); ?> 篇</span>
            </header>

            <ol class="archive-list">
<?php $seenDates = []; foreach ($yearPosts as $post):
    $dateKey = (string)$post['date_iso'];
    $isFirstOfDay = !isset($seenDates[$dateKey]);
    $seenDates[$dateKey] = true;
    $categoryTerms = $post['category_terms'] ?? [];
    $tagTerms = $post['tag_terms'] ?? [];
?>
              <li class="archive-item"<?php echo $isFirstOfDay ? ' id="archive-' . begonia_attr($dateKey) . '"' : ''; ?>>
                <time class="archive-date" datetime="<?php echo begonia_attr($dateKey); ?>"><?php echo substr($dateKey, 5, 5); ?></time>
                <span class="archive-dot" aria-hidden="true"></span>
                <div class="archive-body">
                  <a class="archive-link" href="<?php echo begonia_attr($post['url'] ?? '#'); ?>"><?php echo begonia_e($post['title'] ?? ''); ?></a>
<?php if ($categoryTerms || $tagTerms): ?>
                  <div class="archive-item-meta">
<?php if ($categoryTerms): ?>
                    <span class="archive-taxonomy-group">
<?php foreach ($categoryTerms as $ci => $term):
    $termName = (string)($term['title'] ?? $term['name'] ?? '');
    $termUrl = (string)($term['url'] ?? '#');
    $termIcon = !empty($term['icon']) ? (string)$term['icon'] : 'fa-regular fa-folder';
?>
<?php if ($ci): ?><span class="archive-meta-sep">·</span><?php endif; ?>
                      <span class="archive-category">
                        <i class="<?php echo begonia_attr($termIcon); ?>" aria-hidden="true"></i>
                        <a href="<?php echo begonia_attr($termUrl); ?>"><?php echo begonia_e($termName); ?></a>
                      </span>
<?php endforeach; ?>
                    </span>
<?php endif; ?>
<?php if ($tagTerms): ?>
                    <span class="archive-taxonomy-group archive-taxonomy-group--tags">
                      <i class="fa-solid fa-tags" aria-hidden="true"></i>
<?php foreach ($tagTerms as $ti => $term):
    $termName = (string)($term['title'] ?? $term['name'] ?? '');
    $termUrl = (string)($term['url'] ?? '#');
?>
<?php if ($ti): ?><span class="archive-meta-sep">·</span><?php endif; ?>
                      <a href="<?php echo begonia_attr($termUrl); ?>">#<?php echo begonia_e($termName); ?></a>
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
        </section>
<?php if ($olderYear !== null || $newerYear !== null): ?>
        <nav class="archive-nav<?php echo ($olderYear === null || $newerYear === null) ? ' archive-nav--single' : ''; ?>" aria-label="归档年份切换">
<?php if ($olderYear !== null): ?>
          <a class="archive-nav-card archive-nav-card--prev" href="<?php echo begonia_attr($yearUrl($olderYear)); ?>" rel="prev">
            <span class="archive-nav-label"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>上一年</span>
            <span class="archive-nav-title"><?php echo begonia_e($olderYear); ?> 年</span>
          </a>
<?php endif; ?>
<?php if ($newerYear !== null): ?>
          <a class="archive-nav-card archive-nav-card--next" href="<?php echo begonia_attr($yearUrl($newerYear)); ?>" rel="next">
            <span class="archive-nav-label">下一年<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
            <span class="archive-nav-title"><?php echo begonia_e($newerYear); ?> 年</span>
          </a>
<?php endif; ?>
        </nav>
<?php endif; ?>
      </div>
<?php else: ?>
      <p class="empty-hint">暂无文章</p>
<?php endif; ?>
    </div>
    <?php begonia_component('sidebar.php', ['page' => $page]); ?>
  </div>
<?php
begonia_component('page-end.php', ['page' => $page]);
