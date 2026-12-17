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
const PER_PAGE = 100;
const PER_PLATFORM = 100; // most services listed for one platform, until someone searches or picks a category

// Choices for the two dropdowns; picking a platform narrows the categories.
$platforms = array_map(fn($p) => $p['name'], platforms());
natcasesort($platforms);
if (!isset($platforms[$platform])) $platform = '';
$cats = cached('categories-' . $platform, function () use ($platform) {
    $st = db()->prepare('SELECT category FROM services WHERE enabled = 1' . ($platform !== '' ? ' AND platform = ?' : '') . ' GROUP BY category');
    $st->execute($platform !== '' ? [$platform] : []);
    $cats = array_map('strval', $st->fetchAll(PDO::FETCH_COLUMN));
    natcasesort($cats);
    return array_combine($cats, array_map('logo_url', $cats)); // name => logo
});
if (!isset($cats[$cat])) $cat = '';

$where = ['1']; $args = [];
if ($platform !== '') { $where[] = 'platform = ?'; $args[] = $platform; }
if ($cat !== '') { $where[] = 'category = ?'; $args[] = $cat; }
if ($refill) $where[] = 'refill = 1';
foreach (array_slice(preg_split('/\s+/', $q, -1, PREG_SPLIT_NO_EMPTY), 0, 10) as $word) {
    $where[] = "id || ' ' || name || ' ' || category LIKE ? ESCAPE '\\'";
    $args[] = '%' . addcslashes($word, '%_\\') . '%';
}
$where = implode(' AND ', $where);
$list = function () use ($where, $args, $q, $cat, $orderBy, $sort, $get) {
    $total = count_services($where, $args);
    $short = $q === '' && $cat === '';
    $listed = $total;
    if ($short) {
        $st = db()->prepare('SELECT SUM(MIN(n, ' . PER_PLATFORM . ")) FROM (SELECT COUNT(*) n FROM services WHERE enabled = 1 AND ($where) GROUP BY platform)");
        $st->execute($args);
        $listed = (int)$st->fetchColumn();
    }
    $pages = max(1, (int)ceil($listed / PER_PAGE));
    $page = min($pages, max(1, (int)$get('page')));
    $grouped = $sort === '' || $sort === 'cat-low';
    // Which ones are listed: the first by the chosen order, or else the cheapest of every kind in turn (followers, likes, views...).
    $pick = $grouped ? 'kind_n, rate, id' : $orderBy;
    if ($grouped) $orderBy = "platform = '', size DESC, platform, $orderBy";
    $st = db()->prepare("WITH found AS (SELECT *, COALESCE(custom_rate, ROUND(provider_rate * CAST(? AS REAL), 4)) rate FROM services WHERE enabled = 1 AND ($where)),
        counted AS (SELECT *, ROW_NUMBER() OVER (PARTITION BY platform, kind ORDER BY rate, id) kind_n, COUNT(*) OVER (PARTITION BY platform) size FROM found),
        ranked AS (SELECT *, ROW_NUMBER() OVER (PARTITION BY platform ORDER BY $pick) n FROM counted)
        SELECT * FROM ranked WHERE n <= ? ORDER BY $orderBy LIMIT " . PER_PAGE . ' OFFSET ' . ($page - 1) * PER_PAGE);
    $st->bindValue(1, (float)setting('markup', cfg('default_markup')));
    foreach ($args as $i => $a) $st->bindValue($i + 2, $a);
    $st->bindValue(count($args) + 2, $short ? PER_PLATFORM : PHP_INT_MAX, PDO::PARAM_INT);
    $st->execute();
    $rows = $st->fetchAll();
    return [$total, $listed, $pages, $page, $rows, $grouped];
};
[$total, $listed, $pages, $page, $rows, $grouped] = $q === ''
    ? cached('list-' . md5(json_encode([$platform, $cat, $refill, $sort, min(200, max(1, (int)$get('page')))])), $list) : $list();
$groups = [];
foreach ($rows as $s) $groups[$grouped ? $s['platform'] . '|' . $s['category'] : ''][] = $s;
$filters = array_filter(['q' => $q, 'platform' => $platform, 'cat' => $cat, 'sort' => $sort, 'refill' => $refill ? '1' : ''], 'strlen');
$turn = fn(int $n, string $text): string => $n < 1 || $n > $pages ? '<span class="muted">' . $text . '</span>'
    : '<a data-turn href="' . e(base_url('services.php?' . http_build_query($filters + ['page' => $n]))) . '">' . $text . '</a>';
page_header('Services', 'services');
?>
<h1>Services</h1>
<?php if (!$platforms && !$cats): ?><p class="muted">No services are available yet.</p><?php else: ?>
<form class="sorter" id="serviceFilters">
  <label>Search<input id="tableSearch" name="q" type="search" value="<?= e($q) ?>" autocomplete="off"></label>
  <label>Platform<select name="platform" autocomplete="off">
    <option value="">All platforms</option>
    <?php foreach ($platforms as $k => $name): ?><option value="<?= e($k) ?>" data-logo="<?= e(base_url('assets/logos/' . $k . '.svg')) ?>"<?= $k === $platform ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach ?>
  </select></label>
  <label>Category<select name="cat" autocomplete="off">
    <option value="">All categories</option>
    <?php foreach ($cats as $c => $logo): ?><option data-logo="<?= e($logo) ?>"<?= $c === $cat ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach ?>
  </select></label>
  <label>Sort by<select name="sort" autocomplete="off">
    <?php foreach ($sorts as $k => $name): ?><option value="<?= e($k) ?>"<?= $k === $sort ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach ?>
  </select></label>
  <label class="check"><input type="checkbox" name="refill" value="1" autocomplete="off"<?= $refill ? ' checked' : '' ?>>Refill available</label>
  <noscript><button class="btn plain">Apply</button></noscript>
</form>
<div id="results">
<?php if ($rows): ?>
<p class="muted" role="status"><?= number_format($total) ?> <?= $total === 1 ? 'service' : 'services' ?><?php if ($filters): ?>. <a href="<?= e(base_url('services.php')) ?>">Clear filters</a><?php endif ?><?php if ($listed < $total): ?><br><?= $platform !== '' ? 'Showing ' . $listed . ' of them.' : 'Showing up to ' . PER_PLATFORM . ' for each platform.' ?> Search or pick a category to see the rest.<?php endif ?></p>
<table class="svc-table">
  <thead><tr><th class="opt">ID</th><th>Service</th><th class="r">Per 1,000</th><th class="r opt">Min</th><th class="r opt">Max</th><th></th></tr></thead>
  <?php foreach ($groups as $list): ?>
  <tbody>
    <?php if ($grouped): ?><tr class="cat"><th colspan="6" scope="rowgroup"><?= e($list[0]['category']) ?></th></tr><?php endif ?>
    <?php foreach ($list as $s): ?>
    <tr>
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
<?php if ($pages > 1): ?>
<nav class="pager" aria-label="Pages"><?= $turn($page - 1, 'Previous') ?> <span>Page <?= number_format($page) ?> of <?= number_format($pages) ?></span> <?= $turn($page + 1, 'Next') ?></nav>
<?php endif ?>
<?php else: ?>
<p class="muted" role="status">No services match. <a href="<?= e(base_url('services.php')) ?>">Show all services</a></p>
<?php endif ?>
</div>
<?php endif ?>
<?php page_footer();
