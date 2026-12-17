<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_login();
$uid = (int)$user['id'];
$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM tickets WHERE id=? AND user_id=?');
$st->execute([$id, $uid]);
$t = $st->fetch();
if (!$t) { flash('error', 'That ticket was not found.'); redirect(base_url('support.php')); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $sent = false;
    if (($_POST['do'] ?? '') === 'close') {
        db()->prepare("UPDATE tickets SET status='Closed', updated_at=CURRENT_TIMESTAMP WHERE id=?")->execute([$id]);
        flash('success', 'Ticket closed.');
        $sent = true;
    } elseif (($body = ticket_body()) !== null) {
        $sent = with_cooldown(fn() => message_wait($uid), 'You are sending messages too quickly. Please wait %s.',
            fn() => ticket_post($id, $uid, false, $body));
        if ($sent) flash('success', 'Message sent.');
    }
    // After an error the page is shown again with the message still in the box.
    if ($sent) redirect(base_url('ticket.php?id=' . $id));
}
page_header('Ticket #' . $id, 'support');
?>
<p><a href="<?= e(base_url('support.php')) ?>">Back to support</a></p>
<h1><?= e($t['subject']) ?></h1>
<p class="muted">Ticket #<?= $id ?>, <?= e($t['topic']) ?><?php if ($t['order_id']): ?>, <a href="<?= e(base_url('order-details.php?id=' . order_code((int)$t['order_id']))) ?>">order #<?= e(order_code((int)$t['order_id'])) ?></a><?php endif ?>. <?= status_badge($t['status']) ?></p>
<?= ticket_thread($id, false) ?>
<form method="post" class="text">
  <?= csrf_field() ?>
  <label><?= $t['status'] === 'Closed' ? 'Reply to open this ticket again' : 'Reply' ?><textarea name="body" rows="5" maxlength="<?= TICKET_MAX ?>" required><?= e(is_string($_POST['body'] ?? null) ? $_POST['body'] : '') ?></textarea></label>
  <button class="btn">Send</button>
  <?php if ($t['status'] !== 'Closed'): ?><button class="btn plain" name="do" value="close" formnovalidate>Close ticket</button><?php endif ?>
</form>
<?php page_footer();
