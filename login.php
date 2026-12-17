<?php
require __DIR__ . '/lib/bootstrap.php';
if (current_user()) redirect(base_url('order.php'));
page_header('Sign in', 'login');
?>
<div class="narrow">
  <h1>Sign in</h1>
  <p>Use your Google account. If you're new here, your account is created the first time you sign in.</p>
  <?= google_button() ?>
  <p class="muted" style="margin-top:24px">By signing in you agree to the <a href="<?= e(base_url('terms.php')) ?>">terms of service</a> and <a href="<?= e(base_url('privacy.php')) ?>">privacy policy</a>.</p>
</div>
<?php page_footer();
