<?php
/**
 * ONE VISION COMMUNITY — API VÉRIFICATION STATUT PAIEMENT CÔTÉ SERVEUR (SASPAY)
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/payment_service.php';

$reference = trim($_GET['ref'] ?? $_GET['reference'] ?? $_GET['session_id'] ?? '');
if ($reference === '' && !empty($_SESSION['last_payment_ref'])) {
    $reference = (string)$_SESSION['last_payment_ref'];
}
if ($reference === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'paid' => false, 'error' => 'Référence manquante.']);
    exit;
}

$conf = PaymentService::confirmerPaiement($reference, null, false);
if (!empty($conf['success'])) {
    echo json_encode([
        'success'      => true,
        'paid'         => true,
        'status'       => 'reussi',
        'message'      => 'Paiement confirmé par SasPay.',
        'redirect_url' => 'dashboard.php'
    ]);
    exit;
}
if (!empty($conf['failed'])) {
    echo json_encode([
        'success' => true,
        'paid'    => false,
        'status'  => 'echoue',
        'message' => $conf['error'] ?? 'Le paiement a échoué.'
    ]);
    exit;
}
echo json_encode([
    'success' => true,
    'paid'    => false,
    'status'  => 'en_attente',
    'message' => 'En attente de confirmation SasPay.'
]);
