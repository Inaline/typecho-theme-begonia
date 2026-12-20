<?php
/**
 * <head> 内容（对应 Hugo partials/head.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
$archive = isset($vars['archive']) ? $vars['archive'] : null;

$site = begonia_config('site', []);
$siteTitle = $site['title'] ?? '';
$siteDesc = $site['description'] ?? '';
$siteKeywords = trim((string)($site['keywords'] ?? ''));
$pageKeywords = trim((string)($page['keywords'] ?? ''));
if ($pageKeywords === '') {
    $pageKeywords = $siteKeywords;
}
$pageAuthor = trim((string)($page['author'] ?? ''));
if ($pageAuthor === '') {
    $pageAuthor = trim((string)($site['author'] ?? ''));
}
$pageTitle = $page['title'] ?? '';
$isHome = !empty($page['is_home']);
$is404 = !empty($page['is_404']);
$description = $page['description'] ?? '';

$fullTitle = $siteTitle;
if (!$isHome && $pageTitle !== '') {
    $fullTitle = $pageTitle . ' - ' . $siteTitle;
}

// SEO 镜像配置（阶段一默认为空，与 Hugo 主站行为一致）
$mirrorOf = trim((string)($site['seo']['mirror_of'] ?? ''));
$mirrorBase = $mirrorOf !== '' ? rtrim($mirrorOf, '/') : '';
$ogURL = begonia_absolute_url($page['canonical_path'] ?? '/');
$siteURL = rtrim($site['base_url'] ?? '', '/') . '/';
if ($mirrorBase !== '') {
    $ogURL = $mirrorBase . ($page['canonical_path'] ?? '/');
    $siteURL = $mirrorBase . '/';
}

$ogTitle = $pageTitle !== '' ? $pageTitle : $siteTitle;
$ogImage = $page['cover'] ?? '';
if ($ogImage !== '' && !preg_match('#^(https?:)?//#i', $ogImage)) {
    $ogImage = begonia_absolute_url($ogImage);
}
$isArticle = !empty($page['is_article']);
$lang = $page['lang'] ?? 'zh-cn';
$ogLocale = $site['locale'] ?? 'zh_CN';
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo begonia_e($fullTitle); ?></title>
<?php if ($description !== ''): ?><meta name="description" content="<?php echo begonia_attr($description); ?>"><?php endif; ?>
<?php if ($pageKeywords !== ''): ?><meta name="keywords" content="<?php echo begonia_attr($pageKeywords); ?>"><?php endif; ?>
<?php if ($pageAuthor !== ''): ?><meta name="author" content="<?php echo begonia_attr($pageAuthor); ?>"><?php endif; ?>

<?php if (!empty($site['favicon'])): ?>
<link rel="icon" href="<?php echo begonia_attr($site['favicon']); ?>" type="image/png">
<?php endif; ?>

<?php if ($mirrorBase !== ''): ?>
<link rel="canonical" href="<?php echo begonia_attr($ogURL); ?>">
<meta name="robots" content="noindex, follow">
<?php endif; ?>

<meta property="og:type" content="<?php echo $isArticle ? 'article' : 'website'; ?>">
<meta property="og:title" content="<?php echo begonia_attr($ogTitle); ?>">
<?php if ($description !== ''): ?><meta property="og:description" content="<?php echo begonia_attr($description); ?>"><?php endif; ?>
<meta property="og:url" content="<?php echo begonia_attr($ogURL); ?>">
<meta property="og:site_name" content="<?php echo begonia_attr($siteTitle); ?>">
<meta property="og:locale" content="<?php echo begonia_attr($ogLocale); ?>">
<?php if ($ogImage !== ''): ?>
<meta property="og:image" content="<?php echo begonia_attr($ogImage); ?>">
<meta property="og:image:alt" content="<?php echo begonia_attr($ogTitle); ?>">
<?php endif; ?>
<?php if ($isArticle): ?>
<?php if (!empty($page['date_iso'])): ?><meta property="article:published_time" content="<?php echo begonia_attr(begonia_iso_time($page['date_iso'])); ?>"><?php endif; ?>
<?php if (!empty($page['lastmod_iso'])): ?><meta property="article:modified_time" content="<?php echo begonia_attr(begonia_iso_time($page['lastmod_iso'])); ?>"><?php endif; ?>
<?php foreach (($page['tags'] ?? []) as $tag): ?><meta property="article:tag" content="<?php echo begonia_attr($tag); ?>">
<?php endforeach; ?>
<?php endif; ?>
<meta name="twitter:card" content="<?php echo $ogImage !== '' ? 'summary_large_image' : 'summary'; ?>">
<meta name="twitter:title" content="<?php echo begonia_attr($ogTitle); ?>">
<?php if ($description !== ''): ?><meta name="twitter:description" content="<?php echo begonia_attr($description); ?>"><?php endif; ?>
<?php if ($ogImage !== ''): ?>
<meta name="twitter:image" content="<?php echo begonia_attr($ogImage); ?>">
<meta name="twitter:image:alt" content="<?php echo begonia_attr($ogTitle); ?>">
<?php endif; ?>

<?php begonia_component('json-ld.php', [
    'page'        => $page,
    'title'       => $ogTitle,
    'description' => $description,
    'url'         => $ogURL,
    'image'       => $ogImage,
    'siteURL'     => $siteURL,
    'lang'        => $lang,
]); ?>

<link rel="search" type="application/json" href="/index.json">
<meta name="begonia-api-base" content="<?php echo begonia_attr(begonia_route_url('/api')); ?>">

<script>
  (function () {
    try {
      var saved = localStorage.getItem('inaline-theme');
      var dark = saved ? saved === 'dark'
                       : window.matchMedia('(prefers-color-scheme: dark)').matches;
      document.documentElement.dataset.theme = dark ? 'dark' : 'light';
    } catch (e) {
      document.documentElement.dataset.theme = 'light';
    }
  })();
</script>

<link rel="preload" as="font" type="font/woff2" href="<?php echo begonia_attr(begonia_asset('fonts/HYTangMeiRen55W.woff2')); ?>" crossorigin>

<link rel="stylesheet" href="https://cdn.bootcdn.net/ajax/libs/font-awesome/6.7.2/css/all.min.css">

<link rel="stylesheet" href="<?php echo begonia_attr(begonia_asset('css/main.css')); ?>">
<link rel="stylesheet" href="<?php echo begonia_attr(begonia_asset('css/begonia.css')); ?>">
<?php
if (is_object($archive) && method_exists($archive, 'header')) {
    // 关闭 Typecho 自带的 description / keywords / social 输出，避免与主题 head 重复
    $archive->header('description=&keywords=&social=');
}
// 主题设置「自定义 HTML → 头部 HTML」：放在模板 meta 之后，由管理员填写，原样输出
$customHeadHtml = (string)begonia_config('custom_html.head', '');
if (trim($customHeadHtml) !== '') {
    echo "\n" . $customHeadHtml;
}
?>
