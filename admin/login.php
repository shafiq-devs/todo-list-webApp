<?php
require_once dirname(__DIR__) . '/core/bootstrap.php';
sec_session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (login_check($mysqli) === true) {
    header('Location: todos');
    exit;
}

$qs = isset($_GET['error']) ? '?error=' . urlencode((string)$_GET['error']) : '';
header('Location: ' . app_root_url($qs));
exit;
