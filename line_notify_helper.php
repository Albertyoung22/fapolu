<?php
/**
 * 法寶實業 (FAPO Enterprise) — LINE 固定管理員白名單推播 ＋ 爆額度自動 Email 備援核心
 *
 * 1. 徹底取代全員 broadcast，全面改採 push / multicast 只推給白名單內啟用中的管理員（大幅節省免費額度）。
 * 2. 支援依事件分類開關（詢價單 / AI 轉真人 / LINE 客服留電 / 揚州諮詢 / ERP 低庫存）。
 * 3. 當 LINE API 回傳 HTTP 429（本月免費額度已滿）或推播失敗時，自動即時轉發 Email 給指定管理員，確保不漏單。
 * 4. 支援即時查詢 LINE 官方 API 當月已用額度與上限（/quota & /quota/consumption）。
 */

function fapo_line_data_dir() {
    $d = __DIR__ . '/data';
    if (!is_dir($d)) @mkdir($d, 0755, true);
    return $d;
}

function fapo_load_line_token_cfg() {
    // 目前暫停 @602jdoua 發訊，全面改由 @884klius (line_ai_config.json) 僅對白名單管理員 1 對 1 單點推播（嚴禁群發）
    $paths = array(__DIR__ . '/line_ai_config.json', fapo_line_data_dir() . '/line_ai_config.json');
    foreach ($paths as $p) {
        if (file_exists($p)) {
            $cfg = json_decode(@file_get_contents($p), true);
            if (is_array($cfg) && !empty($cfg['channel_access_token'])) {
                if (empty($cfg['account_line_id'])) $cfg['account_line_id'] = '@884klius';
                return $cfg;
            }
        }
    }
    return array();
}

function fapo_get_default_fallback_email() {
    $cfg_file = fapo_line_data_dir() . '/admin_config.json';
    if (file_exists($cfg_file)) {
        $ac = json_decode(@file_get_contents($cfg_file), true);
        if (is_array($ac) && !empty($ac['notify_email'])) {
            return trim($ac['notify_email']);
        }
    }
    return 'youngtunchou@gmail.com';
}

function fapo_get_line_notify_settings() {
    $file = fapo_line_data_dir() . '/line_notify_settings.json';
    $data = file_exists($file) ? json_decode(@file_get_contents($file), true) : null;
    if (!is_array($data)) {
        $lcfg = fapo_load_line_token_cfg();
        $seed_ids = array();
        if (!empty($lcfg['admin_user_ids']) && is_array($lcfg['admin_user_ids'])) {
            $seed_ids = $lcfg['admin_user_ids'];
        } elseif (!empty($lcfg['user_id'])) {
            $seed_ids = array($lcfg['user_id']);
        } else {
            $seed_ids = array('U61e3e6e073b76a54d63b7dcb30744c63');
        }
        $admins = array();
        foreach ($seed_ids as $idx => $uid) {
            $uid = trim((string)$uid);
            if ($uid === '') continue;
            $admins[] = array(
                'user_id' => $uid,
                'name' => $idx === 0 ? '主要管理員' : ('管理員 #' . ($idx + 1)),
                'enabled' => true
            );
        }
        $data = array(
            'mode' => 'whitelist_only',
            'admins' => $admins,
            'categories' => array(
                'rfq' => true,
                'ai_lead' => true,
                'line_lead' => true,
                'yangtech' => true,
                'erp_low_stock' => false
            ),
            'fallback_email_enabled' => true,
            'fallback_emails' => fapo_get_default_fallback_email(),
            'last_status' => '',
            'last_429_at' => '',
            'updated_at' => date('Y-m-d H:i:s')
        );
        @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
    if (!isset($data['admins']) || !is_array($data['admins'])) $data['admins'] = array();
    if (!isset($data['categories']) || !is_array($data['categories'])) {
        $data['categories'] = array('rfq' => true, 'ai_lead' => true, 'line_lead' => true, 'yangtech' => true, 'erp_low_stock' => false);
    }
    if (!isset($data['fallback_email_enabled'])) $data['fallback_email_enabled'] = true;
    if (empty($data['fallback_emails'])) $data['fallback_emails'] = fapo_get_default_fallback_email();
    return $data;
}

function fapo_save_line_notify_settings($settings) {
    $file = fapo_line_data_dir() . '/line_notify_settings.json';
    $settings['updated_at'] = date('Y-m-d H:i:s');
    $tmp = $file . '.tmp';
    @file_put_contents($tmp, json_encode($settings, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    @rename($tmp, $file);
    return $settings;
}

function fapo_extract_plain_text_from_messages($messages) {
    $lines = array();
    $walk = function($node) use (&$walk, &$lines) {
        if (!is_array($node)) return;
        if (isset($node['type'])) {
            if ($node['type'] === 'text' && !empty($node['text'])) {
                $lines[] = trim((string)$node['text']);
            } elseif ($node['type'] === 'flex') {
                if (!empty($node['altText'])) $lines[] = '【' . trim((string)$node['altText']) . '】';
                if (!empty($node['contents'])) $walk($node['contents']);
                return;
            }
        }
        foreach ($node as $k => $v) {
            if (is_array($v) && !in_array($k, array('action', 'styles'), true)) {
                $walk($v);
            }
        }
    };
    foreach ($messages as $m) {
        $walk($m);
    }
    $clean = array();
    foreach ($lines as $ln) {
        if ($ln !== '' && (empty($clean) || end($clean) !== $ln)) {
            $clean[] = $ln;
        }
    }
    return implode("\n", $clean);
}

/**
 * Send a campaign to explicitly selected, opted-in LINE user IDs.
 * This is deliberately separate from the admin notification whitelist.
 */
function fapo_send_line_campaign($messages, $recipients) {
    $lcfg = fapo_load_line_token_cfg();
    $token = trim((string)($lcfg['channel_access_token'] ?? ''));
    $clean = array();
    foreach ((array)$recipients as $uid) {
        $uid = trim((string)$uid);
        if (preg_match('/^U[0-9a-fA-F]{16,}$/', $uid)) $clean[] = $uid;
    }
    $clean = array_values(array_unique($clean));
    if ($token === '' || empty($clean)) {
        return array('ok' => false, 'http_code' => 0, 'recipients' => count($clean), 'error' => 'LINE token or audience is missing');
    }
    if (!is_array($messages) || empty($messages)) {
        return array('ok' => false, 'http_code' => 0, 'recipients' => count($clean), 'error' => 'messages is empty');
    }
    $url = count($clean) === 1
        ? 'https://api.line.me/v2/bot/message/push'
        : 'https://api.line.me/v2/bot/message/multicast';
    $payload = array('to' => count($clean) === 1 ? $clean[0] : array_slice($clean, 0, 500), 'messages' => array_slice($messages, 0, 5));
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json', 'Authorization: Bearer ' . $token));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 4);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $body = (string)@curl_exec($ch);
    $code = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
    curl_close($ch);
    return array('ok' => $code === 200, 'http_code' => $code, 'recipients' => count($clean), 'error' => $code === 200 ? '' : $body);
}

function fapo_send_fallback_email($emails_str, $subject, $body_text) {
    $raw_list = preg_split('/[,;\s]+/', (string)$emails_str, -1, PREG_SPLIT_NO_EMPTY);
    $valid = array();
    foreach ($raw_list as $em) {
        if (filter_var($em, FILTER_VALIDATE_EMAIL)) $valid[] = $em;
    }
    if (empty($valid)) return false;

    $cfg_file = fapo_line_data_dir() . '/admin_config.json';
    $ac = file_exists($cfg_file) ? (json_decode(@file_get_contents($cfg_file), true) ?: array()) : array();
    $host = trim((string)($ac['smtp_host'] ?? '127.0.0.1'));
    $port = intval($ac['smtp_port'] ?? 25);
    $user = trim((string)($ac['smtp_user'] ?? 'service@fapolu.com.tw'));
    $pass = trim((string)($ac['smtp_pass'] ?? ''));

    $encoded_subject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
    $from_hdr = '=?UTF-8?B?' . base64_encode('法寶實業通知中心') . '?= <' . ($user ?: 'service@fapolu.com.tw') . '>';

    // Primary: Direct SMTP Socket (works on Zhan Guo Ce where PHP mail() is disabled)
    if ($host !== '' && $user !== '' && $pass !== '') {
        $proto = ($port === 465) ? 'ssl://' : '';
        $ctx = stream_context_create(array('ssl' => array('verify_peer' => false, 'verify_peer_name' => false)));
        $fp = @stream_socket_client($proto . $host . ':' . $port, $errno, $errstr, 10, STREAM_CLIENT_CONNECT, $ctx);
        if ($fp) {
            stream_set_timeout($fp, 10);
            $read = function() use ($fp) {
                $r = '';
                while ($line = @fgets($fp, 515)) {
                    $r .= $line;
                    if (isset($line[3]) && $line[3] === ' ') break;
                }
                return trim($r);
            };
            $read(); // 220 banner
            @fwrite($fp, "EHLO www.fapolu.com.tw\r\n");
            $ehlo = $read();
            if ($port === 587 && stripos($ehlo, 'STARTTLS') !== false) {
                @fwrite($fp, "STARTTLS\r\n");
                $tls = $read();
                if (strpos($tls, '220') === 0) {
                    @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                    @fwrite($fp, "EHLO www.fapolu.com.tw\r\n");
                    $read();
                }
            }
            @fwrite($fp, "AUTH LOGIN\r\n"); $read();
            @fwrite($fp, base64_encode($user) . "\r\n"); $read();
            @fwrite($fp, base64_encode($pass) . "\r\n");
            $auth_res = $read();
            if (strpos($auth_res, '235') === 0) {
                $sent_any = false;
                foreach ($valid as $to) {
                    @fwrite($fp, "MAIL FROM:<{$user}>\r\n");
                    $mf = $read();
                    if (strpos($mf, '250') !== 0) { @fwrite($fp, "RSET\r\n"); $read(); continue; }
                    @fwrite($fp, "RCPT TO:<{$to}>\r\n");
                    $rt = $read();
                    if (strpos($rt, '250') !== 0 && strpos($rt, '251') !== 0) { @fwrite($fp, "RSET\r\n"); $read(); continue; }
                    @fwrite($fp, "DATA\r\n");
                    $dt = $read();
                    if (strpos($dt, '354') !== 0) { @fwrite($fp, "RSET\r\n"); $read(); continue; }
                    $msg = "Date: " . date('r') . "\r\n"
                         . "From: {$from_hdr}\r\n"
                         . "To: <{$to}>\r\n"
                         . "Subject: {$encoded_subject}\r\n"
                         . "MIME-Version: 1.0\r\n"
                         . "Content-Type: text/plain; charset=UTF-8\r\n"
                         . "Content-Transfer-Encoding: base64\r\n\r\n"
                         . chunk_split(base64_encode($body_text))
                         . "\r\n.\r\n";
                    @fwrite($fp, $msg);
                    $end_res = $read();
                    if (strpos($end_res, '250') === 0) $sent_any = true;
                }
                @fwrite($fp, "QUIT\r\n");
                @fclose($fp);
                if ($sent_any) return true;
            } else {
                @fwrite($fp, "QUIT\r\n");
                @fclose($fp);
            }
        }
    }

    // Last-resort fallback: PHP mail() if enabled
    if (function_exists('mail')) {
        $headers = "From: {$from_hdr}\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\n";
        $sent_any = false;
        foreach ($valid as $to) {
            if (@mail($to, $encoded_subject, $body_text, $headers)) $sent_any = true;
        }
        return $sent_any;
    }
    return false;
}

function fapo_get_line_quota_status() {
    $lcfg = fapo_load_line_token_cfg();
    $token = $lcfg['channel_access_token'] ?? '';
    $res = array(
        'ok' => false,
        'account' => $lcfg['account_line_id'] ?? '@884klius',
        'quota_type' => 'unknown',
        'limit' => 200,
        'used' => null,
        'remaining' => null
    );
    if ($token === '') return $res;

    $call_get = function($url) use ($token) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_HTTPHEADER, array('Authorization: Bearer ' . $token));
        $body = @curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return array($code, json_decode((string)$body, true));
    };

    list($c1, $q) = $call_get('https://api.line.me/v2/bot/message/quota');
    list($c2, $u) = $call_get('https://api.line.me/v2/bot/message/quota/consumption');
    if ($c1 === 200 && is_array($q)) {
        $res['quota_type'] = $q['type'] ?? 'limited';
        if (isset($q['value'])) $res['limit'] = intval($q['value']);
        elseif ($res['quota_type'] === 'none') $res['limit'] = null;
    }
    if ($c2 === 200 && is_array($u) && isset($u['totalUsage'])) {
        $res['used'] = intval($u['totalUsage']);
        $res['ok'] = true;
        if ($res['limit'] !== null) {
            $res['remaining'] = max(0, $res['limit'] - $res['used']);
        }
    }
    return $res;
}

/**
 * 統一固定管理員白名單 LINE 推播 ＋ 爆額度 (HTTP 429) 自動 Email 備援
 */
function fapo_send_line_whitelist($msg_or_messages, $category = 'rfq', $exclude_user_id = '', $fallback_subject = '') {
    $settings = fapo_get_line_notify_settings();
    $lcfg = fapo_load_line_token_cfg();

    // Normalize $msg_or_messages into LINE messages[] array
    if (is_array($msg_or_messages) && isset($msg_or_messages['type'])) {
        $messages = array($msg_or_messages);
    } elseif (is_array($msg_or_messages) && isset($msg_or_messages[0]['type'])) {
        $messages = $msg_or_messages;
    } else {
        $messages = array(array('type' => 'text', 'text' => (string)$msg_or_messages));
    }

    $plain_text = fapo_extract_plain_text_from_messages($messages);
    $cat_labels = array(
        'rfq' => '官網正式詢價單',
        'ai_lead' => '官網 AI 轉真人／留電話',
        'line_lead' => '24H LINE 客服商機',
        'yangtech' => '揚州專案諮詢',
        'erp_low_stock' => 'ERP 低庫存補貨警示',
        'test' => '系統測試通知'
    );
    $cat_name = $cat_labels[$category] ?? '系統通知';
    $email_subject = $fallback_subject !== '' ? $fallback_subject : ("【法寶實業｜{$cat_name}】即時備援通知 (" . date('m/d H:i') . ")");

    // Check if this category is enabled for LINE (non-critical items like ERP low-stock can save LINE quota and go Email-only)
    $cat_enabled_for_line = ($category === 'test') ? true : (!isset($settings['categories'][$category]) || !empty($settings['categories'][$category]));
    if (!$cat_enabled_for_line) {
        $mail_ok = false;
        if (!empty($settings['fallback_email_enabled'])) {
            $mail_ok = fapo_send_fallback_email(
                $settings['fallback_emails'],
                $email_subject,
                "【省額度分流通知：本類別設定為僅寄送 Email，不消耗 LINE 額度】\n\n{$plain_text}\n\n後台入口：https://www.fapolu.com.tw/admin"
            );
        }
        return array('ok' => $mail_ok, 'via' => 'email_only', 'http_code' => 0, 'recipients' => 0, 'message' => '本類別設定為省額度僅寄 Email');
    }

    // Build active whitelist recipients
    $recipients = array();
    foreach ($settings['admins'] as $adm) {
        $uid = trim((string)($adm['user_id'] ?? ''));
        if ($uid === '' || empty($adm['enabled'])) continue;
        if ($exclude_user_id !== '' && $uid === $exclude_user_id) continue;
        $recipients[] = $uid;
    }
    $recipients = array_values(array_unique($recipients));

    $token = $lcfg['channel_access_token'] ?? '';
    $http_code = 0;
    $line_res = '';

    if ($token !== '' && !empty($recipients)) {
        $is_single = count($recipients) === 1;
        $url = $is_single ? 'https://api.line.me/v2/bot/message/push' : 'https://api.line.me/v2/bot/message/multicast';
        $payload = array(
            'to' => $is_single ? $recipients[0] : array_slice($recipients, 0, 500),
            'messages' => $messages
        );
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
        curl_setopt($ch, CURLOPT_HTTPHEADER, array(
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token
        ));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 6);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $line_res = (string)@curl_exec($ch);
        $http_code = intval(curl_getinfo($ch, CURLINFO_HTTP_CODE));
        curl_close($ch);

        if ($http_code === 200) {
            $settings['last_status'] = "@884klius 白名單單點推播成功（{$cat_name} ➔ " . count($recipients) . " 位管理員，" . date('m/d H:i') . "）";
            fapo_save_line_notify_settings($settings);
            return array('ok' => true, 'via' => 'line', 'http_code' => 200, 'recipients' => count($recipients), 'message' => $settings['last_status']);
        }
    }

    // LINE failed or HTTP 429 (monthly quota reached!) -> Automatic Email Fallback!
    $reason = ($http_code === 429)
        ? 'LINE 本月免費額度已滿 (HTTP 429)'
        : (empty($recipients) ? '尚無啟用中之白名單管理員' : "LINE 推播失敗 (HTTP {$http_code})");

    if ($http_code === 429) {
        $settings['last_429_at'] = date('Y-m-d H:i:s');
    }

    $mail_ok = false;
    if (!empty($settings['fallback_email_enabled'])) {
        $mail_body = "⚠️ 【自動備援通知】{$reason}，系統已即時改由 Email 送達確保不漏單！\n"
                   . "==================================================\n"
                   . $plain_text . "\n"
                   . "==================================================\n"
                   . "管理後台：https://www.fapolu.com.tw/admin\n"
                   . "（LINE 免費 200 則額度將於每月 1 號自動重置）";
        $mail_ok = fapo_send_fallback_email($settings['fallback_emails'], $email_subject, $mail_body);
    }

    $settings['last_status'] = $reason . ($mail_ok ? ' ➔ 已自動轉寄 Email 備援成功' : '（Email 備援未寄出）');
    fapo_save_line_notify_settings($settings);

    return array(
        'ok' => $mail_ok,
        'via' => $mail_ok ? 'email_fallback' : 'failed',
        'http_code' => $http_code,
        'recipients' => count($recipients),
        'message' => $settings['last_status']
    );
}
