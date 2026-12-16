<?php
/**
 * ONE VISION COMMUNITY — EXPORT DE SAUVEGARDE PRE-REINITIALISATION
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$stamp = date('Ymd_His');
$backupDir = __DIR__ . '/backups/backup_pre_reset_' . $stamp;
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0750, true);
}

// 1. Copie brute SQLite
if (file_exists(DB_FILE)) {
    copy(DB_FILE, $backupDir . '/database.sqlite');
}

// 2. Export JSON + CSV de toutes les tables
$db = get_db();
$tables = $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
$manifest = ['created_at' => date('c'), 'tables' => []];

foreach ($tables as $table) {
    $rows = $db->query('SELECT * FROM "' . $table . '"')->fetchAll(PDO::FETCH_ASSOC);
    $manifest['tables'][$table] = count($rows);
    file_put_contents(
        $backupDir . '/' . $table . '.json',
        json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );
}

file_put_contents($backupDir . '/manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
echo "BACKUP_OK:" . realpath($backupDir) . "\n";
echo json_encode($manifest, JSON_UNESCAPED_UNICODE) . "\n";
