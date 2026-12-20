<?php
/**
 * 博主信息卡社交链接（后台候选平台与数据规范化）
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 可添加的社交平台（顺序即后台下拉框顺序）
 *
 * name 与 components/sidebar-profile.php 的图标映射、begonia_icon() 保持一致；
 * label / placeholder 为后台可见文案。
 *
 * @return array<int, array{name: string, label: string, placeholder: string}>
 */
function begonia_theme_social_platforms()
{
    return [
        ['name' => 'github', 'label' => 'GitHub', 'placeholder' => '填写 GitHub 主页链接'],
        ['name' => 'rss', 'label' => 'RSS', 'placeholder' => '填写 RSS 链接'],
        ['name' => 'email', 'label' => '邮箱', 'placeholder' => 'name@example.com'],
        ['name' => 'wechat', 'label' => '微信', 'placeholder' => '填写微信号或链接'],
        ['name' => 'bilibili', 'label' => 'Bilibili', 'placeholder' => '填写 Bilibili 主页链接'],
        ['name' => 'qq', 'label' => 'QQ', 'placeholder' => '填写 QQ 号或链接'],
    ];
}

/**
 * 规范化社交链接（数组 / JSON 字符串 → 统一结构）
 *
 * 每项：name 平台名，url 点击打开的链接，copy 点击复制的内容（二者只保留其一）。
 * 未知平台、空内容与脚本协议链接会被丢弃；邮箱缺少 mailto: 时自动补全，
 * 站内相对路径自动补前导 /。
 *
 * @param mixed $raw
 * @return array<int, array{name: string, url: string, copy: string}>
 */
function begonia_theme_socials_normalize($raw)
{
    if (is_string($raw)) {
        $decoded = json_decode($raw, true);
        $raw = is_array($decoded) ? $decoded : [];
    }
    if (!is_array($raw)) {
        return [];
    }

    $allowed = [];
    foreach (begonia_theme_social_platforms() as $platform) {
        $allowed[$platform['name']] = true;
    }

    $items = [];
    foreach ($raw as $item) {
        if (!is_array($item)) {
            continue;
        }

        $name = strtolower(trim((string)($item['name'] ?? '')));
        if ($name === '' || !isset($allowed[$name])) {
            continue;
        }

        $url = trim((string)($item['url'] ?? ''));
        if ($url !== '' && preg_match('/^(?:javascript|vbscript|data):/i', preg_replace('/\s+/', '', $url))) {
            $url = '';
        }
        if ($url !== '' && !preg_match('#^[a-z][a-z0-9+.-]*:#i', $url) && $url[0] !== '/' && $url[0] !== '#') {
            $url = ($name === 'email' ? 'mailto:' : '/') . $url;
        }

        $copy = trim((string)($item['copy'] ?? ''));
        if ($url === '' && $copy === '') {
            continue;
        }
        if ($url !== '') {
            $copy = '';
        }

        $items[] = [
            'name' => $name,
            'url'  => $url,
            'copy' => $copy,
        ];
    }
    return $items;
}
