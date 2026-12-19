<?php
/**
 * Begonia 主题函数入口
 *
 * 只负责引入 core/core.php；核心逻辑统一写在 core/ 并在 core/core.php 中登记。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

require_once __DIR__ . '/core/core.php';
