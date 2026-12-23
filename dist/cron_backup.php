<?php
// ====================================================================
//  法寶實業 FAPO ENTERPRISE - MariaDB 自動化定時排程備份引擎
// ====================================================================

function execute_fapolu_database_backup() {
    $BACKUP_DIR = __DIR__ . '/data/backups';
    if (!is_dir($BACKUP_DIR)) {
        @mkdir($BACKUP_DIR, 0755, true);
        @file_put_contents($BACKUP_DIR . '/.htaccess', "Deny from all\n");
    }

    $host = 'localhost';
    $port = 3306;
    $db   = 'fapolu_db';
    $user = 'fapolu_user';
    $pass = 'Fapolu2026';

    try {
        $pdo = new PDO("mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4", $user, $pass, array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ));

        $timestamp = date('Ymd_His');
        $backup_filename = "backup_fapolu_db_{$timestamp}.sql";
        $backup_filepath = $BACKUP_DIR . '/' . $backup_filename;

        $sql_dump = "-- ====================================================================\n";
        $sql_dump .= "--  法寶實業有限公司 (FAPO ENTERPRISE) MariaDB 資料庫每日自動備份\n";
        $sql_dump .= "--  備份時間: " . date('Y-m-d H:i:s') . "\n";
        $sql_dump .= "--  主機 IP: 103.144.33.167 (戰國策企業主機)\n";
        $sql_dump .= "--  資料庫名: fapolu_db\n";
        $sql_dump .= "-- ====================================================================\n\n";
        $sql_dump .= "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

        $tables_meta = array();
        $target_tables = array('inquiries', 'quotation_items', 'ai_leads', 'specs');

        foreach ($target_tables as $table) {
            $stmt_create = $pdo->query("SHOW CREATE TABLE `$table`");
            $create_row = $stmt_create->fetch(PDO::FETCH_NUM);
            if ($create_row) {
                $sql_dump .= "-- 表格結構: `$table`\n";
                $sql_dump .= "DROP TABLE IF EXISTS `$table`;\n";
                $sql_dump .= $create_row[1] . ";\n\n";
            }

            $stmt_data = $pdo->query("SELECT * FROM `$table`");
            $rows = $stmt_data->fetchAll(PDO::FETCH_ASSOC);
            $count = count($rows);
            $tables_meta[$table] = $count;

            if ($count > 0) {
                $sql_dump .= "-- 資料寫入: `$table` ({$count} 筆)\n";
                $chunks = array_chunk($rows, 100);
                foreach ($chunks as $chunk) {
                    $cols = array_keys($chunk[0]);
                    $escaped_cols = array_map(function($c) { return "`$c`"; }, $cols);
                    $values_list = array();
                    foreach ($chunk as $row) {
                        $vals = array_map(function($v) use ($pdo) {
                            return $v === null ? 'NULL' : $pdo->quote($v);
                        }, array_values($row));
                        $values_list[] = "(" . implode(', ', $vals) . ")";
                    }
                    $sql_dump .= "INSERT INTO `$table` (" . implode(', ', $escaped_cols) . ") VALUES\n";
                    $sql_dump .= implode(",\n", $values_list) . ";\n";
                }
                $sql_dump .= "\n";
            }
        }

        $sql_dump .= "SET FOREIGN_KEY_CHECKS = 1;\n-- 備份完成。\n";
        file_put_contents($backup_filepath, $sql_dump);
        $filesize_kb = round(filesize($backup_filepath) / 1024, 2);

        // Also snapshot built-in Traffic Analytics DB (SQLite / JSON) into backups
        $traffic_backed_up = array();
        $traffic_sqlite = __DIR__ . '/data/traffic_analytics.sqlite';
        if (file_exists($traffic_sqlite)) {
            $tf_name = "backup_traffic_{$timestamp}.sqlite";
            if (@copy($traffic_sqlite, $BACKUP_DIR . '/' . $tf_name)) {
                $traffic_backed_up[] = $tf_name;
            }
        }
        $traffic_json = __DIR__ . '/data/traffic_analytics.json';
        if (file_exists($traffic_json)) {
            $tj_name = "backup_traffic_{$timestamp}.json";
            if (@copy($traffic_json, $BACKUP_DIR . '/' . $tj_name)) {
                $traffic_backed_up[] = $tj_name;
            }
        }

        // Delete older than 14 days (both MariaDB & traffic analytics backups)
        $now = time();
        $deleted_old = 0;
        foreach (array_merge(glob($BACKUP_DIR . '/backup_fapolu_db_*.sql') ?: array(), glob($BACKUP_DIR . '/backup_traffic_*') ?: array()) as $old_file) {
            if ($now - filemtime($old_file) >= 86400 * 14) {
                @unlink($old_file);
                $deleted_old++;
            }
        }

        @file_put_contents($BACKUP_DIR . '/last_backup_date.txt', date('Y-m-d'));
        $log_line = date('Y-m-d H:i:s') . " | File: {$backup_filename} | Size: {$filesize_kb} KB | Tables: " . json_encode($tables_meta) . "\n";
        @file_put_contents($BACKUP_DIR . '/backup.log', $log_line, FILE_APPEND);

        return array(
            'success' => true,
            'message' => 'MariaDB 資料庫備份成功！',
            'filename' => $backup_filename,
            'filepath' => '/data/backups/' . $backup_filename,
            'filesize' => $filesize_kb . ' KB',
            'tables' => $tables_meta,
            'timestamp' => date('Y-m-d H:i:s')
        );
    } catch (Exception $e) {
        return array('success' => false, 'error' => $e->getMessage());
    }
}

// Standalone direct invocation check
if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    header('Content-Type: application/json; charset=utf-8');
    $BACKUP_TOKEN = 'fapolu_backup_2026';
    $is_cli = (php_sapi_name() === 'cli');
    $req_token = isset($_GET['token']) ? trim($_GET['token']) : (isset($_POST['token']) ? trim($_POST['token']) : '');

    if (!$is_cli && $req_token !== $BACKUP_TOKEN) {
        session_start();
        if (empty($_SESSION['is_admin'])) {
            http_response_code(403);
            echo json_encode(array('success' => false, 'error' => '未授權存取：無效的備份授權金鑰'));
            exit;
        }
    }
    $res = execute_fapolu_database_backup();
    if (!empty($res['success'])) {
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    } else {
        http_response_code(500);
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
    }
    exit;
}
