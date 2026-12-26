<?php
/**
 * tabs / tab 短代码：标签页（对应 Hugo shortcodes/tabs.html / tab.html）
 *
 * 用法（块级短代码，独占一行并与上下内容以空行分隔）：
 *   {{< tabs >}}
 *   {{< tab name="标签一" >}}
 *   面板内容。
 *   {{< /tab >}}
 *   {{< tab name="标签二" icon="fa-solid fa-code" >}}
 *   面板内容。
 *   {{< /tab >}}
 *   {{< /tabs >}}
 *
 * tabs 参数：
 *   label  导航区的无障碍名称，默认「标签页」
 *   id     根元素 id，同时作为各面板 id 的前缀；省略时按请求内序号自动生成 tabs-N
 * tab 参数：
 *   name   标签文字，默认「标签」；也接受第一个位置参数
 *   icon   可选的 Font Awesome 类名
 *
 * 只注册 tabs；tab 仅作为 tabs 的子标签由本文件解析，单独写 tab 时原样保留。
 * 面板内容递归调用 begonia_markdown_render()，可继续嵌套 Markdown 与其他短代码；
 * 面板内的标题带上 data-toc-ignore，供 begonia_query_apply_heading_ids() 排除出目录。
 * 输出结构与 Hugo tabs.html / tab.html 同构，交互复用 assets/js/tabs.js。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 从 tabs 的内部文本解析顶层 tab 子标签
 *
 * 跳过围栏代码块 / 行内代码中的标签，并跳过嵌套 tabs 内部归内层处理的 tab。
 *
 * @return array<int, array{args:string, mode:string, inner:string}>
 */
function begonia_tabs_parse_panels(string $inner): array
{
    if ($inner === '') {
        return [];
    }
    $ranges = begonia_shortcodes_protected_ranges($inner);
    $tokens = [];
    $offset = 0;
    while (($tag = begonia_shortcodes_find_next_tag($inner, $offset, $ranges)) !== null) {
        $tokens[] = $tag;
        $offset = $tag['end'];
    }

    $panels = [];
    $count = count($tokens);
    $i = 0;
    while ($i < $count) {
        $tok = $tokens[$i];
        if (!empty($tok['closing'])) {
            $i++;
            continue;
        }
        if ($tok['name'] === 'tabs') {
            // 嵌套 tabs 整段跳过：内部的 tab 归内层解析
            $depth = 1;
            $j = $i + 1;
            for (; $j < $count; $j++) {
                $t = $tokens[$j];
                if ($t['name'] !== 'tabs' || $t['mode'] !== $tok['mode']) {
                    continue;
                }
                if (!empty($t['closing'])) {
                    $depth--;
                    if ($depth === 0) {
                        break;
                    }
                } else {
                    $depth++;
                }
            }
            $i = $j + 1;
            continue;
        }
        if ($tok['name'] !== 'tab') {
            $i++;
            continue;
        }
        // 找配对的闭合标签（同名同模式，支持 tab 嵌套计数）
        $depth = 1;
        $closeIndex = null;
        for ($j = $i + 1; $j < $count; $j++) {
            $t = $tokens[$j];
            if ($t['name'] !== 'tab' || $t['mode'] !== $tok['mode']) {
                continue;
            }
            if (!empty($t['closing'])) {
                $depth--;
                if ($depth === 0) {
                    $closeIndex = $j;
                    break;
                }
            } else {
                $depth++;
            }
        }
        if ($closeIndex === null) {
            // 缺少闭合标签的 tab 原样忽略
            $i++;
            continue;
        }
        $panels[] = [
            'args'  => (string)$tok['args'],
            'mode'  => (string)$tok['mode'],
            'inner' => substr($inner, $tok['end'], $tokens[$closeIndex]['start'] - $tok['end']),
        ];
        $i = $closeIndex + 1;
    }
    return $panels;
}

/**
 * 面板正文交给 Markdown 管线渲染，并给其中的标题打上目录排除标记
 */
function begonia_tabs_render_panel_body(string $inner, array $context): string
{
    $inner = trim($inner, " \t\n\r");
    if ($inner === '') {
        return '';
    }
    // 外层转义短代码占位符还原为原始 `{{</* … */>}}` 写法，由内层管线重新转义（代码块内才会显示字面量）
    if (isset($context['restore_source']) && is_callable($context['restore_source'])) {
        $inner = (string)$context['restore_source']($inner);
    }
    $ctx = [];
    if (array_key_exists('cid', $context)) {
        $ctx['cid'] = $context['cid'];
    }
    if (array_key_exists('content_type', $context)) {
        $ctx['content_type'] = $context['content_type'];
    }
    $body = begonia_markdown_render($inner, $ctx);
    $marked = preg_replace_callback('/<h([1-6])(\s[^>]*)?>/i', function ($m) {
        $attrs = isset($m[2]) ? $m[2] : '';
        if (preg_match('/\bdata-toc-ignore\b/i', $attrs)) {
            return $m[0];
        }
        return '<h' . $m[1] . $attrs . ' data-toc-ignore>';
    }, $body);
    return is_string($marked) ? $marked : $body;
}

begonia_shortcode_register('tabs', [
    'description' => '标签页（内部放置一个或多个 tab 子短代码）',
    'paired' => true,
    'params' => [
        'label' => ['type' => 'string', 'default' => '标签页', 'description' => '导航区的无障碍名称'],
        'id'    => ['type' => 'string', 'default' => '', 'description' => '根元素 id 与各面板 id 的前缀，省略时自动生成'],
    ],
    'render' => function (array $params, string $inner, array $context): string {
        static $tabsSeq = 0;
        static $usedIds = [];

        $panels = begonia_tabs_parse_panels($inner);
        if (!$panels) {
            if (defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
                error_log('[begonia] tabs: no tab child found');
            }
            return '';
        }

        $rawId = trim((string)($params['id'] ?? ''));
        // id 用于属性输出与各面板 id 前缀：只把空白 / 控制字符换成连字符，其余按原样使用
        $base = preg_replace('/[\s\x00-\x1F\x7F]+/u', '-', $rawId);
        if (!is_string($base)) {
            $base = '';
        }
        if ($base !== '' && $base !== $rawId && defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
            error_log('[begonia] tabs: id "' . $rawId . '" sanitized to "' . $base . '"');
        }
        if ($base === '') {
            do {
                $base = 'tabs-' . $tabsSeq++;
            } while (isset($usedIds[$base]));
        }
        $usedIds[$base] = true;

        $label = trim((string)($params['label'] ?? ''));
        if ($label === '') {
            $label = '标签页';
        }

        $tabArgsDefinition = ['params' => [
            'name' => ['type' => 'string', 'default' => ''],
            'icon' => ['type' => 'string', 'default' => ''],
        ]];

        $items = [];
        foreach ($panels as $panel) {
            $raw = begonia_shortcode_parse_args($panel['args'], $tabArgsDefinition);
            $name = isset($raw['name']) ? trim((string)$raw['name']) : '';
            if ($name === '') {
                $name = '标签';
                if (defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
                    error_log('[begonia] tab: missing name, fallback to 标签');
                }
            }
            $icon = isset($raw['icon']) ? trim((string)$raw['icon']) : '';
            $items[] = [
                'name' => $name,
                'icon' => $icon,
                'body' => begonia_tabs_render_panel_body($panel['inner'], $context),
            ];
        }

        $html = '<div class="tabs" data-tabs id="' . begonia_attr($base) . '">' . "\n";
        $html .= '<div class="tabs-nav" role="tablist" aria-label="' . begonia_attr($label) . '" hidden>' . "\n";
        foreach ($items as $index => $item) {
            $isFirst = $index === 0;
            $tabId = $base . '-' . $index;
            $html .= '<button type="button" class="tabs-tab' . ($isFirst ? ' is-active' : '') . '"'
                . ' id="' . begonia_attr($tabId . '-tab') . '"'
                . ' role="tab"'
                . ' aria-controls="' . begonia_attr($tabId . '-panel') . '"'
                . ' aria-selected="' . ($isFirst ? 'true' : 'false') . '"'
                . ' tabindex="' . ($isFirst ? '0' : '-1') . '"'
                . ' data-tabs-tab>';
            if ($item['icon'] !== '') {
                $html .= '<i class="' . begonia_attr($item['icon']) . '" aria-hidden="true"></i>';
            }
            $html .= '<span>' . begonia_e($item['name']) . '</span></button>' . "\n";
        }
        $html .= '</div>' . "\n";
        $html .= '<div class="tabs-panels">' . "\n";
        foreach ($items as $index => $item) {
            $isFirst = $index === 0;
            $tabId = $base . '-' . $index;
            $html .= '<div class="tabs-panel' . ($isFirst ? ' is-active' : '') . '"'
                . ' id="' . begonia_attr($tabId . '-panel') . '"'
                . ' role="tabpanel"'
                . ' aria-labelledby="' . begonia_attr($tabId . '-tab') . '"'
                . ' tabindex="0" data-tabs-panel>' . "\n";
            $html .= '<p class="tabs-panel-label">' . begonia_e($item['name']) . '</p>' . "\n";
            if ($item['body'] !== '') {
                $html .= $item['body'] . "\n";
            }
            $html .= '</div>' . "\n";
        }
        $html .= '</div>' . "\n";
        $html .= '</div>';
        return $html;
    },
]);
