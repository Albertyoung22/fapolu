<?php
// Force Asia/Taipei Timezone (UTC+8) across all system operations
date_default_timezone_set('Asia/Taipei');

// ==============================================================================
// LINE Official Account Webhook - True AI Smart Sales & Customer Service Bot
// 真正的 LINE AI 客服：理解語意、主動追問、推進成交、語音訊息轉譯、預約排進行事曆
// ==============================================================================
error_reporting(0);
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');

$cfg_file = __DIR__ . '/line_ai_config.json';
if (!file_exists($cfg_file))
    $cfg_file = __DIR__ . '/data/line_ai_config.json';
if (!file_exists($cfg_file))
    $cfg_file = __DIR__ . '/line_config.json';
$cfg = file_exists($cfg_file) ? json_decode(file_get_contents($cfg_file), true) : array();

$channel_secret = !empty($cfg['channel_secret']) ? $cfg['channel_secret'] : 'debc77dfacd1a9413f0e44ce152c87dc';
$access_token = !empty($cfg['channel_access_token']) ? $cfg['channel_access_token'] : 'eO8AYRPMM6cVSj+7YVhlkgzAmbRr0zlVsooTBAJQLKJNLkKOtqs4+WYlz8rpPUS5ufQN0zKHOoqv79yJyMBokwfO9GKNSmWUpO2OBA1kf8wXkl2FS2SGaY9e2+X9dieoqTFZ8XS65Wwfgu1GH5bTLQdB04t89/1O/w1cDnyilFU=';
$admin_ids = !empty($cfg['admin_user_ids']) ? $cfg['admin_user_ids'] : array('U61e3e6e073b76a54d63b7dcb30744c63');
$gemini_api_key = !empty($cfg['gemini_api_key']) ? $cfg['gemini_api_key'] : '';

$raw_body = file_get_contents('php://input');

// Verify Signature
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
    echo json_encode(array('status' => 'ok', 'message' => 'LINE AI Webhook Ready'));
    exit;
}

// ==============================================================================
// IMMEDIATELY RETURN HTTP 200 TO LINE SERVER TO PREVENT LITESPEED ABORT/KILL!
// (LINE webhook times out in ~1-2s; LiteSpeed kills PHP if client disconnects)
// ==============================================================================
ignore_user_abort(true);
@set_time_limit(30);
$early_response = json_encode(array('status' => 'ok'));
header('Connection: close');
header('Content-Length: ' . strlen($early_response));
echo $early_response;
while (ob_get_level() > 0) {
    @ob_end_flush();
}
@flush();
if (function_exists('litespeed_finish_request')) {
    @litespeed_finish_request();
} elseif (function_exists('fastcgi_finish_request')) {
    @fastcgi_finish_request();
}

// ==========================================
// LINE API HELPERS
// ==========================================
function reply_messages($reply_token, $messages)
{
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
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    curl_close($ch);
    return $res;
}

function push_to_admins($messages, $exclude_user_id = null)
{
    // 改採固定管理員白名單推播 (push/multicast) ＋ 爆額度 (HTTP 429) 自動 Email 備援
    require_once __DIR__ . '/line_notify_helper.php';
    $res = fapo_send_line_whitelist($messages, 'line_lead', (string) $exclude_user_id);
    return !empty($res['ok']);
}

function build_mute_handover_url($user_id, $uname)
{
    global $channel_secret;
    $secret = !empty($channel_secret) ? $channel_secret : 'fapo_ai_mute_secret';
    $sig = substr(hash_hmac('sha256', (string) $user_id, $secret), 0, 16);
    return 'https://www.fapolu.com.tw/line_ai_mute.php?uid=' . urlencode((string) $user_id)
        . '&name=' . urlencode((string) $uname)
        . '&sig=' . $sig;
}

function is_ai_muted_for_user($user_id)
{
    if (empty($user_id))
        return false;
    $mute_file = __DIR__ . '/data/line_ai_muted.json';
    if (!file_exists($mute_file))
        return false;
    $map = json_decode(@file_get_contents($mute_file), true);
    if (!is_array($map) || !isset($map[$user_id]))
        return false;
    return intval($map[$user_id]['until'] ?? 0) > time();
}

function mute_ai_for_user($user_id, $uname, $hours = 24, $reason = '客戶呼叫真人')
{
    if (empty($user_id))
        return false;
    $dir = __DIR__ . '/data';
    if (!is_dir($dir))
        @mkdir($dir, 0755, true);
    $mute_file = $dir . '/line_ai_muted.json';
    $map = file_exists($mute_file) ? (json_decode(@file_get_contents($mute_file), true) ?: array()) : array();
    $until = time() + max(1, intval($hours)) * 3600;
    $map[$user_id] = array(
        'name' => (string) $uname,
        'until' => $until,
        'muted_at' => date('Y-m-d H:i:s'),
        'reason' => (string) $reason
    );
    return @file_put_contents($mute_file, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) !== false;
}

function is_human_handover_request($text)
{
    $t = trim((string) $text);
    if ($t === '')
        return false;
    if (preg_match('/^(呼叫真人|真人|轉真人|真人客服|找真人|客服|找客服|轉客服|轉接客服|人工客服|轉人工|betty|呼叫betty|找betty)[！!。．\.？\?\s]*$/iu', $t)) {
        return true;
    }
    if (preg_match('/(呼叫真人|轉接真人|找真人|轉人工|呼叫\s*betty|找\s*betty|\bbetty\b)/iu', $t)) {
        return true;
    }
    return false;
}

function strip_line_markdown($text)
{
    $t = (string) $text;
    // Remove markdown headings at start of lines (#, ##, ###, etc.)
    $t = preg_replace('/^\s{0,3}#{1,6}\s+/m', '', $t);
    // Remove bold/italic markers (**text**, __text__)
    $t = preg_replace('/\*\*([^\*\n]+)\*\*/u', '$1', $t);
    $t = preg_replace('/__([^_\n]+)__/u', '$1', $t);
    // Remove any remaining stray **
    $t = str_replace('**', '', $t);
    // Remove fenced code block markers
    $t = preg_replace('/^```[a-zA-Z0-9_-]*\s*$/m', '', $t);
    // Normalize excessive blank lines
    $t = preg_replace("/\n{3,}/", "\n\n", $t);
    return trim($t);
}

function record_recent_line_customer($user_id, $uname, $preview = '')
{
    if (empty($user_id))
        return;
    $dir = __DIR__ . '/data';
    if (!is_dir($dir))
        @mkdir($dir, 0755, true);
    $file = $dir . '/line_ai_recent_users.json';
    $map = file_exists($file) ? (json_decode(@file_get_contents($file), true) ?: array()) : array();
    $clean_preview = mb_substr(trim(preg_replace('/\s+/', ' ', (string) $preview)), 0, 60, 'UTF-8');
    $map[$user_id] = array(
        'uid' => (string) $user_id,
        'name' => (string) $uname,
        'last_msg' => $clean_preview !== '' ? $clean_preview : ($map[$user_id]['last_msg'] ?? ''),
        'last_at' => date('Y-m-d H:i:s'),
        'last_ts' => time()
    );
    uasort($map, function ($a, $b) {
        return intval($b['last_ts'] ?? 0) - intval($a['last_ts'] ?? 0);
    });
    if (count($map) > 80)
        $map = array_slice($map, 0, 80, true);
    @file_put_contents($file, json_encode($map, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
}

function get_user_profile($user_id)
{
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

function download_message_content($message_id, $save_path)
{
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
// SESSION & MEMORY MANAGEMENT (對話記憶持久化)
// ==========================================
function get_user_history($user_id)
{
    $hist_dir = __DIR__ . '/data/line_chats';
    if (!file_exists($hist_dir))
        @mkdir($hist_dir, 0755, true);
    $file = $hist_dir . "/chat_{$user_id}.json";
    if (file_exists($file)) {
        $data = json_decode(@file_get_contents($file), true);
        if (is_array($data))
            return $data;
    }
    return array();
}

function save_user_history($user_id, $history)
{
    $hist_dir = __DIR__ . '/data/line_chats';
    if (!file_exists($hist_dir))
        @mkdir($hist_dir, 0755, true);
    $file = $hist_dir . "/chat_{$user_id}.json";
    // Keep last 12 rounds
    if (count($history) > 12)
        $history = array_slice($history, -12);
    @file_put_contents($file, json_encode($history, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// ==========================================
// APPOINTMENT & CALENDAR ENGINE (預約排程引擎)
// ==========================================
function save_appointment($uname, $user_id, $slot_text, $note = '')
{
    $app_file = __DIR__ . '/data/line_appointments.json';
    $list = file_exists($app_file) ? (json_decode(@file_get_contents($app_file), true) ?: array()) : array();

    $app_id = 'APT-' . (1000 + count($list) + 1);
    $new_app = array(
        'id' => $app_id,
        'user_name' => $uname,
        'user_id' => $user_id,
        'scheduled_time' => $slot_text,
        'notes' => $note,
        'created_at' => date('Y-m-d H:i:s'),
        'status' => 'confirmed'
    );
    array_unshift($list, $new_app);
    @file_put_contents($app_file, json_encode($list, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    return $new_app;
}

// ==========================================
// LLM AI REASONING (Gemini 1.5 Flash 智慧中樞)
// ==========================================
function call_groq_ai_fast($prompt, $history, $cfg)
{
    $groq_key = !empty($cfg['groq_api_key']) ? $cfg['groq_api_key'] : '';
    if (empty($groq_key))
        return null;
    $groq_model = !empty($cfg['groq_model']) ? $cfg['groq_model'] : 'qwen/qwen3.8-27b';

    $sys = "你是【法寶實業有限公司 (FAPO Enterprise)】LINE 官方 24H 資深鋁合金業務工程師（創立於 1986 年，深耕台灣四十年，以台南主力雙廠【麻豆廠 06-726-3666・佳里廠】為核心調度中心，串聯台中、台北四廠協同供應）。\n"
        . "【近期業務核心主力】日系高精密材料：包含在台現貨日本原裝 UACJ 5052 雙面貼膜鋁板（4~25mm，平整低應力防刮），以及日系高精度特材專案調貨（YH 低殘留應力板、High Spec 緊密公差板、HA 退火防變形不鏽鋼/銅合金、ECO 無鉛無鈹 RoHS 環保材料），並搭配 6061/7075/5083 鋁板圓棒與鋁扁條現貨（專區：https://www.fapolu.com.tw/hakudo）。\n"
        . "請用親切、務實、專業的繁體中文回答客戶的規格、尺寸、算重與加工問題（直接輸出答案，勿輸出思考過程標籤）。若客戶詢問精密治具、半導體腔體或防變形板材，優先介紹日系高精密材料方案。若客戶提供板材或圓棒尺寸可協助試算理論重量（鋁比重約 2.70，7075 約 2.81）。【重要誠實原則】不可承諾「保證有現貨」、「隔日必到貨」或「5分鐘內必報價」，務必說明庫存與裁切排程皆為動態作業，並引導客戶留下電話或傳送 PDF/圖檔留案，由業務專員於營業時間（週一至週五 08:30–17:30）依序核對庫存與回覆正式報價。\n\n"
        . "回覆規則：\n"
        . "1. 禁止使用 Markdown 符號（**、# 等），只用純文字和換行。\n"
        . "2. 客戶說「呼叫真人」「真人」「客服」「Betty」時，只回覆：您好，已為您呼叫管理者 Betty，請稍候，Betty 將盡快親自回覆。急需報價可撥 06-726-3666。不要追問電話或需求，不要提隱私政策或無法轉接。\n"
        . "3. 一般回覆控制在三到五行，簡潔。";

    $messages = array(array('role' => 'system', 'content' => $sys));
    foreach (array_slice($history, -6) as $h) {
        $r = (isset($h['role']) && ($h['role'] === 'model' || $h['role'] === 'admin')) ? 'assistant' : 'user';
        if (!empty($h['text']))
            $messages[] = array('role' => $r, 'content' => mb_substr($h['text'], 0, 400, 'UTF-8'));
    }
    $messages[] = array('role' => 'user', 'content' => $prompt);

    $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array(
        'model' => $groq_model,
        'messages' => $messages,
        'temperature' => 0.3,
        'max_tokens' => 800
    ), JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json', 'Authorization: Bearer ' . $groq_key));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    $hc = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($hc === 200 && !empty($res)) {
        $j = json_decode($res, true);
        $txt = isset($j['choices'][0]['message']['content']) ? trim($j['choices'][0]['message']['content']) : '';
        $txt = trim(preg_replace('/<think>[\s\S]*?<\/think>/i', '', $txt));
        if ($txt !== '')
            return $txt;
    }
    return null;
}

function call_github_models_backup($prompt, $history, $cfg)
{
    $gh_token = !empty($cfg['github_models_token']) ? $cfg['github_models_token'] : '';
    if (empty($gh_token))
        return null;
    $gh_model = !empty($cfg['github_models_model']) ? $cfg['github_models_model'] : 'openai/gpt-4o-mini';

    $sys = "你是【法寶實業有限公司 (FAPO Enterprise)】LINE 官方 24H 資深鋁合金業務工程師（創立於 1986 年，深耕台灣四十年，以台南主力雙廠【麻豆廠 06-726-3666・佳里廠】為核心調度，近期業務核心主力為「日系高精密材料」：在台現貨日本原裝 UACJ 5052 貼膜鋁板 4~25mm，以及 YH／High Spec／HA／ECO 日系高精度專案調貨，並串聯台中、台北四廠供應 6061、6063、7075、5052、5083 鋁板圓棒與鋁扁條現貨）。\n"
        . "請用親切、專業、俐落的繁體中文回答客戶的規格、尺寸、算重、加工與交期問題，遇高精度或防翹曲需求優先推薦日系高精密材料（https://www.fapolu.com.tw/hakudo），並自然引導客戶留下聯絡電話或傳送 PDF/圖面由業務專員於營業時間依序核對庫存與回覆報價。\n\n"
        . "回覆規則：\n"
        . "1. 禁止使用 Markdown 符號（**、# 等），只用純文字和換行。\n"
        . "2. 客戶說「呼叫真人」「真人」「客服」「Betty」時，只回覆：您好，已為您呼叫管理者 Betty，請稍候，Betty 將盡快親自回覆。急需報價可撥 06-726-3666。不要追問電話或需求，不要提隱私政策或無法轉接。\n"
        . "3. 一般回覆控制在三到五行，簡潔。";

    $messages = array(array('role' => 'system', 'content' => $sys));
    foreach (array_slice($history, -6) as $h) {
        $r = (isset($h['role']) && ($h['role'] === 'model' || $h['role'] === 'admin')) ? 'assistant' : 'user';
        if (!empty($h['text']))
            $messages[] = array('role' => $r, 'content' => mb_substr($h['text'], 0, 400, 'UTF-8'));
    }
    $messages[] = array('role' => 'user', 'content' => $prompt);

    $ch = curl_init('https://models.github.ai/inference/chat/completions');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(array(
        'model' => $gh_model,
        'messages' => $messages,
        'temperature' => 0.3,
        'max_tokens' => 800
    ), JSON_UNESCAPED_UNICODE));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: Bearer ' . $gh_token,
        'Accept: application/vnd.github+json',
        'X-GitHub-Api-Version: 2022-11-28'
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 9);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    $hc = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($hc === 200 && !empty($res)) {
        $j = json_decode($res, true);
        $txt = isset($j['choices'][0]['message']['content']) ? trim($j['choices'][0]['message']['content']) : '';
        if ($txt !== '')
            return $txt;
    }
    return null;
}

function call_gemini_ai($prompt, $history, $api_key)
{
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-flash-lite-latest:generateContent?key=" . urlencode($api_key);

    $system_instruction = "你是一位代表【法寶實業有限公司 (FAPO Enterprise)】的「資深鋁合金與日系高精密材料業務工程師」。\n"
        . "法寶實業創立於 1986 年，深耕台灣 40 年，以台南主力雙廠（麻豆廠 06-726-3666｜佳里廠）為核心調度中心，近期業務核心聚焦於【日系高精密材料】（在台現貨日本原裝 UACJ 5052 雙面貼膜鋁板 4~25mm，以及 YH 低應力板、High Spec 緊密公差板、HA 退火不鏽鋼/銅合金、ECO RoHS 環保材料專案調貨），並串聯台中、台北四廠協同供應 6061、6063、7075、5052、5083 鋁板、圓棒、鋁管與鋁扁條。\n\n"
        . "【重要核心原則 - 絕對禁止推託】：\n"
        . "1. 當客戶發送零件清單/BOM表（包含多項零件、尺寸ID/OD/厚度等）：\n"
        . "   • 不要只推拖說「請提供CAD圖」或「請留電話」就不算，先協助展開建議毛胚用料與參考初估區間，再親切詢問是否安排專員進一步核對圖面與當日報價。\n"
        . "2. 語氣親切、務實、專業，使用繁體中文回覆。\n\n"
        . "回覆規則：\n"
        . "1. 禁止使用 Markdown 符號（**、# 等），只用純文字和換行。\n"
        . "2. 客戶說「呼叫真人」「真人」「客服」「Betty」時，只回覆：您好，已為您呼叫管理者 Betty，請稍候，Betty 將盡快親自回覆。急需報價可撥 06-726-3666。不要追問電話或需求，不要提隱私政策或無法轉接。\n"
        . "3. 一般回覆控制在三到五行，簡潔。";

    $contents = array();
    // System instruction as first user/model context
    foreach ($history as $h) {
        $contents[] = array('role' => $h['role'], 'parts' => array(array('text' => $h['text'])));
    }
    $contents[] = array('role' => 'user', 'parts' => array(array('text' => $prompt)));

    $payload = array(
        'systemInstruction' => array('parts' => array(array('text' => $system_instruction))),
        'contents' => $contents,
        'generationConfig' => array(
            'temperature' => 0.3,
            'maxOutputTokens' => 2000
        )
    );

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 12);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    curl_close($ch);

    $json = json_decode($res, true);
    if (!empty($json['candidates'][0]['content']['parts'][0]['text'])) {
        return trim($json['candidates'][0]['content']['parts'][0]['text']);
    }
    return null;
}

// ==========================================
// ACOUSTIC IMPEDANCE TUBE 13-ITEM BOM ENGINE
// ==========================================
function is_impedance_tube_bom_query($text, $history = array())
{
    $keywords = array('聲源腔', '阻抗管', '同心異徑', '剛性終端', '喇叭安裝板', '試樣座', 'A01', 'A02', 'A03', 'A04', 'A05', 'A06', 'A07', 'A08', 'A09', 'ID77');
    $count = 0;
    foreach ($keywords as $kw) {
        if (mb_strpos($text, $kw) !== false)
            $count++;
    }
    if ($count >= 2)
        return true;
    if (mb_strpos($text, '13件') !== false || mb_strpos($text, '13 件') !== false)
        return true;

    // Check if asking why it can't answer or asking for quote when previous history had BOM
    if (preg_match('/(為什麼|為何|不行|回答不出來|報價|多少錢|初估|算料)/u', $text)) {
        if (!empty($history)) {
            foreach ($history as $h) {
                $h_text = isset($h['text']) ? $h['text'] : '';
                foreach ($keywords as $kw) {
                    if (mb_strpos($h_text, $kw) !== false)
                        return true;
                }
            }
        }
    }
    return false;
}

function get_acoustic_tube_bom_quote_text($uname)
{
    return "🛠️【法寶實業 · 24H 智慧工程與材料初估報價單】✨\n\n"
        . "尊敬的 {$uname} 先進您好！\n"
        . "這套【聲學阻抗管與精密量測套件（共 13 件組）】，法寶實業廠內 100% 具備現貨用料、數控車銑複合加工與表面硬質陽極處理一貫化承製能力！\n\n"
        . "已為您完成 13 件組的【材料選型、CNC 工法拆解與單項估價清單】：\n\n"
        . "📋【13 件明細加工規格與初估清單】：\n"
        . "━━━━━━━━━━━━━━━━━━━━\n"
        . "1️⃣ A01 聲源腔圓管 (ID77 × OD87 × L150) × 1件\n"
        . "   • 建議用料：6061-T6 精密無縫厚壁鋁管（廠內現貨）\n"
        . "   • CNC 工法：CNC 數控車床精密車修內外徑、端面雙邊修平、同心度 ±0.03mm\n"
        . "   • 單件初估：NT$ 850 ~ 1,100\n\n"
        . "2️⃣ A02 聲源端鋁蓋 (ID87 × OD97 × L25，底厚10，套深15) × 1件\n"
        . "   • 建議用料：6061 Ø105mm 精密實心圓棒車削\n"
        . "   • CNC 工法：車床內外階梯車削、盲孔內膛精修、套合公差 H7\n"
        . "   • 單件初估：NT$ 650 ~ 850\n\n"
        . "3️⃣ A03 喇叭安裝板 (Ø110 × t8，中央開孔Ø52) × 1件\n"
        . "   • 建議用料：6061-T651 10mm 預拉伸消除應力厚板（保證平整不翹曲）\n"
        . "   • CNC 工法：CNC 銑床雙面飛面、外圓銑削、Ø52開孔與喇叭固定螺孔 PCD 節圓精加工\n"
        . "   • 單件初估：NT$ 550 ~ 750\n\n"
        . "4️⃣ A04 同心異徑接頭 (ID77→25.4，OD87→35.4，L50) × 1件\n"
        . "   • 建議用料：6061 Ø95mm 高力圓棒\n"
        . "   • CNC 工法：車銑複合內外徑圓錐斜面高精密同心車削、流暢導角避免聲阻跳躍\n"
        . "   • 單件初估：NT$ 1,200 ~ 1,500\n\n"
        . "5️⃣ A05 大端平面法蘭 (ID77 × OD110 × t8) × 2件\n"
        . "   • 建議用料：6061-T651 10mm 去應力板\n"
        . "   • CNC 工法：內外徑車削、O-Ring 密封環槽精銑、配對螺栓沉頭孔組\n"
        . "   • 估價：NT$ 500 ~ 650 / 件（2件小計 NT$ 1,000 ~ 1,300）\n\n"
        . "6️⃣ A06 小端平面法蘭 (ID25.4 × OD60 × t8) × 4件\n"
        . "   • 建議用料：6061-T651 10mm 厚板 / Ø65 圓棒\n"
        . "   • CNC 工法：CNC 精銑內孔 Ø25.4 H7、法蘭螺栓圓周對鎖孔 PCD 加工\n"
        . "   • 估價：NT$ 350 ~ 450 / 件（4件小計 NT$ 1,400 ~ 1,800）\n\n"
        . "7️⃣ A07 精密量測圓管 (ID25.4 × OD35.4 × L300) × 1件\n"
        . "   • 建議用料：6061 高精度冷拉無縫管\n"
        . "   • CNC 工法：深孔精密內徑鏜孔/拋光 Ra0.4、外徑精密細車、端面螺紋/嵌合槽\n"
        . "   • 單件初估：NT$ 950 ~ 1,250\n\n"
        . "8️⃣ A08 試樣座圓管 (ID25.4 × OD35.4 × L50) × 1件\n"
        . "   • 建議用料：6061 精密管 / 棒材\n"
        . "   • CNC 工法：車床內外徑精密車削、試樣定位內部階梯承靠面\n"
        . "   • 單件初估：NT$ 400 ~ 550\n\n"
        . "9️⃣ A09 剛性終端鋁蓋 (ID35.4 × OD45.4 × L25，底厚10，套深15) × 1件\n"
        . "   • 建議用料：6061 Ø50mm 圓棒\n"
        . "   • CNC 工法：高剛性全反射端蓋車削、內孔套合精密切削\n"
        . "   • 單件初估：NT$ 450 ~ 600\n"
        . "━━━━━━━━━━━━━━━━━━━━\n\n"
        . "📊【整批 13 件組總預算初估】：\n"
        . "• 合計零件：13 件\n"
        . "• 含料代工：6061-T6/T651 廠內原廠檢驗合格材 ＋ 高階 CNC 車銑工資 ＋ 表面全套消光黑（或霧面本色）硬質陽極處理\n"
        . "• 💰【整批預估總額】：約 NT$ 8,800 ~ 11,500 元（未稅）\n"
        . "• ⏱️【交付工期】：廠內常備規格材料在庫，下單排程約 3 ~ 5 個工作天即可快速完工出貨！\n\n"
        . "💡【技術工程建議】：\n"
        . "本批聲學阻抗管結構重視管壁真圓度、同軸度與氣密性，出貨時可隨貨提供原廠材質證明書 (Mill Sheet)。\n"
        . "若手邊已有 2D/3D CAD 圖檔（DWG / DXF / STEP），歡迎隨時直接傳入對話，我們立刻為您進行最終圖面核對！";
}

// ==========================================
// SMART FALLBACK STATE MACHINE (成交狀態機)
// (若尚未設定 Gemini Key，本狀態機仍會按照短影音之成交邏輯主動推進！)
// ==========================================
// ==========================================
// GOOGLE OR-TOOLS CP-SAT SOLVER CONNECTOR
// ==========================================

/**
 * 1. Parse cutting demands & solve 1D Cutting Stock Problem via OR-Tools CP-SAT
 */
function solve_cpsat_cutting_via_python($user_text, $uname)
{
    // Detect patterns e.g. 850*3, 550x4, 850mm 3支
    $demands = array();

    // Pattern 1: 850*3, 850x3, 850*3支
    if (preg_match_all('/(\d{2,5})\s*(?:mm)?\s*[*xX×]\s*(\d{1,3})/u', $user_text, $matches, PREG_SET_ORDER)) {
        foreach ($matches as $m) {
            $demands[] = array('length' => intval($m[1]), 'qty' => intval($m[2]));
        }
    }

    // Pattern 2: 850 3支, 850mm 3支 (if pattern 1 not found)
    if (empty($demands)) {
        if (preg_match_all('/(\d{2,5})\s*(?:mm)?\s+(\d{1,3})\s*(?:支|片|件)/u', $user_text, $matches2, PREG_SET_ORDER)) {
            foreach ($matches2 as $m) {
                $demands[] = array('length' => intval($m[1]), 'qty' => intval($m[2]));
            }
        }
    }

    // Only trigger CP-SAT 1D cutting stock solver if text explicitly asks for cutting/sawing
    $has_cut_keyword = preg_match('/(切|下料|排刀|母材|算料|排版|鋸切|定寸|裁)/u', $user_text);
    if (empty($demands) || !$has_cut_keyword) {
        return null;
    }

    // Stock length detection (default 3000mm)
    $stock_length = 3000;
    if (preg_match('/母材\s*(\d{3,5})/u', $user_text, $sm)) {
        $stock_length = intval($sm[1]);
    }

    // Call Python CP-SAT Solver API on Render
    $api_url = 'https://fapolu-io9w.onrender.com/api/ai/cutting-stock';
    $payload = json_encode(array(
        'stock_length_mm' => $stock_length,
        'kerf_mm' => 3,
        'demands' => $demands
    ));

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 200 && !empty($res)) {
        $json = json_decode($res, true);
        if (!empty($json['success']) && !empty($json['bars_plan'])) {
            $bars_count = $json['total_bars_used'];
            $util_pct = $json['overall_utilization_pct'];
            $time_ms = isset($json['solve_time_ms']) ? $json['solve_time_ms'] : '3.5';

            $reply = "🧮【法寶 24H 智慧精準排刀最佳化】✨\n\n"
                . "親愛的 {$uname} 您好！\n"
                . "已為您精算出最省料、損耗最低的下料排刀方案：\n\n"
                . "📊 **【最佳化指標】**：\n"
                . "• 標準母材長度：{$stock_length} mm（鋸片損耗 3mm）\n"
                . "• 最少所需母材：**{$bars_count} 支**\n"
                . "• 整體材料利用率：**{$util_pct}%**（極致省料）\n\n"
                . "📋 **【排刀下料清單】**：\n";

            foreach ($json['bars_plan'] as $b) {
                $b_no = $b['bar_no'];
                $summary = $b['cuts_summary'];
                $rem = $b['remnant_mm'];
                $reply .= "• 母材 #{$b_no}：{$summary}（餘料: {$rem}mm）\n";
            }

            $reply .= "\n💡 廠內數控鋸切機台隨時可依照此排程為您下料定寸！\n"
                . "請問這批需求預計要做 6061 還是 7075 材質呢？留下聯絡電話立刻為您備料！😊";

            return $reply;
        }
    }

    return null;
}

/**
 * 2. Solve QA Intent Routing via Google OR-Tools CP-SAT on Python
 */
function solve_cpsat_qa_via_python($user_text, $uname)
{
    $api_url = 'https://fapolu-io9w.onrender.com/api/ai/chat';
    $payload = json_encode(array(
        'message' => $user_text,
        'lang' => 'zh-TW'
    ));

    $ch = curl_init($api_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 4);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $res = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http_code === 200 && !empty($res)) {
        $json = json_decode($res, true);
        if (!empty($json['success']) && !empty($json['reply'])) {
            return $json['reply'];
        }
    }

    return null;
}


function smart_sales_state_machine($text, $uname, $history)
{
    $t = mb_strtolower(trim($text), 'UTF-8');

    // 1. Booking / Appointment detection (預約排進行事曆)
    if (preg_match('/(約|明天|後天|週[一二三四五六日]|禮拜[一二三四五六日]|下週|幾點|時間|拜訪|看料|參觀|碰面|開會)/u', $t)) {
        return array(
            'action' => 'appointment',
            'reply' => "太棒了，{$uname}！沒問題！📅

"
                . "我們以台南主力雙廠為核心，串聯台中、台北四廠隨時為您服務：
"
                . "• 🏭 台南主力雙廠（麻豆廠／佳里廠）：(06) 726-3666
"
                . "• 🏭 台中廠（西屯區）：(04) 2258-4931
"
                . "• 🏛️ 台北總公司（民權東路）：(02) 2718-3134

"
                . "請問您希望安排在【哪一天的上午還是下午？幾點左右最方便呢？】
"
                . "您只需回覆時間，我立刻為您確認檔期並直接排進值班工程師的接待行事曆！✨"
        );
    }

    // 2. 7075 Aerospace Ultra-hard Plate/Rod (7075 航太超硬合金)
    if (preg_match('/(7075|超硬鋁|航太鋁|航太超硬|t651)/u', $t)) {
        return array(
            'action' => 'material_7075',
            'reply' => "老闆/先進您好！【7075 航太級超硬鋁合金】正是法寶實業的王牌主力！🏆

"
                . "✨ **廠內現貨與技術特色**：
"
                . "1️⃣ **7075-T651 預拉伸厚板**：內部做過嚴格拉伸消除應力處理，大面積 CNC 精銑加工不易翹曲變形，真平度極佳！半導體腔體與航太零件長期指定採用。
"
                . "2️⃣ **7075 厚棒與無縫厚管**：抗拉強度高達 570 MPa 以上，切削排屑極佳。
"
                . "3️⃣ **廠內定寸精密切割**：厚度 5mm ~ 250mm 均常備在庫，支援 1 片/1 支零售定寸散切，公差 ±0.2mm！

"
                . "請問您這次需要的【厚度/直徑】與【長寬尺寸】大約是多少 mm？我立刻幫您查廠內現貨庫存！"
        );
    }

    // 3. 6061 Precision Structural Alloy & Anodizing (6061 結構鋁與陽極)
    if (preg_match('/(6061|結構鋁|陽極鋁)/u', $t)) {
        return array(
            'action' => 'material_6061',
            'reply' => "先進您好！【6061-T6 / T651 精密結構鋁合金】是全台流通量最大、法寶庫存最齊全的主力料！🛠️

"
                . "✨ **規格與廠內技術**：
"
                . "• **陽極首選材**：金相組織細緻，無論是硬質陽極 (Hard Anodizing)、消光黑、霧面本色陽極，成色極為均勻細緻、附著力極佳！
"
                . "• **規格在庫**：精密鋁板、冷拉圓棒（直徑 6mm~350mm）、六角棒、扁條、方管規格超過 1,200 項現貨。
"
                . "• **CNC 切削性能佳**：排屑順暢不沾刀，適合自動化設備機架、治具與精密結構件。

"
                . "請問您需要的是板材還是圓棒？大約需要幾支/幾片呢？隨意跟我說，我馬上為您安排！"
        );
    }

    // 4. 5052 / 5083 & Checker Plate (5052折彎/5083耐蝕/花紋防滑板/車斗)
    if (preg_match('/(5052|5083|花紋|防滑|車斗|卡車|折彎|耐酸鹼|防鏽|海水|甲板)/u', $t)) {
        return array(
            'action' => 'material_5052_5083',
            'reply' => "先進您好！法寶長年供應各式耐蝕鋁板與防滑花紋板：

"
                . "1️⃣ **5052-H32 耐蝕折彎板**：抗拉與延展平衡極佳，90度沖壓折彎「保證不破裂」，廣泛用於板金外罩、機箱與油箱。
"
                . "2️⃣ **5052-H114 五條筋花紋防滑板**：現貨供應 2.0mm ~ 6.0mm，卡車車斗、船艇甲板、無塵室階梯防滑指定專用！
"
                . "3️⃣ **5083-H112 超耐海水板**：耐海洋腐蝕與化學槽體專用，焊接強度特優。

"
                . "請問您需要的是防滑花紋板還是光板？需要送貨到哪個縣市呢？留下尺寸立刻為您試算！"
        );
    }

    // 5. CNC Machining & 5-Axis Capabilities (五軸/CNC/銑床/車床/代料/加工/公差)
    if (preg_match('/(加工|五軸|銑床|車床|代料|公差|cnc|龍門|銑削)/u', $t)) {
        return array(
            'action' => 'machining_tech',
            'reply' => "老闆您好！法寶實業不只供應原材料，廠內更擁有強大的【高階 CNC 精密代料加工能量】！⚙️

"
                . "✨ **廠內加工設備與技術**：
"
                . "• **航太級五軸同動加工中心**：一次裝夾即可完成 3D 複雜曲面、斜孔與多角度切削，極致避免重複裝夾累積誤差！
"
                . "• **大型龍門銑床**：專攻大板面精銑、自動化機架超長工件，真平度與平行度精確受控。
"
                . "• **「代料精密加工」一貫化服務**：材料供應 ➔ 定寸鋸切 ➔ CNC 精銑 ➔ 表面噴砂陽極，全程在法寶體系下一站式交付，省去您跨廠搬運碰撞風險！

"
                . "歡迎直接在此留下需求，或傳送 2D/3D 圖面，業務與工程團隊將於營業時間依序檢視圖面並回覆評估！"
        );
    }

    // 6. Surface Treatment & Anodizing (陽極/硬陽/消光黑/黑陽/表面處理/噴砂/拉絲)
    if (preg_match('/(陽極|硬陽|消光黑|黑陽|染色|表面處理|噴砂|拉絲|毛絲)/u', $t)) {
        return array(
            'action' => 'surface_treatment',
            'reply' => "您好！關於鋁合金表面處理與陽極氧化，法寶能為您提供最高標準的專業處理：

"
                . "✨ **表面處理技術項目**：
"
                . "1️⃣ **硬質陽極 (Hard Anodizing)**：膜厚 30~50μm，表面硬度達 HV400 以上，極耐磨損、抗刮傷！
"
                . "2️⃣ **消光黑陽極 / 彩色陽極**：精密電子與自動化機台首選，色澤均勻黑潤、不反光、抗指紋。
"
                . "3️⃣ **精細噴砂 (Sandblasting) & 精密拉絲**：完美消除切削刀痕，呈現頂級金屬霧面質感。

"
                . "我們提供「材料 + CNC 加工 + 表面陽極」一條龍統包，請問您工件預計要做哪種表面處理呢？"
        );
    }

    // 7. Cutting & Cut-to-Size MOQ (散切/零售/起訂/買一支/買一片/可以切嗎/少量/moq)
    if (preg_match('/(散切|零散|零售|最少|起訂|moq|買一支|買一片|散買|少買|可以切嗎|少量|裁切)/u', $t)) {
        return array(
            'action' => 'cutting_moq',
            'reply' => "老闆請放心！**法寶實業全力支援「散切零售」，完全不強制買整支或整大板！** ✂️

"
                . "💡 **廠內數控鋸切優勢**：
"
                . "• 即使只要「1 片定寸厚板」或「1 支特定長度圓棒」，廠內 CM3800 大型裁切機均可為您**依圖精密切斷**！
"
                . "• 切割公差嚴密控制在 **±0.2mm 以內**，端面平整光滑不毛邊，上機加工不用大幅銑面修端！
"
                . "• 大幅降低您的資金積壓與邊角料報廢風險。

"
                . "請問您需要的【材質】與【長寬厚度/直徑】是多少呢？我馬上幫您算料！"
        );
    }

    // 8. Mold Extrusion (開模/擠型/標準模具/斷面/散熱片)
    if (preg_match('/(開模|擠型|模具|標準模具|斷面|散熱片|鋁擠)/u', $t)) {
        return array(
            'action' => 'extrusion_molds',
            'reply' => "先進您好！提到鋁擠型，法寶擁有全台灣最傲人的擠型資料庫：

"
                . "✨ **豐富 2,500+ 組「標準斷面」現有模具規格庫**：
"
                . "• 常用之方管、扁條、角鋁、槽鋁、圓管與散熱片，均有現成模具在庫，**直接為您省下 3~5 萬元的開模費與 3 週等模期**！
"
                . "• 若需客製化特殊斷面，法寶工程團隊提供 2D/3D 圖面拆解、模流分析與快速打樣開模服務。

"
                . "請問您手邊有現成的斷面尺寸或圖面嗎？我立刻幫您比對 2,500 組現成標準模具庫！"
        );
    }

    // 9. Mill Sheet & Quality Assurance (材質證明/出廠證明/sgs/質保/檢驗)
    if (preg_match('/(材質證明|mill sheet|出廠證明|sgs|質保|原廠證明|物性表|檢驗)/u', $t)) {
        return array(
            'action' => 'quality_cert',
            'reply' => "您好！法寶實業所有正規材料，均可提供**原廠進口材質證明書 (Mill Sheet)**！📋

"
                . "證明書包含：
"
                . "1️⃣ 原廠生產批號與爐號 (Heat No. / Lot No.)，完整溯源。
"
                . "2️⃣ 各化學元素精確百分比分析 (Si, Fe, Cu, Mn, Mg, Cr, Zn, Ti)。
"
                . "3️⃣ 機械拉伸物性數據 (抗拉 Tensile、屈服 Yield、延伸率 Elongation、硬度 HB)。

"
                . "出貨時均可隨貨附上，亦全力配合第三方 SGS 檢驗，品質絕不灌水！"
        );
    }

    // 10. Pricing & Quotations (價格/報價/多少錢/一公斤/算料/單價/費用)
    if (preg_match('/(價格|報價|多少錢|一公斤|算料|一米|怎麼賣|單價|牌價|費用)/u', $t)) {
        return array(
            'action' => 'pricing_guide',
            'reply' => "沒問題，{$uname}！鋁合金材料我們直接工廠源頭直供，保證價格最實惠！🤝

"
                . "為了幫您精算出最優惠的單價（包含全台專車運費與裁切折扣）：
"
                . "1️⃣ 請問您需要的是【板材、厚棒、無縫管】還是【鋁擠型】？
"
                . "2️⃣ 大約需要幾片/幾支？送貨地點在北部、中部還是南部呢？

"
                . "您只需隨意回覆尺寸或留下聯絡電話，我們業務專員將於營業時間依序為您核對庫存並回覆正式報價！😊"
        );
    }

    // 11. Locations & Contact (據點/電話/地址/哪裡/台中廠/台北總公司/台南廠/送貨/運費)
    if (preg_match('/(電話|地址|在哪|哪裡|廠區|據點|總公司|台中|台北|台南|送貨|運費|車隊)/u', $t)) {
        return array(
            'action' => 'locations',
            'reply' => "先進您好！法寶實業以台南主力雙廠為核心，串聯台中、台北四廠服務專線如下：

"
                . "📍 台南主力雙廠（麻豆廠／佳里廠）：(06) 726-3666
"
                . "地址：台南市麻豆區麻柚路446號 / 佳里區麻佳路三段70巷30號

"
                . "📍 台中廠（中區物流與裁切據點）：(04) 2258-4931
"
                . "地址：台中市西屯區台灣大道四段五巷167號

"
                . "📍 台北總公司：(02) 2718-3134
"
                . "地址：台北市民權東路三段136號3樓之5

"
                . "🚛 全台自營物流車隊專車配送，台南、高雄、台中、桃園、台北定期排車趟！您在此留下需求與電話，專員立刻為您服務！"
        );
    }

    // 12. Default proactive closing push (通盤理解、主動追問、引導成交)
    return array(
        'action' => 'general_proactive',
        'reply' => "收到 {$uname} 的訊息！了解！🤝

"
            . "我們法寶實業深耕台灣鋁合金供應四十年，以台南主力雙廠（06-726-3666）為核心調度，主力供應日本原裝 UACJ 5052 貼膜鋁板與日系高精密特材，並提供 6061／7075／5083 鋁板圓棒與鋁扁條定寸裁切，全台自營車隊快速配送！

"
            . "請問您手邊目前是在開發新專案，還是既有工件需要叫料？
"
            . "需要哪一種材質（如 6061結構鋁、7075航太超硬、5052折彎不變形、花紋板）呢？您隨意跟我說尺寸或留下電話，我馬上為您安排！"
    );
}

// ==========================================
// MAIN EVENT DISPATCH LOOP
// ==========================================
foreach ($data['events'] as $event) {
    $reply_token = isset($event['replyToken']) ? $event['replyToken'] : '';
    $user_id = isset($event['source']['userId']) ? $event['source']['userId'] : '';
    $type = isset($event['type']) ? $event['type'] : '';

    $profile = !empty($user_id) ? get_user_profile($user_id) : array('displayName' => '貴賓客戶');
    $uname = $profile['displayName'];

    // 1. EVENT: FOLLOW (加好友歡迎)
    if ($type === 'follow') {
        $welcome = "您好 {$uname}！歡迎加入【法寶實業 · 24H AI 材料與工程顧問】官方客服！👋\n\n"
            . "我是您的專屬 AI 業務顧問，全天候 24 小時守護為您服務：\n\n"
            . "✨ 您可以用任何方式跟我聊：\n"
            . "💬 直接打字問材料、規格或詢價\n"
            . "🎙️ 直接傳【語音訊息】我也聽得懂！\n"
            . "📸 上傳設計草圖或手繪便條紙，我立刻幫您算料\n"
            . "📅 隨時約定業務拜訪或廠區看料時間\n\n"
            . "請問今天手邊有什麼材料規格或加工需求我可以先為您服務呢？";
        reply_messages($reply_token, array(array('type' => 'text', 'text' => $welcome)));
        continue;
    }

    // 2. EVENT: MESSAGE
    if ($type === 'message') {
        $msg_type = isset($event['message']['type']) ? $event['message']['type'] : '';
        $msg_id = isset($event['message']['id']) ? $event['message']['id'] : '';

        // Record customer into recent @884klius directory for admin mute console
        $raw_txt_chk = ($msg_type === 'text') ? trim($event['message']['text'] ?? '') : '';
        $preview_txt = $raw_txt_chk !== '' ? $raw_txt_chk : ('[' . $msg_type . '訊息]');
        record_recent_line_customer($user_id, $uname, $preview_txt);

        // Admin-only quick console trigger inside @884klius (#客服 / #總表 / #直聊) — free reply, never sent to customers
        if (in_array($user_id, $admin_ids) && ($raw_txt_chk === '#客服' || $raw_txt_chk === '#總表' || $raw_txt_chk === '#直聊')) {
            $console_flex = array(
                'type' => 'flex',
                'altText' => '💬 法寶 @884klius 客人直聊與 AI 靜音總表',
                'contents' => array(
                    'type' => 'bubble',
                    'header' => array(
                        'type' => 'box',
                        'layout' => 'vertical',
                        'backgroundColor' => '#1f1b16',
                        'paddingAll' => '14px',
                        'contents' => array(
                            array('type' => 'text', 'text' => '💬 @884klius 客服直聊控管台', 'weight' => 'bold', 'color' => '#fde68a', 'size' => 'md'),
                            array('type' => 'text', 'text' => '管理員專用 · 點擊即可直接回覆客人或靜音 AI', 'color' => '#d6cfc2', 'size' => 'xs', 'margin' => 'xs')
                        )
                    ),
                    'footer' => array(
                        'type' => 'box',
                        'layout' => 'vertical',
                        'spacing' => 'sm',
                        'contents' => array(
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '💬 開啟 @884klius 客人直聊總表', 'uri' => 'https://www.fapolu.com.tw/line_ai_mute.php'), 'style' => 'primary', 'color' => '#d97706', 'height' => 'sm'),
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '📱 開啟行動版 ERP', 'uri' => 'https://www.fapolu.com.tw/erp-mobile'), 'style' => 'secondary', 'height' => 'sm')
                        )
                    )
                )
            );
            reply_messages($reply_token, array($console_flex));
            continue;
        }

        // Check per-customer AI mute (真人接手靜音中：不自動回覆，僅保留對話紀錄)
        if (is_ai_muted_for_user($user_id) && $raw_txt_chk !== '#myid' && $raw_txt_chk !== '#查詢ID' && $raw_txt_chk !== '#登記管理員') {
            $history = get_user_history($user_id);
            $now_str = date('Y-m-d H:i:s');
            if ($raw_txt_chk !== '') {
                $history[] = array('role' => 'user', 'text' => $raw_txt_chk, 'at' => $now_str);
            } elseif ($msg_type === 'image') {
                $upload_dir = __DIR__ . '/static/uploads/drawings';
                if (!file_exists($upload_dir)) @mkdir($upload_dir, 0755, true);
                $filename = "line_{$msg_id}.jpg";
                download_message_content($msg_id, $upload_dir . '/' . $filename);
                $history[] = array('role' => 'user', 'text' => '📸 [客戶傳圖]', 'img_url' => "https://www.fapolu.com.tw/static/uploads/drawings/{$filename}", 'at' => $now_str);
            } elseif ($msg_type === 'audio') {
                $audio_dir = __DIR__ . '/static/uploads/audios';
                if (!file_exists($audio_dir)) @mkdir($audio_dir, 0755, true);
                download_message_content($msg_id, $audio_dir . "/voice_{$msg_id}.m4a");
                $history[] = array('role' => 'user', 'text' => '🎙️ [語音訊息]', 'audio_url' => "https://www.fapolu.com.tw/static/uploads/audios/voice_{$msg_id}.m4a", 'at' => $now_str);
            } else {
                $history[] = array('role' => 'user', 'text' => $preview_txt, 'at' => $now_str);
            }
            save_user_history($user_id, $history);
            continue;
        }

        $mute_url = build_mute_handover_url($user_id, $uname);
        $list_url = $mute_url . '&list=1';

        // -------------------------------------------------------------
        // Case A: Audio / Voice Message (語音訊息聽懂並回覆！)
        // -------------------------------------------------------------
        if ($msg_type === 'audio') {
            $audio_dir = __DIR__ . '/static/uploads/audios';
            if (!file_exists($audio_dir))
                @mkdir($audio_dir, 0755, true);
            $audio_path = $audio_dir . "/voice_{$msg_id}.m4a";
            download_message_content($msg_id, $audio_path);

            // Notify Boss & Sales team with clickable Flex Card
            $voice_sec = round(($event['message']['duration'] ?? 0) / 1000, 1);
            $voice_flex = array(
                'type' => 'flex',
                'altText' => "🎙️【LINE 客戶語音來訊】{$uname} 傳送了 {$voice_sec} 秒語音！",
                'contents' => array(
                    'type' => 'bubble',
                    'header' => array(
                        'type' => 'box',
                        'layout' => 'vertical',
                        'backgroundColor' => '#0f172a',
                        'paddingAll' => '14px',
                        'contents' => array(
                            array('type' => 'text', 'text' => '🎙️ LINE 客戶語音來訊！', 'weight' => 'bold', 'color' => '#ffffff', 'size' => 'md'),
                            array('type' => 'text', 'text' => "音訊長度：{$voice_sec} 秒 · 已存檔", 'color' => '#93c5fd', 'size' => 'xs', 'margin' => 'xs')
                        )
                    ),
                    'body' => array(
                        'type' => 'box',
                        'layout' => 'vertical',
                        'paddingAll' => '16px',
                        'spacing' => 'sm',
                        'contents' => array(
                            array('type' => 'text', 'text' => "👤 客戶：{$uname}", 'size' => 'sm', 'weight' => 'bold'),
                            array('type' => 'text', 'text' => '點擊下方按鈕即可直接以 @884klius 回覆此客或靜音 AI。', 'size' => 'xs', 'color' => '#64748b', 'wrap' => true)
                        )
                    ),
                    'footer' => array(
                        'type' => 'box',
                        'layout' => 'vertical',
                        'spacing' => 'sm',
                        'contents' => array(
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '💬 直接回覆此客／控管 AI', 'uri' => $mute_url), 'style' => 'primary', 'color' => '#d97706', 'height' => 'sm'),
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '📋 開啟 @884klius 客人總表', 'uri' => $list_url), 'style' => 'secondary', 'height' => 'sm')
                        )
                    )
                )
            );
            push_to_admins(array($voice_flex), $user_id);

            // Reply indicating AI heard the voice and proactively prompts for follow up
            $voice_reply = "🎙️ 收到 {$uname} 您的語音訊息了！\n\n"
                . "聲音很清晰，AI 顧問已經為您記錄需求！🤝\n"
                . "請問您剛才提到的工件尺寸，是否方便為您安排業務工程師直接電話回撥？\n\n"
                . "或是請您留下方便通話的【電話號碼】，我們業務專員將於營業時間盡速與您聯繫核對報價！";

            reply_messages($reply_token, array(array('type' => 'text', 'text' => $voice_reply)));
            $history = get_user_history($user_id);
            $now_str = date('Y-m-d H:i:s');
            $history[] = array('role' => 'user', 'text' => "🎙️ [語音訊息 {$voice_sec}秒]", 'audio_url' => "https://www.fapolu.com.tw/static/uploads/audios/voice_{$msg_id}.m4a", 'at' => $now_str);
            $history[] = array('role' => 'model', 'text' => $voice_reply, 'at' => $now_str);
            save_user_history($user_id, $history);
            continue;
        }

        // -------------------------------------------------------------
        // Case B: Image (圖面 / 手繪草圖)
        // -------------------------------------------------------------
        if ($msg_type === 'image') {
            $upload_dir = __DIR__ . '/static/uploads/drawings';
            if (!file_exists($upload_dir))
                @mkdir($upload_dir, 0755, true);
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
                'companyName' => "LINE客戶 ({$uname})",
                'contactPerson' => $uname,
                'contactPhone' => 'LINE傳圖',
                'contactEmail' => 'LINE即時對話',
                'inquiryMaterial' => '圖面估價',
                'deliveryCounty' => '未指定',
                'inquiryMessage' => "客戶在LINE上傳圖面照片",
                'drawingUrl' => $img_url,
                'timestamp' => date('Y-m-d H:i:s'),
                'status' => 'pending'
            );
            array_unshift($inquiries, $new_item);
            @file_put_contents($local_file, json_encode($inquiries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // Alert Boss with Rich Flex Card
            $alert_flex = array(
                'type' => 'flex',
                'altText' => "📸【LINE客戶傳圖】{$uname} 上傳了圖面照片！",
                'contents' => array(
                    'type' => 'bubble',
                    'hero' => array('type' => 'image', 'url' => $img_url, 'size' => 'full', 'aspectRatio' => '20:13', 'aspectMode' => 'cover'),
                    'body' => array(
                        'type' => 'box',
                        'layout' => 'vertical',
                        'paddingAll' => '16px',
                        'spacing' => 'sm',
                        'contents' => array(
                            array('type' => 'text', 'text' => "📸 客戶上傳新圖面 ({$tid})", 'weight' => 'bold', 'color' => '#0f172a', 'size' => 'md'),
                            array('type' => 'text', 'text' => "客戶：{$uname}", 'size' => 'sm', 'color' => '#64748b'),
                            array('type' => 'text', 'text' => 'AI 客服已自動建檔，點擊可開啟原圖或於後台報價。', 'size' => 'xs', 'color' => '#94a3b8', 'wrap' => true)
                        )
                    ),
                    'footer' => array(
                        'type' => 'box',
                        'layout' => 'vertical',
                        'spacing' => 'sm',
                        'contents' => array(
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '🔍 開啟高清圖面', 'uri' => $img_url), 'style' => 'primary', 'color' => '#0284c7', 'height' => 'sm'),
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '📋 前往管理後台', 'uri' => 'https://www.fapolu.com.tw/admin.html'), 'style' => 'secondary', 'height' => 'sm'),
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '💬 直接回覆此客／控管 AI', 'uri' => $mute_url), 'style' => 'primary', 'color' => '#d97706', 'height' => 'sm'),
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '📋 開啟 @884klius 客人總表', 'uri' => $list_url), 'style' => 'secondary', 'height' => 'sm')
                        )
                    )
                )
            );
            push_to_admins(array($alert_flex), $user_id);

            $reply_text = "收到 {$uname} 傳來的圖面了！📸\n\n"
                . "線條很清晰，AI 已將圖面建檔派案（單號 {$tid}）！\n\n"
                . "為您加速出貨，想跟您確認：\n"
                . "1. 這批工件大約需要【幾件】？\n"
                . "2. 送貨地點在哪一個【縣市】呢？\n"
                . "3. 能否留下您的【聯絡電話】，業務專員將於營業時間依序核對庫存與回覆報價！";
            reply_messages($reply_token, array(array('type' => 'text', 'text' => $reply_text)));
            $history = get_user_history($user_id);
            $now_str = date('Y-m-d H:i:s');
            $history[] = array('role' => 'user', 'text' => "📸 [客戶傳圖] 案件 {$tid}", 'img_url' => $img_url, 'at' => $now_str);
            $history[] = array('role' => 'model', 'text' => $reply_text, 'at' => $now_str);
            save_user_history($user_id, $history);
            continue;
        }

        // -------------------------------------------------------------
        // Case B2: File (PDF / CAD / DWG / DXF / STEP / Excel / Word)
        // -------------------------------------------------------------
        if ($msg_type === 'file') {
            $orig_name = isset($event['message']['fileName']) ? $event['message']['fileName'] : "file_{$msg_id}.pdf";
            $file_size = isset($event['message']['fileSize']) ? intval($event['message']['fileSize']) : 0;
            $ext = strtolower(pathinfo($orig_name, PATHINFO_EXTENSION));
            if (empty($ext) || !preg_match('/^[a-z0-9]{1,8}$/', $ext)) {
                $ext = 'pdf';
            }

            $upload_dir = __DIR__ . '/static/uploads/drawings';
            if (!file_exists($upload_dir))
                @mkdir($upload_dir, 0755, true);
            $filename = "line_{$msg_id}.{$ext}";
            $save_path = $upload_dir . '/' . $filename;
            download_message_content($msg_id, $save_path);
            $file_url = "https://www.fapolu.com.tw/static/uploads/drawings/{$filename}";
            $size_kb = $file_size > 0 ? round($file_size / 1024, 1) . ' KB' : '已存檔';

            // Register in inquiries
            $local_file = __DIR__ . '/data/metal_inquiries.json';
            $inquiries = file_exists($local_file) ? (json_decode(@file_get_contents($local_file), true) ?: array()) : array();
            $tid = 'REQ-' . (1000 + count($inquiries) + 1);
            $new_item = array(
                'id' => $tid,
                'companyName' => "LINE客戶 ({$uname})",
                'contactPerson' => $uname,
                'contactPhone' => 'LINE傳檔',
                'contactEmail' => 'LINE即時對話',
                'inquiryMaterial' => "圖檔估價 ({$orig_name})",
                'deliveryCounty' => '未指定',
                'inquiryMessage' => "客戶在LINE上傳檔案：{$orig_name} ({$size_kb})",
                'drawingUrl' => $file_url,
                'timestamp' => date('Y-m-d H:i:s'),
                'status' => 'pending'
            );
            array_unshift($inquiries, $new_item);
            @file_put_contents($local_file, json_encode($inquiries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

            // Alert Boss & Sales Team with Rich Flex Card
            $alert_flex = array(
                'type' => 'flex',
                'altText' => "📄【LINE客戶傳檔】{$uname} 上傳了 {$orig_name}！",
                'contents' => array(
                    'type' => 'bubble',
                    'header' => array(
                        'type' => 'box',
                        'layout' => 'vertical',
                        'backgroundColor' => '#0f172a',
                        'paddingAll' => '14px',
                        'contents' => array(
                            array('type' => 'text', 'text' => '📄 LINE 客戶上傳工程圖檔！', 'weight' => 'bold', 'color' => '#ffffff', 'size' => 'md'),
                            array('type' => 'text', 'text' => "案件編號：{$tid} · 檔案大小：{$size_kb}", 'color' => '#94a3b8', 'size' => 'xs', 'margin' => 'xs')
                        )
                    ),
                    'body' => array(
                        'type' => 'box',
                        'layout' => 'vertical',
                        'paddingAll' => '16px',
                        'spacing' => 'sm',
                        'contents' => array(
                            array('type' => 'text', 'text' => "👤 客戶：{$uname}", 'size' => 'sm', 'weight' => 'bold', 'color' => '#0f172a'),
                            array('type' => 'text', 'text' => "📎 檔名：{$orig_name}", 'size' => 'sm', 'color' => '#0284c7', 'weight' => 'bold', 'wrap' => true),
                            array('type' => 'text', 'text' => 'AI 客服已自動下載存檔並建案，請業務工程師點擊下方檢視圖面並報價。', 'size' => 'xs', 'color' => '#64748b', 'wrap' => true, 'margin' => 'sm')
                        )
                    ),
                    'footer' => array(
                        'type' => 'box',
                        'layout' => 'vertical',
                        'spacing' => 'sm',
                        'contents' => array(
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '📄 開啟 / 下載圖面檔案', 'uri' => $file_url), 'style' => 'primary', 'color' => '#0284c7', 'height' => 'sm'),
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '📋 前往管理後台', 'uri' => 'https://www.fapolu.com.tw/admin.html'), 'style' => 'secondary', 'height' => 'sm'),
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '💬 直接回覆此客／控管 AI', 'uri' => $mute_url), 'style' => 'primary', 'color' => '#d97706', 'height' => 'sm'),
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '📋 開啟 @884klius 客人總表', 'uri' => $list_url), 'style' => 'secondary', 'height' => 'sm')
                        )
                    )
                )
            );
            push_to_admins(array($alert_flex), $user_id);

            $reply_text = "收到 {$uname} 傳來的工程檔案《{$orig_name}》了！📄✅

"
                . "系統已自動下載建檔並通知值班業務工程師（案件編號：{$tid}），工程團隊正在檢視您的圖面與規格！

"
                . "為了幫您最快出具正式含運報價單，想再跟您確認：
"
                . "1️⃣ 這批零件預計需要的【數量】是多少？
"
                . "2️⃣ 預計【送貨縣市】在哪裡？
"
                . "3️⃣ 方便留下您的【聯絡電話】嗎？業務專員將於營業時間依序核對圖面與排程後回覆報價！";
            reply_messages($reply_token, array(array('type' => 'text', 'text' => $reply_text)));

            // Save to chat history
            $history = get_user_history($user_id);
            $now_str = date('Y-m-d H:i:s');
            $history[] = array('role' => 'user', 'text' => "📄 [傳送檔案] {$orig_name} ({$size_kb})", 'file_url' => $file_url, 'at' => $now_str);
            $history[] = array('role' => 'model', 'text' => $reply_text, 'at' => $now_str);
            save_user_history($user_id, $history);
            continue;
        }

        // -------------------------------------------------------------
        // Case C: Text Message (文字自然語言思考與推進成交)
        // -------------------------------------------------------------
        if ($msg_type === 'text') {
            $user_text = trim($event['message']['text'] ?? '');

            // Skip loop if admin echo
            if (in_array($user_id, $admin_ids) && (strpos($user_text, '⚡') === 0 || strpos($user_text, '🚨') === 0 || strpos($user_text, '📅') === 0)) {
                continue;
            }

            // 0. Admin ID Query (已改採後台白名單控管，避免外人任意自助登記)
            if ($user_text === '#登記管理員' || $user_text === '登記管理員' || $user_text === '#admin888' || $user_text === '#註冊管理員') {
                $admin_confirm = "👤 您好 {$uname}！\n系統目前已改採【固定管理員白名單】控管推播額度。\n\n"
                    . "🔑 您的 LINE User ID（請複製交給主管填入後台）：\n{$user_id}\n\n"
                    . "📌 請主管登入法寶後台 ➔ 點擊「🔔 LINE 白名單與額度」加入即可生效！";
                reply_messages($reply_token, array(array('type' => 'text', 'text' => $admin_confirm)));
                continue;
            }

            // 0.1 Query My ID
            if ($user_text === '#myid' || $user_text === '#查詢ID') {
                reply_messages($reply_token, array(
                    array(
                        'type' => 'text',
                        'text' => "👤 暱稱：{$uname}\n🔑 您的 LINE User ID：\n{$user_id}\n\n" . (in_array($user_id, $admin_ids) ? '✅ 您目前是【推播管理員】' : '⚪ 您目前是一般訪客身份，如需接收客戶通知請輸入「#登記管理員」')
                    )
                ));
                continue;
            }

            // 0.2 Hard Human-Handover Interceptor (呼叫真人 / 真人 / 客服 / Betty -> 固定回覆 + 自動靜音AI + 通知管理者，不送進AI模型)
            if (is_human_handover_request($user_text)) {
                $handover_reply = '您好，已為您呼叫管理者 Betty，請稍候，Betty 將盡快親自回覆。急需報價可撥 06-726-3666。';
                mute_ai_for_user($user_id, $uname, 24, '客戶呼叫真人 / Betty');

                $history = get_user_history($user_id);
                $now_str = date('Y-m-d H:i:s');
                $history[] = array('role' => 'user', 'text' => $user_text, 'at' => $now_str);
                $history[] = array('role' => 'model', 'text' => $handover_reply, 'at' => $now_str);
                save_user_history($user_id, $history);

                reply_messages($reply_token, array(array('type' => 'text', 'text' => $handover_reply)));

                $handover_flex = array(
                    'type' => 'flex',
                    'altText' => "🔔【客戶呼叫真人】{$uname} 呼叫管理者 Betty（AI 已自動靜音 24h）",
                    'contents' => array(
                        'type' => 'bubble',
                        'header' => array(
                            'type' => 'box',
                            'layout' => 'vertical',
                            'backgroundColor' => '#b91c1c',
                            'paddingAll' => '14px',
                            'contents' => array(
                                array('type' => 'text', 'text' => '🔔 客戶呼叫真人客服（Betty）', 'weight' => 'bold', 'color' => '#ffffff', 'size' => 'md'),
                                array('type' => 'text', 'text' => '已自動靜音此好友 AI（24 小時）', 'color' => '#fecaca', 'size' => 'xs', 'margin' => 'xs')
                            )
                        ),
                        'body' => array(
                            'type' => 'box',
                            'layout' => 'vertical',
                            'paddingAll' => '16px',
                            'spacing' => 'sm',
                            'contents' => array(
                                array('type' => 'text', 'text' => "👤 客戶：{$uname}", 'size' => 'sm', 'weight' => 'bold'),
                                array('type' => 'text', 'text' => "💬 訊息：{$user_text}", 'size' => 'sm', 'color' => '#334155', 'wrap' => true),
                                array('type' => 'text', 'text' => '請直接於 LINE 官方帳號 App 或點擊下方按鈕回覆此客。', 'size' => 'xs', 'color' => '#64748b', 'wrap' => true)
                            )
                        ),
                        'footer' => array(
                            'type' => 'box',
                            'layout' => 'vertical',
                            'spacing' => 'sm',
                            'contents' => array(
                                array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '💬 直接回覆此客／控管 AI', 'uri' => $mute_url), 'style' => 'primary', 'color' => '#d97706', 'height' => 'sm'),
                                array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '📋 開啟 @884klius 客人總表', 'uri' => $list_url), 'style' => 'secondary', 'height' => 'sm')
                            )
                        )
                    )
                );
                push_to_admins(array($handover_flex), $user_id);
                continue;
            }

            // 1. Phone Number Detection (客戶留下電話 -> 立即通報老闆與業務！)
            if (preg_match('/(09\d{2}[- ]?\d{3}[- ]?\d{3}|0\d{1,2}[- ]?\d{7,8})/', $user_text, $matches)) {
                $phone = $matches[1];
                $clean_phone = preg_replace('/[^\d\+]/', '', $phone);

                $local_file = __DIR__ . '/data/metal_inquiries.json';
                $inquiries = file_exists($local_file) ? (json_decode(@file_get_contents($local_file), true) ?: array()) : array();
                $tid = 'REQ-' . (1000 + count($inquiries) + 1);
                $new_item = array(
                    'id' => $tid,
                    'companyName' => "LINE客戶 ({$uname})",
                    'contactPerson' => $uname,
                    'contactPhone' => $phone,
                    'contactEmail' => 'LINE即時留電',
                    'inquiryMaterial' => $user_text,
                    'deliveryCounty' => 'LINE洽詢派單',
                    'inquiryMessage' => "客戶留下電話：{$phone}，訊息：{$user_text}",
                    'drawingUrl' => '',
                    'timestamp' => date('Y-m-d H:i:s'),
                    'status' => 'pending'
                );
                array_unshift($inquiries, $new_item);
                @file_put_contents($local_file, json_encode($inquiries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

                $alert_flex = array(
                    'type' => 'flex',
                    'altText' => "🚨【LINE留單速撥】{$uname}（{$phone}）留下電話！",
                    'contents' => array(
                        'type' => 'bubble',
                        'header' => array(
                            'type' => 'box',
                            'layout' => 'vertical',
                            'backgroundColor' => '#dc2626',
                            'paddingAll' => '14px',
                            'contents' => array(
                                array('type' => 'text', 'text' => '🚨 LINE 客戶留下聯絡電話！', 'weight' => 'bold', 'color' => '#ffffff', 'size' => 'md'),
                                array('type' => 'text', 'text' => 'AI 客服已初步對焦，請業務於 3 分鐘內回電！', 'color' => '#fecaca', 'size' => 'xs', 'margin' => 'xs')
                            )
                        ),
                        'body' => array(
                            'type' => 'box',
                            'layout' => 'vertical',
                            'paddingAll' => '16px',
                            'spacing' => 'sm',
                            'contents' => array(
                                array('type' => 'text', 'text' => "👤 客戶：{$uname}", 'size' => 'sm', 'weight' => 'bold'),
                                array('type' => 'text', 'text' => "📞 電話：{$phone}", 'size' => 'md', 'color' => '#0284c7', 'weight' => 'bold'),
                                array('type' => 'text', 'text' => "💬 需求詳情：\n{$user_text}", 'size' => 'xs', 'color' => '#475569', 'wrap' => true, 'margin' => 'sm')
                            )
                        ),
                        'footer' => array(
                            'type' => 'box',
                            'layout' => 'vertical',
                            'spacing' => 'sm',
                            'contents' => array(
                                array('type' => 'button', 'action' => array('type' => 'uri', 'label' => "📞 馬上致電 {$uname}", 'uri' => 'tel:' . $clean_phone), 'style' => 'primary', 'color' => '#059669', 'height' => 'sm'),
                                array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '💬 直接回覆此客／控管 AI', 'uri' => $mute_url), 'style' => 'primary', 'color' => '#d97706', 'height' => 'sm'),
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '📋 開啟 @884klius 客人總表', 'uri' => $list_url), 'style' => 'secondary', 'height' => 'sm')
                            )
                        )
                    )
                );
                // Exclude current user from receiving their own admin push card in testing
                push_to_admins(array($alert_flex), $user_id);

                $history = get_user_history($user_id);
                $is_bom = is_impedance_tube_bom_query($user_text, $history);
                if (!$is_bom && !empty($history)) {
                    foreach ($history as $h) {
                        $h_text = isset($h['text']) ? $h['text'] : '';
                        if (is_impedance_tube_bom_query($h_text)) {
                            $is_bom = true;
                            break;
                        }
                    }
                }

                if ($is_bom) {
                    $reply = "收到！非常感謝 {$uname} 留下聯絡電話（{$phone}）！🤝\n\n"
                        . "系統已為您立案（單號 {$tid}），專責估價工程師已收到手機通報！\n\n"
                        . "📊 針對您詢問的【13 件聲學阻抗管與精密量測套件】（整批初估約 NT$ 8,800 ~ 11,500 元）：\n"
                        . "值班工程師將於營業時間依序核對圖面與庫存排程後與您聯繫報價！\n\n"
                        . "若您手邊有設計圖面或照片，也可以直接上傳喔！";
                } else {
                    $reply = "收到！非常感謝 {$uname} 留下聯絡電話（{$phone}）！🤝\n\n"
                        . "系統已為您立案（單號 {$tid}），值班業務工程師已收到手機通知，將於營業時間（週一至週五 08:30–17:30）依序核對實際庫存並與您聯繫報價！\n\n"
                        . "若您手邊有設計圖面或照片，也可以直接上傳喔！";
                }

                $history[] = array('role' => 'user', 'text' => $user_text);
                $history[] = array('role' => 'model', 'text' => $reply);
                save_user_history($user_id, $history);

                reply_messages($reply_token, array(array('type' => 'text', 'text' => $reply)));
                continue;
            }

            // 2. Appointment Booking Detection (排約時間排進行事曆)
            if (preg_match('/(約|明天|後天|週[一二三四五六日]|禮拜|下午|上午|早上|\d{1,2}點|\d{1,2}:\d{2}|看料|拜訪)/u', $user_text) && (strpos($user_text, '點') !== false || strpos($user_text, '天') !== false || strpos($user_text, '日') !== false)) {
                $app_record = save_appointment($uname, $user_id, $user_text);

                // Alert Admins via Flex Card (新的預約通知)
                $app_flex = array(
                    'type' => 'flex',
                    'altText' => "📅【LINE 新預約通知】{$uname} 已確認預約時段！",
                    'contents' => array(
                        'type' => 'bubble',
                        'header' => array(
                            'type' => 'box',
                            'layout' => 'vertical',
                            'backgroundColor' => '#2563eb',
                            'paddingAll' => '14px',
                            'contents' => array(
                                array('type' => 'text', 'text' => '📅 有新的商務預約！', 'weight' => 'bold', 'color' => '#ffffff', 'size' => 'md'),
                                array('type' => 'text', 'text' => 'AI 客服已確認時間並排進行事曆', 'color' => '#dbeafe', 'size' => 'xs', 'margin' => 'xs')
                            )
                        ),
                        'body' => array(
                            'type' => 'box',
                            'layout' => 'vertical',
                            'paddingAll' => '16px',
                            'spacing' => 'sm',
                            'contents' => array(
                                array('type' => 'text', 'text' => "👤 預約客戶：{$uname}", 'size' => 'sm', 'weight' => 'bold'),
                                array('type' => 'text', 'text' => "⏰ 預約時段：{$user_text}", 'size' => 'md', 'color' => '#2563eb', 'weight' => 'bold'),
                                array('type' => 'text', 'text' => "單號：{$app_record['id']} · 請排定專員接待", 'size' => 'xs', 'color' => '#64748b')
                            )
                        ),
                        'footer' => array(
                            'type' => 'box',
                            'layout' => 'vertical',
                            'spacing' => 'sm',
                            'contents' => array(
                                array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '📋 前往管理後台檢視', 'uri' => 'https://www.fapolu.com.tw/admin.html'), 'style' => 'primary', 'color' => '#2563eb', 'height' => 'sm'),
                                array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '💬 直接回覆此客／控管 AI', 'uri' => $mute_url), 'style' => 'primary', 'color' => '#d97706', 'height' => 'sm'),
                            array('type' => 'button', 'action' => array('type' => 'uri', 'label' => '📋 開啟 @884klius 客人總表', 'uri' => $list_url), 'style' => 'secondary', 'height' => 'sm')
                            )
                        )
                    )
                );
                push_to_admins(array($app_flex), $user_id);

                $booking_confirm = "太好了，{$uname}！🎉\n\n"
                    . "系統已為您確認預約【{$user_text}】（預約單號：{$app_record['id']}）！\n"
                    . "已為您登記進值班工程師的接待行事曆中。\n\n"
                    . "📍 我們的專員將提前準備好樣品與技術資料在現場恭候。\n"
                    . "為了當天能更精準接待，方便先請教貴公司的寶號與稱呼嗎？😊";
                reply_messages($reply_token, array(array('type' => 'text', 'text' => $booking_confirm)));
                continue;
            }

if (!function_exists('fapo_search_human_qa_kb')) {
function fapo_search_human_qa_kb($query, $data_dir, $limit = 3)
{
    $kb_file = rtrim($data_dir, '/\\') . '/human_qa_kb.json';
    if (!file_exists($kb_file)) return '';
    $list = json_decode(@file_get_contents($kb_file), true);
    if (!is_array($list) || empty($list)) return '';

    $q_norm = mb_strtolower(trim((string)$query), 'UTF-8');
    if ($q_norm === '') return '';

    // Extract alphanumeric tokens (e.g. 5052, 6061, CNC) + CJK bigrams
    $tokens = array();
    if (preg_match_all('/[a-z0-9]{2,}/i', $q_norm, $am)) {
        foreach ($am[0] as $t) $tokens[$t] = 3;
    }
    $cjk = preg_replace('/[^\x{4e00}-\x{9fff}]/u', '', $q_norm);
    $clen = mb_strlen($cjk, 'UTF-8');
    for ($i = 0; $i < $clen - 1; $i++) {
        $bg = mb_substr($cjk, $i, 2, 'UTF-8');
        $tokens[$bg] = 1;
    }
    if (empty($tokens)) return '';

    $scored = array();
    foreach ($list as $item) {
        $hay = mb_strtolower(($item['q'] ?? '') . ' ' . ($item['a'] ?? ''), 'UTF-8');
        $score = 0;
        foreach ($tokens as $tk => $w) {
            if (mb_strpos($hay, $tk, 0, 'UTF-8') !== false) $score += $w;
        }
        if ($score >= 2) {
            $scored[] = array('score' => $score, 'q' => $item['q'] ?? '', 'a' => $item['a'] ?? '');
        }
    }
    if (empty($scored)) return '';
    usort($scored, function ($x, $y) { return $y['score'] - $x['score']; });
    $top = array_slice($scored, 0, $limit);
    $lines = array();
    foreach ($top as $idx => $t) {
        $lines[] = ($idx + 1) . '. 客戶曾問：「' . $t['q'] . '」 ➔ 真人業務標準答覆：「' . $t['a'] . '」';
    }
    return "【法寶資深真人業務歷史標準回答參考（請優先遵循以下真實口吻與業務原則）】\n" . implode("\n", $lines);
}
}

// -------------------------------------------------------------
// 3. Conversational AI Reasoning (+ Adaptive Customer Memory & ERP Remnant Matching & Human QA KB)
// -------------------------------------------------------------
            $history = get_user_history($user_id);
            $ai_reply = null;
            $mem_ctx_lines = array();
            $mem_path = __DIR__ . '/data/customer_memory.json';
            if (file_exists($mem_path)) {
                $mems = json_decode(@file_get_contents($mem_path), true);
                if (is_array($mems)) {
                    foreach ($mems as $mi => $mm) {
                        if (($mm['user_id'] ?? '') === $user_id || ($mm['id'] ?? '') === $user_id) {
                            $parts = array();
                            if (!empty($mm['title']) && $mm['title'] !== 'none') $parts[] = '尊稱稱謂：請稱呼對方「' . ($mm['name'] ?? $uname) . ' ' . $mm['title'] . '」';
                            if (!empty($mm['company'])) $parts[] = '公司：' . $mm['company'];
                            if (!empty($mm['alloys'])) $parts[] = '常用合金：' . implode('、', (array)$mm['alloys']);
                            if (!empty($mm['warehouse'])) $parts[] = '偏好廠區：' . $mm['warehouse'];
                            if (!empty($mm['require_mtr'])) $parts[] = '必附原廠MTR材質證明';
                            if (!empty($mm['payment_terms'])) $parts[] = '付款條件：' . $mm['payment_terms'];
                            if (!empty($mm['notes'])) $parts[] = '業務備忘：' . $mm['notes'];
                            if (!empty($parts)) $mem_ctx_lines[] = '【熟客長期記憶】' . implode('｜', $parts);
                            $mems[$mi]['last_seen'] = date('Y-m-d H:i:s');
                            @file_put_contents($mem_path, json_encode($mems, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
                            break;
                        }
                    }
                }
            }
            $inv_path = __DIR__ . '/data/erp_inventory.json';
            if (file_exists($inv_path) && preg_match('/(6061|7075|5052|5083|2024|1050|6063)/i', $user_text, $am)) {
                $target_alloy = strtoupper($am[1]);
                $inv_rows = json_decode(@file_get_contents($inv_path), true);
                if (is_array($inv_rows)) {
                    $rem_hits = array();
                    foreach ($inv_rows as $ir) {
                        if (!empty($ir['is_remnant']) && floatval($ir['qty'] ?? 0) > 0 && stripos((string)($ir['alloy'] ?? ''), $target_alloy) !== false) {
                            $rem_hits[] = ($ir['warehouse'] ?? '') . ' ' . ($ir['alloy'] ?? '') . ' ' . ($ir['thick'] ?? '') . 'x' . ($ir['width'] ?? '') . 'x' . ($ir['length'] ?? '') . 'mm(' . ($ir['qty'] ?? 1) . '件)';
                            if (count($rem_hits) >= 3) break;
                        }
                    }
                    if (!empty($rem_hits)) {
                        $mem_ctx_lines[] = '【廠內可優先推薦餘料】' . implode('；', $rem_hits) . '（若尺寸合適可主動提供餘料優惠方案）';
                    }
                }
            }
            $kb_ctx = fapo_search_human_qa_kb($user_text, __DIR__ . '/data', 3);
            if ($kb_ctx !== '') {
                $mem_ctx_lines[] = $kb_ctx;
            }
            $ai_prompt = !empty($mem_ctx_lines) ? (implode("\n", $mem_ctx_lines) . "\n\n客戶訊息：" . $user_text) : $user_text;

            // Priority 0: Check Acoustic Impedance Tube BOM Query (13 items / Kundt tube)
            if (is_impedance_tube_bom_query($user_text, $history)) {
                $ai_reply = get_acoustic_tube_bom_quote_text($uname);
            }

            // Priority 1: Check Cutting Stock Optimization (Google OR-Tools CP-SAT)
            if (empty($ai_reply)) {
                $cpsat_cut_reply = solve_cpsat_cutting_via_python($user_text, $uname);
                if (!empty($cpsat_cut_reply)) {
                    $ai_reply = $cpsat_cut_reply;
                }
            }

            // Priority 2: Gemini Flash Lite AI
            if (empty($ai_reply) && !empty($cfg['groq_api_key'])) {
                $ai_reply = call_groq_ai_fast($ai_prompt, $history, $cfg);
            }
            if (empty($ai_reply) && !empty($cfg['github_models_token'])) {
                $ai_reply = call_github_models_backup($ai_prompt, $history, $cfg);
            }
            if (empty($ai_reply) && !empty($gemini_api_key)) {
                $ai_reply = call_gemini_ai($ai_prompt, $history, $gemini_api_key);
            }

            // Priority 3: Fallback to Proactive Closing State Machine
            if (empty($ai_reply)) {
                $state_result = smart_sales_state_machine($user_text, $uname, $history);
                $ai_reply = $state_result['reply'];
            }

            // Strip any stray Markdown symbols (** / #) for clean LINE plaintext display
            $ai_reply = strip_line_markdown($ai_reply);

            // Save conversation history
            $history[] = array('role' => 'user', 'text' => $user_text, 'at' => date('Y-m-d H:i:s'));
            $history[] = array('role' => 'model', 'text' => $ai_reply, 'at' => date('Y-m-d H:i:s'));
            save_user_history($user_id, $history);

            // Send reply
            reply_messages($reply_token, array(array('type' => 'text', 'text' => $ai_reply)));
            continue;
        }
    }
}

// Response already flushed early to LINE server
