<?php
/**
 * ONE VISION COMMUNITY — CONFIGURATION GLOBALE
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

define('BASE_DIR', dirname(__DIR__));
define('DB_FILE', BASE_DIR . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'database.sqlite');

/**
 * Chargeur autonome de fichier .env (sans dépendance externe)
 */
function load_env(string $path): void {
    if (!file_exists($path) || !is_readable($path)) {
        return;
    }
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || strpos($line, '#') === 0) {
            continue;
        }
        if (strpos($line, '=') !== false) {
            list($key, $val) = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val);
            if (strlen($val) >= 2 && (($val[0] === '"' && substr($val, -1) === '"') || ($val[0] === "'" && substr($val, -1) === "'"))) {
                $val = substr($val, 1, -1);
            }
            if (!array_key_exists($key, $_SERVER) && !array_key_exists($key, $_ENV) && getenv($key) === false) {
                putenv("{$key}={$val}");

                $_ENV[$key] = $val;
                $_SERVER[$key] = $val;
            }
        }
    }
}

// 1. Chargement prioritaire du fichier .env
load_env(BASE_DIR . DIRECTORY_SEPARATOR . '.env');

// 2. Chargement de config.local.php si présent (fallback de compatibilité)
if (file_exists(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}

define('APP_NAME', 'One Vision Community');
define('APP_TAGLINE', "Une communauté d'entrepreneurs qui avancent, pas qui attendent");
define('APP_PRICE_MONTHLY_CENTS', 900);
define('APP_PRICE_MONTHLY', 9);
define('APP_ENV', getenv('APP_ENV') ?: 'production');

// Configuration SasPay (strictement via variables d'environnement serveur — aucune clé codée en dur)
define('SASPAY_ENABLED', true);
define('PAIEMENT_MODE', strtolower(trim(getenv('PAIEMENT_MODE') ?: 'saspay')));
define('SASPAY_API_KEY', trim(getenv('SASPAY_API_KEY') ?: ''));
define('SASPAY_WEBHOOK_SECRET', trim(getenv('SASPAY_WEBHOOK_SECRET') ?: ''));
define(
    'SASPAY_ENV',
    strtolower(trim(
        getenv('SASPAY_ENV')
        ?: (strpos(SASPAY_API_KEY, 'sk_live_') === 0 ? 'live' : 'sandbox')
    ))
);
define(
    'SASPAY_BASE_URL',
    rtrim(
        trim(getenv('SASPAY_BASE_URL') ?: (
            SASPAY_ENV === 'sandbox'
                ? 'https://sandbox-api.saspay.me/api/v1'
                : 'https://api.saspay.me/api/v1'
        )),
        '/'
    )
);
define('ADMIN_IDLE_TIMEOUT_SECONDS', max(300, (int)(getenv('ADMIN_IDLE_TIMEOUT_SECONDS') ?: 1800)));
define('PROPRIETAIRE_EMAIL', trim(strtolower((string)(getenv('PROPRIETAIRE_EMAIL') ?: ''))));


// 3. Détection et configuration de l'URL publique de base (APP_URL)
$currentHost = $_SERVER['HTTP_HOST'] ?? '';
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) ? 'https' : 'http';

if (!empty($currentHost) && (strpos($currentHost, 'localhost') !== false || strpos($currentHost, '127.0.0.1') !== false || strpos($currentHost, ':') !== false)) {
    define('APP_URL', $protocol . '://' . $currentHost);
} else {
    $envAppUrl = getenv('APP_URL') ?: getenv('PUBLIC_APP_URL');
    if (!empty($envAppUrl)) {
        define('APP_URL', rtrim($envAppUrl, '/'));
    } else {
        $host = !empty($currentHost) ? $currentHost : 'localhost:8080';
        define('APP_URL', $protocol . '://' . $host);
    }
}

// Fuseau horaire
date_default_timezone_set('Europe/Paris');

// Durcissement global : erreurs production + en-têtes de sécurité HTTP + expiration session
if (file_exists(__DIR__ . '/security.php')) {
    require_once __DIR__ . '/security.php';
}
