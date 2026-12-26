<?php
/**
 * 动态（moments）结构化数据：
 *  - 文章动态条目：自定义字段 moment 的解析 / 规范化 / 序列化
 *  - 动态列表页设置：自定义字段 moments 的解析与默认值回退
 *
 * 动态正文、配图与布局统一存放在文章自定义字段 `moment`（type=str）的 JSON 文本中：
 *   {"content":"正文源文本","images":["https://..."],"columns":3,"markdown":true}
 * content 为正文源文本；markdown 表示正文是否按 Markdown 渲染（false 时按自动段落处理）；
 * columns 为每行图片数（2 或 3，默认 3）；images 最多 36 张，仅接受 http(s) 或站内路径。
 * contents.text 不存放动态正文，仅保留 <!--markdown--> 标记供 Typecho 编辑页识别 Markdown。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 动态默认结构化数据
 *
 * @return array{content: string, images: array<int, string>, columns: int, markdown: bool}
 */
function begonia_moment_default_data()
{
    return [
        'content'  => '',
        'images'   => [],
        'columns'  => 3,
        'markdown' => false,
    ];
}

/**
 * 规范化动态结构化数据（数组或 JSON 字符串）
 *
 * 无法识别或为空时返回默认结构。
 *
 * @param mixed $raw
 * @return array{content: string, images: array<int, string>, columns: int, markdown: bool}
 */
function begonia_moment_normalize_data($raw)
{
    if (is_string($raw)) {
        $raw = trim($raw);
        if ($raw === '') {
            return begonia_moment_default_data();
        }
        $decoded = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            return begonia_moment_default_data();
        }
        $raw = $decoded;
    }
    if (!is_array($raw)) {
        return begonia_moment_default_data();
    }

    $content = '';
    if (isset($raw['content']) && is_scalar($raw['content'])) {
        $content = (string)$raw['content'];
    }

    $images = [];
    $rawImages = (isset($raw['images']) && is_array($raw['images'])) ? $raw['images'] : [];
    foreach ($rawImages as $image) {
        if (!is_string($image)) {
            continue;
        }
        $image = trim($image);
        if ($image === '') {
            continue;
        }
        // 只接受 http(s) 与站内路径，避免把 javascript: 等非法协议写入配图数据
        if (!preg_match('#^(https?://|/)#i', $image)) {
            continue;
        }
        $images[] = $image;
        if (count($images) >= 36) {
            break;
        }
    }

    $columns = 3;
    if (array_key_exists('columns', $raw)) {
        $columns = (int)$raw['columns'];
    }
    if ($columns !== 2 && $columns !== 3) {
        $columns = 3;
    }

    $markdownRaw = $raw['markdown'] ?? false;
    $markdown = $markdownRaw === true || $markdownRaw === 1 || $markdownRaw === '1';

    return [
        'content'  => $content,
        'images'   => $images,
        'columns'  => $columns,
        'markdown' => $markdown,
    ];
}

/**
 * 序列化动态结构化数据
 *
 * @param array{content?: string, images?: array<int, string>, columns?: int, markdown?: bool} $data
 * @return string
 */
function begonia_moment_encode_data(array $data)
{
    $normalized = begonia_moment_normalize_data($data);
    return json_encode(
        [
            'content'  => $normalized['content'],
            'images'   => $normalized['images'],
            'columns'  => $normalized['columns'],
            'markdown' => $normalized['markdown'],
        ],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
}

/**
 * 动态页（独立页面模板 page-moments.php）设置：
 * 页面自定义字段 `moments` 中保存 JSON：
 *   {"cover":"背景大图","avatar":"用户头像","name":"用户名","bio":"个人签名"}
 * 留空项回退主题默认值：背景大图 moments.cover、用户头像首页头像 hero.avatar、
 * 用户名站点博主名称 site.author、个人签名 moments.bio。
 */

/**
 * 清洗动态页设置中的图片地址，拒绝 javascript: / data: 等非图片协议
 *
 * @param string $value
 * @return string
 */
function begonia_moments_page_sanitize_url($value)
{
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }
    if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $value)
        && !preg_match('#^https?://#i', $value)) {
        return '';
    }
    return $value;
}

/**
 * 把动态页图片地址解析为可直接输出的地址
 *
 * http(s) / 协议相对 / 站内路径保持原样，其余相对路径按站点地址补全。
 *
 * @param string $value
 * @return string
 */
function begonia_moments_page_image_url($value)
{
    $value = trim((string)$value);
    if ($value === '') {
        return '';
    }
    if (preg_match('#^(?:https?:)?//#i', $value)) {
        return $value;
    }
    if (strpos($value, '/') === 0) {
        return $value;
    }
    return begonia_absolute_url('/' . ltrim($value, '/'));
}

/**
 * 动态页设置默认值（来自主题设置 / 配置文件）
 *
 * @return array{cover: string, avatar: string, name: string, bio: string}
 */
function begonia_moments_page_default_config()
{
    $cover = begonia_moments_page_sanitize_url((string)begonia_config('moments.cover', ''));
    if ($cover === '') {
        $pool = begonia_cover_pool();
        $cover = isset($pool[0]) ? (string)$pool[0] : '';
    }
    $cover = begonia_moments_page_image_url($cover);

    $avatar = begonia_moments_page_sanitize_url((string)begonia_config('hero.avatar', ''));
    if ($avatar === '') {
        $avatar = begonia_moments_page_sanitize_url((string)begonia_author_avatar());
    }
    $avatar = begonia_moments_page_image_url($avatar);

    $name = trim((string)begonia_config('site.author', ''));

    $bio = trim((string)begonia_config('moments.bio', ''));
    if ($bio === '') {
        $bio = '此情可待成追忆，只是当时已惘然';
    }

    return [
        'cover'  => $cover,
        'avatar' => $avatar,
        'name'   => $name,
        'bio'    => $bio,
    ];
}

/**
 * 规范化动态页设置（数组或 JSON 字符串）
 *
 * @param mixed $raw
 * @return array{cover: string, avatar: string, name: string, bio: string}
 */
function begonia_moments_page_normalize_config($raw)
{
    if (is_string($raw)) {
        $raw = trim($raw);
        if ($raw === '') {
            $raw = [];
        } else {
            $decoded = json_decode($raw, true);
            $raw = (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : [];
        }
    } elseif (!is_array($raw)) {
        $raw = [];
    }

    $result = [];
    foreach (['cover', 'avatar', 'name', 'bio'] as $key) {
        $value = isset($raw[$key]) && is_scalar($raw[$key]) ? trim((string)$raw[$key]) : '';
        if ($key === 'cover' || $key === 'avatar') {
            $value = begonia_moments_page_sanitize_url($value);
        }
        $result[$key] = $value;
    }
    return $result;
}

/**
 * 解析动态页设置并补齐默认值（空值回退主题默认）
 *
 * @param mixed $raw
 * @return array{cover: string, avatar: string, name: string, bio: string}
 */
function begonia_moments_page_resolve_config($raw)
{
    $config = begonia_moments_page_normalize_config($raw);
    $defaults = begonia_moments_page_default_config();
    foreach ($defaults as $key => $default) {
        if ($config[$key] === '') {
            $config[$key] = $default;
        }
    }
    return $config;
}
