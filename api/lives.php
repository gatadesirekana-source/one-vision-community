<?php
/**
 * ONE VISION COMMUNITY — API LIVES ET MASTERMINDS (JSON)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'error'   => 'Authentification requise pour accéder aux lives et replays.'
    ]);
    exit;
}

require_once __DIR__ . '/../includes/subscriptions.php';
$currentUser = current_user();
$sub = $currentUser ? check_user_subscription((int)$currentUser['id']) : ['is_active' => false];
if (empty($sub['is_active'])) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'error'   => 'Un abonnement actif est requis pour accéder aux lives et replays.'
    ]);
    exit;
}

$db = get_db();
$section = $_GET['section'] ?? null;

$sql = "SELECT * FROM lives";
$params = [];

if ($section) {
    $sql .= " WHERE section = ?";
    $params[] = $section;
}

$sql .= " ORDER BY scheduled_date ASC, scheduled_time ASC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$lives = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'count' => count($lives),
    'lives' => $lives
]);
exit;
