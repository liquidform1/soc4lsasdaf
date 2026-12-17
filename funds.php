<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_login();
$coins = crypto_coins();
$usd = is_string($_POST['usd'] ?? null) ? trim($_POST['usd']) : '25';
$coin = is_string($_POST['coin'] ?? null) ? $_POST['coin'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['do'] ?? '') === 'refresh') {
        $st = db()->prepare('SELECT * FROM crypto_deposits WHERE user_id = ? ORDER BY id DESC LIMIT 10');
        $st->execute([$user['id']]);
        crypto_refresh_all($st->fetchAll(), 10);
        redirect(base_url('funds.php'));
    }
    try {
        session_write_close(); // other pages can load while we wait for CryptAPI
        try { $id = crypto_create((int)$user['id'], $coin, is_numeric($usd) ? round((float)$usd, 2) : 0.0); }
        finally { session_start(); }
        set_setting('crypto_error', '');
        redirect(base_url('deposit.php?id=' . $id));
    } catch (CryptoError $e) {
        // The customer can fix this one.
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        error_log('Crypto deposit: ' . $e->getMessage());
        set_setting('crypto_error', $e->getMessage()); // shown in Admin → Overview
        flash('error', 'Crypto payments are not available right now. Please try again later.' . ($user['is_admin'] ? ' (Admin only: ' . $e->getMessage() . ')' : ''));
    }
}

$st = db()->prepare('SELECT * FROM transactions WHERE user_id = ? ORDER BY id DESC LIMIT 100');
$st->execute([$user['id']]);
$tx = $st->fetchAll();
$instructions = trim((string)setting('payment_instructions', ''));
if ($instructions === '' && !$coins) $instructions = 'Payment details have not been added yet. Please check back soon.';
$st = db()->prepare('SELECT d.*, (SELECT SUM(usd) FROM crypto_payments WHERE deposit_id=d.id) paid FROM crypto_deposits d WHERE user_id = ? ORDER BY id DESC LIMIT 10');
$st->execute([$user['id']]);
$deposits = $st->fetchAll();
page_header('Add funds', 'funds');
?>
<h1>Add funds</h1>
<p>Current balance: <b><?= money($user['balance']) ?></b></p>

<?php if ($coins): ?>
<section class="part">
  <h2>Pay with crypto</h2>
  <form method="post" class="narrow">
    <?= csrf_field() ?>
    <label>Coin<select name="coin"><?php foreach ($coins as $k => $c): ?><option value="<?= $k ?>" data-logo="<?= e(base_url('assets/logos/' . $c['logo'] . '.svg')) ?>" data-note="<?= $c['symbol'] ?>"<?= $k === $coin ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach ?></select></label>
    <label>Amount in US dollars<input type="number" name="usd" min="<?= CRYPTO_MIN_USD ?>" max="<?= CRYPTO_MAX_USD ?>" step="0.01" required value="<?= e($usd) ?>"></label>
    <p class="muted">You get a payment address on the next page. Your balance goes up automatically once the payment is confirmed. The smallest deposit is about <?= money(CRYPTO_MIN_USD) ?>, depending on the coin.</p>
    <button class="btn">Continue</button>
  </form>
</section>
<?php endif ?>

<?php if ($instructions !== ''): ?>
<section class="part">
  <h2><?= $coins ? 'Other ways to pay' : 'How to pay' ?></h2>
  <div class="text"><p><?= nl2br(e($instructions)) ?></p><p>Your account email: <b><?= e($user['email']) ?></b></p></div>
</section>
<?php endif ?>

<?php if ($deposits): ?>
<section class="part">
  <h2>Crypto deposits</h2>
  <div>
  <form method="post" class="refresh"><?= csrf_field() ?><input type="hidden" name="do" value="refresh"><button class="btn plain">Refresh status</button></form>
  <table>
    <thead><tr><th>Deposit</th><th class="opt">Started</th><th class="r">Amount</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($deposits as $d): ?>
      <tr><td><a href="<?= e(base_url('deposit.php?id=' . (int)$d['id'])) ?>">#<?= (int)$d['id'] ?>, <?= e(CRYPTO_COINS[$d['coin']]['name']) ?></a></td><td class="opt"><?= e(substr($d['created_at'], 0, 16)) ?></td>
        <td class="r"><?= money($d['paid'] ?? $d['usd']) ?></td><td><?= status_badge($d['status']) ?></td></tr>
    <?php endforeach ?></tbody>
  </table>
  </div>
</section>
<?php endif ?>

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
