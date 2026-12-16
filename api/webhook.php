<?php
/**
 * ONE VISION COMMUNITY — WEBHOOK PUBLIC SASPAY (POST SANS CSRF, IDEMPOTENT)
 *
 * Route : POST /api/webhook.php
 * 1. Vérifie la signature HMAC-SHA256 et l'âge de la requête (<= 300s) via SasPayGateway
 * 2. Garantit l'idempotence via la table webhook_events (un même événement reçu 2x ne double jamais rien)
 * 3. Met à jour la transaction et active / prolonge / clôture l'abonnement du membre
 * 4. Répond rapidement avec HTTP 200
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/payment_service.php';
require_once __DIR__ . '/../includes/payments/SasPayGateway.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

$rawBody = file_get_contents('php://input');
if ($rawBody === false || trim($rawBody) === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Corps de requête vide']);
    exit;
}

$headers = [
    'x-webhook-signature' => $_SERVER['HTTP_X_WEBHOOK_SIGNATURE'] ?? $_SERVER['HTTP_X_SASPAY_SIGNATURE'] ?? '',
    'x-webhook-timestamp' => $_SERVER['HTTP_X_WEBHOOK_TIMESTAMP'] ?? $_SERVER['HTTP_X_SASPAY_TIMESTAMP'] ?? '',
    'x-webhook-event'     => $_SERVER['HTTP_X_WEBHOOK_EVENT'] ?? '',
];

$gateway = new SasPayGateway();
$sigCheck = $gateway->verifyWebhookSignature($rawBody, $headers);

if (!$sigCheck['valid']) {
    SasPayGateway::logEvent('Webhook rejeté (signature/horodatage invalide)', [
        'error' => $sigCheck['error'],
        'event' => $headers['x-webhook-event']
    ]);
    if (function_exists('log_security_event')) {
        log_security_event('webhook_invalid_signature', 'high', null, null, $sigCheck['error'] . ' (' . $headers['x-webhook-event'] . ')');
    }
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => $sigCheck['error']]);
    exit;
}

$payload = json_decode($rawBody, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'JSON invalide']);
    exit;
}

$eventType = (string)($payload['event'] ?? $payload['type'] ?? $headers['x-webhook-event'] ?? '');
$data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
$payloadHash = hash('sha256', $rawBody);

// Clé d'idempotence unique par événement SasPay
$eventId = (string)($payload['id'] ?? $payload['event_id'] ?? '');
$txnKey  = (string)($data['id'] ?? $data['reference'] ?? ($data['metadata']['reference'] ?? ''));
$eventKey = ($eventId !== '')
    ? ('saspay:' . $eventId)
    : ('saspay:' . $eventType . ':' . ($txnKey !== '' ? $txnKey : $payloadHash));

$db = get_db();

// Vérification d'idempotence atomique : si déjà traité, répondre 200 immédiatement sans doublon
try {
    $stmtIdem = $db->prepare("
        INSERT INTO webhook_events (provider, event_key, event_type, payload_hash, status, received_at)
        VALUES ('saspay', ?, ?, ?, 'processing', datetime('now'))
    ");
    $stmtIdem->execute([$eventKey, $eventType, $payloadHash]);
    $webhookRowId = (int)$db->lastInsertId();
} catch (PDOException $e) {
    SasPayGateway::logEvent("Webhook déjà traité (idempotence) : {$eventKey}");
    http_response_code(200);
    echo json_encode(['success' => true, 'duplicate' => true, 'message' => 'Événement déjà traité']);
    exit;
}

SasPayGateway::logEvent("Webhook SasPay authentifié : {$eventType}", [
    'event_key' => $eventKey,
    'txn_id'    => $data['id'] ?? null,
    'reference' => $data['reference'] ?? ($data['metadata']['reference'] ?? null)
]);

// Recherche du paiement associé
$findPayment = function () use ($db, $data) {
    $metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];
    $candidates = [
        ['col' => 'id',                'val' => !empty($metadata['payment_id']) ? (int)$metadata['payment_id'] : null],
        ['col' => 'reference_externe', 'val' => $metadata['reference'] ?? null],
        ['col' => 'session_id',        'val' => $metadata['session_id'] ?? ($data['checkout_session_id'] ?? null)],
        ['col' => 'reference_externe', 'val' => $data['reference'] ?? null],
        ['col' => 'provider_payment_id','val'=> $data['id'] ?? null],
        ['col' => 'session_id',        'val' => $data['id'] ?? null],
    ];
    foreach ($candidates as $c) {
        if ($c['val'] === null || $c['val'] === '') continue;
        $stmt = $db->prepare("SELECT * FROM payments WHERE {$c['col']} = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$c['val']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) return $row;
    }
    return null;
};

$responsePayload = ['success' => true, 'event' => $eventType];

switch ($eventType) {
    case 'webhook.test':
        $responsePayload['message'] = 'Webhook de test SasPay validé.';
        break;

    case 'transaction.success':
    case 'payment.success':
    case 'checkout.completed':
        $payment = $findPayment();
        if (!$payment) {
            SasPayGateway::logEvent("Paiement introuvable pour {$eventType}", ['data' => $data]);
            $responsePayload['message'] = 'Paiement introuvable en base (acquitté)';
            break;
        }
        $conf = PaymentService::confirmerPaiement($payment['reference_externe'], $data, true, $gateway);
        $responsePayload['confirmed'] = !empty($conf['success']);
        $responsePayload['subscription_id'] = $conf['subscription_id'] ?? null;
        break;

    case 'transaction.failed':
    case 'transaction.cancelled':
    case 'payment.failed':
        $payment = $findPayment();
        if ($payment && $payment['statut'] === 'en_attente') {
            $db->prepare("UPDATE payments SET statut = 'echoue', provider_payment_id = COALESCE(?, provider_payment_id), updated_at = datetime('now') WHERE id = ?")
               ->execute([$data['id'] ?? null, (int)$payment['id']]);
        }
        $responsePayload['message'] = 'Statut échoué enregistré.';
        break;

    case 'transaction.refunded':
    case 'payment.refunded':
        $payment = $findPayment();
        if ($payment) {
            $db->prepare("UPDATE payments SET statut = 'rembourse', refunded_at = datetime('now'), refund_reason = 'Webhook SasPay', updated_at = datetime('now') WHERE id = ?")
               ->execute([(int)$payment['id']]);
            if (!empty($payment['subscription_id'])) {
                $db->prepare("UPDATE subscriptions SET statut = 'annule', date_resiliation = datetime('now'), renouvellement_auto = 0, updated_at = datetime('now') WHERE id = ?")
                   ->execute([(int)$payment['subscription_id']]);
                $db->prepare("UPDATE users SET subscription_status = 'cancelled', role = CASE WHEN role = 'animateur' THEN 'membre' ELSE role END WHERE id = ?")
                   ->execute([(int)$payment['user_id']]);
            }
        }
        $responsePayload['message'] = 'Remboursement enregistré.';
        break;

    default:
        $responsePayload['message'] = 'Événement acquitté.';
        break;
}

$db->prepare("UPDATE webhook_events SET status = 'processed' WHERE id = ?")->execute([$webhookRowId]);

http_response_code(200);
echo json_encode($responsePayload);
