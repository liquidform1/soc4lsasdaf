<?php
require __DIR__ . '/../lib/bootstrap.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        if (($_POST['do'] ?? '') === 'sync') {
            $n = sync_order_statuses(null, 1000);
            flash('success', "Updated $n orders from SMMTurk.");
        } elseif (($_POST['do'] ?? '') === 'refund') {
            $o = $pdo->prepare('SELECT * FROM orders WHERE id=?'); $o->execute([(int)$_POST['id']]); $o = $o->fetch();
            $left = $o ? (float)$o['charge'] - (float)$o['refunded'] : 0;
            if ($left > 0) {
                $pdo->beginTransaction();
                ledger((int)$o['user_id'], $left, 'refund', "Order #{$o['code']} refunded by admin");
                $pdo->prepare("UPDATE orders SET refunded=charge, status='Refunded', updated_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$o['id']]);
                $pdo->commit();
                flash('success', "Refunded " . money($left) . " for order #{$o['code']}.");
            }
        } elseif (($_POST['do'] ?? '') === 'refill') {
            $o = $pdo->prepare('SELECT * FROM orders WHERE id=?'); $o->execute([(int)$_POST['id']]); $o = $o->fetch();
            $r = smm()->refill((string)$o['provider_order_id']);
            flash('success', 'Refill requested' . (isset($r['refill']) ? " (#{$r['refill']})" : '') . '.');
        }
    } catch (Throwable $e) { flash('error', $e->getMessage()); }
    redirect('orders.php' . (isset($_POST['back']) ? '?' . $_POST['back'] : ''));
}

$status = $_GET['status'] ?? ''; $q = trim($_GET['q'] ?? '');
$sql = 'SELECT o.*, u.email, s.category FROM orders o JOIN users u ON u.id=o.user_id LEFT JOIN services s ON s.id=o.service_id WHERE 1'; $args = [];
if ($status !== '') { $sql .= ' AND o.status=?'; $args[] = $status; }
if ($q !== '') { $sql .= ' AND (u.email LIKE ? OR o.link LIKE ? OR o.code=? OR o.provider_order_id=?)';
                 array_push($args, "%$q%", "%$q%", strtoupper(ltrim($q, '# ')), $q); }
$sql .= ' ORDER BY o.id DESC LIMIT 300';
$st = $pdo->prepare($sql); $st->execute($args); $orders = $st->fetchAll();
$back = http_build_query(['status' => $status, 'q' => $q]);
page_header('Admin · Orders', 'admin');
require __DIR__ . '/_nav.php';
?>
<div>
  <div class="row-between"><h1>Orders</h1>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="sync"><button class="btn plain">Refresh statuses</button></form></div>
  <form class="filters">
    <input name="q" value="<?= e($q) ?>" placeholder="Email, link, order ID">
    <select name="status"><option value="">All statuses</option>
      <?php foreach (['Pending','In progress','Processing','Completed','Partial','Canceled','Refunded','Failed'] as $s): ?>
        <option<?= $s === $status ? ' selected' : '' ?>><?= $s ?></option><?php endforeach ?></select>
    <button class="btn plain">Filter</button>
  </form>
  <div class="table-wrap"><table>
    <thead><tr><th>Order</th><th>User</th><th>Service</th><th class="r">Quantity</th><th class="r">Charge</th><th>SMMTurk #</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($orders as $o): ?>
      <tr>
        <td>#<?= e($o['code']) ?><small class="sub"><?= e(substr($o['created_at'], 0, 16)) ?></small></td>
        <td><?= e($o['email']) ?></td><td><?= service_label($o['service_name'], (string)$o['category']) ?><span class="sub" title="<?= e($o['link']) ?>"><?= e($o['link']) ?></span></td>
        <td class="r"><?= number_format((int)$o['quantity']) ?></td>
        <td class="r"><?= money($o['charge']) ?><?php if ($o['refunded'] > 0): ?><br><small class="muted"><?= money($o['refunded']) ?> refunded</small><?php endif ?></td>
        <td><?= e($o['provider_order_id'] ?? '–') ?></td><td><?= status_badge($o['status']) ?></td>
        <td class="actions">
          <?php if ($o['provider_order_id'] && in_array($o['status'], ['Completed','Partial'])): ?>
          <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="refill">
            <input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>">
            <button class="link-btn">Refill</button></form><?php endif ?>
          <?php if ($o['refunded'] < $o['charge']): ?>
          <form method="post" class="inline" onsubmit="return confirm('Refund the remaining amount to this customer?')"><?= csrf_field() ?>
            <input type="hidden" name="do" value="refund"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
            <input type="hidden" name="back" value="<?= e($back) ?>"><button class="link-btn danger">Refund</button></form><?php endif ?>
        </td>
      </tr>
    <?php endforeach ?></tbody>
  </table></div>
</div>
<?php page_footer();
