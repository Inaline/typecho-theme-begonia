<?php
/**
 * 评论设备信息与 IP 属地
 *
 * 新评论的 comments.agent 存紧凑 JSON：
 *   {"u":"原始 UA","o":"操作系统","b":"浏览器","r":{"c":"国家","p":"省","l":"市","a":"区","i":"运营商"},"rf":失败时间戳}
 * 历史评论的 agent 是纯 UA 字符串，解码时按旧格式解析操作系统 / 浏览器。
 *
 * - 属地只存规整字段，存不下时优先截断 / 省略原始 UA（511 字符上限，按字符计）。
 * - 属地查询按 IP 复用最近评论里的结果；查询失败时记录 rf 做短时冷却。
 * - 前台只返回粗粒度属地（国内省级、国外国家级）；后台评论列表展示完整属地。
 * - 配置（功能设置 → 评论）：comments.show_device / record_location / show_location / ip_api。
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

/**
 * 评论 agent 字段允许的最大字符数（Typecho 1.3 comments.agent varchar(511)）
 */
function begonia_comment_agent_max_length()
{
    return 511;
}

/**
 * 属地查询失败后的冷却秒数（同一 IP 期间不再重复请求接口）
 */
function begonia_comment_location_cooldown()
{
    return 3600;
}

/**
 * 是否在前台显示设备信息（操作系统 / 浏览器）
 */
function begonia_comment_show_device()
{
    return (bool)begonia_config('comments.show_device', true);
}

/**
 * 是否记录评论 IP 属地（关闭后不查询接口、不保存属地）
 */
function begonia_comment_record_location()
{
    return (bool)begonia_config('comments.record_location', true);
}

/**
 * 是否在前台显示 IP 属地（独立于是否记录）
 */
function begonia_comment_show_location()
{
    return (bool)begonia_config('comments.show_location', true);
}

/**
 * 属地查询服务预设（只支持这两个内置服务；首选失败时自动尝试另一个）
 *
 * @return array<string, array{label: string, url: string}>
 */
function begonia_comment_ip_api_presets()
{
    return [
        'ip258' => [
            'label' => '默认服务（ip258）',
            'url'   => 'https://ip258.cn/api/ip_api.php',
        ],
        'ip9' => [
            'label' => '备用服务（ip9）',
            'url'   => 'https://ip9.com.cn/get',
        ],
    ];
}

/**
 * 当前选用的属地查询服务键（无效值回退 ip258）
 */
function begonia_comment_ip_api()
{
    $value = begonia_config('comments.ip_api', 'ip258');
    $value = is_string($value) ? trim($value) : 'ip258';
    $presets = begonia_comment_ip_api_presets();
    return isset($presets[$value]) ? $value : 'ip258';
}

/**
 * 清理短文本：去控制字符、去首尾空白、按字符数截断
 */
function begonia_comment_clean_text($value, $maxLength = 80)
{
    if (!is_string($value)) {
        return '';
    }
    $value = preg_replace('/[\x00-\x1F\x7F]+/u', '', $value);
    if (!is_string($value)) {
        return '';
    }
    $value = trim($value);
    if ($maxLength > 0 && mb_strlen($value, 'UTF-8') > $maxLength) {
        $value = mb_substr($value, 0, $maxLength, 'UTF-8');
    }
    return $value;
}

/**
 * 从 UA 中解析操作系统与浏览器（结果为展示用短名，如 Windows / Chrome 131）
 *
 * @param string $ua
 * @return array{os: string, browser: string}
 */
function begonia_comment_parse_user_agent($ua)
{
    $ua = (string)$ua;
    if (strlen($ua) > 1024) {
        $ua = substr($ua, 0, 1024);
    }
    $result = ['os' => '', 'browser' => ''];
    if (trim($ua) === '') {
        return $result;
    }

    // 操作系统
    if (preg_match('/OpenHarmony|HarmonyOS/i', $ua)) {
        $result['os'] = 'HarmonyOS';
    } elseif (preg_match('/Windows Phone/i', $ua)) {
        $result['os'] = 'Windows Phone';
    } elseif (preg_match('/Windows NT|Windows/i', $ua)) {
        $result['os'] = 'Windows';
    } elseif (preg_match('/(iPhone|iPad|iPod)/i', $ua)) {
        $result['os'] = 'iOS';
        if (preg_match('/OS (\d+)[._\d]*/i', $ua, $m)) {
            $result['os'] .= ' ' . $m[1];
        }
    } elseif (preg_match('/Android(?:\s|\/)?([\d.]+)?/i', $ua, $m)) {
        $result['os'] = 'Android';
        if (!empty($m[1])) {
            $major = explode('.', $m[1])[0];
            if ($major !== '') {
                $result['os'] .= ' ' . $major;
            }
        }
    } elseif (preg_match('/CrOS/i', $ua)) {
        $result['os'] = 'ChromeOS';
    } elseif (preg_match('/Mac OS X|Macintosh/i', $ua)) {
        $result['os'] = 'macOS';
    } elseif (preg_match('/Linux/i', $ua)) {
        $result['os'] = 'Linux';
    }

    // 浏览器（顺序即优先级：套壳 / 衍生浏览器要在 Chrome、Safari 之前判断）
    $name = '';
    $version = '';
    if (preg_match('/Edg(?:e|A|iOS)?\/([\d.]+)/i', $ua, $m)) {
        $name = 'Edge';
        $version = $m[1];
    } elseif (preg_match('/(?:OPR|Opera)\/([\d.]+)/i', $ua, $m)) {
        $name = 'Opera';
        $version = $m[1];
    } elseif (preg_match('/MicroMessenger\/([\d.]+)/i', $ua, $m)) {
        $name = 'WeChat';
        $version = $m[1];
    } elseif (preg_match('/(?:MQQBrowser|QQBrowser)\/([\d.]+)/i', $ua, $m)) {
        $name = 'QQ Browser';
        $version = $m[1];
    } elseif (preg_match('/UCBrowser\/([\d.]+)/i', $ua, $m)) {
        $name = 'UC Browser';
        $version = $m[1];
    } elseif (preg_match('/SamsungBrowser\/([\d.]+)/i', $ua, $m)) {
        $name = 'Samsung Internet';
        $version = $m[1];
    } elseif (preg_match('/(?:Firefox|FxiOS)\/([\d.]+)/i', $ua, $m)) {
        $name = 'Firefox';
        $version = $m[1];
    } elseif (preg_match('/(?:Chrome|CriOS|Chromium)\/([\d.]+)/i', $ua, $m)) {
        $name = 'Chrome';
        $version = $m[1];
    } elseif (preg_match('/Version\/([\d.]+).*Safari\//i', $ua, $m)) {
        $name = 'Safari';
        $version = $m[1];
    } elseif (preg_match('/MSIE ([\d.]+)|Trident\/.*rv:([\d.]+)/i', $ua, $m)) {
        $name = 'Internet Explorer';
        $version = !empty($m[1]) ? $m[1] : (isset($m[2]) ? $m[2] : '');
    } elseif (preg_match('/Safari\//i', $ua)) {
        $name = 'Safari';
    }

    if ($name !== '') {
        $major = $version !== '' ? explode('.', $version)[0] : '';
        $result['browser'] = $major !== '' ? $name . ' ' . $major : $name;
    }

    $result['os'] = begonia_comment_clean_text($result['os'], 40);
    $result['browser'] = begonia_comment_clean_text($result['browser'], 40);
    return $result;
}

/**
 * 按名称返回操作系统图标 class（与 Hugo 版 comment.js 一致）
 */
function begonia_comment_os_icon($os)
{
    $name = strtolower((string)$os);
    if (strpos($name, 'windows') !== false) {
        return 'fa-brands fa-windows';
    }
    if (strpos($name, 'android') !== false) {
        return 'fa-brands fa-android';
    }
    if (strpos($name, 'ios') !== false || strpos($name, 'mac') !== false || strpos($name, 'apple') !== false) {
        return 'fa-brands fa-apple';
    }
    if (strpos($name, 'linux') !== false) {
        return 'fa-brands fa-linux';
    }
    return 'fa-solid fa-desktop';
}

/**
 * 按名称返回浏览器图标 class（与 Hugo 版 comment.js 一致）
 */
function begonia_comment_browser_icon($browser)
{
    $name = strtolower((string)$browser);
    if (strpos($name, 'edge') !== false) {
        return 'fa-brands fa-edge';
    }
    if (strpos($name, 'firefox') !== false) {
        return 'fa-brands fa-firefox-browser';
    }
    if (strpos($name, 'safari') !== false) {
        return 'fa-brands fa-safari';
    }
    if (strpos($name, 'chrome') !== false || strpos($name, 'chromium') !== false) {
        return 'fa-brands fa-chrome';
    }
    return 'fa-solid fa-globe';
}

/**
 * 归一化属地字段（支持短键 c/p/l/a/i 与接口长键），空值丢弃
 *
 * @param mixed $region
 * @return array<string, string>
 */
function begonia_comment_region_normalize($region)
{
    if (!is_array($region)) {
        return [];
    }
    $map = [
        'c'       => 'c',
        'p'       => 'p',
        'l'       => 'l',
        'a'       => 'a',
        'i'       => 'i',
        'country' => 'c',
        'prov'    => 'p',
        'city'    => 'l',
        'area'    => 'a',
        'isp'     => 'i',
    ];
    $out = [];
    foreach ($map as $from => $to) {
        if (!array_key_exists($from, $region) || isset($out[$to])) {
            continue;
        }
        $value = $region[$from];
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            continue;
        }
        $value = begonia_comment_clean_text((string)$value, 60);
        if ($value !== '') {
            $out[$to] = $value;
        }
    }
    return $out;
}

/**
 * 属地粗粒度文案：国内到省份，国外到国家
 */
function begonia_comment_region_short(array $region)
{
    $country = isset($region['c']) ? (string)$region['c'] : '';
    $prov = isset($region['p']) ? (string)$region['p'] : '';
    $city = isset($region['l']) ? (string)$region['l'] : '';

    if ($country !== '') {
        if (preg_match('/^(?:中国|China)\s*(香港|澳门|台湾)$/iu', $country, $m)) {
            return $m[1];
        }
        if (preg_match('/中国|China|^CN$/iu', $country)) {
            $short = $prov !== '' ? $prov : $country;
            return begonia_comment_clean_text($short, 30);
        }
        return begonia_comment_clean_text($country, 30);
    }
    $short = $prov !== '' ? $prov : $city;
    return begonia_comment_clean_text($short, 30);
}

/**
 * 属地完整文案（后台展示）：国家、省、市、区、运营商非空字段
 */
function begonia_comment_region_full(array $region)
{
    $parts = [];
    foreach (['c', 'p', 'l', 'a', 'i'] as $key) {
        if (isset($region[$key]) && $region[$key] !== '') {
            $parts[] = (string)$region[$key];
        }
    }
    return begonia_comment_clean_text(implode(' · ', $parts), 160);
}

/**
 * 设备完整文案（后台展示）：操作系统 · 浏览器
 */
function begonia_comment_device_full($os, $browser)
{
    $parts = [];
    $os = begonia_comment_clean_text(is_string($os) ? $os : '', 40);
    $browser = begonia_comment_clean_text(is_string($browser) ? $browser : '', 40);
    if ($os !== '') {
        $parts[] = $os;
    }
    if ($browser !== '') {
        $parts[] = $browser;
    }
    return implode(' · ', $parts);
}

/**
 * 编码 agent JSON（按 511 字符预算，超长时优先截断 / 省略原始 UA）
 *
 * @param array{ua?: string, os?: string, browser?: string, region?: array, failed_at?: int} $data
 * @return string
 */
function begonia_comment_agent_encode(array $data)
{
    $max = begonia_comment_agent_max_length();
    $encode = function (array $value) {
        return json_encode(
            $value,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
        );
    };

    $os = begonia_comment_clean_text(isset($data['os']) ? (string)$data['os'] : '', 40);
    $browser = begonia_comment_clean_text(isset($data['browser']) ? (string)$data['browser'] : '', 40);
    $region = begonia_comment_region_normalize(isset($data['region']) ? $data['region'] : []);
    $failedAt = isset($data['failed_at']) ? max(0, (int)$data['failed_at']) : 0;
    $ua = isset($data['ua']) ? (string)$data['ua'] : '';
    $ua = preg_replace('/[\x00-\x1F\x7F]+/u', '', $ua);
    $ua = is_string($ua) ? trim($ua) : '';
    if (strlen($ua) > 1024) {
        $ua = substr($ua, 0, 1024);
    }

    $payload = [];
    if ($os !== '') {
        $payload['o'] = $os;
    }
    if ($browser !== '') {
        $payload['b'] = $browser;
    }
    if (!empty($region)) {
        $payload['r'] = $region;
    } elseif ($failedAt > 0) {
        $payload['rf'] = $failedAt;
    }

    $baseJson = $encode($payload);
    if (!is_string($baseJson)) {
        return '';
    }
    if (mb_strlen($baseJson, 'UTF-8') > $max) {
        // 极端情况（字段异常长）：只保留原始 UA，保证仍是合法 JSON
        $payload = [];
        $baseJson = $encode($payload);
    }
    if (empty($payload) && $ua === '') {
        return '';
    }

    if ($ua === '') {
        return $baseJson;
    }

    $withEmpty = $payload;
    $withEmpty['u'] = '';
    $emptyJson = $encode($withEmpty);
    if (!is_string($emptyJson)) {
        return $baseJson;
    }
    $available = $max - mb_strlen($emptyJson, 'UTF-8');
    if ($available <= 0) {
        return $baseJson;
    }

    $candidate = $ua;
    if (mb_strlen($candidate, 'UTF-8') > $available) {
        $candidate = mb_substr($candidate, 0, $available, 'UTF-8');
    }
    while ($candidate !== '') {
        $ordered = ['u' => $candidate] + $payload;
        $json = $encode($ordered);
        if (is_string($json) && mb_strlen($json, 'UTF-8') <= $max) {
            return $json;
        }
        $candidate = mb_substr($candidate, 0, mb_strlen($candidate, 'UTF-8') - 1, 'UTF-8');
    }

    return $baseJson;
}

/**
 * 解码 agent（新格式 JSON 或历史纯 UA）
 *
 * @param mixed $agent
 * @return array{ua: string, os: string, browser: string, region: array, failed_at: int}
 */
function begonia_comment_agent_decode($agent)
{
    $agent = is_string($agent) ? $agent : '';
    $result = [
        'ua'        => '',
        'os'        => '',
        'browser'   => '',
        'region'    => [],
        'failed_at' => 0,
    ];
    if ($agent === '') {
        return $result;
    }

    $trimmed = ltrim($agent);
    if ($trimmed !== '' && $trimmed[0] === '{') {
        $data = json_decode($agent, true);
        if (
            is_array($data)
            && (
                array_key_exists('u', $data)
                || array_key_exists('o', $data)
                || array_key_exists('b', $data)
                || array_key_exists('r', $data)
                || array_key_exists('rf', $data)
            )
        ) {
            $result['ua'] = isset($data['u']) && is_string($data['u']) ? $data['u'] : '';
            $result['os'] = isset($data['o']) && is_string($data['o'])
                ? begonia_comment_clean_text($data['o'], 40)
                : '';
            $result['browser'] = isset($data['b']) && is_string($data['b'])
                ? begonia_comment_clean_text($data['b'], 40)
                : '';
            $result['region'] = isset($data['r']) && is_array($data['r'])
                ? begonia_comment_region_normalize($data['r'])
                : [];
            $result['failed_at'] = isset($data['rf']) && is_numeric($data['rf'])
                ? max(0, (int)$data['rf'])
                : 0;
            if (($result['os'] === '' || $result['browser'] === '') && $result['ua'] !== '') {
                $parsed = begonia_comment_parse_user_agent($result['ua']);
                if ($result['os'] === '') {
                    $result['os'] = $parsed['os'];
                }
                if ($result['browser'] === '') {
                    $result['browser'] = $parsed['browser'];
                }
            }
            return $result;
        }
    }

    // 历史评论：agent 是原始 UA
    $result['ua'] = $agent;
    $parsed = begonia_comment_parse_user_agent($agent);
    $result['os'] = $parsed['os'];
    $result['browser'] = $parsed['browser'];
    return $result;
}

/**
 * 是否为可查询属地的公网 IP（内网 / 回环 / 保留地址直接跳过）
 */
function begonia_comment_is_public_ip($ip)
{
    $ip = trim((string)$ip);
    if ($ip === '' || $ip === 'unknown') {
        return false;
    }
    if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
        return false;
    }
    return filter_var(
        $ip,
        FILTER_VALIDATE_IP,
        FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
    ) !== false;
}

/**
 * 以短超时请求 JSON 接口（固定 Mozilla/5.0 UA，限制响应体大小）
 *
 * @return array|null
 */
function begonia_comment_http_get_json($url, $maxBytes = 32768, $timeoutMs = 2500)
{
    if (!function_exists('curl_init')) {
        return null;
    }
    $body = '';
    $ch = curl_init($url);
    if ($ch === false) {
        return null;
    }
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => false,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT_MS => min(1500, $timeoutMs),
        CURLOPT_TIMEOUT_MS => $timeoutMs,
        CURLOPT_USERAGENT => 'Mozilla/5.0',
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body, $maxBytes) {
            if (strlen($body) + strlen($chunk) > $maxBytes) {
                return 0;
            }
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    $ok = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if ($ok === false || $status !== 200 || $body === '') {
        return null;
    }
    $decoded = json_decode($body, true);
    return is_array($decoded) ? $decoded : null;
}

/**
 * 调用单个内置服务查询属地，返回规整后的字段（失败返回空数组）
 *
 * @return array<string, string>
 */
function begonia_comment_location_fetch_provider($provider, $ip)
{
    $presets = begonia_comment_ip_api_presets();
    if (!isset($presets[$provider])) {
        return [];
    }
    $base = (string)$presets[$provider]['url'];
    $url = $base . (strpos($base, '?') === false ? '?' : '&') . 'ip=' . rawurlencode((string)$ip);
    $data = begonia_comment_http_get_json($url);
    if (!is_array($data)) {
        return [];
    }

    if ($provider === 'ip258') {
        if (!isset($data['code']) || (int)$data['code'] !== 200 || !isset($data['data']) || !is_array($data['data'])) {
            return [];
        }
        $payload = $data['data'];
    } elseif ($provider === 'ip9') {
        if (!isset($data['ret']) || (int)$data['ret'] !== 200 || !isset($data['data']) || !is_array($data['data'])) {
            return [];
        }
        $payload = $data['data'];
    } else {
        return [];
    }

    return begonia_comment_region_normalize([
        'country' => isset($payload['country']) ? $payload['country'] : '',
        'prov'    => isset($payload['prov']) ? $payload['prov'] : '',
        'city'    => isset($payload['city']) ? $payload['city'] : '',
        'area'    => isset($payload['area']) ? $payload['area'] : '',
        'isp'     => isset($payload['isp']) ? $payload['isp'] : '',
    ]);
}

/**
 * 查询 IP 属地：优先当前选用的服务，失败时自动尝试另一个
 *
 * @return array<string, string>
 */
function begonia_comment_location_fetch($ip)
{
    $preferred = begonia_comment_ip_api();
    $order = [$preferred];
    foreach (array_keys(begonia_comment_ip_api_presets()) as $key) {
        if ($key !== $preferred) {
            $order[] = $key;
        }
    }
    foreach ($order as $provider) {
        $region = begonia_comment_location_fetch_provider($provider, $ip);
        if (!empty($region)) {
            return $region;
        }
    }
    return [];
}

/**
 * 同 IP 历史评论缓存：复用已保存的属地；失败记录在冷却期内跳过查询
 *
 * @return array{region: array, failed_at: int}
 */
function begonia_comment_location_cache($ip)
{
    static $memo = [];
    $ip = (string)$ip;
    if (isset($memo[$ip])) {
        return $memo[$ip];
    }
    $result = ['region' => [], 'failed_at' => 0];
    try {
        $db = begonia_db();
        $rows = $db->fetchAll($db->select('agent')->from('table.comments')
            ->where('ip = ?', $ip)
            ->where('agent LIKE ?', '{%')
            ->order('coid', \Typecho\Db::SORT_DESC)
            ->limit(10));
        foreach ($rows as $row) {
            $decoded = begonia_comment_agent_decode(isset($row['agent']) ? $row['agent'] : '');
            if (!empty($decoded['region'])) {
                $result['region'] = $decoded['region'];
                break;
            }
            if ($result['failed_at'] <= 0 && $decoded['failed_at'] > 0) {
                $result['failed_at'] = (int)$decoded['failed_at'];
            }
        }
    } catch (\Throwable $e) {
        // 查询失败视为无缓存
    }
    $memo[$ip] = $result;
    return $result;
}

/**
 * 为新评论生成 agent JSON（解析 UA；按配置决定是否查询并保存属地）
 */
function begonia_comment_build_agent($ua, $ip)
{
    $ua = is_string($ua) ? $ua : '';
    $parsed = begonia_comment_parse_user_agent($ua);
    $region = [];
    $failedAt = 0;

    if (begonia_comment_record_location()) {
        $ip = trim((string)$ip);
        if (begonia_comment_is_public_ip($ip)) {
            $cache = begonia_comment_location_cache($ip);
            if (!empty($cache['region'])) {
                $region = $cache['region'];
            } elseif (
                $cache['failed_at'] > 0
                && (time() - $cache['failed_at']) < begonia_comment_location_cooldown()
            ) {
                $failedAt = (int)$cache['failed_at'];
            } else {
                $region = begonia_comment_location_fetch($ip);
                if (empty($region)) {
                    $failedAt = time();
                }
            }
        }
    }

    return begonia_comment_agent_encode([
        'ua'        => $ua,
        'os'        => $parsed['os'],
        'browser'   => $parsed['browser'],
        'region'    => $region,
        'failed_at' => $failedAt,
    ]);
}

/**
 * 单条评论给前台的设备 / 属地字段（受显示开关控制；关闭或缺失时为空字符串）
 *
 * @return array{addr: string, os: string, browser: string}
 */
function begonia_comment_meta_for_agent($agent)
{
    $decoded = begonia_comment_agent_decode($agent);
    $addr = '';
    $os = '';
    $browser = '';
    if (begonia_comment_show_device()) {
        $os = $decoded['os'];
        $browser = $decoded['browser'];
    }
    if (begonia_comment_show_location() && !empty($decoded['region'])) {
        $addr = begonia_comment_region_short($decoded['region']);
    }
    return [
        'addr'    => $addr,
        'os'      => $os,
        'browser' => $browser,
    ];
}

/**
 * 单条评论数据行给前台的设备 / 属地字段
 *
 * @return array{addr: string, os: string, browser: string}
 */
function begonia_comment_meta_for_row(array $row)
{
    return begonia_comment_meta_for_agent(isset($row['agent']) ? $row['agent'] : '');
}

/**
 * 后台评论列表输出缓冲：在 IP 下方展示完整属地（不改 Typecho 核心模板）
 *
 * 同时注入 coid → 完整属地映射与后台脚本，保证后台内联编辑评论后重新渲染
 * .comment-meta 时属地行仍能恢复显示。
 */
function begonia_comment_meta_admin_comments_buffer($html)
{
    if (!is_string($html) || $html === '') {
        return $html;
    }
    $original = $html;
    try {
        if (!preg_match_all('/<tr\b[^>]*\bid="comment-(\d+)"/i', $html, $matches)) {
            return $html;
        }
        $coids = [];
        foreach ($matches[1] as $rawCoid) {
            $coid = (int)$rawCoid;
            if ($coid > 0) {
                $coids[$coid] = $coid;
            }
        }
        if (!$coids) {
            return $html;
        }

        $db = begonia_db();
        $rows = $db->fetchAll($db->select('coid', 'agent')->from('table.comments')
            ->where('coid IN ?', array_values($coids)));

        $map = [];
        foreach ($rows as $row) {
            $coid = (int)$row['coid'];
            $decoded = begonia_comment_agent_decode(isset($row['agent']) ? $row['agent'] : '');
            $location = !empty($decoded['region']) ? begonia_comment_region_full($decoded['region']) : '';
            $device = begonia_comment_device_full($decoded['os'], $decoded['browser']);
            if ($location !== '' || $device !== '') {
                $map[$coid] = [
                    'location' => $location,
                    'device'   => $device,
                ];
            }
        }
        if (!$map) {
            return $html;
        }

        $html = preg_replace_callback(
            '/<tr\b[^>]*\bid="comment-(\d+)"[^>]*>[\s\S]*?<\/tr>/i',
            function ($m) use ($map) {
                $coid = (int)$m[1];
                if (!isset($map[$coid])) {
                    return $m[0];
                }
                $entry = $map[$coid];
                $lines = '';
                if (!empty($entry['location'])) {
                    $lines .= '<br /><span class="begonia-comment-location">'
                        . htmlspecialchars('属地：' . $entry['location'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                        . '</span>';
                }
                if (!empty($entry['device'])) {
                    $lines .= '<br /><span class="begonia-comment-device">'
                        . htmlspecialchars('设备：' . $entry['device'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                        . '</span>';
                }
                return preg_replace_callback(
                    '/(<div class="comment-meta">[\s\S]*?)(<\/div>)/',
                    function ($mm) use ($lines) {
                        return $mm[1] . $lines . $mm[2];
                    },
                    $m[0],
                    1
                );
            },
            $html
        );
        if (!is_string($html)) {
            return $original;
        }

        $mapJson = json_encode(
            $map,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
            | JSON_INVALID_UTF8_SUBSTITUTE
        );
        $scriptUrl = function_exists('begonia_admin_asset_url')
            ? begonia_admin_asset_url('comment-meta.js')
            : begonia_theme_url('admin/comment-meta.js');
        $script = '<script>window.begoniaCommentLocations = ' . $mapJson . ';</script>'
            . '<script src="' . htmlspecialchars($scriptUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"></script>';

        $pos = stripos($html, '</body>');
        if ($pos !== false) {
            $html = substr($html, 0, $pos) . $script . substr($html, $pos);
        } else {
            $html .= $script;
        }
    } catch (\Throwable $e) {
        // 后台展示失败不影响评论列表本身
        return $original;
    }
    return $html;
}

/**
 * 注册后台评论列表输出缓冲（由 core/core.php 调用）
 */
function begonia_comment_meta_boot()
{
    static $booted = false;
    if ($booted) {
        return;
    }
    $booted = true;

    if (
        defined('__TYPECHO_ADMIN__')
        && function_exists('begonia_admin_is_page')
        && begonia_admin_is_page('manage-comments.php')
    ) {
        ob_start('begonia_comment_meta_admin_comments_buffer');
    }
}
