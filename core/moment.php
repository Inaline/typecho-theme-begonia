<?php
/**
 * 动态（moments）辅助：正文末尾 JSON 标记的解析与序列化
 *
 * 动态配图等配置以紧凑 JSON 追加在正文末尾：
 *   %%JSON%%{"images":["https://example.com/a.jpg"],"columns":3}
 * 其中 columns 为前端渲染时每行图片数（2 或 3）。
 *
 * 只有标记后的内容能解析为合法配置时才按动态配置处理；
 * 否则原样保留，前端 / 编辑器可将其当作普通文本对待。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 动态正文 JSON 标记
 */
function begonia_moment_marker()
{
    return '%%JSON%%';
}

/**
 * 规范化动态配置（数组或 JSON 字符串）
 *
 * @param mixed $raw
 * @return array{images: array<int, string>, columns: int}|null 无法识别时返回 null
 */
function begonia_moment_normalize_config($raw)
{
    if (is_string($raw)) {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }
        $raw = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return null;
        }
    }
    if (!is_array($raw)) {
        return null;
    }
    if (
        !array_key_exists('images', $raw)
        && !array_key_exists('columns', $raw)
        && !array_key_exists('cols', $raw)
    ) {
        return null;
    }

    $images = [];
    $rawImages = (isset($raw['images']) && is_array($raw['images'])) ? $raw['images'] : [];
    foreach ($rawImages as $image) {
        if (!is_string($image)) {
            continue;
        }
        $image = trim($image);
        if ($image === '') {
            continue;
        }
        // 只接受 http(s) 与站内路径，避免把 javascript: 等非法协议写入配图配置
        if (!preg_match('#^(https?://|/)#i', $image)) {
            continue;
        }
        $images[] = $image;
        if (count($images) >= 36) {
            break;
        }
    }

    $columns = 3;
    if (array_key_exists('columns', $raw)) {
        $columns = (int)$raw['columns'];
    } elseif (array_key_exists('cols', $raw)) {
        $columns = (int)$raw['cols'];
    }
    if ($columns !== 2 && $columns !== 3) {
        $columns = 3;
    }

    return [
        'images'  => $images,
        'columns' => $columns,
    ];
}

/**
 * 把正文拆成「去除尾部动态标记的正文」与「动态配置」
 *
 * 标记后无法解析为合法配置时不做任何改动，按普通文本处理。
 *
 * @param string $text
 * @return array{0: string, 1: array{images: array<int, string>, columns: int}|null}
 */
function begonia_moment_split_text($text)
{
    $text = (string)$text;
    $marker = begonia_moment_marker();
    $pos = strrpos($text, $marker);
    if ($pos === false) {
        return [$text, null];
    }
    $jsonText = trim(substr($text, $pos + strlen($marker)));
    if ($jsonText === '') {
        return [$text, null];
    }
    $config = begonia_moment_normalize_config($jsonText);
    if ($config === null) {
        return [$text, null];
    }
    return [rtrim(substr($text, 0, $pos)), $config];
}

/**
 * 生成动态 JSON 标记（没有图片时返回空字符串）
 *
 * @param array{images?: array<int, string>, columns?: int} $config
 * @return string
 */
function begonia_moment_build_marker(array $config)
{
    $normalized = begonia_moment_normalize_config($config);
    if ($normalized === null || !$normalized['images']) {
        return '';
    }
    return begonia_moment_marker() . json_encode(
        [
            'images'  => $normalized['images'],
            'columns' => $normalized['columns'],
        ],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
}

/**
 * 用新的动态配置替换正文末尾的标记；没有图片时移除旧标记
 *
 * @param string $text
 * @param array{images?: array<int, string>, columns?: int} $config
 * @return string
 */
function begonia_moment_apply_text($text, array $config)
{
    list($clean) = begonia_moment_split_text($text);
    $clean = rtrim($clean);
    $marker = begonia_moment_build_marker($config);
    if ($marker === '') {
        return $clean;
    }
    return ($clean === '' ? '' : $clean . "\n\n") . $marker;
}
