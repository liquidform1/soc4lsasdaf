<?php
// Google sends the visitor back here after they choose an account.
require __DIR__ . '/lib/bootstrap.php';
if (!google_enabled()) redirect(base_url('login.php'));

$attempt = $_SESSION['google'] ?? null;
unset($_SESSION['google']); // each attempt works once
$get = fn(string $k): string => is_string($_GET[$k] ?? null) ? $_GET[$k] : '';

try {
    if (!$attempt || time() - $attempt['time'] > 900 || !hash_equals($attempt['state'], $get('state'))) {
        throw new GoogleSignInError('The Google sign-in expired. Please try again.');
    }
    if ($get('error') === 'access_denied') throw new GoogleSignInError('Google sign-in was canceled.');
    if ($get('code') === '') throw new RuntimeException('Google callback error: ' . $get('error'));

    $isNewAdmin = sign_in_google(google_identity($get('code'), $attempt));
    redirect($isNewAdmin ? base_url('admin/index.php') : after_login());
} catch (GoogleSignInError $e) {
    flash('error', $e->getMessage());
} catch (Throwable $e) {
    error_log('Google sign-in: ' . $e->getMessage());
    flash('error', 'Google sign-in did not work. Please try again.');
}
redirect(base_url('login.php'));
