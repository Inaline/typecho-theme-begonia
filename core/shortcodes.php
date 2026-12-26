<?php
/**
 * 短代码注册与解析（Hugo 风格语法）
 *
 * 语法：
 *   {{< name key="value" flag >}}      输出 HTML，不经过 Markdown 再解析
 *   {{% name key="value" %}}           渲染结果放回 Markdown 源码，随正文一起解析
 *   {{< name >}}...{{< /name >}}       成对短代码（注册时 paired => true）
 *   转义写法（Hugo 的注释包裹形式）：输出字面量 {{< ... >}} / {{% ... %}}
 *
 * 公开 API：
 *   begonia_shortcode_register($name, $definition)  注册短代码
 *   begonia_shortcode_get($name)                    读取已注册定义
 *   begonia_shortcode_all()                         读取全部定义
 *   begonia_shortcode_render($name, $params, $inner, $context)  按定义渲染为 HTML
 *
 * 参数解析规则：
 *   - 命名参数：key="value" / key='value' / key=value
 *   - 位置参数："value" / 裸词，按 params 声明顺序映射
 *   - 裸旗标（没有 =）：命中已声明的 bool 参数时取 true
 *   - bool 类型的 "false" / "0" / "off" / "no" / 空串为 false，其余非空为 true
 *   - required 参数缺失时渲染函数不会被调用，返回空串
 *   - 未在 params 中声明的命名参数原样放进 $params 交给渲染函数
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 短代码注册表（按引用返回，供内部读写）
 */
function &begonia_shortcode_registry()
{
    static $registry = [];
    return $registry;
}

/**
 * 规范化单个参数定义
 */
function begonia_shortcode_normalize_param_spec($spec): array
{
    if (!is_array($spec)) {
        $spec = ['default' => $spec];
    }
    $hasDefault = array_key_exists('default', $spec);
    $default = $hasDefault ? $spec['default'] : null;
    $type = isset($spec['type']) ? strtolower(trim((string)$spec['type'])) : '';
    if (!in_array($type, ['string', 'int', 'float', 'bool'], true)) {
        if ($hasDefault) {
            if (is_bool($default)) {
                $type = 'bool';
            } elseif (is_int($default)) {
                $type = 'int';
            } elseif (is_float($default)) {
                $type = 'float';
            } else {
                $type = 'string';
            }
        } else {
            $type = 'string';
        }
    }
    if (!$hasDefault) {
        if ($type === 'bool') {
            $default = false;
        } elseif ($type === 'int') {
            $default = 0;
        } elseif ($type === 'float') {
            $default = 0.0;
        } else {
            $default = '';
        }
    }
    return [
        'type'        => $type,
        'default'     => $default,
        'required'    => !empty($spec['required']),
        'description' => isset($spec['description']) ? (string)$spec['description'] : '',
    ];
}

/**
 * 注册短代码
 *
 * @param string $name 短代码名：字母开头，可含字母、数字、下划线、连字符
 * @param array $definition [
 *     'description' => '可选说明',
 *     'paired'      => false,  // 是否成对短代码（支持 {{< name >}}inner{{< /name >}}）
 *     'params'      => [
 *         'name' => '默认值',  // 标量简写：按默认值推断类型
 *         'page' => ['type' => 'int', 'default' => 1, 'required' => false, 'description' => '说明'],
 *     ],
 *     'render' => function (array $params, string $inner, array $context): string {},
 * ]
 * @return bool 名称非法或缺少 render 回调时返回 false
 */
function begonia_shortcode_register(string $name, array $definition): bool
{
    $name = trim($name);
    if ($name === '' || !preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $name)) {
        return false;
    }
    if (empty($definition['render']) || !is_callable($definition['render'])) {
        return false;
    }

    $params = [];
    if (isset($definition['params']) && is_array($definition['params'])) {
        foreach ($definition['params'] as $key => $spec) {
            if (is_int($key)) {
                // 列表写法：['bvid'] 表示必填字符串参数
                $paramName = trim((string)$spec);
                $spec = ['required' => true];
            } else {
                $paramName = trim((string)$key);
            }
            if ($paramName === '') {
                continue;
            }
            $params[$paramName] = begonia_shortcode_normalize_param_spec($spec);
        }
    }

    $registry = &begonia_shortcode_registry();
    $registry[$name] = [
        'name'        => $name,
        'description' => isset($definition['description']) ? (string)$definition['description'] : '',
        'paired'      => !empty($definition['paired']),
        'params'      => $params,
        'render'      => $definition['render'],
    ];
    return true;
}

/**
 * 读取已注册短代码定义
 */
function begonia_shortcode_get(string $name): ?array
{
    $registry = &begonia_shortcode_registry();
    return $registry[$name] ?? null;
}

/**
 * 读取全部已注册短代码定义
 */
function begonia_shortcode_all(): array
{
    $registry = &begonia_shortcode_registry();
    return $registry;
}

/**
 * 按参数类型转换值
 */
function begonia_shortcode_cast_param($value, string $type)
{
    if ($type === 'bool') {
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || is_float($value)) {
            return $value != 0;
        }
        $text = strtolower(trim((string)$value));
        return !in_array($text, ['false', '0', 'off', 'no', ''], true);
    }
    if ($type === 'int') {
        return is_int($value) ? $value : (int)$value;
    }
    if ($type === 'float') {
        return is_float($value) ? $value : (float)$value;
    }
    return is_scalar($value) ? (string)$value : '';
}

/**
 * 解析短代码标签内的参数文本
 */
function begonia_shortcode_parse_args(string $input, array $definition): array
{
    $params = isset($definition['params']) && is_array($definition['params']) ? $definition['params'] : [];
    $named = [];
    $positional = [];
    $len = strlen($input);
    $i = 0;

    $isSpace = function ($ch) {
        return $ch === ' ' || $ch === "\t" || $ch === "\n" || $ch === "\r" || $ch === "\f" || $ch === "\v";
    };
    $readQuoted = function (string $quote) use ($input, $len, &$i): string {
        $i++; // 跳过起始引号
        $buf = '';
        while ($i < $len) {
            $ch = $input[$i];
            if ($ch === '\\' && $i + 1 < $len) {
                $buf .= $input[$i + 1];
                $i += 2;
                continue;
            }
            if ($ch === $quote) {
                $i++;
                break;
            }
            $buf .= $ch;
            $i++;
        }
        return $buf;
    };

    while ($i < $len) {
        while ($i < $len && $isSpace($input[$i])) {
            $i++;
        }
        if ($i >= $len) {
            break;
        }
        $ch = $input[$i];
        if ($ch === '"' || $ch === "'") {
            $positional[] = $readQuoted($ch);
            continue;
        }

        // 读裸词直到空白或 =
        $start = $i;
        while ($i < $len && !$isSpace($input[$i]) && $input[$i] !== '=') {
            $i++;
        }
        $token = substr($input, $start, $i - $start);

        $j = $i;
        while ($j < $len && $isSpace($input[$j])) {
            $j++;
        }
        if ($j < $len && $input[$j] === '=') {
            // 命名参数
            $i = $j + 1;
            while ($i < $len && $isSpace($input[$i])) {
                $i++;
            }
            if ($i < $len && ($input[$i] === '"' || $input[$i] === "'")) {
                $value = $readQuoted($input[$i]);
            } else {
                $valueStart = $i;
                while ($i < $len && !$isSpace($input[$i])) {
                    $i++;
                }
                $value = substr($input, $valueStart, $i - $valueStart);
            }
            if ($token !== '') {
                $named[$token] = $value;
            }
            continue;
        }

        // 裸词：bool 参数名作为旗标，其余作为位置参数
        if ($token !== '') {
            $isBoolFlag = isset($params[$token]) && (($params[$token]['type'] ?? '') === 'bool');
            if ($isBoolFlag && !array_key_exists($token, $named)) {
                $named[$token] = true;
            } else {
                $positional[] = $token;
            }
        }
    }

    // 位置参数按 params 声明顺序映射到尚未给定的参数
    $keys = array_keys($params);
    $posIndex = 0;
    foreach ($positional as $value) {
        while ($posIndex < count($keys) && array_key_exists($keys[$posIndex], $named)) {
            $posIndex++;
        }
        if ($posIndex < count($keys)) {
            $named[$keys[$posIndex]] = $value;
            $posIndex++;
        }
    }

    return $named;
}

/**
 * 合并默认值、类型转换并检查必填参数；缺失必填参数时返回 null
 */
function begonia_shortcode_resolve_params(array $definition, array $raw): ?array
{
    $declared = isset($definition['params']) && is_array($definition['params']) ? $definition['params'] : [];
    $named = [];
    $positional = [];
    foreach ($raw as $key => $value) {
        if (is_int($key)) {
            $positional[] = $value;
        } else {
            $named[$key] = $value;
        }
    }
    if ($positional) {
        $keys = array_keys($declared);
        $posIndex = 0;
        foreach ($positional as $value) {
            while ($posIndex < count($keys) && array_key_exists($keys[$posIndex], $named)) {
                $posIndex++;
            }
            if ($posIndex < count($keys)) {
                $named[$keys[$posIndex]] = $value;
                $posIndex++;
            }
        }
    }

    $resolved = [];
    foreach ($declared as $paramName => $spec) {
        if (!array_key_exists($paramName, $named)) {
            if (!empty($spec['required'])) {
                return null;
            }
            $resolved[$paramName] = $spec['default'];
            continue;
        }
        $resolved[$paramName] = begonia_shortcode_cast_param($named[$paramName], $spec['type']);
    }
    foreach ($named as $key => $value) {
        if (!array_key_exists($key, $declared)) {
            $resolved[$key] = $value;
        }
    }
    return $resolved;
}

/**
 * 按注册定义把参数渲染为 HTML 字符串（任务列表映射到 checkbox 等场景复用）
 */
function begonia_shortcode_render(string $name, array $params = [], string $inner = '', array $context = []): string
{
    $definition = begonia_shortcode_get($name);
    if (!$definition) {
        return '';
    }
    $resolved = begonia_shortcode_resolve_params($definition, $params);
    if ($resolved === null) {
        return '';
    }
    $context['name'] = $name;
    if (!isset($context['mode'])) {
        $context['mode'] = 'raw';
    }
    try {
        $result = call_user_func($definition['render'], $resolved, $inner, $context);
    } catch (\Throwable $e) {
        if (defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
            error_log('[begonia] shortcode "' . $name . '": ' . $e->getMessage());
        }
        return '';
    }
    if (is_string($result)) {
        return $result;
    }
    if (is_int($result) || is_float($result)) {
        return (string)$result;
    }
    if ($result instanceof \Stringable) {
        return (string)$result;
    }
    return '';
}

/**
 * 计算不应解析短代码的区间：围栏代码块与行内代码
 *
 * 返回 [[start, end], ...]（按起始偏移升序，end 不含）。
 */
function begonia_shortcodes_protected_ranges(string $text): array
{
    $ranges = [];
    $len = strlen($text);
    if ($len === 0) {
        return $ranges;
    }

    $lines = [];
    $offset = 0;
    while ($offset < $len) {
        $nl = strpos($text, "\n", $offset);
        if ($nl === false) {
            $lines[] = [$offset, $len, substr($text, $offset)];
            break;
        }
        $lines[] = [$offset, $nl, substr($text, $offset, $nl - $offset)];
        $offset = $nl + 1;
    }

    $fence = null;
    $fenceStart = 0;
    foreach ($lines as $lineInfo) {
        [$lineStart, $lineEnd, $line] = $lineInfo;
        // 引用前缀在 HyperDown 中会先被剥离，围栏判定也随之剥离
        $check = preg_replace('/^(?:[ \t]*>[ \t]?)*/', '', $line);
        if ($check === null) {
            $check = $line;
        }

        if ($fence !== null) {
            // 与 HyperDown parseBlockCode 一致：闭合围栏必须与开启串完全相同
            if (preg_match('/^(\s*)(~{3,}|`{3,})([^`~]*)$/i', $check, $m) && $m[2] === $fence) {
                $ranges[] = [$fenceStart, $lineEnd];
                $fence = null;
            }
            continue;
        }

        if (preg_match('/^(\s*)(~{3,}|`{3,})([^`~]*)$/i', $check, $m)) {
            $fence = $m[2];
            $fenceStart = $lineStart;
            continue;
        }

        // 行内代码：同长度反引号串配对（HyperDown 按行内处理）
        $i = 0;
        $lineLen = strlen($line);
        while ($i < $lineLen) {
            $pos = strpos($line, '`', $i);
            if ($pos === false) {
                break;
            }
            $run = 1;
            while ($pos + $run < $lineLen && $line[$pos + $run] === '`') {
                $run++;
            }
            $search = $pos + $run;
            $close = -1;
            while (($p = strpos($line, '`', $search)) !== false) {
                $r = 1;
                while ($p + $r < $lineLen && $line[$p + $r] === '`') {
                    $r++;
                }
                if ($r === $run) {
                    $close = $p;
                    break;
                }
                $search = $p + $r;
            }
            if ($close < 0) {
                $i = $pos + $run;
                continue;
            }
            $ranges[] = [$lineStart + $pos, $lineStart + $close + $run];
            $i = $close + $run;
        }
    }

    if ($fence !== null) {
        $ranges[] = [$fenceStart, $len];
    }

    return $ranges;
}

/**
 * 若偏移位于受保护区间内，返回该区间结束位置；否则返回 null
 */
function begonia_shortcodes_protected_end(int $pos, array $ranges): ?int
{
    foreach ($ranges as $range) {
        if ($pos < $range[0]) {
            break;
        }
        if ($pos >= $range[0] && $pos < $range[1]) {
            return $range[1];
        }
    }
    return null;
}

/**
 * 从 $start 读取一个短代码标签（不校验是否在代码块内）
 */
function begonia_shortcodes_read_tag(string $text, int $start): ?array
{
    $len = strlen($text);
    if ($start + 2 >= $len) {
        return null;
    }
    $open = $text[$start + 2];
    if ($open !== '<' && $open !== '%') {
        return null;
    }
    $pos = $start + 3;
    $isSpace = function ($ch) {
        return $ch === ' ' || $ch === "\t" || $ch === "\n" || $ch === "\r";
    };
    while ($pos < $len && $isSpace($text[$pos])) {
        $pos++;
    }

    $closing = false;
    if ($pos < $len && $text[$pos] === '/') {
        $closing = true;
        $pos++;
        while ($pos < $len && $isSpace($text[$pos])) {
            $pos++;
        }
    }

    if ($pos >= $len || !preg_match('/\G[A-Za-z][A-Za-z0-9_-]*/', $text, $m, 0, $pos)) {
        return null;
    }
    $name = $m[0];
    $pos += strlen($name);

    $closeChar = $open === '<' ? '>' : '%';
    $argsStart = $pos;
    $quote = '';
    $found = false;
    $i = $pos;
    for (; $i < $len; $i++) {
        $ch = $text[$i];
        if ($quote !== '') {
            if ($ch === '\\' && $i + 1 < $len) {
                $i++;
                continue;
            }
            if ($ch === $quote) {
                $quote = '';
            }
            continue;
        }
        if ($ch === '"' || $ch === "'") {
            $quote = $ch;
            continue;
        }
        if ($ch === $closeChar && substr($text, $i, 3) === $closeChar . '}}') {
            $found = true;
            break;
        }
        if ($i - $argsStart > 4096) {
            return null;
        }
    }
    if (!$found) {
        return null;
    }

    $args = substr($text, $argsStart, $i - $argsStart);
    if ($closing && trim($args) !== '') {
        return null;
    }

    return [
        'start'   => $start,
        'end'     => $i + 3,
        'name'    => $name,
        'closing' => $closing,
        'mode'    => $open === '<' ? 'raw' : 'markdown',
        'args'    => $closing ? '' : $args,
    ];
}

/**
 * 查找下一个不在代码保护区间内的短代码标签
 */
function begonia_shortcodes_find_next_tag(string $text, int $offset, array $ranges): ?array
{
    $len = strlen($text);
    while ($offset < $len) {
        $p1 = strpos($text, '{{<', $offset);
        $p2 = strpos($text, '{{%', $offset);
        if ($p1 === false && $p2 === false) {
            return null;
        }
        if ($p1 === false) {
            $start = $p2;
        } elseif ($p2 === false) {
            $start = $p1;
        } else {
            $start = min($p1, $p2);
        }

        $protectedEnd = begonia_shortcodes_protected_end($start, $ranges);
        if ($protectedEnd !== null) {
            $offset = max($protectedEnd, $start + 3);
            continue;
        }

        $tag = begonia_shortcodes_read_tag($text, $start);
        if ($tag !== null) {
            return $tag;
        }
        $offset = $start + 3;
    }
    return null;
}

/**
 * 解析并渲染文本中的全部短代码
 *
 * @param string $text 待处理文本
 * @param callable $makePlaceholder function (string $html): string，注册 HTML 并返回占位符 token
 * @param array $context 渲染上下文
 */
function begonia_shortcodes_parse_text(string $text, callable $makePlaceholder, array $context = []): string
{
    if (strpos($text, '{{<') === false && strpos($text, '{{%') === false) {
        return $text;
    }

    $ranges = begonia_shortcodes_protected_ranges($text);
    $tokens = [];
    $offset = 0;
    while (($tag = begonia_shortcodes_find_next_tag($text, $offset, $ranges)) !== null) {
        $tokens[] = $tag;
        $offset = $tag['end'];
    }
    if (!$tokens) {
        return $text;
    }

    $out = '';
    $cursor = 0;
    $i = 0;
    $n = count($tokens);
    while ($i < $n) {
        $tok = $tokens[$i];
        if (!empty($tok['closing'])) {
            $i++;
            continue;
        }
        $definition = begonia_shortcode_get($tok['name']);
        if (!$definition) {
            $i++;
            continue;
        }

        $paired = !empty($definition['paired']);
        $inner = '';
        $spanEnd = $tok['end'];
        $nextIndex = $i + 1;

        if ($paired) {
            $depth = 1;
            $closeIndex = null;
            for ($j = $i + 1; $j < $n; $j++) {
                $t = $tokens[$j];
                if ($t['name'] !== $tok['name'] || $t['mode'] !== $tok['mode']) {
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
                // 成对短代码缺少闭合标签：原样保留
                $i++;
                continue;
            }
            $inner = substr($text, $tok['end'], $tokens[$closeIndex]['start'] - $tok['end']);
            $spanEnd = $tokens[$closeIndex]['end'];
            $nextIndex = $closeIndex + 1;
        }

        $rawArgs = begonia_shortcode_parse_args((string)$tok['args'], $definition);
        $renderContext = $context;
        $renderContext['name'] = $tok['name'];
        $renderContext['mode'] = $tok['mode'];
        $html = begonia_shortcode_render($tok['name'], $rawArgs, $inner, $renderContext);

        if ($html === '') {
            $replacement = '';
        } elseif ($tok['mode'] === 'markdown') {
            $replacement = $html;
        } else {
            $replacement = $makePlaceholder($html);
        }

        $out .= substr($text, $cursor, $tok['start'] - $cursor) . $replacement;
        $cursor = $spanEnd;
        $i = $nextIndex;
    }
    $out .= substr($text, $cursor);

    return $out;
}
