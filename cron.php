<?php
/**
 * Background job: refresh order statuses (and apply refunds) and re-sync prices.
 * Run every 5 minutes, either:
 *   php /path/to/cron.php
 * or over HTTP:
 *   https://yoursite.com/cron.php?key=YOUR_CRON_KEY
 */
require __DIR__ . '/lib/bootstrap.php';

$cronKey = (string)cfg('cron_key');
if (PHP_SAPI !== 'cli' && ($cronKey === '' || $cronKey === 'change-this-cron-secret' || !hash_equals($cronKey, (string)($_GET['key'] ?? '')))) {
    http_response_code(403); exit('Forbidden');
}
header('Content-Type: text/plain');

// Payments come first, so a problem with orders can't hold them up.
$d = crypto_check_recent();
$n = sync_order_statuses(null, 1000);
set_setting('last_cron', time());
echo "Updated $n orders, checked $d crypto deposits\n";

// Re-sync services + prices once every 6 hours
if (strtotime((string)setting('last_sync', '2000-01-01')) < time() - 6 * 3600) {
    try { echo 'Synced ' . sync_services() . " services\n"; }
    catch (Throwable $e) { echo 'Service sync failed: ' . $e->getMessage() . "\n"; }
}
