<?php
/**
 * Begonia 模板 helper
 *
 * 阶段一：读取 core/config.php 固定配置与 core/placeholder.php 占位数据；
 * 第二阶段：同名 helper 的数据来源可切到 themeConfig / Typecho 查询。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 当前 Typecho 选项对象（Widget\Options）
 */
function begonia_options()
{
    static $options = null;
    if ($options === null) {
        try {
            $options = \Typecho\Widget::widget('Widget\Options');
        } catch (\Throwable $e) {
            $options = false;
        }
    }
    return $options ?: null;
}

/**
 * 读取 Typecho 站点选项（如 title / description / keywords）
 */
function begonia_option($name, $default = null)
{
    $options = begonia_options();
    if ($options) {
        try {
            $value = $options->$name;
            if ($value !== null) {
                return (string)$value;
            }
        } catch (\Throwable $e) {
            // 回退默认值
        }
    }
    return $default;
}

/**
 * 读取配置（点路径），如 begonia_config('sidebar.toc.enable', true)
 */
function begonia_config($key = null, $default = null)
{
    static $config = null;
    if ($config === null) {
        $config = require BEGONIA_CORE_DIR . '/config.php';
    }
    if ($key === null) {
        return $config;
    }
    $value = $config;
    foreach (explode('.', (string)$key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

/**
 * 图标数据
 */
function begonia_icons()
{
    static $icons = null;
    if ($icons === null) {
        $icons = require BEGONIA_CORE_DIR . '/icons.php';
    }
    return $icons;
}

/**
 * 主题资源 URL：begonia_asset('css/main.css')
 */
function begonia_theme_url($path = '')
{
    static $base = null;
    if ($base === null) {
        $base = '';
        $options = begonia_options();
        if ($options && !empty($options->themeUrl)) {
            $base = rtrim((string)$options->themeUrl, '/');
        }
        if ($base === '') {
            $base = '/usr/themes/begonia';
        }
    }
    return $path === '' ? $base . '/' : $base . '/' . ltrim($path, '/');
}

function begonia_asset($path)
{
    return begonia_theme_url('assets/' . ltrim($path, '/'));
}

/**
 * HTML 转义
 */
function begonia_e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function begonia_attr($value)
{
    return begonia_e($value);
}

/**
 * 渲染组件（components/<name>.php），$vars 在组件内以数组形式可用
 */
function begonia_component($name, array $vars = [])
{
    $file = BEGONIA_DIR . '/components/' . ltrim($name, '/');
    if (!is_file($file)) {
        return;
    }
    (static function () use ($file, $vars) {
        require $file;
    })();
}

/**
 * 渲染组件并返回 HTML 字符串（供短代码、渲染钩子等需要返回值的地方使用）
 */
function begonia_component_html($name, array $vars = [])
{
    $level = ob_get_level();
    ob_start();
    try {
        begonia_component($name, $vars);
    } catch (\Throwable $e) {
        while (ob_get_level() > $level) {
            ob_end_clean();
        }
        return '';
    }
    if (ob_get_level() <= $level) {
        return '';
    }
    return (string)ob_get_clean();
}

/**
 * 输出主题内置 SVG 图标（对应 Hugo partials/icon.html）
 */
function begonia_icon(array $opts)
{
    $icons = begonia_icons();
    $name = isset($opts['name']) ? (string)$opts['name'] : '';
    if (!isset($icons[$name])) {
        return '';
    }
    $size = isset($opts['size']) && $opts['size'] !== '' ? $opts['size'] : '1em';
    $color = isset($opts['color']) && $opts['color'] !== '' ? $opts['color'] : 'currentColor';
    $rotate = isset($opts['rotate']) ? (int)$opts['rotate'] : 0;
    $class = isset($opts['class']) ? (string)$opts['class'] : '';
    $icon = $icons[$name];

    $out = '<svg';
    if ($class !== '') {
        $out .= ' class="' . begonia_attr($class) . '"';
    }
    $out .= ' width="' . begonia_attr($size) . '" height="' . begonia_attr($size) . '"';
    $out .= ' viewBox="' . begonia_attr($icon['view']) . '" fill="' . begonia_attr($color) . '" aria-hidden="true"';
    if ($rotate) {
        $out .= ' style="transform: rotate(' . $rotate . 'deg)"';
    }
    $out .= '>' . $icon['body'] . '</svg>';
    return $out;
}

/**
 * 绝对地址（canonical / Open Graph 用）
 */
function begonia_absolute_url($path = '/')
{
    $base = rtrim((string)begonia_config('site.base_url', ''), '/');
    if (preg_match('#^https?://#i', (string)$path)) {
        return (string)$path;
    }
    return $base . '/' . ltrim((string)$path, '/');
}

/**
 * 封面池（阶段一：config.hero.covers 远程链接）
 */
function begonia_cover_pool()
{
    $covers = begonia_config('hero.covers', []);
    if (!is_array($covers) || !$covers) {
        $covers = ['https://inaline.net/images/cover/cover1.jpg'];
    }
    return array_values($covers);
}

/**
 * 单篇文章封面：优先 post.cover，缺省按 index 轮换封面池
 */
function begonia_post_cover($post, $index = 0)
{
    $index = (int)$index;
    if (is_array($post) && !empty($post['cover'])) {
        $cover = $post['cover'];
        if (preg_match('#^https?://#i', $cover) || strpos($cover, '//') === 0) {
            return $cover;
        }
    }
    $pool = begonia_cover_pool();
    return $pool[$index % count($pool)];
}

/**
 * 博主头像：sidebar.profile.avatar 优先，留空沿用 hero.avatar
 */
function begonia_author_avatar()
{
    $avatar = begonia_config('sidebar.profile.avatar', '');
    if (!$avatar) {
        $avatar = begonia_config('hero.avatar', '');
    }
    if ($avatar && !preg_match('#^https?://#i', $avatar)) {
        // 阶段一不落本地图片；相对路径统一指向现网
        $avatar = 'https://inaline.net/' . ltrim($avatar, '/');
    }
    return $avatar;
}

/**
 * 搜索页每页显示的结果数（1–50，默认 10）
 */
function begonia_search_page_size()
{
    $size = (int)begonia_config('search.page_size', 10);
    if ($size < 1) {
        $size = 10;
    }
    if ($size > 50) {
        $size = 50;
    }
    return $size;
}

/**
 * 数字格式（对应 Hugo partials/format-number.html）
 */
function begonia_format_number($value, $unit = true)
{
    $value = (int)$value;
    if (!$unit || $value < 10000) {
        return number_format($value);
    }
    if ($value < 1000000) {
        $hundredths = intdiv($value, 10);
        return sprintf('%d.%02dk', intdiv($hundredths, 100), $hundredths % 100);
    }
    $hundredths = intdiv($value, 10000);
    return sprintf('%d.%02dM', intdiv($hundredths, 100), $hundredths % 100);
}

/**
 * 相对时间文案（对应 Hugo partials/relative-time.html）
 */
function begonia_relative_time($timestamp)
{
    $sec = time() - (int)$timestamp;
    if ($sec < 0) {
        $sec = 0;
    }
    if ($sec < 60) {
        return '刚刚';
    }
    if ($sec < 3600) {
        return intdiv($sec, 60) . ' 分钟前';
    }
    if ($sec < 86400) {
        return intdiv($sec, 3600) . ' 小时前';
    }
    if ($sec < 604800) {
        return intdiv($sec, 86400) . ' 天前';
    }
    return date('Y年n月j日', (int)$timestamp);
}

/**
 * 目录列表 HTML（对应 Hugo partials/toc-list.html 的递归结构）
 */
function begonia_toc_list_html(array $items, $class = 'toc-list')
{
    if (!$items) {
        return '';
    }
    $n = count($items);
    $base = 7;
    foreach ($items as $h) {
        if ($h['level'] < $base) {
            $base = $h['level'];
        }
    }

    $html = '<ul class="' . begonia_attr($class) . '">';
    foreach ($items as $i => $h) {
        if ($h['level'] !== $base) {
            continue;
        }
        $next = $i + 1;
        $hasChildren = $next < $n && $items[$next]['level'] > $h['level'];
        $html .= '<li class="toc-item toc-level-' . (int)$h['level'] . ($hasChildren ? ' has-children' : '') . '">';
        $html .= '<a class="toc-link" href="#' . rawurlencode($h['id']) . '">' . begonia_e(strip_tags($h['title'])) . '</a>';
        if ($hasChildren) {
            $html .= '<button type="button" class="toc-item-toggle" aria-expanded="true" aria-label="折叠子目录">'
                . '<i class="fa-solid fa-chevron-down" aria-hidden="true"></i></button>';
            $end = $n;
            for ($j = $i + 1; $j < $n; $j++) {
                if ($items[$j]['level'] <= $h['level']) {
                    $end = $j;
                    break;
                }
            }
            $children = array_slice($items, $next, max(0, $end - $next));
            $html .= begonia_toc_list_html($children, 'toc-sub-list expanded');
        }
        $html .= '</li>';
    }
    $html .= '</ul>';
    return $html;
}

/**
 * 日期格式：把占位 / 配置的 ISO 时间转成 DateTimeImmutable
 */
function begonia_datetime($value)
{
    static $tz = null;
    if ($tz === null) {
        $tz = new DateTimeZone(begonia_config('site.timezone', 'Asia/Shanghai'));
    }
    try {
        $dt = new DateTimeImmutable((string)$value);
    } catch (\Throwable $e) {
        $dt = new DateTimeImmutable('now');
    }
    return $dt->setTimezone($tz);
}

function begonia_timezone()
{
    return new DateTimeZone(begonia_config('site.timezone', 'Asia/Shanghai'));
}

/**
 * 解析日期时间输入（datetime-local / ISO 时间等）
 *
 * 未带时区的时间按站点时区理解，返回站点时区的 DateTimeImmutable；无效或为空返回 null。
 */
function begonia_datetime_local_parse($value)
{
    $value = trim((string)$value);
    if ($value === '') {
        return null;
    }
    $tz = function_exists('begonia_site_timezone') ? begonia_site_timezone() : begonia_timezone();
    foreach (['Y-m-d\TH:i', 'Y-m-d\TH:i:s', 'Y-m-d H:i', 'Y-m-d H:i:s', 'Y-m-d'] as $format) {
        $dt = DateTimeImmutable::createFromFormat('!' . $format, $value, $tz);
        if ($dt && $dt->format($format) === $value) {
            return $dt;
        }
    }
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $value, $matches)
        && !checkdate((int)$matches[2], (int)$matches[3], (int)$matches[1])) {
        return null;
    }
    try {
        return (new DateTimeImmutable($value, $tz))->setTimezone($tz);
    } catch (\Throwable $e) {
        return null;
    }
}

/**
 * 规范化日期时间设置值为带站点时区偏移的 ISO 时间；无效返回空字符串
 */
function begonia_datetime_local_normalize($value)
{
    $dt = begonia_datetime_local_parse($value);
    if (!$dt) {
        return '';
    }
    $tz = function_exists('begonia_site_timezone') ? begonia_site_timezone() : begonia_timezone();
    return $dt->setTimezone($tz)->format('Y-m-d\TH:i:sP');
}

/**
 * 把保存的日期时间转换为 datetime-local 输入框可回显的值
 */
function begonia_datetime_local_input_value($value)
{
    $dt = begonia_datetime_local_parse($value);
    if (!$dt) {
        return '';
    }
    $tz = function_exists('begonia_site_timezone') ? begonia_site_timezone() : begonia_timezone();
    return $dt->setTimezone($tz)->format('Y-m-d\TH:i');
}

/**
 * 发布热力图数据（对应 Hugo partials/post-heatmap.html 的统计口径）
 * 返回：total / active / longest / days / months / summary
 */
function begonia_heatmap($posts, $nowTs = null)
{
    $tz = begonia_timezone();
    $now = $nowTs === null
        ? new DateTimeImmutable('now', $tz)
        : (new DateTimeImmutable('@' . (int)$nowTs))->setTimezone($tz);
    $today = $now->setTime(0, 0, 0);

    $counts = [];
    foreach ($posts as $post) {
        $key = begonia_datetime($post['date'])->format('Y-m-d');
        $counts[$key] = isset($counts[$key]) ? $counts[$key] + 1 : 1;
    }

    $weekday = (int)$today->format('N'); // 1=周一 … 7=周日
    $daysSinceMonday = $weekday - 1;
    $monday = $daysSinceMonday > 0 ? $today->modify('-' . $daysSinceMonday . ' days') : $today;
    $start = $monday->modify('-364 days');

    $months = [];
    $prevMonth = '';
    for ($w = 0; $w <= 52; $w++) {
        $weekStart = $start->modify('+' . ($w * 7) . ' days');
        $monthKey = $weekStart->format('Y-m');
        $label = '';
        if ($monthKey !== $prevMonth) {
            $label = (int)$weekStart->format('n') . '月';
            $prevMonth = $monthKey;
        }
        $months[] = $label;
    }

    $days = [];
    $total = 0;
    $active = 0;
    $streak = 0;
    $longest = 0;
    for ($i = 0; $i <= 370; $i++) {
        $date = $start->modify('+' . $i . ' days');
        $dateKey = $date->format('Y-m-d');
        $count = isset($counts[$dateKey]) ? $counts[$dateKey] : 0;
        $future = $dateKey > $today->format('Y-m-d');
        if (!$future) {
            if ($count > 0) {
                $total += $count;
                $active++;
                $streak++;
                if ($streak > $longest) {
                    $longest = $streak;
                }
            } else {
                $streak = 0;
            }
        }
        if ($count >= 4) {
            $level = 4;
        } elseif ($count === 3) {
            $level = 3;
        } elseif ($count === 2) {
            $level = 2;
        } elseif ($count === 1) {
            $level = 1;
        } else {
            $level = 0;
        }
        $dateLabel = sprintf('%d年%d月%d日', (int)$date->format('Y'), (int)$date->format('n'), (int)$date->format('j'));
        $label = '';
        if (!$future) {
            $label = $count > 0 ? $dateLabel . ' · ' . $count . ' 篇' : $dateLabel . ' · 无发布';
        }
        $days[] = [
            'date'       => $dateKey,
            'date_label' => $dateLabel,
            'count'      => $count,
            'future'     => $future,
            'level'      => $level,
            'label'      => $label,
        ];
    }

    return [
        'total'   => $total,
        'active'  => $active,
        'longest' => $longest,
        'days'    => $days,
        'months'  => $months,
        'summary' => sprintf('近一年发布热力图：共 %d 篇，活跃 %d 天，最长连续 %d 天', $total, $active, $longest),
    ];
}

/**
 * 文本截断（按字符，对应 Hugo truncate）：超长时截断并补 …
 */
function begonia_truncate($text, $length = 160)
{
    $text = trim((string)$text);
    if (mb_strlen($text, 'UTF-8') <= $length) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $length, 'UTF-8')) . '…';
}

/**
 * 把日期字符串规范成 Hugo "2006-01-02T15:04:05-07:00" 格式（保留原时区）
 */
function begonia_iso_time($value)
{
    try {
        return (new DateTimeImmutable((string)$value))->format('Y-m-d\TH:i:sP');
    } catch (\Throwable $e) {
        return '';
    }
}

/**
 * 规范化菜单路径（用于忽略末尾斜杠差异）
 */
function begonia_normalize_menu_path($url)
{
    $url = trim((string)$url);
    if ($url === '') {
        return '';
    }
    if (preg_match('#^(https?:)?//#i', $url) || preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
        return '';
    }
    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($path) || $path === '') {
        return '';
    }
    $path = '/' . ltrim($path, '/');
    if ($path !== '/') {
        $path = rtrim($path, '/');
    }
    return $path;
}

/**
 * 菜单项是否激活 / 是否包含激活子项
 */
function begonia_menu_item_active(array $item, $activeUrl)
{
    if ($activeUrl === '' || $activeUrl === null) {
        return false;
    }
    $itemUrl = trim((string)($item['url'] ?? ''));
    if ($itemUrl !== '') {
        if ($itemUrl === $activeUrl) {
            return true;
        }
        $itemPath = begonia_normalize_menu_path($itemUrl);
        $activePath = begonia_normalize_menu_path($activeUrl);
        if ($itemPath !== '' && $itemPath === $activePath) {
            return true;
        }
    }
    if (!empty($item['children'])) {
        foreach ($item['children'] as $child) {
            if (begonia_menu_item_active($child, $activeUrl)) {
                return true;
            }
        }
    }
    return false;
}
