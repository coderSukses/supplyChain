<?php
require_once __DIR__ . '/includes/functions.php';
if (user()) log_aktivitas('Logout');
$_SESSION = [];
session_destroy();
redirect('login.php');
