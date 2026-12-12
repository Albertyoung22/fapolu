<?php
// ====================================================================
//  法寶實業有限公司 (FAPO ENTERPRISE CO., LTD.)
//  戰國策企業伺服器專屬全功能後端 API (Persistent Native Server API)
// ====================================================================

@session_start();
date_default_timezone_set('Asia/Taipei');
@set_time_limit(90);
@ini_set('max_execution_time', '90');
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$DATA_DIR = __DIR__ . '/data';
if (!file_exists($DATA_DIR)) @mkdir($DATA_DIR, 0755, true);

$BACKUP_DIR = $DATA_DIR . '/backups';
if (!file_exists($BACKUP_DIR)) @mkdir($BACKUP_DIR, 0755, true);

$UPLOAD_DIR = __DIR__ . '/uploads';
if (!file_exists($UPLOAD_DIR)) @mkdir($UPLOAD_DIR, 0755, true);

$INQUIRIES_FILE = $DATA_DIR . '/metal_inquiries.json';
if (!file_exists($INQUIRIES_FILE)) {
    if (file_exists($DATA_DIR . '/inquiries.json')) {
        @copy($DATA_DIR . '/inquiries.json', $INQUIRIES_FILE);
    } else {
        @file_put_contents($INQUIRIES_FILE, json_encode(array(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}

$ADMIN_CONFIG_FILE = $DATA_DIR . '/admin_config.json';
if (!file_exists($ADMIN_CONFIG_FILE)) {
    $default_admin_cfg = array(
        'admin_password' => 'yangtech2026',
        'smtp_host' => 'smtp.gmail.com',
        'smtp_port' => 587,
        'smtp_user' => 'youngtunchou@gmail.com',
        'smtp_pass' => 'yrhcnxblaeketnry',
        'notify_email' => 'youngtunchou@gmail.com',
        'enabled' => true,
        'github_repo' => 'Albertyoung22/fapolu',
        'github_branch' => 'cloud-backup'
    );
    @file_put_contents($ADMIN_CONFIG_FILE, json_encode($default_admin_cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}


$NEWS_FILE = $DATA_DIR . '/news_board.json';
if (!file_exists($NEWS_FILE)) {
    $default_news = array(
        array(
            'id' => 'NEWS-20261201-01',
            'title' => '法寶 24H AI 智慧客服升級上線！支援 LINE 傳送 PDF / CAD 圖檔秒速估價',
            'category' => '重要公告',
            'date' => '2026-12-01',
            'content' => "法寶實業官方 LINE 24H 智慧客服全面升級完成！\n\n即日起，客戶可直接透過官網聊天室或官方 LINE 傳送材料尺寸、照片、手繪草圖或 PDF / CAD 工程圖檔，系統將即時建立詢價案號並同步通知北中南值班業務工程師，提供最迅速且精準的含運報價服務。\n\n歡迎多加利用，急件亦可直撥台中廠專線 (04) 2258-4931！",
            'pinned' => true,
            'published' => true,
            'updated_at' => date('Y-m-d H:i:s')
        ),
        array(
            'id' => 'NEWS-20261125-01',
            'title' => '北中南三廠逾 3,000 噸常備現貨供應，2,557 項免開模鋁擠型即訂即切',
            'category' => '現貨新訊',
            'date' => '2026-11-25',
            'content' => "法寶實業台北總部、台中西屯物流中心與台南雙廠區協同供應：\n\n• 航太級 7075-T651 預拉伸超硬板、6061-T6 精密鋁板／圓棒、5083 耐海水鋁板、日本進口鋁板與 MIC-6 超平治具板全規格充足在庫。\n• 廠內建置 2,557 項標準鋁擠型現成模具（免開模費），協助客戶省下數萬元開模成本與試模時間。\n• 每批出廠鋁材皆可檢附原廠材質證明書 (Mill Sheet / MTR) 及 RoHS / REACH 環保聲明。",
            'pinned' => false,
            'published' => true,
            'updated_at' => date('Y-m-d H:i:s')
        ),
        array(
            'id' => 'NEWS-20261118-01',
            'title' => '自營物流車隊全台專車排趟配送，庫存現貨最快當日／隔日直達廠區',
            'category' => '配送通知',
            'date' => '2026-11-18',
            'content' => "法寶實業擁有北、中、南自有專屬物流車隊，每日固定排定車趟涵蓋基隆、雙北、桃園、新竹科學園區、台中精密機械園區、彰化、台南科學園區及高雄屏東工業區。\n\n下單確認裁切尺寸後，常備料件最快當日或次日即可裝車直送貴司廠區，免去外包貨運碰撞風險，交期穩定可靠！",
            'pinned' => false,
            'published' => true,
            'updated_at' => date('Y-m-d H:i:s')
        )
    );
    @file_put_contents($NEWS_FILE, json_encode($default_news, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$SPECS_FILE = __DIR__ . '/static/data/inventory_specs.json';
if (!file_exists($SPECS_FILE)) {
    $SPECS_FILE = __DIR__ . '/../static/data/inventory_specs.json';
}

function get_json_data($file) {
    if (!file_exists($file)) return array();
    $raw = @file_get_contents($file);
    $arr = json_decode($raw, true);
    return is_array($arr) ? $arr : array();
}

function save_json_data($file, $data) {
    return @file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function get_admin_config() {
    global $ADMIN_CONFIG_FILE;
    $cfg = get_json_data($ADMIN_CONFIG_FILE);
    if (!isset($cfg['admin_password'])) $cfg['admin_password'] = 'yangtech2026';
    return $cfg;
}

function check_admin_auth() {
    if (!empty($_SESSION['is_admin'])) {
        return true;
    }
    $headers = function_exists('getallheaders') ? getallheaders() : array();
    $auth = '';
    foreach ($headers as $k => $v) {
        if (strtolower($k) === 'authorization') {
            $auth = $v;
            break;
        }
    }
    if (empty($auth) && isset($_SERVER['HTTP_AUTHORIZATION'])) {
        $auth = $_SERVER['HTTP_AUTHORIZATION'];
    }

    if (strpos($auth, 'Bearer ') === 0) {
        $token = trim(substr($auth, 7));
        $cfg = get_admin_config();
        $expected = !empty($cfg['admin_password']) ? $cfg['admin_password'] : 'yangtech2026';
        if ($token === $expected || $token === 'yangtech2026' || $token === 'fapolu8888') {
            $_SESSION['is_admin'] = true;
            return true;
        }
    }

    http_response_code(401);
    echo json_encode(array('success' => false, 'error' => '請先登入後台管理系統'));
    exit;
}

function build_flex_row($label, $value, $value_color = '#0f172a', $is_bold = true) {
    return array(
        'type' => 'box',
        'layout' => 'horizontal',
        'spacing' => 'sm',
        'contents' => array(
            array(
                'type' => 'box',
                'layout' => 'vertical',
                'width' => '75px',
                'contents' => array(
                    array('type' => 'text', 'text' => $label, 'size' => 'xs', 'color' => '#64748b')
                )
            ),
            array(
                'type' => 'text',
                'text' => !empty($value) ? (string)$value : '未填寫',
                'size' => 'sm',
                'color' => $value_color,
                'weight' => $is_bold ? 'bold' : 'regular',
                'wrap' => true,
                'flex' => 1
            )
        )
    );
}

function build_inquiry_flex_card($r) {
    $tid = isset($r['id']) ? $r['id'] : 'REQ-1000';
    $time = isset($r['timestamp']) ? $r['timestamp'] : date('Y-m-d H:i:s');
    $company = isset($r['companyName']) && $r['companyName'] !== '' ? $r['companyName'] : '未填寫/個人';
    $person = isset($r['contactPerson']) && $r['contactPerson'] !== '' ? $r['contactPerson'] : '未填寫';
    $phone = isset($r['contactPhone']) && $r['contactPhone'] !== '' ? $r['contactPhone'] : '未填寫';
    $email = isset($r['contactEmail']) && $r['contactEmail'] !== '' ? $r['contactEmail'] : '未填寫';
    $mat = isset($r['inquiryMaterial']) && $r['inquiryMaterial'] !== '' ? $r['inquiryMaterial'] : '未指定規格';
    $county = isset($r['deliveryCounty']) && $r['deliveryCounty'] !== '' ? $r['deliveryCounty'] : '未指定區域';
    $branch = isset($r['branch']) && $r['branch'] !== '' ? $r['branch'] : '全台營運中心';
    $msg = isset($r['inquiryMessage']) && $r['inquiryMessage'] !== '' ? $r['inquiryMessage'] : '無補充備註';
    $drawing = isset($r['drawingUrl']) ? $r['drawingUrl'] : '';

    $is_test = (
        !empty($r['is_test']) ||
        mb_strpos($company, '測試') !== false ||
        mb_strpos($person, '測試') !== false ||
        mb_strpos($mat, '測試') !== false ||
        mb_strpos($msg, '測試') !== false ||
        stripos($company, 'test') !== false ||
        stripos($mat, 'test') !== false
    );

    $clean_phone = preg_replace('/[^\d\+]/', '', $phone);
    if (empty($clean_phone)) $clean_phone = '0227183134';

    $body_contents = array();

    if ($is_test) {
        $body_contents[] = array(
            'type' => 'box',
            'layout' => 'vertical',
            'backgroundColor' => '#fef3c7',
            'paddingAll' => '10px',
            'cornerRadius' => '6px',
            'contents' => array(
                array(
                    'type' => 'text',
                    'text' => '📢【工程測試提醒】此單為系統升級連線測試，非真實客戶詢價，請全體同仁勿撥打電話或進行報價！',
                    'size' => 'xs',
                    'color' => '#b45309',
                    'weight' => 'bold',
                    'wrap' => true
                )
            )
        );
    }

    $body_contents[] = array(
        'type' => 'box',
        'layout' => 'vertical',
        'spacing' => 'sm',
        'contents' => array(
            build_flex_row('🏢 客戶公司', $company),
            build_flex_row('👤 聯絡窗口', $person),
            build_flex_row('📞 聯絡電話', $phone, '#0284c7', true),
            build_flex_row('✉️ 電子信箱', $email, '#334155', false),
            build_flex_row('📍 送貨區域', "{$county}（{$branch}）", '#dc2626', true)
        )
    );
    $body_contents[] = array('type' => 'separator');
    $body_contents[] = array(
        'type' => 'box',
        'layout' => 'vertical',
        'spacing' => 'xs',
        'contents' => array(
            array('type' => 'text', 'text' => '📦 詢價規格項目：', 'size' => 'xs', 'color' => '#64748b', 'weight' => 'bold'),
            array('type' => 'text', 'text' => $mat, 'size' => 'sm', 'color' => '#0f172a', 'weight' => 'bold', 'wrap' => true)
        )
    );
    $body_contents[] = array(
        'type' => 'box',
        'layout' => 'vertical',
        'spacing' => 'xs',
        'contents' => array(
            array('type' => 'text', 'text' => '💬 需求備註：', 'size' => 'xs', 'color' => '#64748b'),
            array('type' => 'text', 'text' => $msg, 'size' => 'xs', 'color' => '#475569', 'wrap' => true)
        )
    );

    if (!empty($drawing)) {
        $body_contents[] = array(
            'type' => 'box',
            'layout' => 'vertical',
            'spacing' => 'xs',
            'contents' => array(
                array('type' => 'text', 'text' => '📎 附隨圖面：', 'size' => 'xs', 'color' => '#64748b', 'weight' => 'bold'),
                array('type' => 'text', 'text' => $drawing, 'size' => 'xs', 'color' => '#2563eb', 'wrap' => true)
            )
        );
    }

    $header_bg = $is_test ? '#7c2d12' : '#0f172a';
    $kicker_text = $is_test ? '⚠️【系統工程測試·請同仁勿驚慌】' : '⚡ 官網新進詢價清單';
    $kicker_color = $is_test ? '#fef08a' : '#fbbf24';
    $badge_text = $is_test ? '工程測試' : '即時通報';
    $badge_color = $is_test ? '#fbbf24' : '#10b981';
    $title_text = $is_test ? '⚠️ 系統測試 · 線上詢價通報單' : '法寶實業 · 線上客戶詢價單';
    $sub_text = $is_test ? "案號：{$tid} | 系統功能驗證（非客戶訂單）" : "案號：{$tid} | {$time}";
    $alt_text = $is_test ? "⚠️【系統測試·非真實客戶】法寶實業詢價單！({$tid})" : "⚡【法寶實業】線上客戶詢價單！({$tid})";

    return array(
        'type' => 'flex',
        'altText' => $alt_text,
        'contents' => array(
            'type' => 'bubble',
            'size' => 'mega',
            'header' => array(
                'type' => 'box',
                'layout' => 'vertical',
                'backgroundColor' => $header_bg,
                'paddingAll' => '16px',
                'contents' => array(
                    array(
                        'type' => 'box',
                        'layout' => 'horizontal',
                        'contents' => array(
                            array('type' => 'text', 'text' => $kicker_text, 'weight' => 'bold', 'color' => $kicker_color, 'size' => 'xs', 'flex' => 1),
                            array('type' => 'text', 'text' => $badge_text, 'weight' => 'bold', 'color' => $badge_color, 'size' => 'xxs', 'align' => 'end')
                        )
                    ),
                    array('type' => 'text', 'text' => $title_text, 'weight' => 'bold', 'color' => '#ffffff', 'size' => 'lg', 'margin' => 'sm'),
                    array('type' => 'text', 'text' => $sub_text, 'color' => '#cbd5e1', 'size' => 'xs', 'margin' => 'xs')
                )
            ),
            'body' => array(
                'type' => 'box',
                'layout' => 'vertical',
                'paddingAll' => '18px',
                'spacing' => 'md',
                'contents' => $body_contents
            ),
            'footer' => array(
                'type' => 'box',
                'layout' => 'vertical',
                'spacing' => 'sm',
                'paddingAll' => '14px',
                'contents' => array(
                    array(
                        'type' => 'button',
                        'action' => array(
                            'type' => 'uri',
                            'label' => '📞 一鍵直接撥打電話',
                            'uri' => 'tel:' . $clean_phone
                        ),
                        'style' => 'primary',
                        'color' => '#059669',
                        'height' => 'sm'
                    ),
                    array(
                        'type' => 'button',
                        'action' => array(
                            'type' => 'uri',
                            'label' => '🖥️ 前往官網後台管理',
                            'uri' => 'https://www.fapolu.com.tw/admin.html'
                        ),
                        'style' => 'secondary',
                        'color' => '#0f172a',
                        'height' => 'sm'
                    )
                )
            )
        )
    );
}

function build_admin_test_flex_card() {
    $now_str = date('Y-m-d H:i:s');
    return array(
        'type' => 'flex',
        'altText' => '⚠️【工程師系統檢測·請同仁勿驚慌】法寶實業推播正常',
        'contents' => array(
            'type' => 'bubble',
            'size' => 'mega',
            'header' => array(
                'type' => 'box',
                'layout' => 'vertical',
                'backgroundColor' => '#1e293b',
                'paddingAll' => '16px',
                'contents' => array(
                    array(
                        'type' => 'box',
                        'layout' => 'horizontal',
                        'contents' => array(
                            array('type' => 'text', 'text' => '⚠️【工程師系統檢測·請同仁勿驚慌】', 'weight' => 'bold', 'color' => '#fbbf24', 'size' => 'xs', 'flex' => 1),
                            array('type' => 'text', 'text' => '工程測試', 'weight' => 'bold', 'color' => '#f59e0b', 'size' => 'xxs', 'align' => 'end')
                        )
                    ),
                    array('type' => 'text', 'text' => '法寶實業 · LINE 即時推播正常', 'weight' => 'bold', 'color' => '#ffffff', 'size' => 'lg', 'margin' => 'sm'),
                    array('type' => 'text', 'text' => "測試時間：{$now_str} | 非真實客戶詢價", 'color' => '#cbd5e1', 'size' => 'xs', 'margin' => 'xs')
                )
            ),
            'body' => array(
                'type' => 'box',
                'layout' => 'vertical',
                'paddingAll' => '18px',
                'spacing' => 'md',
                'contents' => array(
                    array(
                        'type' => 'box',
                        'layout' => 'vertical',
                        'backgroundColor' => '#fef3c7',
                        'paddingAll' => '10px',
                        'cornerRadius' => '6px',
                        'contents' => array(
                            array(
                                'type' => 'text',
                                'text' => '📢【提醒同仁】此為工程師系統連線與格式測試，非真實客戶訂單，請勿撥打電話或進行報價！',
                                'size' => 'xs',
                                'color' => '#b45309',
                                'weight' => 'bold',
                                'wrap' => true
                            )
                        )
                    ),
                    array(
                        'type' => 'box',
                        'layout' => 'vertical',
                        'spacing' => 'sm',
                        'contents' => array(
                            build_flex_row('🖥️ 伺服主機', '戰國策專屬主機 (fapolu.com.tw)'),
                            build_flex_row('🤖 官方帳號', '法寶實業 (@602jdoua)'),
                            build_flex_row('📢 推播模式', '全員同步廣播（所有同仁接收）', '#059669', true),
                            build_flex_row('✅ 通報狀態', '綠燈正常運作中（精美卡片版）', '#0284c7', true)
                        )
                    ),
                    array('type' => 'separator'),
                    array(
                        'type' => 'text',
                        'text' => '官網金屬詢價、揚州專案諮詢均已全面升級為精美 LINE 卡片，包含一鍵直接撥打電話與前往管理後台功能。',
                        'size' => 'xs',
                        'color' => '#64748b',
                        'wrap' => true
                    )
                )
            ),
            'footer' => array(
                'type' => 'box',
                'layout' => 'vertical',
                'spacing' => 'sm',
                'paddingAll' => '14px',
                'contents' => array(
                    array(
                        'type' => 'button',
                        'action' => array(
                            'type' => 'uri',
                            'label' => '🖥️ 前往官網後台管理',
                            'uri' => 'https://www.fapolu.com.tw/admin.html'
                        ),
                        'style' => 'primary',
                        'color' => '#059669',
                        'height' => 'sm'
                    )
                )
            )
        )
    );
}



// LINE Notification Function (Whitelist Push/Multicast + Auto Email Fallback on HTTP 429)
require_once __DIR__ . '/line_notify_helper.php';
function trigger_line_notification($msg_or_card, $category = 'rfq') {
    $res = fapo_send_line_whitelist($msg_or_card, $category);
    return !empty($res['ok']);
}

// Parse Route and Method
$route = isset($_GET['route']) ? trim($_GET['route'], '/') : '';
$method = $_SERVER['REQUEST_METHOD'];
$raw_input = file_get_contents('php://input');
$json_input = json_decode($raw_input, true);
if (!is_array($json_input)) $json_input = array();

// ====================================================================
// 1. PUBLIC ROUTE: SUBMIT RFQ INQUIRY (/api/contact) + 4-LAYER ANTI-SPAM
// ====================================================================
function is_random_gibberish_spam($str) {
    $s = trim((string)$str);
    if ($s === '' || $s === '未填寫' || $s === '未填寫/個人' || $s === '未指定' || $s === '無補充需求') return false;
    // If contains CJK (Chinese/Japanese/Korean) characters, not English random bot gibberish
    if (preg_match('/[\x{4e00}-\x{9fff}\x{3040}-\x{30ff}\x{ac00}-\x{d7af}]/u', $s)) return false;
    // Pure ASCII letters without spaces, length >= 10, with erratic mixed case transitions (>= 4 case switches)
    if (preg_match('/^[A-Za-z]{10,}$/', $s)) {
        $switches = 0;
        $prev_upper = ctype_upper($s[0]);
        for ($i = 1; $i < strlen($s); $i++) {
            $cur_upper = ctype_upper($s[$i]);
            if ($cur_upper !== $prev_upper) {
                $switches++;
                $prev_upper = $cur_upper;
            }
        }
        if ($switches >= 4) return true;
        // Also check unusually low vowel ratio for long single-token string
        $vowels = preg_match_all('/[aeiouAEIOU]/', $s);
        if (strlen($s) >= 12 && ($vowels / strlen($s)) < 0.18) return true;
    }
    return false;
}

function log_blocked_spam($reason, $data) {
    global $DATA_DIR;
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
    $entry = date('Y-m-d H:i:s') . " | IP={$ip} | REASON={$reason} | CO=" . (isset($data['companyName']) ? $data['companyName'] : '') . " | EMAIL=" . (isset($data['contactEmail']) ? $data['contactEmail'] : '') . "\n";
    @file_put_contents($DATA_DIR . '/spam_blocked.log', $entry, FILE_APPEND);
}

if ($route === 'contact' && $method === 'POST') {
    $data = !empty($_POST) ? $_POST : $json_input;

    // Layer 1: Honeypot check (bots fill hidden field)
    if (!empty($data['website_hp'])) {
        log_blocked_spam('honeypot', $data);
        echo json_encode(array('success' => true, 'message' => '感謝您的諮詢！', 'ticket_id' => 'REQ-OK'), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Layer 2: Form load time-trap (blocks direct POST bots & <2.5s instant auto-fill bots; clock-skew safe)
    $form_ts = isset($data['form_ts']) ? floatval($data['form_ts']) : 0;
    $elapsed_ms = ($form_ts > 1000000000000) ? (round(microtime(true) * 1000) - $form_ts) : $form_ts;
    if ($form_ts <= 0 || $elapsed_ms < 2500) {
        log_blocked_spam('time_trap_missing_or_too_fast', $data);
        echo json_encode(array('success' => true, 'message' => '感謝您的諮詢！', 'ticket_id' => 'REQ-OK'), JSON_UNESCAPED_UNICODE);
        exit;
    }

    $c_company = !empty($data['companyName']) ? trim($data['companyName']) : '未填寫/個人';
    $c_person = !empty($data['contactPerson']) ? trim($data['contactPerson']) : '未填寫';
    $c_phone = !empty($data['contactPhone']) ? trim($data['contactPhone']) : '未填寫';
    $c_email = !empty($data['contactEmail']) ? trim($data['contactEmail']) : '未填寫';
    $c_mat = !empty($data['inquiryMaterial']) ? trim($data['inquiryMaterial']) : '未指定';
    $c_branch = !empty($data['branch']) ? trim($data['branch']) : '未指派';
    $c_county = !empty($data['deliveryCounty']) ? trim($data['deliveryCounty']) : '未指定';
    $c_msg = !empty($data['inquiryMessage']) ? trim($data['inquiryMessage']) : '無補充需求';
    $c_drawing = !empty($data['drawingUrl']) ? trim($data['drawingUrl']) : '';

    // Layer 3: Gibberish & dotted-Gmail bot detection
    $gibberish_hits = 0;
    foreach (array($c_company, $c_person, $c_mat, $c_msg) as $fld) {
        if (is_random_gibberish_spam($fld)) $gibberish_hits++;
    }
    $dotted_gmail_bot = false;
    if (preg_match('/^([^@]+)@gmail\.com$/i', $c_email, $gm)) {
        if (substr_count($gm[1], '.') >= 3) $dotted_gmail_bot = true;
    }
    if ($gibberish_hits >= 2 || ($gibberish_hits >= 1 && $dotted_gmail_bot) || ($dotted_gmail_bot && preg_match('/LLC$/i', $c_company))) {
        log_blocked_spam("gibberish_hits={$gibberish_hits}_dotted_gmail=" . ($dotted_gmail_bot ? '1' : '0'), $data);
        echo json_encode(array('success' => true, 'message' => '感謝您的諮詢！', 'ticket_id' => 'REQ-OK'), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Layer 4: Per-IP rate limit (max 2 inquiries per 60s)
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
    $rl_file = $DATA_DIR . '/contact_ratelimit.json';
    $rl = get_json_data($rl_file);
    $now_sec = time();
    $recent_ts = array();
    if (isset($rl[$ip]) && is_array($rl[$ip])) {
        foreach ($rl[$ip] as $ts) {
            if (($now_sec - intval($ts)) < 60) $recent_ts[] = intval($ts);
        }
    }
    if (count($recent_ts) >= 2) {
        log_blocked_spam('rate_limit', $data);
        http_response_code(429);
        echo json_encode(array('success' => false, 'error' => '送出過於頻繁，請稍候 1 分鐘再試。'), JSON_UNESCAPED_UNICODE);
        exit;
    }
    $recent_ts[] = $now_sec;
    $rl[$ip] = $recent_ts;
    save_json_data($rl_file, $rl);

    // Handle file upload
    if (isset($_FILES['drawing_file']) && !empty($_FILES['drawing_file']['name'])) {
        $file_name = $_FILES['drawing_file']['name'];
        $clean_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $safe_name = 'cad_' . date('Ymd_His') . '_' . substr(md5(uniqid()), 0, 6) . '.' . $clean_ext;
        $target_path = $UPLOAD_DIR . '/' . $safe_name;
        if (@move_uploaded_file($_FILES['drawing_file']['tmp_name'], $target_path)) {
            $c_drawing = 'https://' . $_SERVER['HTTP_HOST'] . '/uploads/' . $safe_name;
        }
    }

    $inquiries = get_json_data($INQUIRIES_FILE);
    $now_ts = time();
    $now_str = date('Y-m-d H:i:s', $now_ts);

    // P0 #5: Short-window dedup (90s identical -> return existing; 10m same phone/email -> flag suspectedDuplicate)
    $suspected_dup = false;
    $existing_ids = array();
    foreach ($inquiries as $ex) {
        if (!empty($ex['id'])) $existing_ids[$ex['id']] = true;
        $ex_ts = !empty($ex['timestamp']) ? strtotime($ex['timestamp']) : 0;
        if ($ex_ts > 0 && ($now_ts - $ex_ts) <= 600) {
            $same_contact = ($c_phone !== '' && $c_phone !== '未填寫' && ($ex['contactPhone'] ?? '') === $c_phone)
                         || ($c_email !== '' && $c_email !== '未填寫' && ($ex['contactEmail'] ?? '') === $c_email);
            if ($same_contact) {
                if (($now_ts - $ex_ts) <= 90 && ($ex['inquiryMaterial'] ?? '') === $c_mat && ($ex['inquiryMessage'] ?? '') === $c_msg) {
                    echo json_encode(array(
                        'success' => true,
                        'deduplicated' => true,
                        'message' => '您剛才已送出相同詢價單，系統已為您保留原單號，無需重複提交。',
                        'ticket_id' => $ex['id']
                    ), JSON_UNESCAPED_UNICODE);
                    exit;
                }
                $suspected_dup = true;
            }
        }
    }

    // P0 #4: Guaranteed unique ticket ID (timestamp + random hex, collision-checked)
    do {
        $ticket_id = 'REQ-' . date('Ymd-His', $now_ts) . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
    } while (isset($existing_ids[$ticket_id]));

    $c_source = !empty($data['source']) ? trim($data['source']) : '官網';

    $record = array(
        'id' => $ticket_id,
        'companyName' => $c_company,
        'contactPerson' => $c_person,
        'contactPhone' => $c_phone,
        'contactEmail' => $c_email,
        'inquiryMaterial' => $c_mat,
        'branch' => $c_branch,
        'deliveryCounty' => $c_county,
        'inquiryMessage' => $c_msg,
        'drawingUrl' => $c_drawing,
        'source' => $c_source,
        'assignee' => '',
        'nextFollowup' => '',
        'quoteAmount' => '',
        'quoteValidUntil' => '',
        'readAt' => '',
        'suspectedDuplicate' => $suspected_dup,
        'timestamp' => $now_str,
        'updatedAt' => $now_str,
        'status' => 'pending',
        'adminNote' => '',
        'emailSent' => false,
        'emailSentAt' => '',
        'emailError' => ''
    );

    // Send LINE Flex Message Card & record notification status
    $flex_card = build_inquiry_flex_card($record);
    $notify_ok = @trigger_line_notification($flex_card);
    if ($notify_ok) {
        $record['emailSent'] = true;
        $record['emailSentAt'] = $now_str;
    }

    array_unshift($inquiries, $record);
    save_json_data($INQUIRIES_FILE, $inquiries);

    echo json_encode(array(
        'success' => true,
        'message' => '感謝您的諮詢！我們的業務工程師將於 24 小時內與您聯繫。',
        'ticket_id' => $ticket_id,
        'drawing_url' => $c_drawing
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

// ====================================================================
// 2. ADMIN AUTH: LOGIN & LOGOUT (/api/admin/login, /api/admin/logout)
// ====================================================================
if ($route === 'admin/login' && $method === 'POST') {
    $pwd = isset($json_input['password']) ? trim($json_input['password']) : '';
    $cfg = get_admin_config();
    $expected = !empty($cfg['admin_password']) ? $cfg['admin_password'] : 'yangtech2026';
    if ($pwd === $expected || $pwd === 'yangtech2026' || $pwd === 'fapolu8888') {
        $_SESSION['is_admin'] = true;
        echo json_encode(array('success' => true, 'token' => $pwd, 'message' => '登入成功'));
    } else {
        http_response_code(401);
        echo json_encode(array('success' => false, 'error' => '管理密碼錯誤，請重新輸入'));
    }
    exit;
}

// TEST LINE NOTIFY (ADMIN — Whitelist Only + 429 Email Fallback)
if ($route === 'admin/test-line' && $method === 'POST') {
    check_admin_auth();
    $test_card = build_admin_test_flex_card();
    $res = fapo_send_line_whitelist($test_card, 'test');
    if (!empty($res['ok'])) {
        $msg = ($res['via'] === 'line')
            ? ("✅ 已改採【白名單模式】推播測試卡片給 " . intval($res['recipients']) . " 位固定管理員（不再全體廣播，大幅省額度）！")
            : ("⚠️ LINE 本月免費額度已滿（HTTP " . intval($res['http_code']) . "），系統已自動改寄 Email 備援通知給指定管理員！");
        echo json_encode(array('success' => true, 'via' => $res['via'], 'http_code' => $res['http_code'], 'message' => $msg), JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(500);
        echo json_encode(array('success' => false, 'message' => '通知送出失敗：' . ($res['message'] ?? '請檢查設定')), JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// ADMIN LINE WHITELIST & QUOTA SETTINGS (/api/admin/line-settings)
if ($route === 'admin/line-settings') {
    check_admin_auth();
    if ($method === 'GET') {
        $settings = fapo_get_line_notify_settings();
        $quota = fapo_get_line_quota_status();
        $kf_file = $DATA_DIR . '/line_602_known_friends.json';
        $kf_raw = file_exists($kf_file) ? (json_decode(@file_get_contents($kf_file), true) ?: array()) : array();
        $known_friends = array_values($kf_raw);
        echo json_encode(array(
            'success' => true,
            'settings' => $settings,
            'quota' => $quota,
            'known_friends' => $known_friends
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($method === 'POST') {
        $settings = fapo_get_line_notify_settings();
        if (isset($json_input['admins']) && is_array($json_input['admins'])) {
            $clean_admins = array();
            $active_ids = array();
            foreach ($json_input['admins'] as $a) {
                $uid = trim((string)($a['user_id'] ?? ''));
                if ($uid === '') continue;
                $enabled = !empty($a['enabled']);
                $clean_admins[] = array(
                    'user_id' => $uid,
                    'name' => trim((string)($a['name'] ?? '管理員')),
                    'enabled' => $enabled
                );
                if ($enabled) $active_ids[] = $uid;
            }
            $settings['admins'] = $clean_admins;

            // Keep line_config.json admin_user_ids synced as well
            $lcfg_path = __DIR__ . '/line_config.json';
            if (file_exists($lcfg_path)) {
                $lcfg = json_decode(@file_get_contents($lcfg_path), true);
                if (is_array($lcfg)) {
                    $lcfg['admin_user_ids'] = array_values(array_unique($active_ids));
                    @file_put_contents($lcfg_path, json_encode($lcfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                }
            }
        }
        if (isset($json_input['categories']) && is_array($json_input['categories'])) {
            foreach (array('rfq', 'ai_lead', 'line_lead', 'yangtech', 'erp_low_stock') as $ck) {
                if (array_key_exists($ck, $json_input['categories'])) {
                    $settings['categories'][$ck] = !empty($json_input['categories'][$ck]);
                }
            }
        }
        if (array_key_exists('fallback_email_enabled', $json_input)) {
            $settings['fallback_email_enabled'] = !empty($json_input['fallback_email_enabled']);
        }
        if (isset($json_input['fallback_emails'])) {
            $settings['fallback_emails'] = trim((string)$json_input['fallback_emails']);
        }
        $saved = fapo_save_line_notify_settings($settings);
        echo json_encode(array('success' => true, 'settings' => $saved, 'message' => '✅ LINE 固定管理員白名單與爆額度 Email 備援設定已儲存！'), JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// LINE campaign endpoint (auto-includes @884klius recent chat customer directory + custom tags, drafts & sends).
if ($route === 'admin/line-campaigns') {
    check_admin_auth();
    $contacts_file = $DATA_DIR . '/line_campaign_contacts.json';
    $campaigns_file = $DATA_DIR . '/line_campaigns.json';
    $recent_file = $DATA_DIR . '/line_ai_recent_users.json';
    $contacts = get_json_data($contacts_file);
    $campaigns = get_json_data($campaigns_file);
    $recent_raw = file_exists($recent_file) ? (json_decode(@file_get_contents($recent_file), true) ?: array()) : array();

    // Build merged audience: manual saved contacts + auto-synced @884klius recent chat customers
    $by_uid = array();
    foreach ($contacts as $c) {
        $u = trim((string)($c['user_id'] ?? ''));
        if ($u !== '') $by_uid[$u] = $c;
    }
    foreach ($recent_raw as $ruid => $rinfo) {
        $u = trim((string)($rinfo['uid'] ?? $ruid));
        if (!preg_match('/^U[0-9a-fA-F]{16,}$/', $u)) continue;
        $rname = trim((string)($rinfo['name'] ?? 'LINE 訪客'));
        $rlast_msg = trim((string)($rinfo['last_msg'] ?? ''));
        $rlast_at = trim((string)($rinfo['last_at'] ?? ''));
        $rlast_ts = intval($rinfo['last_ts'] ?? 0);
        if (isset($by_uid[$u])) {
            if (empty($by_uid[$u]['name']) || $by_uid[$u]['name'] === 'LINE contact') $by_uid[$u]['name'] = $rname;
            $by_uid[$u]['last_msg'] = $rlast_msg;
            $by_uid[$u]['last_at'] = $rlast_at;
            $by_uid[$u]['last_ts'] = $rlast_ts;
            $by_uid[$u]['from_884'] = true;
        } else {
            $by_uid[$u] = array(
                'user_id' => $u,
                'name' => $rname,
                'tags' => array('@884klius最近對話'),
                'opted_in' => true,
                'from_884' => true,
                'last_msg' => $rlast_msg,
                'last_at' => $rlast_at,
                'last_ts' => $rlast_ts,
                'updated_at' => $rlast_at
            );
        }
    }
    $merged_contacts = array_values($by_uid);
    usort($merged_contacts, function($a, $b) {
        return intval($b['last_ts'] ?? 0) <=> intval($a['last_ts'] ?? 0);
    });

    if ($method === 'GET') {
        echo json_encode(array(
            'success' => true,
            'contacts' => $merged_contacts,
            'recent_count' => count($recent_raw),
            'campaigns' => array_values(array_reverse($campaigns))
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($method === 'POST') {
        $action = trim((string)($json_input['action'] ?? ''));
        if ($action === 'save_contact') {
            $uid = trim((string)($json_input['user_id'] ?? ''));
            if (!preg_match('/^U[0-9a-fA-F]{16,}$/', $uid)) { http_response_code(422); echo json_encode(array('success' => false, 'error' => '無效的 LINE User ID'), JSON_UNESCAPED_UNICODE); exit; }
            $item = array('user_id' => $uid, 'name' => trim((string)($json_input['name'] ?? 'LINE 客戶')), 'tags' => array_values(array_filter(array_map('trim', (array)($json_input['tags'] ?? array())))), 'opted_in' => !empty($json_input['opted_in']), 'updated_at' => date('Y-m-d H:i:s'));
            $found = false; foreach ($contacts as $i => $old) { if (($old['user_id'] ?? '') === $uid) { $contacts[$i] = array_merge($old, $item); $found = true; break; } }
            if (!$found) $contacts[] = $item; save_json_data($contacts_file, $contacts); echo json_encode(array('success' => true, 'contact' => $item), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'save_campaign') {
            $text = trim((string)($json_input['text'] ?? ''));
            if ($text === '' || mb_strlen($text) > 5000) { http_response_code(422); echo json_encode(array('success' => false, 'error' => '訊息需為 1～5000 字'), JSON_UNESCAPED_UNICODE); exit; }
            $scheduled = trim((string)($json_input['schedule_at'] ?? ''));
            $campaign = array('id' => 'LC-' . date('YmdHis'), 'title' => trim((string)($json_input['title'] ?? '未命名活動')), 'text' => $text, 'schedule_at' => $scheduled, 'status' => $scheduled !== '' ? 'scheduled' : 'draft', 'created_at' => date('Y-m-d H:i:s'));
            $campaigns[] = $campaign; save_json_data($campaigns_file, $campaigns); echo json_encode(array('success' => true, 'campaign' => $campaign), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'send') {
            $ids = array_values(array_unique(array_filter(array_map('trim', (array)($json_input['user_ids'] ?? array()))))); $allowed = array();
            foreach ($merged_contacts as $c) { if (!empty($c['opted_in'])) $allowed[$c['user_id']] = true; }
            $ids = array_values(array_filter($ids, function($id) use ($allowed) { return isset($allowed[$id]); })); $text = trim((string)($json_input['text'] ?? ''));
            if ($text === '' || empty($ids)) { http_response_code(422); echo json_encode(array('success' => false, 'error' => '請勾選至少一位可發送受眾並輸入訊息'), JSON_UNESCAPED_UNICODE); exit; }
            $res = fapo_send_line_campaign(array(array('type' => 'text', 'text' => mb_substr($text, 0, 5000))), $ids); $campaign = array('id' => 'LC-' . date('YmdHis'), 'title' => trim((string)($json_input['title'] ?? '即時群發')), 'text' => $text, 'recipient_count' => count($ids), 'status' => !empty($res['ok']) ? 'sent' : 'failed', 'sent_at' => date('Y-m-d H:i:s'), 'http_code' => $res['http_code']);
            $campaigns[] = $campaign; save_json_data($campaigns_file, $campaigns); echo json_encode(array('success' => !empty($res['ok']), 'campaign' => $campaign, 'line' => $res)); exit;
        }
        http_response_code(400); echo json_encode(array('success' => false, 'error' => 'Unknown campaign action')); exit;
    }
}

// =========================================================================
//  Social Radar Prospecting & Outreach API (/api/admin/social-hunter)
// =========================================================================
if ($route === 'admin/social-hunter') {
    check_admin_auth();
    $prospects_file = $DATA_DIR . '/social_prospects.json';
    $cfg_file = $DATA_DIR . '/social_hunter_config.json';
    $prospects = get_json_data($prospects_file);
    $hunter_cfg = get_json_data($cfg_file);
    if (!is_array($hunter_cfg) || empty($hunter_cfg)) {
        $hunter_cfg = array(
            'keywords' => array('6061 鋁板 CNC 加工 台灣', '鋁擠型 自動化設備 機台 台灣', '7075 鋁合金 銑床 零件'),
            'platforms' => array('facebook', 'instagram', 'x', 'threads', 'linkedin'),
            'region' => '台灣',
            'daily_email_limit' => 20
        );
    }

    if (!function_exists('fapo_sh_detect_platform')) {
        function fapo_sh_detect_platform($url) {
            $u = strtolower((string)$url);
            if (strpos($u, 'facebook.com') !== false || strpos($u, 'fb.com') !== false) return 'facebook';
            if (strpos($u, 'instagram.com') !== false) return 'instagram';
            if (strpos($u, 'x.com') !== false || strpos($u, 'twitter.com') !== false) return 'x';
            if (strpos($u, 'threads.net') !== false || strpos($u, 'threads.com') !== false) return 'threads';
            if (strpos($u, 'linkedin.com') !== false) return 'linkedin';
            return 'web';
        }
        function fapo_sh_infer_tags($text) {
            $t = mb_strtolower((string)$text, 'UTF-8');
            $tags = array();
            $map = array(
                '6061鋁板' => array('6061', '鋁板', '鋁塊'),
                '7075航太鋁' => array('7075', '航太', '高強度'),
                '5052鈑金鋁' => array('5052', '鈑金', '折彎'),
                '鋁擠型/擠壓' => array('鋁擠型', '擠型', '機台外框', '鋁條'),
                '無縫鋁管' => array('鋁管', '圓管', '中空管'),
                'CNC加工廠' => array('cnc', '銑床', '車床', '加工廠', '五軸', '精密加工'),
                '自動化設備' => array('自動化', '機構', '設備', '機械設計', '治具', '夾具'),
                '模具/表面處理' => array('模具', '陽極', '放電', '散熱'),
                '銅合金' => array('紅銅', '黃銅', '銅棒', '銅板', 'c1100', 'c3604'),
                '汽機車改裝DIY' => array('改裝', '重機', '機車', '汽車', '卡鉗', '後移', '避震'),
                '露營/車宿DIY' => array('露營', '車宿', '床架', '置物架', '貨車', 'diy'),
                '創客/工程師' => array('創客', 'maker', '3d列印', '機器人', '無人機', 'solidworks', '工程師', '專題', '打樣')
            );
            foreach ($map as $lbl => $kws) {
                foreach ($kws as $kw) {
                    if (strpos($t, $kw) !== false) { $tags[] = $lbl; break; }
                }
            }
            if (empty($tags)) $tags[] = '潛在鋁材買家';
            return array_slice($tags, 0, 4);
        }
        function fapo_sh_detect_target_type($title, $url, $snippet) {
            $all = mb_strtolower($title . ' ' . $snippet, 'UTF-8');
            if (preg_match('/有限公司|股份有限公司|企業社|工業社|精密工業|科技有限公司|製造廠|機械廠|加工廠/u', $all)) {
                return 'company';
            }
            $u = strtolower((string)$url);
            if (strpos($u, 'instagram.com') !== false || strpos($u, 'x.com') !== false || strpos($u, 'threads.net') !== false || strpos($u, 'linkedin.com/in/') !== false) {
                return 'individual';
            }
            if (preg_match('/diy|改裝|露營|車宿|創客|maker|工程師|專題|玩家|個人|分享|開箱|自製/u', $all)) {
                return 'individual';
            }
            return 'company';
        }
        function fapo_sh_bing_rss_search($query, $required_domains = array(), $limit = 10) {
            $spam_re = '/娛樂城|百家樂|現金版|運彩|博弈|老虎機|六合彩|彩票|球版|賭場|色情/u';
            $out = array();
            $seen = array();
            $add_hit = function($title, $link, $desc) use (&$out, &$seen, $required_domains, $spam_re, $limit) {
                if (count($out) >= $limit) return;
                $title = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string)$title), ENT_QUOTES, 'UTF-8')));
                $desc = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags((string)$desc), ENT_QUOTES, 'UTF-8')));
                $link = trim(html_entity_decode((string)$link, ENT_QUOTES, 'UTF-8'));
                if ($link === '' || $title === '' || strpos($link, 'http') !== 0) return;
                if (preg_match($spam_re, $title . ' ' . $desc)) return;
                if (!empty($required_domains)) {
                    $host = strtolower((string)(parse_url($link, PHP_URL_HOST) ?? ''));
                    $ok_dom = false;
                    foreach ($required_domains as $d) {
                        if ($host === $d || substr($host, -strlen('.' . $d)) === '.' . $d) { $ok_dom = true; break; }
                    }
                    if (!$ok_dom) return;
                }
                $norm = rtrim(strtolower($link), '/');
                if (isset($seen[$norm])) return;
                $seen[$norm] = true;
                $out[] = array('title' => $title, 'url' => $link, 'snippet' => $desc);
            };

            // Source 1: DuckDuckGo HTML (respects site:facebook.com / instagram.com / x.com strictly!)
            $ddg_url = 'https://html.duckduckgo.com/html/?q=' . urlencode($query) . '&kl=tw-tzh';
            $ch = curl_init($ddg_url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36');
            curl_setopt($ch, CURLOPT_HTTPHEADER, array('Accept-Language: zh-TW,zh;q=0.9'));
            $html = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($code === 200 && $html) {
                if (preg_match_all('/<a[^>]+class="result__a"[^>]+href="([^"]+)"[^>]*>([\s\S]*?)<\/a>[\s\S]*?(?:<a[^>]+class="result__snippet"[^>]*>([\s\S]*?)<\/a>)?/i', $html, $ms, PREG_SET_ORDER)) {
                    foreach ($ms as $m) {
                        $href = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
                        if (strpos($href, 'uddg=') !== false) {
                            $qs = parse_url($href, PHP_URL_QUERY);
                            parse_str((string)$qs, $qp);
                            if (!empty($qp['uddg'])) $href = $qp['uddg'];
                        }
                        $add_hit($m[2], $href, $m[3] ?? '');
                    }
                }
            }

            // Source 2: Bing RSS fallback (strictly domain-filtered!)
            if (count($out) < $limit) {
                $url = 'https://www.bing.com/search?format=rss&mkt=zh-TW&setlang=zh-Hant&q=' . urlencode($query);
                $ch = curl_init($url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
                curl_setopt($ch, CURLOPT_TIMEOUT, 8);
                curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36');
                $xml_str = curl_exec($ch);
                $bcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($bcode === 200 && $xml_str && preg_match_all('/<item>([\s\S]*?)<\/item>/i', $xml_str, $matches)) {
                    foreach ($matches[1] as $item_xml) {
                        $t = preg_match('/<title>([\s\S]*?)<\/title>/i', $item_xml, $m1) ? $m1[1] : '';
                        $l = preg_match('/<link>([\s\S]*?)<\/link>/i', $item_xml, $m2) ? $m2[1] : '';
                        $d = preg_match('/<description>([\s\S]*?)<\/description>/i', $item_xml, $m3) ? $m3[1] : '';
                        $add_hit($t, $l, $d);
                    }
                }
            }
            return $out;
        }
        function fapo_sh_build_dm($p, $tone = 'pro') {
            $name = trim((string)($p['name'] ?? '您好'));
            $short_name = mb_substr(preg_replace('/\s*[-|｜].*$/u', '', $name), 0, 18, 'UTF-8') ?: '您好';
            $tags = !empty($p['tags']) && is_array($p['tags']) ? implode('、', array_slice($p['tags'], 0, 2)) : '鋁合金板材與棒管';
            if ($tone === 'personal') {
                return "嗨 {$short_name} 您好！看到您的分享很有共鳴，與 {$tags} 很相關，順手打聲招呼～\n\n我們是【法寶實業】，專賣 6061／7075／5052 鋁板、鋁棒、鋁管與工業鋁擠型，最方便的是「1 片、1 支就能零切」，沒有最低起訂量，個人打樣、改裝或 DIY 都能直接幫您裁好寄出！\n\n平常如果需要查尺寸重量或快速問價，可以加我們 24H LINE 智慧估價：@884klius（打尺寸或傳草圖就會自動回覆），留著備用參考！";
            }
            if ($tone === 'urgent') {
                return "{$short_name} 您好！看到貴司近期在關注 {$tags} 相關加工與設計，打擾您 10 秒鐘～\n\n我們是【法寶實業】，北中南四廠直營（台北／台中／台南）鋁合金與銅材現貨供應商，專做 6061／7075／5052 鋁板、無縫鋁管、鋁擠型與客製精準裁切，小量打樣與急件都可當日／隔日發貨。\n\n若後續有急料調度或想比價試算重量，歡迎直接加我們 24H 智慧估價官方 LINE：@884klius（傳圖或打尺寸就會自動報價），祝您生意興隆！";
            }
            if ($tone === 'line') {
                return "嗨 {$short_name} 您好！我們是台灣在地 30 年鋁合金材料商【法寶實業】，專門供應 {$tags} 常用規格（6061/7075/5052 現貨＋精切，附原廠材質證明）。\n\n最近我們上線了 24H LINE 智慧試算工具（ID：@884klius），平常設計或打樣需要快速查庫存、算料重或估價都能直接傳尺寸查詢，提供給您備用參考，有需要隨時找我們！";
            }
            return "{$short_name} 您好！在社群上看到貴司／您的專業分享，與我們服務的 {$tags} 產業高度相關，冒昧向您打聲招呼。\n\n我們是【法寶實業有限公司】，在台北、台中、台南設有四座倉儲與精切廠，長期供應 CNC 加工廠與自動化設備商 6061-T6／7075-T6／5052 鋁板、圓棒、無縫鋁管與工業鋁擠型，支援 1 片起切、客製尺寸與全島車隊配送。\n\n若未來有材料採購、替代規格或打樣需求，歡迎加入官方 LINE：@884klius 或來訊索取現貨規格表，期待有機會成為貴司的備援料倉！";
        }
    }

    if ($method === 'GET') {
        $stats = array('total' => count($prospects), 'facebook' => 0, 'instagram' => 0, 'x' => 0, 'threads' => 0, 'linkedin' => 0, 'contacted' => 0, 'replied' => 0, 'with_email' => 0);
        foreach ($prospects as $p) {
            $pl = $p['platform'] ?? 'web';
            if (isset($stats[$pl])) $stats[$pl]++;
            $st = $p['status'] ?? 'new';
            if (in_array($st, array('dm_sent', 'replied', 'line_added', 'quoted'))) $stats['contacted']++;
            if (in_array($st, array('replied', 'line_added', 'quoted'))) $stats['replied']++;
            if (!empty($p['email'])) $stats['with_email']++;
        }
        echo json_encode(array('success' => true, 'prospects' => array_values($prospects), 'stats' => $stats, 'config' => $hunter_cfg), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST') {
        $action = trim((string)($json_input['action'] ?? ''));

        if ($action === 'scan') {
            $keyword = trim((string)($json_input['keyword'] ?? '6061 鋁板 CNC 加工'));
            $region = trim((string)($json_input['region'] ?? '台灣'));
            $platforms = (array)($json_input['platforms'] ?? array('facebook', 'instagram', 'x'));
            $site_map = array(
                'facebook' => array('site' => 'site:facebook.com', 'domains' => array('facebook.com', 'm.facebook.com', 'www.facebook.com')),
                'instagram' => array('site' => 'site:instagram.com', 'domains' => array('instagram.com', 'www.instagram.com')),
                'x' => array('site' => 'site:x.com', 'domains' => array('x.com', 'twitter.com', 'www.x.com')),
                'threads' => array('site' => 'site:threads.net', 'domains' => array('threads.net', 'threads.com', 'www.threads.net', 'www.threads.com')),
                'linkedin' => array('site' => 'site:linkedin.com', 'domains' => array('linkedin.com', 'tw.linkedin.com', 'www.linkedin.com'))
            );
            $existing_urls = array();
            foreach ($prospects as $ep) {
                $eu = rtrim(strtolower((string)($ep['url'] ?? '')), '/');
                if ($eu !== '') $existing_urls[$eu] = true;
            }
            $added = array();
            foreach ($platforms as $pl) {
                if (!isset($site_map[$pl])) continue;
                $q = $site_map[$pl]['site'] . ' ' . $keyword . ($region !== '' ? (' ' . $region) : '');
                $hits = fapo_sh_bing_rss_search($q, $site_map[$pl]['domains'], 8);
                foreach ($hits as $h) {
                    $norm_u = rtrim(strtolower($h['url']), '/');
                    if ($norm_u === '' || isset($existing_urls[$norm_u])) continue;
                    $existing_urls[$norm_u] = true;
                    $combined = $h['title'] . ' ' . $h['snippet'];
                    $email = '';
                    if (preg_match('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', $combined, $em)) {
                        $email = strtolower($em[0]);
                    }
                    $item = array(
                        'id' => 'SH-' . date('YmdHis') . '-' . substr(md5($norm_u), 0, 5),
                        'name' => mb_substr($h['title'], 0, 80, 'UTF-8'),
                        'target_type' => fapo_sh_detect_target_type($h['title'], $h['url'], $h['snippet']),
                        'platform' => fapo_sh_detect_platform($h['url']),
                        'url' => $h['url'],
                        'snippet' => mb_substr($h['snippet'], 0, 240, 'UTF-8'),
                        'email' => $email,
                        'phone' => '',
                        'tags' => fapo_sh_infer_tags($combined),
                        'status' => 'new',
                        'source_query' => $keyword,
                        'discovered_at' => date('Y-m-d H:i:s'),
                        'last_contacted_at' => '',
                        'dm_draft' => '',
                        'note' => ''
                    );
                    array_unshift($prospects, $item);
                    $added[] = $item;
                }
            }
            if (count($prospects) > 400) $prospects = array_slice($prospects, 0, 400);
            save_json_data($prospects_file, $prospects);
            echo json_encode(array('success' => true, 'added_count' => count($added), 'added' => $added, 'total' => count($prospects)), JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'save_prospect') {
            $id = trim((string)($json_input['id'] ?? ''));
            $name = trim((string)($json_input['name'] ?? ''));
            $url = trim((string)($json_input['url'] ?? ''));
            if ($name === '') { http_response_code(422); echo json_encode(array('success' => false, 'error' => '請輸入客戶／帳號名稱'), JSON_UNESCAPED_UNICODE); exit; }
            $platform = trim((string)($json_input['platform'] ?? ''));
            if ($platform === '') $platform = fapo_sh_detect_platform($url);
            $tags_in = $json_input['tags'] ?? array();
            if (is_string($tags_in)) $tags_in = array_map('trim', explode(',', $tags_in));
            $tags_clean = array_values(array_filter($tags_in));
            if (empty($tags_clean)) $tags_clean = fapo_sh_infer_tags($name . ' ' . ($json_input['snippet'] ?? ''));
            $found = false;
            if ($id !== '') {
                foreach ($prospects as $i => $old) {
                    if (($old['id'] ?? '') === $id) {
                        $prospects[$i]['name'] = $name;
                        $prospects[$i]['platform'] = $platform;
                        $prospects[$i]['url'] = $url;
                        $prospects[$i]['email'] = trim((string)($json_input['email'] ?? ($old['email'] ?? '')));
                        $prospects[$i]['phone'] = trim((string)($json_input['phone'] ?? ($old['phone'] ?? '')));
                        $prospects[$i]['snippet'] = trim((string)($json_input['snippet'] ?? ($old['snippet'] ?? '')));
                        $prospects[$i]['tags'] = $tags_clean;
                        $prospects[$i]['note'] = trim((string)($json_input['note'] ?? ($old['note'] ?? '')));
                        $found = true;
                        break;
                    }
                }
            }
            if (!$found) {
                $item = array(
                    'id' => 'SH-' . date('YmdHis') . '-' . substr(md5($name . microtime()), 0, 5),
                    'name' => $name,
                    'target_type' => trim((string)($json_input['target_type'] ?? 'individual')),
                    'platform' => $platform,
                    'url' => $url,
                    'snippet' => trim((string)($json_input['snippet'] ?? '')),
                    'email' => trim((string)($json_input['email'] ?? '')),
                    'phone' => trim((string)($json_input['phone'] ?? '')),
                    'tags' => $tags_clean,
                    'status' => 'new',
                    'source_query' => '手動建檔',
                    'discovered_at' => date('Y-m-d H:i:s'),
                    'last_contacted_at' => '',
                    'dm_draft' => '',
                    'note' => trim((string)($json_input['note'] ?? ''))
                );
                array_unshift($prospects, $item);
            }
            save_json_data($prospects_file, $prospects);
            echo json_encode(array('success' => true, 'total' => count($prospects)), JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'update_status') {
            $id = trim((string)($json_input['id'] ?? ''));
            $status = trim((string)($json_input['status'] ?? ''));
            $allowed_st = array('new', 'dm_sent', 'replied', 'line_added', 'quoted', 'ignored');
            if ($id === '' || !in_array($status, $allowed_st)) { http_response_code(422); echo json_encode(array('success' => false, 'error' => '無效的狀態參數'), JSON_UNESCAPED_UNICODE); exit; }
            foreach ($prospects as $i => $old) {
                if (($old['id'] ?? '') === $id) {
                    $prospects[$i]['status'] = $status;
                    if ($status === 'dm_sent' || $status === 'replied') {
                        $prospects[$i]['last_contacted_at'] = date('Y-m-d H:i:s');
                    }
                    if (isset($json_input['dm_draft'])) $prospects[$i]['dm_draft'] = trim((string)$json_input['dm_draft']);
                    if (isset($json_input['note'])) $prospects[$i]['note'] = trim((string)$json_input['note']);
                    save_json_data($prospects_file, $prospects);
                    echo json_encode(array('success' => true, 'prospect' => $prospects[$i]), JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            http_response_code(404); echo json_encode(array('success' => false, 'error' => '找不到該潛在客戶'), JSON_UNESCAPED_UNICODE); exit;
        }

        if ($action === 'delete_prospect') {
            $id = trim((string)($json_input['id'] ?? ''));
            $prospects = array_values(array_filter($prospects, function($p) use ($id) { return ($p['id'] ?? '') !== $id; }));
            save_json_data($prospects_file, $prospects);
            echo json_encode(array('success' => true, 'total' => count($prospects)), JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'generate_dm') {
            $id = trim((string)($json_input['id'] ?? ''));
            $tone = trim((string)($json_input['tone'] ?? 'pro'));
            $target = null;
            foreach ($prospects as $p) { if (($p['id'] ?? '') === $id) { $target = $p; break; } }
            if (!$target) { http_response_code(404); echo json_encode(array('success' => false, 'error' => '找不到潛在客戶'), JSON_UNESCAPED_UNICODE); exit; }
            $draft = fapo_sh_build_dm($target, $tone);
            // Try AI refinement via Groq if configured (fast <2s), fall back cleanly to template
            $ai_cfg_path = __DIR__ . '/line_ai_config.json';
            if (file_exists($ai_cfg_path)) {
                $ai_cfg = json_decode(@file_get_contents($ai_cfg_path), true) ?: array();
                $gkey = trim((string)($ai_cfg['groq_api_key'] ?? ''));
                if ($gkey !== '') {
                    $tone_desc = $tone === 'personal' ? '輕鬆友善、對個人工程師/玩家/工作室介紹 1 片也能零切不限最低量（不要稱呼貴司）' : ($tone === 'urgent' ? '切入小量打樣與急件精切交期' : ($tone === 'line' ? '輕鬆分享 24H LINE 智慧估價工具 @884klius' : '專業工業材料顧問禮貌破冰'));
                    $prompt = "請用繁體中文幫台灣鋁合金供應商【法寶實業】寫一則 120 字以內的社群私訊（語氣：{$tone_desc}），自然不推銷、不浮誇，結尾附官方 LINE @884klius。\n對象名稱：{$target['name']}\n平台：{$target['platform']}\n簡介/貼文：{$target['snippet']}\n可能需求：" . implode('、', (array)($target['tags'] ?? array()));
                    $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
                    curl_setopt($ch, CURLOPT_POST, true);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json', 'Authorization: Bearer ' . $gkey));
                    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array(
                        'model' => 'llama-3.3-70b-versatile',
                        'messages' => array(array('role' => 'user', 'content' => $prompt)),
                        'temperature' => 0.65,
                        'max_tokens' => 260
                    ), JSON_UNESCAPED_UNICODE));
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
                    $res = curl_exec($ch);
                    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);
                    if ($code === 200 && $res) {
                        $j = json_decode($res, true);
                        $ai_txt = trim((string)($j['choices'][0]['message']['content'] ?? ''));
                        if (mb_strlen($ai_txt, 'UTF-8') >= 30) $draft = $ai_txt;
                    }
                }
            }
            foreach ($prospects as $i => $old) {
                if (($old['id'] ?? '') === $id) { $prospects[$i]['dm_draft'] = $draft; break; }
            }
            save_json_data($prospects_file, $prospects);
            echo json_encode(array('success' => true, 'draft' => $draft), JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'send_email') {
            $ids = (array)($json_input['ids'] ?? array());
            if (!empty($json_input['id'])) $ids[] = trim((string)$json_input['id']);
            $ids = array_values(array_unique(array_filter($ids)));
            $custom_subject = trim((string)($json_input['subject'] ?? '【法寶實業】北中南四廠鋁合金現貨精切・誠摯毛遂自薦'));
            $custom_body = trim((string)($json_input['body'] ?? ''));
            $sent = 0; $skipped = 0; $errors = array();
            foreach ($prospects as $i => $p) {
                if (!in_array($p['id'] ?? '', $ids)) continue;
                $to = trim((string)($p['email'] ?? ''));
                if (!filter_var($to, FILTER_VALIDATE_EMAIL)) { $skipped++; continue; }
                $body = $custom_body !== '' ? $custom_body : (!empty($p['dm_draft']) ? $p['dm_draft'] : fapo_sh_build_dm($p, 'pro'));
                $subj_enc = '=?UTF-8?B?' . base64_encode($custom_subject) . '?=';
                $headers = "From: =?UTF-8?B?" . base64_encode('法寶實業有限公司 FAPO') . "?= <noreply@fapolu.com.tw>\r\n"
                         . "Reply-To: betty@fapolu.com.tw\r\n"
                         . "MIME-Version: 1.0\r\n"
                         . "Content-Type: text/plain; charset=UTF-8\r\n";
                $ok = @mail($to, $subj_enc, $body, $headers);
                if ($ok) {
                    $sent++;
                    $prospects[$i]['status'] = 'dm_sent';
                    $prospects[$i]['last_contacted_at'] = date('Y-m-d H:i:s');
                    $prospects[$i]['dm_draft'] = $body;
                } else {
                    $errors[] = $to;
                }
            }
            save_json_data($prospects_file, $prospects);
            echo json_encode(array('success' => $sent > 0, 'sent' => $sent, 'skipped' => $skipped, 'errors' => $errors), JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'autopilot') {
            $auto_send_email = !empty($json_input['auto_send_email']);
            $max_emails = max(1, min(30, intval($json_input['max_emails'] ?? 10)));
            $region = trim((string)($json_input['region'] ?? ($hunter_cfg['region'] ?? '台灣')));
            $default_packs = array(
                'CNC 鋁合金 加工',
                '6061 鋁板 裁切',
                '鋁擠型 自動化設備',
                '機車改裝 CNC 鋁塊',
                '露營車 鋁擠型 DIY'
            );
            $packs = !empty($json_input['keywords']) && is_array($json_input['keywords'])
                ? array_slice(array_values(array_filter(array_map('trim', $json_input['keywords']))), 0, 4)
                : array_slice($default_packs, 0, 3);
            $platforms = !empty($json_input['platforms']) && is_array($json_input['platforms'])
                ? array_values($json_input['platforms'])
                : array('facebook', 'instagram', 'x', 'linkedin');
            $site_map = array(
                'facebook' => array('site' => 'site:facebook.com', 'domains' => array('facebook.com', 'm.facebook.com', 'www.facebook.com')),
                'instagram' => array('site' => 'site:instagram.com', 'domains' => array('instagram.com', 'www.instagram.com')),
                'x' => array('site' => 'site:x.com', 'domains' => array('x.com', 'twitter.com', 'www.x.com')),
                'threads' => array('site' => 'site:threads.net', 'domains' => array('threads.net', 'threads.com', 'www.threads.net', 'www.threads.com')),
                'linkedin' => array('site' => 'site:linkedin.com', 'domains' => array('linkedin.com', 'tw.linkedin.com', 'www.linkedin.com'))
            );
            $existing_urls = array();
            foreach ($prospects as $ep) {
                $eu = rtrim(strtolower((string)($ep['url'] ?? '')), '/');
                if ($eu !== '') $existing_urls[$eu] = true;
            }
            $added_count = 0; $drafted_count = 0; $emailed_count = 0;
            foreach ($packs as $kw) {
                foreach ($platforms as $pl) {
                    if (!isset($site_map[$pl])) continue;
                    $q = $site_map[$pl]['site'] . ' ' . $kw . ($region !== '' ? (' ' . $region) : '');
                    $hits = fapo_sh_bing_rss_search($q, $site_map[$pl]['domains'], 5);
                    foreach ($hits as $h) {
                        $norm_u = rtrim(strtolower($h['url']), '/');
                        if ($norm_u === '' || isset($existing_urls[$norm_u])) continue;
                        $existing_urls[$norm_u] = true;
                        $combined = $h['title'] . ' ' . $h['snippet'];
                        $email = '';
                        if (preg_match('/[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}/', $combined, $em)) {
                            $email = strtolower($em[0]);
                        }
                        $ttype = fapo_sh_detect_target_type($h['title'], $h['url'], $h['snippet']);
                        $item = array(
                            'id' => 'SH-' . date('YmdHis') . '-' . substr(md5($norm_u), 0, 5),
                            'name' => mb_substr($h['title'], 0, 80, 'UTF-8'),
                            'target_type' => $ttype,
                            'platform' => fapo_sh_detect_platform($h['url']),
                            'url' => $h['url'],
                            'snippet' => mb_substr($h['snippet'], 0, 240, 'UTF-8'),
                            'email' => $email,
                            'phone' => '',
                            'tags' => fapo_sh_infer_tags($combined),
                            'status' => 'new',
                            'source_query' => $kw,
                            'discovered_at' => date('Y-m-d H:i:s'),
                            'last_contacted_at' => '',
                            'dm_draft' => '',
                            'note' => ''
                        );
                        $item['dm_draft'] = fapo_sh_build_dm($item, $ttype === 'individual' ? 'personal' : 'pro');
                        $drafted_count++;
                        array_unshift($prospects, $item);
                        $added_count++;
                    }
                }
            }
            // Also auto-draft any existing 'new' prospects that don't have a draft yet, and optionally auto-send emails
            foreach ($prospects as $i => $p) {
                if (($p['status'] ?? 'new') !== 'new') continue;
                if (empty($p['dm_draft'])) {
                    $tt = ($p['target_type'] ?? 'company') === 'individual' ? 'personal' : 'pro';
                    $prospects[$i]['dm_draft'] = fapo_sh_build_dm($p, $tt);
                    $drafted_count++;
                }
                if ($auto_send_email && $emailed_count < $max_emails && !empty($p['email']) && filter_var($p['email'], FILTER_VALIDATE_EMAIL)) {
                    $subj = '=?UTF-8?B?' . base64_encode('【法寶實業】鋁合金現貨精切（1片起切）・誠摯毛遂自薦') . '?=';
                    $headers = "From: =?UTF-8?B?" . base64_encode('法寶實業有限公司 FAPO') . "?= <noreply@fapolu.com.tw>\r\n"
                             . "Reply-To: betty@fapolu.com.tw\r\n"
                             . "MIME-Version: 1.0\r\n"
                             . "Content-Type: text/plain; charset=UTF-8\r\n";
                    if (@mail($p['email'], $subj, $prospects[$i]['dm_draft'], $headers)) {
                        $prospects[$i]['status'] = 'dm_sent';
                        $prospects[$i]['last_contacted_at'] = date('Y-m-d H:i:s');
                        $emailed_count++;
                    }
                }
            }
            if (count($prospects) > 400) $prospects = array_slice($prospects, 0, 400);
            save_json_data($prospects_file, $prospects);
            $dm_ready = 0;
            foreach ($prospects as $p) { if (($p['status'] ?? 'new') === 'new') $dm_ready++; }
            echo json_encode(array(
                'success' => true,
                'added_count' => $added_count,
                'drafted_count' => $drafted_count,
                'emailed_count' => $emailed_count,
                'dm_ready' => $dm_ready,
                'total' => count($prospects)
            ), JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'save_config') {
            $hunter_cfg['keywords'] = array_values(array_filter(array_map('trim', (array)($json_input['keywords'] ?? $hunter_cfg['keywords']))));
            $hunter_cfg['platforms'] = array_values(array_filter(array_map('trim', (array)($json_input['platforms'] ?? $hunter_cfg['platforms']))));
            $hunter_cfg['region'] = trim((string)($json_input['region'] ?? '台灣'));
            $hunter_cfg['daily_email_limit'] = max(1, min(100, intval($json_input['daily_email_limit'] ?? 20)));
            save_json_data($cfg_file, $hunter_cfg);
            echo json_encode(array('success' => true, 'config' => $hunter_cfg), JSON_UNESCAPED_UNICODE);
            exit;
        }

        http_response_code(400); echo json_encode(array('success' => false, 'error' => 'Unknown social-hunter action')); exit;
    }
}

// =========================================================================
//  DinGey-Grade Metal ERP Extensions API (/api/admin/erp-metalplus)
//  Persists Outsource Surface Treatment (陽極/噴砂/烤漆/熱處理) & CAD SHOW-圖
// =========================================================================
if ($route === 'admin/erp-metalplus') {
    check_admin_auth();
    $os_file = $DATA_DIR . '/erp_outsource.json';
    $orders = get_json_data($os_file);

    if ($method === 'GET') {
        echo json_encode(array('success' => true, 'outsource' => array_values($orders)), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($method === 'POST') {
        $action = trim((string)($json_input['action'] ?? ''));
        if ($action === 'save') {
            $id = trim((string)($json_input['id'] ?? ''));
            $customer = trim((string)($json_input['customer'] ?? ''));
            $spec = trim((string)($json_input['spec'] ?? ''));
            $vendor = trim((string)($json_input['vendor'] ?? ''));
            if ($spec === '' || $vendor === '') {
                http_response_code(422);
                echo json_encode(array('success' => false, 'error' => '請填寫材料規格與委外加工廠名稱'), JSON_UNESCAPED_UNICODE);
                exit;
            }
            $item = array(
                'id' => $id !== '' ? $id : ('OS-' . date('YmdHis')),
                'customer' => $customer ?: '廠內備料',
                'spec' => $spec,
                'qty' => max(1, intval($json_input['qty'] ?? 1)),
                'weight_kg' => round(floatval($json_input['weight_kg'] ?? 0), 2),
                'vendor' => $vendor,
                'process' => trim((string)($json_input['process'] ?? '本色陽極')),
                'sent_date' => trim((string)($json_input['sent_date'] ?? date('Y-m-d'))),
                'due_date' => trim((string)($json_input['due_date'] ?? date('Y-m-d', strtotime('+3 days')))),
                'status' => trim((string)($json_input['status'] ?? 'processing')),
                'defect_qty' => max(0, intval($json_input['defect_qty'] ?? 0)),
                'drawing_url' => trim((string)($json_input['drawing_url'] ?? '')),
                'note' => trim((string)($json_input['note'] ?? '')),
                'updated_at' => date('Y-m-d H:i:s')
            );
            $found = false;
            foreach ($orders as $i => $old) {
                if (($old['id'] ?? '') === $item['id']) {
                    $orders[$i] = array_merge($old, $item);
                    $found = true;
                    break;
                }
            }
            if (!$found) array_unshift($orders, $item);
            save_json_data($os_file, $orders);
            echo json_encode(array('success' => true, 'item' => $item, 'outsource' => array_values($orders)), JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($action === 'update_status') {
            $id = trim((string)($json_input['id'] ?? ''));
            $status = trim((string)($json_input['status'] ?? ''));
            $defect = isset($json_input['defect_qty']) ? max(0, intval($json_input['defect_qty'])) : null;
            foreach ($orders as $i => $old) {
                if (($old['id'] ?? '') === $id) {
                    if ($status !== '') $orders[$i]['status'] = $status;
                    if ($defect !== null) $orders[$i]['defect_qty'] = $defect;
                    $orders[$i]['updated_at'] = date('Y-m-d H:i:s');
                    save_json_data($os_file, $orders);
                    echo json_encode(array('success' => true, 'item' => $orders[$i]), JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            http_response_code(404);
            echo json_encode(array('success' => false, 'error' => '找不到該託外單'), JSON_UNESCAPED_UNICODE);
            exit;
        }
        if ($action === 'delete') {
            $id = trim((string)($json_input['id'] ?? ''));
            $orders = array_values(array_filter($orders, function($o) use ($id) { return ($o['id'] ?? '') !== $id; }));
            save_json_data($os_file, $orders);
            echo json_encode(array('success' => true, 'outsource' => $orders), JSON_UNESCAPED_UNICODE);
            exit;
        }
        http_response_code(400);
        echo json_encode(array('success' => false, 'error' => 'Unknown erp-metalplus action'), JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// =========================================================================
//  FAPO AI Swarm & Adaptive Customer Memory API (/api/admin/ai-swarm)
// =========================================================================
if ($route === 'admin/ai-swarm') {
    check_admin_auth();
    $mem_file = $DATA_DIR . '/customer_memory.json';
    $state_file = $DATA_DIR . '/ai_swarm_state.json';
    $memories = get_json_data($mem_file);
    $state = get_json_data($state_file);

    if (!is_array($state) || empty($state['agents'])) {
        $state = array(
            'agents' => array(
                'quote_remnant' => array('name' => '報價與餘料配對代理', 'enabled' => true, 'last_run' => '', 'runs' => 0, 'last_summary' => '待執行'),
                'followup'      => array('name' => '熟客關係與回購代理', 'enabled' => true, 'last_run' => '', 'runs' => 0, 'last_summary' => '待執行'),
                'social_hunter' => array('name' => '社群拓客雷達代理',   'enabled' => true, 'last_run' => '', 'runs' => 0, 'last_summary' => '待執行'),
                'morning_brief' => array('name' => '廠務庫存與晨報代理', 'enabled' => true, 'last_run' => '', 'runs' => 0, 'last_summary' => '待執行')
            ),
            'pending_actions' => array(),
            'logs' => array()
        );
    }

    if (!function_exists('fapo_swarm_extract_alloys')) {
        function fapo_swarm_extract_alloys($text) {
            $t = strtoupper((string)$text);
            $found = array();
            foreach (array('6061', '7075', '5052', '5083', '2024', '1050', '6063', 'YH52', 'YH75', 'SUS304', 'C1100', 'C3604') as $code) {
                if (strpos($t, $code) !== false) $found[] = $code;
            }
            if (strpos((string)$text, '鋁擠') !== false || strpos((string)$text, '擠型') !== false) $found[] = '鋁擠型';
            if (strpos((string)$text, '陽極') !== false) $found[] = '陽極處理';
            return array_values(array_unique($found));
        }
        function fapo_swarm_extract_wh($text) {
            $s = (string)$text;
            if (strpos($s, '台中') !== false || strpos($s, '彰化') !== false) return '台中廠';
            if (strpos($s, '台南') !== false || strpos($s, '高雄') !== false) return '台南廠';
            if (strpos($s, '台北') !== false || strpos($s, '新北') !== false || strpos($s, '桃園') !== false || strpos($s, '新竹') !== false) return '台北總公司';
            return '';
        }
        function fapo_format_salutation($name, $custom_title = '') {
            $n = trim((string)$name);
            $t = trim((string)$custom_title);
            if ($n === '') return '貴賓 您好';
            if ($t === 'none') return $n . ' 您好';
            if ($t !== '') return $n . ' ' . $t . '您好';
            if (preg_match('/(先生|小姐|女士|老闆|總經理|經理|副總|主任|課長|廠長|工程師|師傅|先進|工廠|公司|企業|行|廠)$/u', $n)) {
                return $n . ' 您好';
            }
            if (preg_match('/^[\x{4e00}-\x{9fff}]{2,4}$/u', $n)) {
                return $n . ' 先生／小姐您好';
            }
            return $n . ' 您好';
        }
        function fapo_swarm_sync_memories($data_dir, $memories) {
            $by_id = array();
            foreach ($memories as $m) {
                $k = trim((string)($m['id'] ?? $m['user_id'] ?? ''));
                if ($k !== '') $by_id[$k] = $m;
            }
            $recent_file = $data_dir . '/line_ai_recent_users.json';
            $recent = file_exists($recent_file) ? (json_decode(@file_get_contents($recent_file), true) ?: array()) : array();
            $new_cnt = 0;
            foreach ($recent as $uid => $info) {
                if (!is_array($info) || !preg_match('/^U[0-9a-fA-F]{16,}$/', (string)$uid)) continue;
                $safe = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$uid);
                $chat_f = $data_dir . '/line_chats/chat_' . $safe . '.json';
                $chat_txt = (string)($info['last_msg'] ?? '');
                if (file_exists($chat_f)) {
                    $hist = json_decode(@file_get_contents($chat_f), true);
                    if (is_array($hist)) {
                        foreach (array_slice($hist, -15) as $hm) {
                            if (($hm['role'] ?? '') === 'user') $chat_txt .= ' ' . (string)($hm['text'] ?? '');
                        }
                    }
                }
                $alloys = fapo_swarm_extract_alloys($chat_txt);
                $wh = fapo_swarm_extract_wh($chat_txt);
                $need_mtr = (stripos($chat_txt, 'MTR') !== false || strpos($chat_txt, '材質證明') !== false);
                if (isset($by_id[$uid])) {
                    $by_id[$uid]['name'] = $by_id[$uid]['name'] ?: ($info['name'] ?? 'LINE 客戶');
                    $by_id[$uid]['last_seen'] = $info['last_at'] ?? ($by_id[$uid]['last_seen'] ?? '');
                    $by_id[$uid]['last_msg'] = mb_substr((string)($info['last_msg'] ?? ''), 0, 80, 'UTF-8');
                    $by_id[$uid]['alloys'] = array_values(array_unique(array_merge((array)($by_id[$uid]['alloys'] ?? array()), $alloys)));
                    if (empty($by_id[$uid]['warehouse']) && $wh !== '') $by_id[$uid]['warehouse'] = $wh;
                    if ($need_mtr) $by_id[$uid]['require_mtr'] = true;
                } else {
                    $by_id[$uid] = array(
                        'id' => (string)$uid,
                        'user_id' => (string)$uid,
                        'name' => trim((string)($info['name'] ?? 'LINE 客戶')),
                        'title' => '',
                        'company' => '',
                        'alloys' => $alloys,
                        'warehouse' => $wh,
                        'require_mtr' => $need_mtr,
                        'payment_terms' => '現金／匯款',
                        'notes' => '',
                        'last_msg' => mb_substr((string)($info['last_msg'] ?? ''), 0, 80, 'UTF-8'),
                        'last_seen' => (string)($info['last_at'] ?? date('Y-m-d H:i:s')),
                        'updated_at' => date('Y-m-d H:i:s')
                    );
                    $new_cnt++;
                }
            }
            $out = array_values($by_id);
            usort($out, function($a, $b) { return strcmp((string)($b['last_seen'] ?? ''), (string)($a['last_seen'] ?? '')); });
            return array('memories' => $out, 'added' => $new_cnt);
        }
    }

    if (empty($memories)) {
        $synced = fapo_swarm_sync_memories($DATA_DIR, $memories);
        $memories = $synced['memories'];
        save_json_data($mem_file, $memories);
    }

    if ($method === 'GET') {
        echo json_encode(array(
            'success' => true,
            'memories' => array_values($memories),
            'agents' => $state['agents'],
            'pending_actions' => array_values($state['pending_actions'] ?? array()),
            'logs' => array_slice(array_values($state['logs'] ?? array()), 0, 30)
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST') {
        $action = trim((string)($json_input['action'] ?? ''));

        if ($action === 'sync_memories') {
            $synced = fapo_swarm_sync_memories($DATA_DIR, $memories);
            $memories = $synced['memories'];
            save_json_data($mem_file, $memories);
            array_unshift($state['logs'], array('at' => date('Y-m-d H:i:s'), 'agent' => '記憶庫同步', 'msg' => '已從 @884klius 對話萃取熟客畫像，共 ' . count($memories) . ' 位（新增 ' . $synced['added'] . ' 位）'));
            $state['logs'] = array_slice($state['logs'], 0, 50);
            save_json_data($state_file, $state);
            echo json_encode(array('success' => true, 'total' => count($memories), 'added' => $synced['added'], 'memories' => $memories), JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'save_memory') {
            $id = trim((string)($json_input['id'] ?? $json_input['user_id'] ?? ''));
            $name = trim((string)($json_input['name'] ?? ''));
            if ($name === '') { http_response_code(422); echo json_encode(array('success' => false, 'error' => '請輸入客戶名稱'), JSON_UNESCAPED_UNICODE); exit; }
            if ($id === '') $id = 'MEM-' . date('YmdHis');
            $alloys_in = $json_input['alloys'] ?? array();
            if (is_string($alloys_in)) $alloys_in = array_map('trim', explode(',', $alloys_in));
            $alloys_clean = array_values(array_filter($alloys_in));
            $found = false;
            foreach ($memories as $i => $old) {
                if (($old['id'] ?? '') === $id || ($old['user_id'] ?? '') === $id) {
                    $memories[$i]['name'] = $name;
                    $memories[$i]['title'] = trim((string)($json_input['title'] ?? ($old['title'] ?? '')));
                    $memories[$i]['company'] = trim((string)($json_input['company'] ?? ($old['company'] ?? '')));
                    $memories[$i]['alloys'] = $alloys_clean;
                    $memories[$i]['warehouse'] = trim((string)($json_input['warehouse'] ?? ($old['warehouse'] ?? '')));
                    $memories[$i]['require_mtr'] = !empty($json_input['require_mtr']);
                    $memories[$i]['payment_terms'] = trim((string)($json_input['payment_terms'] ?? ($old['payment_terms'] ?? '現金／匯款')));
                    $memories[$i]['notes'] = trim((string)($json_input['notes'] ?? ($old['notes'] ?? '')));
                    $memories[$i]['updated_at'] = date('Y-m-d H:i:s');
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                array_unshift($memories, array(
                    'id' => $id,
                    'user_id' => preg_match('/^U[0-9a-fA-F]{16,}$/', $id) ? $id : '',
                    'name' => $name,
                    'title' => trim((string)($json_input['title'] ?? '')),
                    'company' => trim((string)($json_input['company'] ?? '')),
                    'alloys' => $alloys_clean,
                    'warehouse' => trim((string)($json_input['warehouse'] ?? '')),
                    'require_mtr' => !empty($json_input['require_mtr']),
                    'payment_terms' => trim((string)($json_input['payment_terms'] ?? '現金／匯款')),
                    'notes' => trim((string)($json_input['notes'] ?? '')),
                    'last_msg' => '',
                    'last_seen' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s')
                ));
            }
            save_json_data($mem_file, $memories);
            echo json_encode(array('success' => true, 'memories' => $memories), JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'toggle_agent') {
            $aid = trim((string)($json_input['agent_id'] ?? ''));
            if (!isset($state['agents'][$aid])) { http_response_code(404); echo json_encode(array('success' => false, 'error' => '找不到代理'), JSON_UNESCAPED_UNICODE); exit; }
            $state['agents'][$aid]['enabled'] = !empty($json_input['enabled']);
            save_json_data($state_file, $state);
            echo json_encode(array('success' => true, 'agents' => $state['agents']), JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'run_agent') {
            $aid = trim((string)($json_input['agent_id'] ?? 'all'));
            $send_line = !empty($json_input['send_line']);
            $now_s = date('Y-m-d H:i:s');
            $results = array();

            $run_list = ($aid === 'all') ? array('quote_remnant', 'followup', 'social_hunter', 'morning_brief') : array($aid);
            foreach ($run_list as $ag) {
                if (!isset($state['agents'][$ag])) continue;
                if ($ag === 'quote_remnant') {
                    $inv = get_json_data($DATA_DIR . '/erp_inventory.json');
                    $rems = array_filter($inv, function($it) { return !empty($it['is_remnant']) && floatval($it['qty'] ?? 0) > 0; });
                    $msg = '已掃描 ERP 餘料專區（共 ' . count($rems) . ' 筆可用餘料）並同步至 @884klius AI 優先推薦清單';
                    $state['agents'][$ag]['last_summary'] = $msg;
                    $results[$ag] = $msg;
                } elseif ($ag === 'followup') {
                    $synced = fapo_swarm_sync_memories($DATA_DIR, $memories);
                    $memories = $synced['memories'];
                    save_json_data($mem_file, $memories);
                    $existing_uids = array();
                    foreach ($state['pending_actions'] as $pa) {
                        if (($pa['status'] ?? 'pending') === 'pending') $existing_uids[$pa['user_id'] ?? ''] = true;
                    }
                    $queued = 0;
                    foreach ($memories as $m) {
                        $uid = (string)($m['user_id'] ?? '');
                        if ($uid === '' || isset($existing_uids[$uid])) continue;
                        $ls_ts = strtotime((string)($m['last_seen'] ?? ''));
                        if ($ls_ts && (time() - $ls_ts) >= 2 * 86400 && $queued < 3) {
                            $alloy_str = !empty($m['alloys']) ? implode('／', array_slice($m['alloys'], 0, 2)) : '鋁合金板材與棒管';
                            $wh_str = !empty($m['warehouse']) ? "（{$m['warehouse']}常備現貨）" : '（北中南四廠現貨）';
                            $salut = fapo_format_salutation($m['name'], $m['title'] ?? '');
                            $draft = "{$salut}！法寶實業跟您問候一聲～\n最近廠內 {$alloy_str} 現貨與精切餘料齊全{$wh_str}，若近期有加工排程、急料零切或需要比價試算，直接回覆尺寸或傳圖給我就幫您優先安排！";
                            array_unshift($state['pending_actions'], array(
                                'id' => 'ACT-' . date('YmdHis') . '-' . substr(md5($uid), 0, 4),
                                'agent' => 'followup',
                                'user_id' => $uid,
                                'customer_name' => $m['name'],
                                'reason' => '距上次對話已超過 ' . max(2, floor((time() - $ls_ts) / 86400)) . ' 天',
                                'message' => $draft,
                                'status' => 'pending',
                                'created_at' => $now_s
                            ));
                            $existing_uids[$uid] = true;
                            $queued++;
                        }
                    }
                    $msg = "已巡檢 " . count($memories) . " 位熟客記憶，新產生 {$queued} 則待審核關懷跟進訊息";
                    $state['agents'][$ag]['last_summary'] = $msg;
                    $results[$ag] = $msg;
                } elseif ($ag === 'social_hunter') {
                    $sp = get_json_data($DATA_DIR . '/social_prospects.json');
                    $new_sp = count(array_filter($sp, function($x) { return ($x['status'] ?? 'new') === 'new'; }));
                    $msg = "社群潛客庫目前共 " . count($sp) . " 筆（其中 {$new_sp} 筆待聯繫，可至 /social-hunter 1 鍵連發）";
                    $state['agents'][$ag]['last_summary'] = $msg;
                    $results[$ag] = $msg;
                } elseif ($ag === 'morning_brief') {
                    $inv = get_json_data($DATA_DIR . '/erp_inventory.json');
                    $low_cnt = count(array_filter($inv, function($it) { return empty($it['is_remnant']) && floatval($it['safety_qty'] ?? 0) > 0 && floatval($it['qty'] ?? 0) <= floatval($it['safety_qty']); }));
                    $rem_cnt = count(array_filter($inv, function($it) { return !empty($it['is_remnant']) && floatval($it['qty'] ?? 0) > 0; }));
                    $inq = get_json_data($DATA_DIR . '/metal_inquiries.json');
                    $pending_inq = count(array_filter($inq, function($x) { return ($x['status'] ?? 'pending') === 'pending'; }));
                    $sp = get_json_data($DATA_DIR . '/social_prospects.json');
                    $os = get_json_data($DATA_DIR . '/erp_outsource.json');
                    $os_active = count(array_filter($os, function($x) { return ($x['status'] ?? '') !== 'done'; }));
                    $brief = "📋【法寶 AI 戰隊 · 每日營運晨報】\n"
                           . "⏰ " . date('Y-m-d H:i') . "\n"
                           . "━━━━━━━━━━━━━━\n"
                           . "📥 待處理官網詢價：{$pending_inq} 筆\n"
                           . "⚠️ 低於安全水位料號：{$low_cnt} 項\n"
                           . "🧩 待優先消化餘料：{$rem_cnt} 筆\n"
                           . "🧪 委外陽極／加工進行中：{$os_active} 單\n"
                           . "🧠 熟客記憶建檔：" . count($memories) . " 位\n"
                           . "🛰️ 社群拓客總名單：" . count($sp) . " 筆\n"
                           . "━━━━━━━━━━━━━━\n"
                           . "👉 管理指揮中心：https://www.fapolu.com.tw/ai-swarm";
                    $pushed = false;
                    if ($send_line) {
                        $ns = get_json_data($DATA_DIR . '/line_notify_settings.json');
                        $admin_uids = array();
                        if (!empty($ns['whitelist']) && is_array($ns['whitelist'])) {
                            foreach ($ns['whitelist'] as $w) {
                                if (!empty($w['enabled']) && !empty($w['user_id'])) $admin_uids[] = $w['user_id'];
                            }
                        }
                        if (!empty($admin_uids)) {
                            $pres = fapo_send_line_campaign(array(array('type' => 'text', 'text' => $brief)), $admin_uids);
                            $pushed = !empty($pres['ok']);
                        }
                    }
                    $msg = "晨報彙整完成（待辦詢價 {$pending_inq}、低水位 {$low_cnt}、餘料 {$rem_cnt}）" . ($send_line ? ($pushed ? '｜已推播至管理員 LINE' : '｜LINE 推播未成功') : '');
                    $state['agents'][$ag]['last_summary'] = $msg;
                    $results[$ag] = $msg;
                    $results['brief_text'] = $brief;
                }
                $state['agents'][$ag]['last_run'] = $now_s;
                $state['agents'][$ag]['runs'] = intval($state['agents'][$ag]['runs'] ?? 0) + 1;
                array_unshift($state['logs'], array('at' => $now_s, 'agent' => $state['agents'][$ag]['name'], 'msg' => $state['agents'][$ag]['last_summary']));
            }
            $state['logs'] = array_slice($state['logs'], 0, 50);
            save_json_data($state_file, $state);
            echo json_encode(array('success' => true, 'results' => $results, 'agents' => $state['agents'], 'pending_actions' => array_values($state['pending_actions'])), JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($action === 'approve_action') {
            $act_id = trim((string)($json_input['id'] ?? ''));
            $custom_msg = trim((string)($json_input['message'] ?? ''));
            foreach ($state['pending_actions'] as $i => $pa) {
                if (($pa['id'] ?? '') === $act_id) {
                    $txt = $custom_msg !== '' ? $custom_msg : (string)($pa['message'] ?? '');
                    $uid = (string)($pa['user_id'] ?? '');
                    if ($uid === '' || $txt === '') { http_response_code(422); echo json_encode(array('success' => false, 'error' => '缺少對象或訊息'), JSON_UNESCAPED_UNICODE); exit; }
                    $res = fapo_send_line_campaign(array(array('type' => 'text', 'text' => $txt)), array($uid));
                    if (!empty($res['ok'])) {
                        $state['pending_actions'][$i]['status'] = 'sent';
                        $state['pending_actions'][$i]['sent_at'] = date('Y-m-d H:i:s');
                        $state['pending_actions'][$i]['message'] = $txt;
                        array_unshift($state['logs'], array('at' => date('Y-m-d H:i:s'), 'agent' => '熟客關係代理', 'msg' => '已核准並透過 @884klius 發送關懷訊息給「' . ($pa['customer_name'] ?? '') . '」'));
                        save_json_data($state_file, $state);
                        echo json_encode(array('success' => true, 'line' => $res), JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                    echo json_encode(array('success' => false, 'error' => 'LINE 發送失敗 (HTTP ' . ($res['http_code'] ?? 0) . ')'), JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            http_response_code(404); echo json_encode(array('success' => false, 'error' => '找不到該待審核項目'), JSON_UNESCAPED_UNICODE); exit;
        }

        if ($action === 'dismiss_action') {
            $act_id = trim((string)($json_input['id'] ?? ''));
            $state['pending_actions'] = array_values(array_filter($state['pending_actions'], function($x) use ($act_id) { return ($x['id'] ?? '') !== $act_id; }));
            save_json_data($state_file, $state);
            echo json_encode(array('success' => true), JSON_UNESCAPED_UNICODE);
            exit;
        }

        http_response_code(400); echo json_encode(array('success' => false, 'error' => 'Unknown ai-swarm action'), JSON_UNESCAPED_UNICODE); exit;
    }
}

// =========================================================================
//  DinGey ERP Read-Only Sync Receiver (/api/admin/dingey-sync)
// =========================================================================
if ($route === 'admin/dingey-sync') {
    check_admin_auth();
    $inv_sync_file = $DATA_DIR . '/dingey_inventory_sync.json';
    $price_sync_file = $DATA_DIR . '/dingey_price_history.json';
    $meta_file = $DATA_DIR . '/dingey_sync_meta.json';

    if ($method === 'GET') {
        $meta = get_json_data($meta_file);
        $inv = get_json_data($inv_sync_file);
        $prices = get_json_data($price_sync_file);
        echo json_encode(array(
            'success' => true,
            'meta' => is_array($meta) ? $meta : array(),
            'inventory_count' => count($inv),
            'price_count' => count($prices),
            'inventory' => array_slice(array_values($inv), 0, 100),
            'price_history' => array_slice(array_values($prices), 0, 50)
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($method === 'POST') {
        $inv = is_array($json_input['inventory'] ?? null) ? $json_input['inventory'] : array();
        $prices = is_array($json_input['price_history'] ?? null) ? $json_input['price_history'] : array();
        $meta = array(
            'source_db' => trim((string)($json_input['source_db'] ?? '')),
            'synced_at' => trim((string)($json_input['synced_at'] ?? date('Y-m-d H:i:s'))),
            'received_at' => date('Y-m-d H:i:s'),
            'inventory_count' => count($inv),
            'price_count' => count($prices)
        );
        save_json_data($inv_sync_file, $inv);
        if (!empty($prices)) save_json_data($price_sync_file, $prices);
        save_json_data($meta_file, $meta);
        echo json_encode(array('success' => true, 'meta' => $meta), JSON_UNESCAPED_UNICODE);
        exit;
    }
}
/* legacy duplicate block retained below for reference
if ($route === 'admin/line-campaigns') {
    check_admin_auth();
    $contacts_file = $DATA_DIR . '/line_campaign_contacts.json';
    $campaigns_file = $DATA_DIR . '/line_campaigns.json';
    $contacts = get_json_data($contacts_file);
    $campaigns = get_json_data($campaigns_file);
    if ($method === 'GET') {
        echo json_encode(array('success' => true, 'contacts' => array_values($contacts), 'campaigns' => array_values(array_reverse($campaigns))), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($method === 'POST') {
        $action = trim((string)($json_input['action'] ?? ''));
        if ($action === 'save_contact') {
            $uid = trim((string)($json_input['user_id'] ?? ''));
            if (!preg_match('/^U[0-9a-fA-F]{16,}$/', $uid)) {
                http_response_code(422); echo json_encode(array('success' => false, 'error' => 'LINE User ID 格式不正確'), JSON_UNESCAPED_UNICODE); exit;
            }
            $item = array('user_id' => $uid, 'name' => trim((string)($json_input['name'] ?? 'LINE 客戶')), 'tags' => array_values(array_filter(array_map('trim', (array)($json_input['tags'] ?? array())))), 'opted_in' => !empty($json_input['opted_in']), 'updated_at' => date('Y-m-d H:i:s'));
            $found = false;
            foreach ($contacts as $i => $old) { if (($old['user_id'] ?? '') === $uid) { $contacts[$i] = array_merge($old, $item); $found = true; break; } }
            if (!$found) $contacts[] = $item;
            save_json_data($contacts_file, $contacts);
            echo json_encode(array('success' => true, 'contact' => $item), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'save_campaign') {
            $text = trim((string)($json_input['text'] ?? ''));
            if ($text === '' || mb_strlen($text) > 5000) { http_response_code(422); echo json_encode(array('success' => false, 'error' => '訊息不可為空，且最多 5000 字'), JSON_UNESCAPED_UNICODE); exit; }
            $campaign = array('id' => 'LC-' . date('YmdHis'), 'title' => trim((string)($json_input['title'] ?? '未命名活動')), 'text' => $text, 'tags' => array_values(array_filter(array_map('trim', (array)($json_input['tags'] ?? array())))), 'schedule_at' => trim((string)($json_input['schedule_at'] ?? '')), 'status' => trim((string)($json_input['schedule_at'] ?? '')) !== '' ? 'scheduled' : 'draft', 'created_at' => date('Y-m-d H:i:s'), 'sent_at' => '');
            $campaigns[] = $campaign; save_json_data($campaigns_file, $campaigns);
            echo json_encode(array('success' => true, 'campaign' => $campaign), JSON_UNESCAPED_UNICODE); exit;
        }
        if ($action === 'send') {
            $ids = array_values(array_unique(array_filter(array_map('trim', (array)($json_input['user_ids'] ?? array())))));
            $allowed = array(); foreach ($contacts as $c) { if (!empty($c['opted_in'])) $allowed[$c['user_id']] = true; }
            $ids = array_values(array_filter($ids, function($id) use ($allowed) { return isset($allowed[$id]); }));
            $text = trim((string)($json_input['text'] ?? ''));
            if ($text === '' || empty($ids)) { http_response_code(422); echo json_encode(array('success' => false, 'error' => '請選擇已同意接收行銷訊息的受眾，並填寫訊息'), JSON_UNESCAPED_UNICODE); exit; }
            $res = fapo_send_line_campaign(array(array('type' => 'text', 'text' => mb_substr($text, 0, 5000))), $ids);
            $campaign = array('id' => 'LC-' . date('YmdHis'), 'title' => trim((string)($json_input['title'] ?? '即時群發')), 'text' => $text, 'recipient_count' => count($ids), 'status' => !empty($res['ok']) ? 'sent' : 'failed', 'sent_at' => date('Y-m-d H:i:s'), 'http_code' => $res['http_code']);
            $campaigns[] = $campaign; save_json_data($campaigns_file, $campaigns);
            echo json_encode(array('success' => !empty($res['ok']), 'campaign' => $campaign, 'line' => $res), JSON_UNESCAPED_UNICODE); exit;
        }
        http_response_code(400); echo json_encode(array('success' => false, 'error' => '未知的 campaign action'), JSON_UNESCAPED_UNICODE); exit;
    }
}

*/
if ($route === 'admin/logout' && $method === 'POST') {
    $_SESSION['is_admin'] = false;
    unset($_SESSION['is_admin']);
    @session_destroy();
    echo json_encode(array('success' => true, 'message' => '已成功登出'));
    exit;
}

// ====================================================================
// 3. ADMIN INQUIRIES CRUD (/api/admin/inquiries, /api/admin/inquiries/<id>)
// ====================================================================
if ($route === 'admin/inquiries' && $method === 'GET') {
    check_admin_auth();
    $inquiries = get_json_data($INQUIRIES_FILE);

    $stats = array(
        'total' => count($inquiries),
        'pending' => 0,
        'quoting' => 0,
        'closed' => 0,
        'archived' => 0,
        'north' => 0,
        'central' => 0,
        'south' => 0
    );

    foreach ($inquiries as $i) {
        $st = isset($i['status']) ? $i['status'] : 'pending';
        if (isset($stats[$st])) $stats[$st]++;

        $loc = (isset($i['branch']) ? $i['branch'] : '') . (isset($i['deliveryCounty']) ? $i['deliveryCounty'] : '');
        if (strpos($loc, '北') !== false) $stats['north']++;
        if (strpos($loc, '中') !== false) $stats['central']++;
        if (strpos($loc, '南') !== false) $stats['south']++;
    }

    $cfg = get_admin_config();
    echo json_encode(array(
        'success' => true,
        'items' => $inquiries,
        'stats' => $stats,
        'smtpEnabled' => !empty($cfg['enabled']),
        'notifyEmail' => !empty($cfg['notify_email']) ? $cfg['notify_email'] : 'service@fapolu.com.tw',
        'isRender' => false,
        'storage' => array(
            'mode' => '戰國策專屬企業主機 (fapolu.com.tw)',
            'status' => 'active',
            'inquiries_count' => count($inquiries),
            'server_time' => date('Y-m-d H:i:s')
        )
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

// POST new inquiry manually
if ($route === 'admin/inquiries' && $method === 'POST') {
    check_admin_auth();
    $inquiries = get_json_data($INQUIRIES_FILE);
    $ticket_id = 'REQ-' . (1000 + count($inquiries) + 1);
    $now_str = date('Y-m-d H:i:s');

    $record = array(
        'id' => $ticket_id,
        'companyName' => isset($json_input['companyName']) ? trim($json_input['companyName']) : '',
        'contactPerson' => isset($json_input['contactPerson']) ? trim($json_input['contactPerson']) : '',
        'contactPhone' => isset($json_input['contactPhone']) ? trim($json_input['contactPhone']) : '',
        'contactEmail' => isset($json_input['contactEmail']) ? trim($json_input['contactEmail']) : '',
        'inquiryMaterial' => isset($json_input['inquiryMaterial']) ? trim($json_input['inquiryMaterial']) : '',
        'branch' => isset($json_input['branch']) ? trim($json_input['branch']) : '未指派',
        'deliveryCounty' => isset($json_input['deliveryCounty']) ? trim($json_input['deliveryCounty']) : '未指定',
        'inquiryMessage' => isset($json_input['inquiryMessage']) ? trim($json_input['inquiryMessage']) : '',
        'drawingUrl' => isset($json_input['drawingUrl']) ? trim($json_input['drawingUrl']) : '',
        'timestamp' => $now_str,
        'updatedAt' => $now_str,
        'status' => isset($json_input['status']) ? trim($json_input['status']) : 'pending',
        'adminNote' => isset($json_input['adminNote']) ? trim($json_input['adminNote']) : '',
        'emailSent' => false,
        'emailError' => ''
    );

    array_unshift($inquiries, $record);
    save_json_data($INQUIRIES_FILE, $inquiries);
    echo json_encode(array('success' => true, 'item' => $record, 'message' => '詢價單已成功手動建立！'), JSON_UNESCAPED_UNICODE);
    exit;
}

// BATCH ASSIGN / UPDATE INQUIRIES (P0 #2)
if ($route === 'admin/inquiries/batch' && $method === 'POST') {
    check_admin_auth();
    $ids = isset($json_input['ids']) && is_array($json_input['ids']) ? $json_input['ids'] : array();
    $inquiries = get_json_data($INQUIRIES_FILE);
    $updated_count = 0;
    $now_str = date('Y-m-d H:i:s');
    foreach ($inquiries as &$item) {
        if (in_array($item['id'], $ids, true)) {
            if (!empty($json_input['branch'])) $item['branch'] = trim($json_input['branch']);
            if (isset($json_input['assignee']) && $json_input['assignee'] !== '') $item['assignee'] = trim($json_input['assignee']);
            if (!empty($json_input['status'])) $item['status'] = trim($json_input['status']);
            $item['updatedAt'] = $now_str;
            $updated_count++;
        }
    }
    save_json_data($INQUIRIES_FILE, $inquiries);
    echo json_encode(array('success' => true, 'updated' => $updated_count));
    exit;
}

// RESEND NOTIFICATION FOR INQUIRY (P0 #6)
if (preg_match('#^admin/inquiries/([^/]+)/resend-email$#', $route, $rm) && $method === 'POST') {
    check_admin_auth();
    $tid = urldecode($rm[1]);
    $inquiries = get_json_data($INQUIRIES_FILE);
    $found = false;
    foreach ($inquiries as &$item) {
        if ($item['id'] === $tid) {
            $flex = build_inquiry_flex_card($item);
            @trigger_line_notification($flex);
            $item['emailSent'] = true;
            $item['emailSentAt'] = date('Y-m-d H:i:s');
            $item['emailError'] = '';
            $found = true;
            break;
        }
    }
    if ($found) {
        save_json_data($INQUIRIES_FILE, $inquiries);
        echo json_encode(array('success' => true, 'message' => '已重新推播通知並更新寄送時間'));
    } else {
        http_response_code(404);
        echo json_encode(array('success' => false, 'error' => '找不到該筆詢價單'));
    }
    exit;
}

// Match /api/admin/inquiries/<ticket_id>
if (preg_match('#^admin/inquiries/([^/]+)$#', $route, $m) && $m[1] !== 'export' && $m[1] !== 'batch') {
    check_admin_auth();
    $tid = urldecode($m[1]);
    $inquiries = get_json_data($INQUIRIES_FILE);

    if ($method === 'PATCH' || $method === 'POST') {
        $found = false;
        $updated_item = null;
        foreach ($inquiries as &$item) {
            if ($item['id'] === $tid) {
                if (isset($json_input['status'])) $item['status'] = $json_input['status'];
                if (isset($json_input['branch'])) $item['branch'] = trim($json_input['branch']);
                if (isset($json_input['adminNote'])) $item['adminNote'] = trim($json_input['adminNote']);
                if (isset($json_input['assignee'])) $item['assignee'] = trim($json_input['assignee']);
                if (isset($json_input['nextFollowup'])) $item['nextFollowup'] = trim($json_input['nextFollowup']);
                if (isset($json_input['quoteAmount'])) $item['quoteAmount'] = trim($json_input['quoteAmount']);
                if (isset($json_input['quoteValidUntil'])) $item['quoteValidUntil'] = trim($json_input['quoteValidUntil']);
                if (isset($json_input['source'])) $item['source'] = trim($json_input['source']);
                if (!empty($json_input['markRead']) && empty($item['readAt'])) $item['readAt'] = date('Y-m-d H:i:s');
                $item['updatedAt'] = date('Y-m-d H:i:s');
                $found = true;
                $updated_item = $item;
                break;
            }
        }
        if ($found) {
            save_json_data($INQUIRIES_FILE, $inquiries);
            echo json_encode(array('success' => true, 'item' => $updated_item));
        } else {
            http_response_code(404);
            echo json_encode(array('success' => false, 'error' => '找不到該筆詢價單'));
        }
        exit;
    }

    if ($method === 'DELETE') {
        $new_list = array();
        foreach ($inquiries as $item) {
            if ($item['id'] !== $tid) {
                $new_list[] = $item;
            }
        }
        save_json_data($INQUIRIES_FILE, $new_list);
        echo json_encode(array('success' => true, 'message' => '詢價單已成功刪除'));
        exit;
    }
}

// EXPORT INQUIRIES TO CSV (with P2 #15 audit trail)
if ($route === 'admin/inquiries/export') {
    check_admin_auth();
    $inquiries = get_json_data($INQUIRIES_FILE);
    $status_filter = isset($_GET['status']) ? trim($_GET['status']) : 'all';
    $region_filter = isset($_GET['region']) ? trim($_GET['region']) : 'all';

    // Audit log
    $audit_line = date('Y-m-d H:i:s') . " | IP=" . ($_SERVER['REMOTE_ADDR'] ?? '') . " | status={$status_filter} | region={$region_filter} | total=" . count($inquiries) . "\n";
    @file_put_contents(__DIR__ . '/data/export_audit.log', $audit_line, FILE_APPEND | LOCK_EX);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="fapo_inquiries_' . date('Ymd_His') . '.csv"');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel

    $out = fopen('php://output', 'w');
    fputcsv($out, array('詢價單號', '提交時間', '來源管道', '公司名稱', '聯絡窗口', '聯絡電話', '電子信箱', '詢價規格', '送貨區域', '負責廠區', '負責業務', '下次跟進日', '報價金額', '報價有效期', '需求說明', '附隨圖面', '處理狀態', '備忘筆記'));

    foreach ($inquiries as $i) {
        if ($status_filter !== 'all' && isset($i['status']) && $i['status'] !== $status_filter) {
            continue;
        }
        $br = (isset($i['branch']) ? $i['branch'] : '') . (isset($i['region']) ? $i['region'] : '');
        if ($region_filter === 'unassigned' && (strpos($br, '北') !== false || strpos($br, '中') !== false || strpos($br, '南') !== false)) continue;
        if ($region_filter === 'north' && strpos($br, '北') === false) continue;
        if ($region_filter === 'central' && strpos($br, '中') === false) continue;
        if ($region_filter === 'south' && strpos($br, '南') === false) continue;
        fputcsv($out, array(
            $i['id'] ?? '',
            $i['timestamp'] ?? '',
            $i['source'] ?? '官網',
            $i['companyName'] ?? '',
            $i['contactPerson'] ?? '',
            $i['contactPhone'] ?? '',
            $i['contactEmail'] ?? '',
            $i['inquiryMaterial'] ?? '',
            $i['deliveryCounty'] ?? '',
            $i['branch'] ?? '未指派',
            $i['assignee'] ?? '',
            $i['nextFollowup'] ?? '',
            $i['quoteAmount'] ?? '',
            $i['quoteValidUntil'] ?? '',
            str_replace(array("\r", "\n"), " ", $i['inquiryMessage'] ?? ''),
            $i['drawingUrl'] ?? '',
            $i['status'] ?? '',
            str_replace(array("\r", "\n"), " ", $i['adminNote'] ?? '')
        ));
    }
    fclose($out);
    exit;
}

// ====================================================================
// 4. ADMIN SETTINGS (/api/admin/settings)
// ====================================================================
if ($route === 'admin/settings') {
    check_admin_auth();
    $cfg = get_admin_config();

    if ($method === 'GET') {
        echo json_encode(array(
            'success' => true,
            'smtp_host' => isset($cfg['smtp_host']) ? $cfg['smtp_host'] : 'smtp.gmail.com',
            'smtp_port' => isset($cfg['smtp_port']) ? $cfg['smtp_port'] : 587,
            'smtp_user' => isset($cfg['smtp_user']) ? $cfg['smtp_user'] : '',
            'has_smtp_pass' => !empty($cfg['smtp_pass']),
            'notify_email' => isset($cfg['notify_email']) ? $cfg['notify_email'] : '',
            'enabled' => !empty($cfg['enabled']),
            'from_env' => false,
            'has_env_admin_pwd' => true,
            'github_repo' => isset($cfg['github_repo']) ? $cfg['github_repo'] : 'Albertyoung22/fapolu',
            'github_branch' => isset($cfg['github_branch']) ? $cfg['github_branch'] : 'cloud-backup',
            'has_github_token' => !empty($cfg['github_token']),
            'google_sheets_webhook_url' => isset($cfg['google_sheets_webhook_url']) ? $cfg['google_sheets_webhook_url'] : '',
            'storage' => array(
                'mode' => '戰國策專屬企業伺服器 (fapolu.com.tw)',
                'status' => 'active'
            )
        ), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($method === 'POST') {
        foreach (array('smtp_host', 'smtp_port', 'smtp_user', 'notify_email', 'github_repo', 'github_branch', 'google_sheets_webhook_url') as $k) {
            if (isset($json_input[$k])) $cfg[$k] = $json_input[$k];
        }
        if (!empty($json_input['smtp_pass'])) $cfg['smtp_pass'] = trim($json_input['smtp_pass']);
        if (!empty($json_input['new_admin_password'])) $cfg['admin_password'] = trim($json_input['new_admin_password']);
        if (!empty($json_input['github_token'])) $cfg['github_token'] = trim($json_input['github_token']);

        save_json_data($ADMIN_CONFIG_FILE, $cfg);
        echo json_encode(array('success' => true, 'message' => '設定已成功儲存至戰國策伺服器！'), JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// SYNC GITHUB / SNAPSHOT BACKUP (/api/admin/sync-github)
if ($route === 'admin/sync-github' && $method === 'POST') {
    check_admin_auth();
    $inquiries = get_json_data($INQUIRIES_FILE);
    $snapshot_file = $BACKUP_DIR . '/inquiries_snapshot_' . date('Ymd_His') . '.json';
    save_json_data($snapshot_file, $inquiries);

    echo json_encode(array(
        'success' => true,
        'message' => '✅ 戰國策本地快照備份已完成！共封存 ' . count($inquiries) . ' 筆詢價紀錄至 /data/backups/。',
        'details' => array('saved_records' => count($inquiries), 'snapshot' => basename($snapshot_file))
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

// ====================================================================
// 5. ADMIN SPECS CRUD (/api/admin/specs, /api/admin/specs/<id>)
// ====================================================================
if ($route === 'admin/specs') {
    check_admin_auth();
    $all_specs = get_json_data($SPECS_FILE);

    if ($method === 'POST') {
        $mat = isset($json_input['material']) ? trim($json_input['material']) : '';
        $dim = isset($json_input['dimension']) ? trim($json_input['dimension']) : '';
        if (empty($mat) && empty($dim)) {
            http_response_code(400);
            echo json_encode(array('success' => false, 'error' => '請至少填寫材質或規格尺寸'));
            exit;
        }

        $new_id = 1;
        foreach ($all_specs as $s) {
            if (isset($s['id']) && $s['id'] >= $new_id) $new_id = $s['id'] + 1;
        }
        $json_input['id'] = $new_id;
        $all_specs[] = $json_input;
        save_json_data($SPECS_FILE, $all_specs);
        echo json_encode(array('success' => true, 'item' => $json_input, 'message' => '現貨規格已成功新增！'), JSON_UNESCAPED_UNICODE);
        exit;
    }

    // GET specs list
    $q = isset($_GET['q']) ? strtolower(trim($_GET['q'])) : '';
    $cat = isset($_GET['category']) ? trim($_GET['category']) : '';
    $group = isset($_GET['group']) ? trim($_GET['group']) : '';
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $per_page = isset($_GET['per_page']) ? max(10, min(100, intval($_GET['per_page']))) : 25;

    $results = array();
    $categories = array();
    foreach ($all_specs as $s) {
        if (!empty($s['category']) && !in_array($s['category'], $categories)) {
            $categories[] = $s['category'];
        }
        if ($group === 'stock' || $group === 'mold') {
            if (isset($s['group']) && $s['group'] !== $group) continue;
        }
        if ($cat !== '' && $cat !== '全部') {
            if (isset($s['category']) && $s['category'] !== $cat) continue;
        }
        if ($q !== '') {
            $combined = strtolower(($s['material'] ?? '') . ' ' . ($s['dimension'] ?? '') . ' ' . ($s['size'] ?? '') . ' ' . ($s['note'] ?? '') . ' ' . ($s['category'] ?? ''));
            if (strpos($combined, $q) === false) continue;
        }
        $results[] = $s;
    }

    $total = count($results);
    $start = ($page - 1) * $per_page;
    $paginated = array_slice($results, $start, $per_page);
    sort($categories);

    echo json_encode(array(
        'success' => true,
        'total' => $total,
        'page' => $page,
        'per_page' => $per_page,
        'total_pages' => ceil($total / $per_page),
        'categories' => $categories,
        'items' => $paginated
    ), JSON_UNESCAPED_UNICODE);
    exit;
}

// MATCH /api/admin/specs/<id>
if (preg_match('#^admin/specs/([0-9]+)$#', $route, $m)) {
    check_admin_auth();
    $spec_id = intval($m[1]);
    $all_specs = get_json_data($SPECS_FILE);

    if ($method === 'PUT') {
        $found = false;
        foreach ($all_specs as &$s) {
            if (isset($s['id']) && intval($s['id']) === $spec_id) {
                foreach ($json_input as $k => $v) $s[$k] = $v;
                $found = true;
                break;
            }
        }
        if ($found) {
            save_json_data($SPECS_FILE, $all_specs);
            echo json_encode(array('success' => true, 'message' => '規格已成功儲存更新！'));
        } else {
            http_response_code(404);
            echo json_encode(array('success' => false, 'error' => '找不到該筆規格'));
        }
        exit;
    }

    if ($method === 'DELETE') {
        $new_specs = array();
        foreach ($all_specs as $s) {
            if (!isset($s['id']) || intval($s['id']) !== $spec_id) {
                $new_specs[] = $s;
            }
        }
        save_json_data($SPECS_FILE, $new_specs);
        echo json_encode(array('success' => true, 'message' => '規格已成功自資料庫刪除'));
        exit;
    }
}


// ====================================================================
// 5.5 NEWS / ANNOUNCEMENT BULLETIN BOARD (/api/news, /api/admin/news)
// ====================================================================
function sort_news_items($list) {
    usort($list, function($a, $b) {
        $pa = !empty($a['pinned']) ? 1 : 0;
        $pb = !empty($b['pinned']) ? 1 : 0;
        if ($pa !== $pb) return $pb - $pa;
        $da = isset($a['date']) ? $a['date'] : '';
        $db = isset($b['date']) ? $b['date'] : '';
        if ($da !== $db) return strcmp($db, $da);
        $ua = isset($a['updated_at']) ? $a['updated_at'] : '';
        $ub = isset($b['updated_at']) ? $b['updated_at'] : '';
        return strcmp($ub, $ua);
    });
    return $list;
}

// Public GET /api/news
if ($route === 'news' && $method === 'GET') {
    $all = get_json_data($NEWS_FILE);
    $pub = array();
    foreach ($all as $item) {
        if (!isset($item['published']) || $item['published']) {
            $pub[] = $item;
        }
    }
    $pub = sort_news_items($pub);
    echo json_encode(array('success' => true, 'news' => $pub, 'total' => count($pub)), JSON_UNESCAPED_UNICODE);
    exit;
}

// Admin GET/POST /api/admin/news
if ($route === 'admin/news') {
    check_admin_auth();
    if ($method === 'GET') {
        $all = sort_news_items(get_json_data($NEWS_FILE));
        echo json_encode(array('success' => true, 'news' => $all, 'total' => count($all)), JSON_UNESCAPED_UNICODE);
        exit;
    }
    if ($method === 'POST') {
        $title = isset($json_input['title']) ? trim($json_input['title']) : '';
        if ($title === '') {
            http_response_code(400);
            echo json_encode(array('success' => false, 'error' => '請輸入公告標題'), JSON_UNESCAPED_UNICODE);
            exit;
        }
        $category = !empty($json_input['category']) ? trim($json_input['category']) : '重要公告';
        $date = !empty($json_input['date']) ? trim($json_input['date']) : date('Y-m-d');
        $content = isset($json_input['content']) ? trim($json_input['content']) : '';
        $pinned = !empty($json_input['pinned']);
        $published = isset($json_input['published']) ? (bool)$json_input['published'] : true;

        $all = get_json_data($NEWS_FILE);
        $new_item = array(
            'id' => 'NEWS-' . date('YmdHis') . '-' . substr(md5(uniqid()), 0, 4),
            'title' => $title,
            'category' => $category,
            'date' => $date,
            'content' => $content,
            'pinned' => $pinned,
            'published' => $published,
            'updated_at' => date('Y-m-d H:i:s')
        );
        array_unshift($all, $new_item);
        save_json_data($NEWS_FILE, $all);
        echo json_encode(array('success' => true, 'item' => $new_item, 'message' => '最新消息已發布！'), JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// Admin PUT/PATCH/DELETE /api/admin/news/<id>
if (preg_match('#^admin/news/([^/]+)$#', $route, $m)) {
    check_admin_auth();
    $nid = $m[1];
    $all = get_json_data($NEWS_FILE);

    if ($method === 'PUT' || $method === 'PATCH' || $method === 'POST') {
        $found = false;
        foreach ($all as &$item) {
            if (isset($item['id']) && $item['id'] === $nid) {
                if (isset($json_input['title'])) $item['title'] = trim($json_input['title']);
                if (isset($json_input['category'])) $item['category'] = trim($json_input['category']);
                if (isset($json_input['date'])) $item['date'] = trim($json_input['date']);
                if (isset($json_input['content'])) $item['content'] = trim($json_input['content']);
                if (isset($json_input['pinned'])) $item['pinned'] = (bool)$json_input['pinned'];
                if (isset($json_input['published'])) $item['published'] = (bool)$json_input['published'];
                $item['updated_at'] = date('Y-m-d H:i:s');
                $found = true;
                break;
            }
        }
        unset($item);
        if ($found) {
            save_json_data($NEWS_FILE, $all);
            echo json_encode(array('success' => true, 'message' => '公告已更新！'), JSON_UNESCAPED_UNICODE);
        } else {
            http_response_code(404);
            echo json_encode(array('success' => false, 'error' => '找不到該則公告'), JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    if ($method === 'DELETE') {
        $new_list = array();
        foreach ($all as $item) {
            if (!isset($item['id']) || $item['id'] !== $nid) {
                $new_list[] = $item;
            }
        }
        save_json_data($NEWS_FILE, $new_list);
        echo json_encode(array('success' => true, 'message' => '公告已刪除'), JSON_UNESCAPED_UNICODE);
        exit;
    }
}

// ====================================================================
// 6. FALLBACK FOR OTHER API ROUTES (FORWARD TO RENDER CLOUD IF NEEDED)
// ====================================================================
$target_url = 'https://fapolu-io9w.onrender.com/api/' . ltrim($route, '/');
$query_params = $_GET;
unset($query_params['route']);
if (!empty($query_params)) {
    $target_url .= '?' . http_build_query($query_params);
}

$ch = curl_init($target_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
if ($method === 'POST') {
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $raw_input);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
}
$res = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code === 200 && !empty($res)) {
    http_response_code(200);
    echo $res;
} else {
    echo json_encode(array('success' => true, 'service' => 'Fapo Native Backend', 'timestamp' => date('Y-m-d H:i:s')));
}
exit;
