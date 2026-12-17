<?php
require __DIR__ . '/lib/bootstrap.php';
$platforms = platforms();
page_header('Platforms', 'platforms');
?>
<h1>Platforms</h1>
<?php if (!$platforms): ?><p class="muted">No services are available yet.</p><?php else: ?>
<p>Choose a network to see its services, compare prices and find out which link to use.</p>
<table>
  <thead><tr><th>Platform</th><th class="r">Services</th><th class="r">Price per 1,000</th></tr></thead>
  <tbody><?php foreach ($platforms as $k => $p): ?>
    <tr><td><a href="<?= e(base_url('platform.php?p=' . $k)) ?>"><?= service_label($p['name']) ?></a></td>
      <td class="r"><?= number_format($p['count']) ?></td><td class="r">from <?= rate_money($p['from']) ?></td></tr>
  <?php endforeach ?></tbody>
</table>
<p class="after-table"><a href="<?= e(base_url('services.php')) ?>">See all services</a></p>
<?php endif ?>
<?php page_footer();
