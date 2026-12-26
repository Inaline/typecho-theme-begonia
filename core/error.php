<?php
/**
 * 主题 Error Handler
 *
 * 统一负责：
 *  1. 未捕获异常 / 致命错误的兜底（set_exception_handler + register_shutdown_function）
 *  2. 路由与接口错误的响应格式决策：fetch / JSON 接口返回 JSON，浏览器返回主题错误页
 *  3. 主题错误页渲染：复用站点 404 页面的 not-found 卡片结构与 main.css，不再使用独立色板
 *
 * debug / release 由根目录 config.php 的 mode 控制：
 *  - debug 时错误页附带异常 / 致命错误调试信息，JSON 错误带 debug 字段
 *  - release 时仅输出通用提示，详细信息写入 error_log
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 当前请求是否属于 `/api/*`
 */
function begonia_error_is_api_request()
{
    $path = function_exists('begonia_route_current_path') ? (string)begonia_route_current_path() : '';
    return $path === '/api' || strpos($path, '/api/') === 0;
}

/**
 * 是否以 HTML 页面形式展示错误
 */
function begonia_error_wants_html()
{
    $accept = isset($_SERVER['HTTP_ACCEPT']) ? strtolower((string)$_SERVER['HTTP_ACCEPT']) : '';
    if (begonia_error_is_api_request()) {
        return strpos($accept, 'text/html') !== false && strpos($accept, 'application/json') === false;
    }
    return strpos($accept, 'application/json') === false;
}

/**
 * 注册前台全局异常与致命错误处理（后台 / CLI 保持 Typecho 自身行为）
 */
function begonia_error_boot()
{
    if (PHP_SAPI === 'cli' || defined('__TYPECHO_ADMIN__')) {
        return;
    }
    static $booted = false;
    if ($booted) {
        return;
    }
    $booted = true;

    $GLOBALS['__begonia_previous_exception_handler'] = set_exception_handler('begonia_error_exception_handler');
    register_shutdown_function('begonia_error_shutdown_handler');
}

/**
 * 未捕获异常入口
 *
 * @param \Throwable $exception
 */
function begonia_error_exception_handler($exception)
{
    if (!($exception instanceof \Throwable)) {
        return;
    }

    // 常规站内 404 仍交给 Typecho 原处理器渲染主题 404.php
    if ((int)$exception->getCode() === 404) {
        $previous = isset($GLOBALS['__begonia_previous_exception_handler'])
            ? $GLOBALS['__begonia_previous_exception_handler']
            : null;
        if (is_callable($previous)) {
            call_user_func($previous, $exception);
            return;
        }
    }

    begonia_error_report_throwable($exception);
}

/**
 * 致命错误（E_ERROR 等）兜底，交给主题错误页展示
 */
function begonia_error_shutdown_handler()
{
    $last = error_get_last();
    if (!$last || !in_array((int)$last['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        return;
    }
    if (!empty($GLOBALS['__begonia_error_handling'])) {
        return;
    }
    $GLOBALS['__begonia_error_handling'] = true;

    $message = isset($last['message']) ? (string)$last['message'] : 'Fatal error';
    $file = isset($last['file']) ? (string)$last['file'] : '';
    $line = isset($last['line']) ? (int)$last['line'] : 0;
    error_log('[begonia-fatal] ' . $message . ' in ' . $file . ':' . $line);

    $debug = defined('BEGONIA_DEBUG') && BEGONIA_DEBUG ? [
        'type'    => 'fatal_error',
        'message' => $message,
        'file'    => $file,
        'line'    => $line,
    ] : null;

    begonia_error_respond(500, 'internal_error', '服务器内部错误，请稍后重试。', $debug);
}

/**
 * 记录并输出未捕获异常响应
 *
 * @param \Throwable $exception
 */
function begonia_error_report_throwable($exception)
{
    if (!empty($GLOBALS['__begonia_error_handling'])) {
        return;
    }
    $GLOBALS['__begonia_error_handling'] = true;

    error_log(
        '[begonia-error] ' . get_class($exception) . ': ' . $exception->getMessage()
        . ' in ' . $exception->getFile() . ':' . $exception->getLine()
    );

    $code = (int)$exception->getCode();
    $status = ($code >= 400 && $code <= 599) ? $code : 500;
    $debug = defined('BEGONIA_DEBUG') && BEGONIA_DEBUG ? [
        'exception' => get_class($exception),
        'message'   => $exception->getMessage(),
        'file'      => $exception->getFile(),
        'line'      => $exception->getLine(),
        'trace'     => explode("\n", $exception->getTraceAsString()),
    ] : null;

    if ($status >= 500) {
        $message = '服务器内部错误，请稍后重试。';
        $errorCode = 'internal_error';
    } else {
        $message = $exception->getMessage() !== '' ? $exception->getMessage() : '请求处理失败。';
        $errorCode = 'request_error';
    }

    begonia_error_respond($status, $errorCode, $message, $debug);
}

/**
 * 输出错误响应并结束请求（API / JSON 客户端返回 JSON，浏览器返回主题错误页）
 */
function begonia_error_respond($status, $code, $message, $debug = null, array $headers = [])
{
    $status = (int)$status;
    if (!begonia_error_wants_html()) {
        $error = [
            'code'    => (string)$code,
            'message' => (string)$message,
        ];
        if ($debug !== null) {
            $error['debug'] = $debug;
        }
        begonia_route_send(['error' => $error], $status, $headers);
    }

    begonia_error_render_page($status, (string)$code, (string)$message, $debug, $headers);
}

/**
 * 各状态码在错误页上的标题与默认文案
 *
 * @return array{title: string, text: string}
 */
function begonia_error_page_text($status, $message)
{
    $titles = [
        400 => '请求有误',
        403 => '无权访问',
        404 => '页面未找到',
        405 => '请求方式不被允许',
        413 => '请求内容过大',
        415 => '不支持的请求格式',
        500 => '服务器内部错误',
    ];
    $title = $titles[$status] ?? '访问出错';

    if ($status === 404) {
        $text = '你访问的地址不存在，可能已被移动或删除。检查一下链接，或者从下面重新出发。';
    } elseif ($status >= 500) {
        $text = '服务器开小差了，请稍后再试。';
    } else {
        $text = $message !== '' ? $message : '请求未能完成，请稍后重试。';
    }

    return ['title' => $title, 'text' => $text];
}

/**
 * 读取错误位置附近的源码（用于 debug 模式高亮错误行）
 *
 * @return array<int, array{line: int, code: string, highlight: bool}>
 */
function begonia_error_code_excerpt($file, $line, $radius = 8)
{
    $file = (string)$file;
    $line = (int)$line;
    if ($file === '' || $line <= 0 || !is_file($file) || !is_readable($file)) {
        return [];
    }

    $lines = @file($file, FILE_IGNORE_NEW_LINES);
    if (!is_array($lines) || !$lines) {
        return [];
    }

    $start = max(1, $line - $radius);
    $end = min(count($lines), $line + $radius);
    $excerpt = [];
    for ($n = $start; $n <= $end; $n++) {
        $code = (string)($lines[$n - 1] ?? '');
        if (function_exists('mb_strlen') && mb_strlen($code, 'UTF-8') > 260) {
            $code = mb_substr($code, 0, 260, 'UTF-8') . '…';
        } elseif (strlen($code) > 400) {
            $code = substr($code, 0, 400) . '…';
        }
        $excerpt[] = [
            'line'      => $n,
            'code'      => $code,
            'highlight' => $n === $line,
        ];
    }
    return $excerpt;
}

/**
 * debug 模式调试面板：异常信息 + 错误行上下文高亮 + 调用栈
 */
function begonia_error_debug_panel($debug, $maxWidth = 560)
{
    $escape = function ($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };
    $mono = 'font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace';
    $panelStyle = 'max-width:' . (int)$maxWidth . 'px;margin:var(--space-6) auto 0;padding:var(--space-4) var(--space-5);border-radius:var(--radius-lg);background:var(--color-elevated);box-shadow:var(--shadow-sm);color:var(--color-text-muted);font-size:.875rem';

    $body = '';
    if (is_array($debug)) {
        $type = (string)($debug['exception'] ?? $debug['type'] ?? 'Error');
        $errorMessage = (string)($debug['message'] ?? '');
        $file = (string)($debug['file'] ?? '');
        $line = (int)($debug['line'] ?? 0);
        $trace = isset($debug['trace']) && is_array($debug['trace']) ? $debug['trace'] : [];

        $body .= '<div style="display:flex;flex-wrap:wrap;gap:8px;align-items:baseline;margin-top:var(--space-3);' . $mono . ';font-size:.875rem">'
            . '<strong style="color:var(--color-primary)">' . $escape($type) . '</strong>'
            . '<span style="color:var(--color-text);word-break:break-word">' . $escape($errorMessage) . '</span>'
            . '</div>';
        if ($file !== '') {
            $location = $file . ($line > 0 ? ':' . $line : '');
            $body .= '<div style="margin-top:var(--space-2);' . $mono . ';font-size:.8125rem;color:var(--color-text-muted);word-break:break-all">'
                . $escape($location) . '</div>';
        }

        $excerpt = begonia_error_code_excerpt($file, $line);
        if ($excerpt) {
            $rows = '';
            foreach ($excerpt as $item) {
                $highlight = !empty($item['highlight']);
                $rowStyle = 'display:flex;min-width:max-content;'
                    . ($highlight ? 'background:var(--color-primary-soft, rgba(250,93,25,.14));box-shadow:inset 3px 0 0 var(--color-primary);' : '');
                $numStyle = 'flex:0 0 3.8em;padding:0 12px 0 8px;text-align:right;user-select:none;color:'
                    . ($highlight ? 'var(--color-primary)' : 'var(--color-text-muted)')
                    . ';font-weight:' . ($highlight ? '700' : '400') . ';';
                $codeStyle = 'flex:1 1 auto;padding-right:18px;margin:0;white-space:pre;color:var(--color-text);'
                    . ($highlight ? 'font-weight:600;' : '');
                $rows .= '<div style="' . $rowStyle . '">'
                    . '<span aria-hidden="true" style="' . $numStyle . '">' . (int)$item['line'] . '</span>'
                    . '<code style="' . $codeStyle . '">' . $escape($item['code']) . '</code>'
                    . '</div>';
            }
            $body .= '<div style="margin-top:var(--space-3);padding:var(--space-3) 0;border-radius:var(--radius-md);background:var(--color-bg);overflow:auto;'
                . $mono . ';font-size:.8125rem;line-height:1.65">' . $rows . '</div>';
        }

        if ($trace) {
            $traceText = implode("\n", array_map('strval', $trace));
            $body .= '<details style="margin-top:var(--space-3)">'
                . '<summary style="cursor:pointer;font-weight:600;color:var(--color-text)">调用栈</summary>'
                . '<pre style="margin:var(--space-3) 0 0;white-space:pre-wrap;word-break:break-word;' . $mono . ';font-size:.8125rem;line-height:1.65">'
                . $escape($traceText) . '</pre></details>';
        }
    } else {
        $body .= '<pre style="margin:var(--space-3) 0 0;white-space:pre-wrap;word-break:break-word;' . $mono . ';font-size:.8125rem;line-height:1.65">'
            . $escape($debug) . '</pre>';
    }

    return '<details class="error-debug" open style="' . $panelStyle . '">'
        . '<summary style="cursor:pointer;font-weight:600;color:var(--color-text)">调试信息</summary>'
        . $body
        . '</details>';
}

/**
 * 渲染并输出主题错误页（复用 404 的 not-found 卡片与 main.css）
 */
function begonia_error_render_page($status, $code, $message, $debug = null, array $headers = [])
{
    $info = begonia_error_page_text($status, $message);
    $title = $info['title'];
    $text = $info['text'];
    $homeUrl = function_exists('begonia_route_url') ? begonia_route_url('/') : '/';
    $statusText = (string)(int)$status;
    $isNotFound = (int)$status === 404;

    $debugHtml = '';
    if ($debug !== null && defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
        $debugMaxWidth = $isNotFound ? 880 : 560;
        $debugHtml = begonia_error_debug_panel($debug, $debugMaxWidth);
    }

    if ($isNotFound) {
        // 与 404.php 一致的左图右文卡片
        $artHtml = '
    <div class="not-found-art" aria-hidden="true">
      <img src="' . begonia_attr(begonia_asset('images/404.svg')) . '" alt="" width="1024" height="1024" decoding="async">
    </div>';
        $cardAttrs = '';
        $textAttrs = '';
        $actionsAttrs = '';
        $secondaryButton = '<button class="not-found-btn" type="button" data-search-open aria-haspopup="dialog" aria-controls="search-overlay">
          <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
          <span>搜索文章</span>
        </button>';
        $extraScript = '';
    } else {
        // 其它状态码沿用同一张卡片样式，去掉 404 专属配图并保持居中单栏
        $artHtml = '';
        $cardAttrs = ' style="display:block;max-width:560px;text-align:center"';
        $textAttrs = ' style="margin:0 auto var(--space-6)"';
        $actionsAttrs = ' style="justify-content:center"';
        $secondaryButton = '<button class="not-found-btn" type="button" data-begonia-error-back>
          <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
          <span>返回上一页</span>
        </button>';
        $extraScript = '
<script>
  (function () {
    var home = ' . json_encode($homeUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';
    Array.prototype.forEach.call(document.querySelectorAll("[data-begonia-error-back]"), function (btn) {
      btn.addEventListener("click", function () {
        if (window.history.length > 1) window.history.back();
        else window.location.href = home;
      });
    });
  })();
</script>';
    }

    $card = '<div class="container container--wide not-found-page">
  <section class="not-found-card"' . $cardAttrs . ' aria-labelledby="error-title">' . $artHtml . '
    <div class="not-found-body">
      <p class="not-found-code" aria-hidden="true">' . htmlspecialchars($statusText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>
      <h1 class="md-h1 not-found-title" id="error-title">' . htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</h1>
      <p class="not-found-text"' . $textAttrs . '>' . htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>
      <div class="not-found-actions"' . $actionsAttrs . '>
        <a class="not-found-btn not-found-btn--primary" href="' . htmlspecialchars($homeUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">
          <i class="fa-solid fa-house" aria-hidden="true"></i>
          <span>返回首页</span>
        </a>
        ' . $secondaryButton . '
      </div>
    </div>
  </section>' . $debugHtml . '
</div>' . $extraScript;

    $html = '';
    $level = ob_get_level();
    try {
        if (function_exists('begonia_page_base') && function_exists('begonia_component')) {
            $page = begonia_page_base([
                'route'          => 'error',
                'title'          => $title,
                'description'    => $text,
                'canonical_path' => function_exists('begonia_route_current_path')
                    ? (begonia_route_current_path() ?: '/')
                    : '/',
                'footer_plain'   => true,
                'is_error'       => true,
            ]);
            ob_start();
            begonia_component('page-start.php', ['page' => $page]);
            echo $card;
            begonia_component('page-end.php', ['page' => $page]);
            $html = (string)ob_get_clean();
        }
    } catch (\Throwable $e) {
        while (ob_get_level() > $level) {
            ob_end_clean();
        }
        $html = '';
    }

    // 组件渲染失败时的兜底：仍保留 404 卡片外观所需的最小 HTML
    if ($html === '') {
        $cssUrl = function_exists('begonia_asset') ? begonia_asset('css/main.css') : '';
        $darkScript = '<script>(function(){try{var s=localStorage.getItem(\'inaline-theme\');var d=s?s===\'dark\':window.matchMedia(\'(prefers-color-scheme: dark)\').matches;document.documentElement.dataset.theme=d?\'dark\':\'light\';}catch(e){document.documentElement.dataset.theme=\'light\';}})();</script>';
        $html = '<!DOCTYPE html><html lang="zh-cn"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . htmlspecialchars($statusText . ' ' . $title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</title>'
            . ($cssUrl !== '' ? '<link rel="stylesheet" href="' . htmlspecialchars($cssUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">' : '')
            . '<link rel="stylesheet" href="https://cdn.bootcdn.net/ajax/libs/font-awesome/6.7.2/css/all.min.css">'
            . $darkScript
            . '</head><body><main class="main">' . $card . '</main></body></html>';
    }

    if (function_exists('begonia_route_prepare_headers')) {
        begonia_route_prepare_headers($status, 'text/html', $headers);
    } elseif (!headers_sent()) {
        http_response_code((int)$status);
        header('Content-Type: text/html; charset=UTF-8', true);
    }

    echo $html;
    exit;
}
