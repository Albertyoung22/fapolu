<?php
/**
 * FAPO Enterprise - Autonomous B2B Lead Hunting & Outreach Daemon
 * (法寶實業 · 全自動潛在客戶網路探勘與自動推展引擎)
 * 
 * 支援：
 * 1. Plesk 定時排程執行 (CLI cron)
 * 2. Web API 授權觸發 (HTTP GET/POST with token)
 * 3. 自動探勘新客群 ➔ 自動分析產業 ➔ 自動撰寫專屬痛點開發信 ➔ 自動排程寄出 ➔ 自動回報管理員
 */

error_reporting(0);
ini_set('display_errors', '0');
set_time_limit(300); // 5 minutes max runtime

$is_cli = (php_sapi_name() === 'cli');
$auth_key = 'FapoluAutopilot2026';

// Check authorization if called via Web
if (!$is_cli) {
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    $req_key = $_GET['key'] ?? $_POST['key'] ?? '';
    if ($req_key !== $auth_key) {
        http_response_code(403);
        echo json_encode(array('success' => false, 'error' => 'Unauthorized: Invalid autopilot key'));
        exit;
    }
}

$leads_file = __DIR__ . '/data/b2b_leads.json';
if (!file_exists($leads_file)) {
    $leads_file = __DIR__ . '/../data/b2b_leads.json';
}

$log_file = __DIR__ . '/data/autopilot_history.log';

function autopilot_log($msg) {
    global $log_file;
    $entry = "[" . date('Y-m-d H:i:s') . "] " . $msg . "\n";
    @file_put_contents($log_file, $entry, FILE_APPEND);
    return $entry;
}

// Rock-solid TLS SMTP Sender via Gmail
function send_fapo_mail($to, $subject, $body_html, &$debug_out = '', $from_name = '法寶實業有限公司 FAPO') {
    $user = 'service@fapolu.com.tw';
    $pass = 'FapoMail2026!';
    $host = '127.0.0.1';
    $port = 25;
    // from_name passed as argument

    $sock = @fsockopen($host, $port, $errno, $errstr, 10);
    if (!$sock) {
        $debug_out = "Socket connect failed: $errno $errstr";
        return false;
    }

    $banner = fgets($sock, 512);
    fputs($sock, "EHLO fapolu.com.tw\r\n");
    while ($l = fgets($sock, 512)) {
        if (substr($l, 3, 1) === ' ') break;
    }

    fputs($sock, "AUTH LOGIN\r\n");
    fgets($sock, 512);

    fputs($sock, base64_encode($user) . "\r\n");
    fgets($sock, 512);

    fputs($sock, base64_encode($pass) . "\r\n");
    $auth_res = fgets($sock, 512);
    if (substr($auth_res, 0, 3) !== '235') {
        fclose($sock);
        $debug_out = "AUTH failed: $auth_res";
        return false;
    }

    fputs($sock, "MAIL FROM:<$user>\r\n");
    fgets($sock, 512);

    $to_list = is_array($to) ? $to : preg_split('/[,;]+/', $to);
    foreach ($to_list as $single_to) {
        $single_to = trim($single_to);
        if (!empty($single_to)) {
            fputs($sock, "RCPT TO:<$single_to>\r\n");
            fgets($sock, 512);
        }
    }

    fputs($sock, "DATA\r\n");
    fgets($sock, 512);

    $to_header = is_array($to) ? implode(', ', $to) : $to;
    $headers = "From: =?UTF-8?B?" . base64_encode($from_name) . "?= <$user>\r\n";
    $headers .= "Reply-To: service@fapolu.com.tw\r\n";
    $headers .= "To: $to_header\r\n";
    $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "Date: " . date('r') . "\r\n";

    fputs($sock, $headers . "\r\n" . $body_html . "\r\n.\r\n");
    $send_res = fgets($sock, 512);

    fputs($sock, "QUIT\r\n");
    fclose($sock);
    $debug_out = "Result: " . trim($send_res);
    return (substr($send_res, 0, 3) === '250');
}

// -------------------------------------------------------------
// CURATED TARGET INDUSTRY RADAR LIST (Auto-Rotating Prospect Pool)
// -------------------------------------------------------------
$prospective_pool = array(
    array(
        'company_name' => '志聖工業股份有限公司 (Csun Mfg.)',
        'industry_key' => 'semiconductor',
        'industry_name' => '半導體與真空設備製造',
        'website' => 'https://www.csun.com.tw',
        'email' => 'service@csun.com.tw',
        'phone' => '02-26786999',
        'fb_url' => 'https://www.facebook.com/csunmfg',
        'notes' => '半導體先進封裝載板、真空烘烤設備龍頭，高溫高真空腔體需抗變形鋁板'
    ),
    array(
        'company_name' => '群翊工業股份有限公司 (GPI - Group Up Industrial)',
        'industry_key' => 'semiconductor',
        'industry_name' => '半導體與真空設備製造',
        'website' => 'https://www.groupup.com.tw',
        'email' => 'sales@groupup.com.tw',
        'phone' => '03-3286888',
        'notes' => '晶圓級先進封裝乾燥烘烤設備，精密機架與高平整度鋁板常態採購廠'
    ),
    array(
        'company_name' => '上銀科技股份有限公司 (HIWIN Technologies)',
        'industry_key' => 'automation',
        'industry_name' => '自動化機械與機器人機構',
        'website' => 'https://www.hiwin.tw',
        'email' => 'hiwin@hiwin.tw',
        'phone' => '04-23594510',
        'fb_url' => 'https://www.facebook.com/hiwin.technologies',
        'notes' => '傳動元件與單軸機器人機體，大量採購 6061 與精密擠型型材'
    ),
    array(
        'company_name' => '台灣氣立股份有限公司 (CHELIC Automation)',
        'industry_key' => 'automation',
        'industry_name' => '自動化機械與機器人機構',
        'website' => 'https://www.chelic.com',
        'email' => 'sales@chelic.com',
        'phone' => '02-82925566',
        'fb_url' => 'https://www.facebook.com/TaiwanChelic',
        'notes' => '氣動元件與自動化機械手爪，需大量精密鋁擠型缸體與陽極氧化'
    ),
    array(
        'company_name' => '亞崴機電股份有限公司 (AWEA Mechatronic)',
        'industry_key' => 'precision_cnc',
        'industry_name' => '精密CNC車銑代工與五金加工',
        'website' => 'https://www.awea.com',
        'email' => 'sales@awea.com',
        'phone' => '03-5882666',
        'fb_url' => 'https://www.facebook.com/AWEAMechatronic',
        'notes' => '高階 CNC 工具機大廠，試車與機台零組件需大量結構鋁塊'
    ),
    array(
        'company_name' => '程泰機械股份有限公司 (Goodway Machine Corp.)',
        'industry_key' => 'precision_cnc',
        'industry_name' => '精密CNC車銑代工與五金加工',
        'website' => 'https://www.goodwaycnc.com',
        'email' => 'goodway@goodwaycnc.com',
        'phone' => '04-23591226',
        'fb_url' => 'https://www.facebook.com/GoodwayMachine',
        'notes' => '五軸同動車銑複合機製造商，結構夾治具鋁材常態採購'
    ),
    array(
        'company_name' => '力致科技股份有限公司 (Forcecon Tech)',
        'industry_key' => 'electronics_thermal',
        'industry_name' => '電子機構殼體與散熱模組',
        'website' => 'https://www.forcecon.com',
        'email' => 'sales@forcecon.com',
        'phone' => '03-5536666',
        'notes' => '筆電與 AI 伺服器散熱模組，鋁散熱排與熱導板關鍵供應商'
    ),
    array(
        'company_name' => '健策精密工業股份有限公司 (Jentech Precision)',
        'industry_key' => 'electronics_thermal',
        'industry_name' => '電子機構殼體與散熱模組',
        'website' => 'https://www.jentech.com.tw',
        'email' => 'sales@jentech.com.tw',
        'phone' => '03-3283288',
        'notes' => '晶片散熱均熱片 (Heat Spreader) 龍頭，超高真平度鋁合金需求'
    ),
    array(
        'company_name' => '雷虎科技股份有限公司 (Thunder Tiger Corp.)',
        'industry_key' => 'drone_aerospace',
        'industry_name' => '無人機、航太與精密載具',
        'website' => 'https://www.thundertiger.com',
        'email' => 'service@thundertiger.com',
        'phone' => '04-23591616',
        'fb_url' => 'https://www.facebook.com/ThunderTigerCorp',
        'notes' => '台灣軍工無人載具核心廠，需要超高強度 7075-T6 輕量化鋁件'
    ),
    array(
        'company_name' => '漢翔航空工業股份有限公司 (AIDC)',
        'industry_key' => 'drone_aerospace',
        'industry_name' => '無人機、航太與精密載具',
        'website' => 'https://www.aidc.com.tw',
        'email' => 'contact@aidc.com.tw',
        'phone' => '04-27020001',
        'notes' => '台灣航太與國防載具領頭羊，法寶 40 年長青服務標竿'
    )
);

// Load current leads
$leads = file_exists($leads_file) ? json_decode(file_get_contents($leads_file), true) : array();
if (!is_array($leads)) $leads = array();

$discovered_count = 0;
$dispatched_count = 0;
$run_logs = array();

// -------------------------------------------------------------
// STEP 1: AUTONOMOUS TARGET INGESTION & DISCOVERY
// -------------------------------------------------------------
$run_logs[] = autopilot_log("🚀 啟動全自動獵線巡航... 檢查潛在客群庫 (目前已有 " . count($leads) . " 筆)");

foreach ($prospective_pool as $p) {
    $exists = false;
    foreach ($leads as $cur) {
        if ($cur['company_name'] === $p['company_name'] || ($p['email'] && $cur['email'] === $p['email'])) {
            $exists = true;
            break;
        }
    }

    if (!$exists) {
        $cname = $p['company_name'];
        $ind_key = $p['industry_key'];
        $ind_name = $p['industry_name'];

        $pitch_subject = "【日系高精密材料供應】法寶實業 · 提供{$cname}日本 UACJ 5052 貼膜板與日系低應力特材支援";
        $pitch_body = "尊敬的 {$cname} 採購/研發工程團隊 您好：\n\n"
                    . "我們注意到貴公司在【{$ind_name}】領域擁有卓越的研發與製造實力！在精密治具、半導體設備與高階 CNC 加工中，鋁合金原材料的「平坦度、低殘留應力控制、雙面防刮保護與交期穩定度」往往直接決定良率與加工工時。\n\n"
                    . "法寶實業有限公司（FAPO Enterprise）創立於 1986 年，深耕台灣四十年，以【台南主力雙廠（麻豆廠・佳里廠）】為核心調度中心，串聯台中、台北四廠協同支援，近期業務核心聚焦於【日系高精密材料】在地供應與專案調貨：\n\n"
                    . "💎 【日本原裝 UACJ 5052 雙面貼膜鋁板（在台現貨 4~25mm）】：板面平整、低應力、雙面保護膜防刮傷，當日／隔日即可定寸裁切出貨。\n"
                    . "💎 【日系高精度特材專案調貨】：整合 YH 系列（超高平坦度低殘留應力）、High Spec 緊密公差板（省去雙面飛面工時）、HA 退火防變形不鏽鋼／銅合金與 ECO 無鉛無鈹 RoHS 環保材料。\n"
                    . "📌 【6061 / 7075-T651 預拉伸厚板與台製鋁扁條】：涵蓋常用精密板棒與鋁扁條現貨，1 片起切精準定寸，並可附原廠材質證明（MTR）。\n"
                    . "📌 【台南主力廠領銜四廠協同配送】：由台南麻豆／佳里主力廠核心調度，串聯台中、台北自營專屬車隊快速直達廠區，從規格判讀、跨國專案調貨到在地裁切單一窗口搞定。\n\n"
                    . "誠摯邀請貴司瀏覽日系高精密材料專區與現貨規格庫：\n"
                    . "👉 日系高精密材料專區：https://www.fapolu.com.tw/hakudo\n"
                    . "👉 鋁板與鋁扁條現貨檢索：https://www.fapolu.com.tw/specs\n\n"
                    . "若貴司有任何日系精密材料試樣、替代規格評估或圖面報價需求，歡迎直接回信或提供尺寸／圖檔，業務工程師將於營業時間內盡速回覆正式報價！\n\n"
                    . "祝 貴公司 商祺鼎盛、業務蒸蒸日上！\n\n"
                    . "--------------------------------------------------\n"
                    . "法寶實業有限公司 FAPO ENTERPRISE CO., LTD.\n"
                    . "創立於 1986 年 ‧ 四十年專業鋁合金與日系高精密材料供應商\n"
                    . "台南主力廠（麻豆／佳里）：(06) 726-3666｜台中廠：(04) 2258-4931｜台北總公司：(02) 2718-3134\n"
                    . "官方諮詢信箱：service@fapolu.com.tw\n"
                    . "日系高精密材料專區：https://www.fapolu.com.tw/hakudo\n"
                    . "--------------------------------------------------";

        $new_id = "LEAD-" . (count($leads) + 1001);
        $new_entry = array(
            'id' => $new_id,
            'company_name' => $cname,
            'industry_key' => $ind_key,
            'industry_name' => $ind_name,
            'website' => $p['website'] ?? '',
            'email' => $p['email'] ?? '',
            'phone' => $p['phone'] ?? '',
            'fb_url' => $p['fb_url'] ?? '',
            'ig_url' => $p['ig_url'] ?? '',
            'x_url' => $p['x_url'] ?? '',
            'status' => 'discovered',
            'notes' => $p['notes'] ?? '',
            'pitches' => array(
                'email_subject' => $pitch_subject,
                'email_body' => $pitch_body,
                'social_pitch' => "您好！看到貴公司【{$cname}】在{$ind_name}上的專業表現！法寶實業以台南主力雙廠為核心調度，主力供應日系高精密材料（在台現貨日本原裝 UACJ 5052 雙面貼膜鋁板 4~25mm，及 YH／High Spec／HA／ECO 日系專案特材），串聯台中、台北四廠定寸裁切直達。歡迎查閱專區：https://www.fapolu.com.tw/hakudo (台南主力廠專線: 06-726-3666)",
                'x_pitch' => "致 {$cname}：法寶實業主力供應日系高精密材料（日本原裝 UACJ 5052 貼膜鋁板現貨＋YH／High Spec／HA／ECO 專案調貨），低應力防變形、四廠協同定寸裁切。專區：https://www.fapolu.com.tw/hakudo"
            ),
            'created_at' => date('Y-m-d H:i:s'),
            'contacted_at' => null
        );

        $leads[] = $new_entry;
        $discovered_count++;
        $run_logs[] = autopilot_log("  [新客發掘] {$cname} ({$ind_name}) ➔ 已建立專屬推展文案");
    }
}

// -------------------------------------------------------------
// STEP 2: AUTONOMOUS OUTREACH DISPATCH (Safe rate-limiting: max 3 per cycle)
// -------------------------------------------------------------
$max_dispatch_per_run = 3;
$current_dispatched = 0;

foreach ($leads as &$lead) {
    if ($current_dispatched >= $max_dispatch_per_run) break;

    if ($lead['status'] === 'discovered' && !empty($lead['email']) && filter_var($lead['email'], FILTER_VALIDATE_EMAIL)) {
        $cname = $lead['company_name'];
        $to_email = $lead['email'];
        $subj = $lead['pitches']['email_subject'];
        $body_text = $lead['pitches']['email_body'];

        $body_html = '<div style="font-family: Arial, sans-serif; font-size: 15px; color: #1f1b16; line-height: 1.8; max-width: 680px; margin: 0 auto; padding: 24px; border: 1px solid #e5dccb; border-radius: 8px; background: #fcfbf8;">'
                   . '<div style="border-bottom: 2px solid #a62c22; padding-bottom: 12px; margin-bottom: 20px;">'
                   . '<h2 style="color: #a62c22; margin: 0; font-size: 20px;">法寶實業有限公司 FAPO ENTERPRISE</h2>'
                   . '<span style="font-size: 12px; color: #7f6e5d;">全方位鋁合金精密供應鏈 ‧ 創立於 1986 年</span>'
                   . '</div>'
                   . nl2br(htmlspecialchars($body_text))
                   . '<div style="margin-top: 30px; padding-top: 16px; border-top: 1px dashed #c4b59d; font-size: 12px; color: #8c7e6c; text-align: center;">'
                   . '若您未來不希望收到此類材料技術分享與規格詢價資訊，敬請回信通知，我們將立即將貴司移出清單。謝謝您！'
                   . '</div>'
                   . '</div>';

        $run_logs[] = autopilot_log("  [自動推展發信] 正在發送專屬開發信至 {$cname} ({$to_email})...");
        $mail_dbg = '';
        $sent = send_fapo_mail($to_email, $subj, $body_html, $mail_dbg);

        if ($sent) {
            $lead['status'] = 'email_sent';
            $lead['contacted_at'] = date('Y-m-d H:i:s');
            $lead['last_outreach_channel'] = 'email_autopilot';
            $current_dispatched++;
            $dispatched_count++;
            $run_logs[] = autopilot_log("    ✅ 發送成功！狀態已轉為 email_sent");
        } else {
            $run_logs[] = autopilot_log("    ❌ 發送詳情: " . $mail_dbg);
        }

        sleep(2);
    }
}

// Save updated leads database
file_put_contents($leads_file, json_encode($leads, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));


// -------------------------------------------------------------
// STEP 2.5: YANGTECH DIGITAL AUTOPILOT OUTREACH (揚州數位轉型自動推展)
// -------------------------------------------------------------
$yt_leads_file = __DIR__ . '/data/yangtech_b2b_leads.json';
if (!file_exists($yt_leads_file)) {
    $yt_leads_file = __DIR__ . '/../data/yangtech_b2b_leads.json';
}

$yt_dispatched_count = 0;
$yt_leads = array();
if (file_exists($yt_leads_file)) {
    $yt_leads = json_decode(file_get_contents($yt_leads_file), true) ?: array();
    $yt_max_dispatch = 2; // Max 2 per run

    foreach ($yt_leads as &$yt_lead) {
        if ($yt_dispatched_count >= $yt_max_dispatch) break;

        if ($yt_lead['status'] === 'discovered' && !empty($yt_lead['email']) && filter_var($yt_lead['email'], FILTER_VALIDATE_EMAIL)) {
            $yt_cname = $yt_lead['company_name'];
            $yt_to = $yt_lead['email'];
            $yt_subj = $yt_lead['pitches']['email_subject'] ?? "【數位轉型諮詢】為 {$yt_cname} 量身打造之智能雲端製造規格庫";
            $yt_body_text = $yt_lead['pitches']['email_body'] ?? '';

            $yt_body_html = '<div style="font-family: Arial, sans-serif; font-size: 15px; color: #1e293b; line-height: 1.8; max-width: 660px; margin: 0 auto; padding: 24px; border: 1px solid #ccfbf1; border-radius: 8px; background: #f0fdfa;">'
                          . '<div style="border-bottom: 2px solid #0d9488; padding-bottom: 12px; margin-bottom: 20px;">'
                          . '<h2 style="color: #0d9488; margin: 0; font-size: 20px;">揚州數位轉型整合 YangTech Digital</h2>'
                          . '<span style="font-size: 12px; color: #64748b;">煙花三月 ‧ 傳產賦能 ‧ 傳統製造業專屬雲端規格庫與自動估價系統</span>'
                          . '</div>'
                          . nl2br(htmlspecialchars($yt_body_text))
                          . '<div style="margin-top: 30px; padding-top: 16px; border-top: 1px dashed #99f6e4; font-size: 12px; color: #64748b; text-align: center;">'
                          . '若您未來不希望收到此類數位轉型技術分享資訊，敬請回信通知，我們將立即將貴司移出清單。謝謝您！'
                          . '</div></div>';

            $run_logs[] = autopilot_log("  [揚州自動推展] 正在發送轉型開發信至 {$yt_cname} ({$yt_to})...");
            $yt_dbg = '';
            $yt_sent = send_fapo_mail($yt_to, $yt_subj, $yt_body_html, $yt_dbg, '揚州數位轉型 (YangTech)');

            if ($yt_sent) {
                $yt_lead['status'] = 'email_sent';
                $yt_lead['contacted_at'] = date('Y-m-d H:i:s');
                $yt_lead['last_outreach_channel'] = 'email_autopilot';
                $yt_dispatched_count++;
                $run_logs[] = autopilot_log("    ✅ 揚州發送成功！狀態已轉為 email_sent");
            } else {
                $run_logs[] = autopilot_log("    ❌ 揚州發送詳情: " . $yt_dbg);
            }
            sleep(2);
        }
    }

    if ($yt_dispatched_count > 0) {
        @file_put_contents($yt_leads_file, json_encode($yt_leads, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        
        // 揚州拓客日報：專屬僅寄送給周先生 (youngtunchou@gmail.com)
        $yt_notify_body = "周先生 您好：\n\n"
                        . "揚州數位轉型 (YangTech) 自動拓客引擎已完成本次巡航！\n\n"
                        . "📊 本次執行摘要：\n"
                        . "・自動發送專屬製造業轉型信：{$yt_dispatched_count} 封\n"
                        . "・目前累計目標大廠企業庫： " . count($yt_leads) . " 家\n\n"
                        . "詳細名單、推展進度與客戶回覆，請隨時登入揚州後台查閱：\n"
                        . "👉 揚州管理中心：https://www.fapolu.com.tw/yangtech_admin.html\n\n"
                        . "祝 商祺順心、案量鼎盛！\n"
                        . "揚州數位轉型 AI 拓客引擎 敬上";
        $yt_subj = "【揚州拓客日報】今日已自動發送專屬轉型信 {$yt_dispatched_count} 封";
        $yt_html = nl2br(htmlspecialchars($yt_notify_body));
        $dbg_yt = '';
        send_fapo_mail('youngtunchou@gmail.com', $yt_subj, $yt_html, $dbg_yt, '揚州數位轉型 (YangTech)');
    }
}

// -------------------------------------------------------------
// STEP 3: EXECUTIVE DIGEST TO ADMIN
// -------------------------------------------------------------
if ($discovered_count > 0 || $dispatched_count > 0) {
    $admin_notify_body = "法寶實業管理團隊 您好：\n\n"
                       . "系統已完成本次【全自動 B2B 獵線與多渠道推展】巡航！\n\n"
                       . "📊 本次執行摘要：\n"
                       . "・新探勘入庫企業：{$discovered_count} 家\n"
                       . "・自動發送專屬開發信：{$dispatched_count} 封\n"
                       . "・目前累計潛在企業庫： " . count($leads) . " 家\n\n"
                       . "詳細名單、社群連結與客戶回覆進度，請隨時登入後台查閱：\n"
                       . "👉 後台管理中心：https://www.fapolu.com.tw/admin.html\n\n"
                       . "祝 業務蒸蒸日上！\n"
                       . "法寶實業 AI 自動化拓客中樞 敬上";

    $admin_emails = array('service@fapolu.com.tw', 'youngtunchou@gmail.com', 'betty@fapolu.com.tw');
    $admin_subj = "【法寶自動拓客日報】今日已自動發掘 {$discovered_count} 家，已發信 {$dispatched_count} 封";
    $admin_html = nl2br(htmlspecialchars($admin_notify_body));
    foreach ($admin_emails as $a_mail) {
        $dbg = '';
        send_fapo_mail($a_mail, $admin_subj, $admin_html, $dbg);
    }
}

$run_logs[] = autopilot_log("🏁 全自動巡航執行完畢！本次新增: {$discovered_count} 家, 自動發送: {$dispatched_count} 封, 總庫存: " . count($leads) . " 家");

if (!$is_cli) {
    echo json_encode(array(
        'success' => true,
        'discovered_count' => $discovered_count,
        'dispatched_count' => $dispatched_count,
        'total_leads' => count($leads),
        'logs' => $run_logs
    ));
}
?>
