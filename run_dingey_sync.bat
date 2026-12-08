@echo off
chcp 65001 >nul
echo ======================================================
echo   法寶實業 (FAPO) <-> 鼎基 ERP (MSSQL) 唯讀同步橋接
echo ======================================================
echo 1. 先執行連線測試: python dingey_sync_bridge.py --test
echo 2. 啟動每 10 分鐘自動同步...
cd /d "%~dp0"
python dingey_sync_bridge.py --loop 600
pause
