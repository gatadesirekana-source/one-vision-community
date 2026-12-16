<?php
/**
 * ONE VISION COMMUNITY — RÉINITIALISATION EN SITE VIERGE
 *
 * Supprime toutes les données de test (comptes membres, discussions, messages,
 * brouillons, lives, fichiers, notifications, paiements, commandes, logs)
 * et ne conserve QUE la configuration (formule unique Membre, rôles, paramètres)
 * et le compte Administrateur Propriétaire.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/migrate.php';

if (php_sapi_name() !== 'cli') {
    http_response_code(403);
    exit('Script réservé à la ligne de commande (CLI).');
}

$db = get_db();
// S'assurer que toutes les tables existent d'abord
run_migrations($db);

$db->exec('PRAGMA foreign_keys = OFF;');

$tablesToWipe = [
    'message_reports',
    'user_notifications',
    'announcements',
    'webhook_events',
    'journal_actions',
    'reponses_questionnaire',
    'profils_onboarding',
    'community_resources',
    'formations',
    'messages',
    'lives',
    'payments',
    'subscriptions',
    'orders',
    'support_tickets',
    'login_attempts',
    'user_permissions',
    'users'
];

foreach ($tablesToWipe as $table) {
    try {
        $db->exec('DELETE FROM "' . $table . '"');
        $db->exec("DELETE FROM sqlite_sequence WHERE name = " . $db->quote($table));
    } catch (Exception $e) {}
}

// Supprimer l'éventuel ancien plan Animateur 24€ s'il existait
try {
    $db->exec("DELETE FROM plans WHERE code != 'membre'");
} catch (Exception $e) {}

$db->exec('PRAGMA foreign_keys = ON;');

// Nettoyer le journal brut des webhooks de test
$webhookLog = __DIR__ . '/webhooks.log';
if (file_exists($webhookLog)) {
    file_put_contents($webhookLog, '');
}

// Nettoyer les fichiers téléversés de test (uploads/)
$uploadsDir = dirname(__DIR__) . '/uploads';
if (is_dir($uploadsDir)) {
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($uploadsDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $file) {
        if ($file->getFilename() === '.gitkeep' || $file->getFilename() === '.htaccess') continue;
        if ($file->isDir()) {
            @rmdir($file->getRealPath());
        } else {
            @unlink($file->getRealPath());
        }
    }
}

// Réappliquer uniquement la configuration et le compte propriétaire
$logs = run_migrations($db);
echo "SITE VIERGE INITIALISÉ AVEC SUCCÈS\n";
foreach ($logs as $l) {
    echo " - {$l}\n";
}
