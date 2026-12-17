<?php
require __DIR__ . '/lib/bootstrap.php';
page_header('How it works', 'how');
?>
<h1>How it works</h1>
<p class="text">From creating an account to a finished order, this is what happens at each step.</p>

<section class="part">
  <h2>1. Create an account</h2>
  <p class="text">Sign in with your Google account. Your account here is created the first time, so there is no new password to remember. Your account holds your balance, your orders and your support tickets. We never ask for the password of a social media account.</p>
</section>
<section class="part">
  <h2>2. Add funds</h2>
  <p class="text">Orders are paid from your balance. Open <a href="<?= e(base_url('funds.php')) ?>">Add funds</a> to see how you can pay. Crypto payments are detected automatically, and the amount is added once your payment is confirmed. Every payment, charge and refund is listed on the same page.</p>
</section>
<section class="part">
  <h2>3. Choose a service</h2>
  <div class="text"><p>Start from a <a href="<?= e(base_url('platforms.php')) ?>">platform</a> or search <a href="<?= e(base_url('services.php')) ?>">all services</a>. Before you order, look at:</p>
    <ul><li>the price per 1,000 and the total for your quantity</li><li>the smallest and largest order the service accepts</li><li>whether refills are available if the count drops later</li></ul></div>
</section>
<section class="part">
  <h2>4. Place the order</h2>
  <p class="text">Paste the link, enter the quantity and check the total. The charge is taken from your balance when you place the order. If it can't be placed, the charge goes straight back.</p>
</section>
<section class="part" id="statuses">
  <h2>5. Follow the status</h2>
  <dl class="terms">
    <?php foreach (['Pending', 'In progress', 'Processing', 'Completed', 'Partial', 'Canceled'] as $s): ?>
      <div><dt><?= status_badge($s) ?></dt><dd><?= e(status_help($s)) ?></dd></div>
    <?php endforeach ?>
  </dl>
</section>
<section class="part">
  <h2>6. If something goes wrong</h2>
  <p class="text">Refunds for canceled and partial orders go to your balance automatically. The <a href="<?= e(base_url('refunds.php')) ?>">refund policy</a> has the details. For anything else, <a href="<?= e(base_url('support.php')) ?>">open a support ticket</a>.</p>
</section>
<?php page_footer();
