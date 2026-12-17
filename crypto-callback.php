<?php
// CryptAPI calls this when a payment arrives. Nothing in the request is trusted: it only makes us ask CryptAPI.
require __DIR__ . '/lib/bootstrap.php';
header('Content-Type: text/plain');

$token = is_string($_GET['t'] ?? null) ? $_GET['t'] : '';
$st = db()->prepare('SELECT * FROM crypto_deposits WHERE token = ?');
$st->execute([$token]);
$dep = $st->fetch();
if (!$dep) { http_response_code(404); exit('unknown deposit'); }

try {
    $status = crypto_check($dep);
} catch (Throwable $e) {
    error_log("Crypto deposit {$dep['id']}: " . $e->getMessage());
    http_response_code(503); // CryptAPI tries again later
    exit('try again');
}
// A final notice whose payment isn't credited yet should be repeated.
$st = db()->prepare('SELECT 1 FROM crypto_payments WHERE uuid = ? AND deposit_id = ?');
$st->execute([is_string($_GET['uuid'] ?? null) ? $_GET['uuid'] : '', $dep['id']]);
if (($_GET['pending'] ?? '1') === '0' && $status !== 'Paid' && $status !== 'Review' && !$st->fetchColumn()) { http_response_code(503); exit('try again'); }
echo '*ok*';
