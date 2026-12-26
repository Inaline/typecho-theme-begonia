<?php
/**
 * bilibili 短代码：嵌入 B 站视频播放器（参数与 Hugo shortcodes/bilibili.html 一致）
 *
 * 用法：
 *   {{< bilibili bvid="BV1oK411q7mp" >}}
 *   {{< bilibili bvid="BV1oK411q7mp" page="3" danmaku="0" >}}
 *   {{< bilibili aid="170001" >}}
 *
 * 参数：bvid / aid 二选一（同时有效时优先 bvid）；page 默认 1；autoplay 默认 0；
 * danmaku 默认 1；high_quality 默认 1；title 覆盖 iframe 的无障碍名称。
 * 两者都缺失或非法时不输出内容（debug 模式下写入 error_log）。
 */
if (!defined('__TYPECHO_ROOT_DIR__')) exit;

begonia_shortcode_register('bilibili', [
    'description' => '嵌入 Bilibili 视频播放器',
    'params' => [
        'bvid'         => ['type' => 'string', 'default' => '', 'description' => 'B 站 BV 号'],
        'aid'          => ['type' => 'string', 'default' => '', 'description' => 'B 站 av 号；与 bvid 同时提供时优先 bvid'],
        'page'         => ['type' => 'int', 'default' => 1, 'description' => '合集或分 P 的集数'],
        'autoplay'     => ['type' => 'bool', 'default' => false, 'description' => '是否尝试自动播放'],
        'danmaku'      => ['type' => 'bool', 'default' => true, 'description' => '是否默认开启弹幕'],
        'high_quality' => ['type' => 'bool', 'default' => true, 'description' => '是否请求高画质'],
        'title'        => ['type' => 'string', 'default' => 'Bilibili 视频', 'description' => 'iframe 的无障碍名称'],
    ],
    'render' => function (array $params, string $inner, array $context): string {
        $bvid = trim((string)($params['bvid'] ?? ''));
        $aid = trim((string)($params['aid'] ?? ''));

        $bvidValid = $bvid !== '' && preg_match('/^BV[0-9A-Za-z]{10}$/', $bvid) === 1;
        $aidValid = $aid !== '' && preg_match('/^[0-9]+$/', $aid) === 1;
        if ($bvidValid) {
            $idQuery = 'bvid=' . rawurlencode($bvid);
        } elseif ($aidValid) {
            $idQuery = 'aid=' . rawurlencode($aid);
        } else {
            if (defined('BEGONIA_DEBUG') && BEGONIA_DEBUG) {
                error_log('[begonia] bilibili: missing or invalid bvid / aid');
            }
            return '';
        }

        $page = max(1, (int)($params['page'] ?? 1));
        $autoplay = !empty($params['autoplay']) ? 1 : 0;
        $danmaku = array_key_exists('danmaku', $params) && $params['danmaku'] ? 1 : 0;
        $highQuality = array_key_exists('high_quality', $params) && $params['high_quality'] ? 1 : 0;
        $title = trim((string)($params['title'] ?? ''));
        if ($title === '') {
            $title = 'Bilibili 视频';
        }

        $src = 'https://player.bilibili.com/player.html'
            . '?page=' . $page
            . '&autoplay=' . $autoplay
            . '&danmaku=' . $danmaku
            . '&high_quality=' . $highQuality
            . '&' . $idQuery;

        return '<div class="bilibili-embed">'
            . '<iframe src="' . begonia_attr($src) . '"'
            . ' title="' . begonia_attr($title) . '"'
            . ' scrolling="no" frameborder="no" allowfullscreen'
            . ' allow="autoplay; fullscreen; picture-in-picture" loading="lazy"></iframe>'
            . '</div>';
    },
]);
