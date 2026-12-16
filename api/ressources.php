<?php
/**
 * ONE VISION COMMUNITY — API MODÈLES et OUTILS PARTAGÉS PAR LES MEMBRES
 * GET  : Liste les outils publics + les outils privés de l'utilisateur connecté
 * POST : create (multipart), update (multipart), toggle_visibility (JSON), delete (JSON)
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/permissions.php';

// Tailles maximales strictes (configurables)
const MAX_RESOURCE_FILE_BYTES  = 5 * 1024 * 1024; // 5 Mo max pour le PDF / modèle
const MAX_RESOURCE_IMAGE_BYTES = 2 * 1024 * 1024; // 2 Mo max pour l'image représentative

function format_file_size_fr(int $bytes): string {
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, ',', ' ') . ' Mo';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024) . ' Ko';
    }
    return $bytes . ' o';
}

function ensure_upload_dir(string $dir): void {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $htaccess = $dir . '/.htaccess';
    if (!file_exists($htaccess)) {
        file_put_contents($htaccess, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar)$\">\n  Require all denied\n</FilesMatch>\n");
    }
}

function remove_uploaded_file_if_exists(string $relPath): void {
    if (!empty($relPath) && strpos($relPath, './uploads/ressources/') === 0) {
        $rootDir = realpath(__DIR__ . '/..');
        $full = $rootDir . DIRECTORY_SEPARATOR . ltrim(str_replace('./', '', $relPath), '/');
        if (is_file($full)) {
            @unlink($full);
        }
    }
}

function serialize_resource_row(array $row, int $currentUserId, bool $isAdmin): array {
    $isOwner = ($currentUserId > 0 && (int)$row['user_id'] === $currentUserId);
    return [
        'id' => (int)$row['id'],
        'title' => $row['title'],
        'description' => $row['description'],
        'file_url' => $row['file_path'],
        'file_name' => $row['file_name'],
        'file_ext' => strtoupper($row['file_ext']),
        'file_size' => (int)$row['file_size'],
        'file_size_label' => format_file_size_fr((int)$row['file_size']),
        'image_url' => $row['image_path'],
        'is_public' => ((int)($row['is_public'] ?? 1)) === 1,
        'author_name' => $row['author_name'],
        'created_at' => $row['created_at'],
        'can_manage' => ($isAdmin || $isOwner),
        'can_delete' => ($isAdmin || $isOwner)
    ];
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

    if ($isAdmin) {
        $stmt = $db->query("
            SELECT id, user_id, title, description, file_path, file_name, file_ext, file_size, image_path, is_public, author_name, created_at
            FROM community_resources
            ORDER BY id DESC
            LIMIT 200
        ");
        $rows = $stmt->fetchAll();
    } else {
        $stmt = $db->prepare("
            SELECT id, user_id, title, description, file_path, file_name, file_ext, file_size, image_path, is_public, author_name, created_at
            FROM community_resources
            WHERE is_public = 1 OR user_id = ?
            ORDER BY id DESC
            LIMIT 200
        ");
        $stmt->execute([$currentUserId]);
        $rows = $stmt->fetchAll();
    }

    $resources = [];
    foreach ($rows as $row) {
        $resources[] = serialize_resource_row($row, $currentUserId, $isAdmin);
    }

    echo json_encode([
        'success' => true,
        'max_file_bytes' => MAX_RESOURCE_FILE_BYTES,
        'resources' => $resources
    ]);
    exit;
}

if ($method === 'POST') {
    if (!is_logged_in()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Vous devez être connecté pour gérer vos outils.']);
        exit;
    }

    $currentUser = current_user();
    $currentUserId = (int)$currentUser['id'];
    $isAdmin = is_admin_user($currentUser);
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $isJson = stripos($contentType, 'application/json') !== false;
    $inputData = $isJson ? (json_decode(file_get_contents('php://input'), true) ?: []) : $_POST;

    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $inputData['csrf_token'] ?? null;
    if (!verify_csrf_token($token)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Jeton CSRF invalide ou session expirée.']);
        exit;
    }

    $action = $inputData['action'] ?? 'create';

    // 1. SUPPRESSION
    if ($action === 'delete') {
        $resourceId = (int)($inputData['id'] ?? 0);
        if ($resourceId <= 0) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Identifiant invalide.']);
            exit;
        }

        $stmt = $db->prepare('SELECT id, user_id, file_path, image_path FROM community_resources WHERE id = ?');
        $stmt->execute([$resourceId]);
        $existing = $stmt->fetch();

        if (!$existing) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Outil introuvable.']);
            exit;
        }

        if (!$isAdmin && (int)$existing['user_id'] !== $currentUserId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Vous ne pouvez supprimer que vos propres outils.']);
            exit;
        }

        remove_uploaded_file_if_exists((string)$existing['file_path']);
        remove_uploaded_file_if_exists((string)$existing['image_path']);

        $del = $db->prepare('DELETE FROM community_resources WHERE id = ?');
        $del->execute([$resourceId]);

        echo json_encode(['success' => true, 'deleted_id' => $resourceId]);
        exit;
    }

    // 2. BASCULE PUBLIC / PRIVÉ
    if ($action === 'toggle_visibility') {
        $resourceId = (int)($inputData['id'] ?? 0);
        if ($resourceId <= 0) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Identifiant invalide.']);
            exit;
        }

        $stmt = $db->prepare('SELECT * FROM community_resources WHERE id = ?');
        $stmt->execute([$resourceId]);
        $existing = $stmt->fetch();

        if (!$existing) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Outil introuvable.']);
            exit;
        }

        if (!$isAdmin && (int)$existing['user_id'] !== $currentUserId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Vous ne pouvez modifier que vos propres outils.']);
            exit;
        }

        $newIsPublic = isset($inputData['is_public'])
            ? ((int)(bool)$inputData['is_public'])
            : (((int)$existing['is_public'] === 1) ? 0 : 1);

        $upd = $db->prepare('UPDATE community_resources SET is_public = ? WHERE id = ?');
        $upd->execute([$newIsPublic, $resourceId]);

        $existing['is_public'] = $newIsPublic;
        echo json_encode([
            'success' => true,
            'resource' => serialize_resource_row($existing, $currentUserId, $isAdmin)
        ]);
        exit;
    }

    // 3. MODIFICATION D'UN OUTIL EXISTANT
    if ($action === 'update') {
        $resourceId = (int)($_POST['id'] ?? 0);
        if ($resourceId <= 0) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => 'Identifiant invalide.']);
            exit;
        }

        $stmt = $db->prepare('SELECT * FROM community_resources WHERE id = ?');
        $stmt->execute([$resourceId]);
        $existing = $stmt->fetch();

        if (!$existing) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Outil introuvable.']);
            exit;
        }

        if (!$isAdmin && (int)$existing['user_id'] !== $currentUserId) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Vous ne pouvez modifier que vos propres outils.']);
            exit;
        }

        $title = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $isPublic = (($_POST['is_public'] ?? '1') === '0' || ($_POST['is_public'] ?? '1') === 'false') ? 0 : 1;

        if (mb_strlen($title) < 2) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => "Veuillez indiquer le nom de l'outil."]);
            exit;
        }
        if (mb_strlen($description) < 5) {
            http_response_code(422);
            echo json_encode(['success' => false, 'error' => "Veuillez ajouter une courte description."]);
            exit;
        }

        $title = mb_substr($title, 0, 120);
        $description = mb_substr($description, 0, 320);

        $filePath = $existing['file_path'];
        $fileName = $existing['file_name'];
        $fileExt = $existing['file_ext'];
        $fileSize = (int)$existing['file_size'];
        $imagePath = $existing['image_path'];

        $uploadDir = __DIR__ . '/../uploads/ressources';
        $uniquePrefix = date('Ymd_His') . '_' . bin2hex(random_bytes(4));

        // Fichier remplacé (optionnel en édition)
        if (!empty($_FILES['resource_file']) && $_FILES['resource_file']['error'] === UPLOAD_ERR_OK) {
            $uploadedFile = $_FILES['resource_file'];
            $newSize = (int)$uploadedFile['size'];
            if ($newSize <= 0 || $newSize > MAX_RESOURCE_FILE_BYTES) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Le fichier dépasse la taille maximale autorisée (5 Mo).']);
                exit;
            }
            $origName = basename((string)$uploadedFile['name']);
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
            $allowedFileExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'ppt', 'pptx', 'zip', 'txt'];
            if (!in_array($ext, $allowedFileExts, true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => 'Format non accepté.']);
                exit;
            }
            ensure_upload_dir($uploadDir);
            $storedFileName = $uniquePrefix . '_doc.' . $ext;
            if (!move_uploaded_file($uploadedFile['tmp_name'], $uploadDir . '/' . $storedFileName)) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => "Erreur lors de l'enregistrement du fichier."]);
                exit;
            }
            remove_uploaded_file_if_exists((string)$filePath);
            $filePath = './uploads/ressources/' . $storedFileName;
            $fileName = $origName;
            $fileExt = $ext;
            $fileSize = $newSize;
        }

        // Image remplacée (optionnelle en édition)
        if (!empty($_FILES['resource_image']) && $_FILES['resource_image']['error'] === UPLOAD_ERR_OK) {
            $imgFile = $_FILES['resource_image'];
            $imgSize = (int)$imgFile['size'];
            if ($imgSize <= 0 || $imgSize > MAX_RESOURCE_IMAGE_BYTES) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => "L'image représentative dépasse 2 Mo."]);
                exit;
            }
            $imgExt = strtolower(pathinfo((string)$imgFile['name'], PATHINFO_EXTENSION));
            $allowedImgExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
            if (!in_array($imgExt, $allowedImgExts, true)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => "Format d'image invalide (JPG, PNG, WEBP ou GIF uniquement)."]);
                exit;
            }
            ensure_upload_dir($uploadDir);
            $storedImgName = $uniquePrefix . '_cover.' . $imgExt;
            if (move_uploaded_file($imgFile['tmp_name'], $uploadDir . '/' . $storedImgName)) {
                remove_uploaded_file_if_exists((string)$imagePath);
                $imagePath = './uploads/ressources/' . $storedImgName;
            }
        }

        $upd = $db->prepare("
            UPDATE community_resources
            SET title = ?, description = ?, file_path = ?, file_name = ?, file_ext = ?, file_size = ?, image_path = ?, is_public = ?
            WHERE id = ?
        ");
        $upd->execute([$title, $description, $filePath, $fileName, $fileExt, $fileSize, $imagePath, $isPublic, $resourceId]);

        $updatedRow = [
            'id' => $resourceId,
            'user_id' => $existing['user_id'],
            'title' => $title,
            'description' => $description,
            'file_path' => $filePath,
            'file_name' => $fileName,
            'file_ext' => $fileExt,
            'file_size' => $fileSize,
            'image_path' => $imagePath,
            'is_public' => $isPublic,
            'author_name' => $existing['author_name'],
            'created_at' => $existing['created_at']
        ];

        echo json_encode([
            'success' => true,
            'resource' => serialize_resource_row($updatedRow, $currentUserId, $isAdmin)
        ]);
        exit;
    }

    // 4. CRÉATION D'UN NOUVEL OUTIL (FICHIER + IMAGE OBLIGATOIRES, TAILLES STRICTES)
    require_once __DIR__ . '/../includes/subscriptions.php';
    $sub = check_user_subscription($currentUserId);
    if (!$sub['is_active'] && !$isAdmin) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Votre abonnement doit être actif pour partager un outil.']);
        exit;
    }

    $title = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $isPublic = (($_POST['is_public'] ?? '1') === '0' || ($_POST['is_public'] ?? '1') === 'false') ? 0 : 1;

    if (mb_strlen($title) < 2) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => "Veuillez indiquer le nom de l'outil."]);
        exit;
    }
    if (mb_strlen($description) < 5) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => "Veuillez ajouter une courte description de l'outil."]);
        exit;
    }
    $title = mb_substr($title, 0, 120);
    $description = mb_substr($description, 0, 320);

    if (empty($_FILES['resource_image']) || $_FILES['resource_image']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => "L'image représentative est obligatoire (JPG, PNG, WEBP — max 2 Mo)."]);
        exit;
    }
    if (empty($_FILES['resource_file']) || $_FILES['resource_file']['error'] !== UPLOAD_ERR_OK) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Le téléversement du fichier PDF ou modèle est obligatoire (max 5 Mo).']);
        exit;
    }

    $imgFile = $_FILES['resource_image'];
    $imgSize = (int)$imgFile['size'];
    if ($imgSize <= 0 || $imgSize > MAX_RESOURCE_IMAGE_BYTES) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => "L'image représentative dépasse la taille maximale autorisée (2 Mo)."]);
        exit;
    }
    $imgExt = strtolower(pathinfo((string)$imgFile['name'], PATHINFO_EXTENSION));
    $allowedImgExts = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    if (!in_array($imgExt, $allowedImgExts, true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => "Format d'image invalide (JPG, PNG, WEBP ou GIF uniquement)."]);
        exit;
    }

    $uploadedFile = $_FILES['resource_file'];
    $fileSize = (int)$uploadedFile['size'];
    if ($fileSize <= 0 || $fileSize > MAX_RESOURCE_FILE_BYTES) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Le fichier dépasse la taille maximale autorisée (5 Mo).']);
        exit;
    }
    $origName = basename((string)$uploadedFile['name']);
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowedFileExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'ppt', 'pptx', 'zip', 'txt'];
    if (!in_array($ext, $allowedFileExts, true)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'error' => 'Format non accepté. Formats autorisés : PDF, DOCX, XLSX, CSV, PPTX, ZIP, TXT.']);
        exit;
    }

    $uploadDir = __DIR__ . '/../uploads/ressources';
    ensure_upload_dir($uploadDir);

    $uniquePrefix = date('Ymd_His') . '_' . bin2hex(random_bytes(4));
    $storedFileName = $uniquePrefix . '_doc.' . $ext;
    $storedImgName = $uniquePrefix . '_cover.' . $imgExt;

    if (!move_uploaded_file($uploadedFile['tmp_name'], $uploadDir . '/' . $storedFileName)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => "Erreur lors de l'enregistrement du fichier."]);
        exit;
    }
    if (!move_uploaded_file($imgFile['tmp_name'], $uploadDir . '/' . $storedImgName)) {
        @unlink($uploadDir . '/' . $storedFileName);
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => "Erreur lors de l'enregistrement de l'image."]);
        exit;
    }

    $storedFileRel = './uploads/ressources/' . $storedFileName;
    $storedImageRel = './uploads/ressources/' . $storedImgName;
    $authorName = $currentUser['full_name'] ?: 'Membre One Vision';

    $stmt = $db->prepare("
        INSERT INTO community_resources (user_id, title, description, file_path, file_name, file_ext, file_size, image_path, is_public, author_name)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $currentUserId,
        $title,
        $description,
        $storedFileRel,
        $origName,
        $ext,
        $fileSize,
        $storedImageRel,
        $isPublic,
        $authorName
    ]);

    $newId = (int)$db->lastInsertId();
    $newRow = [
        'id' => $newId,
        'user_id' => $currentUserId,
        'title' => $title,
        'description' => $description,
        'file_path' => $storedFileRel,
        'file_name' => $origName,
        'file_ext' => $ext,
        'file_size' => $fileSize,
        'image_path' => $storedImageRel,
        'is_public' => $isPublic,
        'author_name' => $authorName,
        'created_at' => date('Y-m-d H:i:s')
    ];

    echo json_encode([
        'success' => true,
        'resource' => serialize_resource_row($newRow, $currentUserId, $isAdmin)
    ]);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'error' => 'Méthode non autorisée.']);
