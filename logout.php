<?php
require __DIR__ . '/lib/bootstrap.php';
$_SESSION = [];
session_destroy();
header('Location: ' . base_url('index.php'));
