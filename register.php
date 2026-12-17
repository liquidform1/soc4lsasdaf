<?php
// Accounts are created by signing in with Google. Kept so old links still work.
require __DIR__ . '/lib/bootstrap.php';
redirect(base_url('login.php'));
