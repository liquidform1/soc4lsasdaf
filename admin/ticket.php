<?php
require __DIR__ . '/../lib/bootstrap.php';
$me = require_admin();
$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT t.*, u.email, u.balance FROM tickets t JOIN users u ON u.id=t.user_id WHERE t.id=?');
$st->execute([$id]);
$t = $st->fetch();
if (!$t) { flash('error', 'That ticket was not found.'); redirect(base_url('admin/tickets.php')); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['do'] ?? '') === 'close') {
        db()->prepare("UPDATE tickets SET status='Closed', updated_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$id]);
        flash('success', 'Ticket closed.');
        redirect(base_url('admin/tickets.php'));
    }
    if (($body = ticket_body()) !== null) {
        db()->beginTransaction();
        ticket_post($id, (int)$me['id'], true, $body);
        db()->commit();
        flash('success', 'Reply sent.');
    }
    redirect(base_url('admin/ticket.php?id=' . $id));
}
page_header('Admin · Ticket #' . $id, 'admin');
require __DIR__ . '/_nav.php';
?>
<h1><?= e($t['subject']) ?></h1>
<p class="muted">Ticket #<?= $id ?>, <?= e($t['topic']) ?>. <?= status_badge($t['status']) ?><br>
  <a href="users.php?<?= e(http_build_query(['q' => $t['email']])) ?>"><?= e($t['email']) ?></a>, balance <?= money($t['balance']) ?><?php if ($t['order_id']): ?>,
  <a href="orders.php?q=<?= e(order_code((int)$t['order_id'])) ?>">order #<?= e(order_code((int)$t['order_id'])) ?></a><?php endif ?></p>
<?= ticket_thread($id, true) ?>
<form method="post" class="text">
  <?= csrf_field() ?>
  <label>Reply to customer<textarea name="body" rows="5" maxlength="<?= TICKET_MAX ?>" required></textarea></label>
  <button class="btn">Send reply</button>
  <?php if ($t['status'] !== 'Closed'): ?><button class="btn plain" name="do" value="close" formnovalidate>Close ticket</button><?php endif ?>
</form>
<?php page_footer();
