<?php
require __DIR__ . '/lib/bootstrap.php';
$id = (int)($_GET['id'] ?? 0);
$s = null;
foreach (catalog() as $x) if ((int)$x['id'] === $id) { $s = $x; break; }
if (!$s) { flash('info', 'That service is no longer available.'); redirect(base_url('services.php')); }

$u = current_user();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = require_login();
    csrf_check();
    if (($_POST['do'] ?? '') === 'save') {
        db()->prepare('INSERT OR IGNORE INTO saved_services(user_id,service_id) VALUES (?,?)')->execute([$u['id'], $id]);
        flash('success', 'Saved. You can find it under Saved services.');
    } else {
        db()->prepare('DELETE FROM saved_services WHERE user_id=? AND service_id=?')->execute([$u['id'], $id]);
        flash('success', 'Removed from your saved services.');
    }
    redirect(base_url('service.php?id=' . $id));
}
$saved = false;
if ($u) {
    $st = db()->prepare('SELECT 1 FROM saved_services WHERE user_id=? AND service_id=?');
    $st->execute([$u['id'], $id]);
    $saved = (bool)$st->fetchColumn();
}
$similar = array_slice(array_filter(catalog(), fn($x) => $x['category'] === $s['category'] && (int)$x['id'] !== $id), 0, 5);
$package = is_package($s);
page_header(e($s['name']), 'services');
?>
<p><a href="<?= e(base_url('services.php?' . http_build_query(['cat' => $s['category']]))) ?>"><?= e($s['category']) ?></a></p>
<div class="intro service">
  <div>
    <h1><?= service_label($s['name'], $s['category']) ?></h1>
    <?php if (trim((string)$s['description']) !== ''): ?><p class="desc"><?= nl2br(e($s['description'])) ?></p><?php endif ?>
    <dl class="terms details">
      <div><dt>Service number</dt><dd><?= $id ?></dd></div>
      <div><dt><?= $package ? 'Price' : 'Price per 1,000' ?></dt><dd><?= rate_money($s['rate']) ?></dd></div>
      <?php if (!$package): ?><div><dt>Order size</dt><dd><?= number_format((int)$s['min']) ?> to <?= number_format((int)$s['max']) ?></dd></div><?php endif ?>
      <div><dt>Refill</dt><dd><?= $s['refill'] ? 'Available if the count drops' : 'Not available' ?></dd></div>
      <div><dt>Link to use</dt><dd><?= e(link_help($s['platform'])) ?></dd></div>
    </dl>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="<?= $saved ? 'unsave' : 'save' ?>">
      <button class="link-btn"><?= $saved ? 'Remove from saved services' : 'Save this service' ?></button></form>
  </div>
  <form class="calc" action="<?= e(base_url('order.php')) ?>"<?php if (!$package): ?> id="serviceCalc" data-rate="<?= e($s['rate']) ?>" data-currency="<?= e(cfg('currency')) ?>"<?php endif ?>>
    <h2>Order this service</h2>
    <input type="hidden" name="service" value="<?= $id ?>">
    <?php if ($package): ?>
      <div class="total"><span>Price</span><strong><?= money($s['rate']) ?></strong></div>
    <?php else: ?>
      <label><?= is_comments($s) ? 'Number of comments' : 'Quantity' ?><input type="number" name="quantity" required min="<?= (int)$s['min'] ?>" max="<?= (int)$s['max'] ?>" value="<?= max((int)$s['min'], min((int)$s['max'], is_comments($s) ? 10 : 1000)) ?>"></label>
      <div class="total"><span>Price</span><strong aria-live="polite">–</strong></div>
      <p class="muted">Between <?= number_format((int)$s['min']) ?> and <?= number_format((int)$s['max']) ?></p>
    <?php endif ?>
    <button class="btn">Continue</button>
  </form>
</div>
<?php if ($similar): ?>
<h2>Cheapest others in <?= e($s['category']) ?></h2>
<?= services_table($similar) ?>
<?php endif ?>
<?php page_footer();
