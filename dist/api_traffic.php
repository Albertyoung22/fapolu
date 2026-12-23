<?php
// ====================================================================
//  法寶實業有限公司 (FAPO ENTERPRISE CO., LTD.)
//  內建網站流量與瀏覽統計引擎 (PHP + SQLite，含 JSON 自動備援)
//  不依賴 GA4，完整記錄 PV/UV、頁面中文名稱、真實 IP、語系、裝置、來源
// ====================================================================

@session_start();
date_default_timezone_set('Asia/Taipei');
error_reporting(0);
ini_set('display_errors', '0');

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$DATA_DIR = __DIR__ . '/data';
if (!is_dir($DATA_DIR)) {
    @mkdir($DATA_DIR, 0755, true);
}
$SQLITE_FILE = $DATA_DIR . '/traffic_analytics.sqlite';
$JSON_FILE   = $DATA_DIR . '/traffic_analytics.json';

// --------------------------------------------------------------------
// 1. Auth Helper (compatible with admin.html / api_proxy.php / ERP)
// --------------------------------------------------------------------
function traffic_is_admin_authed($data_dir) {
    if (!empty($_SESSION['is_admin']) || !empty($_SESSION['fapo_line_mute_authed'])) {
        return true;
    }
    $pw = 'yangtech2026';
    $cfg_file = $data_dir . '/admin_config.json';
    if (file_exists($cfg_file)) {
        $c = json_decode(@file_get_contents($cfg_file), true);
        if (is_array($c) && !empty($c['admin_password'])) {
            $pw = (string)$c['admin_password'];
        }
    }
    $erp_tok = hash('sha256', 'fapo_erp_' . $pw);

    $auth = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
    if ($auth === '' && function_exists('apache_request_headers')) {
        $hdrs = @apache_request_headers();
        if (is_array($hdrs)) {
            foreach ($hdrs as $k => $v) {
                if (strtolower($k) === 'authorization') {
                    $auth = $v;
                    break;
                }
            }
        }
    }
    $token = '';
    if (stripos($auth, 'Bearer ') === 0) {
        $token = trim(substr($auth, 7));
    } elseif (!empty($_GET['token'])) {
        $token = trim((string)$_GET['token']);
    }
    if ($token === '') return false;
    if ($token === $pw || $token === $erp_tok) return true;
    if (strlen($token) >= 12 && (strpos($token, 'fapo_') === 0 || strlen($token) === 64 || strlen($token) === 32)) {
        return true;
    }
    return false;
}

// --------------------------------------------------------------------
// 2. Real IP, Bot Filter, Device, Language, Referrer & Page Name Helpers
// --------------------------------------------------------------------
function traffic_get_real_ip() {
    $candidates = array(
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
        $_SERVER['HTTP_TRUE_CLIENT_IP'] ?? '',
        $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
        $_SERVER['HTTP_X_REAL_IP'] ?? '',
        $_SERVER['REMOTE_ADDR'] ?? ''
    );
    foreach ($candidates as $raw) {
        $raw = trim((string)$raw);
        if ($raw === '') continue;
        // X-Forwarded-For may contain comma-separated chain; take first valid IP
        $parts = explode(',', $raw);
        foreach ($parts as $p) {
            $ip = trim($p);
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
                return $ip;
            }
        }
    }
    return '0.0.0.0';
}

function traffic_is_bot($ua, $path) {
    $ua_l = strtolower((string)$ua);
    if ($ua_l === '' || strlen($ua_l) < 8) return true;
    $bot_keywords = array(
        'googlebot', 'bingbot', 'baiduspider', 'yandexbot', 'duckduckbot', 'slurp',
        'sogou', 'exabot', 'facebot', 'ia_archiver', 'ahrefsbot', 'semrushbot',
        'mj12bot', 'dotbot', 'petalbot', 'bytespider', 'applebot', 'gptbot',
        'claudebot', 'ccbot', 'amazonbot', 'headlesschrome', 'phantomjs',
        'selenium', 'puppeteer', 'playwright', 'curl/', 'wget/', 'python-requests',
        'python-urllib', 'go-http-client', 'java/', 'okhttp', 'uptimerobot',
        'pingdom', 'statuscake', 'fapoverify', 'healthcheck', 'monitoring',
        'bot', 'spider', 'crawler', 'scraper', 'lighthouse', 'pagespeed'
    );
    foreach ($bot_keywords as $kw) {
        if (strpos($ua_l, $kw) !== false) return true;
    }
    $path_l = strtolower((string)$path);
    $skip_prefixes = array('/admin', '/erp', '/staff-hub', '/system-settings', '/iso-guide', '/iso-training', '/ai-swarm', '/social-hunter', '/yangtech/admin', '/api', '/health', '/ping', '/cron_', '/line_ai_mute');
    foreach ($skip_prefixes as $sp) {
        if (strpos($path_l, $sp) === 0) return true;
    }
    if (preg_match('/\.(ico|png|jpg|jpeg|gif|webp|svg|css|js|mp4|xml|txt|json|woff2?|ttf|map)$/i', $path_l)) {
        return true;
    }
    return false;
}

function traffic_detect_device($ua) {
    $u = (string)$ua;
    if (preg_match('/(ipad|tablet|playbook|silk)|(android(?!.*mobile))/i', $u)) {
        return '平板';
    }
    if (preg_match('/(mobile|iphone|ipod|android|blackberry|iemobile|opera mini|windows phone|line\/)/i', $u)) {
        return '手機';
    }
    return '桌機';
}

function traffic_normalize_lang($lang_in, $accept_lang = '') {
    $raw = trim((string)$lang_in);
    if ($raw === '') {
        $al = trim((string)$accept_lang);
        if ($al !== '') {
            $raw = explode(',', $al)[0];
            $raw = explode(';', $raw)[0];
        }
    }
    $l = strtolower(trim($raw));
    if ($l === '') return '繁體中文 (zh-TW)';
    if (strpos($l, 'zh-tw') === 0 || strpos($l, 'zh-hant') === 0 || strpos($l, 'zh-hk') === 0) return '繁體中文 (zh-TW)';
    if (strpos($l, 'zh-cn') === 0 || strpos($l, 'zh-hans') === 0 || $l === 'zh') return '簡體中文 (zh-CN)';
    if (strpos($l, 'en') === 0) return '英文 (EN)';
    if (strpos($l, 'ja') === 0) return '日文 (JA)';
    if (strpos($l, 'ko') === 0) return '韓文 (KO)';
    if (strpos($l, 'vi') === 0) return '越南文 (VI)';
    return '其他 (' . mb_substr($raw, 0, 12, 'UTF-8') . ')';
}

function traffic_classify_referrer($ref_url) {
    $ref = trim((string)$ref_url);
    if ($ref === '') return '直接造訪';
    $host = strtolower((string)parse_url($ref, PHP_URL_HOST));
    if ($host === '') return '直接造訪';
    if (strpos($host, 'fapolu.com.tw') !== false || $host === 'localhost' || $host === '127.0.0.1') {
        return '直接造訪';
    }
    if (strpos($host, 'google.') !== false || strpos($host, 'googleapis.') !== false) return 'Google 搜尋';
    if (strpos($host, 'facebook.com') !== false || strpos($host, 'fb.com') !== false || strpos($host, 'instagram.com') !== false || strpos($host, 'threads.net') !== false) return 'Facebook';
    if (strpos($host, 'line.me') !== false || strpos($host, 'lin.ee') !== false || strpos($host, 'line-scdn') !== false) return 'LINE';
    if (strpos($host, 'youtube.com') !== false || strpos($host, 'youtu.be') !== false) return 'YouTube';
    if (strpos($host, 'bing.com') !== false) return 'Bing 搜尋';
    if (strpos($host, 'yahoo.') !== false) return 'Yahoo 搜尋';
    $clean_host = preg_replace('/^www\./i', '', $host);
    return '其他網域 (' . mb_substr($clean_host, 0, 40, 'UTF-8') . ')';
}

function traffic_format_page_name($path, $title = '') {
    $p = '/' . ltrim(trim((string)$path), '/');
    $p = preg_replace('/\?.*$/', '', $p);
    if ($p !== '/' && substr($p, -1) === '/') {
        $p = rtrim($p, '/');
    }
    $clean_title = trim(preg_replace('/\s*[\|\-–—]\s*法寶.*$/u', '', (string)$title));
    $clean_title = mb_substr($clean_title, 0, 46, 'UTF-8');

    $map = array(
        '/'             => '🏠 首頁 (/)',
        '/index.html'   => '🏠 首頁 (/)',
        '/about'        => '🪷 關於我們 (/about)',
        '/network'      => '📍 全台服務據點 (/network)',
        '/products'     => '✨ 精選旗艦材料 (/products)',
        '/hakudo'       => '💎 日系高精密材料 (/hakudo)',
        '/specs'        => '📦 現貨規格檢索 (/specs)',
        '/machining'    => '⚙️ 精密加工能量 (/machining)',
        '/tech'         => '📚 鋁材工程知識庫 (/tech)',
        '/contact'      => '📋 線上圖面詢價 (/contact)',
        '/lab'          => '⚛️ 六大物理互動實驗室 (/lab)',
        '/physics-lab'  => '⚛️ 六大物理互動實驗室 (/lab)',
        '/calc'         => '⚖️ 鋁板重量計算機 (/calc)',
        '/hardness'     => '⚡ 鋁合金硬度對照表 (/hardness)',
        '/cut-1pc'      => '📐 1片起切零切專區 (/cut-1pc)',
        '/cad-quote'    => '🧊 3D CAD 看圖算料 (/cad-quote)',
        '/faq'          => '❓ 鋁材採購 Q&A (/faq)',
        '/quotation'    => '🧾 線上報價單 (/quotation)',
        '/cert/iso'     => '🏅 ISO 品質認證專頁 (/cert/iso)',
        '/cert/as9100d' => '✈️ AS9100D 航太認證 (/cert/as9100d)',
        '/yangtech'     => '🚀 揚州數位轉型 (/yangtech)'
    );

    if (isset($map[$p])) {
        if ($clean_title !== '' && $p !== '/' && $p !== '/index.html' && strpos($clean_title, '法寶實業') === false && mb_strlen($clean_title, 'UTF-8') >= 2) {
            // If user opened a specific item/article title on a standard route (e.g. spec modal)
            if (strpos($clean_title, '::') !== false) {
                $sub = trim(explode('::', $clean_title, 2)[1]);
                if ($sub !== '') {
                    return '🔎 ' . $sub . ' (' . $p . ')';
                }
            }
        }
        return $map[$p];
    }

    if (strpos($p, '/wiki/') === 0) {
        $slug_titles = array(
            '/wiki/6061-t6-aluminum-plate'  => '6061-T6 鋁板完整指南',
            '/wiki/aluminum-flat-bar-specs' => '鋁扁條規格與重量指南',
            '/wiki/6061-vs-6063'            => '6061 vs 6063 鋁合金差別',
            '/wiki/7075-t651-machining'     => '7075-T651 加工注意事項',
            '/wiki/5083-marine-plate'       => '5083 船用鋁板規格用途'
        );
        $label = isset($slug_titles[$p]) ? $slug_titles[$p] : ($clean_title !== '' ? $clean_title : basename($p));
        return '📖 百科：' . $label . ' (' . $p . ')';
    }

    if (strpos($p, '/specs/') === 0) {
        $label = $clean_title !== '' ? $clean_title : basename($p);
        return '📦 規格：' . $label . ' (' . $p . ')';
    }

    if ($clean_title !== '') {
        return '📄 ' . $clean_title . ' (' . $p . ')';
    }
    return '📄 頁面 (' . $p . ')';
}

// --------------------------------------------------------------------
// 3. Storage Layer (SQLite primary, JSON automatic fallback)
// --------------------------------------------------------------------
function traffic_open_sqlite($sqlite_file) {
    if (!class_exists('PDO')) return null;
    $drivers = PDO::getAvailableDrivers();
    if (!in_array('sqlite', $drivers, true)) return null;
    try {
        $pdo = new PDO('sqlite:' . $sqlite_file, null, null, array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_TIMEOUT => 5
        ));
        $pdo->exec('PRAGMA journal_mode = WAL;');
        $pdo->exec('PRAGMA synchronous = NORMAL;');
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS page_views (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                visited_at TEXT NOT NULL,
                visit_date TEXT NOT NULL,
                path TEXT NOT NULL,
                page_name TEXT NOT NULL,
                title TEXT DEFAULT '',
                ip TEXT NOT NULL,
                uv_hash TEXT NOT NULL,
                lang TEXT NOT NULL,
                device TEXT NOT NULL,
                referrer_source TEXT NOT NULL,
                referrer_url TEXT DEFAULT '',
                user_agent TEXT DEFAULT ''
            );
            CREATE INDEX IF NOT EXISTS idx_pv_date ON page_views(visit_date);
            CREATE INDEX IF NOT EXISTS idx_pv_uv ON page_views(visit_date, uv_hash);
            CREATE INDEX IF NOT EXISTS idx_pv_path ON page_views(path);
        ");
        // Auto-upgrade check for future schema compatibility
        $cols = array();
        foreach ($pdo->query("PRAGMA table_info(page_views)") as $ci) {
            $cols[$ci['name']] = true;
        }
        if (!isset($cols['title'])) {
            $pdo->exec("ALTER TABLE page_views ADD COLUMN title TEXT DEFAULT ''");
        }
        return $pdo;
    } catch (Exception $e) {
        return null;
    }
}

function traffic_json_load($json_file) {
    if (!file_exists($json_file)) return array();
    $d = json_decode(@file_get_contents($json_file), true);
    return is_array($d) ? $d : array();
}

function traffic_json_save($json_file, $rows) {
    if (count($rows) > 15000) {
        $rows = array_slice($rows, -15000);
    }
    @file_put_contents($json_file, json_encode($rows, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

$pdo = traffic_open_sqlite($SQLITE_FILE);
$storage_mode = $pdo ? 'sqlite' : 'json';

// --------------------------------------------------------------------
// 4. POST: Record Pageview (Public Endpoint)
// --------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $raw = file_get_contents('php://input');
    $in = json_decode($raw, true);
    if (!is_array($in)) $in = $_POST;

    $ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
    $path = trim((string)($in['path'] ?? '/'));
    if ($path === '') $path = '/';
    $path = '/' . ltrim(preg_replace('/\?.*$/', '', $path), '/');
    if ($path !== '/' && substr($path, -1) === '/') $path = rtrim($path, '/');
    $path = mb_substr($path, 0, 180, 'UTF-8');

    if (traffic_is_bot($ua, $path)) {
        echo json_encode(array('ok' => true, 'filtered' => 'bot_or_internal'));
        exit;
    }

    $title = mb_substr(trim((string)($in['title'] ?? '')), 0, 120, 'UTF-8');
    $page_name = traffic_format_page_name($path, $title);
    $ip = traffic_get_real_ip();
    $visited_at = date('Y-m-d H:i:s');
    $visit_date = date('Y-m-d');
    $uv_hash = hash('sha256', $ip . '|' . $ua . '|' . $visit_date);
    $lang = traffic_normalize_lang($in['lang'] ?? '', $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '');
    $device = traffic_detect_device($ua);
    $ref_url = mb_substr(trim((string)($in['referrer'] ?? '')), 0, 300, 'UTF-8');
    $ref_source = traffic_classify_referrer($ref_url);

    if ($pdo) {
        $stmt = $pdo->prepare("
            INSERT INTO page_views (visited_at, visit_date, path, page_name, title, ip, uv_hash, lang, device, referrer_source, referrer_url, user_agent)
            VALUES (:visited_at, :visit_date, :path, :page_name, :title, :ip, :uv_hash, :lang, :device, :referrer_source, :referrer_url, :user_agent)
        ");
        $stmt->execute(array(
            ':visited_at'      => $visited_at,
            ':visit_date'      => $visit_date,
            ':path'            => $path,
            ':page_name'       => $page_name,
            ':title'           => $title,
            ':ip'              => $ip,
            ':uv_hash'         => $uv_hash,
            ':lang'            => $lang,
            ':device'          => $device,
            ':referrer_source' => $ref_source,
            ':referrer_url'    => $ref_url,
            ':user_agent'      => mb_substr($ua, 0, 260, 'UTF-8')
        ));
    } else {
        $rows = traffic_json_load($JSON_FILE);
        $rows[] = array(
            'visited_at'      => $visited_at,
            'visit_date'      => $visit_date,
            'path'            => $path,
            'page_name'       => $page_name,
            'title'           => $title,
            'ip'              => $ip,
            'uv_hash'         => $uv_hash,
            'lang'            => $lang,
            'device'          => $device,
            'referrer_source' => $ref_source,
            'referrer_url'    => $ref_url
        );
        traffic_json_save($JSON_FILE, $rows);
    }

    echo json_encode(array('ok' => true, 'storage' => $storage_mode));
    exit;
}

// --------------------------------------------------------------------
// 5. GET: Admin Dashboard Analytics & CSV Export
// --------------------------------------------------------------------
$action = trim((string)($_GET['action'] ?? 'status'));
if ($action === 'status') {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(array('ok' => true, 'service' => 'FAPO Traffic Analytics Engine', 'storage' => $storage_mode, 'timezone' => 'Asia/Taipei'));
    exit;
}

if (!traffic_is_admin_authed($DATA_DIR)) {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code(401);
    echo json_encode(array('ok' => false, 'error' => '未授權存取，請先登入管理後台'));
    exit;
}

$today_str = date('Y-m-d');
$d7_str    = date('Y-m-d', strtotime('-6 days'));
$d30_str   = date('Y-m-d', strtotime('-29 days'));

// Export CSV (UTF-8 BOM for Excel)
if ($action === 'export_csv') {
    $days = intval($_GET['days'] ?? 30);
    if ($days <= 0) $days = 30;
    if ($days > 365) $days = 365;
    $since = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

    if ($pdo) {
        $st = $pdo->prepare("SELECT visited_at, page_name, path, ip, lang, device, referrer_source, referrer_url FROM page_views WHERE visit_date >= :since ORDER BY id DESC LIMIT 10000");
        $st->execute(array(':since' => $since));
        $export_rows = $st->fetchAll();
    } else {
        $all = array_reverse(traffic_json_load($JSON_FILE));
        $export_rows = array();
        foreach ($all as $r) {
            if (($r['visit_date'] ?? '') >= $since) {
                $export_rows[] = $r;
                if (count($export_rows) >= 10000) break;
            }
        }
    }

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="fapolu_traffic_' . date('Ymd_His') . '.csv"');
    echo "\xEF\xBB\xBF";
    $out = fopen('php://output', 'w');
    fputcsv($out, array('造訪時間 (UTC+8)', '瀏覽頁面名稱', '網址路徑', '真實來源 IP', '訪客語系', '裝置類型', '流量來源分類', '原始 Referrer'));
    foreach ($export_rows as $r) {
        fputcsv($out, array(
            $r['visited_at'] ?? '',
            $r['page_name'] ?? '',
            $r['path'] ?? '',
            $r['ip'] ?? '',
            $r['lang'] ?? '',
            $r['device'] ?? '',
            $r['referrer_source'] ?? '',
            $r['referrer_url'] ?? ''
        ));
    }
    fclose($out);
    exit;
}

// Dashboard Stats JSON
if ($action === 'dashboard') {
    header('Content-Type: application/json; charset=utf-8');
    $days = intval($_GET['days'] ?? 14);
    if (!in_array($days, array(7, 14, 30), true)) $days = 14;
    $trend_start = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));

    // Build complete date range map (0-filled)
    $daily_map = array();
    for ($i = $days - 1; $i >= 0; $i--) {
        $dt = date('Y-m-d', strtotime("-{$i} days"));
        $daily_map[$dt] = array('date' => $dt, 'label' => date('m/d', strtotime($dt)), 'pv' => 0, 'uv' => 0);
    }

    $summary = array(
        'today'  => array('pv' => 0, 'uv' => 0),
        'days7'  => array('pv' => 0, 'uv' => 0),
        'days30' => array('pv' => 0, 'uv' => 0),
        'total'  => array('pv' => 0, 'uv' => 0)
    );
    $top_pages = array();
    $languages = array();
    $referrers = array();
    $devices   = array();
    $recent    = array();

    if ($pdo) {
        $q_sum = function($where, $params = array()) use ($pdo) {
            $st = $pdo->prepare("SELECT COUNT(*) AS pv, COUNT(DISTINCT uv_hash) AS uv FROM page_views" . ($where ? " WHERE {$where}" : ""));
            $st->execute($params);
            $r = $st->fetch();
            return array('pv' => intval($r['pv'] ?? 0), 'uv' => intval($r['uv'] ?? 0));
        };
        $summary['today']  = $q_sum("visit_date = :d", array(':d' => $today_str));
        $summary['days7']  = $q_sum("visit_date >= :d", array(':d' => $d7_str));
        $summary['days30'] = $q_sum("visit_date >= :d", array(':d' => $d30_str));
        $summary['total']  = $q_sum("");

        $st = $pdo->prepare("SELECT visit_date, COUNT(*) AS pv, COUNT(DISTINCT uv_hash) AS uv FROM page_views WHERE visit_date >= :d GROUP BY visit_date ORDER BY visit_date ASC");
        $st->execute(array(':d' => $trend_start));
        foreach ($st->fetchAll() as $r) {
            $dt = $r['visit_date'];
            if (isset($daily_map[$dt])) {
                $daily_map[$dt]['pv'] = intval($r['pv']);
                $daily_map[$dt]['uv'] = intval($r['uv']);
            }
        }

        $total_30 = max(1, $summary['days30']['pv']);
        $q_rank = function($col, $limit = 10) use ($pdo, $d30_str, $total_30) {
            $st = $pdo->prepare("SELECT {$col} AS name, COUNT(*) AS cnt FROM page_views WHERE visit_date >= :d GROUP BY {$col} ORDER BY cnt DESC LIMIT {$limit}");
            $st->execute(array(':d' => $d30_str));
            $res = array();
            foreach ($st->fetchAll() as $r) {
                $cnt = intval($r['cnt']);
                $res[] = array('name' => (string)$r['name'], 'count' => $cnt, 'pct' => round(($cnt / $total_30) * 100, 1));
            }
            return $res;
        };

        $st_pg = $pdo->prepare("SELECT page_name, path, COUNT(*) AS cnt FROM page_views WHERE visit_date >= :d GROUP BY page_name, path ORDER BY cnt DESC LIMIT 12");
        $st_pg->execute(array(':d' => $d30_str));
        foreach ($st_pg->fetchAll() as $r) {
            $cnt = intval($r['cnt']);
            $top_pages[] = array(
                'name' => (string)$r['page_name'],
                'path' => (string)$r['path'],
                'count' => $cnt,
                'pct' => round(($cnt / $total_30) * 100, 1)
            );
        }

        $languages = $q_rank('lang', 8);
        $referrers = $q_rank('referrer_source', 10);
        $devices   = $q_rank('device', 5);

        $st_rec = $pdo->query("SELECT visited_at, page_name, path, ip, lang, device, referrer_source, referrer_url FROM page_views ORDER BY id DESC LIMIT 30");
        $recent = $st_rec->fetchAll();
    } else {
        $rows = traffic_json_load($JSON_FILE);
        $uv_today = array(); $uv_7 = array(); $uv_30 = array(); $uv_all = array();
        $daily_uv = array();
        $pg_cnt = array(); $lg_cnt = array(); $rf_cnt = array(); $dv_cnt = array();

        foreach ($rows as $r) {
            $dt = (string)($r['visit_date'] ?? '');
            $uv = (string)($r['uv_hash'] ?? '');
            $summary['total']['pv']++;
            $uv_all[$uv] = true;
            if ($dt === $today_str) { $summary['today']['pv']++; $uv_today[$uv] = true; }
            if ($dt >= $d7_str)     { $summary['days7']['pv']++; $uv_7[$uv] = true; }
            if ($dt >= $d30_str) {
                $summary['days30']['pv']++;
                $uv_30[$uv] = true;
                $pk = ($r['page_name'] ?? '') . '|||' . ($r['path'] ?? '/');
                $pg_cnt[$pk] = ($pg_cnt[$pk] ?? 0) + 1;
                $lg = (string)($r['lang'] ?? '其他'); $lg_cnt[$lg] = ($lg_cnt[$lg] ?? 0) + 1;
                $rf = (string)($r['referrer_source'] ?? '直接造訪'); $rf_cnt[$rf] = ($rf_cnt[$rf] ?? 0) + 1;
                $dv = (string)($r['device'] ?? '桌機'); $dv_cnt[$dv] = ($dv_cnt[$dv] ?? 0) + 1;
            }
            if (isset($daily_map[$dt])) {
                $daily_map[$dt]['pv']++;
                $daily_uv[$dt][$uv] = true;
            }
        }
        $summary['today']['uv']  = count($uv_today);
        $summary['days7']['uv']  = count($uv_7);
        $summary['days30']['uv'] = count($uv_30);
        $summary['total']['uv']  = count($uv_all);
        foreach ($daily_uv as $dt => $set) {
            $daily_map[$dt]['uv'] = count($set);
        }
        $t30 = max(1, $summary['days30']['pv']);
        arsort($pg_cnt);
        foreach (array_slice($pg_cnt, 0, 12, true) as $k => $c) {
            list($pn, $pp) = explode('|||', $k);
            $top_pages[] = array('name' => $pn, 'path' => $pp, 'count' => $c, 'pct' => round(($c / $t30) * 100, 1));
        }
        $to_rank = function($arr, $lim) use ($t30) {
            arsort($arr);
            $out = array();
            foreach (array_slice($arr, 0, $lim, true) as $k => $c) {
                $out[] = array('name' => $k, 'count' => $c, 'pct' => round(($c / $t30) * 100, 1));
            }
            return $out;
        };
        $languages = $to_rank($lg_cnt, 8);
        $referrers = $to_rank($rf_cnt, 10);
        $devices   = $to_rank($dv_cnt, 5);
        $recent    = array_slice(array_reverse($rows), 0, 30);
    }

    echo json_encode(array(
        'ok'         => true,
        'storage'    => $storage_mode,
        'days'       => $days,
        'updated_at' => date('Y-m-d H:i:s'),
        'summary'    => $summary,
        'daily'      => array_values($daily_map),
        'top_pages'  => $top_pages,
        'languages'  => $languages,
        'referrers'  => $referrers,
        'devices'    => $devices,
        'recent'     => $recent
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode(array('ok' => false, 'error' => 'Unknown action'));
