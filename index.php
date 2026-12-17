<?php
require __DIR__ . '/lib/bootstrap.php';
// Cheapest ordinary service in each category, for the price calculator.
$calc = [];
foreach (catalog() as $s) if (!is_package($s) && !is_comments($s)) $calc[$s['category']] ??= $s;
ksort($calc, SORT_NATURAL | SORT_FLAG_CASE);
$platforms = platforms();
$youtube = price_compare(platform_services('youtube'));

$site = e(cfg('site_name'));
$u = current_user();
page_header('Social media services', 'home');
?>
<section class="intro">
  <div>
    <h1>Followers, likes and views for your social accounts</h1>
    <p><?= $site ?> is an online shop for social media promotion. Pick a service, paste your link and follow the order from start to finish in your account.</p>
    <?php if ($u): ?>
      <a class="btn" href="<?= e(base_url('order.php')) ?>">New order</a>
      <a href="<?= e(base_url('orders.php')) ?>">My orders</a>
    <?php else: ?>
      <a class="btn" href="<?= e(base_url('login.php')) ?>">Sign in with Google</a>
      <a href="<?= e(base_url('services.php')) ?>">See all prices</a>
    <?php endif ?>
  </div>
  <?php if ($calc): ?>
  <form class="calc" id="calc" action="<?= e(base_url('order.php')) ?>">
    <h2>Price calculator</h2>
    <label>Category<select name="service" id="calcService">
      <?php foreach ($calc as $c): ?>
        <option value="<?= (int)$c['id'] ?>" data-rate="<?= e($c['rate']) ?>" data-min="<?= (int)$c['min'] ?>" data-max="<?= (int)$c['max'] ?>" data-name="<?= e($c['name']) ?>" data-logo="<?= e(logo_url($c['category'], $c['name'])) ?>"><?= e($c['category']) ?></option>
      <?php endforeach ?>
    </select></label>
    <label>Quantity<input type="number" name="quantity" id="calcQty" value="1000" required></label>
    <div class="total"><span>Price</span><strong id="calcPrice" data-currency="<?= e(cfg('currency')) ?>" aria-live="polite">–</strong></div>
    <p class="muted" id="calcNote"></p>
    <button class="btn plain">Order this</button>
  </form>
  <?php endif ?>
</section>

<?php if ($youtube): ?>
<section class="part" id="youtube">
  <div><h2><img class="logo" src="<?= e(base_url('assets/logos/youtube.svg')) ?>" alt="" width="18" height="18">YouTube price calculator</h2>
    <p class="muted">Enter an amount to see the cheapest services that can deliver it.</p>
    <a href="<?= e(base_url('platform.php?p=youtube')) ?>">All YouTube services</a></div>
  <?= $youtube ?>
</section>
<?php endif ?>

<section class="part" id="how-it-works">
  <h2>How it works</h2>
  <div><ol class="steps">
    <li><b>Create an account.</b> Sign in with your Google account. There is no form to fill in and no new password.</li>
    <li><b>Add funds.</b> Orders are paid from your account balance. The Add funds page lists the payment methods, and your balance goes up once your payment is confirmed.</li>
    <li><b>Place an order.</b> Choose a service, paste the link to your profile or post and enter a quantity. The total is shown before you order.</li>
    <li><b>Follow the progress.</b> My orders shows the starting count, how much is left and the current status.</li>
  </ol><p class="after-table"><a href="<?= e(base_url('how-it-works.php')) ?>">Read each step in detail</a></p></div>
</section>

<?php if ($platforms): ?>
<section class="part" id="prices">
  <h2>Platforms</h2>
  <div>
    <table>
      <thead><tr><th>Platform</th><th class="r opt">Services</th><th class="r">Price per 1,000</th></tr></thead>
      <tbody>
      <?php foreach (array_slice($platforms, 0, 10, true) as $k => $p): ?>
        <tr>
          <td><a href="<?= e(base_url('platform.php?p=' . $k)) ?>"><?= service_label($p['name']) ?></a></td>
          <td class="r opt"><?= number_format($p['count']) ?></td>
          <td class="r">from <?= rate_money($p['from']) ?></td>
        </tr>
      <?php endforeach ?>
      </tbody>
    </table>
    <p class="after-table"><a href="<?= e(base_url('services.php')) ?>">See all services</a> <span class="muted">(<?= number_format(count(catalog())) ?>)</span></p>
  </div>
</section>
<?php endif ?>

<section class="part" id="questions">
  <h2>Common questions</h2>
  <div class="faq">
    <?php $f = faq(); foreach ([$f['Ordering']['password'], $f['Delivery']['time'], $f['Delivery']['partial'], $f['Delivery']['refill'], $f['Account and safety']['risk']] as $qa) echo faq_item($qa) ?>
    <p class="after-table"><a href="<?= e(base_url('help.php')) ?>">More answers in the help center</a></p>
  </div>
</section>
<?php page_footer();
