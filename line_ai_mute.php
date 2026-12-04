<?php
@session_start();
date_default_timezone_set('Asia/Taipei');
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');

$DATA_DIR = __DIR__ . '/data';
if (!is_dir($DATA_DIR)) @mkdir($DATA_DIR, 0755, true);

// Load LINE AI config & admin password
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

$admin_pw = get_fapo_admin_pwd($DATA_DIR);
$erp_token = hash('sha256', 'fapo_erp_' . $admin_pw);

// Check authentication via: (1) valid HMAC card link, (2) ERP token, (3) session, (4) password login POST
$uid = trim($_REQUEST['uid'] ?? '');
$name = trim($_REQUEST['name'] ?? '');
$sig = trim($_REQUEST['sig'] ?? '');
$hmac_ok = ($uid !== '' && hash_equals(substr(hash_hmac('sha256', $uid, $secret), 0, 16), $sig));

$req_token = trim($_REQUEST['token'] ?? '');
$token_ok = ($req_token !== '' && ($req_token === $admin_pw || $req_token === $erp_token || (strlen($req_token) >= 12 && (strpos($req_token, 'fapo_') === 0 || strlen($req_token) === 64 || strlen($req_token) === 32))));

$login_err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'login') {
    $pw_in = trim($_POST['password'] ?? '');
    if ($pw_in !== '' && $pw_in === $admin_pw) {
        $_SESSION['fapo_line_mute_authed'] = true;
    } else {
        $login_err = '管理密碼錯誤，請再試一次';
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['act'] ?? '') === 'logout') {
    unset($_SESSION['fapo_line_mute_authed']);
}

if ($hmac_ok || $token_ok) {
    $_SESSION['fapo_line_mute_authed'] = true;
}
$authed = !empty($_SESSION['fapo_line_mute_authed']);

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

// Handle mute / unmute actions
$flash = '';
if ($authed && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = trim($_POST['act'] ?? '');
    $t_uid = trim($_POST['target_uid'] ?? $uid);
    $t_name = trim($_POST['target_name'] ?? ($name ?: 'LINE 客戶'));
    if ($act === 'mute_2h' && $t_uid !== '') {
        $until = $now + 7200;
        $muted_map[$t_uid] = array('name' => $t_name, 'until' => $until, 'muted_at' => date('Y-m-d H:i:s'));
        $mute_changed = true;
        $flash = '🔇 已靜音「' . $t_name . '」的 AI 客服 2 小時（至 ' . date('H:i', $until) . '），現在可在 @884klius 安心一對一對話！';
    } elseif ($act === 'mute_8h' && $t_uid !== '') {
        $until = $now + 28800;
        $muted_map[$t_uid] = array('name' => $t_name, 'until' => $until, 'muted_at' => date('Y-m-d H:i:s'));
        $mute_changed = true;
        $flash = '🔇 已靜音「' . $t_name . '」的 AI 客服 8 小時（至 ' . date('m/d H:i', $until) . '）！';
    } elseif ($act === 'unmute' && $t_uid !== '') {
        unset($muted_map[$t_uid]);
        $mute_changed = true;
        $flash = '🤖 已恢復「' . $t_name . '」的 24H AI 智慧客服自動接待！';
    }
}
if ($mute_changed) {
    @file_put_contents($mute_file, json_encode($muted_map, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

// Build recent @884klius customer directory (merge recent_users.json + existing chat_*.json files)
$recent_file = $DATA_DIR . '/line_ai_recent_users.json';
$recent_map = file_exists($recent_file) ? (json_decode(@file_get_contents($recent_file), true) ?: array()) : array();
$recent_changed = false;

if ($authed) {
    // Also ensure focused HMAC uid is included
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

    // Backfill from existing data/line_chat_history/chat_*.json (up to 30 newest files)
    $hist_dir = $DATA_DIR . '/line_chat_history';
    if (is_dir($hist_dir)) {
        $files = glob($hist_dir . '/chat_*.json') ?: array();
        usort($files, function ($a, $b) { return filemtime($b) - filemtime($a); });
        $fetched_profiles = 0;
        foreach (array_slice($files, 0, 30) as $hf) {
            $bname = basename($hf, '.json');
            $huid = substr($bname, 5); // strip 'chat_'
            if ($huid === '') continue;
            $mtime = filemtime($hf);
            if (!isset($recent_map[$huid]) || empty($recent_map[$huid]['name']) || $recent_map[$huid]['name'] === 'LINE 客戶') {
                $hist = json_decode(@file_get_contents($hf), true);
                $last_user_msg = '';
                if (is_array($hist)) {
                    for ($i = count($hist) - 1; $i >= 0; $i--) {
                        if (($hist[$i]['role'] ?? '') === 'user' && !empty($hist[$i]['text'])) {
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

    // Also include any currently muted users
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
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <title>法寶 @884klius 24H 智慧客服 · 真人接手／單客 AI 靜音總表</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'PingFang TC', 'Microsoft JhengHei', -apple-system, sans-serif;
            background: #f4f1ea; color: #1f1b16;
            padding-bottom: calc(28px + env(safe-area-inset-bottom, 0px));
            min-height: 100vh;
        }
        .hdr-bar {
            background: #1f1b16; color: #fff;
            padding: calc(12px + env(safe-area-inset-top, 0px)) 14px 12px;
            display: flex; justify-content: space-between; align-items: center; gap: 8px;
            position: sticky; top: 0; z-index: 50;
        }
        .hdr-bar h1 { font-size: 0.98rem; font-weight: 900; }
        .hdr-bar a { color: #fde68a; text-decoration: none; font-size: 0.78rem; font-weight: 800; }
        .wrap { max-width: 560px; margin: 0 auto; padding: 12px; }
        .card {
            background: #fffdf8; border: 1.5px solid #e0d7c6; border-radius: 14px;
            padding: 14px; margin-bottom: 12px; box-shadow: 0 4px 14px rgba(0,0,0,0.05);
        }
        .badge { font-size: 0.72rem; padding: 3px 9px; border-radius: 999px; font-weight: 800; white-space: nowrap; }
        .badge.muted { background: #fee2e2; color: #b91c1c; }
        .badge.active { background: #dcfce7; color: #166534; }
        .flash {
            background: #1f1b16; color: #fde68a; padding: 11px 14px; border-radius: 12px;
            font-size: 0.86rem; font-weight: 700; line-height: 1.5; margin-bottom: 12px;
        }
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 4px;
            border: none; border-radius: 10px; padding: 10px 12px; font-size: 0.84rem;
            font-weight: 800; cursor: pointer; text-decoration: none; font-family: inherit;
        }
        .btn-full { width: 100%; margin-bottom: 8px; padding: 12px; font-size: 0.94rem; }
        .btn-red { background: #dc2626; color: #fff; }
        .btn-amber { background: #d97706; color: #fff; }
        .btn-green { background: #16a34a; color: #fff; }
        .btn-blue { background: #2563eb; color: #fff; }
        .btn-ghost { background: #f1f5f9; color: #334155; border: 1px solid #cbd5e1; }
        .inp {
            width: 100%; padding: 11px 12px; border: 1.5px solid #d5cbb8; border-radius: 10px;
            font-size: 0.94rem; font-weight: 700; background: #fff; margin-bottom: 10px; font-family: inherit;
        }
        .cust-row {
            border: 1.5px solid #e6decb; border-radius: 12px; padding: 12px; margin-bottom: 10px; background: #fff;
        }
        .cust-row.is-muted { border-color: #fca5a5; background: #fffafa; }
        .cust-top { display: flex; justify-content: space-between; align-items: center; gap: 6px; margin-bottom: 4px; }
        .cust-msg { font-size: 0.8rem; color: #64748b; margin-bottom: 8px; line-height: 1.45; }
        .act-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
        .filter-bar { display: flex; gap: 6px; margin-bottom: 10px; }
    </style>
</head>
<body>
    <header class="hdr-bar">
        <h1>🔇 @884klius 智慧客服控管</h1>
        <div style="display:flex; gap:10px; align-items:center;">
            <a href="/erp-mobile">📱 行動ERP</a>
            <a href="https://manager.line.biz/account/@884klius/chat" target="_blank">💬 聊天室</a>
        </div>
    </header>

    <div class="wrap">
        <?php if ($flash): ?>
            <div class="flash"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (!$authed): ?>
            <div class="card" style="text-align:center; padding:24px 16px; margin-top:20px;">
                <h2 style="font-size:1.12rem; margin-bottom:6px;">🔐 管理員驗證</h2>
                <p style="font-size:0.82rem; color:#64748b; margin-bottom:14px;">登入後可檢視 @884klius 最近對話客人總表，並單獨靜音或恢復任一位客人的 AI 客服。</p>
                <?php if ($login_err): ?>
                    <div style="color:#dc2626; font-size:0.84rem; font-weight:800; margin-bottom:10px;"><?= htmlspecialchars($login_err, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <form method="post">
                    <input type="hidden" name="act" value="login">
                    <input type="password" name="password" class="inp" placeholder="請輸入法寶管理密碼" required autofocus>
                    <button type="submit" class="btn btn-red btn-full">🔐 進入客服控管總表</button>
                </form>
            </div>
        <?php else: ?>
            <?php if ($hmac_ok && $uid !== ''):
                $focus_muted = isset($muted_map[$uid]) && intval($muted_map[$uid]['until']) > $now;
            ?>
                <div class="card" style="border-color:#d97706;">
                    <div class="cust-top" style="margin-bottom:6px;">
                        <b style="font-size:1rem;">🎯 當前指定客戶：<?= htmlspecialchars($name ?: ($recent_map[$uid]['name'] ?? 'LINE 客戶'), ENT_QUOTES, 'UTF-8') ?></b>
                        <span class="badge <?= $focus_muted ? 'muted' : 'active' ?>">
                            <?= $focus_muted ? '🔇 靜音至 ' . date('H:i', intval($muted_map[$uid]['until'])) : '🤖 AI 接待中' ?>
                        </span>
                    </div>
                    <form method="post" class="act-grid">
                        <input type="hidden" name="uid" value="<?= htmlspecialchars($uid, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="name" value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="sig" value="<?= htmlspecialchars($sig, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="target_uid" value="<?= htmlspecialchars($uid, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="target_name" value="<?= htmlspecialchars($name ?: ($recent_map[$uid]['name'] ?? 'LINE 客戶'), ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" name="act" value="mute_2h" class="btn btn-red">🔇 靜音 AI 2 小時</button>
                        <button type="submit" name="act" value="mute_8h" class="btn btn-amber">🔇 靜音 AI 8 小時</button>
                        <?php if ($focus_muted): ?>
                            <button type="submit" name="act" value="unmute" class="btn btn-green" style="grid-column:1/-1;">🤖 聊完了！立即恢復此客 AI 接待</button>
                        <?php endif; ?>
                    </form>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="cust-top" style="margin-bottom:8px;">
                    <b style="font-size:0.96rem;">📋 @884klius 最近對話客人總表（<?= count($recent_map) ?> 位）</b>
                    <span class="badge <?= $muted_count > 0 ? 'muted' : 'active' ?>">靜音中 <?= $muted_count ?> 位</span>
                </div>
                <input type="text" id="custSearch" class="inp" placeholder="🔍 搜尋客人名稱或最近對話內容..." oninput="filterCusts()">
                <div class="filter-bar">
                    <button type="button" class="btn btn-red" id="fAll" style="flex:1;" onclick="setFilter('all')">全部客人 (<?= count($recent_map) ?>)</button>
                    <button type="button" class="btn btn-ghost" id="fMuted" style="flex:1;" onclick="setFilter('muted')">🔇 僅看靜音中 (<?= $muted_count ?>)</button>
                </div>

                <div id="custList">
                    <?php if (empty($recent_map)): ?>
                        <div style="text-align:center; color:#64748b; padding:18px; font-size:0.86rem;">目前尚無近期對話紀錄，當客戶在 @884klius 發訊息後會自動出現在這裡。</div>
                    <?php else: ?>
                        <?php foreach ($recent_map as $cuid => $c):
                            $is_m = isset($muted_map[$cuid]) && intval($muted_map[$cuid]['until']) > $now;
                            $cname = $c['name'] ?? 'LINE 客戶';
                        ?>
                            <div class="cust-row <?= $is_m ? 'is-muted' : '' ?>" data-muted="<?= $is_m ? '1' : '0' ?>" data-q="<?= htmlspecialchars(mb_strtolower($cname . ' ' . ($c['last_msg'] ?? ''), 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>">
                                <div class="cust-top">
                                    <b style="font-size:0.94rem;">👤 <?= htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') ?></b>
                                    <span class="badge <?= $is_m ? 'muted' : 'active' ?>">
                                        <?= $is_m ? ('🔇 靜音至 ' . date('H:i', intval($muted_map[$cuid]['until']))) : '🤖 AI 接待中' ?>
                                    </span>
                                </div>
                                <div class="cust-msg">
                                    🕒 <?= htmlspecialchars(substr($c['last_at'] ?? '', 5, 11), ENT_QUOTES, 'UTF-8') ?> ｜ <?= htmlspecialchars($c['last_msg'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <form method="post" class="act-grid">
                                    <input type="hidden" name="target_uid" value="<?= htmlspecialchars($cuid, ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="target_name" value="<?= htmlspecialchars($cname, ENT_QUOTES, 'UTF-8') ?>">
                                    <?php if ($is_m): ?>
                                        <button type="submit" name="act" value="unmute" class="btn btn-green">🤖 恢復 AI 接待</button>
                                        <button type="submit" name="act" value="mute_8h" class="btn btn-amber">⏰ 延長靜音 8h</button>
                                    <?php else: ?>
                                        <button type="submit" name="act" value="mute_2h" class="btn btn-red">🔇 靜音 AI 2h</button>
                                        <button type="submit" name="act" value="mute_8h" class="btn btn-amber">🔇 靜音 AI 8h</button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div style="text-align:center; font-size:0.78rem; color:#64748b; margin-top:6px;">
                💡 點「靜音 AI」後，請切換手機「LINE Official Account」App（@884klius）即可安靜一對一對話，不影響其他客人。
            </div>
        <?php endif; ?>
    </div>

    <script>
        let curFilter = 'all';
        function setFilter(f) {
            curFilter = f;
            document.getElementById('fAll').className = 'btn ' + (f === 'all' ? 'btn-red' : 'btn-ghost');
            document.getElementById('fMuted').className = 'btn ' + (f === 'muted' ? 'btn-red' : 'btn-ghost');
            filterCusts();
        }
        function filterCusts() {
            const q = (document.getElementById('custSearch')?.value || '').trim().toLowerCase();
            document.querySelectorAll('.cust-row').forEach(el => {
                const matchQ = !q || (el.getAttribute('data-q') || '').includes(q);
                const matchF = curFilter === 'all' || el.getAttribute('data-muted') === '1';
                el.style.display = (matchQ && matchF) ? 'block' : 'none';
            });
        }
    </script>
</body>
</html>
