<?php
/**
 * 友链页（无顶部大图自定义页，模板 page-plain.php）结构化数据：
 *  - 友链条目的解析 / 规范化 / 序列化
 *  - 友链卡片 HTML 渲染与正文占位符插入
 *
 * 友链列表保存在独立页面自定义字段 `friends`（type=str）的 JSON 文本中：
 *   [{"name":"站点名","url":"https://…","desc":"简介","avatar":"图标地址","cover":"截图地址","rss":"RSS 地址"}, …]
 * name / url / desc / avatar 必填，cover / rss 可选；cover 留空时前端按条目顺序
 * 在封面池（begonia_cover_pool()）中轮换。图标 / 截图除网络地址与站内路径外，
 * 也支持主题资源路径 assets/…（渲染时按当前主题目录解析）。正文可用占位符 {{links}}
 * （begonia_friend_links_placeholder()）指定友链显示位置；未填写时卡片默认
 * 插入在正文最前方。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 正文中标记友链显示位置的占位符
 *
 * @return string
 */
function begonia_friend_links_placeholder()
{
    return '{{links}}';
}

/**
 * 清洗友链地址：允许 http(s) / 协议相对 / 站内路径，缺少协议时按域名补全 https://
 *
 * 拒绝 javascript: / data: 等其它协议；无法识别时返回空字符串。
 *
 * @param mixed $value
 * @return string
 */
function begonia_friend_links_sanitize_url($value)
{
    if (!is_scalar($value)) {
        return '';
    }
    $value = trim((string)$value);
    if ($value === '' || preg_match('/[\r\n\t]/', $value)) {
        return '';
    }
    if (preg_match('#^https?://#i', $value)) {
        return $value;
    }
    // 站内路径与协议相对地址（//host/...）
    if (strpos($value, '/') === 0) {
        return $value;
    }
    // 其它显式协议（javascript: / data: 等）一律拒绝
    if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $value)) {
        return '';
    }
    // 未带协议的域名（如 example.com/xxx）自动补全 https://
    if (preg_match('#^[a-z0-9][a-z0-9.\-]*\.[a-z]{2,}(?::\d+)?(?:[/?\#]|$)#i', $value)) {
        return 'https://' . $value;
    }
    return '';
}

/**
 * 清洗友链图片地址：在通用地址基础上额外允许主题资源路径 assets/…
 *
 * 主题资源路径（如 assets/images/links/logo-1.svg）保留原样，渲染时经
 * begonia_friend_links_image_url() 按当前主题目录解析；含 .. 的路径拒绝。
 *
 * @param mixed $value
 * @return string
 */
function begonia_friend_links_sanitize_image($value)
{
    if (!is_scalar($value)) {
        return '';
    }
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }
    if (preg_match('#^assets/(?!.*\.\.)[A-Za-z0-9._/-]+$#', $value)) {
        return $value;
    }
    return begonia_friend_links_sanitize_url($value);
}

/**
 * 把友链图片地址解析为可直接输出的地址（主题资源路径走 begonia_asset()）
 *
 * @param string $value
 * @return string
 */
function begonia_friend_links_image_url($value)
{
    $value = (string)$value;
    if (strpos($value, 'assets/') === 0) {
        return begonia_asset(substr($value, 7));
    }
    return $value;
}

/**
 * 规范化友链列表（数组或 JSON 字符串）
 *
 * 图标（avatar）、名称、链接、简介四项必填，缺项或地址无效的条目会被跳过；
 * 截图（cover）与 RSS（rss）为空时保留空字符串，由渲染层决定占位 / 轮换。
 *
 * @param mixed $raw
 * @return array<int, array{name: string, url: string, desc: string, avatar: string, cover: string, rss: string}>
 */
function begonia_friend_links_normalize($raw)
{
    if (is_string($raw)) {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            return [];
        }
        $raw = $decoded;
    }
    if (!is_array($raw)) {
        return [];
    }

    $links = [];
    foreach ($raw as $item) {
        if (!is_array($item)) {
            continue;
        }
        $name = isset($item['name']) && is_scalar($item['name']) ? trim((string)$item['name']) : '';
        $desc = isset($item['desc']) && is_scalar($item['desc']) ? trim((string)$item['desc']) : '';
        $url = isset($item['url']) ? begonia_friend_links_sanitize_url($item['url']) : '';
        $avatar = isset($item['avatar']) ? begonia_friend_links_sanitize_image($item['avatar']) : '';
        $cover = isset($item['cover']) ? begonia_friend_links_sanitize_image($item['cover']) : '';
        $rss = isset($item['rss']) ? begonia_friend_links_sanitize_url($item['rss']) : '';
        if ($name === '' || $url === '' || $desc === '' || $avatar === '') {
            continue;
        }
        $links[] = [
            'name'   => $name,
            'url'    => $url,
            'desc'   => $desc,
            'avatar' => $avatar,
            'cover'  => $cover,
            'rss'    => $rss,
        ];
    }
    return $links;
}

/**
 * 序列化友链列表（写入自定义字段 friends）
 *
 * @param mixed $links
 * @return string
 */
function begonia_friend_links_encode($links)
{
    $normalized = begonia_friend_links_normalize($links);
    return json_encode(
        array_values($normalized),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
}

/**
 * 从友链地址提取用于展示的域名（主机名，不含协议、端口与路径）
 *
 * 站内相对路径等没有主机名的地址返回空字符串。
 *
 * @param string $url
 * @return string
 */
function begonia_friend_links_domain($url)
{
    $host = parse_url((string)$url, PHP_URL_HOST);
    if (!is_string($host) || $host === '') {
        return '';
    }
    return strtolower(rtrim($host, '.'));
}

/**
 * 渲染友链卡片网格（对应 Hugo shortcodes/friend-links.html 输出结构）
 *
 * 卡片沿用 .friend-links / .friend-card 样式；站名下方显示域名（不含协议与路径）；
 * 截图留空时按条目顺序轮换封面池；填写 RSS 时在卡片右上角输出订阅入口
 * （样式见 assets/css/begonia.css）。
 *
 * @param mixed $links
 * @return string
 */
function begonia_friend_links_render($links)
{
    $links = begonia_friend_links_normalize($links);
    if (!$links) {
        return '';
    }
    $pool = begonia_cover_pool();
    $poolCount = count($pool);

    $html = '<ul class="friend-links">' . "\n";
    foreach ($links as $index => $link) {
        $cover = $link['cover'];
        if ($cover === '' && $poolCount > 0) {
            $cover = (string)$pool[$index % $poolCount];
        }
        $cover = begonia_friend_links_image_url($cover);
        $avatar = begonia_friend_links_image_url($link['avatar']);
        $href = $link['url'];
        $external = preg_match('#^(https?:)?//#i', $href) === 1;
        $name = $link['name'];
        $domain = begonia_friend_links_domain($href);

        $html .= '<li>' . "\n";
        $html .= '<a class="friend-card" href="' . begonia_attr($href) . '"'
            . ($external ? ' target="_blank" rel="noopener"' : '') . '>' . "\n";
        $html .= '<div class="friend-card-cover">' . "\n";
        if ($cover !== '') {
            $html .= '<img src="' . begonia_attr($cover) . '" alt="" loading="lazy">' . "\n";
        } else {
            $html .= '<span class="friend-card-cover-fallback" aria-hidden="true"><i class="fa-solid fa-globe"></i></span>' . "\n";
        }
        $html .= '</div>' . "\n";
        $html .= '<div class="friend-card-body">' . "\n";
        $html .= '<div class="friend-card-head">' . "\n";
        if ($avatar !== '') {
            $html .= '<img class="friend-card-logo" src="' . begonia_attr($avatar) . '" alt="" width="40" height="40" loading="lazy" data-lightbox-ignore>' . "\n";
        } else {
            $html .= '<span class="friend-card-logo friend-card-logo--fallback" aria-hidden="true"><i class="fa-solid fa-link"></i></span>' . "\n";
        }
        $html .= '<span class="friend-card-title">' . "\n";
        $html .= '<span class="friend-card-name">' . begonia_e($name) . '</span>' . "\n";
        if ($domain !== '') {
            $html .= '<span class="friend-card-domain">' . begonia_e($domain) . '</span>' . "\n";
        }
        $html .= '</span>' . "\n";
        $html .= '<i class="fa-solid fa-arrow-up-right-from-square friend-card-arrow" aria-hidden="true"></i>' . "\n";
        $html .= '</div>' . "\n";
        $html .= '<p class="friend-card-desc">' . begonia_e($link['desc']) . '</p>' . "\n";
        $html .= '</div>' . "\n";
        $html .= '</a>' . "\n";
        if ($link['rss'] !== '') {
            $html .= '<a class="friend-card-rss" href="' . begonia_attr($link['rss']) . '"'
                . ' target="_blank" rel="noopener" data-no-swup'
                . ' aria-label="' . begonia_attr($name . ' 的 RSS') . '" title="RSS">'
                . '<i class="fa-solid fa-rss" aria-hidden="true"></i></a>' . "\n";
        }
        $html .= '</li>' . "\n";
    }
    $html .= '</ul>';
    return $html;
}

/**
 * 把友链卡片插入渲染后的正文 HTML
 *
 * 正文中出现占位符 {{links}} 时渲染在其位置（整段只有占位符时替换整个段落，
 * 与其它文字同行时拆分为前后段落）；没有占位符时插入到正文最前方。
 *
 * @param string $html 已渲染的正文 HTML
 * @param mixed $links 友链列表（数组或 JSON 字符串）
 * @return string
 */
function begonia_friend_links_apply($html, $links)
{
    $html = (string)$html;
    $grid = begonia_friend_links_render($links);
    if ($grid === '') {
        return $html;
    }
    $placeholder = begonia_friend_links_placeholder();
    if (strpos($html, $placeholder) === false) {
        return $grid . $html;
    }

    $replaced = 0;
    $result = preg_replace_callback(
        '~<p(\s[^>]*)?>(.*?)</p>~is',
        function ($m) use ($placeholder, $grid, &$replaced) {
            if (strpos($m[2], $placeholder) === false) {
                return $m[0];
            }
            $replaced++;
            $attrs = isset($m[1]) ? $m[1] : '';
            $out = '';
            foreach (explode($placeholder, $m[2]) as $i => $part) {
                if ($i > 0) {
                    $out .= $grid;
                }
                $part = trim($part);
                if ($part !== '' && $part !== '&nbsp;') {
                    $out .= '<p' . $attrs . '>' . $part . '</p>';
                }
            }
            return $out;
        },
        $html
    );
    if (is_string($result)) {
        $html = $result;
    }
    // 占位符不在普通段落里（如标题、列表项内）时直接替换
    if (strpos($html, $placeholder) !== false) {
        $html = str_replace($placeholder, $grid, $html);
        $replaced++;
    }
    if ($replaced === 0) {
        return $grid . $html;
    }
    return $html;
}
