<?php
/**
 * Astha Grocery - Runtime & Backend Health Check Endpoint
 * GET /api/health.php
 */

declare(strict_types=1);

define('ASTHA_API_MODE', true);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/helpers.php';

$requiredExts = ['pdo', 'pdo_mysql', 'mbstring', 'fileinfo', 'gd', 'openssl'];
$extensions = [];
$allExtsOk = true;
foreach ($requiredExts as $ext) {
    $loaded = extension_loaded($ext);
    $extensions[$ext] = $loaded;
    if (!$loaded) {
        $allExtsOk = false;
    }
}

$uploadsWritable = is_dir(UPLOAD_PRODUCTS_DIR)
    ? is_writable(UPLOAD_PRODUCTS_DIR)
    : is_writable(dirname(UPLOAD_PRODUCTS_DIR));

$localConfigPresent = is_file(APP_ROOT . '/config/config.local.php');
$customJwtSecret = $localConfigPresent || (getenv('ASTHA_JWT_SECRET') !== false && getenv('ASTHA_JWT_SECRET') !== '');

$dbInfo = [
    'connected' => false,
    'host'      => DB_HOST,
    'port'      => DB_PORT,
    'database'  => DB_NAME,
    'tables'    => null,
    'error'     => null,
];

try {
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT            => 3,
    ]);
    $dbInfo['connected'] = true;

    $counts = [];
    foreach (['categories', 'products', 'users', 'orders'] as $tbl) {
        try {
            $counts[$tbl] = (int)$pdo->query("SELECT COUNT(*) FROM `{$tbl}`")->fetchColumn();
        } catch (PDOException $e) {
            $counts[$tbl] = null;
        }
    }
    $dbInfo['tables'] = $counts;
} catch (Throwable $ex) {
    $dbInfo['connected'] = false;
    $dbInfo['error'] = APP_DEBUG
        ? $ex->getMessage()
        : 'Unable to connect to MySQL. Check config/config.local.php credentials and MySQL service.';
}

$ok = $allExtsOk && $dbInfo['connected'];
$remoteAddr = (string)($_SERVER['REMOTE_ADDR'] ?? '');
$isLocal = in_array($remoteAddr, ['127.0.0.1', '::1'], true);
$showDetails = APP_DEBUG || $isLocal;

if ($showDetails) {
    json_response([
        'ok'                  => $ok,
        'app'                 => APP_NAME,
        'php_version'         => PHP_VERSION,
        'extensions'          => $extensions,
        'uploads_writable'    => $uploadsWritable,
        'local_config_exists' => $localConfigPresent,
        'jwt_secret_custom'   => $customJwtSecret,
        'db'                  => $dbInfo,
        'timestamp'           => gmdate('c'),
    ], $ok ? 200 : 503);
}

json_response([
    'ok'        => $ok,
    'status'    => $ok ? 'healthy' : 'unavailable',
    'timestamp' => gmdate('c'),
], $ok ? 200 : 503);
