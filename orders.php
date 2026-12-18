<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_login();

// The open page asks for this after it has loaded, so a slow answer never holds the page up.
// The Refresh button asks with now=1 (or posts the form when JavaScript is off), at most every 10 seconds.
$now = isset($_GET['now']) || ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['do'] ?? '') === 'refresh');
if ($_SERVER['REQUEST_METHOD'] === 'POST') csrf_check();
if (isset($_GET['refresh']) || $now) {
    $key = ($now ? 'last_status_click_' : 'last_status_sync_') . $user['id'];
    $due = empty($_SESSION[$key]) || time() - $_SESSION[$key] > ($now ? 10 : 60);
    if ($due) $_SESSION[$key] = time();
    session_write_close();
    $state = function () use ($user) {
        $st = db()->prepare('SELECT id, status, remains, start_count, refunded FROM orders WHERE user_id = ? ORDER BY id');
        $st->execute([$user['id']]);
        return $st->fetchAll();
    };
    $before = $state();
    $failed = false;
    if ($due) { try { sync_order_statuses((int)$user['id'], 100, $failed); } catch (Throwable $e) { error_log($e->getMessage()); $failed = true; } }
    $changed = $state() !== $before;
    $message = !$due ? 'Checked a few seconds ago.' : ($failed ? 'Couldn\'t check right now. Try again in a minute.' : ($changed ? 'Statuses updated.' : 'Everything is up to date.'));
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        session_start();
        flash($failed ? 'error' : 'info', $message);
        redirect(base_url('orders.php' . (($_POST['status'] ?? '') !== '' ? '?' . http_build_query(['status' => $_POST['status']]) : '')));
    }
    header('Content-Type: application/json');
    exit(json_encode(['changed' => $changed, 'message' => $message]));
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
  <div class="row-between">
  <form method="post" id="refreshOrders" data-url="<?= e(base_url('orders.php?refresh=1&now=1')) ?>"><?= csrf_field() ?>
    <input type="hidden" name="do" value="refresh"><input type="hidden" name="status" value="<?= e($filter) ?>">
    <button class="btn plain">Refresh statuses</button><span class="refresh-note" role="status"></span></form>
  <form>
    <select name="status" aria-label="Filter by status" onchange="this.form.requestSubmit()">
      <option value="">All orders</option>
      <?php foreach ($statuses as $s): ?><option<?= $filter === $s ? ' selected' : '' ?>><?= e($s) ?></option><?php endforeach ?>
    </select>
    <noscript><button class="btn plain">Filter</button></noscript>
  </form>
  </div>
  <?php endif ?>
</div>
<?php if (!$orders && $filter !== ''): ?>
  <p class="muted">No orders with this status. <a href="orders.php">Show all orders</a></p>
<?php elseif (!$orders): ?>
  <p class="muted">You haven't ordered anything yet. <a href="<?= e(base_url('order.php')) ?>">Place an order</a></p>
<?php else: ?>
<div class="table-wrap" id="orders" data-url="<?= e(base_url('orders.php?refresh=1')) ?>"><table class="stack">
  <thead><tr><th>Service</th><th>Order</th><th>Date</th><th class="r">Quantity</th><th class="r">Start count</th><th class="r">Remaining</th><th class="r">Charge</th><th>Status</th></tr></thead>
  <tbody>
  <?php foreach ($orders as $o): ?>
    <tr>
      <td class="main"><?= service_label($o['service_name'], (string)$o['category']) ?>
        <?php if (preg_match('~^https?://~i', $o['link'])): ?>
          <a class="sub" href="<?= e($o['link']) ?>" target="_blank" rel="noopener noreferrer"><?= e($o['link']) ?></a>
        <?php else: ?><span class="sub"><?= e($o['link']) ?></span><?php endif ?></td>
      <td class="nowrap" data-label="Order"><a href="<?= e(base_url('order-details.php?id=' . $o['code'])) ?>">#<?= e($o['code']) ?></a></td>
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
