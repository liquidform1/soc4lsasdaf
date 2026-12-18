<?php
// For the host's health check: answers "ok" when the site and its database work. No session, no login.
$config = require __DIR__ . '/config.php';
header('Content-Type: text/plain');
header('Cache-Control: no-store');
try {
    $pdo = new PDO('sqlite:' . $config['db_path'], null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3]);
    $pdo->query('SELECT 1')->fetchColumn();
    echo 'ok';
} catch (Throwable $e) {
    http_response_code(503);
    echo 'database unavailable';
}
