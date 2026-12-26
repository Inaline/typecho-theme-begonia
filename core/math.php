<?php
/**
 * 服务端数学公式渲染：phactorial/phactorial（纯 PHP 的 TeX → MathML 库）封装
 *
 * 库源码完整存放在 library/phactorial/（随主题分发，不走 Composer）。
 * 渲染结果整理为与 Hugo transform.ToMath 同构的 DOM：
 *   <span class="katex"><math xmlns="http://www.w3.org/1998/Math/MathML"[ display="block"]>
 *     <semantics>…<annotation encoding="application/x-tex">原始公式</annotation></semantics>
 *   </math></span>
 * 复用 _markdown.scss 的 .katex / math[display="block"] 样式，不加载任何前端脚本。
 *
 * 性能与缓存：
 *   - 库按需懒加载（PSR-4 自动加载），命中缓存时不加载库；
 *   - 渲染结果按「缓存版本 + 行内/块级 + 源码」哈希写入系统临时目录缓存，跨请求复用；
 *   - 关闭（搜索 / Sitemap）、库不可用、异常时返回 null，调用方保留原始 LaTeX。
 * 改动输出结构时请递增 begonia_math_cache_version()。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 公式渲染开关（默认开启；搜索 / Sitemap 等只要正文纯文本的场景可临时关闭）
 */
function begonia_math_enabled($set = null): bool
{
    static $enabled = true;
    if ($set !== null) {
        $enabled = (bool)$set;
    }
    return $enabled;
}

/**
 * 缓存版本：修改输出结构时递增，避免沿用旧格式缓存
 */
function begonia_math_cache_version(): string
{
    return 'v1';
}

/**
 * 懒加载 phactorial 库（PSR-4 自动加载；失败时返回 false，调用方回退为原始 LaTeX）
 */
function begonia_math_load_library(): bool
{
    static $loaded = null;
    if ($loaded !== null) {
        return $loaded;
    }
    $src = BEGONIA_DIR . '/library/phactorial/src';
    if (!is_dir($src) || !is_file($src . '/MathRender.php')) {
        return $loaded = false;
    }
    spl_autoload_register(function (string $class) use ($src) {
        $prefix = 'Phactorial\\';
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            return;
        }
        $file = $src . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
        if (is_file($file)) {
            require $file;
        }
    });
    $loaded = class_exists('\\Phactorial\\MathRender');
    return $loaded;
}

/**
 * 临时目录缓存：按站点目录与运行用户隔离，失败时静默跳过（不影响渲染）
 */
function begonia_math_cache_dir(): string
{
    static $dir = null;
    if ($dir === null) {
        $euid = function_exists('posix_geteuid') ? (string)posix_geteuid() : '';
        $dir = rtrim(sys_get_temp_dir(), '/\\')
            . '/begonia-math-' . substr(md5(BEGONIA_DIR), 0, 8)
            . ($euid !== '' ? '-' . $euid : '');
    }
    return $dir;
}

function begonia_math_cache_get(string $key): ?string
{
    $file = begonia_math_cache_dir() . '/' . substr($key, 0, 2) . '/' . $key . '.html';
    if (!is_file($file)) {
        return null;
    }
    $html = @file_get_contents($file);
    if ($html === false || $html === '') {
        return null;
    }
    return $html;
}

function begonia_math_cache_put(string $key, string $html): void
{
    $dir = begonia_math_cache_dir() . '/' . substr($key, 0, 2);
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        return;
    }
    @file_put_contents($dir . '/' . $key . '.html', $html, LOCK_EX);
}

/**
 * 把 phactorial 输出的 MathML 整理为 Hugo 同构的包裹结构
 *
 * 行内不加 display 属性、块级写 display="block"（与 Hugo 输出一致）；
 * 外层统一用 <span class="katex"> 包裹，内部补 <semantics> 与原文 <annotation>。
 */
function begonia_math_markup(string $mathml, string $tex, bool $display): ?string
{
    if (!preg_match('/^<math\b([^>]*)>(.*)<\/math>$/s', $mathml, $m)) {
        return null;
    }
    $attrs = preg_replace('/\s+display="[^"]*"/i', '', $m[1], 1);
    if ($attrs === null) {
        $attrs = $m[1];
    }
    if ($display) {
        $attrs .= ' display="block"';
    }
    $annotation = htmlspecialchars($tex, ENT_QUOTES | ENT_XML1, 'UTF-8');
    return '<span class="katex"><math' . $attrs . '><semantics>' . $m[2]
        . '<annotation encoding="application/x-tex">' . $annotation . '</annotation>'
        . '</semantics></math></span>';
}

/**
 * 渲染一段 LaTeX 公式（行内 / 块级），返回包裹好的 HTML
 *
 * 关闭、库不可用、输入为空或渲染异常时返回 null（调用方保留原始 LaTeX 文本）。
 * 源码首尾空白不参与解析，但保留在 <annotation> 中（与 Hugo passthrough 一致）。
 */
function begonia_math_render(string $tex, bool $display = false): ?string
{
    if (!begonia_math_enabled()) {
        return null;
    }
    $source = trim($tex);
    if ($source === '') {
        return null;
    }

    // 请求内缓存 + 跨请求临时文件缓存（命中时不加载库）
    static $memo = [];
    $key = sha1(begonia_math_cache_version() . '|' . ($display ? 'block' : 'inline') . '|' . $tex);
    if (array_key_exists($key, $memo)) {
        return $memo[$key];
    }
    $cached = begonia_math_cache_get($key);
    if ($cached !== null) {
        $memo[$key] = $cached;
        return $cached;
    }

    if (!begonia_math_load_library()) {
        return null;
    }
    try {
        $render = \Phactorial\MathRender::fromTex($source);
        $render = $display ? $render->display() : $render->inline();
        $mathml = $render->mathml();
    } catch (\Throwable $e) {
        if (defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
            error_log('[begonia] math render: ' . $e->getMessage());
        }
        return null;
    }

    $html = begonia_math_markup($mathml, $tex, $display);
    if ($html === null) {
        return null;
    }
    $memo[$key] = $html;
    begonia_math_cache_put($key, $html);
    return $html;
}

/**
 * 取 Markdown 中不参与公式解析的受保护区间（围栏代码块 / 行内代码 / 原始 HTML 的 pre、code）
 *
 * @return array<int, array{0:int,1:int}> [起始偏移, 结束偏移) 列表，按起始升序且互不重叠
 */
function begonia_math_protected_ranges(string $text): array
{
    $ranges = function_exists('begonia_shortcodes_protected_ranges')
        ? begonia_shortcodes_protected_ranges($text)
        : [];
    if (preg_match_all('/<(pre|code)\b[^>]*>.*?<\/\1\s*>/is', $text, $m, PREG_OFFSET_CAPTURE)) {
        foreach ($m[0] as $match) {
            $ranges[] = [$match[1], $match[1] + strlen($match[0])];
        }
    }
    if (!$ranges) {
        return [];
    }
    usort($ranges, function (array $a, array $b): int {
        return $a[0] <=> $b[0];
    });
    $merged = [];
    foreach ($ranges as $range) {
        $last = count($merged) - 1;
        if ($last >= 0 && $range[0] <= $merged[$last][1]) {
            if ($range[1] > $merged[$last][1]) {
                $merged[$last][1] = $range[1];
            }
            continue;
        }
        $merged[] = [$range[0], $range[1]];
    }
    return $merged;
}

/**
 * 块级公式在引用块内时，去掉每行开头的引用前缀 `>`
 *
 * 仅当所有非空行都以 `>` 开头时才处理，避免误删公式自身的 `>` 比较符。
 */
function begonia_math_unquote_inner(string $inner): string
{
    if (strpos($inner, '>') === false) {
        return $inner;
    }
    $lines = explode("\n", $inner);
    $quoted = false;
    foreach ($lines as $line) {
        if (trim($line) === '') {
            continue;
        }
        if (!preg_match('/^[ \t]*>/', $line)) {
            return $inner;
        }
        $quoted = true;
    }
    if (!$quoted) {
        return $inner;
    }
    foreach ($lines as $i => $line) {
        $stripped = preg_replace('/^[ \t]*>[ \t]?/', '', $line);
        if ($stripped !== null) {
            $lines[$i] = $stripped;
        }
    }
    return implode("\n", $lines);
}

/**
 * 行内公式起始分隔符判定：$ 后不能紧跟空白或 $，且不能是转义
 */
function begonia_math_can_open_inline(string $text, int $i, int $len): bool
{
    if ($i + 1 >= $len) {
        return false;
    }
    $next = $text[$i + 1];
    if ($next === '$' || $next === ' ' || $next === "\t" || $next === "\n" || $next === "\r") {
        return false;
    }
    return true;
}

/**
 * 行内公式结束分隔符判定：$ 前不能是空白或反斜杠，后不能紧跟数字（避免把 $5-$10 当公式）
 */
function begonia_math_can_close_inline(string $text, int $i, int $len): bool
{
    if ($i <= 0) {
        return false;
    }
    $prev = $text[$i - 1];
    if ($prev === ' ' || $prev === "\t" || $prev === "\n" || $prev === "\r" || $prev === '\\') {
        return false;
    }
    if ($i + 1 < $len && ctype_digit($text[$i + 1])) {
        return false;
    }
    return true;
}

/**
 * 扫描一段不受保护的文本，把 $...$ / $$...$$ 替换为占位符 token
 *
 * @param callable $register function (string $html, array $options): string
 *                           $options 含 block（是否块级）与 source（原始 LaTeX 源码）
 */
function begonia_math_scan_segment(string $text, callable $register): string
{
    $len = strlen($text);
    if ($len === 0 || strpos($text, '$') === false) {
        return $text;
    }
    $out = '';
    $plainStart = 0;
    $i = 0;
    while ($i < $len) {
        $ch = $text[$i];
        // 跳过反斜杠转义（含 \$）
        if ($ch === '\\') {
            $i += 2;
            continue;
        }
        if ($ch !== '$') {
            $i++;
            continue;
        }

        // 块级公式：$$...$$（可跨行）
        if ($i + 1 < $len && $text[$i + 1] === '$') {
            $j = $i + 2;
            $close = -1;
            while ($j < $len - 1) {
                if ($text[$j] === '\\') {
                    $j += 2;
                    continue;
                }
                if ($text[$j] === '$' && $text[$j + 1] === '$') {
                    $close = $j;
                    break;
                }
                $j++;
            }
            if ($close < 0) {
                $i += 2;
                continue;
            }
            $inner = begonia_math_unquote_inner(substr($text, $i + 2, $close - $i - 2));
            $html = trim($inner) === '' ? null : begonia_math_render($inner, true);
            if ($html !== null) {
                $token = $register($html, [
                    'block'  => true,
                    'source' => substr($text, $i, $close + 2 - $i),
                ]);
                $out .= substr($text, $plainStart, $i - $plainStart) . $token;
                $plainStart = $close + 2;
            }
            // 渲染失败保留原文，跳过整段避免把内部 $ 再当分隔符
            $i = $close + 2;
            continue;
        }

        // 行内公式：$...$（不跨行）
        if (!begonia_math_can_open_inline($text, $i, $len)) {
            $i++;
            continue;
        }
        $j = $i + 1;
        $close = -1;
        while ($j < $len) {
            $c = $text[$j];
            if ($c === '\\') {
                $j += 2;
                continue;
            }
            if ($c === "\n" || $c === "\r") {
                break;
            }
            if ($c === '$' && begonia_math_can_close_inline($text, $j, $len)) {
                $close = $j;
                break;
            }
            $j++;
        }
        if ($close < 0) {
            $i++;
            continue;
        }
        $inner = substr($text, $i + 1, $close - $i - 1);
        $html = trim($inner) === '' ? null : begonia_math_render($inner, false);
        if ($html !== null) {
            $token = $register($html, [
                'block'  => false,
                'source' => substr($text, $i, $close + 1 - $i),
            ]);
            $out .= substr($text, $plainStart, $i - $plainStart) . $token;
            $plainStart = $close + 1;
        }
        $i = $close + 1;
    }
    if ($plainStart === 0) {
        return $text;
    }
    $out .= substr($text, $plainStart);
    return $out;
}

/**
 * 在 Markdown 文本中提取 $...$ 与 $$...$$ 公式并回调注册占位符
 *
 * 跳过围栏代码块、行内代码与原始 HTML 的 pre / code；
 * 关闭公式渲染时原样返回文本。
 *
 * @param callable $register function (string $html, array $options): string
 */
function begonia_math_extract_markdown(string $text, callable $register): string
{
    if ($text === '' || strpos($text, '$') === false || !begonia_math_enabled()) {
        return $text;
    }
    $ranges = begonia_math_protected_ranges($text);
    if (!$ranges) {
        return begonia_math_scan_segment($text, $register);
    }
    $out = '';
    $pos = 0;
    $len = strlen($text);
    foreach ($ranges as $range) {
        [$start, $end] = $range;
        if ($start > $pos) {
            $out .= begonia_math_scan_segment(substr($text, $pos, $start - $pos), $register);
        }
        $segStart = max($pos, $start);
        if ($end > $segStart) {
            $out .= substr($text, $segStart, $end - $segStart);
            $pos = $end;
        }
    }
    if ($pos < $len) {
        $out .= begonia_math_scan_segment(substr($text, $pos), $register);
    }
    return $out;
}
