---
trigger: always_on
description: 法寶實業 (fapolu.com.tw) 官網、後台管理系統與 LINE 雙帳號 AI 客服專案核心架構與開發約定
---

# 法寶實業有限公司 (FAPO Enterprise) 專案核心規範與上下文

## 1. 溝通與開發約定
- **語言**：全程使用**繁體中文**回覆，精簡明確、重點條列。
- **內容真實性與防誇大鐵律（強制）**：
  - **嚴禁杜撰外部合作廠商或認證**（例如未經證實的陽極廠結盟、未授權的客戶名單）。
  - **嚴禁誇大銷售與交期承諾**：不可寫「免開模費／免開模」、「保證有現貨」、「當日／隔日必到貨」、「5 分鐘必報價」等會縮小公司銷售條件或造成現場壓力的文案；一律改用「標準斷面模具（由業務比對確認報價條件）」、「庫存動態變動，實際現貨與裁切排程依業務核對為準」。
  - **嚴禁未經要求自行增設炫技／多餘頁面**（例如物理實驗室、過度細碎的百科專題頁）。
- **測試防驚慌規範（強制）**：凡對 LINE 發送任何測試訊息，**必須**加上醒目標示（例如 `⚠️【工程師系統檢測·請同仁勿驚慌】`、`工程測試` 標籤、以及「此為系統測試，非真實客戶詢價，請勿撥打電話或報價」警示框），避免業務同仁誤認為真實客戶訂單。
- **資安與資料落地**：所有持久化資料 100% 儲存在戰國策主機（`https://www.fapolu.com.tw` 的 `httpdocs/data/` 目錄），不依賴 Render 免費版暫存；切勿將密碼或 API 金鑰直接寫入公開文件。
- **跨電腦自動同步（強制）**：每次在新對話開始修改檔案或部署前，AI 必須**主動自動執行 `git pull --rebase --autostash origin main`** 同步最新程式碼與專案記憶，無須要求使用者手動輸入指令。
- **同步習慣**：修改前端或後端檔案時，同步維護 `dist/` 與 `templates/`（或根目錄對應檔），透過既有 FTP 腳本部署至戰國策主機 `httpdocs/`，最後提交並推送至 GitHub `origin/main`。

## 2. 系統與主機架構
- **正式網域**：`https://www.fapolu.com.tw`（戰國策 Plesk / LiteSpeed 主機，網站根目錄 `httpdocs/`）。
- **核心路由**（由 `dist/.htaccess` 控管）：
  - `/` -> `index.html`（官網首頁，含首頁最新消息公布欄 `#newsBoardSection`、視覺找料、線上業務工程師 AI 聊天室）
  - `/admin` -> `admin.html`（法寶詢價管理後台，含客戶詢價管理、現貨與模具規格庫、最新消息公布欄、B2B 獵線與推展，以及直連 `/erp` 按鈕）
  - `/erp`、`/erp-mobile`、`/erp-print` -> 雲端金屬專屬進銷存 ERP v4.0 全四期對標鼎基套件（`dist/erp.html`、`dist/erp_mobile.html`、`dist/erp_print.html`、`dist/api_erp.php`；資料落地於 `httpdocs/data/erp_store.json` + MariaDB `erp_snapshots` + `data/drawings/` + `data/pod_photos/`；禁止搜尋引擎收錄於 `robots.txt`）
  - `/iso-guide` -> `dist/iso_guide.html`（法寶內部同仁專用 ISO 9001 系統輔助 7 大作法導入指引專頁，含密碼登入門檻、`noindex`、`robots.txt` 禁止收錄、角色篩選、語音導讀與稽核 Q&A）
  - `/iso-training` -> `dist/iso_training.html`（法寶內部同仁專用 ISO 9001:2015 教育訓練學院專頁，含 5 大課程模組、6 崗位 SOP、12 題外稽翻卡問答、10 題隨堂測驗、雲端持久化 ISO 7.2 完訓名冊 `data/iso_training_records.json`、A4 完訓簽名表列印與 Edge-TTS 雙女聲導讀；含密碼門檻、`noindex, nofollow` 與 `robots.txt` 禁止收錄）
  - `/staff-hub`、`/internal-lab` -> `dist/staff_hub.html`、`dist/physics_lab.html`（法寶內部同仁專用教育訓練與工具專區，集中保留 5 大下架單元：6 大鋁合金物理互動實驗室、10 篇金屬技術百科、設備與公差參考矩陣、產業應用案例與 50 張保留視覺圖庫；含密碼登入門檻、`noindex, nofollow` 與 `robots.txt` 禁止收錄，並永久留存於 Git tag `archive-pre-cleanup-20261202` 以便日後隨時重返官網）
  - `/yangtech`、`/yangtech/admin` -> 揚州數位轉型專案介紹頁與後台（`yangtech_admin.html`、`api_yangtech.php`）
  - `/api/*` -> 由 `api_proxy.php` 原生處理並讀寫 `httpdocs/data/*.json`

## 3. 核心檔案地圖
- **首頁與前端**：`dist/index.html`、`templates/index.html`、`dist/static/js/main.js`、`static/js/main.js`
- **後台介面**：`dist/admin.html`、`templates/admin.html`、`dist/yangtech_admin.html`
- **金屬進銷存 ERP v4.0**（`.gitignore` 忽略 `dist/`，新增檔案時須 `git add -f`）：
  - `dist/api_erp.php`：ERP 全五期 API（多廠雙單位庫存、2D/1D 裁切餘料、報價轉單、歷史價含圖號反查、CAD 圖檔上傳、司機出車/拍照簽收/未送達、發票字軌、退回折讓單、401 營業稅 CSV、鼎基 CSV 開帳匯入、Phase 5 `smart_analytics` ABC/ROP/EOQ/呆滯/LME 與 `ai_parse_rfq` AI 單據秒轉報價）。
  - `dist/erp.html`：桌機主控台（10 分頁，含斷頭台 2D 裁切刀數工時精算、DXF 前端解析與孔數加工費、401 彙總、以及 Phase 5 `🧠 智慧引擎` 分頁）。
  - `dist/erp_mobile.html`：手機／平板現場工作站（QR 儲位掃碼盤點、鋸切派工看板、司機運送 APP 出車掃碼＋送達拍照＋手寫簽收＋未送達篩選；並編譯為原生簽章 Android 專屬 APK `dist/download/FapoFactoryApp.apk`，原始碼位於 `android_app/`）。
  - `dist/erp_print.html`：A4 正式表單 PDF 列印（附圖報價單、附 QR 與送達照片/電子簽名出貨單、月結對帳單、批次 A4 料架 QR 標籤紙）。
- **後端原生 PHP API**：
  - `api_proxy.php` / `dist/api_proxy.php`：詢價單 (`/api/contact`)、管理登入登出 (`/api/admin/login`, `/api/admin/logout`)、詢價 CRUD (`/api/admin/inquiries`)、規格庫 CRUD (`/api/admin/specs`)、最新消息公布欄 (`/api/news`, `/api/admin/news` -> `data/news_board.json`)、LINE 測試推播 (`/api/admin/test-line`)。
  - `dist/api_ai_consult.php` / `api_ai_consult.php`：官網右下角「法寶線上業務工程師」聊天室 API，支援規格查詢、留電話接單與**真人轉接（導流官方 LINE + 廣播警報給同仁）**。
  - `dist/api_yangtech.php`：揚州專案諮詢與後台 API。
- **LINE Webhook**：
  - `line_ai_service_webhook.php` / `dist/line_ai_service_webhook.php`：對外 24H LINE AI 智慧客服（`@884klius`）。
  - `line_webhook.php`：法寶實業官方 LINE Webhook（`@602jdoua`）。

## 4. LINE 雙官方帳號分工（極重要）
1. **對外 24H 智慧客服帳號：`法寶實業 · 24H 智慧客服 (@884klius)`**
   - 設定檔位於伺服器 `httpdocs/line_ai_config.json`，Webhook 指向 `line_ai_service_webhook.php`。
   - 專門與外部客戶 1 對 1 對話（使用 `reply` API，免費不扣推播額度），支援文字（Gemini AI）、語音、圖片及 **PDF/CAD 檔案（`msg_type === 'file'`）** 自動下載建案。
   - **LiteSpeed 防斷線機制（不可移除）**：收到 LINE Webhook 後必須先透過 `ignore_user_abort(true)` + `Content-Length` + `litespeed_finish_request()` 於 0.1 秒內先回傳 `HTTP 200 {"status":"ok"}`，再於背景呼叫 Gemini AI 並以 `replyToken` 回覆，避免 LiteSpeed 因 LINE 短逾時而 `Abort request processing` 殺掉 PHP。
   - **嚴禁**對 `@884klius` 呼叫 `broadcast`（因包含外部客戶）。
2. **對內固定管理員通報帳號：`法寶實業 (@602jdoua)`**
   - 設定檔位於伺服器 `httpdocs/line_config.json`，白名單與分流設定檔位於 `httpdocs/data/line_notify_settings.json`，由共用模組 `line_notify_helper.php` 統一控管。
   - **固定白名單省額度模式（取代全體 broadcast）**：官網詢價單、官網 AI 聊天室留電／轉真人、揚州專案、以及 24H LINE 客服商機，統一透過 `fapo_send_line_whitelist()` 呼叫 `/v2/bot/message/push` 或 `/multicast`，**僅推播給 `/admin` 白名單內啟用的固定管理員**；ERP 低庫存告警預設改走 Email 省額度；當 LINE 本月 200 則免費額度已滿（`HTTP 429`）時，**自動即時轉寄備援 Email** 確保不漏單。
   - **Flex Message 注意事項**：LINE Flex 的 `text` 元件不支援 `width` 屬性，欄寬對齊須外包 `box (layout: vertical, width: 75px)`。

## 5. UI 與文案關鍵紀錄
- 官網 `#network` 倉儲區 A 型鋁擠型儲位為 **「三米直立式 A 型鋁擠型儲位」**（已從六米修正）。
- 後台 `admin.html` 所有分頁面板（`panelInquiries`、`panelSpecs`、`panelNews`、`panelLeads`）皆須置於 `<main class="container">` 之內以保持左右留白與寬度完全一致；「最新消息公布欄」採簡潔米白工具列風格，不加深色橫幅與多餘 KPI 卡。
- 官網首頁公布欄底部不顯示後台管理連結文字。

