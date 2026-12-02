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
- **揚州專案管理後台**：https://www.fapolu.com.tw/yangtech/admin
- **LINE 官方帳號管理聊天室**：https://chat.line.biz

## 近期已完成之重點功能（截至 2026-12-01）
- 全系統資料持久化於戰國策伺服器 `httpdocs/data/`（`metal_inquiries.json`、`news_board.json`、`line_chats/`、`yangtech_leads.json`）。
- 恢復所有 LINE 通知為精美 Flex Message 卡片（含一鍵直撥電話按鈕），並強制對所有測試推播加上「工程師系統檢測·請同仁勿驚慌」警示。
- 官網 AI 聊天室新增「轉接真人業務」雙軌通道（一鍵開啟官方 LINE + 紅色警報廣播給同仁）。
- 修復 24H LINE AI 客服 LiteSpeed 提早中斷問題（`litespeed_finish_request()` 0.08s 秒回 HTTP 200）並新增 PDF / CAD 工程檔案自動接收與建案。
- 全面打通 24H 客服 (`@884klius`) 至內部通報帳號 (`@602jdoua`) 的全員廣播分流。
- 新增官網首頁「最新消息公布欄」與後台「📢 最新消息公布欄」自助管理分頁，並統一後台 4 個分頁寬度對齊。
