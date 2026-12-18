<?php
/**
 * PDO database connection (singleton).
 */

declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ]);
    } catch (PDOException $e) {
        error_log('[NOVA TILES] Database connection failed: ' . $e->getMessage());
        http_response_code(500);
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!doctype html><html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>NOVA TILES — Temporarily unavailable</title>'
            . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#222222;'
            . 'color:#FAF3E1;font-family:Inter,Arial,sans-serif;padding:24px;}'
            . '.box{max-width:520px;text-align:center}.k{color:#FF6E1F;letter-spacing:.3em;'
            . 'font-size:11px;text-transform:uppercase}h1{font-family:Georgia,serif;font-weight:500;'
            . 'font-size:34px;line-height:1.2;margin:18px 0 12px}p{color:#F5E6C5;font-size:14px;'
            . 'line-height:1.7}pre{text-align:left;background:#222222;padding:16px;border:1px solid #222222;'
            . 'font-size:12px;overflow:auto;color:#F5E6C5}a{color:#FF6E1F}</style></head><body><div class="box">'
            . '<div class="k">Nova Tiles</div><h1>We are just finishing up.</h1>'
            . '<p>The store is temporarily unavailable. Please try again in a moment. '
            . 'If you are the site administrator, confirm the database has been imported and the '
            . 'credentials in <code>config/config.php</code> are correct.</p>'
            . (APP_DEBUG ? '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>' : '')
            . '</div></body></html>';
        exit;
    }

    return $pdo;
}
