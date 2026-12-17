<?php
require __DIR__ . '/../lib/bootstrap.php';
require_admin();
$rows = db()->query("SELECT d.*, u.email, (SELECT SUM(usd) FROM crypto_payments WHERE deposit_id=d.id) paid,
    (SELECT GROUP_CONCAT(txid_out, ' ') FROM crypto_payments WHERE deposit_id=d.id) txids
    FROM crypto_deposits d JOIN users u ON u.id=d.user_id ORDER BY d.id DESC LIMIT 300")->fetchAll();
page_header('Admin · Crypto', 'admin');
require __DIR__ . '/_nav.php';
?>
<h1>Crypto deposits</h1>
<p class="muted">CryptAPI forwards each payment to your wallet, minus its fee and the network fee. The customer's balance gets the full value that arrived.</p>
<dl class="terms"><?php foreach (crypto_coins() as $k => $c): ?><div><dt><?= e($c['name']) ?> wallet</dt><dd><code><?= e(crypto_wallet($k)) ?></code></dd></div><?php endforeach ?></dl>
<?php if (!$rows): ?><p class="muted">No deposits yet.</p><?php else: ?>
<div class="table-wrap"><table>
  <thead><tr><th>ID</th><th>Customer</th><th>Coin</th><th>Started</th><th class="r">Asked for</th><th class="r">Credited</th><th>Status</th><th>Transaction to your wallet</th></tr></thead>
  <tbody><?php foreach ($rows as $d): ?>
    <tr><td>#<?= (int)$d['id'] ?></td><td><?= e($d['email']) ?></td><td><?= e(strtoupper($d['coin'])) ?></td><td class="nowrap"><?= e(substr($d['created_at'], 0, 16)) ?></td>
      <td class="r"><?= money($d['usd']) ?></td><td class="r"><?= $d['paid'] !== null ? money($d['paid']) : '–' ?></td><td><?= status_badge($d['status']) ?></td><td class="txid"><?= e($d['txids'] ?? '–') ?></td></tr>
  <?php endforeach ?></tbody>
</table></div>
<?php endif ?>
<?php page_footer();
