<?php
require __DIR__ . '/lib/bootstrap.php';
$site = e(cfg('site_name'));
page_header('Terms of service', 'terms');
?>
<div class="text">
  <h1>Terms of service</h1>
  <p>By using <?= $site ?> you agree to these terms.</p>
  <h2>Your account</h2>
  <p>You sign in with your Google account, so keep it secure and don't share it. You are responsible for the orders placed from it.</p>
  <h2>What you can order for</h2>
  <p>Only order for accounts and content that you own or have permission to promote. Don't use the service for anything illegal, for content that is hateful or sexualizes minors, to harass someone, or to mislead people in a way that causes harm.</p>
  <h2>Social network rules</h2>
  <p>We are not connected to or approved by any of the social networks named on this site. Most of them don't allow paid engagement, and they may remove it or restrict an account that uses it. You decide whether to accept that risk.</p>
  <h2>Orders and delivery</h2>
  <p>Delivery times are estimates. We can't promise that counts will stay the same after delivery, or that an order will bring more sales, reach or income. You can't edit an order after placing it.</p>
  <h2>Prices and payments</h2>
  <p>Prices can change, but an order is charged at the price shown when you place it. Orders are paid from your account balance. See the <a href="<?= e(base_url('refunds.php')) ?>">refund policy</a> for what happens when an order isn't delivered.</p>
  <h2>Closing accounts</h2>
  <p>You can ask us to close your account at any time. We may suspend an account that breaks these terms or uses a payment method without permission.</p>
  <h2>Changes</h2>
  <p>We may update these terms. The current version is always on this page. Questions? <a href="<?= e(base_url('support.php')) ?>">Open a support ticket</a>.</p>
</div>
<?php page_footer();
