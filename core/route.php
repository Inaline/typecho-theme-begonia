<?php
/**
 * 主题 REST API 路由
 *
 * Typecho 没有为自定义接口提供路由入口，这里通过 `index.php:begin` Hook 让主题
 * 函数在 Router::dispatch() 之前加载，然后按请求方法 + 路径手动匹配 `/api/*`；
 * 命中后直接输出 JSON 并 exit，不再进入 Archive 渲染。
 *
 * 响应约定：
 *   成功：HTTP 2xx + {"data": ...}
 *   失败：HTTP 4xx/5xx + {"error": {"code": "...", "message": "..."}}
 * 浏览器直接访问接口地址时，错误交给 core/error.php 的 Error Handler 渲染主题错误页；
 * 应用 / fetch 请求（Accept: application/json）仍返回 JSON。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 当前请求路径（相对站点根路径）
 */
function begonia_route_current_path()
{
    if (PHP_SAPI === 'cli') {
        return '';
    }

    $path = null;
    try {
        $path = \Typecho\Request::getInstance()->getPathInfo();
    } catch (\Throwable $e) {
        $path = null;
    }

    if (!is_string($path) || $path === '') {
        $uri = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '';
        $parsed = parse_url($uri, PHP_URL_PATH);
        $path = is_string($parsed) ? $parsed : '';
    }
    if ($path === '') {
        return '';
    }
    if ($path[0] !== '/') {
        $path = '/' . $path;
    }
    return $path;
}

/**
 * 站点根路径（子目录安装时形如 /blog，根目录为空字符串）
 */
function begonia_route_base_path()
{
    $siteUrl = (string)begonia_option('siteUrl', begonia_config('site.base_url', ''));
    $path = parse_url($siteUrl, PHP_URL_PATH);
    if (!is_string($path) || $path === '' || $path === '/') {
        return '';
    }
    return '/' . trim($path, '/');
}

/**
 * 生成站内路径（带子目录前缀）
 */
function begonia_route_url($path = '/')
{
    $base = begonia_route_base_path();
    $path = '/' . ltrim((string)$path, '/');
    $url = $base . $path;
    return $url === '' ? '/' : $url;
}

/**
 * 路由表：method + path 正则 => handler
 *
 * @return array<int, array{method: string, pattern: string, handler: string}>
 */
function begonia_route_definitions()
{
    return [
        [
            'method'  => 'POST',
            'pattern' => '#^/api/stats/visits$#',
            'handler' => 'begonia_api_stats_visit',
        ],
        [
            'method'  => 'GET',
            'pattern' => '#^/api/debug/error$#',
            'handler' => 'begonia_api_debug_error',
        ],
    ];
}

/**
 * 启动路由分发（由 core/core.php 在每次请求调用）
 */
function begonia_route_boot()
{
    if (PHP_SAPI === 'cli') {
        return;
    }

    $path = begonia_route_current_path();
    if ($path === '' || ($path !== '/api' && strpos($path, '/api/') !== 0)) {
        return;
    }

    begonia_route_dispatch($path);
}

/**
 * 分发 `/api/*` 请求
 */
function begonia_route_dispatch($path)
{
    $GLOBALS['__begonia_route_buffer_level'] = ob_get_level();
    ob_start();

    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $normalized = $path === '/' ? '/' : rtrim($path, '/');
    $definitions = begonia_route_definitions();

    $matched = null;
    $allowed = [];
    foreach ($definitions as $route) {
        if (!preg_match($route['pattern'], $normalized)) {
            continue;
        }
        $allowed[$route['method']] = true;
        if ($method === $route['method']) {
            $matched = $route;
            break;
        }
    }

    if ($method === 'OPTIONS' && $allowed) {
        begonia_route_send(null, 204, ['Allow' => implode(', ', array_keys($allowed))]);
    }

    if (!$matched) {
        if ($allowed) {
            begonia_route_fail(
                405,
                'method_not_allowed',
                '该接口不支持当前的请求方式。',
                null,
                ['Allow' => implode(', ', array_keys($allowed))]
            );
        }
        begonia_route_fail(404, 'route_not_found', '请求的接口不存在。');
    }

    $handler = $matched['handler'];
    if (!is_callable($handler)) {
        begonia_route_fail(500, 'internal_error', '接口处理函数不可用。');
    }

    try {
        call_user_func($handler);
        // handler 内部应调用 begonia_route_json / begonia_route_fail 结束请求
        begonia_route_fail(500, 'internal_error', '接口未返回响应。');
    } catch (\Throwable $e) {
        // 统一交给 Error Handler 记录日志、组装调试信息并输出 JSON / 主题错误页
        begonia_error_report_throwable($e);
    }
}

/**
 * 输出成功 JSON 响应并结束请求
 */
function begonia_route_json($data, $status = 200, array $headers = [])
{
    begonia_route_send(['data' => $data], $status, $headers);
}

/**
 * 输出错误响应并结束请求（由 Error Handler 决定 JSON 或 HTML 错误页）
 */
function begonia_route_fail($status, $code, $message, $debug = null, array $headers = [])
{
    begonia_error_respond($status, $code, $message, $debug, $headers);
}

/**
 * 清理输出缓冲并发送 HTTP 头
 */
function begonia_route_prepare_headers($status, $contentType, array $headers = [])
{
    $level = isset($GLOBALS['__begonia_route_buffer_level'])
        ? (int)$GLOBALS['__begonia_route_buffer_level']
        : 0;
    while (ob_get_level() > $level) {
        ob_end_clean();
    }

    if (class_exists('\Typecho\Response')) {
        try {
            $response = \Typecho\Response::getInstance();
            $response->setStatus((int)$status);
            $response->setContentType($contentType);
            if ($contentType === 'application/json') {
                $response->setHeader('Cache-Control', 'no-store, max-age=0');
                $response->setHeader('X-Content-Type-Options', 'nosniff');
            }
        } catch (\Throwable $e) {
            // 头信息仍由下面的原生 header() 输出
        }
    }

    if (!headers_sent()) {
        http_response_code((int)$status);
        header('Content-Type: ' . $contentType . '; charset=UTF-8', true);
        if ($contentType === 'application/json') {
            header('Cache-Control: no-store, max-age=0', true);
            header('X-Content-Type-Options: nosniff', true);
        }
        foreach ($headers as $name => $value) {
            header($name . ': ' . $value, true);
        }
    }
}

/**
 * 输出 JSON 并结束请求
 */
function begonia_route_send($payload, $status = 200, array $headers = [])
{
    begonia_route_prepare_headers($status, 'application/json', $headers);
    if ($status === 204 || $payload === null) {
        exit;
    }
    echo json_encode(
        $payload,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}
