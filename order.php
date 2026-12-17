<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $sid  = (int)($_POST['service'] ?? 0);
    $link = trim($_POST['link'] ?? '');
    $qty  = (int)($_POST['quantity'] ?? 0);
    $comments = trim($_POST['comments'] ?? '');

    $st = db()->prepare('SELECT * FROM services WHERE id = ? AND enabled = 1');
    $st->execute([$sid]);
    $svc = $st->fetch();

    $extra = [];
    if ($svc && stripos($svc['type'], 'comment') !== false) {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $comments))));
        $qty = count($lines);
        $extra['comments'] = implode("\n", $lines);
    } elseif ($svc && stripos($svc['type'], 'package') !== false) {
        $qty = 1000; // packages are priced as one unit = rate
    }

    $error = null;
    if (!$svc) $error = 'Please choose a service.';
    elseif (!preg_match('~^(https?://|@)?\S+$~i', $link) || strlen($link) > 500) $error = 'Please enter a valid link or username.';
    elseif (stripos($svc['type'], 'package') === false && ($qty < $svc['min'] || $qty > $svc['max']))
        $error = $qty > $svc['max'] ? 'You can order at most ' . number_format((int)$svc['max']) . ' of this service at a time.'
            : 'You need to order at least ' . number_format((int)$svc['min']) . ' of this service.';

    if (!$error) {
        $price = order_price($svc, $qty);
        $pdo = db();
        // Reserve the money atomically so two quick clicks can't overspend.
        $pdo->exec('BEGIN IMMEDIATE');
        $bal = (float)$pdo->query('SELECT balance FROM users WHERE id = ' . (int)$user['id'])->fetchColumn();
        $wait = order_wait((int)$user['id'], (int)$svc['id']);
        if ($wait > 0) {
            $pdo->exec('ROLLBACK');
            $error = 'You can order the same service once every ' . wait_text(ORDER_COOLDOWN) . '. Please wait ' . wait_text($wait) . ', or choose another service.';
        } elseif ($bal + 1e-9 < $price) {
            $pdo->exec('ROLLBACK');
            $error = 'Not enough balance. This order costs ' . money($price) . '.';
        } else {
            $pdo->prepare('INSERT INTO orders(user_id,service_id,service_name,link,quantity,charge,status)
                           VALUES (?,?,?,?,?,?,?)')
                ->execute([$user['id'], $svc['id'], $svc['name'], $link, $qty, $price, 'Pending']);
            $oid = (int)$pdo->lastInsertId();
            ledger((int)$user['id'], -$price, 'order', "Order #$oid");
            $pdo->exec('COMMIT');

            try {
                $sendQty = stripos($svc['type'], 'package') !== false ? 1 : $qty;
                $res = smm()->add((int)$svc['id'], $link, $sendQty, $extra);
                if (empty($res['order'])) throw new RuntimeException('Provider did not return an order id.');
                $pdo->prepare('UPDATE orders SET provider_order_id=?, updated_at=CURRENT_TIMESTAMP WHERE id=?')
                    ->execute([(string)$res['order'], $oid]);
                flash('success', "Order #$oid placed. " . money($price) . ' was charged.');
                redirect(base_url('orders.php'));
            } catch (Throwable $e) {
                // Give the money back and mark the order failed.
                $pdo->beginTransaction();
                ledger((int)$user['id'], $price, 'refund', "Order #$oid failed");
                $pdo->prepare("UPDATE orders SET status='Failed', refunded=?, updated_at=CURRENT_TIMESTAMP WHERE id=?")
                    ->execute([$price, $oid]);
                $pdo->commit();
                error_log("Order $oid failed: " . $e->getMessage());
                $error = 'The order could not be placed and you were not charged. Check that the link is correct and public, or try another service.';
                if ($user['is_admin']) $error .= ' (Admin only: ' . $e->getMessage() . ')';
            }
        }
    }
    if ($error) flash('error', $error);
    $_SESSION['order_comments'] = $comments; // put them back in the form
    redirect(base_url('order.php?' . http_build_query(['service' => $sid, 'link' => $link, 'quantity' => $qty])));
}

// Data for the form
$rows = db()->query('SELECT * FROM services WHERE enabled = 1 ORDER BY category, id')->fetchAll();
$services = [];
foreach ($rows as $r) {
    $services[] = ['id' => (int)$r['id'], 'name' => $r['name'], 'cat' => $r['category'],
        'type' => $r['type'], 'rate' => service_rate($r), 'min' => (int)$r['min'], 'max' => (int)$r['max'],
        'refill' => (bool)$r['refill'], 'desc' => (string)$r['description'], 'added' => (string)$r['created_at'],
        'logo' => logo_url($r['name'], $r['category']), 'catLogo' => logo_url($r['category'])];
}
$pre = (int)($_GET['service'] ?? 0);
$preLink = is_string($_GET['link'] ?? null) ? $_GET['link'] : '';
$preQty = max(0, (int)($_GET['quantity'] ?? 0));
$preComments = (string)($_SESSION['order_comments'] ?? '');
unset($_SESSION['order_comments']);
// Services this customer ordered recently, with the seconds left until they can order them again.
$waits = [];
$st = db()->prepare("SELECT DISTINCT service_id FROM orders WHERE user_id=? AND created_at > datetime('now', ?)");
$st->execute([$user['id'], '-' . ORDER_COOLDOWN . ' seconds']);
foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $id) if ($left = order_wait((int)$user['id'], (int)$id)) $waits[(int)$id] = $left;
page_header('New order', 'order');
?>
<div class="narrow">
    <h1>New order</h1>
    <?php if (!$services): ?>
      <p>No services are available yet.<?php if ($user['is_admin']): ?> Go to <a href="<?= e(base_url('admin/services.php')) ?>">Admin → Services</a> and press “Sync from SMMTurk”.<?php endif ?></p>
    <?php else: ?>
    <form method="post" id="orderForm">
      <?= csrf_field() ?>
      <label>Find a service<input id="svcSearch" type="search" placeholder="instagram followers" autocomplete="off"></label>
      <label>Category<select id="category"></select></label>
      <label>Sort services by<select id="svcSort">
        <option value="">Service number</option><option value="low">Lowest price</option>
        <option value="high">Highest price</option><option value="new">Newest</option>
      </select></label>
      <label>Service<select name="service" id="service" required></select></label>
      <div id="svcInfo" class="svc-info"></div>
      <label>Link<input name="link" id="link" required value="<?= e($preLink) ?>" placeholder="https://instagram.com/yourprofile"></label>
      <label id="qtyWrap">Quantity<input type="number" name="quantity" id="quantity" min="1" value="<?= $preQty ?: '' ?>"></label>
      <label id="commentsWrap" hidden>Comments (one per line)<textarea name="comments" id="comments" rows="6"><?= e($preComments) ?></textarea></label>
      <div class="total"><span>Total</span><strong id="charge"><?= e(cfg('currency')) ?>0.00</strong></div>
      <p class="muted">Your balance is <?= money($user['balance']) ?>. <a href="<?= e(base_url('funds.php')) ?>">Add funds</a></p>
      <p class="form-note" id="orderNote" role="status" hidden></p>
      <button class="btn">Place order</button>
    </form>
    <ul class="notes">
      <li>Your profile or post must be public.</li>
      <li>You can order the same service once every <?= wait_text(ORDER_COOLDOWN) ?>.</li>
      <li>Wait for an order to finish before ordering again for the same link.</li>
      <li>Don't change your username while an order is running.</li>
    </ul>
    <?php endif ?>
</div>
<script>
window.PANEL = { services: <?= json_encode($services, JSON_HEX_TAG | JSON_HEX_AMP) ?>,
                 currency: <?= json_encode(cfg('currency')) ?>, preselect: <?= $pre ?>, quantity: <?= $preQty ?>,
                 wait: <?= json_encode((object)$waits) ?> };
</script>
<?php page_footer();
