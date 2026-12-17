<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_login();
$uid = (int)$user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    if ($do === 'name') {
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '' || strlen($name) > 100) flash('error', 'Enter a name of up to 100 characters.');
        else {
            db()->prepare('UPDATE users SET name=? WHERE id=?')->execute([$name, $uid]);
            flash('success', 'Name saved.');
        }
    }
    redirect(base_url('account.php'));
}

$st = db()->prepare("SELECT COUNT(*) total, COALESCE(SUM(CASE WHEN status<>'Failed' THEN charge-refunded END),0) spent,
                     COALESCE(SUM(status IN ('Pending','In progress','Processing')),0) open FROM orders WHERE user_id=?");
$st->execute([$uid]);
$sum = $st->fetch();
$st = db()->prepare('SELECT o.id, o.service_name, o.charge, o.status, s.category FROM orders o LEFT JOIN services s ON s.id=o.service_id WHERE o.user_id=? ORDER BY o.id DESC LIMIT 5');
$st->execute([$uid]);
$recent = $st->fetchAll();
page_header('Account', 'account');
?>
<h1>Account</h1>
<dl class="figures four">
  <div><dt>Balance</dt><dd><?= money($user['balance']) ?></dd></div>
  <div><dt>Total spent</dt><dd><?= money($sum['spent']) ?></dd></div>
  <div><dt>Open orders</dt><dd><?= number_format((int)$sum['open']) ?></dd></div>
  <div><dt>All orders</dt><dd><?= number_format((int)$sum['total']) ?></dd></div>
</dl>
<p><a href="<?= e(base_url('saved.php')) ?>">Saved services</a> · <a href="<?= e(base_url('funds.php')) ?>">Payments and refunds</a> · <a href="<?= e(base_url('support.php')) ?>">Support tickets</a></p>

<section class="part">
  <h2>Recent orders</h2>
  <div>
  <?php if (!$recent): ?>
    <p class="muted">You haven't ordered anything yet. <a href="<?= e(base_url('order.php')) ?>">Place an order</a></p>
  <?php else: ?>
    <table>
      <thead><tr><th>Order</th><th>Service</th><th class="r opt">Charge</th><th>Status</th></tr></thead>
      <tbody><?php foreach ($recent as $o): ?>
        <tr><td><a href="<?= e(base_url('order-details.php?id=' . (int)$o['id'])) ?>">#<?= (int)$o['id'] ?></a></td>
          <td><?= service_label($o['service_name'], (string)$o['category']) ?></td><td class="r opt"><?= money($o['charge']) ?></td><td><?= status_badge($o['status']) ?></td></tr>
      <?php endforeach ?></tbody>
    </table>
    <p class="after-table"><a href="<?= e(base_url('orders.php')) ?>">See all orders</a></p>
  <?php endif ?>
  </div>
</section>

<section class="part">
  <h2>Your details</h2>
  <form method="post" class="narrow">
    <?= csrf_field() ?><input type="hidden" name="do" value="name">
    <p>Email: <b><?= e($user['email']) ?></b><br><span class="muted">You sign in with Google.</span></p>
    <label>Name<input name="name" maxlength="100" autocomplete="name" required value="<?= e($user['name']) ?>"></label>
    <button class="btn plain">Save name</button>
  </form>
</section>
<?php page_footer();
