<?php
/**
 * 页脚建站时间：设置值解析与网站搭建时间回退
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 页脚运行时长与版权起始年份使用的建站时间戳
 *
 * 优先使用页脚「建站时间」设置值；留空或无效时回退到网站搭建时间。
 *
 * @param string|null $since
 * @return int
 */
function begonia_footer_start_timestamp($since = null)
{
    if ($since === null) {
        $since = begonia_config('footer.since', '');
    }
    $since = trim((string)$since);
    if ($since !== '') {
        $dt = begonia_datetime_local_parse($since);
        if ($dt) {
            return $dt->getTimestamp();
        }
    }
    return begonia_query_site_build_timestamp();
}
