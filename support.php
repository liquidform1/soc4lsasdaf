<?php
require __DIR__ . '/lib/bootstrap.php';
$user = require_login();
$uid = (int)$user['id'];
$old = ['topic' => '', 'order' => is_string($_GET['order'] ?? null) ? $_GET['order'] : '', 'subject' => '', 'body' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($old as $k => $_) $old[$k] = is_string($_POST[$k] ?? null) ? trim($_POST[$k]) : '';
    $orderId = 0;
    $owned = true;
    if ($old['order'] !== '') {
        $st = db()->prepare('SELECT id FROM orders WHERE code=? AND user_id=?'); $st->execute([strtoupper(ltrim($old['order'], '# ')), $uid]);
        $orderId = (int)$st->fetchColumn();
        $owned = $orderId > 0;
    }
    $st = db()->prepare("SELECT COUNT(*) FROM tickets WHERE user_id=? AND status<>'Closed'"); $st->execute([$uid]);
    if ((int)$st->fetchColumn() >= 10) flash('error', 'You already have 10 open tickets. Please add to one of those.');
    elseif (!in_array($old['topic'], TICKET_TOPICS, true)) flash('error', 'Choose a topic.');
    elseif ($old['subject'] === '' || strlen($old['subject']) > 150) flash('error', 'Enter a subject of up to 150 characters.');
    elseif (!$owned) flash('error', 'That order number is not one of your orders.');
    elseif (($body = ticket_body()) !== null) {
        $tid = 0;
        $sent = with_cooldown(fn() => ticket_wait($uid), 'You can open one ticket every 10 minutes. Please wait %s, or reply to a ticket you already have.',
            function () use (&$tid, $uid, $old, $orderId, $body) {
                db()->prepare('INSERT INTO tickets(user_id,topic,subject,order_id) VALUES (?,?,?,?)')->execute([$uid, $old['topic'], $old['subject'], $orderId ?: null]);
                $tid = (int)db()->lastInsertId();
                ticket_post($tid, $uid, false, $body);
            });
        if ($sent) {
            flash('success', "Ticket #$tid is open. The answer will appear on this page.");
            redirect(base_url('ticket.php?id=' . $tid));
        }
    }
}
$st = db()->prepare('SELECT * FROM tickets WHERE user_id=? ORDER BY updated_at DESC, id DESC LIMIT 100');
$st->execute([$uid]);
$tickets = $st->fetchAll();
$wait = ticket_wait($uid);
$contact = trim((string)setting('support_contact', ''));
page_header('Support', 'support');
?>
<h1>Support</h1>
<p>Many questions are answered in the <a href="<?= e(base_url('help.php')) ?>">help center</a>.<?php if ($contact !== ''): ?> You can also contact us at <?= contact_html($contact) ?>.<?php endif ?></p>

<?php if ($tickets): ?>
<section class="part">
  <h2>Your tickets</h2>
  <table>
    <thead><tr><th>Ticket</th><th>Subject</th><th class="opt">Last update</th><th>Status</th></tr></thead>
    <tbody><?php foreach ($tickets as $t): ?>
      <tr><td>#<?= (int)$t['id'] ?></td><td><a href="<?= e(base_url('ticket.php?id=' . (int)$t['id'])) ?>"><?= e($t['subject']) ?></a></td>
        <td class="opt"><?= e(substr($t['updated_at'], 0, 16)) ?></td><td><?= status_badge($t['status']) ?></td></tr>
    <?php endforeach ?></tbody>
  </table>
</section>
<?php endif ?>

<section class="part">
  <h2>Open a ticket</h2>
  <form method="post" class="narrow">
    <?= csrf_field() ?>
    <?php if ($wait): ?><p class="muted">You opened a ticket recently. You can open another in <?= wait_text($wait) ?>. To add something, reply to your ticket instead.</p><?php endif ?>
    <label>Topic<select name="topic"><?php foreach (TICKET_TOPICS as $x): ?><option<?= $x === $old['topic'] ? ' selected' : '' ?>><?= e($x) ?></option><?php endforeach ?></select></label>
    <label>Order number (optional)<input name="order" maxlength="12" autocomplete="off" value="<?= e($old['order']) ?>"></label>
    <label>Subject<input name="subject" maxlength="150" required value="<?= e($old['subject']) ?>"></label>
    <label>Message<textarea name="body" rows="6" maxlength="<?= TICKET_MAX ?>" required><?= e($old['body']) ?></textarea></label>
    <button class="btn">Send</button>
  </form>
</section>
<?php page_footer();
