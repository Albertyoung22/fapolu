<?php
@session_start();
date_default_timezone_set('Asia/Taipei');
header('X-Robots-Tag: noindex, nofollow');

$DATA_DIR = __DIR__ . '/data';
if (!is_dir($DATA_DIR)) @mkdir($DATA_DIR, 0755, true);

// Load LINE AI (@884klius) config
$cfg_file = __DIR__ . '/line_ai_config.json';
if (!file_exists($cfg_file)) $cfg_file = $DATA_DIR . '/line_ai_config.json';
$cfg = file_exists($cfg_file) ? (json_decode(@file_get_contents($cfg_file), true) ?: array()) : array();
$secret = !empty($cfg['channel_secret']) ? $cfg['channel_secret'] : 'fapo_ai_mute_secret';
$access_token = !empty($cfg['channel_access_token']) ? $cfg['channel_access_token'] : '';

function get_fapo_admin_pwd($data_dir) {
    $f = $data_dir . '/admin_config.json';
    if (file_exists($f)) {
        $c = json_decode(@file_get_contents($f), true);
        if (is_array($c) && !empty($c['admin_password'])) return $c['admin_password'];
    }
    return 'yangtech2026';
}

function fetch_line_display_name($uid, $token) {
    if ($token === '' || $uid === '') return '';
    $ch = curl_init('https://api.line.me/v2/bot/profile/' . urlencode($uid));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Authorization: Bearer ' . $token));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code === 200 && $res) {
        $p = json_decode($res, true);
        if (!empty($p['displayName'])) return $p['displayName'];
    }
    return '';
}

// Send 1-on-1 push message strictly to ONE customer (NEVER broadcast)
function push_single_line_customer($uid, $text, $token) {
    if ($token === '' || $uid === '' || $text === '') {
        return array('ok' => false, 'code' => 0, 'msg' => '缺少 LINE Token 或對象 ID');
    }
    $payload = array(
        'to' => (string)$uid,
        'messages' => array(array('type' => 'text', 'text' => (string)$text))
    );
    $ch = curl_init('https://api.line.me/v2/bot/message/push');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: Bearer ' . $token
    ));
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code >= 200 && $code < 300) return array('ok' => true, 'code' => $code, 'msg' => '已送出');
    if ($code === 429) return array('ok' => false, 'code' => 429, 'msg' => '本月免費主動推播額度（200則）已滿，請改用免費的「LINE Official Account」App 回覆客人');
    return array('ok' => false, 'code' => $code, 'msg' => "發送失敗 (HTTP {$code})");
}

function load_chat_history($data_dir, $uid) {
    $safe = preg_replace('/[^A-Za-z0-9_-]/', '', $uid);
    if ($safe === '') return array();
    $f = $data_dir . '/line_chats/chat_' . $safe . '.json';
    if (!file_exists($f)) return array();
    $d = json_decode(@file_get_contents($f), true);
    return is_array($d) ? $d : array();
}

function append_chat_history($data_dir, $uid, $role, $text) {
    $safe = preg_replace('/[^A-Za-z0-9_-]/', '', $uid);
    if ($safe === '') return;
    $dir = $data_dir . '/line_chats';
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    $f = $dir . '/chat_' . $safe . '.json';
    $hist = file_exists($f) ? (json_decode(@file_get_contents($f), true) ?: array()) : array();
    $hist[] = array('role' => $role, 'text' => $text, 'at' => date('Y-m-d H:i:s'));
    if (count($hist) > 40) $hist = array_slice($hist, -40);
    @file_put_contents($f, json_encode($hist, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

$admin_pw = get_fapo_admin_pwd($DATA_DIR);
$erp_token = hash('sha256', 'fapo_erp_' . $admin_pw);

// Auth check
$uid = trim($_REQUEST['uid'] ?? '');
$name = trim($_REQUEST['name'] ?? '');
$sig = trim($_REQUEST['sig'] ?? '');
$hmac_ok = ($uid !== '' && hash_equals(substr(hash_hmac('sha256', $uid, $secret), 0, 16), $sig));

$req_token = trim($_REQUEST['token'] ?? '');
$token_ok = ($req_token !== '' && ($req_token === $admin_pw || $req_token === $erp_token || (strlen($req_token) >= 12 && (strpos($req_token, 'fapo_') === 0 || strlen($req_token) === 64 || strlen($req_token) === 32))));

$login_err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'login') {
    if (file_exists(__DIR__ . '/admin_login_audit.php')) require_once __DIR__ . '/admin_login_audit.php';
    $lock_min = function_exists('fapo_is_ip_login_locked') ? fapo_is_ip_login_locked($DATA_DIR) : 0;
    if ($lock_min > 0) {
        $login_err = "密碼連續錯誤次數過多，此 IP 已暫時鎖定 {$lock_min} 分鐘";
    } else {
        $pw_in = trim($_POST['password'] ?? '');
        if ($pw_in !== '' && $pw_in === $admin_pw) {
            $_SESSION['fapo_line_mute_authed'] = true;
            if (function_exists('fapo_record_login_attempt')) fapo_record_login_attempt($DATA_DIR, '/line_ai_mute', true, '客服直聊控管登入成功');
        } else {
            if (function_exists('fapo_record_login_attempt')) fapo_record_login_attempt($DATA_DIR, '/line_ai_mute', false, '密碼錯誤');
            $login_err = '管理密碼錯誤，請再試一次';
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'logout') {
    unset($_SESSION['fapo_line_mute_authed']);
}

if ($hmac_ok || $token_ok) {
    $_SESSION['fapo_line_mute_authed'] = true;
}
$authed = !empty($_SESSION['fapo_line_mute_authed']);
$tok_qs = ($token_ok && $req_token !== '') ? ('&token=' . urlencode($req_token)) : '';

// Load muted map & purge expired
$mute_file = $DATA_DIR . '/line_ai_muted.json';
$muted_map = file_exists($mute_file) ? (json_decode(@file_get_contents($mute_file), true) ?: array()) : array();
$now = time();
$mute_changed = false;
foreach ($muted_map as $k => $v) {
    if (intval($v['until'] ?? 0) <= $now) {
        unset($muted_map[$k]);
        $mute_changed = true;
    }
}

// AJAX: Live polling of chat history for active customer
if ($authed && isset($_GET['ajax_hist']) && !empty($_GET['chat_uid'])) {
    header('Content-Type: application/json; charset=utf-8');
    $cuid = trim($_GET['chat_uid']);
    $is_m = isset($muted_map[$cuid]) && intval($muted_map[$cuid]['until']) > $now;
    echo json_encode(array(
        'ok' => true,
        'history' => load_chat_history($DATA_DIR, $cuid),
        'is_muted' => $is_m,
        'until_hm' => $is_m ? date('H:i', intval($muted_map[$cuid]['until'])) : ''
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: text/html; charset=utf-8');

$recent_file = $DATA_DIR . '/line_ai_recent_users.json';
$recent_map = file_exists($recent_file) ? (json_decode(@file_get_contents($recent_file), true) ?: array()) : array();
$recent_changed = false;

$kb_file = $DATA_DIR . '/human_qa_kb.json';
$kb_list = file_exists($kb_file) ? (json_decode(@file_get_contents($kb_file), true) ?: array()) : array();
if (!is_array($kb_list)) $kb_list = array();
$kb_changed = false;

// Handle actions: send_reply / mute_2h / mute_8h / unmute / add_kb / delete_kb
$flash = '';
$flash_err = false;
if ($authed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = trim($_POST['act'] ?? '');
    $t_uid = trim($_POST['target_uid'] ?? $uid);
    $t_name = trim($_POST['target_name'] ?? ($name ?: ($recent_map[$t_uid]['name'] ?? 'LINE 客戶')));

    if ($act === 'send_reply' && $t_uid !== '') {
        $reply_txt = trim($_POST['reply_text'] ?? '');
        $save_kb = !empty($_POST['save_to_kb']);
        if ($reply_txt === '') {
            $flash = '請輸入回覆內容';
            $flash_err = true;
        } else {
            $send_res = push_single_line_customer($t_uid, $reply_txt, $access_token);
            if ($send_res['ok']) {
                if ($save_kb) {
                    $prev_hist = load_chat_history($DATA_DIR, $t_uid);
                    $last_q = '';
                    for ($i = count($prev_hist) - 1; $i >= 0; $i--) {
                        if (($prev_hist[$i]['role'] ?? '') === 'user' && !empty($prev_hist[$i]['text'])) {
                            $last_q = trim((string)$prev_hist[$i]['text']);
                            break;
                        }
                    }
                    array_unshift($kb_list, array(
                        'id' => 'KB-' . date('YmdHis') . '-' . substr(md5($reply_txt . microtime(true)), 0, 4),
                        'q' => $last_q !== '' ? mb_substr($last_q, 0, 200, 'UTF-8') : ('客戶洽詢（' . $t_name . '）'),
                        'a' => mb_substr($reply_txt, 0, 600, 'UTF-8'),
                        'source' => 'LINE真人直聊',
                        'created_at' => date('Y-m-d H:i:s')
                    ));
                    if (count($kb_list) > 300) $kb_list = array_slice($kb_list, 0, 300);
                    $kb_changed = true;
                }
                append_chat_history($DATA_DIR, $t_uid, 'admin', $reply_txt);
                // Auto-mute AI for 2h so AI does not interrupt human chat
                $until = $now + 7200;
                $muted_map[$t_uid] = array('name' => $t_name, 'until' => $until, 'muted_at' => date('Y-m-d H:i:s'));
                $mute_changed = true;
                $recent_map[$t_uid] = array(
                    'uid' => $t_uid,
                    'name' => $t_name,
                    'last_msg' => '[真人回覆] ' . mb_substr($reply_txt, 0, 50, 'UTF-8'),
                    'last_at' => date('Y-m-d H:i:s'),
                    'last_ts' => $now
                );
                $recent_changed = true;
                $flash = '✅ 已透過 @884klius 傳送給「' . $t_name . '」，並自動靜音此客 AI 至 ' . date('H:i', $until) . ($save_kb ? '；🧠 已同步存入 AI 學習知識庫！' : '！');
            } else {
                $flash = '❌ ' . $send_res['msg'];
                $flash_err = true;
            }
        }
    } elseif ($act === 'add_kb') {
        $q_in = trim($_POST['kb_q'] ?? '');
        $a_in = trim($_POST['kb_a'] ?? '');
        if ($q_in === '' || $a_in === '') {
            $flash = '請填寫「客戶常見問題」與「法寶標準回答」';
            $flash_err = true;
        } else {
            array_unshift($kb_list, array(
                'id' => 'KB-' . date('YmdHis') . '-' . substr(md5($q_in . microtime(true)), 0, 4),
                'q' => mb_substr($q_in, 0, 200, 'UTF-8'),
                'a' => mb_substr($a_in, 0, 600, 'UTF-8'),
                'source' => '手動建檔',
                'created_at' => date('Y-m-d H:i:s')
            ));
            if (count($kb_list) > 300) $kb_list = array_slice($kb_list, 0, 300);
            $kb_changed = true;
            $flash = '🧠 已新增至 AI 學習知識庫！日後 @884klius 與官網 AI 都會自動參考此標準回答。';
        }
    } elseif ($act === 'delete_kb') {
        $del_id = trim($_POST['kb_id'] ?? '');
        $kb_list = array_values(array_filter($kb_list, function ($item) use ($del_id) {
            return ($item['id'] ?? '') !== $del_id;
        }));
        $kb_changed = true;
        $flash = '🗑️ 已從 AI 學習知識庫移除該筆紀錄。';
    } elseif ($act === 'mute_2h' && $t_uid !== '') {
        $until = $now + 7200;
        $muted_map[$t_uid] = array('name' => $t_name, 'until' => $until, 'muted_at' => date('Y-m-d H:i:s'));
        $mute_changed = true;
        $flash = '🔇 已靜音「' . $t_name . '」的 AI 客服 2 小時（至 ' . date('H:i', $until) . '）';
    } elseif ($act === 'mute_8h' && $t_uid !== '') {
        $until = $now + 28800;
        $muted_map[$t_uid] = array('name' => $t_name, 'until' => $until, 'muted_at' => date('Y-m-d H:i:s'));
        $mute_changed = true;
        $flash = '🔇 已靜音「' . $t_name . '」的 AI 客服 8 小時（至 ' . date('m/d H:i', $until) . '）';
    } elseif ($act === 'unmute' && $t_uid !== '') {
        unset($muted_map[$t_uid]);
        $mute_changed = true;
        $flash = '🤖 已恢復「' . $t_name . '」的 24H AI 智慧客服自動接待！';
    }
}

if ($mute_changed) {
    @file_put_contents($mute_file, json_encode($muted_map, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}
if ($kb_changed) {
    @file_put_contents($kb_file, json_encode($kb_list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}
$view_mode = trim($_REQUEST['view'] ?? '');

// Active chat customer (either ?chat_uid=... or came from HMAC card ?uid=..., unless ?list=1 requested directory view)
$chat_uid = !empty($_REQUEST['list']) ? '' : trim($_REQUEST['chat_uid'] ?? ($hmac_ok ? $uid : ''));

if ($authed) {
    if ($hmac_ok && $uid !== '' && !isset($recent_map[$uid])) {
        $recent_map[$uid] = array(
            'uid' => $uid,
            'name' => $name ?: 'LINE 客戶',
            'last_msg' => '（來自通知卡片）',
            'last_at' => date('Y-m-d H:i:s'),
            'last_ts' => $now
        );
        $recent_changed = true;
    }

    // Backfill from existing data/line_chats/chat_*.json (up to 30 newest)
    $hist_dir = $DATA_DIR . '/line_chats';
    if (is_dir($hist_dir)) {
        $files = glob($hist_dir . '/chat_*.json') ?: array();
        usort($files, function ($a, $b) { return filemtime($b) - filemtime($a); });
        $fetched_profiles = 0;
        foreach (array_slice($files, 0, 30) as $hf) {
            $huid = substr(basename($hf, '.json'), 5);
            if ($huid === '') continue;
            $mtime = filemtime($hf);
            if (!isset($recent_map[$huid]) || empty($recent_map[$huid]['name']) || $recent_map[$huid]['name'] === 'LINE 客戶') {
                $hist = json_decode(@file_get_contents($hf), true);
                $last_user_msg = '';
                if (is_array($hist)) {
                    for ($i = count($hist) - 1; $i >= 0; $i--) {
                        if (!empty($hist[$i]['text'])) {
                            $last_user_msg = mb_substr(trim(preg_replace('/\s+/', ' ', $hist[$i]['text'])), 0, 60, 'UTF-8');
                            break;
                        }
                    }
                }
                $dname = $recent_map[$huid]['name'] ?? '';
                if (($dname === '' || $dname === 'LINE 客戶') && $fetched_profiles < 8) {
                    $api_name = fetch_line_display_name($huid, $access_token);
                    if ($api_name !== '') $dname = $api_name;
                    $fetched_profiles++;
                }
                if ($dname === '') $dname = 'LINE客戶 ' . substr($huid, -6);
                $recent_map[$huid] = array(
                    'uid' => $huid,
                    'name' => $dname,
                    'last_msg' => $last_user_msg ?: ($recent_map[$huid]['last_msg'] ?? '（歷史對話）'),
                    'last_at' => date('Y-m-d H:i:s', $mtime),
                    'last_ts' => $mtime
                );
                $recent_changed = true;
            }
        }
    }

    foreach ($muted_map as $muid => $minfo) {
        if (!isset($recent_map[$muid])) {
            $recent_map[$muid] = array(
                'uid' => $muid,
                'name' => $minfo['name'] ?? 'LINE 客戶',
                'last_msg' => '（已靜音中）',
                'last_at' => $minfo['muted_at'] ?? date('Y-m-d H:i:s'),
                'last_ts' => $now
            );
        }
    }

    uasort($recent_map, function ($a, $b) {
        return intval($b['last_ts'] ?? 0) - intval($a['last_ts'] ?? 0);
    });
    if ($recent_changed) {
        @file_put_contents($recent_file, json_encode(array_slice($recent_map, 0, 80, true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
}

$muted_count = count($muted_map);
$explicit_chat = ($chat_uid !== '');
if ($authed && $chat_uid === '' && !empty($recent_map)) {
    reset($recent_map);
    $active_uid = (string)key($recent_map);
} else {
    $active_uid = $chat_uid;
}
$chat_name = ($active_uid !== '') ? ($recent_map[$active_uid]['name'] ?? ($name ?: 'LINE 客戶')) : '';
$chat_muted = ($active_uid !== '' && isset($muted_map[$active_uid]) && intval($muted_map[$active_uid]['until']) > $now);
$chat_history = ($authed && $active_uid !== '') ? load_chat_history($DATA_DIR, $active_uid) : array();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>法寶 @884klius 真人直聊與 AI 控管</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        html, body {
            height: 100%;
            font-family: 'PingFang TC', 'Microsoft JhengHei', -apple-system, sans-serif;
            background: #f4f1ea; color: #1f1b16;
        }
        body { display: flex; flex-direction: column; overflow: hidden; }
        .hdr-bar {
            background: #1f1b16; color: #fff; flex-shrink: 0;
            padding: calc(9px + env(safe-area-inset-top, 0px)) 14px 9px;
            display: flex; justify-content: space-between; align-items: center; gap: 8px;
        }
        .hdr-bar h1 { font-size: 0.92rem; font-weight: 900; }
        .hdr-bar a { color: #fde68a; text-decoration: none; font-size: 0.78rem; font-weight: 800; }
        .mobile-back { display: none; }

        .badge { font-size: 0.7rem; padding: 2px 8px; border-radius: 999px; font-weight: 800; white-space: nowrap; }
        .badge.muted { background: #fee2e2; color: #b91c1c; }
        .badge.active { background: #dcfce7; color: #166534; }
        .flash {
            background: #1f1b16; color: #fde68a; padding: 8px 12px;
            font-size: 0.8rem; font-weight: 700; line-height: 1.4; flex-shrink: 0;
        }
        .flash.err { background: #b91c1c; color: #fff; }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 4px;
            border: none; border-radius: 8px; padding: 6px 10px; font-size: 0.78rem;
            font-weight: 800; cursor: pointer; text-decoration: none; font-family: inherit; white-space: nowrap;
        }
        .btn-full { width: 100%; padding: 11px; font-size: 0.92rem; }
        .btn-red { background: #dc2626; color: #fff; }
        .btn-amber { background: #d97706; color: #fff; }
        .btn-green { background: #16a34a; color: #fff; }
        .btn-blue { background: #2563eb; color: #fff; }
        .btn-ghost { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
        .inp {
            width: 100%; padding: 7px 10px; border: 1.5px solid #d5cbb8; border-radius: 8px;
            font-size: 0.82rem; font-weight: 700; background: #fff; font-family: inherit;
        }

        /* Login view */
        .login-wrap { flex: 1; display: flex; align-items: center; justify-content: center; padding: 16px; }
        .login-card {
            width: 100%; max-width: 400px; background: #fffdf8; border: 1.5px solid #e0d7c6;
            border-radius: 14px; padding: 24px 18px; text-align: center; box-shadow: 0 4px 16px rgba(0,0,0,0.06);
        }

        /* Split-pane desktop layout */
        .split-shell {
            flex: 1; min-height: 0;
            display: grid; grid-template-columns: var(--list-w, 320px) 6px minmax(0, 1fr);
            background: #fff; overflow: hidden;
        }
        .split-resizer {
            width: 6px; cursor: col-resize; background: #e0d7c6;
            position: relative; user-select: none; touch-action: none;
            transition: background 0.15s;
        }
        .split-resizer::after {
            content: ''; position: absolute; top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            width: 2px; height: 34px; border-radius: 2px;
            background: #94a3b8; opacity: 0.75;
        }
        .split-resizer:hover, .split-resizer.dragging { background: #93c5fd; }
        .split-resizer:hover::after, .split-resizer.dragging::after { background: #1d4ed8; opacity: 1; }
        body.is-resizing { cursor: col-resize !important; user-select: none !important; }

        /* Left pane: customer directory */
        .pane-list {
            display: flex; flex-direction: column; min-height: 0; min-width: 0;
            background: #fffdf8;
        }
        .list-head {
            padding: 10px 10px 8px; border-bottom: 1px solid #e6decb; flex-shrink: 0;
            display: flex; flex-direction: column; gap: 7px;
        }
        .list-title-row { display: flex; justify-content: space-between; align-items: center; gap: 6px; }
        .filter-bar { display: grid; grid-template-columns: 1fr 1fr; gap: 5px; }
        .filter-bar .btn { padding: 5px 8px; font-size: 0.75rem; }
        #custList { flex: 1; min-height: 0; overflow-y: auto; background: #fff; }
        .cust-item {
            display: block; text-decoration: none; color: inherit;
            padding: 8px 11px; border-bottom: 1px solid #f0ebe0;
            border-left: 3px solid transparent; transition: background 0.12s;
        }
        .cust-item:hover { background: #faf6ee; }
        .cust-item.active { background: #eff6ff; border-left-color: #2563eb; }
        .cust-item.is-muted { background: #fff7f7; }
        .cust-item.is-muted.active { background: #fee2e2; border-left-color: #dc2626; }
        .ci-top { display: flex; align-items: center; gap: 6px; margin-bottom: 2px; }
        .ci-name {
            flex: 1; min-width: 0; font-size: 0.85rem; font-weight: 800; color: #1f1b16;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }
        .ci-dot { font-size: 0.72rem; flex-shrink: 0; }
        .ci-time { font-size: 0.68rem; color: #94a3b8; white-space: nowrap; flex-shrink: 0; }
        .ci-msg {
            font-size: 0.74rem; color: #64748b;
            white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
        }

        /* Right pane: live chat */
        .pane-chat {
            display: flex; flex-direction: column; min-height: 0; background: #e5ddd5;
        }
        .chat-head {
            background: #fffdf8; border-bottom: 1.5px solid #e0d7c6;
            padding: 9px 14px; display: flex; justify-content: space-between; align-items: center;
            gap: 8px; flex-wrap: wrap; flex-shrink: 0;
        }
        .chat-head-left { display: flex; align-items: center; gap: 8px; min-width: 0; }
        .chat-head-acts { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; }
        .chat-box {
            flex: 1; min-height: 0; overflow-y: auto;
            padding: 14px; display: flex; flex-direction: column; gap: 9px;
        }
        .msg-row { display: flex; flex-direction: column; max-width: 78%; }
        .msg-row.user { align-self: flex-start; }
        .msg-row.model, .msg-row.admin { align-self: flex-end; }
        .msg-role { font-size: 0.68rem; color: #475569; margin-bottom: 2px; font-weight: 800; }
        .msg-row.model .msg-role, .msg-row.admin .msg-role { text-align: right; }
        .msg-bubble {
            padding: 8px 12px; border-radius: 12px; font-size: 0.86rem; line-height: 1.48;
            white-space: pre-wrap; word-break: break-word; box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }
        .msg-row.user .msg-bubble { background: #ffffff; color: #1f1b16; border-top-left-radius: 4px; }
        .msg-row.model .msg-bubble { background: #dcfce7; color: #14532d; border-top-right-radius: 4px; }
        .msg-row.admin .msg-bubble { background: #2563eb; color: #ffffff; border-top-right-radius: 4px; }
        .composer-bar {
            background: #fffdf8; border-top: 1.5px solid #e0d7c6;
            padding: 9px 12px calc(9px + env(safe-area-inset-bottom, 0px)); flex-shrink: 0;
        }
        .composer { display: grid; grid-template-columns: 1fr auto; gap: 8px; align-items: end; }
        .composer textarea {
            width: 100%; min-height: 42px; max-height: 110px; padding: 9px 11px;
            border: 1.5px solid #cbd5e1; border-radius: 10px; font-size: 0.88rem; font-family: inherit; resize: none;
        }
        .composer-hint { font-size: 0.7rem; color: #64748b; margin-top: 5px; }

        /* Mobile responsive: toggle between list and chat */
        @media (max-width: 768px) {
            .split-shell { grid-template-columns: 1fr; }
            .split-resizer { display: none; }
            .split-shell:not(.mobile-chat-open) .pane-chat { display: none; }
            .split-shell.mobile-chat-open .pane-list { display: none; }
            .split-shell.mobile-chat-open ~ .mobile-back,
            body.mobile-chat-open .mobile-back { display: inline; }
            .msg-row { max-width: 88%; }
        }
    </style>
</head>
<body class="<?= ($explicit_chat || $view_mode === 'kb') ? 'mobile-chat-open' : '' ?>">
    <header class="hdr-bar">
        <h1>💬 @884klius 客服直聊與 AI 靜音控管</h1>
        <div style="display:flex; gap:10px; align-items:center;">
            <?php if ($authed): ?>
                <a href="/line_ai_mute.php?view=kb<?= $tok_qs ?>" style="background:#0f766e; color:#fff; padding:4px 9px; border-radius:7px; font-size:0.75rem;">🧠 AI學習庫(<?= count($kb_list) ?>)</a>
            <?php endif; ?>
            <?php if ($authed && ($explicit_chat || $view_mode === 'kb')): ?>
                <a href="/line_ai_mute.php?list=1<?= $tok_qs ?>" class="mobile-back">← 客人總表</a>
            <?php endif; ?>
            <a href="/erp-mobile">📱 行動ERP</a>
        </div>
    </header>

    <?php if (!$authed): ?>
        <div class="login-wrap">
            <div class="login-card">
                <h2 style="font-size:1.1rem; margin-bottom:6px;">🔐 管理員驗證</h2>
                <p style="font-size:0.82rem; color:#64748b; margin-bottom:14px;">登入後可直接以 @884klius 身分回覆客人訊息，並單獨控制 AI 靜音／恢復。</p>
                <?php if ($login_err): ?>
                    <div style="color:#dc2626; font-size:0.84rem; font-weight:800; margin-bottom:10px;"><?= htmlspecialchars($login_err, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <form method="post" style="display:grid; gap:10px;">
                    <input type="hidden" name="act" value="login">
                    <input type="password" name="password" class="inp" placeholder="請輸入法寶管理密碼" required autofocus>
                    <button type="submit" class="btn btn-red btn-full">🔐 進入 @884klius 客服直聊</button>
                </form>
            </div>
        </div>
    <?php else: ?>
        <div class="split-shell <?= ($explicit_chat || $view_mode === 'kb') ? 'mobile-chat-open' : '' ?>">
            <!-- LEFT PANE: COMPACT CUSTOMER DIRECTORY -->
            <aside class="pane-list">
                <div class="list-head">
                    <div class="list-title-row">
                        <b style="font-size:0.88rem;">📋 最近對話客人（<?= count($recent_map) ?>）</b>
                        <span class="badge <?= $muted_count > 0 ? 'muted' : 'active' ?>">靜音 <?= $muted_count ?></span>
                    </div>
                    <input type="text" id="custSearch" class="inp" placeholder="🔍 搜尋姓名或對話..." oninput="filterCusts()">
                    <div class="filter-bar">
                        <button type="button" class="btn btn-red" id="fAll" onclick="setFilter('all')">全部 (<?= count($recent_map) ?>)</button>
                        <button type="button" class="btn btn-ghost" id="fMuted" onclick="setFilter('muted')">🔇 靜音中 (<?= $muted_count ?>)</button>
                    </div>
                </div>
                <div id="custList">
                    <?php if (empty($recent_map)): ?>
                        <div style="text-align:center; color:#64748b; padding:18px; font-size:0.82rem;">目前尚無近期對話紀錄。</div>
                    <?php else: ?>
                        <?php foreach ($recent_map as $cuid => $c):
                            $is_m = isset($muted_map[$cuid]) && intval($muted_map[$cuid]['until']) > $now;
                            $is_act = ($cuid === $active_uid);
                            $cname = $c['name'] ?? 'LINE 客戶';
                            $cmsg = $c['last_msg'] ?? '';
                        ?>
                            <a href="/line_ai_mute.php?chat_uid=<?= urlencode($cuid) . $tok_qs ?>"
                               class="cust-item <?= $is_act ? 'active' : '' ?> <?= $is_m ? 'is-muted' : '' ?>"
                               data-muted="<?= $is_m ? '1' : '0' ?>"
                               data-q="<?= htmlspecialchars(mb_strtolower($cname . ' ' . $cmsg, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>">
                                <div class="ci-top">
                                    <span class="ci-name" title="<?= htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="ci-dot" title="<?= $is_m ? ('靜音至 ' . date('H:i', intval($muted_map[$cuid]['until']))) : 'AI 接待中' ?>"><?= $is_m ? '🔇' : '🤖' ?></span>
                                    <span class="ci-time"><?= htmlspecialchars(substr($c['last_at'] ?? '', 5, 11), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <div class="ci-msg" title="<?= htmlspecialchars($cmsg, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($cmsg ?: '—', ENT_QUOTES, 'UTF-8') ?></div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </aside>

            <div id="splitResizer" class="split-resizer" title="左右拖曳調整列表寬度（雙擊還原預設）"></div>

            <!-- RIGHT PANE: LIVE 1-ON-1 CHAT + AI MUTE CONTROLS -->
            <main class="pane-chat">
                <?php if ($flash): ?>
                    <div class="flash <?= $flash_err ? 'err' : '' ?>"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <?php if ($view_mode === 'kb'): ?>
                    <div style="padding:16px; overflow-y:auto; flex:1; background:#f4f1ea;">
                        <div style="max-width:680px; margin:0 auto;">
                            <div style="background:#fffdf8; border:1.5px solid #e0d7c6; border-radius:14px; padding:16px; margin-bottom:14px;">
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; margin-bottom:6px; flex-wrap:wrap;">
                                    <b style="font-size:1rem; color:#0f766e;">🧠 真人客服 ➔ AI 學習知識庫（<?= count($kb_list) ?> 筆）</b>
                                    <a href="/line_ai_mute.php?list=1<?= $tok_qs ?>" class="btn btn-ghost">← 返回客人直聊</a>
                                </div>
                                <p style="font-size:0.8rem; color:#64748b; line-height:1.55; margin-bottom:12px;">
                                    這裡的每一筆問答，都會在客戶於 <b>@884klius LINE 客服</b> 或 <b>官網 AI 聊天室</b> 發問時，由 AI 即時檢索並優先遵循您的口吻與業務原則回答。
                                </p>
                                <form method="post" style="background:#f0fdfa; border:1px solid #99f6e4; border-radius:10px; padding:12px; display:grid; gap:8px;">
                                    <?php if ($token_ok && $req_token !== ''): ?><input type="hidden" name="token" value="<?= htmlspecialchars($req_token, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                                    <input type="hidden" name="view" value="kb">
                                    <input type="hidden" name="act" value="add_kb">
                                    <div style="font-size:0.82rem; font-weight:800; color:#0f766e;">➕ 手動新增一筆「教 AI 的標準問答」</div>
                                    <input type="text" name="kb_q" class="inp" placeholder="客戶常見問題（例：鋁板裁切會有刮傷嗎？／運費怎麼算？）" required>
                                    <textarea name="kb_a" class="inp" style="min-height:76px; resize:vertical;" placeholder="法寶資深業務標準回答..." required></textarea>
                                    <button type="submit" class="btn btn-green">💾 存入 AI 學習知識庫</button>
                                </form>
                            </div>
                            <?php if (empty($kb_list)): ?>
                                <div style="text-align:center; color:#64748b; padding:24px; font-size:0.86rem; background:#fffdf8; border-radius:12px; border:1px dashed #cbd5e1;">
                                    尚無學習資料；可於上方新增，或在直聊回覆客人時勾選「🧠 同時存入 AI 學習知識庫」。
                                </div>
                            <?php else: ?>
                                <?php foreach ($kb_list as $kb): ?>
                                    <div style="background:#fffdf8; border:1.5px solid #e0d7c6; border-radius:12px; padding:12px; margin-bottom:10px;">
                                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                                            <span class="badge active"><?= htmlspecialchars($kb['source'] ?? '真人回覆', ENT_QUOTES, 'UTF-8') ?></span>
                                            <span style="font-size:0.72rem; color:#64748b;"><?= htmlspecialchars($kb['created_at'] ?? '', ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                        <div style="font-size:0.86rem; font-weight:800; color:#1e3a8a; margin-bottom:4px;">Q：<?= htmlspecialchars($kb['q'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                        <div style="font-size:0.84rem; color:#1f1b16; line-height:1.55; white-space:pre-wrap; margin-bottom:8px;">A：<?= htmlspecialchars($kb['a'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
                                        <form method="post" style="text-align:right; margin:0;" onsubmit="return confirm('確定移除這筆 AI 學習資料？')">
                                            <?php if ($token_ok && $req_token !== ''): ?><input type="hidden" name="token" value="<?= htmlspecialchars($req_token, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                                            <input type="hidden" name="view" value="kb">
                                            <input type="hidden" name="act" value="delete_kb">
                                            <input type="hidden" name="kb_id" value="<?= htmlspecialchars($kb['id'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                                            <button type="submit" class="btn btn-ghost" style="padding:4px 10px; font-size:0.74rem; color:#b91c1c;">🗑️ 刪除</button>
                                        </form>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($active_uid === ''): ?>
                    <div style="margin:auto; text-align:center; color:#475569; padding:24px; font-size:0.9rem;">
                        👈 請從左側點選一位客人開始直聊或控管 AI 靜音。
                    </div>
                <?php else: ?>
                    <div class="chat-head">
                        <div class="chat-head-left">
                            <b style="font-size:0.96rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">👤 <?= htmlspecialchars($chat_name, ENT_QUOTES, 'UTF-8') ?></b>
                            <span id="liveMuteBadge" class="badge <?= $chat_muted ? 'muted' : 'active' ?>">
                                <?= $chat_muted ? ('🔇 靜音至 ' . date('H:i', intval($muted_map[$active_uid]['until']))) : '🤖 AI 接待中' ?>
                            </span>
                        </div>
                        <form method="post" class="chat-head-acts" style="margin:0;">
                            <?php if ($token_ok && $req_token !== ''): ?><input type="hidden" name="token" value="<?= htmlspecialchars($req_token, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                            <input type="hidden" name="chat_uid" value="<?= htmlspecialchars($active_uid, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="target_uid" value="<?= htmlspecialchars($active_uid, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="target_name" value="<?= htmlspecialchars($chat_name, ENT_QUOTES, 'UTF-8') ?>">
                            <?php if ($chat_muted): ?>
                                <button type="submit" name="act" value="unmute" class="btn btn-green">🤖 恢復 AI</button>
                                <button type="submit" name="act" value="mute_8h" class="btn btn-amber">⏰ 延長靜音 8h</button>
                            <?php else: ?>
                                <button type="submit" name="act" value="mute_2h" class="btn btn-red">🔇 靜音 AI 2h</button>
                                <button type="submit" name="act" value="mute_8h" class="btn btn-amber">🔇 靜音 AI 8h</button>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div id="chatBox" class="chat-box">
                        <?php if (empty($chat_history)): ?>
                            <div style="text-align:center; color:#475569; font-size:0.84rem; margin:auto;">尚無對話紀錄，可直接於下方打字傳訊給這位客人。</div>
                        <?php else: ?>
                            <?php foreach ($chat_history as $m):
                                $role = $m['role'] ?? 'user';
                                $rlbl = ($role === 'user') ? $chat_name : (($role === 'admin') ? '👤 法寶真人客服' : '🤖 24H AI 客服');
                                $mat = !empty($m['at']) ? (' · ' . substr($m['at'], 5, 11)) : '';
                            ?>
                                <div class="msg-row <?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?>">
                                    <div class="msg-role"><?= htmlspecialchars($rlbl . $mat, ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="msg-bubble">
                                        <?= htmlspecialchars($m['text'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                        <?php if (!empty($m['img_url'])): ?>
                                            <div style="margin-top:6px;"><a href="<?= htmlspecialchars($m['img_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank"><img src="<?= htmlspecialchars($m['img_url'], ENT_QUOTES, 'UTF-8') ?>" alt="圖面" style="max-width:240px; max-height:200px; border-radius:8px; display:block; border:1px solid #cbd5e1;"></a></div>
                                        <?php endif; ?>
                                        <?php if (!empty($m['audio_url'])): ?>
                                            <div style="margin-top:6px;"><audio controls preload="none" src="<?= htmlspecialchars($m['audio_url'], ENT_QUOTES, 'UTF-8') ?>" style="max-width:240px; height:32px;"></audio></div>
                                        <?php endif; ?>
                                        <?php if (!empty($m['file_url'])): ?>
                                            <div style="margin-top:6px;"><a href="<?= htmlspecialchars($m['file_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" style="color:#0284c7; font-weight:700;">📎 開啟／下載附件</a></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="composer-bar">
                        <form method="post" id="replyForm">
                            <?php if ($token_ok && $req_token !== ''): ?><input type="hidden" name="token" value="<?= htmlspecialchars($req_token, ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                            <input type="hidden" name="chat_uid" value="<?= htmlspecialchars($active_uid, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="target_uid" value="<?= htmlspecialchars($active_uid, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="target_name" value="<?= htmlspecialchars($chat_name, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="act" value="send_reply">
                            <label style="display:inline-flex; align-items:center; gap:6px; font-size:0.78rem; font-weight:800; color:#0f766e; background:#f0fdfa; border:1px solid #99f6e4; border-radius:8px; padding:5px 9px; margin-bottom:7px; cursor:pointer;">
                                <input type="checkbox" name="save_to_kb" value="1" style="width:15px; height:15px; accent-color:#0f766e;">
                                🧠 同時存入「AI 學習知識庫」（供 AI 下次回答其他客戶參考）
                            </label>
                            <div class="composer">
                                <textarea id="replyText" name="reply_text" placeholder="輸入訊息以 @884klius 身分回覆「<?= htmlspecialchars($chat_name, ENT_QUOTES, 'UTF-8') ?>」（送出後自動靜音 AI 2h；Ctrl+Enter 快速送出）..." required></textarea>
                                <button type="submit" class="btn btn-blue" style="height:42px; padding:0 16px;">送出 📤</button>
                            </div>
                        </form>
                        <div class="composer-hint">💡 每 6 秒自動更新對話。傳送訊息使用 @884klius 主動推播（每月免費 200 則）；長聊可搭配 LINE Official Account App。</div>
                    </div>
                <?php endif; ?>
            </main>
        </div>

        <script>
            let curFilter = 'all';
            (function initSplitter() {
                const shell = document.querySelector('.split-shell');
                const resizer = document.getElementById('splitResizer');
                if (!shell || !resizer) return;
                const KEY = 'fapo_line_chat_list_w';
                const applyW = (w) => {
                    const maxW = Math.max(260, Math.min(620, window.innerWidth - 320));
                    const clamped = Math.max(210, Math.min(maxW, Math.round(w)));
                    shell.style.setProperty('--list-w', clamped + 'px');
                    return clamped;
                };
                try {
                    const saved = parseInt(localStorage.getItem(KEY) || '', 10);
                    if (saved >= 210) applyW(saved);
                } catch (_) {}

                let dragging = false;
                resizer.addEventListener('pointerdown', (e) => {
                    dragging = true;
                    resizer.classList.add('dragging');
                    document.body.classList.add('is-resizing');
                    resizer.setPointerCapture(e.pointerId);
                    e.preventDefault();
                });
                resizer.addEventListener('pointermove', (e) => {
                    if (!dragging) return;
                    const rect = shell.getBoundingClientRect();
                    applyW(e.clientX - rect.left);
                });
                const endDrag = (e) => {
                    if (!dragging) return;
                    dragging = false;
                    resizer.classList.remove('dragging');
                    document.body.classList.remove('is-resizing');
                    try { resizer.releasePointerCapture(e.pointerId); } catch (_) {}
                    const cur = parseInt(getComputedStyle(shell).getPropertyValue('--list-w'), 10);
                    if (cur >= 210) {
                        try { localStorage.setItem(KEY, String(cur)); } catch (_) {}
                    }
                };
                resizer.addEventListener('pointerup', endDrag);
                resizer.addEventListener('pointercancel', endDrag);
                resizer.addEventListener('dblclick', () => {
                    applyW(320);
                    try { localStorage.removeItem(KEY); } catch (_) {}
                });
            })();
            function setFilter(f) {
                curFilter = f;
                document.getElementById('fAll').className = 'btn ' + (f === 'all' ? 'btn-red' : 'btn-ghost');
                document.getElementById('fMuted').className = 'btn ' + (f === 'muted' ? 'btn-red' : 'btn-ghost');
                filterCusts();
            }
            function filterCusts() {
                const q = (document.getElementById('custSearch')?.value || '').trim().toLowerCase();
                document.querySelectorAll('.cust-item').forEach(el => {
                    const matchQ = !q || (el.getAttribute('data-q') || '').includes(q);
                    const matchF = curFilter === 'all' || el.getAttribute('data-muted') === '1';
                    el.style.display = (matchQ && matchF) ? '' : 'none';
                });
            }

            const cb = document.getElementById('chatBox');
            if (cb) cb.scrollTop = cb.scrollHeight;
            const rt = document.getElementById('replyText');
            if (rt) {
                rt.addEventListener('keydown', e => {
                    if ((e.ctrlKey || e.metaKey) && e.key === 'Enter') {
                        e.preventDefault();
                        document.getElementById('replyForm')?.submit();
                    }
                });
            }

            const CHAT_UID = <?= json_encode($active_uid) ?>;
            const CHAT_NAME = <?= json_encode($chat_name) ?>;
            const TOK_QS = <?= json_encode($tok_qs) ?>;
            let lastCount = <?= count($chat_history) ?>;
            function esc(s) { return String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }
            if (CHAT_UID) {
                setInterval(async () => {
                    try {
                        const r = await fetch('/line_ai_mute.php?ajax_hist=1&chat_uid=' + encodeURIComponent(CHAT_UID) + TOK_QS);
                        const d = await r.json();
                        if (!d || !d.ok) return;
                        const badge = document.getElementById('liveMuteBadge');
                        if (badge) {
                            badge.className = 'badge ' + (d.is_muted ? 'muted' : 'active');
                            badge.textContent = d.is_muted ? ('🔇 靜音至 ' + d.until_hm) : '🤖 AI 接待中';
                        }
                        if (cb && Array.isArray(d.history) && d.history.length !== lastCount) {
                            lastCount = d.history.length;
                            cb.innerHTML = d.history.map(m => {
                                const role = m.role || 'user';
                                const lbl = (role === 'user' ? CHAT_NAME : (role === 'admin' ? '👤 法寶真人客服' : '🤖 24H AI 客服')) + (m.at ? (' · ' + String(m.at).slice(5, 16)) : '');
                                const imgHtml = m.img_url ? `<div style="margin-top:6px;"><a href="${esc(m.img_url)}" target="_blank"><img src="${esc(m.img_url)}" alt="圖面" style="max-width:240px;max-height:200px;border-radius:8px;display:block;border:1px solid #cbd5e1;"></a></div>` : '';
                                const audHtml = m.audio_url ? `<div style="margin-top:6px;"><audio controls preload="none" src="${esc(m.audio_url)}" style="max-width:240px;height:32px;"></audio></div>` : '';
                                const fileHtml = m.file_url ? `<div style="margin-top:6px;"><a href="${esc(m.file_url)}" target="_blank" style="color:#0284c7;font-weight:700;">📎 開啟／下載附件</a></div>` : '';
                                return `<div class="msg-row ${esc(role)}"><div class="msg-role">${esc(lbl)}</div><div class="msg-bubble">${esc(m.text)}${imgHtml}${audHtml}${fileHtml}</div></div>`;
                            }).join('');
                            cb.scrollTop = cb.scrollHeight;
                        }
                    } catch (_) {}
                }, 6000);
            }
        </script>
    <?php endif; ?>
</body>
</html>
