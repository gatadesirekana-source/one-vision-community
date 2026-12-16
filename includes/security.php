<?php
/**
 * ONE VISION COMMUNITY — MODULE DE SÉCURITÉ CENTRALISÉ
 *
 * - En-têtes HTTP de sécurité (CSP, HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy)
 * - Rate limiting universel persistant (SQLite) sur toutes les routes sensibles
 * - Protection anti-bots serveur (CAPTCHA arithmétique + champ honeypot)
 * - Journalisation des connexions suspectes et alertes de sécurité (table security_logs)
 * - Expiration des sessions (absolue + inactivité)
 * - Contrôle d'erreur sécurisé en production (aucune fuite de stack trace)
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

/**
 * Configure le comportement d'erreurs PHP selon l'environnement.
 */
function configure_production_error_handling(): void {
    $isDev = defined('APP_ENV') && in_array(strtolower((string)APP_ENV), ['dev', 'development', 'local', 'testing'], true);
    ini_set('log_errors', '1');
    ini_set('error_log', BASE_DIR . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'php_errors.log');

    if ($isDev) {
        ini_set('display_errors', '0'); // Ne jamais fuiter en HTML/JSON même en local
    } else {
        ini_set('display_errors', '0');
        ini_set('display_startup_errors', '0');
        error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
    }
}

/**
 * Envoie les en-têtes de sécurité HTTP sur chaque réponse.
 */
function send_security_headers(): void {
    if (headers_sent() || PHP_SAPI === 'cli') {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(self)');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com data:; img-src 'self' data: https: blob:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self' https://pay.saspay.me https://sandbox-pay.saspay.me https://api.saspay.me https://sandbox-api.saspay.me;");

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int)($_SERVER['SERVER_PORT'] ?? 80) === 443);

    if ($isHttps) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    }
}

/**
 * Assure la présence des tables de sécurité (rate_limits, security_logs, password_resets, email_verifications).
 */
function ensure_security_tables(): void {
    static $ready = false;
    if ($ready) {
        return;
    }
    $ready = true;

    try {
        $db = get_db();
        $db->exec("
            CREATE TABLE IF NOT EXISTS rate_limits (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                bucket TEXT NOT NULL,
                ip TEXT NOT NULL,
                hit_at INTEGER NOT NULL
            )
        ");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_rate_limits_bucket_ip ON rate_limits(bucket, ip, hit_at)");

        $db->exec("
            CREATE TABLE IF NOT EXISTS security_logs (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                event_type TEXT NOT NULL,
                severity TEXT DEFAULT 'warning',
                email TEXT,
                user_id INTEGER,
                ip_address TEXT,
                user_agent TEXT,
                details TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $db->exec("CREATE INDEX IF NOT EXISTS idx_security_logs_created ON security_logs(created_at)");

        $db->exec("
            CREATE TABLE IF NOT EXISTS password_resets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                token_hash TEXT NOT NULL UNIQUE,
                expires_at DATETIME NOT NULL,
                used_at DATETIME,
                ip_address TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $db->exec("
            CREATE TABLE IF NOT EXISTS email_verifications (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL,
                token_hash TEXT NOT NULL UNIQUE,
                expires_at DATETIME NOT NULL,
                used_at DATETIME,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        // Colonne email_verified_at sur users si absente
        $cols = $db->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!in_array('email_verified_at', $cols, true)) {
            $db->exec("ALTER TABLE users ADD COLUMN email_verified_at DATETIME");
            // Marquer les comptes existants comme vérifiés pour ne pas bloquer les comptes déjà actifs
            $db->exec("UPDATE users SET email_verified_at = COALESCE(created_at, datetime('now')) WHERE email_verified_at IS NULL");
        }
    } catch (Exception $e) {
        // Ne jamais planter l'application
    }
}

/**
 * Enregistre un événement de sécurité (connexion suspecte, brute force, accès refusé, etc.).
 */
function log_security_event(string $eventType, string $severity = 'warning', ?string $email = null, ?int $userId = null, string $details = ''): void {
    try {
        ensure_security_tables();
        $db = get_db();
        $ip = function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 220);
        // Ne jamais stocker de mot de passe ou de token dans details
        $cleanDetails = mb_substr($details, 0, 500);
        $db->prepare("
            INSERT INTO security_logs (event_type, severity, email, user_id, ip_address, user_agent, details, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, datetime('now'))
        ")->execute([$eventType, $severity, $email, $userId, $ip, $ua, $cleanDetails]);
    } catch (Exception $e) {}
}

/**
 * Vérifie et incrémente le rate limit pour une route sensible donnée.
 * Retourne true si autorisé, false si le quota est dépassé.
 */
function check_route_rate_limit(string $bucket, int $maxHits = 20, int $windowSeconds = 60, bool $recordHit = true): bool {
    if (defined('APP_ENV') && APP_ENV === 'testing') {
        return true;
    }
    try {
        ensure_security_tables();
        $db = get_db();
        $ip = function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $now = time();
        $cutoff = $now - $windowSeconds;

        $db->prepare("DELETE FROM rate_limits WHERE hit_at < ?")->execute([$cutoff]);

        $st = $db->prepare("SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND ip = ? AND hit_at >= ?");
        $st->execute([$bucket, $ip, $cutoff]);
        $count = (int)$st->fetchColumn();

        if ($count >= $maxHits) {
            log_security_event('rate_limit_exceeded', 'high', null, null, "Route: {$bucket} ({$count}/{$maxHits} en {$windowSeconds}s)");
            return false;
        }

        if ($recordHit) {
            $db->prepare("INSERT INTO rate_limits (bucket, ip, hit_at) VALUES (?, ?, ?)")->execute([$bucket, $ip, $now]);
        }
        return true;
    } catch (Exception $e) {
        return true;
    }
}

/**
 * Génère une question anti-bot arithmétique stockée en session.
 */
function generate_antibot_challenge(string $formKey = 'default'): string {
    $a = random_int(2, 9);
    $b = random_int(1, 9);
    $_SESSION['antibot_' . $formKey] = [
        'answer'     => (string)($a + $b),
        'created_at' => time()
    ];
    return "Combien font {$a} + {$b} ?";
}

/**
 * Vérifie la réponse anti-bot et le champ honeypot invisible.
 */
function verify_antibot_challenge(string $formKey, ?string $submittedAnswer, ?string $honeypotValue = ''): array {
    // Honeypot rempli = bot automatisé
    if (trim((string)$honeypotValue) !== '') {
        log_security_event('bot_honeypot_triggered', 'warning', null, null, "Formulaire: {$formKey}");
        return ['valid' => false, 'error' => "Vérification anti-bot échouée. Veuillez réessayer."];
    }

    $stored = $_SESSION['antibot_' . $formKey] ?? null;
    unset($_SESSION['antibot_' . $formKey]);

    if (!is_array($stored) || empty($stored['answer'])) {
        return ['valid' => false, 'error' => "Le contrôle anti-bot a expiré. Veuillez réessayer."];
    }
    if ((time() - (int)($stored['created_at'] ?? 0)) > 900) {
        return ['valid' => false, 'error' => "Le contrôle anti-bot a expiré. Veuillez actualiser et réessayer."];
    }
    if (!hash_equals((string)$stored['answer'], trim((string)$submittedAnswer))) {
        log_security_event('antibot_failed', 'low', null, null, "Formulaire: {$formKey}");
        return ['valid' => false, 'error' => "Réponse anti-bot incorrecte. Veuillez réessayer."];
    }
    return ['valid' => true, 'error' => ''];
}

/**
 * Crée un jeton de réinitialisation de mot de passe à usage unique (valable 30 min).
 * Stocke uniquement le hash SHA-256 en base (jamais le jeton brut).
 */
function create_password_reset_token(int $userId): string {
    ensure_security_tables();
    $db = get_db();
    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $expiresAt = gmdate('Y-m-d H:i:s', time() + 1800); // 30 minutes
    $ip = function_exists('get_client_ip') ? get_client_ip() : ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');

    // Invalider les anciens tokens non utilisés de ce compte
    $db->prepare("DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL")->execute([$userId]);
    $db->prepare("
        INSERT INTO password_resets (user_id, token_hash, expires_at, ip_address, created_at)
        VALUES (?, ?, ?, ?, datetime('now'))
    ")->execute([$userId, $tokenHash, $expiresAt, $ip]);

    return $rawToken;
}

/**
 * Crée un jeton de vérification d'email à usage unique (valable 24 heures).
 */
function create_email_verification_token(int $userId): string {
    ensure_security_tables();
    $db = get_db();
    $rawToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);
    $expiresAt = gmdate('Y-m-d H:i:s', time() + 86400); // 24 heures

    $db->prepare("DELETE FROM email_verifications WHERE user_id = ? AND used_at IS NULL")->execute([$userId]);
    $db->prepare("
        INSERT INTO email_verifications (user_id, token_hash, expires_at, created_at)
        VALUES (?, ?, ?, datetime('now'))
    ")->execute([$userId, $tokenHash, $expiresAt]);

    return $rawToken;
}

/**
 * Applique l'expiration de session (8h absolue, 2h inactivité pour membres).
 */
function enforce_session_lifetime(): void {
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['user_id'])) {
        return;
    }
    $now = time();
    $created = (int)($_SESSION['session_created_at'] ?? $now);
    $lastAct = (int)($_SESSION['last_activity_ts'] ?? $now);

    if (($now - $created) > 28800 || ($now - $lastAct) > 7200) {
        $_SESSION = [];
        return;
    }
    $_SESSION['last_activity_ts'] = $now;
}

// Exécution automatique à l'inclusion
configure_production_error_handling();
send_security_headers();
enforce_session_lifetime();
