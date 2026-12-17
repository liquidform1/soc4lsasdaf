<?php
require __DIR__ . '/lib/bootstrap.php';
$key = is_string($_GET['p'] ?? null) ? $_GET['p'] : '';
$p = platforms()[$key] ?? null;
if (!$p) { flash('info', 'That platform has no services right now.'); redirect(base_url('platforms.php')); }

$list = platform_services($key);
$kinds = [];
foreach ($list as $s) $kinds[service_kind($s)][] = $s;
uasort($kinds, fn($a, $b) => count($b) <=> count($a));
$calc = price_compare($list);
$name = e($p['name']);
page_header("$name services", 'platforms');
?>
<p><a href="<?= e(base_url('platforms.php')) ?>">All platforms</a></p>
<h1><img class="logo big" src="<?= e(base_url('assets/logos/' . $key . '.svg')) ?>" alt="" width="28" height="28"><?= $name ?> services</h1>
<p><?= number_format($p['count']) ?> <?= $p['count'] === 1 ? 'service' : 'services' ?>, from <?= rate_money($p['from']) ?> per 1,000. <?= e(link_help($key)) ?></p>

<?php if ($calc): ?>
<section class="part"><h2>Price calculator</h2><?= $calc ?></section>
<?php endif ?>
<?php foreach ($kinds as $kind => $services): ?>
<section class="part">
  <h2><?= e($kind) ?></h2>
  <div><?= services_table(array_slice($services, 0, 8)) ?>
  <?php if (count($services) > 8): ?><p class="after-table"><a href="<?= e(base_url('services.php?sort=low&platform=' . $key)) ?>">See all <?= $name ?> services</a></p><?php endif ?></div>
</section>
<?php endforeach ?>
<?php page_footer();
