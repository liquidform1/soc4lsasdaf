<?php
require __DIR__ . '/lib/bootstrap.php';
page_header('How it works', 'how');
?>
<h1>How it works</h1>

<section class="part">
  <h2>Signing in</h2>
  <p class="text">You sign in with Google, so there's no password to make. We will never ask for the password to your Instagram, TikTok or anything else.</p>
</section>
<section class="part">
  <h2>Paying</h2>
  <p class="text">Orders come out of your balance. Top it up on the <a href="<?= e(base_url('funds.php')) ?>">Add funds</a> page. Crypto shows up by itself once it's confirmed.</p>
</section>
<section class="part">
  <h2>Ordering</h2>
  <div class="text"><p>Find something on the <a href="<?= e(base_url('services.php')) ?>">services page</a>, or pick a <a href="<?= e(base_url('platforms.php')) ?>">platform</a> first. Look at the min, the max and whether it has refills, then paste your link and type how many you want.</p>
    <p>You're charged when you place the order. If it can't go through, you get the money straight back.</p></div>
</section>
<section class="part" id="statuses">
  <h2>What the statuses mean</h2>
  <dl class="terms">
    <?php foreach (['Pending', 'In progress', 'Processing', 'Completed', 'Partial', 'Canceled'] as $s): ?>
      <div><dt><?= status_badge($s) ?></dt><dd><?= e(status_help($s)) ?></dd></div>
    <?php endforeach ?>
  </dl>
</section>
<section class="part">
  <h2>Problems</h2>
  <p class="text">Canceled and partial orders are refunded to your balance on their own (<a href="<?= e(base_url('refunds.php')) ?>">refund policy</a>). For anything else, <a href="<?= e(base_url('support.php')) ?>">open a ticket</a>.</p>
</section>
<?php page_footer();
