<?php
require __DIR__ . '/../lib/bootstrap.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $do = $_POST['do'] ?? '';
    try {
        if ($do === 'sync') {
            $n = sync_services();
            flash('success', "Synced $n services from SMMTurk.");
        } elseif ($do === 'save') {
            $st = $pdo->prepare('UPDATE services SET enabled=?, custom_rate=? WHERE id=?');
            $pdo->beginTransaction();
            foreach ((array)($_POST['rows'] ?? []) as $id => $r) {
                $rate = trim((string)($r['rate'] ?? ''));
                $st->execute([!empty($r['enabled']) ? 1 : 0, $rate === '' ? null : (float)$rate, (int)$id]);
            }
            $pdo->commit();
            flash('success', 'Services saved.');
        } elseif ($do === 'bulk') {
            $cat = $_POST['category'] ?? '';
            $on  = $_POST['state'] === 'on' ? 1 : 0;
            $pdo->prepare('UPDATE services SET enabled=? WHERE category=?')->execute([$on, $cat]);
            flash('success', ($on ? 'Enabled' : 'Disabled') . " all services in “{$cat}”.");
        }
    } catch (Throwable $e) { flash('error', $e->getMessage()); }
    redirect('services.php?' . http_build_query(['q' => $_POST['q'] ?? '', 'cat' => $_POST['cat'] ?? '']));
}

$q = trim($_GET['q'] ?? ''); $cat = $_GET['cat'] ?? '';
$sql = 'SELECT * FROM services WHERE 1'; $args = [];
if ($q !== '')   { $sql .= ' AND (name LIKE ? OR id = ?)'; $args[] = "%$q%"; $args[] = (int)$q; }
if ($cat !== '') { $sql .= ' AND category = ?'; $args[] = $cat; }
$sql .= ' ORDER BY category, id LIMIT 500';
$st = $pdo->prepare($sql); $st->execute($args); $rows = $st->fetchAll();
$cats = $pdo->query('SELECT DISTINCT category FROM services ORDER BY category')->fetchAll(PDO::FETCH_COLUMN);
$markup = (float)setting('markup', cfg('default_markup'));
page_header('Admin · Services', 'admin');
require __DIR__ . '/_nav.php';
?>
<div>
  <div class="row-between">
    <h1>Services</h1>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="sync">
      <button class="btn plain">Sync from SMMTurk</button></form>
  </div>
  <p class="muted">Last sync: <?= e(setting('last_sync', 'never')) ?>. Leave “Your price” empty to use the default markup (×<?= e($markup) ?>), which you can change in <a href="settings.php">Settings</a>.</p>

  <form method="get" class="filters">
    <input name="q" value="<?= e($q) ?>" placeholder="Search name or ID">
    <select name="cat"><option value="">All categories</option>
      <?php foreach ($cats as $c): ?><option data-logo="<?= e(logo_url($c)) ?>"<?= $c === $cat ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach ?>
    </select>
    <button class="btn plain">Filter</button>
  </form>

  <?php if ($cat !== ''): ?>
  <form method="post" class="filters">
    <?= csrf_field() ?><input type="hidden" name="do" value="bulk"><input type="hidden" name="category" value="<?= e($cat) ?>">
    <input type="hidden" name="cat" value="<?= e($cat) ?>">
    <button class="btn plain" name="state" value="on">Enable whole category</button>
    <button class="btn plain" name="state" value="off">Disable whole category</button>
  </form>
  <?php endif ?>

  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="do" value="save">
    <input type="hidden" name="q" value="<?= e($q) ?>"><input type="hidden" name="cat" value="<?= e($cat) ?>">
    <div class="table-wrap"><table>
      <thead><tr><th>On</th><th>ID</th><th>Service</th><th>Category</th><th class="r">SMMTurk / 1,000</th><th>Your price / 1,000</th><th class="r">Profit</th><th class="r">Min–max</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $s): $sell = service_rate($s); ?>
        <tr>
          <td><input type="hidden" name="rows[<?= (int)$s['id'] ?>][enabled]" value="0">
              <input type="checkbox" name="rows[<?= (int)$s['id'] ?>][enabled]" value="1"<?= $s['enabled'] ? ' checked' : '' ?>></td>
          <td><?= (int)$s['id'] ?></td>
          <td><?= service_label($s['name'], $s['category']) ?></td>
          <td class="muted"><?= e($s['category']) ?></td>
          <td class="r"><?= money($s['provider_rate']) ?></td>
          <td><input class="rate" name="rows[<?= (int)$s['id'] ?>][rate]" value="<?= e($s['custom_rate'] ?? '') ?>" placeholder="<?= e(number_format($sell, 4, '.', '')) ?>"></td>
          <td class="r <?= $sell >= $s['provider_rate'] ? 'pos' : 'neg' ?>"><?= money($sell - $s['provider_rate']) ?></td>
          <td class="r"><?= number_format((int)$s['min']) ?>–<?= number_format((int)$s['max']) ?></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table></div>
    <?php if ($rows): ?><button class="btn" style="margin-top:20px">Save changes</button><?php else: ?><p class="muted">No services. Press “Sync from SMMTurk”.</p><?php endif ?>
  </form>
</div>
<?php page_footer();
