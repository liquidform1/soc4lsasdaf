<?php
// Answers /.well-known/cryptapi-verification.txt with the value saved in Admin → Settings.
require __DIR__ . '/lib/bootstrap.php';
$value = (string)setting('crypto_verification', '');
if ($value === '') { http_response_code(404); exit; }
if (function_exists('apache_setenv')) apache_setenv('no-gzip', '1'); // CryptAPI needs it uncompressed
header('Content-Type: text/plain');
header('Cache-Control: no-store, no-transform');
echo $value;
