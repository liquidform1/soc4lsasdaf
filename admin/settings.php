<?php
require __DIR__ . '/../lib/bootstrap.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $markup = (float)($_POST['markup'] ?? 0);
    if ($markup < 1) flash('error', 'Markup should be at least 1.00 (otherwise you sell at a loss).');
    else set_setting('markup', $markup);
    set_setting('payment_instructions', trim($_POST['payment_instructions'] ?? ''));
    set_setting('support_contact', trim($_POST['support_contact'] ?? ''));
    $value = trim($_POST['crypto_verification'] ?? '');
    if ($value !== '' && !preg_match('~^cryptapi-verification=[A-Za-z0-9_-]{8,200}$~', $value)) flash('error', 'The CryptAPI value should look like cryptapi-verification=3f9c0a…');
    else set_setting('crypto_verification', $value);
    flash('success', 'Settings saved.');
    redirect('settings.php');
}
page_header('Admin · Settings', 'admin');
require __DIR__ . '/_nav.php';
?>
<div class="narrow">
  <h1>Settings</h1>
  <form method="post">
    <?= csrf_field() ?>
    <label>Default markup (multiplier on SMMTurk's price)
      <input type="number" step="0.01" min="1" name="markup" value="<?= e(setting('markup', cfg('default_markup'))) ?>">
      <small class="muted">1.35 means you charge 35% more than SMMTurk. Per-service prices in Services override this.</small></label>
    <label>“Add funds” page instructions
      <textarea name="payment_instructions" rows="8"><?= e(setting('payment_instructions', '')) ?></textarea>
      <small class="muted">Tell customers how to pay you (PayPal, bank, crypto, etc.). You then credit them in Users &amp; funds.</small></label>
    <label>Support contact
      <input name="support_contact" value="<?= e(setting('support_contact', '')) ?>" placeholder="support@yoursite.com">
      <small class="muted">An email address or link. Shown to customers on the home page, in the footer and on orders. Leave empty to hide it.</small></label>
    <label>CryptAPI verification value
      <input name="crypto_verification" value="<?= e(setting('crypto_verification', '')) ?>" placeholder="cryptapi-verification=…">
      <small class="muted">Needed once for crypto payments. Enter <b><?= e((string)parse_url(site_url(), PHP_URL_HOST)) ?></b> at <a href="https://cryptapi.io/verify_domain/" rel="noopener">cryptapi.io/verify_domain</a>, copy the value it shows, save it here, then press Verify there under “HTTPS file”.</small></label>
    <button class="btn">Save</button>
  </form>
  <h2>Google sign-in</h2>
  <p class="muted">This is the only way to sign in. Status: <?= google_enabled() ? 'on' : 'not set up. Nobody can sign in until google_client_id and google_client_secret are in <code>config.php</code>' ?>.<br>
  Redirect address to give Google: <code><?= e(google_redirect_uri()) ?></code></p>
  <h2>API connection</h2>
  <p class="muted">Endpoint: <code><?= e(cfg('api_url')) ?></code><br>
  Key: <code><?= e(substr(cfg('api_key'), 0, 4)) ?>••••••••</code><br>
  To change these, edit <code>config.php</code>.</p>
</div>
<?php page_footer();
