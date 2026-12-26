<?php
/**
 * 服务端代码高亮：scrivo/highlight.php（highlight.js 9.18 的 PHP 移植）封装
 *
 * 库源码完整存放在 library/highlight.php/（随主题分发，不走 Composer）。
 * 高亮后把 highlight.js 的 hljs-* token 类名映射为 Chroma 类名（k / s / c / nf …），
 * 直接复用 _chroma-light.scss / _chroma-dark.scss 的亮暗配色，输出与 Hugo 同构的
 * 按行结构（.line > .cl），由 components/code-window.php 包成代码窗口。
 *
 * 性能：
 *   - Highlighter 按需实例化，不预注册全部 185 种语言（构造约 47ms），只注册用到的语言；
 *   - 语言别名按需从语言定义文件头部解析（js → javascript、html → xml 等）；
 *   - 高亮结果按「缓存版本 + 语言 + 源码」哈希写入系统临时目录缓存，跨请求复用。
 * 改动 token 映射或按行输出结构时请递增 begonia_highlight_cache_version()。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 高亮开关（默认开启；搜索 / Sitemap 等只要正文纯文本的场景可临时关闭）
 */
function begonia_highlight_enabled($set = null): bool
{
    static $enabled = true;
    if ($set !== null) {
        $enabled = (bool)$set;
    }
    return $enabled;
}

/**
 * 缓存版本：修改 token 映射或输出结构时递增，避免沿用旧格式缓存
 */
function begonia_highlight_cache_version(): string
{
    return 'v1';
}

/**
 * 归一化围栏语言名（补全库中缺少的常见别名；空串表示不需要高亮）
 */
function begonia_highlight_normalize_language(string $lang): string
{
    $lang = strtolower(trim($lang));
    if ($lang === '') {
        return '';
    }
    // 与 HyperDown 围栏语言字符集对齐，去掉空白与异常字符
    $lang = preg_replace('/[^a-z0-9+#._-]+/', '', $lang);
    if ($lang === null || $lang === '') {
        return '';
    }
    static $aliases = [
        'vue'    => 'html',
        'svelte' => 'html',
        'astro'  => 'html',
        'tsx'    => 'jsx',
        'jsonc'  => 'json',
        'json5'  => 'json',
        'text'   => '',
        'txt'    => '',
        'plain'  => '',
        'none'   => '',
    ];
    if (array_key_exists($lang, $aliases)) {
        return $aliases[$lang];
    }
    return $lang;
}

/**
 * 解析语言别名到库内语言文件名（如 js → javascript、html → xml），找不到返回 ''
 */
function begonia_highlight_resolve_language(string $lang): string
{
    if ($lang === '') {
        return '';
    }
    $dir = BEGONIA_DIR . '/library/highlight.php/Highlight/languages/';
    if (!is_dir($dir)) {
        return '';
    }
    $lang = strtolower($lang);
    if (is_file($dir . $lang . '.json')) {
        return $lang;
    }

    // 别名表只在首次需要时扫描各语言定义文件头部的 aliases 字段（不解析整份 JSON）
    static $aliasMap = null;
    if ($aliasMap === null) {
        $aliasMap = [];
        $files = glob($dir . '*.json');
        if (is_array($files)) {
            foreach ($files as $file) {
                $id = strtolower(basename($file, '.json'));
                $aliasMap[$id] = $id;
                $head = @file_get_contents($file, false, null, 0, 512);
                if ($head !== false
                    && preg_match('/"aliases"\s*:\s*\[(.*?)\]/s', $head, $m)
                    && preg_match_all('/"([^"]+)"/', $m[1], $am)) {
                    foreach ($am[1] as $alias) {
                        $aliasMap[strtolower($alias)] = $id;
                    }
                }
            }
        }
    }
    return $aliasMap[$lang] ?? '';
}

/**
 * 懒加载 highlight.php 的 Highlighter 实例（失败时返回 null，调用方回退为不高亮）
 */
function begonia_highlight_highlighter(): ?\Highlight\Highlighter
{
    static $highlighter = null;
    static $initialized = false;
    if ($initialized) {
        return $highlighter;
    }
    $initialized = true;

    $autoloader = BEGONIA_DIR . '/library/highlight.php/Highlight/Autoloader.php';
    if (!is_file($autoloader)) {
        return null;
    }
    require_once $autoloader;
    if (is_callable(['\\Highlight\\Autoloader', 'load'])) {
        spl_autoload_register(['\\Highlight\\Autoloader', 'load']);
    }
    if (!class_exists('\\Highlight\\Highlighter')) {
        return null;
    }
    try {
        // 传 false：不预注册全部语言，只按需注册实际用到的语言
        $highlighter = new \Highlight\Highlighter(false);
    } catch (\Throwable $e) {
        if (defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
            error_log('[begonia] highlight init: ' . $e->getMessage());
        }
        $highlighter = null;
    }
    return $highlighter;
}

/**
 * 取 hljs token 名（class 属性去掉 hljs- 前缀）
 */
function begonia_highlight_token_name(string $raw): string
{
    $classes = preg_split('/\s+/', trim($raw));
    if (!is_array($classes)) {
        return '';
    }
    foreach ($classes as $class) {
        if (strncmp($class, 'hljs-', 5) === 0) {
            return substr($class, 5);
        }
    }
    return '';
}

/**
 * hljs token 名 → Chroma 类名（未收录的 token 返回空串，不输出 span 类）
 *
 * @param string $raw   原始 class 属性值
 * @param array  $stack 当前打开的 span 栈（每项含 name / class）
 */
function begonia_highlight_map_class(string $raw, array $stack): string
{
    $name = begonia_highlight_token_name($raw);
    if ($name === '') {
        return '';
    }

    // 上下文相关：类名 / 函数名、HTML 属性 / JSON 键
    if ($name === 'title') {
        foreach ($stack as $entry) {
            if (($entry['name'] ?? '') === 'class') {
                return 'nc';
            }
        }
        return 'nf';
    }
    if ($name === 'attr') {
        foreach ($stack as $entry) {
            if (($entry['name'] ?? '') === 'tag') {
                return 'na';
            }
        }
        return 'nt';
    }

    static $map = [
        // 关键字 / 字面量 / 运算符
        'keyword'           => 'k',
        'built_in'          => 'nb',
        'builtin-name'      => 'nb',
        'type'              => 'kt',
        'literal'           => 'kc',
        'number'            => 'm',
        'operator'          => 'o',
        // 名称
        'name'              => 'nt',
        'attribute'         => 'k',
        'variable'          => 'nv',
        'template-variable' => 'nv',
        'rest_arg'          => 'nv',
        'symbol'            => 'ss',
        'params'            => 'p',
        'constructor'       => 'nf',
        'typing'            => 'kt',
        'pattern-match'     => 'nx',
        'module'            => 'nn',
        'module-def'        => 'nc',
        'module-access'     => 'p',
        'identifier'        => 'nx',
        // 字符串 / 正则
        'string'            => 's',
        'character'         => 'sc',
        'subst'             => 'si',
        'regexp'            => 'sr',
        // 注释 / 文档 / 预处理 / 模板标记
        'comment'           => 'c',
        'doctag'            => 'sd',
        'meta'              => 'cp',
        'meta-keyword'      => 'cp',
        'meta-string'       => 'cpf',
        'template-tag'      => 'cp',
        'quote'             => 'c',
        // 标签 / 选择器
        'tag'               => 'p',
        'selector-tag'      => 'nt',
        'selector-id'       => 'nn',
        'selector-class'    => 'nc',
        'selector-attr'     => 'nt',
        'selector-pseudo'   => 'nd',
        // Markdown / 差异
        'section'           => 'gh',
        'bullet'            => 'k',
        'code'              => 'sb',
        'link'              => 'na',
        'strong'            => 'gs',
        'emphasis'          => 'ge',
        'addition'          => 'gi',
        'deletion'          => 'gd',
        'formula'           => 'm',
        // 仅作容器、不单独着色
        'function'          => '',
        'class'             => '',
    ];
    return $map[$name] ?? '';
}

/**
 * 把 highlight.php 输出的 HTML 改写为 Chroma 类名并按行拆分
 *
 * 每行输出自包含的 HTML（跨行 token 在行尾闭合、下一行重新打开），
 * 不含换行符；行间的换行由 components/code-window.php 输出。
 *
 * @return string[]
 */
function begonia_highlight_split_html(string $html): array
{
    $parts = preg_split('/(<span class="[^"]*">|<\/span>|\n)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($parts === false) {
        return [];
    }

    $lines = [];
    $stack = [];
    $buffer = '';

    $flushLine = function () use (&$lines, &$buffer, &$stack) {
        for ($i = count($stack) - 1; $i >= 0; $i--) {
            if ($stack[$i]['class'] !== '') {
                $buffer .= '</span>';
            }
        }
        // 空行上重新打开的空 span 不保留（如跨行 token 之间的空行）
        $lines[] = strip_tags($buffer) === '' ? '' : $buffer;
        $buffer = '';
        foreach ($stack as $entry) {
            if ($entry['class'] !== '') {
                $buffer .= '<span class="' . $entry['class'] . '">';
            }
        }
    };

    foreach ($parts as $part) {
        if ($part === '') {
            continue;
        }
        if ($part === "\n") {
            $flushLine();
            continue;
        }
        if ($part === '</span>') {
            $entry = array_pop($stack);
            if ($entry !== null && $entry['class'] !== '') {
                $buffer .= '</span>';
            }
            continue;
        }
        if (strncmp($part, '<span class="', 13) === 0 && substr($part, -2) === '">') {
            $raw = trim(substr($part, 13, -2));
            $name = begonia_highlight_token_name($raw);
            $mapped = begonia_highlight_map_class($raw, $stack);
            $stack[] = ['name' => $name, 'class' => $mapped];
            if ($mapped !== '') {
                $buffer .= '<span class="' . $mapped . '">';
            }
            continue;
        }
        $buffer .= $part;
    }

    // 收尾：闭合剩余 span，写入最后一行
    for ($i = count($stack) - 1; $i >= 0; $i--) {
        if ($stack[$i]['class'] !== '') {
            $buffer .= '</span>';
        }
    }
    $lines[] = strip_tags($buffer) === '' ? '' : $buffer;

    // 清掉无内容的空 token span（如空参数列表产生的 <span class="p"></span>）
    foreach ($lines as $i => $line) {
        for ($depth = 0; $depth < 8; $depth++) {
            $clean = preg_replace('/<span class="[^"]*"><\/span>/', '', $line);
            if ($clean === null || $clean === $line) {
                break;
            }
            $line = $clean;
        }
        $lines[$i] = $line;
    }
    return $lines;
}

/**
 * 临时目录缓存：按站点目录与运行用户隔离，失败时静默跳过（不影响渲染）
 */
function begonia_highlight_cache_dir(): string
{
    static $dir = null;
    if ($dir === null) {
        $euid = function_exists('posix_geteuid') ? (string)posix_geteuid() : '';
        $dir = rtrim(sys_get_temp_dir(), '/\\')
            . '/begonia-highlight-' . substr(md5(BEGONIA_DIR), 0, 8)
            . ($euid !== '' ? '-' . $euid : '');
    }
    return $dir;
}

function begonia_highlight_cache_get(string $key): ?array
{
    $file = begonia_highlight_cache_dir() . '/' . substr($key, 0, 2) . '/' . $key . '.json';
    if (!is_file($file)) {
        return null;
    }
    $raw = @file_get_contents($file);
    if ($raw === false || $raw === '') {
        return null;
    }
    $lines = json_decode($raw, true);
    if (!is_array($lines) || !$lines) {
        return null;
    }
    foreach ($lines as $line) {
        if (!is_string($line)) {
            return null;
        }
    }
    return array_values($lines);
}

function begonia_highlight_cache_put(string $key, array $lines): void
{
    $dir = begonia_highlight_cache_dir() . '/' . substr($key, 0, 2);
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        return;
    }
    $json = json_encode(array_values($lines), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) {
        return;
    }
    @file_put_contents($dir . '/' . $key . '.json', $json, LOCK_EX);
}

/**
 * 高亮一段代码并返回按行拆分的 HTML（Chroma 类名）
 *
 * @return string[]|null 无语言 / 未知语言 / 库不可用 / 关闭高亮 时返回 null（调用方回退为原始代码）
 */
function begonia_highlight_lines(string $lang, string $code): ?array
{
    if ($code === '' || !begonia_highlight_enabled()) {
        return null;
    }
    $normalized = begonia_highlight_normalize_language($lang);
    if ($normalized === '') {
        return null;
    }

    // 请求内缓存 + 跨请求临时文件缓存（命中时不加载库）
    static $memo = [];
    $key = sha1(begonia_highlight_cache_version() . '|' . $normalized . '|' . $code);
    if (isset($memo[$key])) {
        return $memo[$key];
    }
    $cached = begonia_highlight_cache_get($key);
    if ($cached !== null) {
        $memo[$key] = $cached;
        return $cached;
    }

    $highlighter = begonia_highlight_highlighter();
    if ($highlighter === null) {
        return null;
    }
    $languageId = begonia_highlight_resolve_language($normalized);
    if ($languageId === '') {
        return null;
    }

    static $registered = [];
    if (!isset($registered[$languageId])) {
        $file = BEGONIA_DIR . '/library/highlight.php/Highlight/languages/' . $languageId . '.json';
        if (!is_file($file)) {
            return null;
        }
        try {
            \Highlight\Highlighter::registerLanguage($languageId, $file);
        } catch (\Throwable $e) {
            if (defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
                error_log('[begonia] highlight register "' . $languageId . '": ' . $e->getMessage());
            }
            return null;
        }
        $registered[$languageId] = true;
    }

    try {
        $result = $highlighter->highlight($languageId, $code);
    } catch (\Throwable $e) {
        if (defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
            error_log('[begonia] highlight "' . $languageId . '": ' . $e->getMessage());
        }
        return null;
    }
    $html = isset($result->value) ? (string)$result->value : '';
    if ($html === '') {
        return null;
    }
    $lines = begonia_highlight_split_html($html);
    if (!$lines) {
        return null;
    }

    $memo[$key] = $lines;
    begonia_highlight_cache_put($key, $lines);
    return $lines;
}
