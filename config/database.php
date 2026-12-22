<?php
/**
 * Astha Grocery - Singleton PDO Database Connection
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $ex) {
        if (APP_DEBUG) {
            http_response_code(500);
            exit(
                '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>Database Setup Required</title></head>'
                . '<body style="font-family:system-ui,sans-serif;max-width:680px;margin:3rem auto;padding:1.5rem;border:1px solid #e5e7eb;border-radius:10px;">'
                . '<h1 style="margin-top:0;color:#b91c1c;">Database Connection Failed</h1>'
                . '<p>Could not connect to MySQL database <code>' . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . '</code>.</p>'
                . '<p><strong>Quick fix:</strong> Start Apache &amp; MySQL in XAMPP, import <code>database/schema.sql</code> and <code>database/seed.sql</code> in phpMyAdmin, or check <code>config/config.local.php</code>.</p>'
                . '<pre style="background:#f9fafb;padding:.75rem;border-radius:6px;overflow:auto;">'
                . htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8')
                . '</pre></body></html>'
            );
        }
        http_response_code(500);
        exit('Service temporarily unavailable. Please try again later.');
    }

    return $pdo;
}
