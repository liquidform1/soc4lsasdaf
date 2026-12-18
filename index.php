<?php
require __DIR__ . '/lib/bootstrap.php';
$calc = cached('home-calculator', 'follower_services');
$platforms = platforms();
$youtube = cached('compare-youtube', fn() => price_compare(platform_services('youtube')));

$site = e(cfg('site_name'));
$u = current_user();
page_header('Social media services', 'home');
?>
<section class="intro">
  <div>
    <h1>Buy followers, likes and views</h1>
    <p>For Instagram, TikTok, YouTube and a bunch of other sites. Paste your link, pick an amount, done.</p>
    <?php if ($u): ?>
      <a class="btn" href="<?= e(base_url('order.php')) ?>">New order</a>
      <a href="<?= e(base_url('orders.php')) ?>">My orders</a>
    <?php else: ?>
      <a class="btn" href="<?= e(base_url('login.php')) ?>">Sign in with Google</a>
      <a href="<?= e(base_url('services.php')) ?>">See all prices</a>
    <?php endif ?>
    <img class="banner" src="<?= e(base_url('assets/banner.webp')) ?>" alt="" width="1120" height="630" loading="lazy">
  </div>
  <?php if ($calc): ?>
  <form class="calc" id="calc" action="<?= e(base_url('order.php')) ?>">
    <h2>Price calculator</h2>
    <label>Platform<select name="service" id="calcService">
      <?php foreach ($calc as $k => $c): ?>
        <option value="<?= (int)$c['id'] ?>" data-rate="<?= e($c['rate']) ?>" data-min="<?= (int)$c['min'] ?>" data-max="<?= (int)$c['max'] ?>" data-name="<?= e($c['name']) ?>" data-logo="<?= e(base_url('assets/logos/' . $k . '.svg')) ?>"><?= e($c['label']) ?></option>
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
    <p class="muted">Type an amount and see what it costs.</p>
    <a href="<?= e(base_url('platform.php?p=youtube')) ?>">All YouTube services</a></div>
  <?= $youtube ?>
</section>
<?php endif ?>

<section class="part" id="how-it-works">
  <h2>How it works</h2>
  <div><ol class="steps">
    <li>Sign in with Google.</li>
    <li>Add funds to your balance.</li>
    <li>Pick a service, paste your link and type how many you want.</li>
    <li>Check My orders to see how it's going.</li>
  </ol><p class="after-table"><a href="<?= e(base_url('how-it-works.php')) ?>">More about how it works</a></p></div>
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
    <p class="after-table"><a href="<?= e(base_url('services.php')) ?>">See all services</a> <span class="muted">(<?= number_format(cached('count', 'count_services')) ?>)</span></p>
  </div>
</section>
<?php endif ?>

<section class="part" id="questions">
  <h2>Questions</h2>
  <div class="faq">
    <?php $f = faq(); foreach ([$f['Ordering']['password'], $f['Delivery']['time'], $f['Delivery']['refill'], $f['Your account']['risk']] as $qa) echo faq_item($qa) ?>
    <p class="after-table"><a href="<?= e(base_url('help.php')) ?>">More questions</a></p>
  </div>
</section>
<?php page_footer();
