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
            'method'  => 'POST',
            'pattern' => '#^/api/search$#',
            'handler' => 'begonia_api_search',
        ],
        [
            'method'  => 'GET',
            'pattern' => '#^/api/comments$#',
            'handler' => 'begonia_api_comments_list',
        ],
        [
            'method'  => 'POST',
            'pattern' => '#^/api/comments$#',
            'handler' => 'begonia_api_comments_create',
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
 *
 * 在 Typecho Router::dispatch() 之前接管：
 *  - /api/*                     REST API（JSON）
 *  - Robots.txt / Sitemap / Sitemap.txt（路径来自「功能设置 → 永久链接」）
 *  - 说说详情路由（按「功能设置 → 永久链接」配置，仅 type=moment 的已发布文章）
 *  - 动态列表页与分页（列表页地址跟随独立页面链接样式，分页为 <列表页>/page/{n}/）
 */
function begonia_route_boot()
{
    if (PHP_SAPI === 'cli') {
        return;
    }

    $path = begonia_route_current_path();
    if ($path === '') {
        return;
    }

    if ($path === '/api' || strpos($path, '/api/') === 0) {
        begonia_route_dispatch($path);
        return;
    }

    if (begonia_route_dispatch_seo($path)) {
        return;
    }

    $momentCid = begonia_route_match_moment($path);
    if ($momentCid !== null) {
        begonia_route_render_moment($momentCid);
        return;
    }

    $momentsPage = begonia_route_match_moments_page($path);
    if ($momentsPage !== null) {
        begonia_route_render_moments_page($momentsPage);
    }

    if (begonia_route_match_search_fallback($path)) {
        begonia_route_render_search_page();
    }
}

/**
 * 规范化用于路由匹配的路径（解码并去掉末尾斜杠）
 */
function begonia_route_normalize_match_path($path)
{
    $path = rawurldecode('/' . ltrim((string)$path, '/'));
    if ($path !== '/') {
        $path = rtrim($path, '/');
    }
    return $path === '' ? '/' : $path;
}

/**
 * 匹配 Robots.txt / Sitemap / Sitemap.txt / 拆分 Sitemap 路径
 *
 * @param string $path
 * @return array{kind: string, page?: int}|null
 */
function begonia_route_match_seo($path)
{
    if (!function_exists('begonia_sitemap_link_pattern') || !function_exists('begonia_robots_link_pattern')) {
        return null;
    }
    $normalized = begonia_route_normalize_match_path($path);

    if ($normalized === begonia_route_normalize_match_path(begonia_robots_link_pattern())) {
        return ['kind' => 'robots'];
    }

    if (function_exists('begonia_sitemap_txt_enabled') && begonia_sitemap_txt_enabled()) {
        $txtPath = begonia_route_normalize_match_path(begonia_sitemap_txt_link_pattern());
        if ($normalized === $txtPath) {
            return ['kind' => 'sitemap_txt'];
        }
    }

    if ($normalized === begonia_route_normalize_match_path(begonia_sitemap_link_pattern())) {
        return ['kind' => 'sitemap'];
    }

    if (function_exists('begonia_sitemap_paginate_enabled') && begonia_sitemap_paginate_enabled()) {
        $regex = begonia_sitemap_child_path_regex();
        if (preg_match($regex, $normalized, $matches)) {
            return ['kind' => 'sitemap_page', 'page' => max(1, (int)$matches[1])];
        }
    }
    return null;
}

/**
 * 处理 Robots.txt / Sitemap / Sitemap.txt 请求
 *
 * @param string $path
 * @return bool 是否命中该路由（命中后会输出并结束请求）
 */
function begonia_route_dispatch_seo($path)
{
    $matched = begonia_route_match_seo($path);
    if ($matched === null) {
        return false;
    }

    $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if ($method !== 'GET' && $method !== 'HEAD') {
        begonia_route_send_text('', 'text/plain', 405, ['Allow' => 'GET, HEAD']);
    }

    if ($matched['kind'] === 'robots') {
        begonia_route_send_text(begonia_robots_content(), 'text/plain');
    }

    if ($matched['kind'] === 'sitemap_txt') {
        $entries = begonia_sitemap_collect_entries();
        begonia_route_send_text(begonia_sitemap_render_txt($entries), 'text/plain');
    }

    $entries = begonia_sitemap_collect_entries();

    if ($matched['kind'] === 'sitemap') {
        if (begonia_sitemap_paginate_enabled()) {
            $totalPages = begonia_sitemap_page_count(count($entries));
            begonia_route_send_text(begonia_sitemap_render_index($totalPages), 'application/xml');
        }
        begonia_route_send_text(begonia_sitemap_render_urlset($entries), 'application/xml');
    }

    if ($matched['kind'] === 'sitemap_page') {
        $page = isset($matched['page']) ? (int)$matched['page'] : 0;
        $pageSize = begonia_sitemap_page_size();
        $totalPages = begonia_sitemap_page_count(count($entries), $pageSize);
        if ($page < 1 || $page > $totalPages) {
            begonia_error_respond(404, 'not_found', '页面未找到');
            return true;
        }
        $slice = array_slice($entries, ($page - 1) * $pageSize, $pageSize);
        begonia_route_send_text(begonia_sitemap_render_urlset($slice), 'application/xml');
    }

    return true;
}

/**
 * 输出纯文本 / XML / 等非 JSON 响应并结束请求
 */
function begonia_route_send_text($content, $contentType = 'text/plain', $status = 200, array $headers = [])
{
    begonia_route_prepare_headers($status, $contentType, $headers);
    if ($status !== 204) {
        echo $content;
    }
    exit;
}

/**
 * 匹配动态详情路径（按功能设置 → 永久链接的说说链接样式，允许可选尾斜杠）
 *
 * @param string $path
 * @return int|null
 */
function begonia_route_match_moment($path)
{
    if (function_exists('begonia_moment_link_match')) {
        return begonia_moment_link_match($path);
    }
    if (preg_match('#^/moments/([0-9]+)\.html/?$#', $path, $matches)) {
        return (int)$matches[1];
    }
    return null;
}

/**
 * 渲染动态详情页
 *
 * 仅已发布且自定义字段 type=moment 的文章可通过该路由访问；
 * 其他情况返回 404。模板复用 post.php 的 type=moment 分支，
 * 使用轻量对象充当模板中的 $this（Archive）。
 *
 * @param int $cid
 */
function begonia_route_render_moment($cid)
{
    $post = begonia_query_published_moment_by_cid($cid);
    if (!$post) {
        begonia_error_respond(404, 'not_found', '页面未找到');
        return;
    }

    $GLOBALS['__begonia_moment_route'] = (int)$post['cid'];

    $view = new class((int)$post['cid']) {
        public $cid;
        public $slug = '';
        public $hidden = false;
        public $title = '';
        public $content = '';
        public $fields = null;

        public function __construct($cid)
        {
            $this->cid = $cid;
        }

        public function getCurrentPage(): int
        {
            return 1;
        }

        public function render(): void
        {
            require BEGONIA_DIR . '/post.php';
        }
    };
    $view->render();
    exit;
}

/**
 * 匹配动态列表页与分页路径（允许可选尾斜杠）
 *
 * 列表页地址跟随动态列表独立页的当前链接样式：
 *   · 首页：/moments/（或自定义后的等效地址）
 *   · 分页：<列表页>/page/{n}/
 *
 * @param string $path
 * @return int|null 当前页码；第 1 页返回 1，不匹配返回 null
 */
function begonia_route_match_moments_page($path)
{
    $base = function_exists('begonia_query_moments_list_path')
        ? begonia_query_moments_list_path()
        : '/moments';
    $base = '/' . trim((string)$base, '/');
    if ($base === '/') {
        $base = '/moments';
    }
    $normalized = rtrim((string)$path, '/');
    if ($normalized === '') {
        $normalized = '/';
    }
    if ($normalized === $base) {
        return 1;
    }
    if (preg_match('#^' . preg_quote($base, '#') . '/page/([0-9]+)$#', $normalized, $matches)) {
        return max(1, (int)$matches[1]);
    }
    return null;
}

/**
 * 渲染动态列表页（复用 page-moments.php 模板）
 *
 * @param int $page
 */
function begonia_route_render_moments_page($page)
{
    $currentPage = max(1, (int)$page);
    $view = new class($currentPage) {
        public int $currentPage;

        public function __construct(int $currentPage)
        {
            $this->currentPage = $currentPage;
        }

        public function getCurrentPage(): int
        {
            return $this->currentPage;
        }

        public function header(?string $rule = null): void
        {
        }

        public function render(): void
        {
            require BEGONIA_DIR . '/page-moments.php';
        }
    };
    $view->render();
    exit;
}

/**
 * 没有可用的搜索独立页时，匹配默认搜索页路径 /search 与 /search/（可带站点子目录）
 */
function begonia_route_match_search_fallback($path)
{
    if (!function_exists('begonia_query_search_page_row')) {
        return false;
    }
    if (begonia_query_search_page_row() !== null) {
        return false;
    }
    $normalized = begonia_route_normalize_match_path($path);
    $targets = ['/search'];
    if (function_exists('begonia_route_url')) {
        $targets[] = begonia_route_normalize_match_path(begonia_route_url('/search'));
    }
    return in_array($normalized, $targets, true);
}

/**
 * 渲染默认搜索页（无搜索独立页时的回退，复用 page-search.php）
 */
function begonia_route_render_search_page()
{
    $view = new class {
        public int $cid = 0;
        public string $slug = '';

        public function header(?string $rule = null): void
        {
        }

        public function render(): void
        {
            require BEGONIA_DIR . '/page-search.php';
        }
    };
    $view->render();
    exit;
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
 * 读取并解析 JSON 请求体；失败时直接输出错误响应
 *
 * @param int $maxBytes 请求体最大字节数
 * @return array<string, mixed>
 */
function begonia_route_read_json_body($maxBytes = 4096)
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
    if (strlen($raw) > max(1, (int)$maxBytes)) {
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
    if (isset($GLOBALS['__begonia_route_buffer_level'])) {
        $level = (int)$GLOBALS['__begonia_route_buffer_level'];
    } elseif (isset($GLOBALS['__begonia_ob_level'])) {
        $level = (int)$GLOBALS['__begonia_ob_level'];
    } else {
        $level = 0;
    }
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
