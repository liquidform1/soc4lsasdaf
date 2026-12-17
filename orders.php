<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_login();

// Refresh this user's open orders at most once a minute when they view the page.
$key = 'last_status_sync_' . $user['id'];
if (empty($_SESSION[$key]) || time() - $_SESSION[$key] > 60) {
    $_SESSION[$key] = time();
    try { sync_order_statuses((int)$user['id'], 100); } catch (Throwable $e) { error_log($e->getMessage()); }
}

$filter = $_GET['status'] ?? '';
$sql = 'SELECT o.*, s.category FROM orders o LEFT JOIN services s ON s.id = o.service_id WHERE o.user_id = ?';
$args = [$user['id']];
if ($filter !== '') { $sql .= ' AND o.status = ?'; $args[] = $filter; }
$sql .= ' ORDER BY o.id DESC LIMIT 200';
$st = db()->prepare($sql); $st->execute($args);
$orders = $st->fetchAll();
$statuses = ['Pending', 'In progress', 'Processing', 'Completed', 'Partial', 'Canceled', 'Refunded', 'Failed'];
page_header('My orders', 'orders');
?>
<div class="row-between">
  <h1>My orders</h1>
  <?php if ($orders || $filter !== ''): ?>
  <form>
    <select name="status" aria-label="Filter by status" onchange="this.form.requestSubmit()">
      <option value="">All orders</option>
      <?php foreach ($statuses as $s): ?><option<?= $filter === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach ?>
    </select>
    <noscript><button class="btn plain">Filter</button></noscript>
  </form>
  <?php endif ?>
</div>
<?php if (!$orders && $filter !== ''): ?>
  <p class="muted">No orders with this status. <a href="orders.php">Show all orders</a></p>
<?php elseif (!$orders): ?>
  <p class="muted">You haven't ordered anything yet. <a href="<?= e(base_url('order.php')) ?>">Place an order</a></p>
<?php else: ?>
<div class="table-wrap"><table class="stack">
  <thead><tr><th>Service</th><th>Order</th><th>Date</th><th class="r">Quantity</th><th class="r">Start count</th><th class="r">Remaining</th><th class="r">Charge</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($orders as $o): ?>
    <tr>
      <td class="main"><?= service_label($o['service_name'], (string)$o['category']) ?>
        <?php if (preg_match('~^https?://~i', $o['link'])): ?>
          <a class="sub" href="<?= e($o['link']) ?>" target="_blank" rel="noopener noreferrer"><?= e($o['link']) ?></a>
        <?php else: ?><span class="sub"><?= e($o['link']) ?></span><?php endif ?></td>
      <td data-label="Order"><a href="<?= e(base_url('order-details.php?id=' . (int)$o['id'])) ?>">#<?= (int)$o['id'] ?></a></td>
      <td class="nowrap" data-label="Date"><?= e(substr($o['created_at'], 0, 16)) ?></td>
      <td class="r" data-label="Quantity"><?= number_format((int)$o['quantity']) ?></td>
      <td class="r" data-label="Start count"><?= $o['start_count'] === null ? '–' : number_format((int)$o['start_count']) ?></td>
      <td class="r" data-label="Remaining"><?= $o['remains'] === null ? '–' : number_format((int)$o['remains']) ?></td>
      <td class="r" data-label="Charge"><span><?= money($o['charge']) ?><?php if ($o['refunded'] > 0): ?><br><small class="muted"><?= money($o['refunded']) ?> refunded</small><?php endif ?></span></td>
      <td data-label="Status"><?= status_badge($o['status']) ?></td>
    </tr>
  <?php endforeach ?>
  </tbody>
</table></div>
<?php endif ?>
<?php page_footer();
