<?php
/**
 * Markdown 渲染器升级管线与扩展注册（基于 Typecho 内置 HyperDown）
 *
 * 管线顺序：
 *   1. 换行 / 制表符归一（与 HyperDown initText 对齐）
 *   2. 转义短代码（Hugo 注释包裹形式）→ 字面量占位符
 *   3. before 扩展（语法扩展，按 priority 升序；首项为数学公式 $...$ / $$...$$ 提取）
 *   4. 短代码解析渲染（{{< >}} 写占位符；{{% %}} 直接放回 Markdown 源码）
 *   5. HyperDown 解析（enableHtml(true)；内置渲染钩子全部挂在 HyperDown 自身 hook 上）
 *   6. 还原占位符
 *   7. after 扩展（对最终 HTML 做后处理）
 *
 * 公开 API：
 *   begonia_markdown_render(string $text, array $context = []): string
 *   begonia_markdown_register_extension(string $name, array $extension): void
 *     $extension 可含：
 *       priority（int，默认 50，小者先执行）
 *       before   function (string $markdown, array $context): string
 *       hook     function (\Utils\HyperDown $parser, array $context): void
 *       after    function (string $html, array $context): string
 *     $context 含 cid / content_type / mode / placeholder / restore_code / restore_source（before 与 hook 阶段可用：
 *       placeholder: function (string $html, array $options = []): string，注册 HTML 并返回可放进源码或 HTML 的占位符
 *       token；$options 可含 block（bool，显式指定块级，默认按 HTML 首标签判断）与 source（原样 Markdown 源码，
 *       供嵌套渲染时由 restore_source 还原）；
 *       restore_code: function (string $text): string，把代码块中的转义短代码占位符还原为字面量文本；
 *       restore_source: function (string $text): string，把嵌套渲染（tabs / notice）文本中的占位符
 *       还原为原始注释转义写法，由内层管线重新转义）
 *
 * 内置结构类渲染钩子：
 *   - 数学公式：before 扩展（priority 5）把 $...$ / $$...$$ 提取为占位符（core/math.php 服务端渲染 MathML）
 *   - 任务列表：beforeParseList 把 [x] / [ ] 映射到 checkbox 短代码
 *   - 相邻引用拆分：beforeOptimizeBlocks 去掉引用之间的空白块，阻止 HyperDown 合并相邻引用
 *   - GFM Alerts + 开引号：afterParseQuote
 *   - 表格：afterParseTable 把 align 转 style 并包 .table-scroll
 *   - 代码窗口：afterParseCode / afterParsePre 包 .code-window，并经 core/highlight.php 做服务端语法着色
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 提示块类型元数据（label 为默认中文标题，icon 为 Font Awesome 类名）
 */
function begonia_notice_types(): array
{
    return [
        'note'      => ['label' => '备注', 'icon' => 'fa-solid fa-circle-info'],
        'tip'       => ['label' => '提示', 'icon' => 'fa-solid fa-lightbulb'],
        'important' => ['label' => '重要', 'icon' => 'fa-solid fa-circle-exclamation'],
        'warning'   => ['label' => '警告', 'icon' => 'fa-solid fa-triangle-exclamation'],
        'caution'   => ['label' => '危险', 'icon' => 'fa-solid fa-circle-xmark'],
    ];
}

/**
 * 解析提示块类型，未知类型回退 note
 */
function begonia_notice_meta($type): array
{
    $types = begonia_notice_types();
    $key = strtolower(trim((string)$type));
    if (!isset($types[$key])) {
        if ($key !== '' && defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
            error_log('[begonia] notice: unknown type "' . $key . '", fallback to note');
        }
        $key = 'note';
    }
    return [
        'type'  => $key,
        'label' => $types[$key]['label'],
        'icon'  => $types[$key]['icon'],
    ];
}

/**
 * Markdown 扩展注册表（按引用返回）
 */
function &begonia_markdown_extension_registry()
{
    static $registry = [];
    return $registry;
}

/**
 * 注册 Markdown 扩展 / 渲染钩子（同名后注册覆盖先注册）
 */
function begonia_markdown_register_extension(string $name, array $extension): void
{
    static $seq = 0;
    $name = trim($name);
    if ($name === '') {
        return;
    }
    $registry = &begonia_markdown_extension_registry();
    $registry[$name] = [
        'name'     => $name,
        'priority' => isset($extension['priority']) ? (int)$extension['priority'] : 50,
        'seq'      => $seq++,
        'before'   => isset($extension['before']) && is_callable($extension['before']) ? $extension['before'] : null,
        'hook'     => isset($extension['hook']) && is_callable($extension['hook']) ? $extension['hook'] : null,
        'after'    => isset($extension['after']) && is_callable($extension['after']) ? $extension['after'] : null,
    ];
}

/**
 * 按 priority（小者先）与注册顺序返回扩展列表
 */
function begonia_markdown_sorted_extensions(): array
{
    $registry = &begonia_markdown_extension_registry();
    $list = array_values($registry);
    usort($list, function ($a, $b) {
        if ($a['priority'] === $b['priority']) {
            return $a['seq'] <=> $b['seq'];
        }
        return $a['priority'] <=> $b['priority'];
    });
    return $list;
}

/**
 * 判断一段 HTML 是否块级输出
 */
function begonia_markdown_is_block_html(string $html): bool
{
    $trimmed = ltrim($html);
    return (bool)preg_match(
        '/^<(?:address|article|aside|blockquote|details|dialog|div|dl|fieldset|figcaption|figure|footer|form|h[1-6]|header|hgroup|hr|main|nav|ol|p|pre|section|table|ul)(?:\s|>|\/)/i',
        $trimmed
    );
}

/**
 * 还原占位符：块级 token 独占整个 <p> 时拆掉包裹的 <p>
 */
function begonia_markdown_restore_placeholders(string $html, $state): string
{
    if (empty($state->placeholders)) {
        return $html;
    }

    $map = [];
    $blockTokens = [];
    foreach ($state->placeholders as $token => $entry) {
        $map[$token] = (string)$entry['html'];
        if (!empty($entry['block']) && $entry['html'] !== '') {
            $blockTokens[] = $token;
        }
    }

    if ($blockTokens) {
        $pattern = implode('|', array_map(function ($token) {
            return preg_quote($token, '/');
        }, $blockTokens));
        $unwrapped = preg_replace_callback(
            '/<p(?:\s[^>]*)?>(\s*(?:' . $pattern . ')(?:\s*<br\s*\/?>\s*(?:' . $pattern . '))*\s*)<\/p>/i',
            function ($m) use ($map) {
                return strtr(trim($m[1]), $map);
            },
            $html
        );
        if ($unwrapped !== null) {
            $html = $unwrapped;
        }
    }

    return strtr($html, $map);
}

/**
 * 把 Markdown 文本渲染为 HTML
 *
 * @param string $text 正文源文本
 * @param array $context 可传 cid（文章 id）、content_type（post / page / moment）
 */
function begonia_markdown_render(string $text, array $context = []): string
{
    if ($text === '') {
        return '';
    }

    // 与 HyperDown initText 对齐：制表符转 4 空格，去掉 \r
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = str_replace("\t", '    ', $text);

    $prefix = 'BEGONIA' . strtoupper(bin2hex(random_bytes(4))) . 'X';
    $tries = 0;
    while (strpos($text, $prefix) !== false && $tries < 5) {
        $prefix = 'BEGONIA' . strtoupper(bin2hex(random_bytes(4))) . 'X';
        $tries++;
    }
    $state = (object)[
        'prefix'       => $prefix,
        'seq'          => 0,
        'placeholders' => [],
    ];
    $makePlaceholder = function (string $html, array $options = []) use ($state): string {
        $token = $state->prefix . 'T' . $state->seq . 'E';
        $state->seq++;
        $entry = [
            'html'  => $html,
            'block' => array_key_exists('block', $options)
                ? (bool)$options['block']
                : begonia_markdown_is_block_html($html),
        ];
        if (isset($options['source'])) {
            $entry['source'] = (string)$options['source'];
        }
        if (isset($options['text'])) {
            $entry['text'] = (string)$options['text'];
        }
        $state->placeholders[$token] = $entry;
        return $token;
    };

    $extensions = begonia_markdown_sorted_extensions();
    $ctx = array_merge(['cid' => 0, 'content_type' => '', 'mode' => 'raw'], $context);
    $ctx['placeholder'] = $makePlaceholder;
    $ctx['restore_code'] = function (string $text) use ($state): string {
        $map = [];
        foreach ($state->placeholders as $token => $entry) {
            if (isset($entry['text'])) {
                $map[$token] = (string)$entry['text'];
            }
        }
        return $map ? strtr($text, $map) : $text;
    };
    $ctx['restore_source'] = function (string $text) use ($state): string {
        $map = [];
        foreach ($state->placeholders as $token => $entry) {
            if (isset($entry['source'])) {
                $map[$token] = (string)$entry['source'];
            }
        }
        return $map ? strtr($text, $map) : $text;
    };

    // 转义短代码：全文（含代码块与行内代码）替换为字面量占位符，还原时输出 HTML 转义后的语法
    $escaped = preg_replace_callback('/\{\{([<%])\/\*(.*?)\*\/([>%])\}\}/s', function ($m) use ($makePlaceholder, $state) {
        if (($m[1] === '<' && $m[3] !== '>') || ($m[1] === '%' && $m[3] !== '%')) {
            return $m[0];
        }
        $literal = '{{' . $m[1] . $m[2] . $m[3] . '}}';
        $token = $makePlaceholder(begonia_e($literal));
        $state->placeholders[$token]['text'] = $literal;
        $state->placeholders[$token]['source'] = $m[0];
        return $token;
    }, $text);
    if ($escaped !== null) {
        $text = $escaped;
    }

    foreach ($extensions as $ext) {
        if ($ext['before']) {
            try {
                $text = (string)$ext['before']($text, $ctx);
            } catch (\Throwable $e) {
                if (defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
                    error_log('[begonia] markdown before "' . $ext['name'] . '": ' . $e->getMessage());
                }
            }
        }
    }

    // 短代码：{{< >}} 写占位符，{{% %}} 直接放回 Markdown 源码
    $text = begonia_shortcodes_parse_text($text, $makePlaceholder, $ctx);

    $parser = new \Utils\HyperDown();
    $parser->enableHtml(true);
    // 与 Typecho Utils\Markdown::convert 一致：代码语言类改写成 lang-
    $parser->hook('afterParseCode', function ($html) {
        if (!is_string($html) || $html === '') {
            return $html;
        }
        $out = preg_replace('/<code class="([_a-z0-9-]+)">/i', '<code class="lang-\\1">', $html);
        return $out === null ? $html : $out;
    });

    foreach ($extensions as $ext) {
        if ($ext['hook']) {
            try {
                $ext['hook']($parser, $ctx);
            } catch (\Throwable $e) {
                if (defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
                    error_log('[begonia] markdown hook "' . $ext['name'] . '": ' . $e->getMessage());
                }
            }
        }
    }

    $html = $parser->makeHtml($text);
    $html = str_replace('<p><!--more--></p>', '<!--more-->', $html);
    $html = begonia_markdown_restore_placeholders($html, $state);

    foreach ($extensions as $ext) {
        if ($ext['after']) {
            try {
                $html = (string)$ext['after']($html, $ctx);
            } catch (\Throwable $e) {
                if (defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
                    error_log('[begonia] markdown after "' . $ext['name'] . '": ' . $e->getMessage());
                }
            }
        }
    }

    return $html;
}

/**
 * 识别 GFM Alert 首行标记
 *
 * @return array{type:string,title:string}|null
 */
function begonia_markdown_match_alert_marker(string $line): ?array
{
    $line = trim($line);
    if (!preg_match('/^\[!(NOTE|TIP|IMPORTANT|WARNING|CAUTION)\](?:[ \t]+(.*))?$/is', $line, $m)) {
        return null;
    }
    $title = isset($m[2]) ? trim($m[2]) : '';
    return ['type' => strtolower($m[1]), 'title' => $title];
}

/**
 * 把引用内部 HTML 解析为 GFM Alert；不是提示块时返回 null
 *
 * HyperDown 单块 inline 模式可能不包 <p>、多行用 <br> 连接
 * （如 [!NOTE]<br>正文 或 <p>[!NOTE]<br>正文</p>），两种形态都在此处理。
 */
function begonia_markdown_parse_alert(string $inner): ?array
{
    $trimmed = ltrim($inner);
    if ($trimmed === '') {
        return null;
    }

    $firstBlock = $trimmed;
    $rest = '';
    if (preg_match('/^<p(?:\s[^>]*)?>/i', $trimmed, $pm)) {
        $openLen = strlen($pm[0]);
        $pEnd = strpos($trimmed, '</p>', $openLen);
        if ($pEnd === false) {
            return null;
        }
        $firstBlock = substr($trimmed, $openLen, $pEnd - $openLen);
        $rest = ltrim(substr($trimmed, $pEnd + 4));
    }

    $brPos = null;
    $brLen = 0;
    if (preg_match('/<br\s*\/?>/i', $firstBlock, $bm, PREG_OFFSET_CAPTURE)) {
        $brPos = $bm[0][1];
        $brLen = strlen($bm[0][0]);
    }
    $firstLine = $brPos === null ? $firstBlock : substr($firstBlock, 0, $brPos);
    $remainder = $brPos === null ? '' : substr($firstBlock, $brPos + $brLen);

    $marker = begonia_markdown_match_alert_marker($firstLine);
    if ($marker === null) {
        return null;
    }

    $body = '';
    if (trim($remainder) !== '') {
        $body .= '<p>' . trim($remainder) . '</p>';
    }
    $body .= $rest;
    return ['type' => $marker['type'], 'title' => $marker['title'], 'body' => $body];
}

/**
 * afterParseQuote 钩子：GFM Alerts 转提示块，普通引用插入开引号
 */
function begonia_markdown_render_quote($html)
{
    if (!is_string($html) || $html === '') {
        return $html;
    }
    $open = '<blockquote>';
    $close = '</blockquote>';
    if (strpos($html, $open) !== 0 || substr($html, -strlen($close)) !== $close) {
        return $html;
    }
    $inner = substr($html, strlen($open), -strlen($close));
    $alert = begonia_markdown_parse_alert($inner);
    if ($alert !== null) {
        $meta = begonia_notice_meta($alert['type']);
        return begonia_component_html('notice.php', [
            'type'  => $meta['type'],
            'title' => $alert['title'] !== '' ? $alert['title'] : null,
            'body'  => $alert['body'],
        ]);
    }
    return $open
        . begonia_icon(['name' => 'quote', 'size' => '1.5rem', 'class' => 'md-quote-mark'])
        . $inner
        . $close;
}

/**
 * afterParseCode / afterParsePre 钩子：包成 Hugo 同构的 .code-window
 *
 * 有语言名时交给 core/highlight.php 做服务端着色，输出的 token 使用 Chroma 类名；
 * 未知语言 / 库不可用时 $lines 为 null，组件回退为未着色的转义代码。
 */
function begonia_markdown_wrap_code_window($html, bool $trimTrailingNewline = false, array $context = [])
{
    if (!is_string($html) || $html === '') {
        return $html;
    }
    if (!preg_match('/^<pre><code(?:\s+([^>]*))?>([\s\S]*)<\/code><\/pre>$/', $html, $m)) {
        return $html;
    }
    $attrs = isset($m[1]) ? $m[1] : '';
    $code = $m[2];
    // 缩进代码块：HyperDown 会把代码后的空行计入块尾，去掉这一个多余换行
    if ($trimTrailingNewline && substr($code, -1) === "\n") {
        $code = substr($code, 0, -1);
    }
    if ($code === '') {
        return $html;
    }

    $lang = '';
    if (preg_match('/\bclass="([^"]*)"/i', $attrs, $cm)) {
        $classes = preg_split('/\s+/', trim($cm[1]));
        $first = $classes ? (string)$classes[0] : '';
        if (strpos($first, 'lang-') === 0) {
            $first = substr($first, 5);
        }
        $lang = $first;
    }

    $lines = null;
    if ($lang !== '' && function_exists('begonia_highlight_lines')) {
        // HyperDown 已做 HTML 转义，高亮库需要原始代码文本
        $plain = html_entity_decode($code, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // 代码块里被转义的短代码已替换为随机占位符：着色前还原为字面量，
        // 避免占位符进入缓存键（每次请求都不同）并让高亮看到真实字符
        if (isset($context['restore_code']) && is_callable($context['restore_code'])) {
            $plain = $context['restore_code']($plain);
        }
        if ($plain !== '') {
            $lines = begonia_highlight_lines($lang, $plain);
        }
    }

    static $codeWindowId = 0;
    $id = 'code-window-body-' . $codeWindowId++;

    return begonia_component_html('code-window.php', [
        'id'    => $id,
        'lang'  => $lang,
        'code'  => $code,
        'lines' => $lines,
    ]);
}

/**
 * 注册内置 Markdown 扩展与渲染钩子
 */
function begonia_markdown_register_builtin_extensions(): void
{
    // 数学公式：$...$ / $$...$$ 渲染为 MathML（详见 core/math.php）
    // 必须最先执行：在 HyperDown 解析前替换为占位符，避免公式里的 _ * \ 被当成 Markdown 语法
    begonia_markdown_register_extension('math', [
        'priority' => 5,
        'before' => function (string $markdown, array $context): string {
            if (!function_exists('begonia_math_extract_markdown')) {
                return $markdown;
            }
            return begonia_math_extract_markdown($markdown, function (string $html, array $options) use ($context): string {
                if (isset($context['placeholder']) && is_callable($context['placeholder'])) {
                    return (string)$context['placeholder']($html, $options);
                }
                return $html;
            });
        },
    ]);

    // 任务列表：把列表项开头的 [x] / [ ] 映射到 checkbox 短代码
    begonia_markdown_register_extension('task-list', [
        'priority' => 10,
        'hook' => function ($parser, array $context) {
            $parser->hook('beforeParseList', function ($lines, $value) use ($context) {
                if (!is_array($lines)) {
                    return $lines;
                }
                $space = isset($value[0]) ? max(0, (int)$value[0]) : 0;
                $pattern = '/^(' . preg_quote(str_repeat(' ', $space), '/')
                    . '(?:[-*+]|\d+\.)[ \t]+)\[([ xX])\](?=[ \t]|$)/';
                $out = [];
                foreach ($lines as $line) {
                    if (is_string($line) && preg_match($pattern, $line, $m)) {
                        $checked = strtolower($m[2]) === 'x';
                        $html = begonia_shortcode_render('checkbox', ['checked' => $checked], '', $context);
                        if ($html !== '' && isset($context['placeholder']) && is_callable($context['placeholder'])) {
                            $token = $context['placeholder']($html);
                            $line = substr($line, 0, strlen($m[1])) . $token . substr($line, strlen($m[0]));
                        }
                    }
                    $out[] = $line;
                }
                return $out;
            });
        },
    ]);

    // 阻止 HyperDown 把空行两侧的引用块合并（否则连续 GFM Alerts 会被吞进同一引用）
    begonia_markdown_register_extension('blockquote-split', [
        'priority' => 20,
        'hook' => function ($parser) {
            $parser->hook('beforeOptimizeBlocks', function ($blocks, $lines) {
                if (!is_array($blocks) || count($blocks) < 3) {
                    return $blocks;
                }
                $out = [];
                foreach ($blocks as $i => $block) {
                    if (($block[0] ?? '') === 'normal') {
                        $blank = true;
                        for ($l = (int)($block[1] ?? 0); $l <= (int)($block[2] ?? -1); $l++) {
                            if (isset($lines[$l]) && trim((string)$lines[$l]) !== '') {
                                $blank = false;
                                break;
                            }
                        }
                        $prev = $out ? $out[count($out) - 1] : null;
                        $next = $blocks[$i + 1] ?? null;
                        if ($blank && $prev && $next
                            && ($prev[0] ?? '') === 'quote'
                            && ($next[0] ?? '') === 'quote') {
                            continue;
                        }
                    }
                    $out[] = $block;
                }
                return $out;
            });
        },
    ]);

    // GFM Alerts + 普通引用开引号
    begonia_markdown_register_extension('quote-alerts', [
        'priority' => 30,
        'hook' => function ($parser) {
            $parser->hook('afterParseQuote', function ($html) {
                return begonia_markdown_render_quote($html);
            });
        },
    ]);

    // 表格：align 属性转内联样式，并包一层 .table-scroll
    begonia_markdown_register_extension('table-scroll', [
        'priority' => 40,
        'hook' => function ($parser) {
            $parser->hook('afterParseTable', function ($html) {
                if (!is_string($html) || $html === '') {
                    return $html;
                }
                $converted = preg_replace('/\balign="(left|center|right)"/i', 'style="text-align: $1"', $html);
                if ($converted === null) {
                    $converted = $html;
                }
                return '<div class="table-scroll">' . $converted . '</div>';
            });
        },
    ]);

    // 代码窗口（服务端语法着色见 core/highlight.php）
    begonia_markdown_register_extension('code-window', [
        'priority' => 50,
        'hook' => function ($parser, array $context) {
            $parser->hook('afterParseCode', function ($html) use ($context) {
                return begonia_markdown_wrap_code_window($html, false, $context);
            });
            $parser->hook('afterParsePre', function ($html) use ($context) {
                return begonia_markdown_wrap_code_window($html, true, $context);
            });
        },
    ]);
}

/**
 * 启动：加载内置 shortcodes/*.php 并注册内置扩展
 *
 * 必须在 core/core.php 的 begonia_route_boot() 之前调用；未来 custom/shortcodes/*.php
 * 也会在这里追加加载（计划见 DESIGN.md）。
 */
function begonia_markdown_boot(): void
{
    static $booted = false;
    if ($booted) {
        return;
    }
    $booted = true;

    $files = glob(BEGONIA_DIR . '/shortcodes/*.php');
    if (is_array($files)) {
        sort($files);
        foreach ($files as $file) {
            require_once $file;
        }
    }

    begonia_markdown_register_builtin_extensions();
}
