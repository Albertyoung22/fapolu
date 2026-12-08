#!/usr/bin/env python3
"""
法寶實業 (FAPO) ↔ 鼎基 ERP (MSSQL) 唯讀同步橋接工具
- 嚴格僅執行 SELECT 唯讀查詢，絕不寫入或修改鼎基任何核心資料表
- 依據 F:\\Dingey\\SQL\\Mis\\庫存倉庫存量明細.sql 欄位結構讀取即時庫存與歷史單價
- 透過 HTTPS + Bearer Token 加密同步至 https://www.fapolu.com.tw/api/admin/dingey-sync
"""
import argparse
import json
import os
import sys
import time
import urllib.request

CONFIG_PATH = os.path.join(os.path.dirname(os.path.abspath(__file__)), "dingey_sync_config.json")

INVENTORY_SQL = """
SELECT TOP 2500
    ISNULL(D.倉庫編號, '') AS warehouse_code,
    ISNULL(D.型號, '') AS model_no,
    ISNULL(T.類別, '') AS category,
    ISNULL(T.材質編號, '') AS alloy,
    ISNULL(T.廠別編號, '') AS brand,
    ISNULL(T.規格, '') AS spec,
    ISNULL(D.數量, 0) AS qty,
    ISNULL(D.總數, 0) AS weight_kg,
    ISNULL(D.進價, 0) AS unit_cost,
    CONVERT(varchar(19), D.異動日期, 120) AS updated_at,
    ISNULL(D.備註, '') AS note
FROM 庫存 T
INNER JOIN 庫存細項 D ON T.序號 = D.對應序號
INNER JOIN 倉庫 H ON D.倉庫編號 = H.倉庫編號
WHERE ISNULL(D.倉庫編號, '') <> ''
  AND ISNULL(D.型號, '') <> ''
  AND (ISNULL(D.數量, 0) > 0 OR ISNULL(D.總數, 0) > 0)
ORDER BY D.異動日期 DESC
"""

PRICE_HISTORY_SQL = """
SELECT TOP 500
    CONVERT(varchar(10), T.日期, 120) AS trade_date,
    ISNULL(T.貨單單號, '') AS doc_no,
    ISNULL(T.公司編號, '') AS customer_code,
    ISNULL(D.型號, '') AS model_no,
    ISNULL(D.本幣單價, 0) AS unit_price
FROM 銷貨 T
INNER JOIN 銷貨細項 D ON T.序號 = D.對應序號
WHERE ISNULL(D.型號, '') <> '' AND ISNULL(D.本幣單價, 0) > 0
ORDER BY T.日期 DESC
"""


def load_config():
    if not os.path.exists(CONFIG_PATH):
        raise FileNotFoundError(f"找不到設定檔：{CONFIG_PATH}，請先編輯連線資訊。")
    with open(CONFIG_PATH, "r", encoding="utf-8") as f:
        return json.load(f)


def pick_odbc_driver():
    import pyodbc
    drivers = pyodbc.drivers()
    for pref in [
        "ODBC Driver 18 for SQL Server",
        "ODBC Driver 17 for SQL Server",
        "SQL Server Native Client 11.0",
        "SQL Server",
    ]:
        if pref in drivers:
            return pref
    raise RuntimeError(f"找不到 SQL Server ODBC 驅動程式，目前可用：{drivers}")


def connect_mssql(cfg):
    import pyodbc
    driver = cfg.get("odbc_driver") or pick_odbc_driver()
    server = cfg["mssql_server"]
    db = cfg["mssql_database"]
    user = cfg.get("mssql_user", "")
    pwd = cfg.get("mssql_password", "")
    parts = [
        f"DRIVER={{{driver}}}",
        f"SERVER={server}",
        f"DATABASE={db}",
        "ApplicationIntent=ReadOnly",
        "TrustServerCertificate=yes",
    ]
    if user:
        parts.append(f"UID={user}")
        parts.append(f"PWD={pwd}")
    else:
        parts.append("Trusted_Connection=yes")
    conn_str = ";".join(parts)
    return pyodbc.connect(conn_str, timeout=15)


def fetch_rows(conn, sql):
    cur = conn.cursor()
    cur.execute(sql)
    cols = [c[0] for c in cur.description]
    rows = []
    for row in cur.fetchall():
        d = {}
        for i, c in enumerate(cols):
            val = row[i]
            d[c] = str(val).strip() if val is not None else ""
        rows.append(d)
    return rows


def push_to_fapo_cloud(cfg, inventory_rows, price_rows):
    base = cfg.get("fapo_api_base", "https://www.fapolu.com.tw").rstrip("/")
    token = cfg.get("fapo_admin_token", "")
    if not token:
        raise ValueError("請在 dingey_sync_config.json 設定 fapo_admin_token")
    payload = {
        "action": "sync_snapshot",
        "source_db": cfg.get("mssql_database", ""),
        "synced_at": time.strftime("%Y-%m-%d %H:%M:%S"),
        "inventory": inventory_rows,
        "price_history": price_rows,
    }
    req = urllib.request.Request(
        f"{base}/api/admin/dingey-sync",
        data=json.dumps(payload, ensure_ascii=False).encode("utf-8"),
        headers={
            "Content-Type": "application/json",
            "Authorization": f"Bearer {token}",
            "User-Agent": "FapoDingeyBridge/1.0",
        },
        method="POST",
    )
    with urllib.request.urlopen(req, timeout=45) as resp:
        return json.loads(resp.read().decode("utf-8"))


def run_once(cfg, test_only=False, dry_run=False):
    print(f"[{time.strftime('%H:%M:%S')}] 連線鼎基 MSSQL ({cfg['mssql_server']} / {cfg['mssql_database']}) [唯讀模式]...")
    conn = connect_mssql(cfg)
    try:
        if test_only:
            cur = conn.cursor()
            cur.execute("SELECT name FROM sys.databases WHERE database_id > 4 ORDER BY name")
            dbs = [r[0] for r in cur.fetchall()]
            print("✅ MSSQL 連線成功！可用資料庫：", dbs)
            return

        inv = fetch_rows(conn, INVENTORY_SQL)
        print(f"📦 讀取鼎基即時庫存：{len(inv)} 筆")
        prices = []
        try:
            prices = fetch_rows(conn, PRICE_HISTORY_SQL)
            print(f"💰 讀取鼎基歷史銷貨單價：{len(prices)} 筆")
        except Exception as pe:
            print(f"⚠️ 歷史銷貨單價表略過（欄位差異可後續調整）：{pe}")

        if dry_run:
            print("🧪 Dry-Run 預覽前 3 筆庫存：")
            for r in inv[:3]:
                print("  ", r)
            return

        res = push_to_fapo_cloud(cfg, inv, prices)
        print(f"✅ 已同步至法寶雲端：{res}")
    finally:
        conn.close()


def main():
    ap = argparse.ArgumentParser(description="法寶 ↔ 鼎基 ERP (MSSQL) 唯讀同步橋接工具")
    ap.add_argument("--test", action="store_true", help="僅測試 MSSQL 連線並列出資料庫")
    ap.add_argument("--dry-run", action="store_true", help="僅讀取鼎基資料預覽，不上傳雲端")
    ap.add_argument("--loop", type=int, default=0, help="持續定時同步間隔秒數（例如 600 = 每 10 分鐘）")
    args = ap.parse_args()

    cfg = load_config()
    if args.loop > 0:
        print(f"🔄 啟動常駐唯讀同步（每 {args.loop} 秒執行一次，按 Ctrl+C 停止）")
        while True:
            try:
                run_once(cfg, test_only=args.test, dry_run=args.dry_run)
            except Exception as e:
                print(f"❌ 本次同步失敗：{e}")
            time.sleep(args.loop)
    else:
        run_once(cfg, test_only=args.test, dry_run=args.dry_run)


if __name__ == "__main__":
    main()
