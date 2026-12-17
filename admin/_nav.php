<nav class="subnav" aria-label="Admin">
  <?php $here = basename($_SERVER['SCRIPT_NAME']);
  if ($here === 'ticket.php') $here = 'tickets.php';
  $waiting = open_ticket_count();
  foreach (['index.php' => 'Overview', 'services.php' => 'Services', 'orders.php' => 'Orders',
            'users.php' => 'Users & funds', 'deposits.php' => 'Crypto', 'tickets.php' => 'Support' . ($waiting ? " ($waiting)" : ''), 'settings.php' => 'Settings'] as $f => $label): ?>
    <a href="<?= e(base_url('admin/' . $f)) ?>"<?= $here === $f ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
  <?php endforeach ?>
</nav>
