<?php
/**
 * Central application bootstrapper with class autoloader.
 */
if (!defined('BOOTSTRAP_LOADED')) {
    define('BOOTSTRAP_LOADED', true);
    ob_start();

    require_once dirname(__DIR__) . '/config/app.php';
    require_once CONFIG_PATH . '/database.php';
    require_once CORE_PATH . '/Helpers.php';
    require_once CORE_PATH . '/Auth.php';
    require_once CORE_PATH . '/Router.php';

    spl_autoload_register(function ($className) {
        $safeClass = basename(str_replace('\\', '/', $className));
        $file = CLASSES_PATH . '/' . $safeClass . '.php';
        if (is_file($file)) {
            require_once $file;
        }
    });
}
