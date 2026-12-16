<?php
/**
 * ONE VISION COMMUNITY — SAUVEGARDE AUTOMATIQUE DE LA BASE SQLITE
 *
 * Exécution recommandée via cron quotidien :
 *   0 3 * * * php /chemin/vers/cron/backup_database.php
 *
 * - Utilise SQLite VACUUM INTO (sauvegarde cohérente à chaud sans corrompre la base)
 * - Conserve automatiquement les 14 dernières sauvegardes et purge les plus anciennes
 * - Dossier database/backups/ protégé par .htaccess et ignoré par .gitignore
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden: CLI only');
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';

$backupDir = BASE_DIR . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'backups';
if (!is_dir($backupDir)) {
    mkdir($backupDir, 0750, true);
}

$filename = 'auto_' . gmdate('Ymd_His') . '.sqlite';
$targetPath = $backupDir . DIRECTORY_SEPARATOR . $filename;

try {
    $db = get_db();
    $escaped = str_replace("'", "''", $targetPath);
    $db->exec("VACUUM INTO '{$escaped}'");

    // Rétention : conserver les 14 sauvegardes automatiques les plus récentes
    $files = glob($backupDir . DIRECTORY_SEPARATOR . 'auto_*.sqlite') ?: [];
    rsort($files);
    $keep = 14;
    $removed = 0;
    if (count($files) > $keep) {
        foreach (array_slice($files, $keep) as $oldFile) {
            if (@unlink($oldFile)) {
                $removed++;
            }
        }
    }

    echo "[BACKUP OK] {$filename} (" . round(filesize($targetPath) / 1024, 1) . " Ko) | Purgées : {$removed}\n";
    exit(0);
} catch (Exception $e) {
    fwrite(STDERR, "[BACKUP ERROR] " . $e->getMessage() . "\n");
    exit(1);
}
