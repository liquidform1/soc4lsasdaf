<?php
require __DIR__ . '/../lib/bootstrap.php';
require_admin();
$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    if (($_POST['do'] ?? '') === 'funds') {
        $amt = round((float)($_POST['amount'] ?? 0), 2);
        $note = trim($_POST['note'] ?? '') ?: ($amt >= 0 ? 'Deposit' : 'Balance adjustment');
        if ($amt != 0.0) {
            $pdo->beginTransaction();
            ledger($id, $amt, $amt > 0 ? 'deposit' : 'adjust', $note);
            $pdo->commit();
            flash('success', ($amt > 0 ? 'Added ' : 'Removed ') . money(abs($amt)) . '.');
        }
    }
    redirect('users.php');
}

$q = trim($_GET['q'] ?? '');
$st = $pdo->prepare("SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id=u.id) n_orders,
                     (SELECT COALESCE(SUM(charge-refunded),0) FROM orders WHERE user_id=u.id AND status<>'Failed') spent
                     FROM users u WHERE email LIKE ? OR name LIKE ? ORDER BY id DESC LIMIT 300");
$st->execute(["%$q%", "%$q%"]);
$users = $st->fetchAll();
page_header('Admin · Users', 'admin');
require __DIR__ . '/_nav.php';
?>
<div>
  <h1>Users &amp; funds</h1>
  <p class="muted">When a customer pays you, find them here and add the amount to their balance. Use a negative number to remove funds.</p>
  <form class="filters"><input name="q" value="<?= e($q) ?>" placeholder="Search email or name"><button class="btn plain">Search</button></form>
  <div class="table-wrap"><table>
    <thead><tr><th>ID</th><th>User</th><th>Joined</th><th class="r">Orders</th><th class="r">Spent</th><th class="r">Balance</th><th>Add / remove funds</th></tr></thead>
    <tbody><?php foreach ($users as $u): ?>
      <tr>
        <td><?= (int)$u['id'] ?></td>
        <td><?= e($u['name']) ?><br><small class="muted"><?= e($u['email']) ?></small><?= is_admin_account($u) ? ' <small class="muted">(admin)</small>' : '' ?></td>
        <td class="nowrap"><?= e(substr($u['created_at'], 0, 10)) ?></td>
        <td class="r"><?= (int)$u['n_orders'] ?></td><td class="r"><?= money($u['spent']) ?></td>
        <td class="r"><b><?= money($u['balance']) ?></b></td>
        <td><form method="post" class="inline funds"><?= csrf_field() ?><input type="hidden" name="do" value="funds">
            <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
            <input type="number" step="0.01" name="amount" placeholder="10.00" aria-label="Amount" required>
            <input name="note" placeholder="Note (optional)" aria-label="Note">
            <button class="link-btn">Apply</button></form></td>
      </tr>
    <?php endforeach ?></tbody>
  </table></div>
</div>
<?php page_footer();
