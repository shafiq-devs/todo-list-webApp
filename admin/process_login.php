<?php
require_once dirname(__DIR__) . '/core/bootstrap.php';
sec_session_start();

$identifier = trim($_POST['email'] ?? $_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($identifier !== '' && $password !== '') {
    $result = login($identifier, $password, $mysqli);
    if ($result === true) {
        header('Location: todos');
        exit();
    }
    if ($result === 'inactive') {
        header('Location: ' . app_root_url('?error=inactive'));
        exit();
    }
    if ($result === 'locked') {
        header('Location: ' . app_root_url('?error=locked'));
        exit();
    }
}

header('Location: ' . app_root_url('?error=1'));
exit();
