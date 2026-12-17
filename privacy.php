<?php
require __DIR__ . '/lib/bootstrap.php';
$site = e(cfg('site_name'));
$contact = trim((string)setting('support_contact', ''));
page_header('Privacy policy', 'privacy');
?>
<div class="text">
  <h1>Privacy policy</h1>
  <p>This page explains what information <?= $site ?> keeps about you and what it is used for.</p>

  <h2>What we keep</h2>
  <ul>
    <li>Your name, email address and Google account ID.</li>
    <li>Your orders: the service, the link or username you enter, any comments you submit, the quantity and the price.</li>
    <li>Messages you send in support tickets, and the services you save.</li>
    <li>Your balance and a record of payments, charges and refunds.</li>
  </ul>

  <h2>Signing in with Google</h2>
  <p>When you sign in with Google, we receive your name, email address and Google account ID. We use them only to create your account and sign you in. We don't get your Google password or access to your Gmail, files or contacts, and we don't sell this information or use it for advertising.</p>

  <h2>Who we share it with</h2>
  <p>The link or username, quantity and any comments in an order are shared with service providers who help us deliver it. Your name, email address and balance are not part of that. If you pay with crypto, a payment processor handles the payment address and the transaction. It doesn't get your name or email address. Crypto transactions are public on their blockchain. Our hosting provider stores the website's data for us.</p>

  <h2>Cookies</h2>
  <p>We use one cookie to keep you signed in and protect forms. We don't use advertising or tracking cookies.</p>

  <h2>How long we keep it, and your choices</h2>
  <p>We keep your information while you have an account. You can change your name on the Account page. To get a copy of your information or ask us to delete it, <?= $contact !== '' ? 'contact us at ' . contact_html($contact) . '.' : 'contact us.' ?> We may need to keep payment records where the law requires it.</p>
</div>
<?php page_footer();
