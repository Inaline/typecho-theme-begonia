<?php
/**
 * 主题「关于」信息
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 主题「关于」信息
 *
 * @return array<string, string>
 */
function begonia_about_info()
{
    return [
        'name'        => 'Begonia',
        'description' => 'Begonia: a simple yet powerful CardUI theme for Typecho. 一款简洁美观的 Typecho 主题。',
        'version'     => defined('BEGONIA_VERSION') ? BEGONIA_VERSION : '',
        'author'      => 'Inaline Studio',
        'homepage'    => 'https://inaline.net',
        'github'      => 'https://github.com/Inaline/typecho-theme-begonia',
        'license'     => 'MIT License',
        'license_url' => 'https://github.com/Inaline/typecho-theme-begonia/blob/main/LICENSE',
    ];
}
