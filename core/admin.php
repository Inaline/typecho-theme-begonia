<?php
/**
 * Begonia 后台管理扩展
 *
 * Typecho 主题的 functions.php 不会在普通后台页面加载，因此这里在 options 的
 * `plugins` 中注册指向 `Widget\Themes\Config::isExists` 的回调：
 *  - admin/common.php 的 begin Hook：后台请求内加载主题，注入菜单并接管自定义后台页
 *  - index.php 的 begin Hook：前台请求在 Router::dispatch() 前加载主题，供 /api/* 路由提前接管
 * 这些回调都不会写入 activated，也不影响其它插件。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 主题启动入口（由 core/core.php 调用）
 */
function begonia_admin_boot()
{
    begonia_ensure_boot_hooks();

    // 文章发布 / 保存过滤：
    // 后台编辑页走 admin/common.php（__TYPECHO_ADMIN__ 已定义），
    // 而表单提交动作走 index.php 的 /action/* 路由，不会定义 __TYPECHO_ADMIN__，
    // 因此这里在两种请求下都注册。
    \Typecho\Plugin::factory('Widget\Contents\Post\Edit')->write = 'begonia_admin_post_write';

    if (!defined('__TYPECHO_ADMIN__')) {
        return;
    }

    // 本请求内注册后台 Hook
    \Typecho\Plugin::factory('admin/menu.php')->navBar = 'begonia_admin_menu_navbar';
    \Typecho\Plugin::factory('admin/header.php')->header = 'begonia_admin_header';

    begonia_admin_dispatch();
}

/**
 * 文章保存 / 发布过滤：动态类型自动生成标题与缩略名，并把动态数据写入自定义字段
 *
 * 动态标题：YYYY-MM-DD HH:MM 的动态
 * 动态 slug：moment-YYYY-MM-DD-HH-MM
 *
 * 动态正文、配图与布局统一保存为文章自定义字段 moment 的结构化 JSON：
 *   {"content":"...","images":[...],"columns":2|3,"markdown":true}
 * 编辑页脚本通过隐藏字段 begonia_moment_json 提交配图与布局；正文取自表单 text
 * （Typecho 在开启 Markdown 时会加上 <!--markdown--> 前缀，这里拆出）。
 * 字段存在时重建结构化 JSON；contents.text 仅保留 <!--markdown--> 标记（不存放正文），
 * 让 Typecho 编辑页直接进入 Markdown 模式，不弹出「不是由 Markdown 语法创建」的提示。
 * 不存在时保留原数据不动。
 *
 * @param array $contents
 * @param object|null $edit \Widget\Contents\Post\Edit
 * @return array
 */
function begonia_admin_post_write($contents, $edit = null)
{
    if (!is_array($contents) || !is_object($edit) || !isset($edit->request)) {
        return $contents;
    }

    $fields = $edit->request->getArray('fields');
    $type = isset($fields['type']) ? trim((string)$fields['type']) : '';
    if ($type !== 'moment') {
        return $contents;
    }

    $created = !empty($contents['created']) ? (int)$contents['created'] : time();
    $dt = begonia_timestamp_datetime($created);
    $contents['title'] = $dt->format('Y-m-d H:i') . ' 的动态';
    $contents['slug'] = 'moment-' . $dt->format('Y-m-d-H-i');

    if (array_key_exists('begonia_moment_json', $_POST)) {
        $config = ['images' => [], 'columns' => 3];
        $rawConfig = $_POST['begonia_moment_json'];
        if (is_string($rawConfig) && trim($rawConfig) !== '') {
            $decoded = json_decode($rawConfig, true);
            if (is_array($decoded)) {
                $config = $decoded;
            }
        }

        $rawText = isset($contents['text']) ? (string)$contents['text'] : '';
        if (strpos($rawText, '<!--markdown-->') === 0) {
            $rawText = substr($rawText, 15);
        }
        $data = begonia_moment_normalize_data([
            'content'  => $rawText,
            'images'   => isset($config['images']) ? $config['images'] : [],
            'columns'  => isset($config['columns']) ? $config['columns'] : 3,
            'markdown' => true,
        ]);
        if (!isset($_POST['fields']) || !is_array($_POST['fields'])) {
            $_POST['fields'] = [];
        }
        $_POST['fields']['moment'] = begonia_moment_encode_data($data);
        $contents['text'] = '<!--markdown-->';
    }

    return $contents;
}

/**
 * 确保主题引导 Hook 已持久化到 Typecho 的 plugins 选项
 *
 * 增补两个指向 `Widget\Themes\Config::isExists` 的回调：
 *   - admin/common.php:begin  后台请求加载主题 functions.php
 *   - index.php:begin         前台请求在 Router::dispatch() 前加载，供 /api/* 路由提前接管
 * 只增补 handles，不写入 activated，也不影响其它插件。
 */
function begonia_ensure_boot_hooks()
{
    $components = ['admin/common.php:begin', 'index.php:begin'];
    $callback = ['\\Widget\\Themes\\Config', 'isExists'];

    $export = \Typecho\Plugin::export();
    $missing = [];
    foreach ($components as $component) {
        $found = false;
        if (!empty($export['handles'][$component]) && is_array($export['handles'][$component])) {
            foreach ($export['handles'][$component] as $existing) {
                if ($existing === $callback) {
                    $found = true;
                    break;
                }
            }
        }
        if (!$found) {
            $missing[] = $component;
        }
    }
    if (!$missing) {
        return;
    }

    $db = \Typecho\Db::get();
    $row = $db->fetchRow(
        $db->select('value')
            ->from('table.options')
            ->where('name = ?', 'plugins')
            ->where('user = ?', 0)
            ->limit(1)
    );

    $plugins = [];
    if (!empty($row['value'])) {
        $value = $row['value'];
        $isSerialized = strpos($value, 'a:') === 0 || $value === 'b:0;';
        $decoded = $isSerialized ? @unserialize($value) : json_decode($value, true);
        if (is_array($decoded)) {
            $plugins = $decoded;
        }
    }

    if (empty($plugins['activated']) || !is_array($plugins['activated'])) {
        $plugins['activated'] = [];
    }
    if (empty($plugins['handles']) || !is_array($plugins['handles'])) {
        $plugins['handles'] = [];
    }

    foreach ($missing as $component) {
        if (empty($plugins['handles'][$component]) || !is_array($plugins['handles'][$component])) {
            $plugins['handles'][$component] = [];
        }
        $exists = false;
        foreach ($plugins['handles'][$component] as $existing) {
            if ($existing === $callback) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            $plugins['handles'][$component][] = $callback;
        }
    }

    $json = json_encode($plugins, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($row) {
        $db->query(
            $db->update('table.options')
                ->rows(['value' => $json])
                ->where('name = ?', 'plugins')
                ->where('user = ?', 0)
        );
    } else {
        $db->query(
            $db->insert('table.options')->rows([
                'name'  => 'plugins',
                'user'  => 0,
                'value' => $json,
            ])
        );
    }
}

/**
 * 后台页面路由表（`?__begonia=<key>`）
 *
 * @return array<string, array{label: string, handler: string}>
 */
function begonia_admin_routes()
{
    return [
        'settings' => [
            'label'   => '主题设置',
            'handler' => 'begonia_admin_handle_settings',
        ],
        'features' => [
            'label'   => '功能设置',
            'handler' => 'begonia_admin_handle_features',
        ],
        'statistics' => [
            'label'   => '数据统计',
            'handler' => 'begonia_admin_handle_statistics',
        ],
    ];
}

/**
 * 当前请求的 Begonia 后台路由
 *
 * @return string|null
 */
function begonia_admin_current_route()
{
    $route = \Typecho\Request::getInstance()->get('__begonia');
    return is_string($route) && $route !== '' ? $route : null;
}

/**
 * 生成 Begonia 后台路由地址
 *
 * @param string $route
 * @return string
 */
function begonia_admin_route_url($route)
{
    return \Widget\Options::alloc()->adminUrl('extending.php?__begonia=' . rawurlencode((string)$route), true);
}

/**
 * 拦截并处理 Begonia 自定义后台页面
 */
function begonia_admin_dispatch()
{
    if (!defined('__TYPECHO_ADMIN__')) {
        return;
    }

    $route = begonia_admin_current_route();
    if ($route === null) {
        return;
    }

    $routes = begonia_admin_routes();
    if (!isset($routes[$route])) {
        return;
    }

    $handler = $routes[$route]['handler'] ?? '';
    if (is_string($handler) && is_callable($handler)) {
        call_user_func($handler);
    }
}

/**
 * admin/header.php 的 header 过滤 Hook：追加后台样式、分类编辑页、文章撰写页与页面编辑页脚本
 *
 * @param string $header
 * @param string|null $unused
 * @return string
 */
function begonia_admin_header($header, $unused = null)
{
    $user = \Widget\User::alloc();
    $isAdministrator = $user->pass('administrator', true);
    $isCategoryPage = begonia_admin_is_page('category.php');
    $canEditCategory = $isCategoryPage && $user->pass('editor', true);
    $isPostPage = begonia_admin_is_page('write-post.php');
    $canEditPost = $isPostPage && $user->pass('contributor', true);
    $isPagePage = begonia_admin_is_page('write-page.php');
    $canEditPage = $isPagePage && $user->pass('editor', true);
    $isCommentsPage = begonia_admin_is_page('manage-comments.php');
    $canManageComments = $isCommentsPage && $user->pass('editor', true);

    if (!$isAdministrator && !$canEditCategory && !$canEditPost && !$canEditPage && !$canManageComments) {
        return $header;
    }

    $options = \Widget\Options::alloc();
    $markdownEnabled = !empty($options->markdown);

    $url = begonia_admin_asset_url('admin.css');
    $header .= "\n" . '<link rel="stylesheet" href="' . begonia_attr($url) . '">';

    $isSettings = $isAdministrator && begonia_admin_current_route() === 'settings';
    $isStatistics = $isAdministrator && begonia_admin_current_route() === 'statistics';
    if ($isSettings || $isStatistics || $canEditCategory
        || (($canEditPost || $canEditPage) && $markdownEnabled)) {
        $header .= "\n" . '<link rel="stylesheet" href="https://cdn.bootcdn.net/ajax/libs/font-awesome/6.7.2/css/all.min.css">';
    }

    if ($canEditCategory) {
        $config = [
            'icons'       => begonia_theme_icon_suggestions(),
            'defaultIcon' => 'fa-regular fa-folder',
        ];
        $json = json_encode(
            $config,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            | JSON_INVALID_UTF8_SUBSTITUTE
        );
        $header .= "\n" . '<script>window.begoniaCategoryFields = ' . $json . ';</script>';
        $scriptUrl = begonia_admin_asset_url('category-fields.js');
        $header .= "\n" . '<script src="' . begonia_attr($scriptUrl) . '" defer></script>';
    }

    if ($canEditPost) {
        $momentPattern = function_exists('begonia_moment_link_pattern')
            ? begonia_moment_link_pattern()
            : '/moments/{cid}.html';
        $config = [
            'now'             => begonia_timestamp_datetime(time())->format('Y-m-d H:i'),
            'momentPattern'   => begonia_route_url($momentPattern),
            'momentDatetimes' => function_exists('begonia_moment_datetime_map')
                ? (object)begonia_moment_datetime_map()
                : (object)[],
            'maxImages'       => 36,
        ];
        $json = json_encode(
            $config,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            | JSON_INVALID_UTF8_SUBSTITUTE
        );
        $header .= "\n" . '<script>window.begoniaPostFields = ' . $json . ';</script>';
        $scriptUrl = begonia_admin_asset_url('post-fields.js');
        $header .= "\n" . '<script src="' . begonia_attr($scriptUrl) . '" defer></script>';
    }

    if ($canEditPage) {
        $config = [
            'template'          => 'page-moments.php',
            'plainTemplate'     => 'page-plain.php',
            'friendPlaceholder' => function_exists('begonia_friend_links_placeholder')
                ? begonia_friend_links_placeholder()
                : '{{links}}',
            'defaults'          => begonia_moments_page_default_config(),
        ];
        $json = json_encode(
            $config,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            | JSON_INVALID_UTF8_SUBSTITUTE
        );
        $header .= "\n" . '<script>window.begoniaPageFields = ' . $json . ';</script>';
        $scriptUrl = begonia_admin_asset_url('page-fields.js');
        $header .= "\n" . '<script src="' . begonia_attr($scriptUrl) . '" defer></script>';
    }

    if ($canEditPost || $canEditPage) {
        $scriptUrl = begonia_admin_asset_url('editor-upgrade.js');
        $header .= "\n" . '<script src="' . begonia_attr($scriptUrl) . '" defer></script>';

        if ($markdownEnabled) {
            $shortcodeConfig = begonia_admin_shortcode_bar_config();
            if (!empty($shortcodeConfig['shortcodes'])) {
                $json = json_encode(
                    $shortcodeConfig,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
                    | JSON_INVALID_UTF8_SUBSTITUTE
                );
                $header .= "\n" . '<script>window.begoniaShortcodes = ' . $json . ';</script>';
                $scriptUrl = begonia_admin_asset_url('icon-picker.js');
                $header .= "\n" . '<script src="' . begonia_attr($scriptUrl) . '" defer></script>';
                $scriptUrl = begonia_admin_asset_url('shortcode-bar.js');
                $header .= "\n" . '<script src="' . begonia_attr($scriptUrl) . '" defer></script>';
            }
        }
    }

    return $header;
}

/**
 * 文章 / 独立页面编辑页短代码标签栏的配置（注入到 window.begoniaShortcodes）
 *
 * 汇总已注册短代码的定义（不含渲染回调），供前端生成标签栏与通用参数表单；
 * noticeTypes 提供提示块类型的中文名与图标，供可视化选择与图标预览使用。
 *
 * @return array{shortcodes: object, noticeTypes: array<int, array{value: string, label: string, icon: string}>}
 */
function begonia_admin_shortcode_bar_config()
{
    $shortcodes = [];
    if (function_exists('begonia_shortcode_all')) {
        foreach (begonia_shortcode_all() as $name => $definition) {
            $params = [];
            if (!empty($definition['params']) && is_array($definition['params'])) {
                foreach ($definition['params'] as $key => $spec) {
                    $params[$key] = [
                        'type'        => isset($spec['type']) ? (string)$spec['type'] : 'string',
                        'default'     => array_key_exists('default', $spec) ? $spec['default'] : null,
                        'required'    => !empty($spec['required']),
                        'description' => isset($spec['description']) ? (string)$spec['description'] : '',
                    ];
                }
            }
            $shortcodes[$name] = [
                'name'        => $name,
                'description' => isset($definition['description']) ? (string)$definition['description'] : '',
                'paired'      => !empty($definition['paired']),
                'params'      => (object)$params,
            ];
        }
    }

    $noticeTypes = [];
    if (function_exists('begonia_notice_types')) {
        foreach (begonia_notice_types() as $type => $meta) {
            $noticeTypes[] = [
                'value' => $type,
                'label' => isset($meta['label']) ? (string)$meta['label'] : $type,
                'icon'  => isset($meta['icon']) ? (string)$meta['icon'] : '',
            ];
        }
    }

    return [
        'shortcodes'  => (object)$shortcodes,
        'noticeTypes' => $noticeTypes,
    ];
}

/**
 * 当前后台请求是否为指定入口文件（如 category.php）
 *
 * @param string $file
 * @return bool
 */
function begonia_admin_is_page($file)
{
    $script = isset($_SERVER['SCRIPT_NAME']) ? (string)$_SERVER['SCRIPT_NAME'] : '';
    if ($script === '') {
        $script = isset($_SERVER['PHP_SELF']) ? (string)$_SERVER['PHP_SELF'] : '';
    }
    return $script !== '' && basename($script) === $file;
}

/**
 * 后台静态资源地址（带文件修改时间作为缓存戳）
 *
 * @param string $path 相对 admin/ 的文件路径
 * @return string
 */
function begonia_admin_asset_url($path)
{
    $relative = 'admin/' . ltrim((string)$path, '/');
    $url = begonia_theme_url($relative);
    $file = BEGONIA_DIR . '/' . $relative;
    $version = @filemtime($file);
    if (!$version && defined('BEGONIA_VERSION')) {
        $version = BEGONIA_VERSION;
    }
    if ($version) {
        $url .= '?v=' . rawurlencode((string)$version);
    }
    return $url;
}

/**
 * admin/menu.php 的 navBar Hook：通过 HTML 注入后台顶部菜单大项
 *
 * navBar 位于 `<li class="operate">` 内部，这里闭合原 li、插入 Begonia 菜单后重新打开
 * operate，让用户区仍留在最右侧；空的原始 operate 由上面的 CSS 隐藏。
 */
function begonia_admin_menu_navbar()
{
    $user = \Widget\User::alloc();
    if (!$user->pass('administrator', true)) {
        return;
    }

    $routes = begonia_admin_routes();
    if (!$routes) {
        return;
    }

    $current = begonia_admin_current_route();
    $activeParent = $current !== null && isset($routes[$current]);
    $firstRoute = (string)array_key_first($routes);
    $firstUrl = begonia_admin_route_url($firstRoute);
    ?>
</li>
<li class="begonia-admin<?php echo $activeParent ? ' focus' : ''; ?>"><a href="<?php echo begonia_attr($firstUrl); ?>">Begonia</a><menu>
<?php foreach ($routes as $key => $route): ?>
<li<?php echo $current === $key ? ' class="focus"' : ''; ?>><a href="<?php echo begonia_attr(begonia_admin_route_url($key)); ?>"><?php echo begonia_e($route['label']); ?></a></li>
<?php endforeach; ?>
</menu></li>
<li class="operate">
<?php
}

/**
 * 自定义后台页面不在 Typecho 内置菜单中，重置菜单的当前项状态
 *
 * 否则 Menu 会保留 currentParent = 1 / currentChild = 0 的默认值，把「控制台 → 概要」
 * 误判为当前项（高亮且链接被替换为当前地址）。
 *
 * @param \Widget\Menu $menu
 */
function begonia_admin_reset_menu_state($menu)
{
    try {
        $ref = new \ReflectionClass($menu);
        $states = ['currentParent' => 0, 'currentChild' => -1];
        foreach ($states as $name => $value) {
            if ($ref->hasProperty($name)) {
                $property = $ref->getProperty($name);
                $property->setAccessible(true);
                $property->setValue($menu, $value);
            }
        }
    } catch (\Throwable $e) {
        // 兼容性回退：保持 Typecho 默认菜单状态
    }
}

/**
 * 处理「主题设置」页面：权限校验、保存提交、渲染页面
 */
function begonia_admin_handle_settings()
{
    $options = \Widget\Options::alloc();
    $user = \Widget\User::alloc();
    $security = \Widget\Security::alloc();
    $menu = \Widget\Menu::alloc();
    $request = $options->request;
    $response = $options->response;

    $user->pass('administrator');
    begonia_admin_reset_menu_state($menu);

    if ($request->isPost()) {
        $security->protect();
        $values = begonia_theme_config_read_request($request);
        begonia_theme_config_save($values);
        \Widget\Notice::alloc()->set('主题设置已经保存', 'success');
        $response->redirect(begonia_admin_route_url('settings'));
    }

    $menu->title = '主题设置';
    $menu->addLink = null;

    $schema = begonia_theme_config_schema();
    $values = begonia_theme_config_values();
    $formAction = $security->getAdminUrl('extending.php?__begonia=settings');

    require BEGONIA_DIR . '/admin/theme-settings.php';
    exit;
}

/**
 * 处理「功能设置」页面：权限校验、保存提交、渲染页面
 */
function begonia_admin_handle_features()
{
    $options = \Widget\Options::alloc();
    $user = \Widget\User::alloc();
    $security = \Widget\Security::alloc();
    $menu = \Widget\Menu::alloc();
    $request = $options->request;
    $response = $options->response;

    $user->pass('administrator');
    begonia_admin_reset_menu_state($menu);

    if ($request->isPost()) {
        $security->protect();
        $result = begonia_feature_config_save_request($request);
        if ($result['ok']) {
            \Widget\Notice::alloc()->set('功能设置已经保存', 'success');
            $response->redirect(begonia_admin_route_url('features'));
        }
        \Widget\Notice::alloc()->set($result['errors'], 'error');
        $values = $result['values'];
    } else {
        $values = begonia_feature_config_values();
    }

    $menu->title = '功能设置';
    $menu->addLink = null;

    $schema = begonia_feature_config_schema();
    $formAction = $security->getAdminUrl('extending.php?__begonia=features');

    require BEGONIA_DIR . '/admin/feature-settings.php';
    exit;
}

/**
 * 处理「数据统计」页面：权限校验、准备统计并渲染页面
 */
function begonia_admin_handle_statistics()
{
    $options = \Widget\Options::alloc();
    $user = \Widget\User::alloc();
    $menu = \Widget\Menu::alloc();
    $request = $options->request;

    $user->pass('administrator');
    begonia_admin_reset_menu_state($menu);

    $menu->title = '数据统计';
    $menu->addLink = null;

    $panelKeys = ['overview', 'visits', 'publishing', 'comments'];
    $activePanel = $request->get('panel');
    $activePanel = is_scalar($activePanel) ? (string)$activePanel : 'overview';
    if (!in_array($activePanel, $panelKeys, true)) {
        $activePanel = 'overview';
    }

    $ranges = begonia_query_statistics_ranges();
    $visitRange = begonia_query_statistics_normalize_range($request->get('visit_range', 7));
    $publishRange = begonia_query_statistics_normalize_range($request->get('publish_range', 7));
    $commentRange = begonia_query_statistics_normalize_range($request->get('comment_range', 7));
    $publishedPage = begonia_query_statistics_normalize_page($request->get('published_page', 1));
    $pendingPage = begonia_query_statistics_normalize_page($request->get('pending_page', 1));
    $commentPage = begonia_query_statistics_normalize_page($request->get('comment_page', 1));

    $overview = begonia_query_statistics_overview();
    $visits = begonia_query_statistics_visits($visitRange);
    $publishing = begonia_query_statistics_publishing($publishRange, $publishedPage, $pendingPage);
    $comments = begonia_query_statistics_comments($commentRange, $commentPage);

    $statisticsBaseUrl = begonia_admin_route_url('statistics');

    require BEGONIA_DIR . '/admin/statistics.php';
    exit;
}
