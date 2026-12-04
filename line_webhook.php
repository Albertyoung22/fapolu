<?php
// Force Asia/Taipei Timezone (UTC+8) across all system operations
date_default_timezone_set('Asia/Taipei');

// LINE Official Account Webhook - AI Smart Customer Service for FAPO Enterprise
// Supports: Natural Language Understanding, Metal Knowledge Base, Photo Intake, Lead Escalation
error_reporting(0);
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');

// 暫停 @602jdoua 自動回覆與發訊作業（改主打 @884klius；日後要恢復改為 false 即可）
if (!defined('FAPO_PAUSE_602JDOUA')) define('FAPO_PAUSE_602JDOUA', true);
if (FAPO_PAUSE_602JDOUA) {
    echo json_encode(array('status' => 'paused', 'account' => '@602jdoua', 'message' => '已暫停 @602jdoua 自動回覆，目前主打 @884klius 24H 智慧客服'), JSON_UNESCAPED_UNICODE);
    exit;
}

$cfg_file = __DIR__ . '/line_config.json';
if (!file_exists($cfg_file)) $cfg_file = __DIR__ . '/data/line_config.json';
$cfg = file_exists($cfg_file) ? json_decode(file_get_contents($cfg_file), true) : array();

$channel_secret = !empty($cfg['channel_secret']) ? $cfg['channel_secret'] : '42edd2f396b1d4c5697fec7616caecb8';
$access_token = !empty($cfg['channel_access_token']) ? $cfg['channel_access_token'] : 'OYxWmTRvLTCInR9X22g/muRg5xuEeb3UHLfgv9O9NSxFZXqF3MxbgdDCCXJG0ZeCpZyMTuA4SV+2zoBNmVqCvXpofkbV6MGm66v4hDBfCYTYoSuAq+QPnmn/5lZ3ss5FN1tBzoQ5OjGtqNqe/qUYzwdB04t89/1O/w1cDnyilFU=';
$admin_ids = !empty($cfg['admin_user_ids']) ? $cfg['admin_user_ids'] : array('U61e3e6e073b76a54d63b7dcb30744c63');

$raw_body = file_get_contents('php://input');

// Verify Signature if header present
$signature = isset($_SERVER['HTTP_X_LINE_SIGNATURE']) ? $_SERVER['HTTP_X_LINE_SIGNATURE'] : '';
if (!empty($signature) && !empty($channel_secret)) {
    $hash = base64_encode(hash_hmac('sha256', $raw_body, $channel_secret, true));
    if (!hash_equals($hash, $signature)) {
        http_response_code(400);
        echo json_encode(array('error' => 'Invalid signature'));
        exit;
    }
}

$data = json_decode($raw_body, true);
if (!$data || empty($data['events'])) {
    echo json_encode(array('status' => 'ok', 'message' => 'LINE Webhook Ready'));
    exit;
}

// ==========================================
// LINE API HELPERS
// ==========================================
function reply_messages($reply_token, $messages) {
    global $access_token;
    $ch = curl_init('https://api.line.me/v2/bot/message/reply');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array(
        'replyToken' => $reply_token,
        'messages' => $messages
    ), JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: Bearer ' . $access_token
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    curl_close($ch);
    return $res;
}

function push_to_admins($messages) {
    require_once __DIR__ . '/line_notify_helper.php';
    $res = fapo_send_line_whitelist($messages, 'line_lead');
    return !empty($res['ok']);
}

function get_user_profile($user_id) {
    global $access_token;
    $ch = curl_init("https://api.line.me/v2/bot/profile/{$user_id}");
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Authorization: Bearer ' . $access_token));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 4);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    curl_close($ch);
    return json_decode($res, true) ?: array('displayName' => '訪客');
}

function download_message_content($message_id, $save_path) {
    global $access_token;
    $ch = curl_init("https://api-data.line.me/v2/bot/message/{$message_id}/content");
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Authorization: Bearer ' . $access_token));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $bin = curl_exec($ch);
    curl_close($ch);
    if (!empty($bin)) {
        @file_put_contents($save_path, $bin);
        return true;
    }
    return false;
}

// ==========================================
// AI REASONING & DOMAIN KNOWLEDGE ENGINE
// ==========================================
function process_customer_text($text, $user_profile) {
    $t = mb_strtolower(trim($text), 'UTF-8');
    $uname = isset($user_profile['displayName']) ? $user_profile['displayName'] : '老闆/先進';

    // 1. Phone number detection (Customer leaving contact info)
    if (preg_match('/(09\d{2}[- ]?\d{3}[- ]?\d{3}|0\d{1,2}[- ]?\d{7,8})/', $text, $matches)) {
        $detected_phone = $matches[1];
        
        // Save inquiry record
        $local_file = __DIR__ . '/data/metal_inquiries.json';
        $inquiries = file_exists($local_file) ? (json_decode(@file_get_contents($local_file), true) ?: array()) : array();
        $tid = 'REQ-' . (1000 + count($inquiries) + 1);
        $new_item = array(
            'id' => $tid,
            'companyName' => "LINE客戶 ({$uname})",
            'contactPerson' => $uname,
            'contactPhone' => $detected_phone,
            'contactEmail' => 'LINE即時對話',
            'inquiryMaterial' => $text,
            'deliveryCounty' => 'LINE洽詢派單',
            'inquiryMessage' => "客戶在LINE留下電話：{$detected_phone}，完整訊息：{$text}",
            'drawingUrl' => '',
            'timestamp' => date('Y-m-d H:i:s'),
            'status' => 'pending'
        );
        array_unshift($inquiries, $new_item);
        @file_put_contents($local_file, json_encode($inquiries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        // Alert Boss & Sales Team via Flex Card immediately
        $clean_phone = preg_replace('/[^\d\+]/', '', $detected_phone);
        $alert_flex = array(
            'type' => 'flex',
            'altText' => "🚨【LINE留單速撥】{$uname}（{$detected_phone}）留下電話！",
            'contents' => array(
                'type' => 'bubble',
                'header' => array(
                    'type' => 'box', 'layout' => 'vertical', 'backgroundColor' => '#dc2626', 'paddingAll' => '14px',
                    'contents' => array(
                        array('type' => 'text', 'text' => '🚨 LINE 客戶留下聯絡電話！', 'weight' => 'bold', 'color' => '#ffffff', 'size' => 'md'),
                        array('type' => 'text', 'text' => '請業務在 3 分鐘內直撥回電爭取成交', 'color' => '#fecaca', 'size' => 'xs', 'margin' => 'xs')
                    )
                ),
                'body' => array(
                    'type' => 'box', 'layout' => 'vertical', 'paddingAll' => '16px', 'spacing' => 'sm',
                    'contents' => array(
                        array('type' => 'text', 'text' => "👤 暱稱：{$uname}", 'size' => 'sm', 'weight' => 'bold'),
                        array('type' => 'text', 'text' => "📞 電話：{$detected_phone}", 'size' => 'md', 'color' => '#0284c7', 'weight' => 'bold'),
                        array('type' => 'text', 'text' => "💬 對話需求：\n{$text}", 'size' => 'xs', 'color' => '#475569', 'wrap' => true, 'margin' => 'sm')
                    )
                ),
                'footer' => array(
                    'type' => 'box', 'layout' => 'vertical',
                    'contents' => array(
                        array(
                            'type' => 'button',
                            'action' => array('type' => 'uri', 'label' => "📞 馬上致電 {$uname}", 'uri' => 'tel:' . $clean_phone),
                            'style' => 'primary', 'color' => '#059669', 'height' => 'sm'
                        )
                    )
                )
            )
        );
        push_to_admins(array($alert_flex));

        return array(
            'type' => 'text',
            'text' => "收到！感謝 {$uname} 留下聯絡電話（{$detected_phone}）！🤝\n\n我們的業務工程師已收到通報單（單號 {$tid}），將在 5~10 分鐘內親自致電給您，為您核對規格並提供最佳的含運報價！\n\n若您手邊有設計草圖或 CAD 檔案，也可以直接在此對話框上傳照片喔！"
        );
    }

    // 2. Request for human sales / call
    if (strpos($t, '真人') !== false || strpos($t, '找業務') !== false || strpos($t, '電話') !== false || strpos($t, '打給') !== false || strpos($t, '專人') !== false || strpos($t, '老闆') !== false) {
        // Alert Admins
        push_to_admins(array(array(
            'type' => 'text',
            'text' => "🔔【LINE 即時轉真人通知】\n客戶「{$uname}」正在對話室詢問真人專員！\n您可以開啟手機「LINE 官方帳號 App」直接切換真人回覆。"
        )));

        return array(
            'type' => 'text',
            'text' => "{$uname} 您好！沒問題，已為您通知線上值班業務主管！\n\n您也可以直接致電法寶實業各區營運中心，專員將立即為您報價：\n\n🏛️ 台北總部：02-27183134\n🏭 台中物流廠：04-22584931 (大型裁板與現貨中心)\n🏭 台南雙廠區：06-7263666 (南部發貨基地)\n\n或者請直接在此輸入您的【公司】與【聯絡電話】，我們主管將於 5 分鐘內主動回電給您！"
        );
    }

    // 3. Factory locations & addresses
    if (strpos($t, '地址') !== false || strpos($t, '廠區') !== false || strpos($t, '在哪') !== false || strpos($t, '交通') !== false || strpos($t, '台中廠') !== false || strpos($t, '台南廠') !== false || strpos($t, '台北') !== false) {
        return array(
            'type' => 'text',
            'text' => "法寶實業深耕台灣近 40 年，全台北中南服務據點如下：\n\n"
                    . "📍 台北總公司 (貿易與北部調度)\n"
                    . "地址：台北市民權東路三段136號3樓之5\n"
                    . "電話：(02) 2718-3134\n\n"
                    . "📍 台中物流中心 (現貨儲運與大型鋸切)\n"
                    . "地址：台中市西屯區台灣大道四段五巷167號 (近國1沙鹿交流道)\n"
                    . "電話：(04) 2258-4931\n\n"
                    . "📍 台南營運中心 (佳里倉 & 麻豆新廠園區)\n"
                    . "地址：台南市麻豆區麻柚路446號 / 佳里區子良里子龍廟40-23號\n"
                    . "電話：(06) 726-3666\n\n"
                    . "全台每日皆有排定專車配送，急件最快當日/隔日可送達廠區！"
        );
    }

    // 4. Material Specific: 7075 (Aerospace Ultra-Hard)
    if (strpos($t, '7075') !== false || strpos($t, '航太') !== false || strpos($t, '超硬') !== false) {
        return array(
            'type' => 'text',
            'text' => "{$uname} 您好！關於【7075 航太級超硬鋁合金】：\n\n"
                    . "✨ 法寶特點：\n"
                    . "• 狀態：常備 7075-T6 / T651 預拉伸板與厚棒。\n"
                    . "• 消除應力處理：高速 CNC 切削後「絕不翹曲變形」，真平度極佳！\n"
                    . "• 應用：高強度結構件、治具底板、模具、航太與半導體載台。\n"
                    . "• 庫存尺寸：厚度 5mm 至 250mm 均有現貨，支援微米級精準裁切。\n\n"
                    . "請問您需要的是【厚度幾 mm】？長寬尺寸與數量大約是多少？我立刻幫您查台中/台南庫存！"
        );
    }

    // 5. Material Specific: 6061 (Structural / Anodizing)
    if (strpos($t, '6061') !== false || strpos($t, '陽極') !== false || strpos($t, '結構鋁') !== false) {
        return array(
            'type' => 'text',
            'text' => "{$uname} 您好！【6061-T6 / T651 結構鋁合金】是法寶最暢銷的現貨王牌：\n\n"
                    . "✨ 特點與優勢：\n"
                    . "• 良好耐蝕性與極佳焊接性能，陽極氧化著色效果非常均勻。\n"
                    . "• 現貨在庫：薄板、厚板（CM3800重型鋸切）、圓棒、扁條、無縫鋁管全規格全台最齊。\n"
                    . "• 廠內提供倒角、粗銑、精密雙面洗平服務。\n\n"
                    . "請問您這次大概需要幾片？送貨地點在北部、中部還是南部呢？"
        );
    }

    // 6. Material Specific: 5083 (Marine / Corrosion resistant)
    if (strpos($t, '5083') !== false || strpos($t, '耐海水') !== false || strpos($t, '船用') !== false || strpos($t, '耐蝕') !== false) {
        return array(
            'type' => 'text',
            'text' => "{$uname} 您好！【5083-H112 / H321 防鏽鋁板】：\n\n"
                    . "✨ 專業技術特性：\n"
                    . "• 非熱處理合金中強度最高級別，極耐海水、化學液體腐蝕與鹽霧。\n"
                    . "• 具備優異焊接性，焊道強度保留率業界最高，常用於半導體洗滌塔、造船、壓力容器。\n"
                    . "• 台中倉備有大規格現貨板料。\n\n"
                    . "請問預計加工的長寬尺寸是多少呢？需要附原廠材質證明書 (Mill Sheet) 嗎？"
        );
    }

    // 7. Extrusion & Mold (鋁擠型、模具)
    if (strpos($t, '擠型') !== false || strpos($t, '開模') !== false || strpos($t, '模具') !== false || strpos($t, '斷面') !== false) {
        return array(
            'type' => 'text',
            'text' => "{$uname} 您好！法寶實業擁有【全台最大擠型資料庫】：\n\n"
                    . "💡 免開模費專區：\n"
                    . "我們建置了 2,557 種「標準斷面現成模具」，圓管、方管、扁條、角鋁、散熱片等直接調料，替您省下數萬元開模費與試模週期！\n\n"
                    . "🛠️ 客製開模設計：\n"
                    . "若需特殊結構斷面，我們工程團隊提供 2D/3D 圖面拆解、開模擠型、陽極表面處理一貫化出貨。\n\n"
                    . "歡迎直接拍下圖面發過來，我馬上請擠型工程師為您比對免開模規格！"
        );
    }

    // 8. General fallback: Friendly & Intelligent Guidance
    return array(
        'type' => 'text',
        'text' => "{$uname} 您好！感謝您的訊息！🤝\n\n"
                . "我是法寶實業的線上業務特助。我們專營：\n"
                . "• 6061、7075、5083、2024 現貨鋁合金板棒裁切\n"
                . "• 2,557 項免開模擠型斷面庫\n"
                . "• 大型 CNC 五軸龍門銑床代料加工\n\n"
                . "您手邊有【材料規格】或【需要報價的尺寸】嗎？\n"
                . "直接輸入規格（或拍照上傳便條紙/CAD圖面），我立刻幫您安排排單試算！"
    );
}

// ==========================================
// EVENT PROCESSING LOOP
// ==========================================
foreach ($data['events'] as $event) {
    $type = isset($event['type']) ? $event['type'] : '';
    $reply_token = isset($event['replyToken']) ? $event['replyToken'] : '';
    $user_id = isset($event['source']['userId']) ? $event['source']['userId'] : '';

    $profile = !empty($user_id) ? get_user_profile($user_id) : array('displayName' => '貴賓');

    // Auto-record @602jdoua friend (displayName + userId) so /admin whitelist can 1-click add
    if (!empty($user_id)) {
        $kf_dir = __DIR__ . '/data';
        if (!is_dir($kf_dir)) @mkdir($kf_dir, 0755, true);
        $kf_file = $kf_dir . '/line_602_known_friends.json';
        $kf_list = file_exists($kf_file) ? (json_decode(@file_get_contents($kf_file), true) ?: array()) : array();
        $kf_list[$user_id] = array(
            'user_id' => $user_id,
            'name' => !empty($profile['displayName']) ? $profile['displayName'] : '好友',
            'last_seen' => date('Y-m-d H:i:s')
        );
        @file_put_contents($kf_file, json_encode($kf_list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    // EVENT: FOLLOW (New Friend Added)
    if ($type === 'follow') {
        $welcome_text = "您好！歡迎加入【法寶實業有限公司】官方 LINE！🌸\n\n"
                      . "深耕台灣近 40 年，為半導體、高科技設備與傳統製造業提供高品質鋁合金材料及精密加工整合服務。\n\n"
                      . "我是您的線上業務工程特助，在此對話框您可以：\n"
                      . "1️⃣ 詢問現貨規格庫存（6061、7075、5083、圓棒、扁條）\n"
                      . "2️⃣ 拍照傳圖直接估價（支援手繪尺寸與 CAD 截圖）\n"
                      . "3️⃣ 查詢台北總部、台中廠、台南廠專車趟次\n"
                      . "4️⃣ 留下電話，專人 5 分鐘內主動回撥\n\n"
                      . "請問今天有什麼材料或加工尺寸我可以先為您服務？";
        
        reply_messages($reply_token, array(array('type' => 'text', 'text' => $welcome_text)));
        continue;
    }

    // EVENT: MESSAGE
    if ($type === 'message') {
        $msg_type = isset($event['message']['type']) ? $event['message']['type'] : '';

        // Case A: Image received (Drawing / Sketch)
        if ($msg_type === 'image') {
            $msg_id = $event['message']['id'];
            $upload_dir = __DIR__ . '/static/uploads/drawings';
            if (!file_exists($upload_dir)) @mkdir($upload_dir, 0755, true);
            $filename = "line_{$msg_id}.jpg";
            $save_path = $upload_dir . '/' . $filename;
            
            download_message_content($msg_id, $save_path);
            $img_url = "https://www.fapolu.com.tw/static/uploads/drawings/{$filename}";

            // Register in inquiries
            $local_file = __DIR__ . '/data/metal_inquiries.json';
            $inquiries = file_exists($local_file) ? (json_decode(@file_get_contents($local_file), true) ?: array()) : array();
            $tid = 'REQ-' . (1000 + count($inquiries) + 1);
            $new_item = array(
                'id' => $tid,
                'companyName' => "LINE客戶 ({$profile['displayName']})",
                'contactPerson' => $profile['displayName'],
                'contactPhone' => 'LINE傳圖',
                'contactEmail' => 'LINE對話',
                'inquiryMaterial' => '圖面估價',
                'deliveryCounty' => '未指定',
                'inquiryMessage' => "客戶在LINE上傳圖檔/便條紙照片",
                'drawingUrl' => $img_url,
                'timestamp' => date('Y-m-d H:i:s'),
                'status' => 'pending'
            );
            array_unshift($inquiries, $new_item);
            @file_put_contents($local_file, json_encode($inquiries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // Alert Boss via Flex Card with Image
            $alert_flex = array(
                'type' => 'flex',
                'altText' => "📸【LINE客戶傳圖】{$profile['displayName']} 上傳了圖面照片！",
                'contents' => array(
                    'type' => 'bubble',
                    'hero' => array(
                        'type' => 'image', 'url' => $img_url, 'size' => 'full', 'aspectRatio' => '20:13', 'aspectMode' => 'cover'
                    ),
                    'body' => array(
                        'type' => 'box', 'layout' => 'vertical', 'paddingAll' => '16px', 'spacing' => 'sm',
                        'contents' => array(
                            array('type' => 'text', 'text' => "📸 客戶上傳新圖面 ({$tid})", 'weight' => 'bold', 'color' => '#0f172a', 'size' => 'md'),
                            array('type' => 'text', 'text' => "客戶：{$profile['displayName']}", 'size' => 'sm', 'color' => '#64748b'),
                            array('type' => 'text', 'text' => '已自動存檔，請點擊下方按鈕檢視清晰原圖或於後台審核。', 'size' => 'xs', 'color' => '#94a3b8', 'wrap' => true)
                        )
                    ),
                    'footer' => array(
                        'type' => 'box', 'layout' => 'vertical', 'spacing' => 'sm',
                        'contents' => array(
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '🔍 開啟高解析度圖檔', 'uri' => $img_url), 'style' => 'primary', 'color' => '#0284c7', 'height' => 'sm'),
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '📋 前往管理後台', 'uri' => 'https://www.fapolu.com.tw/admin.html'), 'style' => 'secondary', 'height' => 'sm')
                        )
                    )
                )
            );
            push_to_admins(array($alert_flex));

            // Reply to Customer
            $reply_text = "收到 {$profile['displayName']} 您傳送的圖面照片了！📸\n\n"
                        . "字跡與線條很清晰，系統已為您建立工程案件（單號 {$tid}），工程部門正在檢視規格。\n\n"
                        . "請問這批工件：\n"
                        . "1. 預計需要的【數量】大約是多少件？\n"
                        . "2. 預計【送貨地點】是在哪一個縣市呢？\n"
                        . "3. 能否請您留下【貴公司寶號】與【聯絡電話】，我們專屬業務將於 10 分鐘內為您完成報價算料！";
            
            reply_messages($reply_token, array(array('type' => 'text', 'text' => $reply_text)));
            continue;
        }

        // Case B: Text received
        if ($msg_type === 'text') {
            $user_text = trim(isset($event['message']['text']) ? $event['message']['text'] : '');

            // Quick Admin ID Query (Free Reply API — 0 quota cost!)
            if (in_array($user_text, array('#查詢ID', '#myid', '查ID', '#登記管理員', '登記管理員'), true)) {
                $dn = !empty($profile['displayName']) ? $profile['displayName'] : '同仁';
                $id_msg = "👤 暱稱：{$dn}\n🔑 您在【法寶實業 @602jdoua】的 LINE User ID：\n{$user_id}\n\n"
                        . "✅ 系統已自動將您的暱稱與 ID 記錄到法寶後台！\n"
                        . "請主管登入後台（/admin）➔ 點「🔔 LINE 白名單與額度」，即可一鍵把您加入固定通知名單。";
                reply_messages($reply_token, array(array('type' => 'text', 'text' => $id_msg)));
                continue;
            }
            
            // Skip processing if message is from admin itself to avoid loop
            if (in_array($user_id, $admin_ids) && (strpos($user_text, '⚡') === 0 || strpos($user_text, '🌸') === 0 || strpos($user_text, '🚨') === 0)) {
                continue;
            }

            $response_msg = process_customer_text($user_text, $profile);
            reply_messages($reply_token, array($response_msg));
            continue;
        }
    }
}

echo json_encode(array('status' => 'success'));
