<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_login();
$st = db()->prepare('SELECT service_id FROM saved_services WHERE user_id=?');
$st->execute([$user['id']]);
$ids = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
$list = $ids ? find_services('id IN (' . implode(',', $ids) . ')') : [];
page_header('Saved services', 'account');
?>
<h1>Saved services</h1>
<?php if (!$list): ?>
  <p class="muted">You haven't saved any services. Open a service and choose “Save this service” to keep it here. <a href="<?= e(base_url('services.php')) ?>">See all services</a></p>
<?php else: ?>
  <?= services_table($list) ?>
<?php endif ?>
<?php page_footer();
