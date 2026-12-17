<?php
require __DIR__ . '/lib/bootstrap.php';
page_header('Refund policy', 'refunds');
?>
<div class="text">
  <h1>Refund policy</h1>
  <h2>Automatic refunds</h2>
  <p>These refunds go to your account balance without you having to ask:</p>
  <ul>
    <li><b>The order can't be placed:</b> the full charge is returned straight away.</li>
    <li><b>The order is canceled:</b> the full charge is returned.</li>
    <li><b>The order is partly delivered:</b> you get back the share that wasn't delivered. For example, if 250 of 1,000 are missing, 25% of the charge is returned.</li>
  </ul>
  <h2>When an order isn't refunded</h2>
  <ul>
    <li>The order was delivered in full.</li>
    <li>The link was wrong, or the post or profile was private, deleted or renamed while the order was running.</li>
    <li>You placed another order for the same link, here or elsewhere, before the first one finished, so the results can't be told apart.</li>
  </ul>
  <h2>If the count drops later</h2>
  <p>Services marked "Refill available" can be topped up again within the terms in the service name or description. Open a ticket with the order number. Other services don't include refills.</p>
  <h2>Money you added to your balance</h2>
  <p>If you want unused balance returned, <a href="<?= e(base_url('support.php')) ?>">open a support ticket</a> and tell us how you paid. Nothing on this page limits the rights you have under the consumer law where you live.</p>
</div>
<?php page_footer();
