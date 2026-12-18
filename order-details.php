<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_login();

$st = db()->prepare('SELECT o.*, s.enabled, s.category FROM orders o LEFT JOIN services s ON s.id = o.service_id WHERE o.code = ? AND o.user_id = ?');
$st->execute([is_string($_GET['id'] ?? null) ? strtoupper($_GET['id']) : '', (int)$user['id']]);
$o = $st->fetch();
if (!$o) { flash('error', 'That order was not found.'); redirect(base_url('orders.php')); }

$qty = (int)$o['quantity'];
$done = null;
if ($o['status'] === 'Completed') $done = $qty;
elseif ($o['remains'] !== null && $qty > 0 && in_array($o['status'], ['In progress', 'Processing', 'Partial'], true))
    $done = max(0, min($qty, $qty - (int)$o['remains']));
page_header('Order #' . e($o['code']), 'orders');
?>
<p><a href="<?= e(base_url('orders.php')) ?>">Back to my orders</a></p>
<h1>Order #<?= e($o['code']) ?></h1>
<p><?= status_badge($o['status']) ?><br><?= e(status_help($o['status'])) ?></p>
<?php if ($done !== null): ?>
  <label class="narrow"><?= number_format($done) ?> of <?= number_format($qty) ?> delivered
    <progress max="<?= $qty ?>" value="<?= $done ?>"></progress></label>
<?php endif ?>

<dl class="terms details">
  <div><dt>Service</dt><dd><?= service_label($o['service_name'], (string)$o['category']) ?></dd></div>
  <div><dt>Link</dt><dd><?php if (preg_match('~^https?://~i', $o['link'])): ?><a href="<?= e($o['link']) ?>" target="_blank" rel="noopener noreferrer"><?= e($o['link']) ?></a><?php else: ?><?= e($o['link']) ?><?php endif ?></dd></div>
  <div><dt>Quantity</dt><dd><?= number_format($qty) ?></dd></div>
  <?php if ($o['start_count'] !== null): ?><div><dt>Count at start</dt><dd><?= number_format((int)$o['start_count']) ?></dd></div><?php endif ?>
  <div><dt>Charge</dt><dd><?= money($o['charge']) ?></dd></div>
  <?php if ($o['refunded'] > 0): ?><div><dt>Refunded to balance</dt><dd><?= money($o['refunded']) ?></dd></div><?php endif ?>
  <div><dt>Ordered</dt><dd><?= e(substr($o['created_at'], 0, 16)) ?></dd></div>
  <?php if ($o['updated_at']): ?><div><dt>Last update</dt><dd><?= e(substr($o['updated_at'], 0, 16)) ?></dd></div><?php endif ?>
</dl>
<?php if ($o['enabled']): ?>
  <a class="btn plain" href="<?= e(base_url('order.php?' . http_build_query(['service' => $o['service_id'], 'link' => $o['link'], 'quantity' => $qty]))) ?>">Order again</a>
<?php endif ?>
<p class="after-table"><a href="<?= e(base_url('support.php?order=' . $o['code'])) ?>">Get help with this order</a></p>
<?php page_footer();
