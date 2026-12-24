<?php
/**
 * 搜索接口
 *
 * POST /api/search
 *   Content-Type: application/json
 *   {"q": "关键词", "page": 1, "page_size": 10}
 *
 * q 必填（1–100 字符）；page 可选正整数（默认 1）；
 * page_size 可选 1–50 的整数（默认 10，浮层传 5，搜索页传 10）。
 * 返回分页后的文章 / 动态搜索结果，供全屏搜索浮层与搜索页共用。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 读取可选的整型参数（仅接受整数或纯数字字符串）
 *
 * @param array $payload
 * @param string $key
 * @param int $default
 * @param int $min
 * @param int $max
 * @param string $code
 * @param string $message
 * @return int
 */
function begonia_api_search_int_arg(array $payload, $key, $default, $min, $max, $code, $message)
{
    if (!array_key_exists($key, $payload) || $payload[$key] === null || $payload[$key] === '') {
        return $default;
    }

    $raw = $payload[$key];
    if (is_int($raw)) {
        $value = $raw;
    } elseif (is_string($raw) && ctype_digit($raw)) {
        $value = (int)$raw;
    } else {
        begonia_route_fail(400, $code, $message);
        return $default;
    }

    if ($value < $min || $value > $max) {
        begonia_route_fail(400, $code, $message);
    }
    return $value;
}

/**
 * POST /api/search
 */
function begonia_api_search()
{
    $payload = begonia_route_read_json_body(4096);

    if (!array_key_exists('q', $payload) || !is_string($payload['q'])) {
        begonia_route_fail(400, 'invalid_query', '请输入要搜索的关键词。');
    }
    $query = function_exists('begonia_query_search_normalize_query')
        ? begonia_query_search_normalize_query($payload['q'])
        : trim($payload['q']);
    if ($query === '') {
        begonia_route_fail(400, 'invalid_query', '请输入要搜索的关键词。');
    }
    if (mb_strlen($query, 'UTF-8') > 100) {
        begonia_route_fail(400, 'invalid_query', '关键词不能超过 100 个字符。');
    }

    $page = begonia_api_search_int_arg(
        $payload,
        'page',
        1,
        1,
        PHP_INT_MAX,
        'invalid_page',
        '页码必须是正整数。'
    );
    $pageSize = begonia_api_search_int_arg(
        $payload,
        'page_size',
        10,
        1,
        50,
        'invalid_page_size',
        '每页条数必须是 1 到 50 之间的整数。'
    );

    $result = begonia_query_search([
        'q'         => $query,
        'page'      => $page,
        'page_size' => $pageSize,
    ]);

    begonia_route_json($result);
}
