<?php
require __DIR__ . '/../lib/bootstrap.php';
require_admin();
$status = in_array($_GET['status'] ?? '', ['Open', 'Answered', 'Closed'], true) ? $_GET['status'] : '';
$st = db()->prepare("SELECT t.*, u.email FROM tickets t JOIN users u ON u.id=t.user_id WHERE ?1='' OR t.status=?1
                     ORDER BY t.status='Open' DESC, t.updated_at DESC LIMIT 300");
$st->execute([$status]);
$tickets = $st->fetchAll();
page_header('Admin · Support', 'admin');
require __DIR__ . '/_nav.php';
?>
<div class="row-between">
  <h1>Support</h1>
  <form><select name="status" aria-label="Filter by status" onchange="this.form.requestSubmit()"><option value="">All tickets</option>
    <?php foreach (['Open', 'Answered', 'Closed'] as $x): ?><option<?= $x === $status ? ' selected' : '' ?>><?= $x ?></option><?php endforeach ?></select></form>
</div>
<?php if (!$tickets): ?><p class="muted">No tickets<?= $status !== '' ? ' with this status' : ' yet' ?>.</p><?php else: ?>
<div class="table-wrap"><table>
  <thead><tr><th>Ticket</th><th>Subject</th><th>Topic</th><th>Customer</th><th>Last update</th><th>Status</th></tr></thead>
  <tbody><?php foreach ($tickets as $t): ?>
    <tr><td>#<?= (int)$t['id'] ?></td><td><a href="ticket.php?id=<?= (int)$t['id'] ?>"><?= e($t['subject']) ?></a></td><td><?= e($t['topic']) ?></td>
      <td><?= e($t['email']) ?></td><td class="nowrap"><?= e(substr($t['updated_at'], 0, 16)) ?></td><td><?= status_badge($t['status']) ?></td></tr>
  <?php endforeach ?></tbody>
</table></div>
<?php endif ?>
<?php page_footer();
