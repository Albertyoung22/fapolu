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


def build_simulated_dingey_data():
    now_s = time.strftime("%Y-%m-%d %H:%M:%S")
    today = time.strftime("%Y-%m-%d")
    inv = [
        {"warehouse_code": "02-台中廠", "model_no": "AL6061-P15", "category": "鋁板", "alloy": "6061-T651", "brand": "韓國/日系", "spec": "15.0x1220x2440mm", "qty": "18", "weight_kg": "2168.5", "unit_cost": "138", "updated_at": now_s, "note": "【模擬鼎基同步】預拉伸精平板"},
        {"warehouse_code": "02-台中廠", "model_no": "AL7075-P25", "category": "航太厚板", "alloy": "7075-T651", "brand": "航太原廠", "spec": "25.0x1220x2440mm", "qty": "9", "weight_kg": "1881.2", "unit_cost": "215", "updated_at": now_s, "note": "【模擬鼎基同步】附原廠MTR"},
        {"warehouse_code": "03-台南一廠", "model_no": "UACJ5052-P6", "category": "貼膜鋁板", "alloy": "5052-H32", "brand": "日本UACJ", "spec": "6.0x1220x2440mm", "qty": "32", "weight_kg": "1532.4", "unit_cost": "142", "updated_at": now_s, "note": "【模擬鼎基同步】雙面藍膜"},
        {"warehouse_code": "03-台南一廠", "model_no": "AL5083-P20", "category": "耐蝕厚板", "alloy": "5083-H112", "brand": "進口現貨", "spec": "20.0x1220x2440mm", "qty": "11", "weight_kg": "1743.8", "unit_cost": "152", "updated_at": now_s, "note": "【模擬鼎基同步】船舶/腔體用"},
        {"warehouse_code": "04-台南二廠", "model_no": "EX6063-4040", "category": "鋁擠型", "alloy": "6063-T5", "brand": "法寶標準模", "spec": "40x40x6000mm 工業框", "qty": "65", "weight_kg": "702.0", "unit_cost": "132", "updated_at": now_s, "note": "【模擬鼎基同步】陽極本色"},
        {"warehouse_code": "01-台北總公司", "model_no": "AL6061-R50", "category": "圓棒", "alloy": "6061-T6", "brand": "台廠精抽", "spec": "Ø50x3000mm", "qty": "40", "weight_kg": "636.2", "unit_cost": "145", "updated_at": now_s, "note": "【模擬鼎基同步】CNC車床料"},
        {"warehouse_code": "02-台中廠", "model_no": "AL7075-R80", "category": "圓棒", "alloy": "7075-T651", "brand": "航太原廠", "spec": "Ø80x3000mm", "qty": "14", "weight_kg": "593.6", "unit_cost": "228", "updated_at": now_s, "note": "【模擬鼎基同步】高強度棒材"},
        {"warehouse_code": "04-台南二廠", "model_no": "CU1100-P10", "category": "紅銅板", "alloy": "C1100", "brand": "日系進口", "spec": "10.0x600x1200mm", "qty": "6", "weight_kg": "387.1", "unit_cost": "365", "updated_at": now_s, "note": "【模擬鼎基同步】散熱/導電用"},
    ]
    prices = [
        {"trade_date": today, "doc_no": "DG-SO-20261208-01", "customer_code": "川揚精密工業", "model_no": "AL6061-P15 (6061-T651 15mm)", "unit_price": "168"},
        {"trade_date": today, "doc_no": "DG-SO-20261208-02", "customer_code": "金晏晟模具機械", "model_no": "AL7075-P25 (7075-T651 25mm)", "unit_price": "265"},
        {"trade_date": today, "doc_no": "DG-SO-20261207-08", "customer_code": "台灣新霆-工廠", "model_no": "EX6063-4040 (鋁擠型 4040)", "unit_price": "158"},
        {"trade_date": today, "doc_no": "DG-SO-20261206-05", "customer_code": "盈亮工業有限公司", "model_no": "UACJ5052-P6 (日本貼膜板 6mm)", "unit_price": "175"},
        {"trade_date": today, "doc_no": "DG-SO-20261205-11", "customer_code": "GRS 知耳氏", "model_no": "AL6061-R50 (6061 圓棒 Ø50)", "unit_price": "172"},
    ]
    return inv, prices


def main():
    ap = argparse.ArgumentParser(description="法寶 ↔ 鼎基 ERP (MSSQL) 唯讀同步橋接工具")
    ap.add_argument("--test", action="store_true", help="僅測試 MSSQL 連線並列出資料庫")
    ap.add_argument("--dry-run", action="store_true", help="僅讀取鼎基資料預覽，不上傳雲端")
    ap.add_argument("--simulate", action="store_true", help="模擬鼎基庫存與歷史單價並推送至法寶雲端測試")
    ap.add_argument("--loop", type=int, default=0, help="持續定時同步間隔秒數（例如 600 = 每 10 分鐘）")
    args = ap.parse_args()

    cfg = load_config()
    if args.simulate:
        inv, prices = build_simulated_dingey_data()
        print(f"🧪 產生模擬鼎基資料：庫存 {len(inv)} 筆、歷史單價 {len(prices)} 筆，正在推送至法寶雲端...")
        sim_cfg = dict(cfg)
        sim_cfg["mssql_database"] = "SIMULATED_DGMS_ERP_法寶"
        res = push_to_fapo_cloud(sim_cfg, inv, prices)
        print(f"✅ 模擬同步成功！雲端回傳：{res}")
        return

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
