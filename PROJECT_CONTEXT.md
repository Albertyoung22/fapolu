# 法寶實業 (FAPO Enterprise) 專案交接與系統總覽

本檔案供跨電腦開發時快速同步專案狀態。AI 助手會透過 `.agents/rules/fapolu-project-context.md` 自動載入核心規範。

## 換電腦開工 3 步驟
1. 在新電腦執行 `git pull origin main` 拉取最新程式碼。
2. 用 Antigravity 開啟本專案資料夾，`.agents/rules/fapolu-project-context.md` 會自動生效。
3. 直接開始下達需求即可，AI 已掌握所有主機架構、LINE 雙帳號分工與排版慣例。

## 重要網址一覽
- **官網首頁（含最新消息公布欄）**：https://www.fapolu.com.tw/
- **全台據點與廠區實景**：https://www.fapolu.com.tw/#network
- **法寶詢價與公告管理後台**：https://www.fapolu.com.tw/admin
- **法寶金屬專屬進銷存 ERP（全四期 · 對標鼎基）**：https://www.fapolu.com.tw/erp
- **廠區手機／司機運送 APP 工作站**：https://www.fapolu.com.tw/erp-mobile
- **廠區 Android 專用原生 APK 下載**：https://www.fapolu.com.tw/download/FapoFactoryApp.apk
- **ISO 9001 內部同仁導入指引專頁（7 大系統作法）**：https://www.fapolu.com.tw/iso-guide
- **ISO 9001 內部教育訓練學院（崗位 SOP・外稽抽問・隨堂測驗與完訓名冊）**：https://www.fapolu.com.tw/iso-training
- **內部同仁教育訓練與工具專區（5 大保留單元）**：https://www.fapolu.com.tw/staff-hub
- **內部物理互動實驗室（限內部使用）**：https://www.fapolu.com.tw/internal-lab
- **揚州專案管理後台**：https://www.fapolu.com.tw/yangtech/admin
- **LINE 官方帳號管理聊天室**：https://chat.line.biz

## 近期已完成之重點功能（截至 2026-12-02）
- **官網真實性全面校正與 SEO 升級**：移除所有 AI 生成圖、未經證實之認證／牌號（CMM/FAI、MIC-6、Korea 4N）、物理實驗室及誇大交期承諾；全面對齊原官網 7 大加工服務、真實台北總部與廠區照片，補齊 Canonical / FAQPage / OfferCatalog JSON-LD。
- **官網 3 引擎 AI 智慧客服**：升級 `api_ai_consult.php` 為 Groq + GitHub Models (GPT-4o mini) + Gemini 三重備援，內建鋁材重量試算卡與「轉接真人業務」雙軌通道。
- **雲端金屬專屬進銷存 ERP v4.0（全四期 · 對標鼎基資訊實務機能）**：
  - **第一期**：北中南四廠區雙單位庫存（片數＋理論/實磅重 kg）、母板 2D／棒管 1D 視覺裁切與餘料自動入庫、跨廠調撥、低庫存 LINE 自動推播。
  - **第二期**：客戶／供應商主檔、歷史成交價速查、多品項正式報價單 ➔ 一鍵轉銷貨單、月結應收／應付（AR/AP）與 A4 PDF 正式表單列印。
  - **第三期**：廠區手機／平板行動工作站 (`/erp-mobile`)、A4 料架 QR Code 標籤紙批次列印、現場鋸切派工看板、鼎基／Excel CSV 批次匯入開帳與清空／還原示範資料。
  - **第四期（鼎基核心對標）**：多工件共板自動排版（2D Nesting）＆ 餘料優先擇材建議、中厚板 CAD／DXF 圖檔上傳解析（自動算圓孔數、三種重量、鑽孔加工費、圖號反查歷史價與附圖單據）、司機出貨單 QR 掃碼出車＋送達拍照留證＋手寫簽名＋未送達回廠篩選、進銷項發票字軌登錄、退回折讓單與 401 營業稅申報 CSV 匯出。
  - **第五期（智慧決策與 AI 引擎套件 v5.0）**：① 斷頭台 2D 裁切引擎（Guillotine 直刀路線圖、總刀數／總米數／工時／加工費精算、可入庫餘料預估、一鍵帶入報價單與派工）；② AI 貼文字／傳料單照片 ➔ 秒轉 ERP 報價單引擎（Groq / GPT-4o mini / Gemini Vision + 離線 Regex 備援，自動回查四廠現貨與歷史成交價）；③ ABC 庫存資金分級 × ROP/EOQ 安全補貨建議（含 CSV 匯出）× 呆滯餘料出清雷達 × LME 鋁價波動毛利試算。
- **LINE 雙帳號與資料持久化**：全系統資料持久化於戰國策主機 `httpdocs/data/`（`metal_inquiries.json`、`news_board.json`、`erp_store.json` + MariaDB `erp_snapshots`、`drawings/`、`pod_photos/`、`line_chats/`、`yangtech_leads.json`）；對外 24H LINE AI 客服 (`@884klius`) 採 LiteSpeed 秒回架構並統一匯流至內部通報帳號 (`@602jdoua`)。

