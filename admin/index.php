<?php
require_once dirname(__DIR__) . '/core/bootstrap.php';
sec_session_start();

if (login_check($mysqli) === true) {
    header('Location: todos');
    exit;
}

header('Location: ' . app_root_url());
exit;
