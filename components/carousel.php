<?php
/**
 * 首页轮播图（对应 Hugo partials/carousel.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$cfg = begonia_config('carousel', []);
if (empty($cfg['enable']) || empty($cfg['items'])) {
    return;
}
$pool = begonia_cover_pool();
$entries = [];

foreach ($cfg['items'] as $i => $item) {
    $post = null;
    if (!empty($item['slug'])) {
        $slug = $item['slug'];
        $post = begonia_query_post_by_slug($slug);
    }
    if (!($post || empty($item['slug']))) {
        continue;
    }

    $title = $item['title'] ?? '';
    $summary = $item['summary'] ?? '';
    $url = $item['url'] ?? '';
    $dateText = '';
    $dateISO = '';

    if ($post) {
        if ($title === '') {
            $title = $post['title'];
        }
        if ($summary === '') {
            $summary = $post['summary'];
        }
        if ($url === '') {
            $url = $post['url'];
        }
        $dateText = $post['date_text'];
        $dateISO = $post['date_iso'];
    }

    if ($url !== '' && !preg_match('#^(https?://|mailto:)#i', $url) && strpos($url, '/') !== 0) {
        $url = '/' . $url;
    }

    $image = '';
    if (!empty($item['image'])) {
        $image = preg_match('#^(https?://)#i', $item['image'])
            ? $item['image']
            : 'https://inaline.net/' . ltrim($item['image'], '/');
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
