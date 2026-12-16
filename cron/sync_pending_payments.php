<?php
/**
 * ONE VISION COMMUNITY — TÂCHE DE RATTRAPAGE DES PAIEMENTS EN ATTENTE (SASPAY)
 *
 * Revérifie auprès de l'API SasPay tous les paiements restés en statut 'en_attente'
 * et met à jour leur statut + active l'abonnement si le paiement a bien réussi.
 *
 * Exécution CLI : php cron/sync_pending_payments.php
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/payment_service.php';
require_once __DIR__ . '/../includes/member_status.php';

$isCli = (php_sapi_name() === 'cli');
if (!$isCli) {
    $cronKey = $_GET['key'] ?? '';
    $expectedKey = getenv('CRON_SECRET_KEY') ?: '';
    if ($expectedKey === '' || !hash_equals($expectedKey, $cronKey)) {
        http_response_code(403);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['success' => false, 'error' => 'Accès refusé.']);
        exit;
    }
    header('Content-Type: application/json; charset=utf-8');
}

$expiredCount = sync_expired_subscriptions_and_roles();
$stats = PaymentService::resyncPendingPayments();
$stats['expired_processed'] = $expiredCount;
$stats['timestamp'] = gmdate('Y-m-d H:i:s') . ' UTC';

if ($isCli) {
    echo "[SYNC SASPAY] Vérifiés: {$stats['checked']} | Confirmés: {$stats['confirmed']} | Échoués: {$stats['failed']} | Encore en attente: {$stats['pending']} | Expirations traitées: {$expiredCount}\n";
    if (!empty($stats['errors'])) {
        foreach ($stats['errors'] as $err) {
            echo "  [WARN] {$err}\n";
        }
    }
} else {
    echo json_encode(['success' => true, 'data' => $stats], JSON_UNESCAPED_UNICODE);
}
