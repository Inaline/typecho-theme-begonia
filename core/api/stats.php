<?php
/**
 * 统计接口
 *
 * POST /api/stats/visits
 *   Content-Type: application/json
 *   {"path": "/posts/start.html", "post_id": 1}
 *
 * 仅由前端 JS 调用。PHP 渲染页面时只读统计结果，不写计数，
 * 避免爬虫（不执行 JS）和 Swup 预取 / 页面请求被重复计入。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 读取并解析 JSON 请求体；失败时直接输出错误响应
 *
 * @return array<string, mixed>
 */
function begonia_api_read_json_body()
{
    $contentType = isset($_SERVER['CONTENT_TYPE'])
        ? (string)$_SERVER['CONTENT_TYPE']
        : (isset($_SERVER['HTTP_CONTENT_TYPE']) ? (string)$_SERVER['HTTP_CONTENT_TYPE'] : '');
    $contentType = strtolower(trim(explode(';', $contentType)[0]));
    if ($contentType !== 'application/json') {
        begonia_route_fail(415, 'unsupported_media_type', '请求必须使用 application/json 格式。');
    }

    $raw = file_get_contents('php://input');
    if (!is_string($raw)) {
        $raw = '';
    }
    if (strlen($raw) > 4096) {
        begonia_route_fail(413, 'payload_too_large', '请求内容过大。');
    }
    if (trim($raw) === '') {
        begonia_route_fail(400, 'invalid_json', '请求体不能为空。');
    }

    $payload = json_decode($raw, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($payload)) {
        begonia_route_fail(400, 'invalid_json', '请求体不是合法的 JSON 对象。');
    }
    return $payload;
}

/**
 * 校验并规范化页面路径
 */
function begonia_api_validate_path($path)
{
    if (!is_string($path)) {
        begonia_route_fail(400, 'invalid_path', 'path 必须是字符串。');
    }
    $path = trim($path);
    if (
        $path === ''
        || strlen($path) > 255
        || $path[0] !== '/'
        || strpos($path, '//') === 0
        || preg_match('/[?#\x00-\x1F\x7F\\\\]/', $path)
    ) {
        begonia_route_fail(400, 'invalid_path', 'path 必须是以 / 开头的站内路径。');
    }
    return $path;
}

/**
 * 校验可选的文章 ID
 *
 * @return int|null
 */
function begonia_api_validate_post_id(array $payload)
{
    if (!array_key_exists('post_id', $payload) || $payload['post_id'] === null || $payload['post_id'] === '') {
        return null;
    }

    $raw = $payload['post_id'];
    if (is_int($raw)) {
        $postId = $raw;
    } elseif (is_string($raw) && ctype_digit($raw)) {
        $postId = (int)$raw;
    } else {
        begonia_route_fail(400, 'invalid_post_id', 'post_id 必须是正整数。');
        return null;
    }

    if ($postId <= 0) {
        begonia_route_fail(400, 'invalid_post_id', 'post_id 必须是正整数。');
    }
    if (!begonia_stats_post_exists($postId)) {
        begonia_route_fail(400, 'invalid_post_id', 'post_id 对应的文章不存在或未发布。');
    }
    return $postId;
}

/**
 * POST /api/stats/visits
 */
function begonia_api_stats_visit()
{
    $payload = begonia_api_read_json_body();
    if (!array_key_exists('path', $payload)) {
        begonia_route_fail(400, 'invalid_path', '缺少 path 参数。');
    }
    $path = begonia_api_validate_path($payload['path']);
    $postId = begonia_api_validate_post_id($payload);

    $visit = begonia_stats_record_visit();
    if (!empty($visit['set_cookie'])) {
        begonia_stats_set_visitor_cookie($visit['visitor']);
    }

    $post = null;
    if ($postId !== null) {
        $views = begonia_stats_increment_post_views($postId);
        if ($views !== null) {
            $post = [
                'cid'   => $postId,
                'views' => $views,
            ];
        }
    }

    begonia_route_json([
        'path' => $path,
        'post' => $post,
        'site' => begonia_stats_summary(),
    ]);
}
