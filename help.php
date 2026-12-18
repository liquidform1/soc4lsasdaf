<?php
require __DIR__ . '/lib/bootstrap.php';
page_header('Help center', 'help');
?>
<div class="row-between">
  <h1>Help center</h1>
  <input id="helpSearch" type="search" class="search" placeholder="Search help" aria-label="Search help">
</div>
<?php foreach (faq() as $topic => $items): ?>
<section class="part help-topic">
  <h2><?= e($topic) ?></h2>
  <div class="faq"><?php foreach ($items as $qa) echo faq_item($qa) ?></div>
</section>
<?php endforeach ?>
<p id="helpNone" class="muted" hidden>Nothing matches your search.</p>
<section class="part">
  <h2>Still need help?</h2>
  <div><p><?= current_user() ? 'Open' : 'Sign in and open' ?> a support ticket and we'll answer in your account. Include the order number if it's about an order.</p>
    <a class="btn plain" href="<?= e(base_url('support.php')) ?>">Open a ticket</a></div>
</section>
<?php page_footer();
