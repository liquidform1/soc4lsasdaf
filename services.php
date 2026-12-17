<?php
require __DIR__ . '/lib/bootstrap.php';

$sorts = [
    ''        => 'Category',
    'cat-low' => 'Lowest price by category',
    'low'     => 'Lowest price',
    'high'    => 'Highest price',
    'new'     => 'Newest',
    'min'     => 'Smallest minimum order',
];
$get = fn(string $k): string => is_string($_GET[$k] ?? null) ? trim($_GET[$k]) : '';
$sort = isset($sorts[$get('sort')]) ? $get('sort') : '';
$platform = $get('platform'); $cat = $get('cat'); $refill = $get('refill') === '1'; $q = $get('q');

$orderBy = [
    ''        => 'category, id',
    'cat-low' => 'category, rate, id',
    'low'     => 'rate, id',
    'high'    => 'rate DESC, id',
    'new'     => 'created_at IS NULL, created_at DESC, id DESC', // services from before dates were kept go last
    'min'     => 'min, rate, id',
][$sort];
$st = db()->prepare("SELECT *, COALESCE(custom_rate, ROUND(provider_rate * CAST(? AS REAL), 4)) rate
                     FROM services WHERE enabled = 1 ORDER BY $orderBy");
$st->execute([(float)setting('markup', cfg('default_markup'))]);
$all = $st->fetchAll();

// Choices for the two dropdowns; picking a platform narrows the categories.
$platforms = []; $cats = [];
foreach ($all as &$s) {
    $s['platform'] = logo_key($s['name'], $s['category']);
    if ($s['platform'] !== '') $platforms[$s['platform']] = platform_name($s['platform']);
}
unset($s);
if (!isset($platforms[$platform])) $platform = '';
foreach ($all as $s) if ($platform === '' || $s['platform'] === $platform) $cats[$s['category']] = true;
$cats = array_map('strval', array_keys($cats));
natcasesort($platforms); natcasesort($cats);
if (!in_array($cat, $cats, true)) $cat = '';

$rows = array_filter($all, fn($s) => ($platform === '' || $s['platform'] === $platform)
    && ($cat === '' || $s['category'] === $cat) && (!$refill || $s['refill']));
$grouped = $sort === '' || $sort === 'cat-low';
$groups = [];
foreach ($rows as $s) $groups[$grouped ? $s['category'] : ''][] = $s;
$filtered = $platform !== '' || $cat !== '' || $refill || $sort !== '' || $q !== '';
page_header('Services', 'services');
?>
<h1>Services</h1>
<?php if (!$all): ?><p class="muted">No services are available yet.</p><?php else: ?>
<form class="sorter" id="serviceFilters">
  <label>Search<input id="tableSearch" name="q" type="search" value="<?= e($q) ?>"></label>
  <label>Platform<select name="platform" autocomplete="off">
    <option value="">All platforms</option>
    <?php foreach ($platforms as $k => $name): ?><option value="<?= e($k) ?>" data-logo="<?= e(base_url('assets/logos/' . $k . '.svg')) ?>"<?= $k === $platform ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach ?>
  </select></label>
  <label>Category<select name="cat" autocomplete="off">
    <option value="">All categories</option>
    <?php foreach ($cats as $c): ?><option data-logo="<?= e(logo_url($c)) ?>"<?= $c === $cat ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach ?>
  </select></label>
  <label>Sort by<select name="sort" autocomplete="off">
    <?php foreach ($sorts as $k => $name): ?><option value="<?= e($k) ?>"<?= $k === $sort ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach ?>
  </select></label>
  <label class="check"><input type="checkbox" name="refill" value="1" autocomplete="off"<?= $refill ? ' checked' : '' ?>>Refill available</label>
  <noscript><button class="btn plain">Apply</button></noscript>
</form>
<p class="muted"><span id="serviceCount"><?= number_format(count($rows)) ?></span> <span id="serviceWord"><?= count($rows) === 1 ? 'service' : 'services' ?></span><?php if ($filtered): ?>. <a href="services.php">Clear filters</a><?php endif ?></p>

<?php if ($rows): ?>
<table class="svc-table">
  <thead><tr><th class="opt">ID</th><th>Service</th><th class="r">Per 1,000</th><th class="r opt">Min</th><th class="r opt">Max</th><th></th></tr></thead>
  <?php foreach ($groups as $c => $list): ?>
  <tbody>
    <?php if ($grouped): ?><tr class="cat"><th colspan="6" scope="rowgroup"><?= e($c) ?></th></tr><?php endif ?>
    <?php foreach ($list as $s): ?>
    <tr data-search="<?= e((int)$s['id'] . ' ' . $s['name'] . ' ' . $s['category']) ?>">
      <td class="opt muted"><?= (int)$s['id'] ?></td>
      <td><a class="plain-link" href="<?= e(base_url('service.php?id=' . (int)$s['id'])) ?>"><?= service_label($s['name'], $s['category']) ?></a><?= $s['refill'] ? ' <small class="muted">Refill available</small>' : '' ?></td>
      <td class="r"><?= rate_money($s['rate']) ?></td>
      <td class="r opt"><?= number_format((int)$s['min']) ?></td>
      <td class="r opt"><?= number_format((int)$s['max']) ?></td>
      <td class="r"><a href="<?= e(base_url('order.php?service=' . (int)$s['id'])) ?>" aria-label="Order <?= e($s['name']) ?>">Order</a></td>
    </tr>
    <?php endforeach ?>
  </tbody>
  <?php endforeach ?>
</table>
<?php endif ?>
<p id="noMatch" class="muted"<?= $rows ? ' hidden' : '' ?>>No services match. <a href="services.php">Show all services</a></p>
<?php endif ?>
<?php page_footer();
