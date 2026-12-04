<?php
date_default_timezone_set('Asia/Taipei');
header('Content-Type: text/html; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');

// Load channel_secret from server config to verify HMAC signature
$cfg_file = __DIR__ . '/line_ai_config.json';
if (!file_exists($cfg_file)) $cfg_file = __DIR__ . '/data/line_ai_config.json';
$cfg = file_exists($cfg_file) ? (json_decode(@file_get_contents($cfg_file), true) ?: array()) : array();
$secret = !empty($cfg['channel_secret']) ? $cfg['channel_secret'] : 'fapo_ai_mute_secret';

$uid = trim($_REQUEST['uid'] ?? '');
$name = trim($_REQUEST['name'] ?? 'LINE 客戶');
$sig = trim($_REQUEST['sig'] ?? '');
$expected = substr(hash_hmac('sha256', $uid, $secret), 0, 16);

$valid = ($uid !== '' && hash_equals($expected, $sig));

$mute_file = __DIR__ . '/data/line_ai_muted.json';
if (!is_dir(__DIR__ . '/data')) @mkdir(__DIR__ . '/data', 0755, true);
$muted_map = file_exists($mute_file) ? (json_decode(@file_get_contents($mute_file), true) ?: array()) : array();

// Purge expired entries
$now = time();
$changed = false;
foreach ($muted_map as $k => $v) {
    if (intval($v['until'] ?? 0) <= $now) {
        unset($muted_map[$k]);
        $changed = true;
    }
}

$flash = '';
if ($valid && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = trim($_POST['act'] ?? '');
    if ($act === 'mute_2h') {
        $until = $now + 7200;
        $muted_map[$uid] = array('name' => $name, 'until' => $until, 'muted_at' => date('Y-m-d H:i:s'));
        $changed = true;
        $flash = '🔇 已靜音「' . $name . '」的 AI 客服 2 小時（至 ' . date('H:i', $until) . '），您現在可以安心在 @884klius 跟客人一對一對話！';
    } elseif ($act === 'mute_8h') {
        $until = $now + 28800;
        $muted_map[$uid] = array('name' => $name, 'until' => $until, 'muted_at' => date('Y-m-d H:i:s'));
        $changed = true;
        $flash = '🔇 已靜音「' . $name . '」的 AI 客服 8 小時（至 ' . date('m/d H:i', $until) . '）！';
    } elseif ($act === 'unmute') {
        unset($muted_map[$uid]);
        $changed = true;
        $flash = '🤖 已恢復「' . $name . '」的 24H AI 智慧客服自動接待！';
    } elseif ($act === 'unmute_other') {
        $other_uid = trim($_POST['other_uid'] ?? '');
        if ($other_uid !== '' && isset($muted_map[$other_uid])) {
            $oname = $muted_map[$other_uid]['name'] ?? '客戶';
            unset($muted_map[$other_uid]);
            $changed = true;
            $flash = '🤖 已恢復「' . $oname . '」的 AI 客服！';
        }
    }
}

if ($changed) {
    @file_put_contents($mute_file, json_encode($muted_map, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

$is_muted = ($valid && isset($muted_map[$uid]) && intval($muted_map[$uid]['until']) > $now);
$until_str = $is_muted ? date('Y-m-d H:i', intval($muted_map[$uid]['until'])) : '';
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="robots" content="noindex, nofollow">
    <title>法寶 LINE AI 單客靜音切換</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'PingFang TC', 'Microsoft JhengHei', -apple-system, sans-serif;
            background: #f4f1ea; color: #1f1b16; padding: 18px 14px; min-height: 100vh;
        }
        .card {
            max-width: 480px; margin: 0 auto 14px; background: #fffdf8;
            border: 1.5px solid #e0d7c6; border-radius: 16px; padding: 18px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.06);
        }
        .hdr { font-size: 1.08rem; font-weight: 900; margin-bottom: 6px; display: flex; justify-content: space-between; align-items: center; }
        .badge { font-size: 0.78rem; padding: 4px 10px; border-radius: 999px; font-weight: 800; }
        .badge.muted { background: #fee2e2; color: #b91c1c; }
        .badge.active { background: #dcfce7; color: #166534; }
        .flash {
            max-width: 480px; margin: 0 auto 12px; background: #1f1b16; color: #fde68a;
            padding: 12px 14px; border-radius: 12px; font-size: 0.88rem; font-weight: 700; line-height: 1.5;
        }
        .btn {
            display: block; width: 100%; border: none; border-radius: 12px;
            padding: 13px 16px; font-size: 0.96rem; font-weight: 800; cursor: pointer;
            margin-bottom: 10px; text-align: center; text-decoration: none; font-family: inherit;
        }
        .btn-red { background: #dc2626; color: #fff; }
        .btn-amber { background: #d97706; color: #fff; }
        .btn-green { background: #16a34a; color: #fff; }
        .btn-blue { background: #2563eb; color: #fff; }
        .btn-ghost { background: #f1f5f9; color: #334155; }
        .meta { font-size: 0.82rem; color: #64748b; line-height: 1.6; margin-bottom: 14px; }
        .row { display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px dashed #e0d7c6; font-size: 0.84rem; gap: 8px; }
    </style>
</head>
<body>
    <?php if ($flash): ?>
        <div class="flash"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="card">
        <?php if (!$valid): ?>
            <div class="hdr">⚠️ 連結驗證失敗</div>
            <p class="meta">請從「法寶實業 (@602jdoua)」的 LINE 通知卡片點擊「🔇 真人接手」按鈕開啟此頁面。</p>
        <?php else: ?>
            <div class="hdr">
                <span>👤 <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></span>
                <span class="badge <?= $is_muted ? 'muted' : 'active' ?>">
                    <?= $is_muted ? '🔇 AI 已靜音（真人接手中）' : '🤖 AI 自動接待中' ?>
                </span>
            </div>
            <p class="meta">
                <?php if ($is_muted): ?>
                    目前只針對 <b><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></b> 靜音 AI 至 <b><?= $until_str ?></b>。<br>
                    其他客戶仍照常由 24H AI 智慧客服接待，完全不受影響。
                <?php else: ?>
                    按下靜音後，系統將<b>只針對這位客戶</b>暫停 AI 自動回覆，讓您安心在 LINE Official Account App（@884klius）與客人一對一對話，不影響其他客戶。
                <?php endif; ?>
            </p>

            <form method="post">
                <input type="hidden" name="uid" value="<?= htmlspecialchars($uid, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="name" value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="sig" value="<?= htmlspecialchars($sig, ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" name="act" value="mute_2h" class="btn btn-red">🔇 靜音此客 AI 2 小時（真人接手）</button>
                <button type="submit" name="act" value="mute_8h" class="btn btn-amber">🔇 靜音此客 AI 8 小時（今日專人跟單）</button>
                <?php if ($is_muted): ?>
                    <button type="submit" name="act" value="unmute" class="btn btn-green">🤖 聊完了！立即恢復此客 AI 接待</button>
                <?php endif; ?>
            </form>

            <a href="https://manager.line.biz/account/@884klius/chat" class="btn btn-blue" style="margin-top:4px;">💬 開啟 @884klius 聊天室</a>
            <div style="font-size:0.76rem; color:#64748b; text-align:center;">📱 手機建議直接切換至「LINE Official Account」App 對話更順手</div>
        <?php endif; ?>
    </div>

    <?php if ($valid && !empty($muted_map)): ?>
        <div class="card">
            <div class="hdr" style="font-size:0.95rem;"><span>📋 目前靜音中的客戶（<?= count($muted_map) ?> 位）</span></div>
            <?php foreach ($muted_map as $muid => $info): ?>
                <div class="row">
                    <div>
                        <b><?= htmlspecialchars($info['name'] ?? '客戶', ENT_QUOTES, 'UTF-8') ?></b>
                        <div style="font-size:0.74rem; color:#64748b;">靜音至 <?= date('m/d H:i', intval($info['until'])) ?></div>
                    </div>
                    <form method="post" style="margin:0;">
                        <input type="hidden" name="uid" value="<?= htmlspecialchars($uid, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="name" value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="sig" value="<?= htmlspecialchars($sig, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="other_uid" value="<?= htmlspecialchars($muid, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" name="act" value="unmute_other" class="btn btn-ghost" style="width:auto; margin:0; padding:6px 12px; font-size:0.78rem;">🤖 恢復 AI</button>
                    </form>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</body>
</html>
