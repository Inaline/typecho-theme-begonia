<?php
/**
 * 评论接口（Typecho 原生评论）
 *
 * GET /api/comments?cid=<内容ID>&page=<页>&page_size=<每页>&sort=newest|oldest
 *   返回已审核评论线程、分页信息、当前排序与是否允许评论。
 *
 * POST /api/comments
 *   Content-Type: application/json
 *   {"cid": 1, "author": "昵称", "mail": "a@b.com", "url": "", "text": "内容",
 *    "parent": 0, "token": "<页面输出的评论 Token>"}
 *   按 Typecho 原生规则校验并写入评论；登录用户的 author / mail / url 由账号信息填充。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 读取查询参数（仅接受标量字符串）
 */
function begonia_api_comments_query($key)
{
    if (!isset($_GET[$key]) || !is_string($_GET[$key])) {
        return '';
    }
    return trim($_GET[$key]);
}

/**
 * GET /api/comments
 */
function begonia_api_comments_list()
{
    $cidRaw = begonia_api_comments_query('cid');
    if ($cidRaw === '' || !ctype_digit($cidRaw) || (int)$cidRaw <= 0) {
        begonia_route_fail(400, 'invalid_cid', 'cid 必须是正整数。');
    }
    $cid = (int)$cidRaw;

    $content = begonia_comment_find_content($cid);
    if (!$content) {
        begonia_route_fail(404, 'not_found', '内容不存在或未发布。');
    }
    if (begonia_comment_content_hidden($content)) {
        begonia_route_fail(403, 'forbidden', '此内容受密码保护。');
    }

    $args = ['cid' => $cid];
    $pageRaw = begonia_api_comments_query('page');
    if ($pageRaw !== '') {
        if (!ctype_digit($pageRaw) || (int)$pageRaw <= 0) {
            begonia_route_fail(400, 'invalid_page', 'page 必须是正整数。');
        }
        $args['page'] = (int)$pageRaw;
    }

    $pageSizeRaw = begonia_api_comments_query('page_size');
    if ($pageSizeRaw !== '') {
        if (!ctype_digit($pageSizeRaw) || (int)$pageSizeRaw < 1 || (int)$pageSizeRaw > 100) {
            begonia_route_fail(400, 'invalid_page_size', 'page_size 必须是 1 到 100 之间的整数。');
        }
        $args['page_size'] = (int)$pageSizeRaw;
    }

    $sortRaw = begonia_api_comments_query('sort');
    if ($sortRaw !== '') {
        if ($sortRaw !== 'newest' && $sortRaw !== 'oldest') {
            begonia_route_fail(400, 'invalid_sort', 'sort 只能是 newest 或 oldest。');
        }
        $args['sort'] = $sortRaw;
    }

    $data = begonia_query_post_comments($cid, $args);
    begonia_route_json([
        'cid'           => (int)$data['cid'],
        'page'          => (int)$data['page'],
        'page_size'     => (int)$data['page_size'],
        'total'         => (int)$data['total'],
        'total_pages'   => (int)$data['total_pages'],
        'sort'          => (string)$data['sort'],
        'threaded'      => !empty($data['threaded']),
        'allow_comment' => begonia_comment_can_post_row($content),
        'comments'      => $data['threads'],
    ]);
}

/**
 * POST /api/comments
 */
function begonia_api_comments_create()
{
    $payload = begonia_route_read_json_body(65536);
    if (!array_key_exists('cid', $payload)) {
        begonia_route_fail(400, 'invalid_cid', '缺少 cid 参数。');
    }

    $rawCid = $payload['cid'];
    if (is_int($rawCid) && $rawCid > 0) {
        $cid = $rawCid;
    } elseif (is_string($rawCid) && ctype_digit($rawCid) && (int)$rawCid > 0) {
        $cid = (int)$rawCid;
    } else {
        begonia_route_fail(400, 'invalid_cid', 'cid 必须是正整数。');
    }

    $result = begonia_comment_submit($cid, $payload);
    if (!empty($result['ok'])) {
        begonia_route_json($result['data'], isset($result['status']) ? (int)$result['status'] : 201);
    }

    begonia_route_fail(
        isset($result['status']) ? (int)$result['status'] : 400,
        isset($result['code']) ? (string)$result['code'] : 'invalid_comment',
        isset($result['message']) ? (string)$result['message'] : '评论提交失败。'
    );
}
