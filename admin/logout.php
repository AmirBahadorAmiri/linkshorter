<?php

require '../tools/bootstrap.php';
require '../tools/auth.php';

session_boot();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
    admin_logout();
}

header('Location: login.php');
exit;
