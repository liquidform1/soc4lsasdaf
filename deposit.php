<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_login();
$st = db()->prepare('SELECT * FROM crypto_deposits WHERE id = ? AND user_id = ?');
$find = function () use ($st, $user) { $st->execute([(int)($_GET['id'] ?? 0), $user['id']]); return $st->fetch(); };
$dep = $find();
if (!$dep) { flash('error', 'That deposit was not found.'); redirect(base_url('funds.php')); }

$self = base_url('deposit.php?id=' . (int)$dep['id']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    crypto_refresh_all([$dep], 5);
    redirect($self);
}

// The open page asks every few seconds; CryptAPI is asked at most once every 15 seconds.
if ($dep['status'] !== 'Paid') {
    $r = crypto_refresh($dep, 15);
    $dep = $find();
    if ($r['added'] > 0 && !isset($_GET['json'])) redirect($self); // load again so the balance at the top is right
}
if (isset($_GET['json'])) {
    header('Content-Type: application/json');
    exit(json_encode(['status' => $dep['status']]));
}
$c = CRYPTO_COINS[$dep['coin']];
$ps = db()->prepare('SELECT * FROM crypto_payments WHERE deposit_id = ? ORDER BY created_at');
$ps->execute([$dep['id']]);
$payments = $ps->fetchAll();
page_header('Deposit #' . (int)$dep['id'], 'funds');
?>
<p><a href="<?= e(base_url('funds.php')) ?>">Back to Add funds</a></p>
<h1><?= e($c['name']) ?> deposit</h1>
<div id="deposit" data-status="<?= e($dep['status']) ?>" data-url="<?= e(base_url('deposit.php?json=1&id=' . (int)$dep['id'])) ?>">
<?php if ($dep['status'] === 'Paid'): ?>
  <p>Your payment arrived and is in your balance. <a href="<?= e(base_url('order.php')) ?>">Place an order</a></p>
<?php elseif ($dep['status'] === 'Confirming'): ?>
  <p>We can see your payment. It is added to your balance once the network has confirmed it. You can close this page.</p>
<?php elseif ($dep['status'] === 'Rejected'): ?>
  <p>The payment processor did not accept this payment. <a href="<?= e(base_url('support.php')) ?>">Open a support ticket</a> and mention deposit #<?= (int)$dep['id'] ?>.</p>
<?php elseif ($dep['status'] === 'Review'): ?>
  <p>We received a different coin than <?= $c['symbol'] ?>, so it could not be added automatically. <a href="<?= e(base_url('support.php')) ?>">Open a support ticket</a> and mention deposit #<?= (int)$dep['id'] ?>.</p>
<?php else: ?>
  <p>Send <?= e($c['name']) ?> to this address. We detect the payment automatically.</p>
  <div class="pay">
    <?php if ($dep['qr'] !== ''): ?><img src="data:image/png;base64,<?= e($dep['qr']) ?>" alt="QR code of the payment address" width="200" height="200"><?php endif ?>
    <dl class="terms">
      <div><dt>Amount</dt><dd><code><?= e($dep['amount']) ?></code> <?= $c['symbol'] ?> <button type="button" class="link-btn" data-copy="<?= e($dep['amount']) ?>">Copy</button><br><span class="muted">About <?= money($dep['usd']) ?></span></dd></div>
      <div><dt>Address</dt><dd><code><?= e($dep['address_in']) ?></code> <button type="button" class="link-btn" data-copy="<?= e($dep['address_in']) ?>">Copy</button></dd></div>
      <div><dt>Network</dt><dd><?= e($c['network']) ?></dd></div>
    </dl>
  </div>
  <ul class="notes">
    <li>Send only <?= $c['symbol'] ?> on the <?= e($c['network']) ?> network. Other coins or networks will be lost.</li>
    <li>Your balance gets the dollar value of what arrives, at the rate when it is paid. If your wallet or exchange takes a fee from the amount, less arrives.</li>
    <li>Don't send much less than the amount shown. Very small payments can't be processed or returned.</li>
    <li>Crypto payments can't be reversed, so check the address before you send.</li>
  </ul>
<?php endif ?>
  <p>Status: <?= status_badge($dep['status']) ?> <span class="muted">Last checked <?= wait_text(max(1, time() - strtotime(($dep['checked_at'] ?? $dep['created_at']) . ' UTC'))) ?> ago</span></p>
  <form method="post" action="<?= e($self) ?>"><?= csrf_field() ?><button class="btn plain">Refresh status</button></form>
</div>
<?php if ($payments): ?>
<table>
  <thead><tr><th>Received</th><th>Amount</th><th class="r">Added to balance</th></tr></thead>
  <tbody><?php foreach ($payments as $p): ?><tr><td><?= e(substr($p['created_at'], 0, 16)) ?></td><td><?= e($p['value_coin']) ?> <?= $c['symbol'] ?></td><td class="r pos">+<?= money($p['usd']) ?></td></tr><?php endforeach ?></tbody>
</table>
<?php endif ?>
<?php page_footer();
