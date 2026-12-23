<?php
require_once dirname(__DIR__) . '/core/bootstrap.php';
sec_session_start();

clear_remember_token($mysqli);

$_SESSION = array();
$params = session_get_cookie_params();

setcookie(
    session_name(),
    '',
    time() - 42000,
    $params['path'],
    $params['domain'],
    $params['secure'],
    $params['httponly']
);

session_destroy();
header('Location: ' . app_root_url('?logged_out=1'));
exit();
