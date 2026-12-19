<?php
/**
 * 结构化数据（对应 Hugo partials/json-ld.html）
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$page = $vars['page'];
$title = $vars['title'] ?? '';
$description = $vars['description'] ?? '';
$url = $vars['url'] ?? '';
$image = $vars['image'] ?? '';
$siteURL = $vars['siteURL'] ?? '';
$lang = $vars['lang'] ?? 'zh-cn';
$site = begonia_config('site', []);

$siteRef = [
    '@type' => 'WebSite',
    '@id'   => $siteURL . '#website',
    'name'  => $site['title'] ?? '',
    'url'   => $siteURL,
];
$person = [
    '@type' => 'Person',
    '@id'   => $siteURL . '#author',
    'name'  => $site['author'] ?? '',
    'url'   => $siteURL,
];
$avatar = begonia_author_avatar();
if ($avatar) {
    if (!preg_match('#^(https?:)?//#i', $avatar)) {
        $avatar = begonia_absolute_url($avatar);
    }
    $person['image'] = $avatar;
}

$isHome = !empty($page['is_home']);
$isArticle = !empty($page['is_article']);
$route = $page['route'] ?? '';
$data = [];

if ($isHome) {
    $website = [
        '@context'         => 'https://schema.org',
        '@type'            => 'WebSite',
        '@id'              => $siteURL . '#website',
        'name'             => $site['title'] ?? '',
        'url'              => $siteURL,
        'inLanguage'       => $lang,
        'publisher'        => $person,
        'potentialAction'  => [
            '@type'       => 'SearchAction',
            'target'      => [
                '@type'       => 'EntryPoint',
                'urlTemplate' => $siteURL . 'search/?q={search_term_string}',
            ],
            'query-input' => 'required name=search_term_string',
        ],
    ];
    if ($description !== '') {
        $website['description'] = $description;
    }
    $personWithContext = $person;
    $personWithContext['@context'] = 'https://schema.org';
    $data = [$website, $personWithContext];
} elseif ($isArticle) {
    $articleAuthor = $person;
    $authorName = trim((string)($page['author'] ?? ''));
    if ($authorName !== '') {
        $articleAuthor['name'] = $authorName;
    }
    $article = [
        '@context'         => 'https://schema.org',
        '@type'            => 'BlogPosting',
        '@id'              => $url . '#article',
        'url'              => $url,
        'headline'         => $title,
        'name'             => $title,
        'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
        'isPartOf'         => $siteRef,
        'inLanguage'       => $lang,
        'author'           => $articleAuthor,
        'publisher'        => $articleAuthor,
    ];
    if ($description !== '') {
        $article['description'] = $description;
    }
    if ($image !== '') {
        $article['image'] = [$image];
    }
    if (!empty($page['date_iso'])) {
        $article['datePublished'] = begonia_iso_time($page['date_iso']);
    }
    if (!empty($page['lastmod_iso'])) {
        $article['dateModified'] = begonia_iso_time($page['lastmod_iso']);
    }
    $categories = $page['post']['categories'] ?? [];
    if ($categories) {
        $article['articleSection'] = implode(', ', $categories);
    }
    $tags = $page['tags'] ?? [];
    if ($tags) {
        $article['keywords'] = implode(', ', $tags);
    }
    $data = [$article];
} else {
    $type = 'WebPage';
    if (in_array($route, ['archives', 'moments', 'categories', 'tags'], true) || strpos($route, 'term:') === 0) {
        $type = 'CollectionPage';
    }
    if ($route === 'search') {
        $type = 'SearchResultsPage';
    }
    $webpage = [
        '@context'   => 'https://schema.org',
        '@type'      => $type,
        '@id'        => $url . '#webpage',
        'url'        => $url,
        'name'       => $title,
        'inLanguage' => $lang,
        'isPartOf'   => $siteRef,
    ];
    if ($description !== '') {
        $webpage['description'] = $description;
    }
    if ($image !== '') {
        $webpage['image'] = [$image];
    }
    $data = [$webpage];
}
?>
<script type="application/ld+json" id="inaline-jsonld"><?php echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG); ?></script>
