<?php
/**
 * 评论头像
 *
 * 替换 Typecho 默认的 Gravatar 头像服务，默认使用国内可访问的 WeAvatar：
 *  - 服务地址（配置 avatar.base_url，默认 https://weavatar.com/avatar/）
 *  - 默认头像（配置 avatar.default，默认 monsterid，对应 d 参数）
 *  - 附加参数（配置 avatar.params，原样追加在头像地址末尾）
 * 前台查询统一调用 begonia_avatar_url()；Typecho 评论组件（后台评论列表等）
 * 通过 Widget\Base\Comments:gravatar Hook 接管；后台个人资料页头像在输出阶段替换。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 默认头像服务地址
 */
function begonia_avatar_default_base_url()
{
    return 'https://weavatar.com/avatar/';
}

/**
 * 默认头像标识
 */
function begonia_avatar_default_id()
{
    return 'monsterid';
}

/**
 * 规范化头像服务地址
 *
 * 裸域名（如 weavatar.com）补成 https://weavatar.com/avatar/；
 * 其余地址保证以 / 结尾；非法地址返回空字符串。
 *
 * @param mixed $url
 * @return string
 */
function begonia_avatar_normalize_base($url)
{
    if (!is_string($url)) {
        return '';
    }
    $url = trim($url);
    if ($url === '' || preg_match('/\s/u', $url)) {
        return '';
    }
    if (!preg_match('#^[a-z][a-z0-9+.-]*://#i', $url)) {
        $url = 'https://' . $url;
    }
    $parts = parse_url($url);
    if (!is_array($parts) || empty($parts['host'])) {
        return '';
    }
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    if ($scheme !== 'http' && $scheme !== 'https') {
        return '';
    }
    if (isset($parts['query']) || isset($parts['fragment'])) {
        return '';
    }

    $host = (string)$parts['host'];
    $port = isset($parts['port']) ? ':' . (int)$parts['port'] : '';
    $path = isset($parts['path']) ? (string)$parts['path'] : '';
    if ($path === '' || $path === '/') {
        $path = '/avatar/';
    } else {
        $path = '/' . trim($path, '/') . '/';
    }
    return $scheme . '://' . $host . $port . $path;
}

/**
 * 校验头像服务地址，返回错误文案；合法返回空字符串
 *
 * @param mixed $url
 * @return string
 */
function begonia_avatar_validate_base($url)
{
    $url = is_string($url) ? trim($url) : '';
    if ($url === '') {
        return '请填写头像服务地址。';
    }
    if (preg_match('/\s/u', $url)) {
        return '头像服务地址中不能有空格。';
    }
    if (mb_strlen($url, 'UTF-8') > 300) {
        return '头像服务地址太长了。';
    }
    if (begonia_avatar_normalize_base($url) === '') {
        return '请填写正确的头像服务地址。';
    }
    return '';
}

/**
 * 规范化默认头像标识 / 图片地址
 *
 * @param mixed $value
 * @return string
 */
function begonia_avatar_normalize_default($value)
{
    return is_string($value) ? trim($value) : '';
}

/**
 * 校验默认头像，返回错误文案；合法返回空字符串
 *
 * @param mixed $value
 * @return string
 */
function begonia_avatar_validate_default($value)
{
    $value = begonia_avatar_normalize_default($value);
    if (preg_match('/[\s\x00-\x1F\x7F]/u', $value)) {
        return '默认头像中不能有空格或换行。';
    }
    if (mb_strlen($value, 'UTF-8') > 300) {
        return '默认头像太长了。';
    }
    return '';
}

/**
 * 规范化附加参数：去掉首尾空白以及开头的 ? / & 和末尾多余的 &
 *
 * @param mixed $params
 * @return string
 */
function begonia_avatar_normalize_params($params)
{
    if (!is_string($params)) {
        return '';
    }
    $params = trim($params);
    $params = ltrim($params, '?&');
    $params = rtrim($params, '&');
    return $params;
}

/**
 * 校验附加参数，返回错误文案；合法返回空字符串
 *
 * @param mixed $params
 * @return string
 */
function begonia_avatar_validate_params($params)
{
    $params = is_string($params) ? trim($params) : '';
    $normalized = begonia_avatar_normalize_params($params);
    if ($normalized === '') {
        return '';
    }
    if (preg_match('/\s/u', $normalized)) {
        return '附加参数中不能有空格。';
    }
    if (strpos($normalized, '?') !== false) {
        return '附加参数中不能包含 ?。';
    }
    if (strpos($normalized, '#') !== false) {
        return '附加参数中不能包含 #。';
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $normalized)) {
        return '附加参数格式不正确。';
    }
    if (mb_strlen($normalized, 'UTF-8') > 200) {
        return '附加参数太长了。';
    }
    return '';
}

/**
 * 当前生效的头像服务地址
 */
function begonia_avatar_base_url()
{
    $normalized = begonia_avatar_normalize_base(begonia_config('avatar.base_url', ''));
    return $normalized !== '' ? $normalized : begonia_avatar_default_base_url();
}

/**
 * 当前生效的默认头像（空字符串表示不传 d 参数）
 */
function begonia_avatar_default_value()
{
    $value = begonia_config('avatar.default', begonia_avatar_default_id());
    return begonia_avatar_normalize_default($value);
}

/**
 * 当前生效的附加参数
 */
function begonia_avatar_params()
{
    return begonia_avatar_normalize_params(begonia_config('avatar.params', ''));
}

/**
 * 是否启用 QQ 邮箱头像（配置 comments.qq_avatar，默认开启）
 */
function begonia_avatar_qq_enabled()
{
    return (bool)begonia_config('comments.qq_avatar', true);
}

/**
 * 从邮箱提取 QQ 号：仅匹配「纯数字@qq.com」，否则返回空字符串
 *
 * @param string|null $mail
 * @return string
 */
function begonia_avatar_qq_number($mail)
{
    $mail = strtolower(trim((string)$mail));
    if (preg_match('/^([0-9]+)@qq\.com$/', $mail, $matches)) {
        return $matches[1];
    }
    return '';
}

/**
 * QQ 邮箱头像地址（腾讯 QQ 头像接口，固定取 100px 尺寸）
 *
 * @param string $qq
 * @return string
 */
function begonia_avatar_qq_url($qq)
{
    return 'https://q.qlogo.cn/g?b=qq&nk=' . rawurlencode((string)$qq) . '&s=100';
}

/**
 * 生成评论头像 URL
 *
 * 开启 QQ 邮箱头像时，纯数字 QQ 邮箱优先使用 QQ 头像接口，不再走头像服务；
 * 其余邮箱哈希规则与 Gravatar / Typecho 一致：去除首尾空格并转小写后取 MD5。
 * 评论头像实际显示尺寸为 32 / 40px，但请求图片最小取 160px，避免高分屏缩放时模糊。
 *
 * @param string|null $mail
 * @param int $size 请求尺寸（10 - 2000，不足 160 按 160 请求）
 * @return string
 */
function begonia_avatar_url($mail, $size = 160)
{
    $size = (int)$size;
    if ($size <= 0) {
        $size = 160;
    }
    $size = max(160, min(2000, $size));

    $mail = strtolower(trim((string)$mail));
    if (begonia_avatar_qq_enabled()) {
        $qq = begonia_avatar_qq_number($mail);
        if ($qq !== '') {
            return begonia_avatar_qq_url($qq);
        }
    }

    $url = begonia_avatar_base_url() . ($mail !== '' ? md5($mail) : '');

    $query = 's=' . $size;
    $default = begonia_avatar_default_value();
    if ($default !== '') {
        $query .= '&d=' . rawurlencode($default);
    }
    $extra = begonia_avatar_params();
    if ($extra !== '') {
        $query .= '&' . $extra;
    }
    return $url . '?' . $query;
}

/**
 * Widget\Base\Comments:gravatar Hook：输出评论头像图片
 *
 * Typecho 原实现会检查 commentsAvatar 与评论类型后再触发该 Hook，
 * 这里忽略传入的 rating / default，统一使用「功能设置 → 头像」的配置。
 *
 * @param int $size
 * @param string|null $rating
 * @param string|null $default
 * @param object|null $comment
 */
function begonia_avatar_comments_gravatar($size = 32, $rating = null, $default = null, $comment = null)
{
    $size = (int)$size;
    if ($size <= 0) {
        $size = 32;
    }

    $mail = '';
    $author = '';
    if (is_object($comment)) {
        try {
            $mail = (string)$comment->mail;
            $author = (string)$comment->author;
        } catch (\Throwable $e) {
            $mail = '';
            $author = '';
        }
    }

    $escape = function ($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    };
    // begonia_avatar_url() 最小按 160px 请求，高分屏下保持清晰
    $url = begonia_avatar_url($mail, $size);

    echo '<img class="avatar" loading="lazy" src="' . $escape($url)
        . '" alt="' . $escape($author) . '" width="' . $size . '" height="' . $size . '" />';
}

/**
 * 后台个人资料页输出缓冲回调：把用户头像替换为当前头像配置的地址
 *
 * Typecho 的 admin/profile.php 直接调用 Common::gravatarUrl() 且参数写死，
 * 无法通过 Hook 接管，因此在输出阶段替换头像图片与右侧链接。
 *
 * @param string $content
 * @return string
 */
function begonia_avatar_admin_profile_buffer($content)
{
    if (!is_string($content) || $content === '' || stripos($content, 'profile-avatar') === false) {
        return $content;
    }

    try {
        $mail = '';
        try {
            $user = \Widget\User::alloc();
            if ($user && $user->hasLogin()) {
                $mail = (string)$user->mail;
            }
        } catch (\Throwable $e) {
            $mail = '';
        }

        $url = begonia_avatar_url($mail, 240);
        $src = htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $replaced = preg_replace_callback(
            '#<img\b[^>]*\bclass="[^"]*\bprofile-avatar\b[^"]*"[^>]*>#i',
            function ($matches) use ($src) {
                $tag = $matches[0];
                if (preg_match('/\bsrc="[^"]*"/i', $tag)) {
                    return preg_replace_callback(
                        '/\bsrc="[^"]*"/i',
                        function () use ($src) {
                            return 'src="' . $src . '"';
                        },
                        $tag,
                        1
                    );
                }
                return preg_replace_callback(
                    '/^<img\b/i',
                    function () use ($src) {
                        return '<img src="' . $src . '"';
                    },
                    $tag,
                    1
                );
            },
            $content,
            1
        );
        if (is_string($replaced)) {
            $content = $replaced;
        }

        $home = 'https://weavatar.com/';
        $parts = parse_url(begonia_avatar_base_url());
        if (is_array($parts) && !empty($parts['host'])) {
            $scheme = (string)($parts['scheme'] ?? 'https');
            $port = isset($parts['port']) ? ':' . (int)$parts['port'] : '';
            $home = $scheme . '://' . $parts['host'] . $port . '/';
        }
        $content = str_replace('href="https://gravatar.com/"', 'href="' . $home . '"', $content);
        $content = str_replace('在 Gravatar 上修改头像', '在 WeAvatar 上修改头像', $content);
    } catch (\Throwable $e) {
        return $content;
    }

    return $content;
}

/**
 * 注册评论头像 Hook 与全局默认前缀（由 core/core.php 调用）
 */
function begonia_avatar_boot()
{
    static $booted = false;
    if ($booted) {
        return;
    }
    $booted = true;

    try {
        \Typecho\Plugin::factory('Widget\Base\Comments')->gravatar = 'begonia_avatar_comments_gravatar';
    } catch (\Throwable $e) {
        // Hook 不可用时前台查询仍走 begonia_avatar_url()
    }

    if (!defined('__TYPECHO_GRAVATAR_PREFIX__')) {
        try {
            $prefix = begonia_avatar_base_url();
        } catch (\Throwable $e) {
            $prefix = begonia_avatar_default_base_url();
        }
        if ($prefix !== '') {
            define('__TYPECHO_GRAVATAR_PREFIX__', $prefix);
        }
    }

    if (
        defined('__TYPECHO_ADMIN__')
        && function_exists('begonia_admin_is_page')
        && begonia_admin_is_page('profile.php')
    ) {
        ob_start('begonia_avatar_admin_profile_buffer');
    }
}
