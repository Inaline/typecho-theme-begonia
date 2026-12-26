<?php
/**
 * 首页轮播图（对应 Hugo partials/carousel.html）
 *
 * 配置项来自主题设置 `carousel.items`，每项可以是：
 *   - kind = post：引用一篇文章（slug），自动取标题 / 摘要 / 日期 / 封面 / 链接，可手动覆盖
 *   - kind = link：手动填写标题 / 链接 / 图片 / 简介 / 日期
 * 旧配置只有 slug 时按文章项处理。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$cfg = begonia_config('carousel', []);
if (empty($cfg['enable']) || empty($cfg['items']) || !is_array($cfg['items'])) {
    return;
}
$pool = begonia_cover_pool();
$entries = [];

foreach ($cfg['items'] as $i => $item) {
    if (!is_array($item)) {
        continue;
    }

    $kind = isset($item['kind']) ? (string)$item['kind'] : '';
    $slug = trim((string)($item['slug'] ?? ''));
    if ($kind !== 'post' && $kind !== 'link') {
        $kind = $slug !== '' ? 'post' : 'link';
    }

    $post = null;
    if ($kind === 'post') {
        if ($slug === '') {
            continue;
        }
        $post = begonia_query_post_by_slug($slug);
        if (!$post) {
            continue;
        }
    }

    $title = trim((string)($item['title'] ?? ''));
    $summary = trim((string)($item['summary'] ?? ''));
    $url = trim((string)($item['url'] ?? ''));
    $dateText = '';
    $dateISO = '';

    if ($post) {
        if ($title === '') {
            $title = (string)($post['title'] ?? '');
        }
        if ($summary === '') {
            $summary = (string)($post['summary'] ?? '');
        }
        if ($url === '') {
            $url = (string)($post['url'] ?? '');
        }
        $dateText = (string)($post['date_text'] ?? '');
        $dateISO = (string)($post['date_iso'] ?? '');
    }

    $manualDate = trim((string)($item['date'] ?? ''));
    if ($dateText === '' && $manualDate !== '') {
        try {
            $dt = new DateTimeImmutable($manualDate);
            $dateISO = $dt->format('Y-m-d');
            $dateText = $dt->format('Y年n月j日');
        } catch (\Throwable $e) {
            $dateISO = '';
            $dateText = '';
        }
    }

    if ($url !== '' && !preg_match('#^(https?://|mailto:)#i', $url) && strpos($url, '/') !== 0) {
        $url = '/' . $url;
    }

    $image = trim((string)($item['image'] ?? ''));
    if ($image !== '' && !preg_match('#^(https?:)?//#i', $image)) {
        $image = begonia_absolute_url('/' . ltrim($image, '/'));
    }
    if ($image === '' && $post) {
        $image = begonia_post_cover($post, $i);
    }
    if ($image === '' && $pool) {
        $image = $pool[$i % count($pool)];
    }

    $summary = begonia_truncate($summary, 140);
    if ($title !== '') {
        $entries[] = [
            'title'    => $title,
            'summary'  => $summary,
            'url'      => $url,
            'image'    => $image,
            'datetext' => $dateText,
            'dateiso'  => $dateISO,
        ];
    }
}

if (!$entries) {
    return;
}

$autoplay = !empty($cfg['autoplay']) ? 'true' : 'false';
$interval = (int)($cfg['interval'] ?? 6000);
$count = count($entries);
?>
<section class="carousel" data-carousel data-autoplay="<?php echo $autoplay; ?>" data-interval="<?php echo $interval; ?>" aria-roledescription="轮播图" aria-label="推荐文章">
<?php foreach ($entries as $i => $e): ?>
  <article class="carousel-slide<?php echo $i === 0 ? ' is-active' : ''; ?>"
           data-carousel-slide<?php if (!empty($e['url'])): ?> data-card-href="<?php echo begonia_attr($e['url']); ?>"<?php endif; ?>
           aria-roledescription="幻灯片"
           aria-label="第 <?php echo $i + 1; ?> 张，共 <?php echo $count; ?> 张"
           aria-hidden="<?php echo $i === 0 ? 'false' : 'true'; ?>"<?php if ($i !== 0): ?> inert<?php endif; ?>>
<?php if (!empty($e['image'])): ?>
    <div class="carousel-bg-wrap"><img class="carousel-bg" src="<?php echo begonia_attr($e['image']); ?>" alt="" loading="<?php echo $i === 0 ? 'eager' : 'lazy'; ?>"></div>
<?php endif; ?>
<?php begonia_component('carousel-body.php', ['e' => $e]); ?>
  </article>
<?php endforeach; ?>

  <div class="carousel-dots" role="group" aria-label="切换幻灯片">
<?php foreach ($entries as $i => $e): ?>
    <button type="button"
            class="carousel-dot<?php echo $i === 0 ? ' is-active' : ''; ?>"
            data-carousel-dot="<?php echo $i; ?>"
            aria-label="第 <?php echo $i + 1; ?> 张"<?php if ($i === 0): ?> aria-current="true"<?php endif; ?>></button>
<?php endforeach; ?>
  </div>
</section>
