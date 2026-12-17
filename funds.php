<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_login();

$st = db()->prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 100');
$st->execute([$user['id']]);
$tx = $st->fetchAll();
$instructions = setting('payment_instructions',
    '');
if ($instructions === '') $instructions = 'Payment details have not been added yet. Please check back soon.'
    . ($user['is_admin'] ? "\n\nAdmin only: add them in Admin → Settings." : '');
page_header('Add funds', 'funds');
?>
<div class="narrow">
  <h1>Add funds</h1>
  <p><?= nl2br(e($instructions)) ?></p>
  <p>Your account email: <b><?= e($user['email']) ?></b><br>Current balance: <b><?= money($user['balance']) ?></b></p>
</div>

<h2>Transactions</h2>
<?php if (!$tx): ?><p class="muted">No transactions yet.</p><?php else: ?>
<table>
  <thead><tr><th>Date</th><th class="opt">Type</th><th>Note</th><th class="r">Amount</th></tr></thead>
  <tbody>
  <?php foreach ($tx as $t): ?>
    <tr><td><?= e(substr($t['created_at'], 0, 16)) ?></td><td class="opt"><?= e(ucfirst($t['type'])) ?></td>
        <td><?= e($t['note']) ?></td>
        <td class="r<?= $t['amount'] >= 0 ? ' pos' : '' ?>"><?= ($t['amount'] >= 0 ? '+' : '−') . money(abs($t['amount'])) ?></td></tr>
  <?php endforeach ?>
  </tbody>
</table>
<?php endif ?>
<?php page_footer();
