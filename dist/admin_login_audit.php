<?php
/**
 * 法寶實業有限公司 (FAPO Enterprise) — 後台登入稽核紀錄 (IP / 裝置 / 時間) 與防暴力鎖定模組
 * 資料落地於 httpdocs/data/admin_login_logs.json（保留最新 300 筆）
 */

if (!function_exists('fapo_get_client_ip')) {
    function fapo_get_client_ip() {
        $candidates = array(
            $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
            $_SERVER['HTTP_X_REAL_IP'] ?? '',
            $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
            $_SERVER['REMOTE_ADDR'] ?? ''
        );
        foreach ($candidates as $raw) {
            if ($raw === '') continue;
            $parts = explode(',', $raw);
            $ip = trim($parts[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
        }
        return 'unknown';
    }
}

if (!function_exists('fapo_parse_ua_short')) {
    function fapo_parse_ua_short($ua) {
        $u = (string)$ua;
        $os = '未知裝置';
        if (stripos($u, 'iPhone') !== false) $os = 'iPhone';
        elseif (stripos($u, 'iPad') !== false) $os = 'iPad';
        elseif (stripos($u, 'Android') !== false) $os = 'Android';
        elseif (stripos($u, 'Windows') !== false) $os = 'Windows';
        elseif (stripos($u, 'Macintosh') !== false || stripos($u, 'Mac OS') !== false) $os = 'macOS';
        elseif (stripos($u, 'Linux') !== false) $os = 'Linux';

        $br = '';
        if (stripos($u, 'Line/') !== false) $br = 'LINE 內建';
        elseif (stripos($u, 'Edg/') !== false) $br = 'Edge';
        elseif (stripos($u, 'Chrome/') !== false || stripos($u, 'CriOS/') !== false) $br = 'Chrome';
        elseif (stripos($u, 'Safari/') !== false) $br = 'Safari';
        elseif (stripos($u, 'Firefox/') !== false) $br = 'Firefox';
        elseif (stripos($u, 'Python') !== false || stripos($u, 'curl') !== false) $br = 'API/腳本';

        return trim($os . ($br ? ' · ' . $br : ''));
    }
}

if (!function_exists('fapo_login_log_file')) {
    function fapo_login_log_file($data_dir = '') {
        $dir = $data_dir !== '' ? rtrim($data_dir, '/\\') : (__DIR__ . '/data');
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        return $dir . '/admin_login_logs.json';
    }
}

if (!function_exists('fapo_is_ip_login_locked')) {
    // 同一 IP 於 10 分鐘內連續失敗 >= 5 次，鎖定 15 分鐘（回傳剩餘分鐘數，0 表示未鎖定）
    function fapo_is_ip_login_locked($data_dir = '', $ip = '') {
        if ($ip === '') $ip = fapo_get_client_ip();
        $file = fapo_login_log_file($data_dir);
        if (!file_exists($file)) return 0;
        $logs = json_decode(@file_get_contents($file), true);
        if (!is_array($logs)) return 0;

        $now = time();
        $fails = 0;
        $latest_fail_ts = 0;
        foreach ($logs as $row) {
            if (($row['ip'] ?? '') !== $ip) continue;
            $ts = intval($row['ts'] ?? 0);
            if (($now - $ts) > 900) break; // older than 15 min
            if (!empty($row['success'])) break; // reset consecutive failures on last success
            if (($now - $ts) <= 600) {
                $fails++;
                if ($ts > $latest_fail_ts) $latest_fail_ts = $ts;
            }
        }
        if ($fails >= 5 && $latest_fail_ts > 0 && ($now - $latest_fail_ts) < 900) {
            return max(1, intval(ceil((900 - ($now - $latest_fail_ts)) / 60)));
        }
        return 0;
    }
}

if (!function_exists('fapo_record_login_attempt')) {
    function fapo_record_login_attempt($data_dir, $portal, $success, $note = '') {
        date_default_timezone_set('Asia/Taipei');
        $file = fapo_login_log_file($data_dir);
        $logs = file_exists($file) ? (json_decode(@file_get_contents($file), true) ?: array()) : array();
        if (!is_array($logs)) $logs = array();

        $ip = fapo_get_client_ip();
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $entry = array(
            'id' => 'LOG-' . date('YmdHis') . '-' . substr(md5($ip . microtime(true)), 0, 4),
            'time' => date('Y-m-d H:i:s'),
            'ts' => time(),
            'ip' => $ip,
            'portal' => (string)$portal,
            'success' => (bool)$success,
            'device' => fapo_parse_ua_short($ua),
            'ua' => mb_substr($ua, 0, 160, 'UTF-8'),
            'note' => (string)$note
        );
        array_unshift($logs, $entry);
        if (count($logs) > 300) $logs = array_slice($logs, 0, 300);

        $tmp = $file . '.tmp';
        @file_put_contents($tmp, json_encode($logs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        @rename($tmp, $file);
        return $entry;
    }
}

if (!function_exists('fapo_get_login_logs')) {
    function fapo_get_login_logs($data_dir = '', $limit = 200) {
        date_default_timezone_set('Asia/Taipei');
        $file = fapo_login_log_file($data_dir);
        $logs = file_exists($file) ? (json_decode(@file_get_contents($file), true) ?: array()) : array();
        if (!is_array($logs)) $logs = array();

        $today = date('Y-m-d');
        $ok_cnt = 0;
        $fail_cnt = 0;
        $today_ips = array();
        foreach ($logs as $row) {
            if (!empty($row['success'])) $ok_cnt++;
            else $fail_cnt++;
            if (strpos((string)($row['time'] ?? ''), $today) === 0 && !empty($row['ip'])) {
                $today_ips[$row['ip']] = true;
            }
        }
        return array(
            'logs' => array_slice($logs, 0, $limit),
            'stats' => array(
                'total' => count($logs),
                'success_count' => $ok_cnt,
                'fail_count' => $fail_cnt,
                'unique_ips_today' => count($today_ips)
            )
        );
    }
}
