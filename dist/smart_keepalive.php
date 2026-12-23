<?php
// ==============================================================================
//  法寶實業 (FAPO ENTERPRISE) - 智慧守護與 B2B 自動拓客定時調度中樞
//  (Smart Keep-Alive & Autonomous Lead Autopilot Scheduler)
// ==============================================================================
date_default_timezone_set('Asia/Taipei');

$hour = (int)date('G'); // 0 ~ 23
$day_of_week = (int)date('w'); // 0 (Sun) ~ 6 (Sat)

// 週一至週五 08:00 ~ 20:00 (上班黃金 12 小時) 保持活躍
$is_work_hours = ($day_of_week >= 1 && $day_of_week <= 5 && $hour >= 8 && $hour <= 20);

$target_url = 'https://fapolu-io9w.onrender.com/healthz';
$log_msg = date('Y-m-d H:i:s') . " - ";

if ($is_work_hours || isset($_GET['force'])) {
    $ch = curl_init($target_url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 15);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Fapo-Smart-KeepAlive)');

    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($code === 200) {
        $log_msg .= "PING SUCCESS (HTTP 200)";
    } else {
        $log_msg .= "PING COMPLETED (HTTP " . $code . ")";
    }

    // --------------------------------------------------------------------------
    // AUTONOMOUS LEAD HUNTER AUTOMATIC SCHEDULER (每 4 小時自動巡航一次)
    // --------------------------------------------------------------------------
    $autopilot_stamp_file = __DIR__ . '/data/last_autopilot_run.txt';
    $last_run = file_exists($autopilot_stamp_file) ? (int)file_get_contents($autopilot_stamp_file) : 0;
    $now = time();
    $min_interval = 4 * 3600; // 4 hours

    if (($now - $last_run) >= $min_interval || isset($_GET['trigger_autopilot'])) {
        @file_put_contents($autopilot_stamp_file, (string)$now);
        
        // Trigger cron_lead_autopilot.php non-blocking
        $autopilot_url = 'https://www.fapolu.com.tw/cron_lead_autopilot.php?key=FapoluAutopilot2026';
        $ch_auto = curl_init($autopilot_url);
        curl_setopt($ch_auto, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch_auto, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch_auto, CURLOPT_SSL_VERIFYPEER, false);
        $auto_resp = curl_exec($ch_auto);
        curl_close($ch_auto);

        $log_msg .= " | [AUTOPILOT TRIGGERED]: B2B Lead Hunter executed automatically";
    }

    // --------------------------------------------------------------------------
    // WANGLAI RENDER KEEP-ALIVE + 4H LEAD AUTOPILOT RELAY (幕後靜默喚醒與巡航)
    // --------------------------------------------------------------------------
    $wl_ping = curl_init('https://wanglai.onrender.com/ping');
    curl_setopt($wl_ping, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($wl_ping, CURLOPT_TIMEOUT, 20);
    curl_setopt($wl_ping, CURLOPT_SSL_VERIFYPEER, false);
    curl_exec($wl_ping);
    $wl_code = curl_getinfo($wl_ping, CURLINFO_HTTP_CODE);
    curl_close($wl_ping);
    $log_msg .= " | [WL-PING HTTP {$wl_code}]";

    $wl_stamp_file = __DIR__ . '/data/last_wanglai_autopilot.txt';
    $wl_last = file_exists($wl_stamp_file) ? (int)@file_get_contents($wl_stamp_file) : 0;
    if (($now - $wl_last) >= $min_interval || isset($_GET['trigger_autopilot'])) {
        @file_put_contents($wl_stamp_file, (string)$now);
        $wl_ap = curl_init('https://wanglai.onrender.com/api/autopilot/tick?key=WanglaiAutopilot2026');
        curl_setopt($wl_ap, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($wl_ap, CURLOPT_TIMEOUT, 35);
        curl_setopt($wl_ap, CURLOPT_SSL_VERIFYPEER, false);
        curl_exec($wl_ap);
        $wl_ap_code = curl_getinfo($wl_ap, CURLINFO_HTTP_CODE);
        curl_close($wl_ap);
        $log_msg .= " | [WL-AUTOPILOT HTTP {$wl_ap_code}]";
    }
} else {
    $log_msg .= "SKIPPED (Energy Saving / Safe Free Tier Window: Off-work hour)";
}

header('Content-Type: text/plain; charset=utf-8');
echo $log_msg . "\n";
?>
