<?php
require_once dirname(__DIR__) . '/core/bootstrap.php';
testing_loggin();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$route = current_route();
$authUser = get_auth_user();
$siteSetting = get_site_settings();
$pageTitle = $siteSetting['site_name'] ?: 'Admin Starter';
$pageStyles = '';
$pageScripts = '';

ob_start();
Router::dispatch($route);
$content = ob_get_clean();

include LAYOUT_PATH . '/main.php';
