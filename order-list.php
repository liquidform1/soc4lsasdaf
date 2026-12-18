<?php
// Every service for the order form, in a short form that app.js unpacks. The address changes when
// services or prices do (services_version), so browsers can keep it.
require __DIR__ . '/lib/bootstrap.php';
session_write_close();
$v = services_version();
$json = cached('order-list', function () {
$cats = []; $services = [];
foreach (find_services('1', [], 'category, id') as $s) {
    if (!isset($cats[$s['category']])) $cats[$s['category']] = [count($cats), logo_key($s['category'])];
    $services[] = [(int)$s['id'], $s['name'], $cats[$s['category']][0], service_rate($s), (int)$s['min'], (int)$s['max'], (int)$s['refill'],
        $s['type'] === 'Default' ? '' : (string)$s['type'], (string)$s['description'], (string)$s['created_at'], $s['platform']];
}
$names = [];
foreach ($cats as $name => [, $logo]) $names[] = [(string)$name, $logo];
return json_encode(['logos' => base_url('assets/logos/'), 'cats' => $names, 'services' => $services], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
});
header_remove('Pragma');
header_remove('Expires');
header('Content-Type: application/json');
header('Cache-Control: ' . (($_GET['v'] ?? '') === $v ? 'private, max-age=604800, immutable' : 'no-store'));
echo $json;
