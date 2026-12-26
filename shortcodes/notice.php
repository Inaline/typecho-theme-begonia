<?php
/**
 * notice 短代码：提示块（对应 Hugo shortcodes/notice.html）
 *
 * 用法（块级短代码，独占一行并与上下内容以空行分隔）：
 *   {{< notice >}}正文{{< /notice >}}
 *   {{< notice tip >}}正文{{< /notice >}}
 *   {{< notice type="warning" title="部署前检查" >}}正文{{< /notice >}}
 *   {{< notice type="tip" icon="fa-solid fa-rocket" >}}正文{{< /notice >}}
 *   {{< notice title="" >}}正文{{< /notice >}}
 *
 * 参数：
 *   type   note / tip / important / warning / caution，默认 note；也可写成第一个位置参数
 *   title  标题文字（支持行内 Markdown）；不写用类型中文名，显式 title="" 隐藏标题行
 *   icon   完整的 Font Awesome 类名；不写用类型默认图标
 *
 * 正文递归调用 begonia_markdown_render()，可嵌套列表、代码块与其他短代码；
 * 与 GFM Alerts 渲染钩子共用 components/notice.php 输出的同一套 .md-notice 结构。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 标题行内 Markdown 渲染：单段落时去掉外层 <p>；含块级标签时回退为转义原文
 */
function begonia_notice_shortcode_title_html(string $title, array $context): string
{
    // 外层转义短代码占位符还原为原始写法，由内层管线重新转义
    if (isset($context['restore_source']) && is_callable($context['restore_source'])) {
        $title = (string)$context['restore_source']($title);
    }
    $ctx = [];
    if (array_key_exists('cid', $context)) {
        $ctx['cid'] = $context['cid'];
    }
    if (array_key_exists('content_type', $context)) {
        $ctx['content_type'] = $context['content_type'];
    }
    $rendered = trim(begonia_markdown_render($title, $ctx));
    if (preg_match('/^<p(?:\s[^>]*)?>([\s\S]*)<\/p>$/', $rendered, $m)) {
        $inner = $m[1];
        if (!preg_match('/<(?:p|div|ul|ol|li|h[1-6]|pre|blockquote|table|hr)(?:\s|>|\/)/i', $inner)) {
            return $inner;
        }
    }
    return begonia_e($title);
}

begonia_shortcode_register('notice', [
    'description' => '提示块（与 GFM Alerts 共用 .md-notice 样式）',
    'paired' => true,
    'params' => [
        'type'  => ['type' => 'string', 'default' => 'note', 'description' => '提示块类型：note / tip / important / warning / caution'],
        'title' => ['type' => 'string', 'default' => null, 'description' => '标题文字（支持行内 Markdown），显式留空隐藏标题行'],
        'icon'  => ['type' => 'string', 'default' => '', 'description' => '自定义图标（完整 Font Awesome 类名）'],
    ],
    'render' => function (array $params, string $inner, array $context): string {
        $type = trim((string)($params['type'] ?? ''));
        if ($type === '') {
            $type = 'note';
        }
        $meta = begonia_notice_meta($type);

        $ctx = [];
        if (array_key_exists('cid', $context)) {
            $ctx['cid'] = $context['cid'];
        }
        if (array_key_exists('content_type', $context)) {
            $ctx['content_type'] = $context['content_type'];
        }

        $bodyInner = trim($inner, " \t\n\r");
        // 外层转义短代码占位符还原为原始写法，由内层管线重新转义
        if ($bodyInner !== '' && isset($context['restore_source']) && is_callable($context['restore_source'])) {
            $bodyInner = (string)$context['restore_source']($bodyInner);
        }
        $body = $bodyInner === '' ? '' : begonia_markdown_render($bodyInner, $ctx);

        $vars = [
            'type' => $meta['type'],
            'body' => $body,
        ];
        if (array_key_exists('title', $params) && $params['title'] !== null) {
            $title = (string)$params['title'];
            $vars['title'] = trim($title) === '' ? '' : begonia_notice_shortcode_title_html($title, $context);
        }
        $icon = trim((string)($params['icon'] ?? ''));
        if ($icon !== '') {
            $vars['icon'] = $icon;
        }
        return begonia_component_html('notice.php', $vars);
    },
]);
