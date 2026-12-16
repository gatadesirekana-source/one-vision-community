<?php
/**
 * ONE VISION COMMUNITY — API FORMATIONS GRATUITES (VIDÉOS YOUTUBE)
 * GET  : Liste les vidéos gratuites partagées par la communauté
 * POST : Ajoute une formation YouTube gratuite (ou supprime via action=delete)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';

/**
 * Extrait l'identifiant YouTube (11 caractères) depuis n'importe quelle URL YouTube valide.
 */
function extract_youtube_video_id(string $url): ?string {
    $url = trim($url);
    if ($url === '') {
        return null;
    }

    if (!preg_match('#^https?://#i', $url)) {
        $url = 'https://' . $url;
    }

    $parts = parse_url($url);
    if (!$parts || empty($parts['host'])) {
        return null;
    }

    $host = strtolower(preg_replace('/^www\./i', '', $parts['host']));
    $path = $parts['path'] ?? '';
    $query = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $query);
    }

    $videoId = null;

    if ($host === 'youtu.be') {
        $segments = array_values(array_filter(explode('/', trim($path, '/'))));
        $videoId = $segments[0] ?? null;
    } elseif (in_array($host, ['youtube.com', 'm.youtube.com', 'music.youtube.com', 'youtube-nocookie.com'], true)) {
        if (!empty($query['v']) && is_string($query['v'])) {
            $videoId = $query['v'];
        } elseif (preg_match('#^/(?:embed|shorts|live|v)/([a-zA-Z0-9_-]{11})#', $path, $matches)) {
            $videoId = $matches[1];
        }
    }

    if ($videoId !== null && preg_match('/^[a-zA-Z0-9_-]{11}$/', $videoId)) {
        return $videoId;
    }

    return null;
}

function format_formation_date(string $createdAt): string {
    $ts = strtotime($createdAt);
    if (!$ts) {
        return "Aujourd'hui";
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return "À l'instant";
    }
    if ($diff < 3600) {
        return "Il y a " . floor($diff / 60) . " min";
    }
    if ($diff < 86400) {
        return "Aujourd'hui";
    }
    return date('d/m/Y', $ts);
}

$db = get_db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    if (!is_logged_in()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Authentification requise.']);
        exit;
    }
    require_once __DIR__ . '/../includes/subscriptions.php';
    $currentUser = current_user();
    $sub = $currentUser ? check_user_subscription((int)$currentUser['id']) : ['is_active' => false];
    if (empty($sub['is_active'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Abonnement actif requis.']);
        exit;
    }
    $currentUserId = (int)$currentUser['id'];
    $isAdmin = is_admin_user($currentUser);

    $stmt = $db->query("
        SELECT id, user_id, title, youtube_url, youtube_id, thumbnail_url, category, author_name, created_at
        FROM formations
        ORDER BY id DESC
        LIMIT 200
    ");
    $rows = $stmt->fetchAll();

    $formations = [];
    foreach ($rows as $row) {
        $formations[] = [
            'id' => (int)$row['id'],
            'title' => $row['title'],
            'youtube_url' => $row['youtube_url'],
            'youtube_id' => $row['youtube_id'],
            'thumbnail_url' => $row['thumbnail_url'],
            'category' => $row['category'],
            'author_name' => $row['author_name'],
            'created_at' => $row['created_at'],
            'date_display' => format_formation_date($row['created_at']),
            'can_delete' => ($isAdmin || ($currentUserId > 0 && (int)$row['user_id'] === $currentUserId))
        ];
    }

    echo json_encode([
        'success' => true,
        'formations' => $formations
    ]);
    exit;
}

if ($method === 'POST') {
    if (!is_logged_in()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Vous devez être connecté pour ajouter une ressource vidéo.']);
        exit;
    }

    $currentUser = current_user();
    $inputData = json_decode(file_get_contents('php://input'), true);
    if (!is_array($inputData)) {
        $inputData = $_POST;
    }

    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $inputData['csrf_token'] ?? null;
    if (!verify_csrf_token($token)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Jeton CSRF invalide ou session expirée.']);
        exit;
    }

    $action = $inputData['action'] ?? 'create';

    if ($action === 'delete') {
        $formationId = (int)($inputData['id'] ?? 0);
        if ($formationId <= 0) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Identifiant de ressource vidéo invalide.']);
            exit;
        }

        $stmt = $db->prepare('SELECT id, user_id FROM formations WHERE id = ?');
        $stmt->execute([$formationId]);
        $existing = $stmt->fetch();

        if (!$existing) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Ressource vidéo introuvable.']);
            exit;
        }

        $isAdmin = is_admin_user($currentUser);
        if (!$isAdmin && (int)$existing['user_id'] !== (int)$currentUser['id']) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Vous ne pouvez supprimer que vos propres ressources vidéo.']);
            exit;
        }

        $del = $db->prepare('DELETE FROM formations WHERE id = ?');
        $del->execute([$formationId]);

        echo json_encode(['success' => true, 'deleted_id' => $formationId]);
        exit;
    }

    // Création d'une nouvelle formation gratuite YouTube
    require_once __DIR__ . '/../includes/subscriptions.php';
    $sub = check_user_subscription((int)$currentUser['id']);
    if (!$sub['is_active'] && !is_admin_user($currentUser)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Votre abonnement doit être actif pour partager une ressource vidéo.']);
        exit;
    }

    $title = trim((string)($inputData['title'] ?? ''));
    $rawUrl = trim((string)($inputData['youtube_url'] ?? ''));
    $category = trim((string)($inputData['category'] ?? 'Marketing'));

    $allowedCategories = ['Marketing', 'Vente et Closing', 'Business', 'Productivité', 'Création de contenu', 'Autre'];
    if (!in_array($category, $allowedCategories, true)) {
        $category = 'Autre';
    }

    if (mb_strlen($title) < 3) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Veuillez saisir un titre clair (au moins 3 caractères).']);
        exit;
    }
    if (mb_strlen($title) > 160) {
        $title = mb_substr($title, 0, 160);
    }

    $videoId = extract_youtube_video_id($rawUrl);
    if ($videoId === null) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Veuillez coller un lien YouTube valide (ex. https://www.youtube.com/watch?v=... ou https://youtu.be/...).']);
        exit;
    }

    $canonicalUrl = 'https://www.youtube.com/watch?v=' . $videoId;
    $thumbnailUrl = 'https://img.youtube.com/vi/' . $videoId . '/hqdefault.jpg';
    $authorName = $currentUser['full_name'] ?: 'Membre One Vision';

    $stmt = $db->prepare("
        INSERT INTO formations (user_id, title, youtube_url, youtube_id, thumbnail_url, category, author_name)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        (int)$currentUser['id'],
        $title,
        $canonicalUrl,
        $videoId,
        $thumbnailUrl,
        $category,
        $authorName
    ]);

    $newId = (int)$db->lastInsertId();

    echo json_encode([
        'success' => true,
        'formation' => [
            'id' => $newId,
            'title' => $title,
            'youtube_url' => $canonicalUrl,
            'youtube_id' => $videoId,
            'thumbnail_url' => $thumbnailUrl,
            'category' => $category,
            'author_name' => $authorName,
            'created_at' => date('Y-m-d H:i:s'),
            'date_display' => "À l'instant",
            'can_delete' => true
        ]
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Méthode non autorisée.']);
