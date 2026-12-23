<?php
/**
 * Application-wide path constants and runtime configuration.
 */
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', str_replace('\\', '/', dirname(__DIR__)));
    define('CONFIG_PATH', ROOT_PATH . '/config');
    define('CORE_PATH', ROOT_PATH . '/core');
    define('ADMIN_PATH', ROOT_PATH . '/admin');
    define('LAYOUT_PATH', ADMIN_PATH . '/layout');
    define('COMPONENTS_PATH', ADMIN_PATH . '/components');
    define('CLASSES_PATH', ADMIN_PATH . '/classes');
    define('PAGE_PATH', ADMIN_PATH . '/page');
    define('ACTIONS_PATH', ADMIN_PATH . '/actions');
    define('STORAGE_PATH', ROOT_PATH . '/storage');
    define('LOG_PATH', STORAGE_PATH . '/logs');
    define('UPLOADS_PATH', ROOT_PATH . '/uploads');
    define('IMAGES_PATH', ROOT_PATH . '/images');

    // Backward-compatible path aliases
    define('APP_ROOT', ADMIN_PATH);
    define('PRIVATE_PATH', PAGE_PATH);
}

date_default_timezone_set('Asia/Dhaka');

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED & ~E_USER_DEPRECATED);
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
ini_set('log_errors', '1');
if (is_dir(LOG_PATH) || @mkdir(LOG_PATH, 0775, true)) {
    ini_set('error_log', LOG_PATH . '/php_error.log');
}

$webName = 'Admin Starter';
