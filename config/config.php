<?php
/**
 * Astha Grocery - Core Application Configuration
 */

declare(strict_types=1);

if (defined('ASTHA_CONFIG_LOADED')) {
    return;
}
define('ASTHA_CONFIG_LOADED', true);

// Optional machine-local overrides (ignored by Git)
$localConfigFile = __DIR__ . '/config.local.php';
$local = is_file($localConfigFile) ? (require $localConfigFile) : [];
if (!is_array($local)) {
    $local = [];
}

define('APP_NAME', $local['app_name'] ?? 'Astha Grocery');
define('APP_TAGLINE', 'Fresh Groceries Delivered to Your Doorstep');
define('APP_DEBUG', (bool)($local['app_debug'] ?? true));

// Database defaults (XAMPP MySQL)
define('DB_HOST', (string)($local['db_host'] ?? '127.0.0.1'));
define('DB_PORT', (int)($local['db_port'] ?? 3306));
define('DB_NAME', (string)($local['db_name'] ?? 'astha_grocery'));
define('DB_USER', (string)($local['db_user'] ?? 'root'));
define('DB_PASS', (string)($local['db_pass'] ?? ''));

// Store commerce defaults (BDT / Cash on Delivery)
define('ASTHA_CURRENCY_SYMBOL', '৳');
define('DELIVERY_FEE', 60.00);
define('FREE_DELIVERY_THRESHOLD', 1000.00);
define('LOW_STOCK_THRESHOLD', 5);
define('PRODUCTS_PER_PAGE', 12);

// Auth, Session, Cookie & JWT Security Defaults
define('SESSION_IDLE_TIMEOUT', (int)($local['session_idle_timeout'] ?? 1800));  // 30 min idle
define('SESSION_MAX_LIFETIME', (int)($local['session_max_lifetime'] ?? 43200)); // 12 hr max
define('LOGIN_MAX_ATTEMPTS', (int)($local['login_max_attempts'] ?? 5));
define('LOGIN_LOCKOUT_SECONDS', (int)($local['login_lockout_seconds'] ?? 300)); // 5 min lockout
define('JWT_TTL', (int)($local['jwt_ttl'] ?? 3600));                            // 1 hr token
define('JWT_ISSUER', (string)($local['jwt_issuer'] ?? 'astha-grocery'));
$configuredJwtSecret = (string)($local['jwt_secret'] ?? (getenv('ASTHA_JWT_SECRET') ?: ''));
if ($configuredJwtSecret === '') {
    if (!APP_DEBUG) {
        error_log('CRITICAL: jwt_secret is not configured in config/config.local.php or ASTHA_JWT_SECRET.');
        http_response_code(500);
        exit('Server configuration error.');
    }
    // Dev-only fallback tied to install path (set jwt_secret in config.local.php for production!)
    $configuredJwtSecret = hash('sha256', 'astha-dev-only:' . __DIR__ . ':' . DB_NAME);
}
define('JWT_SECRET', $configuredJwtSecret);

// Paths
define('APP_ROOT', dirname(__DIR__));
define('UPLOAD_PRODUCTS_DIR', APP_ROOT . '/assets/images/products');
define('MAX_UPLOAD_BYTES', 2 * 1024 * 1024); // 2 MB

// Error reporting
if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
}

// Timezone (Bangladesh Standard Time)
date_default_timezone_set('Asia/Dhaka');

// Auto-detect base URL so app works in XAMPP subfolders or `php -S`
$projectDir = str_replace('\\', '/', realpath(APP_ROOT) ?: APP_ROOT);
$docRoot = isset($_SERVER['DOCUMENT_ROOT']) ? str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']) ?: $_SERVER['DOCUMENT_ROOT']) : '';
$detectedBase = '';

if ($docRoot !== '' && strpos($projectDir, $docRoot) === 0) {
    $detectedBase = rtrim(substr($projectDir, strlen($docRoot)), '/');
} elseif (isset($_SERVER['SCRIPT_NAME'])) {
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $scriptDir = preg_replace('#/(admin|api)$#', '', $scriptDir) ?? $scriptDir;
    $detectedBase = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
}
define('BASE_URL', (string)($local['base_url'] ?? $detectedBase));

// Secure session bootstrap
if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL !== '' ? BASE_URL . '/' : '/',
        'httponly' => true,
        'secure'   => $isHttps,
        'samesite' => 'Lax',
    ]);
    session_start();
}
