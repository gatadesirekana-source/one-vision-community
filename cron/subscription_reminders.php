<?php
/**
 * ONE VISION COMMUNITY — RAPPELS AUTOMATIQUES AVANT EXPIRATION D'ABONNEMENT
 *
 * Envoie une notification interne (et un email si configuré) aux membres dont
 * l'abonnement arrive à expiration dans les N jours (paramètre renewal_warning_days).
 *
 * Exécution CLI : php cron/subscription_reminders.php
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/settings.php';
require_once __DIR__ . '/../includes/member_status.php';

function run_expiration_reminders(?int $actingAdminId = null): array {
    $db = get_db();
    $enabled = get_app_setting('auto_reminder_enabled', '1') === '1';
    if (!$enabled && $actingAdminId === null) {
        return ['sent' => 0, 'skipped' => 'Rappels automatiques désactivés dans les paramètres.'];
    }

    $members = fetch_members_with_computed_status(false);
    $subjectTpl = get_app_setting('email_reminder_subject', "Votre abonnement One Vision arrive bientôt à échéance");
    $bodyTpl = get_app_setting('email_reminder_body', "Bonjour {nom},\n\nVotre abonnement expire le {date_fin}. Pensez à le renouveler.");

    $sent = 0;
    foreach ($members as $m) {
        if ($m['computed_status'] !== 'a_renouveler') {
            continue;
        }
        $uid = (int)$m['id'];
        // Éviter d'envoyer plus d'un rappel automatique sur les 3 derniers jours
        $recent = $db->prepare("
            SELECT COUNT(*) FROM user_notifications
            WHERE user_id = ? AND type = 'renewal_reminder' AND created_at >= datetime('now', '-3 days')
        ");
        $recent->execute([$uid]);
        if ((int)$recent->fetchColumn() > 0) {
            continue;
        }

        $dateFinFr = !empty($m['date_fin_effective']) ? date('d/m/Y', strtotime($m['date_fin_effective'])) : 'prochainement';
        $body = str_replace(['{nom}', '{date_fin}'], [$m['full_name'], $dateFinFr], $bodyTpl);

        $db->prepare("
            INSERT INTO user_notifications (user_id, title, message, type, is_read, created_at)
            VALUES (?, ?, ?, 'renewal_reminder', 0, datetime('now'))
        ")->execute([$uid, $subjectTpl, $body]);

        // Envoi email best-effort si serveur mail actif
        @mail($m['email'], $subjectTpl, $body, "From: One Vision Community <noreply@onevisioncommunity.fr>\r\nContent-Type: text/plain; charset=UTF-8\r\n");
        $sent++;
    }

    return ['sent' => $sent, 'timestamp' => gmdate('Y-m-d H:i:s') . ' UTC'];
}

if (php_sapi_name() === 'cli' && isset($argv[0]) && basename($argv[0]) === 'subscription_reminders.php') {
    $res = run_expiration_reminders();
    echo "[RAPPELS EXPIRATION] Envoyés : {$res['sent']}\n";
}
