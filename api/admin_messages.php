<?php
/**
 * ONE VISION COMMUNITY — API TEMPS RÉEL MODÉRATION DES DISCUSSIONS DE GROUPE
 *
 * Expose UNIQUEMENT les messages communautaires publics (table messages).
 * Aucune messagerie privée entre membres n'est accessible.
 */
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';

if (!is_logged_in() || !user_has_permission(current_user(), 'moderer_contenu')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Accès refusé']);
    exit;
}

$db = get_db();
$filter = trim($_GET['filter'] ?? 'all');
$channel = trim($_GET['channel'] ?? 'all');

$where = ['1=1'];
$params = [];
if ($filter === 'reported') {
    $where[] = 'm.is_reported = 1';
} elseif ($filter === 'pinned') {
    $where[] = 'm.is_pinned = 1';
} elseif ($filter === 'hidden') {
    $where[] = 'm.is_hidden = 1';
}
if ($channel !== 'all' && $channel !== '') {
    $where[] = 'm.channel_id = ?';
    $params[] = $channel;
}

$stmt = $db->prepare("
    SELECT m.id, m.channel_id, m.user_id, m.user_name, m.user_role, m.content,
           m.is_hidden, m.is_pinned, m.is_reported, m.report_reason, m.created_at,
           u.statut AS user_statut, u.email AS user_email
    FROM messages m
    LEFT JOIN users u ON u.id = m.user_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY m.is_pinned DESC, m.created_at DESC, m.id DESC
    LIMIT 100
");
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode([
    'success'  => true,
    'messages' => $rows,
    'server_time' => gmdate('H:i:s')
], JSON_UNESCAPED_UNICODE);
