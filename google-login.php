<?php
// Sends the visitor to Google.
require __DIR__ . '/lib/bootstrap.php';
if (!google_enabled()) redirect(base_url('login.php'));
if (current_user()) redirect(base_url('order.php'));
redirect(google_start());
