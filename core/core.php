<?php
/**
 * Begonia 核心入口
 *
 * 由 functions.php 引入；所有核心模块都在这里登记，避免 functions.php 膨胀。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

define('BEGONIA_VERSION', '0.1.0');
define('BEGONIA_DIR', dirname(__DIR__));
define('BEGONIA_CORE_DIR', __DIR__);

// 主题根目录 config.php：mode = debug / release
$begoniaRuntimeConfig = [];
$begoniaRuntimeConfigFile = BEGONIA_DIR . '/config.php';
if (is_file($begoniaRuntimeConfigFile)) {
    $loadedConfig = require $begoniaRuntimeConfigFile;
    if (is_array($loadedConfig)) {
        $begoniaRuntimeConfig = $loadedConfig;
    }
}
$begoniaMode = isset($begoniaRuntimeConfig['mode'])
    ? strtolower(trim((string)$begoniaRuntimeConfig['mode']))
    : 'release';
if ($begoniaMode !== 'debug' && $begoniaMode !== 'release') {
    $begoniaMode = 'release';
}
define('BEGONIA_MODE', $begoniaMode);
define('BEGONIA_DEBUG', $begoniaMode === 'debug');
if (BEGONIA_DEBUG) {
    error_reporting(E_ALL);
    @ini_set('display_errors', '1');
} else {
    @ini_set('display_errors', '0');
}
unset($begoniaRuntimeConfig, $begoniaRuntimeConfigFile, $loadedConfig, $begoniaMode);

require_once BEGONIA_CORE_DIR . '/helpers.php';
require_once BEGONIA_CORE_DIR . '/query/base.php';
require_once BEGONIA_CORE_DIR . '/query/normalize.php';
require_once BEGONIA_CORE_DIR . '/query/posts.php';
require_once BEGONIA_CORE_DIR . '/query/comments.php';
require_once BEGONIA_CORE_DIR . '/query/terms.php';
require_once BEGONIA_CORE_DIR . '/query/pagination.php';
require_once BEGONIA_CORE_DIR . '/query/stats.php';
require_once BEGONIA_CORE_DIR . '/placeholder.php';
require_once BEGONIA_CORE_DIR . '/theme-fields.php';
require_once BEGONIA_CORE_DIR . '/theme-config/about.php';
require_once BEGONIA_CORE_DIR . '/theme-config/menu.php';
require_once BEGONIA_CORE_DIR . '/theme-config/schema.php';
require_once BEGONIA_CORE_DIR . '/theme-config/store.php';
require_once BEGONIA_CORE_DIR . '/admin.php';
require_once BEGONIA_CORE_DIR . '/route.php';
require_once BEGONIA_CORE_DIR . '/error.php';
require_once BEGONIA_CORE_DIR . '/api/stats.php';
require_once BEGONIA_CORE_DIR . '/api/debug.php';

begonia_admin_boot();
begonia_error_boot();
begonia_route_boot();
