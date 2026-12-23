<?php
/**
 * Example database configuration.
 * Copy to config/database.php and update with your local/server credentials.
 */
if (!defined('HOST')) {
    define('HOST', 'localhost');
    define('USER', 'root');
    define('PASSWORD', '');
    define('DATABASE', 'todolist_app');

    define('SECURE', false);
}

mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = new mysqli(HOST, USER, PASSWORD, DATABASE);
if ($mysqli->connect_error) {
    error_log('Admin DB connection failed: ' . $mysqli->connect_error);
}
$mysqli->set_charset('utf8mb4');
