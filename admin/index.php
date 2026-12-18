<?php
require __DIR__ . '/../lib/bootstrap.php';
require_admin();
$pdo = db();

$providerBalance = null; $providerErr = null;
session_write_close();
try { $providerBalance = smm()->balance(); } catch (Throwable $e) { $providerErr = $e->getMessage(); }
session_start();

$stats = [
  'users'     => $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
  'orders'    => $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
  'revenue'   => $pdo->query("SELECT COALESCE(SUM(charge - refunded),0) FROM orders WHERE status <> 'Failed'")->fetchColumn(),
  'balances'  => $pdo->query('SELECT COALESCE(SUM(balance),0) FROM users')->fetchColumn(),
  'open'      => $pdo->query("SELECT COUNT(*) FROM orders WHERE status IN ('Pending','In progress','Processing')")->fetchColumn(),
];
$recent = $pdo->query('SELECT o.*, u.email, s.category FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN services s ON s.id=o.service_id ORDER BY o.id DESC LIMIT 25')->fetchAll();
page_header('Admin', 'admin');
require __DIR__ . '/_nav.php';
?>
<h1>Overview</h1>
<?php $todo = [];
if (database_is_temporary()) $todo[] = 'Add a disk in Render with the mount path ' . dirname((string)cfg('db_path')) . '. Without it, all accounts, balances and orders are erased at every restart.';
if (in_array((string)cfg('api_key'), ['', 'PUT_YOUR_SMMTURK_API_KEY_HERE'], true)) $todo[] = 'Add your SMMTurk API key.';
if (!is_https()) $todo[] = 'Turn on HTTPS (SSL) at your host before taking customers.';
if ((string)cfg('site_url') === '') $todo[] = 'Set site_url to the full address of your site.';
if ((int)setting('last_cron', 0) < time() - 1800) $todo[] = 'Set up the cron job. It has not run in the last 30 minutes.';
if (($x = (string)setting('crypto_error', '')) !== '') $todo[] = 'Crypto payments are failing. ' . $x . (str_contains($x, 'verify your domain') ? ' See Settings for the steps.' : '');
if (!crypto_coins() && trim((string)setting('payment_instructions', '')) === '') $todo[] = 'Write your payment instructions in Settings.';
if (trim((string)setting('support_contact', '')) === '') $todo[] = 'Add a support contact in Settings.';
if ($todo): ?><div class="flash"><b>Still to set up</b><ul><?php foreach ($todo as $x): ?><li><?= e($x) ?></li><?php endforeach ?></ul></div><?php endif ?>
<?php if ($providerErr): ?><div class="flash error">Couldn't load the SMMTurk balance. <?= e($providerErr) ?></div><?php endif ?>
<dl class="figures">
  <div><dt>SMMTurk balance</dt><dd><?= $providerBalance ? e(($providerBalance['currency'] ?? '') . ' ' . $providerBalance['balance']) : '–' ?></dd></div>
  <div><dt>Customer sales</dt><dd><?= money($stats['revenue']) ?></dd></div>
  <div><dt>Customer balances</dt><dd><?= money($stats['balances']) ?></dd></div>
  <div><dt>Open orders</dt><dd><?= number_format((int)$stats['open']) ?></dd></div>
  <div><dt>All orders</dt><dd><?= number_format((int)$stats['orders']) ?></dd></div>
  <div><dt>Users</dt><dd><?= number_format((int)$stats['users']) ?></dd></div>
</dl>

<div>
  <div class="row-between" style="margin-top:36px"><h2>Recent orders</h2>
    <form method="post" action="orders.php"><?= csrf_field() ?><input type="hidden" name="do" value="sync">
      <button class="btn plain">Refresh statuses</button></form></div>
  <div class="table-wrap"><table>
    <thead><tr><th>ID</th><th>User</th><th>Service</th><th class="r">Quantity</th><th class="r">Charge</th><th>SMMTurk #</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($recent as $o): ?>
      <tr><td>#<?= e($o['code']) ?></td><td><?= e($o['email']) ?></td><td><?= service_label($o['service_name'], (string)$o['category']) ?></td>
      <td class="r"><?= number_format((int)$o['quantity']) ?></td><td class="r"><?= money($o['charge']) ?></td>
      <td><?= e($o['provider_order_id'] ?? '–') ?></td><td><?= status_badge($o['status']) ?></td></tr>
    <?php endforeach ?></tbody>
  </table></div>
</div>
<?php page_footer();
