<?php
/**
 * 主题设置存取（类型转换、配置覆写、表单读取与 theme:begonia 持久化）
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 把保存在主题选项中的值转换为配置数组需要的类型
 *
 * @param mixed $raw
 * @param array<string, mixed> $field
 * @return bool|int|string|array
 */
function begonia_theme_config_cast($raw, array $field)
{
    switch ($field['type']) {
        case 'lines':
            if (is_array($raw)) {
                $lines = $raw;
            } else {
                $lines = preg_split('/\r\n|\r|\n/', (string)$raw);
            }
            $lines = array_map('trim', $lines);
            $lines = array_filter($lines, function ($line) {
                return $line !== '';
            });
            return array_values($lines);
        case 'toggle':
            if (is_bool($raw)) {
                return $raw;
            }
            return in_array($raw, [1, '1', 'true', 'on', true], true);
        case 'number':
            $value = (int)$raw;
            $min = isset($field['min']) ? (int)$field['min'] : 0;
            if ($value < $min) {
                $value = $min;
            }
            if (isset($field['max'])) {
                $max = (int)$field['max'];
                if ($max >= $min && $value > $max) {
                    $value = $max;
                }
            }
            return $value;
        case 'priority':
            $raw = is_scalar($raw) ? str_replace(',', '.', trim((string)$raw)) : '';
            $value = (float)$raw;
            if (!is_finite($value) || $value < 0) {
                $value = 0.0;
            }
            if ($value > 1) {
                $value = 1.0;
            }
            return round($value, 1);
        case 'menu':
            return begonia_theme_menu_normalize($raw);
        case 'carousel':
            return begonia_theme_carousel_normalize($raw);
        case 'socials':
            return begonia_theme_socials_normalize($raw);
        case 'links':
            return begonia_theme_footer_links_normalize($raw);
        case 'datetime_local':
            return begonia_datetime_local_normalize($raw);
        case 'page_select':
            return max(0, (int)$raw);
        case 'role_labels':
            if (!is_array($raw)) {
                return [];
            }
            $labels = [];
            foreach ($raw as $role => $label) {
                if (!is_string($role)) {
                    continue;
                }
                $labels[$role] = is_scalar($label) ? trim((string)$label) : '';
            }
            return $labels;
        default:
            return is_array($raw) ? '' : trim((string)$raw);
    }
}

/**
 * 按点路径写入配置数组
 *
 * @param array $config
 * @param string $path
 * @param mixed $value
 * @return array
 */
function begonia_theme_config_set_path(array $config, $path, $value)
{
    $segments = explode('.', (string)$path);
    $target = &$config;
    $last = count($segments) - 1;

    foreach ($segments as $index => $segment) {
        if ($index === $last) {
            $target[$segment] = $value;
        } else {
            if (!isset($target[$segment]) || !is_array($target[$segment])) {
                $target[$segment] = [];
            }
            $target = &$target[$segment];
        }
    }
    unset($target);

    return $config;
}

/**
 * 用已保存的主题设置覆盖配置数组
 *
 * @param array $config
 * @return array
 */
function begonia_theme_config_overlay(array $config)
{
    $options = begonia_options();
    if (!$options) {
        return $config;
    }

    if (!function_exists('begonia_theme_config_fields')) {
        return $config;
    }

    foreach (begonia_theme_config_option_fields() as $key => $field) {
        if (!isset($options->$key)) {
            continue;
        }
        $value = begonia_theme_config_cast($options->$key, $field);
        $config = begonia_theme_config_set_path($config, $field['config'], $value);
    }

    return $config;
}

/**
 * 保存在 theme:begonia 中的全部字段（主题设置 + 功能设置）
 *
 * @return array<string, array<string, mixed>>
 */
function begonia_theme_config_option_fields()
{
    $fields = begonia_theme_config_fields();
    if (function_exists('begonia_feature_config_option_fields')) {
        $fields = array_merge($fields, begonia_feature_config_option_fields());
    }
    return $fields;
}

/**
 * 当前生效的设置值（用于后台表单回显）
 *
 * @return array<string, mixed>
 */
function begonia_theme_config_values()
{
    $values = [];
    foreach (begonia_theme_config_fields() as $key => $field) {
        $values[$key] = begonia_config($field['config']);
    }
    return $values;
}

/**
 * 从请求读取字段值并按类型规范化
 *
 * @param \Widget\Request|\Typecho\Request $request
 * @return array<string, mixed>
 */
function begonia_theme_config_read_request($request)
{
    $values = [];
    foreach (begonia_theme_config_fields() as $key => $field) {
        $default = $field['type'] === 'toggle' ? '0' : '';
        $raw = $request->get($key, $default);
        if ($field['type'] === 'lines' && is_array($raw)) {
            $raw = implode("\n", $raw);
        } elseif (is_array($raw)) {
            $raw = '';
        }
        $values[$key] = begonia_theme_config_cast($raw, $field);
    }
    return $values;
}

/**
 * 保存主题设置到 `theme:begonia` 选项
 *
 * @param array<string, mixed> $values
 */
function begonia_theme_config_save(array $values)
{
    $db = \Typecho\Db::get();
    $row = $db->fetchRow(
        $db->select('value')
            ->from('table.options')
            ->where('name = ?', 'theme:begonia')
            ->where('user = ?', 0)
            ->limit(1)
    );

    $stored = [];
    if (!empty($row['value'])) {
        $decoded = json_decode($row['value'], true);
        if (is_array($decoded)) {
            $stored = $decoded;
        }
    }

    $fields = begonia_theme_config_option_fields();
    // 清理已从 schema 移除的旧字段
    $stored = array_intersect_key($stored, $fields);

    foreach ($fields as $key => $field) {
        if (!array_key_exists($key, $values)) {
            continue;
        }
        $stored[$key] = begonia_theme_config_cast($values[$key], $field);
    }

    $json = json_encode($stored, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($row) {
        $db->query(
            $db->update('table.options')
                ->rows(['value' => $json])
                ->where('name = ?', 'theme:begonia')
                ->where('user = ?', 0)
        );
    } else {
        $db->query(
            $db->insert('table.options')->rows([
                'name'  => 'theme:begonia',
                'user'  => 0,
                'value' => $json,
            ])
        );
    }
}
