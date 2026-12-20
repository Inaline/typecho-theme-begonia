<?php
/**
 * Typecho 原生评论业务逻辑
 *
 * 读取 Typecho 评论设置、判断当前访客能否评论 / 能否看到受保护内容、
 * 生成与校验评论 Token、校验来源页，以及通过 REST API 提交评论。
 * 评论内容渲染与查询在 core/query/comments.php。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * Typecho 评论相关设置（按需求归一成布尔 / 整数 / 枚举）
 *
 * @return array<string, mixed>
 */
function begonia_comment_settings()
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }

    $toBool = function ($name, $default) {
        $value = begonia_option($name, $default ? '1' : '0');
        $value = strtolower(trim((string)$value));
        return in_array($value, ['1', 'true', 'yes', 'on'], true);
    };

    $order = strtoupper(trim((string)begonia_option('commentsOrder', 'DESC')));
    $settings = [
        'threaded'             => $toBool('commentsThreaded', true),
        'page_size'            => max(1, (int)begonia_option('commentsPageSize', 10)),
        'order'                => $order === 'ASC' ? 'oldest' : 'newest',
        'require_mail'         => $toBool('commentsRequireMail', true),
        'require_url'          => $toBool('commentsRequireUrl', false),
        'require_moderation'   => $toBool('commentsRequireModeration', false),
        'whitelist'            => $toBool('commentsWhitelist', false),
        'check_referer'        => $toBool('commentsCheckReferer', true),
        'anti_spam'            => $toBool('commentsAntiSpam', true),
        'post_interval_enable' => $toBool('commentsPostIntervalEnable', false),
        'post_interval'        => max(0, (int)begonia_option('commentsPostInterval', 0)),
        'auto_close'           => $toBool('commentsAutoClose', false),
        'post_timeout'         => max(0, (int)begonia_option('commentsPostTimeout', 0)),
        'max_nesting_levels'   => max(0, (int)begonia_option('commentsMaxNestingLevels', 5)),
        'markdown'             => $toBool('commentsMarkdown', false),
        'html_allowed'         => (string)begonia_option('commentsHTMLTagAllowed', ''),
        'avatar'               => $toBool('commentsAvatar', true),
    ];
    return $settings;
}

/**
 * 评论者角色定义（顺序即后台展示顺序）
 *
 * author 为内容作者（博主），其余对应 Typecho 用户组，visitor 为未登录访客。
 * default 是后台未填写时的默认标签，空字符串表示默认不显示。
 *
 * @return array<string, array{name: string, note: string, default: string}>
 */
function begonia_comment_roles()
{
    return [
        'author' => [
            'name'    => '博主',
            'note'    => '文章或页面的作者',
            'default' => '博主',
        ],
        'administrator' => [
            'name'    => '管理员',
            'note'    => '后台管理员',
            'default' => '管理员',
        ],
        'editor' => [
            'name'    => '编辑',
            'note'    => '可以管理文章的用户',
            'default' => '编辑',
        ],
        'contributor' => [
            'name'    => '贡献者',
            'note'    => '可以撰写文章的用户',
            'default' => '贡献者',
        ],
        'subscriber' => [
            'name'    => '关注者',
            'note'    => '已注册的普通用户',
            'default' => '关注者',
        ],
        'visitor' => [
            'name'    => '访客',
            'note'    => '未登录的评论者',
            'default' => '',
        ],
    ];
}

/**
 * 当前生效的角色标签（角色 => 标签文字；空字符串表示不显示）
 *
 * @return array<string, string>
 */
function begonia_comment_role_labels()
{
    $labels = [];
    foreach (begonia_comment_roles() as $role => $meta) {
        $value = begonia_config('comments.roles.' . $role, $meta['default']);
        $labels[$role] = is_string($value) ? trim($value) : $meta['default'];
    }
    return $labels;
}

/**
 * 单个角色的标签文字，空字符串表示不显示
 */
function begonia_comment_role_label($role)
{
    $labels = begonia_comment_role_labels();
    return isset($labels[$role]) ? $labels[$role] : '';
}

/**
 * 判断评论行对应的角色键
 *
 * 优先级：内容作者（博主）> 用户组（管理员 / 编辑 / 贡献者 / 关注者）> 访客。
 * 评论表 authorId 是发表评论时的登录用户（0 为未登录），ownerId 是内容作者。
 *
 * @param array $row
 * @return string
 */
function begonia_comment_role_for_row(array $row)
{
    $authorId = (int)($row['authorId'] ?? 0);
    if ($authorId <= 0) {
        return 'visitor';
    }
    $ownerId = (int)($row['ownerId'] ?? 0);
    if ($ownerId > 0 && $authorId === $ownerId) {
        return 'author';
    }
    $groups = begonia_query_user_groups_map();
    $group = isset($groups[$authorId]) ? $groups[$authorId] : '';
    if (in_array($group, ['administrator', 'editor', 'contributor', 'subscriber'], true)) {
        return $group;
    }
    // 访客、已删除用户或未知用户组都按访客显示
    return 'visitor';
}

/**
 * 当前登录的 Typecho 用户；未登录返回 null
 *
 * @return \Widget\User|null
 */
function begonia_comment_viewer()
{
    static $resolved = false;
    static $viewer = null;
    if ($resolved) {
        return $viewer;
    }
    $resolved = true;
    try {
        $user = \Widget\User::alloc();
        if ($user && $user->hasLogin()) {
            $viewer = $user;
        }
    } catch (\Throwable $e) {
        $viewer = null;
    }
    return $viewer;
}

/**
 * 按 cid 查找已发布的文章 / 独立页面完整数据行
 *
 * @param int $cid
 * @return array|null
 */
function begonia_comment_find_content($cid)
{
    static $cache = [];
    $cid = (int)$cid;
    if ($cid <= 0) {
        return null;
    }
    if (array_key_exists($cid, $cache)) {
        return $cache[$cid];
    }

    $row = null;
    try {
        $db = begonia_db();
        $row = $db->fetchRow($db->select()->from('table.contents')
            ->where('table.contents.cid = ?', $cid)
            ->where('table.contents.type = ? OR table.contents.type = ?', 'post', 'page')
            ->limit(1));
    } catch (\Throwable $e) {
        $row = null;
    }
    if (!$row || (string)($row['status'] ?? '') !== 'publish') {
        $row = null;
    }
    $cache[$cid] = $row;
    return $row;
}

/**
 * 内容是否因密码保护而对当前访客隐藏（与 Typecho Contents::hidden 口径一致）
 */
function begonia_comment_content_hidden(array $content)
{
    $password = (string)($content['password'] ?? '');
    if ($password === '') {
        return false;
    }

    $viewer = begonia_comment_viewer();
    if ($viewer) {
        if ((int)$viewer->uid === (int)($content['authorId'] ?? 0)) {
            return false;
        }
        if ($viewer->pass('editor', true)) {
            return false;
        }
    }

    $cookie = \Typecho\Cookie::get('protectPassword_' . (int)($content['cid'] ?? 0), '');
    return $password !== (string)$cookie;
}

/**
 * 内容当前是否允许提交评论（发布状态、允许评论、未密码隐藏、自动关闭时间）
 */
function begonia_comment_can_post_row(array $content, $settings = null)
{
    if ((string)($content['status'] ?? '') !== 'publish') {
        return false;
    }
    if ((string)($content['allowComment'] ?? '0') !== '1') {
        return false;
    }
    if (begonia_comment_content_hidden($content)) {
        return false;
    }

    if (!is_array($settings)) {
        $settings = begonia_comment_settings();
    }
    if ($settings['auto_close'] && $settings['post_timeout'] > 0) {
        if (time() - (int)($content['created'] ?? 0) > $settings['post_timeout']) {
            return false;
        }
    }
    return true;
}

/**
 * 按 cid 判断内容当前是否允许评论
 */
function begonia_comment_can_post($cid)
{
    $content = begonia_comment_find_content($cid);
    if (!$content) {
        return false;
    }
    return begonia_comment_can_post_row($content);
}

/**
 * 生成当前页面评论表单使用的防垃圾 Token（与 Typecho 原生评论表单算法一致）
 */
function begonia_comment_token()
{
    try {
        $security = \Widget\Security::alloc();
        return (string)$security->getToken(\Typecho\Request::getInstance()->getRequestUrl());
    } catch (\Throwable $e) {
        return '';
    }
}

/**
 * 校验提交的评论 Token
 */
function begonia_comment_verify_token($token)
{
    $settings = begonia_comment_settings();
    if (!$settings['anti_spam']) {
        return true;
    }
    if (!is_string($token) || $token === '') {
        return false;
    }

    $referer = \Typecho\Request::getInstance()->getReferer();
    if (!is_string($referer) || $referer === '') {
        return false;
    }

    try {
        $security = \Widget\Security::alloc();
        $expected = (string)$security->getToken($referer);
    } catch (\Throwable $e) {
        return false;
    }
    return $expected !== '' && hash_equals($expected, $token);
}

/**
 * 校验评论来源页（与 Typecho 原生 commentsCheckReferer 口径一致）
 */
function begonia_comment_referer_ok(array $content)
{
    $referer = \Typecho\Request::getInstance()->getReferer();
    if (!is_string($referer) || trim($referer) === '') {
        return false;
    }
    $ref = parse_url($referer);
    if (!is_array($ref) || empty($ref['host'])) {
        return false;
    }

    $siteUrl = trim((string)begonia_option('siteUrl', begonia_config('site.base_url', '')));
    $site = parse_url($siteUrl);
    $host = is_array($site) && !empty($site['host']) ? (string)$site['host'] : '';
    if ($host === '' && !empty($_SERVER['HTTP_HOST'])) {
        $host = preg_replace('/:[0-9]+$/', '', (string)$_SERVER['HTTP_HOST']);
    }
    if ($host === '' || strcasecmp((string)$ref['host'], $host) !== 0) {
        return false;
    }

    $normalized = begonia_query_normalize_row($content);
    $path = (string)($normalized['url'] ?? '');
    if ($path === '') {
        return false;
    }
    $basePath = '';
    if (is_array($site) && !empty($site['path'])) {
        $trimmedBase = trim((string)$site['path'], '/');
        if ($trimmedBase !== '') {
            $basePath = '/' . $trimmedBase;
        }
    }
    $expectedPath = $basePath . $path;
    $refPath = isset($ref['path']) && $ref['path'] !== '' ? (string)$ref['path'] : '/';
    return strpos($refPath, $expectedPath) === 0;
}

/**
 * 读取 JSON 输入里的字符串字段（非标量按空字符串处理）
 */
function begonia_comment_input_string(array $input, $key)
{
    if (!array_key_exists($key, $input)) {
        return '';
    }
    $value = $input[$key];
    if (is_string($value)) {
        return $value;
    }
    if (is_int($value) || is_float($value)) {
        return (string)$value;
    }
    return '';
}

/**
 * 提交评论失败结果
 */
function begonia_comment_error($status, $code, $message)
{
    return [
        'ok'      => false,
        'status'  => (int)$status,
        'code'    => (string)$code,
        'message' => (string)$message,
    ];
}

/**
 * 提交评论（Typecho 原生规则；Cookie 通过 Typecho\Response 随 API 响应发出）
 *
 * @param int $cid
 * @param array<string, mixed> $input 已解析的 JSON 请求体
 * @return array<string, mixed>
 */
function begonia_comment_submit($cid, array $input)
{
    $cid = (int)$cid;
    $content = begonia_comment_find_content($cid);
    if (!$content) {
        return begonia_comment_error(404, 'not_found', '内容不存在或未发布。');
    }
    if (begonia_comment_content_hidden($content)) {
        return begonia_comment_error(403, 'forbidden', '此内容受密码保护。');
    }

    $settings = begonia_comment_settings();
    if (!begonia_comment_can_post_row($content, $settings)) {
        return begonia_comment_error(403, 'comments_closed', '评论已关闭。');
    }

    $request = \Typecho\Request::getInstance();
    $now = \Typecho\Date::time();

    if ($settings['check_referer'] && !begonia_comment_referer_ok($content)) {
        return begonia_comment_error(403, 'referer_invalid', '评论来源页错误。');
    }

    $viewer = begonia_comment_viewer();
    $isEditor = $viewer && $viewer->pass('editor', true);
    $isOwner = $viewer && (int)$viewer->uid === (int)($content['authorId'] ?? 0);
    $canEdit = $isEditor || $isOwner;

    // 评论间隔（与 Typecho Feedback 一致：编辑 / 内容作者不受限）
    if ($settings['post_interval_enable'] && $settings['post_interval'] > 0 && !$isEditor && !$isOwner) {
        try {
            $db = begonia_db();
            $latest = $db->fetchRow($db->select('created')->from('table.comments')
                ->where('cid = ? AND ip = ?', $cid, $request->getIp())
                ->order('created', \Typecho\Db::SORT_DESC)
                ->limit(1));
        } catch (\Throwable $e) {
            $latest = null;
        }
        if ($latest) {
            $elapsed = $now - (int)$latest['created'];
            if ($elapsed > 0 && $elapsed < $settings['post_interval']) {
                return begonia_comment_error(403, 'too_fast', '评论太快了，歇一会儿再发吧。');
            }
        }
    }

    // 防垃圾 Token
    if ($settings['anti_spam']) {
        $token = begonia_comment_input_string($input, 'token');
        if (!begonia_comment_verify_token($token)) {
            return begonia_comment_error(403, 'invalid_token', '页面已过期，请刷新页面后再试。');
        }
    }

    $clientIp = (string)$request->getIp();
    $clientAgent = (string)$request->getAgent();
    $comment = [
        'cid'      => $cid,
        'created'  => $now,
        'agent'    => function_exists('begonia_comment_build_agent')
            ? begonia_comment_build_agent($clientAgent, $clientIp)
            : $clientAgent,
        'ip'       => $clientIp,
        'ownerId'  => (int)($content['authorId'] ?? 0),
        'type'     => 'comment',
        'status'   => (!$canEdit && $settings['require_moderation']) ? 'waiting' : 'approved',
        'parent'   => 0,
    ];

    // 父评论
    $parentRaw = array_key_exists('parent', $input) ? $input['parent'] : 0;
    $parentId = 0;
    $parentAuthor = '';
    if ($parentRaw !== null && $parentRaw !== '' && $parentRaw !== 0 && $parentRaw !== '0') {
        if (is_int($parentRaw) && $parentRaw > 0) {
            $parentId = $parentRaw;
        } elseif (is_string($parentRaw) && ctype_digit($parentRaw) && (int)$parentRaw > 0) {
            $parentId = (int)$parentRaw;
        } else {
            return begonia_comment_error(400, 'invalid_parent', '父级评论不存在。');
        }
    }
    if ($parentId > 0) {
        if (!$settings['threaded']) {
            return begonia_comment_error(400, 'invalid_parent', '父级评论不存在。');
        }
        try {
            $db = begonia_db();
            $parentRow = $db->fetchRow($db->select('coid', 'cid', 'author')->from('table.comments')
                ->where('coid = ?', $parentId)
                ->limit(1));
        } catch (\Throwable $e) {
            $parentRow = null;
        }
        if (!$parentRow || (int)$parentRow['cid'] !== $cid) {
            return begonia_comment_error(400, 'invalid_parent', '父级评论不存在。');
        }
        $parentAuthor = trim(html_entity_decode((string)($parentRow['author'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($parentAuthor === '') {
            $parentAuthor = '匿名';
        }
        $comment['parent'] = $parentId;
    }

    // 评论者信息
    if ($viewer) {
        $comment['author'] = (string)$viewer->screenName;
        $comment['mail'] = (string)$viewer->mail;
        $comment['url'] = (string)$viewer->url;
        $comment['authorId'] = (int)$viewer->uid;
    } else {
        $comment['author'] = trim(begonia_comment_input_string($input, 'author'));
        $comment['mail'] = trim(begonia_comment_input_string($input, 'mail'));

        $url = trim(begonia_comment_input_string($input, 'url'));
        if ($url !== '') {
            $url = preg_replace('/[\r\n\t ]+/', '', $url);
            // 与 Typecho 原生一致：未写协议时补 https://
            if ($url !== '' && !preg_match('#^[a-z][a-z0-9+.-]*:#i', $url)) {
                $url = 'https://' . $url;
            }
        }
        $comment['url'] = $url;

        // 与 Typecho 原生一致：记住评论者信息一个月
        $expire = 30 * 24 * 3600;
        \Typecho\Cookie::set('__typecho_remember_author', $comment['author'], $expire);
        \Typecho\Cookie::set('__typecho_remember_mail', $comment['mail'], $expire);
        \Typecho\Cookie::set('__typecho_remember_url', $comment['url'], $expire);
    }
    $comment['text'] = begonia_comment_input_string($input, 'text');

    // 评论白名单：开启后，此前没有审核通过评论的访客需等待审核
    if (!$settings['require_moderation'] && $settings['whitelist']) {
        $hasApproved = false;
        try {
            $db = begonia_db();
            $row = $db->fetchObject($db->select(['COUNT(coid)' => 'num'])->from('table.comments')
                ->where('author = ? AND mail = ? AND status = ?', $comment['author'], $comment['mail'], 'approved'));
            $hasApproved = ((int)($row->num ?? 0)) > 0;
        } catch (\Throwable $e) {
            $hasApproved = false;
        }
        $comment['status'] = $hasApproved ? 'approved' : 'waiting';
    }

    // 校验（与 Typecho Feedback 相同的规则与顺序）
    $validator = new \Typecho\Validate();
    $validator->addRule('author', 'required', '请填写昵称。');
    $validator->addRule('author', 'xssCheck', '请不要在昵称中使用特殊字符。');
    $validator->addRule('author', function ($userName) use ($viewer) {
        if ($viewer) {
            return $viewer->screenName == $userName;
        }
        try {
            $db = begonia_db();
            $row = $db->fetchRow($db->select('uid')->from('table.users')
                ->where('screenName = ? OR name = ?', $userName, $userName)
                ->limit(1));
            return !$row;
        } catch (\Throwable $e) {
            return true;
        }
    }, '您所使用的昵称已被注册，请登录后再次提交。');
    $validator->addRule('author', 'maxLength', '昵称最多包含 150 个字符。', 150);

    if ($settings['require_mail'] && !$viewer) {
        $validator->addRule('mail', 'required', '请填写邮箱。');
    }
    $validator->addRule('mail', 'email', '邮箱地址格式不正确。');
    $validator->addRule('mail', 'maxLength', '邮箱地址最多包含 150 个字符。', 150);

    if ($settings['require_url'] && !$viewer) {
        $validator->addRule('url', 'required', '请填写网址。');
    }
    $validator->addRule('url', function ($value) {
        $url = trim((string)$value);
        if ($url === '') {
            return true;
        }
        $parts = parse_url($url);
        if (
            !is_array($parts)
            || empty($parts['host'])
            || empty($parts['scheme'])
            || !in_array(strtolower((string)$parts['scheme']), ['http', 'https'], true)
        ) {
            return false;
        }
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }
        try {
            return \Typecho\Common::safeUrl($url) === $url;
        } catch (\Throwable $e) {
            return false;
        }
    }, '网址格式不正确。');
    $validator->addRule('url', 'maxLength', '网址最多包含 255 个字符。', 255);

    $validator->addRule('text', 'required', '评论内容不能为空。');

    $errors = $validator->run($comment);
    if (!$errors && trim($comment['text']) === '') {
        $errors = ['text' => '评论内容不能为空。'];
    }
    if ($errors) {
        \Typecho\Cookie::set('__typecho_remember_text', $comment['text']);
        return begonia_comment_error(400, 'invalid_comment', implode(' ', array_values($errors)));
    }

    // 写入评论并由 Typecho 更新 contents.commentsNum
    $commentsWidget = \Widget\Base\Comments::alloc();
    $coid = (int)$commentsWidget->insert($comment);
    \Typecho\Cookie::delete('__typecho_remember_text');
    if ($comment['status'] !== 'approved') {
        \Typecho\Cookie::set('__typecho_unapproved_comment', $coid, 0);
    }

    $item = null;
    try {
        $db = begonia_db();
        $row = $db->fetchRow($db->select()->from('table.comments')
            ->where('coid = ?', $coid)
            ->limit(1));
        if ($row) {
            $item = begonia_query_comment_payload($row, $parentId > 0 ? $parentAuthor : '');
        }
    } catch (\Throwable $e) {
        $item = null;
    }
    if (!$item) {
        $role = begonia_comment_role_for_row($comment);
        $meta = function_exists('begonia_comment_meta_for_agent')
            ? begonia_comment_meta_for_agent($comment['agent'])
            : ['addr' => '', 'os' => '', 'browser' => ''];
        $item = [
            'coid'            => $coid,
            'parent'          => $parentId,
            'author'          => (string)$comment['author'],
            'initial'         => mb_substr((string)$comment['author'], 0, 1, 'UTF-8') ?: '?',
            'role'            => $role,
            'role_label'      => begonia_comment_role_label($role),
            'addr'            => $meta['addr'],
            'os'              => $meta['os'],
            'browser'         => $meta['browser'],
            'avatar'          => '',
            'avatar_small'    => '',
            'content_html'    => '',
            'created'         => $now,
            'time_iso'        => begonia_timestamp_datetime($now)->format('c'),
            'time_title'      => begonia_timestamp_datetime($now)->format('Y年n月j日 H:i'),
            'relative'        => '刚刚',
            'status'          => (string)$comment['status'],
            'reply_to_author' => $parentId > 0 ? $parentAuthor : '',
            'replies'         => [],
        ];
    }

    $message = $comment['status'] === 'approved'
        ? '评论已发布。'
        : '评论已提交，审核通过后会显示。';

    return [
        'ok'     => true,
        'status' => 201,
        'data'   => [
            'comment' => $item,
            'status'  => (string)$comment['status'],
            'message' => $message,
        ],
    ];
}
