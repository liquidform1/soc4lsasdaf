<?php
// Local fake of the SMMTurk API v2, for testing without spending money.
//   php -S 127.0.0.1:9000 tools/mock_provider.php
//   SMM_API_URL=http://127.0.0.1:9000/api/v2 SMM_API_KEY=test php -S 127.0.0.1:8000
header('Content-Type: application/json');
$f = sys_get_temp_dir() . '/mock_smm.json';
$db = is_file($f) ? json_decode(file_get_contents($f), true) : ['next' => 5000, 'orders' => []];
$p = $_POST;
if (($p['key'] ?? '') !== 'test') exit(json_encode(['error' => 'Invalid API key']));
switch ($p['action'] ?? '') {
  case 'services':
    echo json_encode([
      ['service' => 101, 'name' => 'Instagram Followers [Real] [Refill 30D]', 'type' => 'Default', 'category' => 'Instagram Followers', 'rate' => '0.90', 'min' => '50', 'max' => '50000', 'refill' => true, 'cancel' => false],
      ['service' => 102, 'name' => 'Instagram Likes [Instant]', 'type' => 'Default', 'category' => 'Instagram Likes', 'rate' => '0.20', 'min' => '10', 'max' => '100000', 'refill' => false, 'cancel' => true],
      ['service' => 201, 'name' => 'TikTok Views', 'type' => 'Default', 'category' => 'TikTok', 'rate' => '0.01', 'min' => '100', 'max' => '10000000', 'refill' => false, 'cancel' => false],
      ['service' => 301, 'name' => 'YouTube Custom Comments', 'type' => 'Custom Comments', 'category' => 'YouTube', 'rate' => '12.00', 'min' => '5', 'max' => '500', 'refill' => false, 'cancel' => false],
      ['service' => 103, 'name' => 'Instagram Followers [Premium]', 'type' => 'Default', 'category' => 'Instagram Followers', 'rate' => '2.40', 'min' => '100', 'max' => '20000', 'refill' => true, 'cancel' => false],
      ['service' => 104, 'name' => 'Instagram Followers [Basic]', 'type' => 'Default', 'category' => 'Instagram Followers', 'rate' => '0.45', 'min' => '10', 'max' => '10000', 'refill' => false, 'cancel' => false],
      ['service' => 105, 'name' => 'Instagram Likes [Real Accounts]', 'type' => 'Default', 'category' => 'Instagram Likes', 'rate' => '0.75', 'min' => '20', 'max' => '30000', 'refill' => false, 'cancel' => false],
      ['service' => 202, 'name' => 'TikTok Followers', 'type' => 'Default', 'category' => 'TikTok', 'rate' => '1.80', 'min' => '10', 'max' => '50000', 'refill' => true, 'cancel' => false],
      ['service' => 203, 'name' => 'TikTok Likes', 'type' => 'Default', 'category' => 'TikTok', 'rate' => '0.35', 'min' => '10', 'max' => '100000', 'refill' => false, 'cancel' => false],
      ['service' => 302, 'name' => 'YouTube Views', 'type' => 'Default', 'category' => 'YouTube', 'rate' => '1.10', 'min' => '500', 'max' => '1000000', 'refill' => true, 'cancel' => false],
      ['service' => 303, 'name' => 'YouTube Subscribers', 'type' => 'Default', 'category' => 'YouTube', 'rate' => '9.50', 'min' => '50', 'max' => '5000', 'refill' => true, 'cancel' => false],
      ['service' => 401, 'name' => 'X Followers', 'type' => 'Default', 'category' => 'X', 'rate' => '2.10', 'min' => '50', 'max' => '20000', 'refill' => false, 'cancel' => false],
      ['service' => 501, 'name' => 'Telegram Channel Members', 'type' => 'Default', 'category' => 'Telegram', 'rate' => '0.80', 'min' => '100', 'max' => '100000', 'refill' => false, 'cancel' => false],
      ['service' => 601, 'name' => 'Website Traffic', 'type' => 'Default', 'category' => 'Other', 'rate' => '0.25', 'min' => '1000', 'max' => '1000000', 'refill' => false, 'cancel' => false],
      ['service' => 304, 'name' => 'YouTube Views [Fast]', 'type' => 'Default', 'category' => 'YouTube', 'rate' => '1.60', 'min' => '100', 'max' => '5000000', 'refill' => false, 'cancel' => false],
      ['service' => 305, 'name' => 'YouTube Likes', 'type' => 'Default', 'category' => 'YouTube', 'rate' => '0.70', 'min' => '20', 'max' => '50000', 'refill' => true, 'cancel' => false],
      ['service' => 306, 'name' => 'YouTube Watch Time [4000 Hours]', 'type' => 'Default', 'category' => 'YouTube', 'rate' => '18.00', 'min' => '100', 'max' => '4000', 'refill' => true, 'cancel' => false],
    ]); break;
  case 'balance': echo json_encode(['balance' => '42.1234', 'currency' => 'USD']); break;
  case 'add':
    if (str_contains($p['link'] ?? '', 'fail')) { echo json_encode(['error' => 'Incorrect link']); break; }
    $id = $db['next']++; $db['orders'][$id] = ['q' => (int)$p['quantity'], 'n' => 0]; echo json_encode(['order' => $id]); break;
  case 'status':
    $ids = isset($p['orders']) ? explode(',', $p['orders']) : [$p['order']];
    $out = [];
    foreach ($ids as $id) {
      if (!isset($db['orders'][$id])) { $out[$id] = ['error' => 'Incorrect order ID']; continue; }
      $o = &$db['orders'][$id]; $o['n']++;
      // 1st poll: In progress, 2nd: Partial (half remains) for odd ids, Completed for even ids
      $st = $o['n'] < 2 ? 'In progress' : ($id % 2 ? 'Partial' : 'Completed');
      $rem = $st === 'Partial' ? intdiv($o['q'], 2) : ($st === 'Completed' ? 0 : $o['q']);
      $out[$id] = ['charge' => '0.1', 'start_count' => '1200', 'status' => $st, 'remains' => (string)$rem, 'currency' => 'USD'];
    }
    echo json_encode(isset($p['orders']) ? $out : reset($out)); break;
  case 'refill': echo json_encode(['refill' => 1]); break;
  default: echo json_encode(['error' => 'Unknown action']);
}
file_put_contents($f, json_encode($db));
