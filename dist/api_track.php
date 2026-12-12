<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: https://www.fapolu.com.tw');

$dataDir = __DIR__ . '/data';
if (!is_dir($dataDir)) @mkdir($dataDir, 0755, true);
$statsFile = $dataDir . '/conversion_stats.json';

function load_stats($file) {
    if (!file_exists($file)) {
        return array('totals' => array(), 'by_page' => array(), 'by_date' => array(), 'recent' => array());
    }
    $d = json_decode(@file_get_contents($file), true);
    return is_array($d) ? $d : array('totals' => array(), 'by_page' => array(), 'by_date' => array(), 'recent' => array());
}

// GET stats dashboard (protected by admin token)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['action'] ?? '') === 'stats') {
    $tk = $_GET['token'] ?? '';
    if ($tk !== 'yangtech2026') {
        http_response_code(403);
        echo json_encode(array('ok' => false, 'error' => 'Unauthorized'));
        exit;
    }
    $stats = load_stats($statsFile);
    if (($_GET['format'] ?? '') === 'html') {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="zh-Hant"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>法寶官網詢價轉換追蹤報表</title><style>body{font-family:system-ui,"Microsoft JhengHei",sans-serif;background:#f7f2e7;color:#1e293b;padding:24px;max-width:960px;margin:0 auto}h1{font-size:1.4rem;color:#0f2d56}table{width:100%;border-collapse:collapse;background:#fff;margin:14px 0 24px;border-radius:10px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,.06)}th,td{padding:10px 12px;border-bottom:1px solid #e2e8f0;text-align:left;font-size:.88rem}th{background:#155398;color:#fff}</style></head><body>';
        echo '<h1>📊 法寶官網詢價轉換追蹤報表（LINE / 電話 / 詢價單）</h1>';
        echo '<h3>1. 各轉換事件總計</h3><table><tr><th>事件類型</th><th>累計次數</th></tr>';
        foreach ($stats['totals'] as $k => $v) echo '<tr><td><strong>' . htmlspecialchars($k) . '</strong></td><td>' . intval($v) . '</td></tr>';
        echo '</table><h3>2. 各來源頁面轉換統計</h3><table><tr><th>來源頁面</th><th>事件明細</th></tr>';
        foreach ($stats['by_page'] as $pg => $evMap) {
            $parts = array();
            foreach ($evMap as $ek => $ev) $parts[] = htmlspecialchars($ek) . ': ' . intval($ev);
            echo '<tr><td>' . htmlspecialchars($pg) . '</td><td>' . implode(' ｜ ', $parts) . '</td></tr>';
        }
        echo '</table><h3>3. 最近 30 筆轉換紀錄</h3><table><tr><th>時間</th><th>事件</th><th>來源頁</th><th>按鈕／目標</th></tr>';
        foreach (array_slice(array_reverse($stats['recent']), 0, 30) as $r) {
            echo '<tr><td>' . htmlspecialchars($r['at'] ?? '') . '</td><td><strong>' . htmlspecialchars($r['event'] ?? '') . '</strong></td><td>' . htmlspecialchars($r['page'] ?? '') . '</td><td>' . htmlspecialchars(($r['label'] ?? '') . ' ' . ($r['target'] ?? '')) . '</td></tr>';
        }
        echo '</table></body></html>';
        exit;
    }
    echo json_encode(array('ok' => true, 'stats' => $stats), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// POST record conversion event
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    $in = json_decode($raw, true);
    if (!is_array($in)) {
        echo json_encode(array('ok' => false));
        exit;
    }
    $allowed = array('line_click', 'phone_click', 'quotation_click', 'rfq_form_submit', 'spec_add_cart');
    $ev = (string)($in['event'] ?? '');
    if (!in_array($ev, $allowed, true)) {
        echo json_encode(array('ok' => false));
        exit;
    }
    $page = mb_substr((string)($in['page'] ?? '/'), 0, 120, 'UTF-8');
    $label = mb_substr(trim((string)($in['label'] ?? '')), 0, 80, 'UTF-8');
    $target = mb_substr(trim((string)($in['target'] ?? '')), 0, 140, 'UTF-8');
    $today = date('Y-m-d');

    $stats = load_stats($statsFile);
    $stats['totals'][$ev] = intval($stats['totals'][$ev] ?? 0) + 1;
    if (!isset($stats['by_page'][$page])) $stats['by_page'][$page] = array();
    $stats['by_page'][$page][$ev] = intval($stats['by_page'][$page][$ev] ?? 0) + 1;
    if (!isset($stats['by_date'][$today])) $stats['by_date'][$today] = array();
    $stats['by_date'][$today][$ev] = intval($stats['by_date'][$today][$ev] ?? 0) + 1;

    $stats['recent'][] = array(
        'at' => date('Y-m-d H:i:s'),
        'event' => $ev,
        'page' => $page,
        'label' => $label,
        'target' => $target
    );
    if (count($stats['recent']) > 120) {
        $stats['recent'] = array_slice($stats['recent'], -120);
    }
    @file_put_contents($statsFile, json_encode($stats, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    echo json_encode(array('ok' => true));
    exit;
}

echo json_encode(array('ok' => true, 'service' => 'FAPO Conversion Tracker Ready'));
