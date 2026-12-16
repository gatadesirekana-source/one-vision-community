<?php
/**
 * ONE VISION COMMUNITY — API CRÉATION SESSION SASPAY (PHP)
 */
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée. Utilisez POST.']);
    exit;
}

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';
require_once __DIR__ . '/../includes/payment_service.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Authentification requise.']);
    exit;
}

if (!check_route_rate_limit('api_create_checkout', 10, 300)) {
    http_response_code(429);
    echo json_encode(['success' => false, 'error' => 'Trop de tentatives de paiement. Veuillez patienter quelques minutes.']);
    exit;
}

$user = current_user();
if ($user && is_admin_user($user)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => "Le paiement SasPay est réservé aux membres. Accédez directement à votre espace administrateur."]);
    exit;
}

$raw = file_get_contents('php://input');
$body = json_decode($raw, true) ?: $_POST;

$periodicite = in_array(strtolower(trim($body['periodicite'] ?? 'mensuel')), ['annuel', 'mensuel'], true)
    ? strtolower(trim($body['periodicite']))
    : 'mensuel';

$db = get_db();
$plan = $db->query("SELECT * FROM plans WHERE code = 'membre' AND actif = 1 LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$plan) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Formule Membre introuvable.']);
    exit;
}

$res = PaymentService::creerPaiement($user, $plan, $periodicite);
if (!$res['success']) {
    http_response_code(500);
}
echo json_encode($res, JSON_UNESCAPED_UNICODE);
