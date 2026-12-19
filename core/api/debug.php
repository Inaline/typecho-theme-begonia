<?php
/**
 * 调试接口（仅 debug 模式可用）
 *
 * GET /api/debug/error
 *   人为触发除零错误（DivisionByZeroError），用于验证主题 Error Handler 的
 *   错误日志、500 错误页与 JSON 调试响应；release 模式下按未知路由返回 404。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * GET /api/debug/error
 */
function begonia_api_debug_error()
{
    if (!defined('BEGONIA_DEBUG') || !BEGONIA_DEBUG) {
        begonia_route_fail(404, 'route_not_found', '请求的接口不存在。');
    }

    $divisor = 0;
    $result = 1 / $divisor;
    begonia_route_json(['result' => $result]);
}
