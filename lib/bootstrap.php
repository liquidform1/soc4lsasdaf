<?php
declare(strict_types=1);

$CONFIG = require __DIR__ . '/../config.php';

// Log errors instead of showing them to visitors.
ini_set('display_errors', PHP_SAPI === 'cli' ? '1' : '0');
ini_set('log_errors', '1');
if (PHP_SAPI !== 'cli') {
    set_exception_handler(function (Throwable $e): void {
        error_log((string)$e);
        if (!headers_sent()) http_response_code(500);
        echo 'Something went wrong. Please try again in a moment.';
    });
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

/** True when the visitor uses HTTPS, including behind a hosting proxy. */
function is_https(): bool {
    $on = strtolower((string)($_SERVER['HTTPS'] ?? ''));
    return ($on !== '' && $on !== 'off') || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax',
        'secure' => is_https()]);
    session_start();
}

require __DIR__ . '/db.php';
require __DIR__ . '/smm.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/crypto.php';
require __DIR__ . '/google.php';
require __DIR__ . '/logos.php';
require __DIR__ . '/catalog.php';
require __DIR__ . '/cache.php';
require __DIR__ . '/faq.php';
require __DIR__ . '/cooldown.php';
require __DIR__ . '/tickets.php';
require __DIR__ . '/layout.php';

function cfg(string $k) { global $CONFIG; return $CONFIG[$k] ?? null; }

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function money($n): string { return cfg('currency') . number_format((float)$n, 2); }

/** Price per 1,000: keeps extra decimals when a rate is not a whole number of cents. */
function rate_money($n): string {
    $s = rtrim(number_format((float)$n, 4), '0');
    $short = strlen($s) - strrpos($s, '.') - 1;
    return cfg('currency') . $s . str_repeat('0', max(0, 2 - $short));
}

/** Let PHP on Windows use the system's trusted certificates when php.ini names none. */
function curl_trust(CurlHandle $ch): void {
    if (PHP_OS_FAMILY === 'Windows' && !ini_get('curl.cainfo') && defined('CURLSSLOPT_NATIVE_CA')) {
        curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check(): void {
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? null)) {
        http_response_code(400); exit('Invalid form token. Go back and try again.');
    }
}

function flash(string $type, string $msg): void { $_SESSION['flash'][] = [$type, $msg]; }
function redirect(string $to): never { header('Location: ' . $to); exit; }

function setting(string $key, $default = null) {
    $st = db()->prepare('SELECT value FROM settings WHERE key = ?');
    $st->execute([$key]);
    $v = $st->fetchColumn();
    return $v === false ? $default : $v;
}
function set_setting(string $key, $value): void {
    db()->prepare('INSERT INTO settings(key,value) VALUES(?,?) ON CONFLICT(key) DO UPDATE SET value=excluded.value')
        ->execute([$key, (string)$value]);
}

clean_saved_names();
