<?php
/**
 * Core sanitization, validation, routing, CSRF, settings, and utility helpers.
 */

if (!function_exists('safe_num_rows')) {
    function safe_num_rows($res) {
        return ($res instanceof mysqli_result) ? mysqli_num_rows($res) : 0;
    }
}

function esc($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function h($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

function u($string) {
    return urlencode((string)$string);
}

function current_route() {
    $route = isset($_GET['route']) ? trim((string)$_GET['route'], '/') : '';
    if ($route === '' && isset($_GET['actionID'])) {
        $route = trim((string)$_GET['actionID'], '/');
    }
    return $route !== '' ? $route : 'todos';
}

function is_active($patterns, $classAttr = false) {
    $current = current_route();
    $list = is_array($patterns) ? $patterns : [$patterns];
    $matched = false;

    foreach ($list as $pattern) {
        $pattern = trim((string)$pattern, '/');
        if ($pattern === $current) {
            $matched = true;
            break;
        }
        if (substr($pattern, -2) === '/*') {
            $prefix = substr($pattern, 0, -2);
            if ($current === $prefix || strpos($current, $prefix . '/') === 0) {
                $matched = true;
                break;
            }
        }
    }

    if ($matched) {
        return $classAttr ? 'class="active"' : 'active';
    }
    return '';
}

function redirect($url) {
    header('Location: ' . $url);
    exit;
}

function app_base_path() {
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $pos = strpos($scriptName, '/admin/');
    if ($pos !== false) {
        return substr($scriptName, 0, $pos + 1);
    }
    $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    return ($dir === '' ? '/' : $dir . '/');
}

function admin_base_url() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $protocol . $host . app_base_path() . 'admin/';
}

function admin_url($path = '') {
    return admin_base_url() . ltrim((string)$path, '/');
}

function app_root_url($path = '') {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)) ? 'https://' : 'http://';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return $protocol . $host . app_base_path() . ltrim((string)$path, '/');
}

function redirect_admin($path) {
    redirect(admin_url($path));
}

function redirect_back($fallback = 'dashboard') {
    $target = !empty($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : admin_url($fallback);
    redirect($target);
}

// Flash & validation session helpers
function set_flash($type, $message) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['_flash'] = [
            'type'    => (string)$type,
            'message' => (string)$message,
        ];
    }
}

function get_flash() {
    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['_flash'])) {
        $flash = $_SESSION['_flash'];
        unset($_SESSION['_flash']);
        return $flash;
    }
    return null;
}

function set_validation_errors(array $errors, array $oldInput = []) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['_errors'] = $errors;
        if (!empty($oldInput)) {
            $_SESSION['_old'] = $oldInput;
        }
    }
}

function get_validation_errors() {
    if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['_errors'])) {
        $errors = $_SESSION['_errors'];
        unset($_SESSION['_errors']);
        return is_array($errors) ? $errors : [];
    }
    return [];
}

function old_input($key, $default = '') {
    static $cachedOld = null;
    if ($cachedOld === null) {
        if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['_old'])) {
            $cachedOld = is_array($_SESSION['_old']) ? $_SESSION['_old'] : [];
            unset($_SESSION['_old']);
        } else {
            $cachedOld = [];
        }
    }
    return array_key_exists($key, $cachedOld) ? $cachedOld[$key] : $default;
}

function render_flash() {
    $flash = get_flash();
    if ($flash && !empty($flash['message'])) {
        $isError = ($flash['type'] === 'error' || $flash['type'] === 'danger');
        $cls = $isError ? 'alert-danger' : 'alert-success';
        $icon = $isError ? 'fa-exclamation-triangle' : 'fa-check-circle';
        echo '<div class="alert ' . $cls . ' alert-dismissible" role="alert" style="position:fixed;top:64px;right:20px;z-index:9999;min-width:280px;max-width:440px;box-shadow:0 8px 24px rgba(0,0,0,0.2);">'
            . '<button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>'
            . '<i class="fa ' . $icon . '"></i> ' . esc($flash['message'])
            . '</div>';
    }
}

// Clean input helpers
function post_str($key, $default = '') {
    return isset($_POST[$key]) ? trim((string)$_POST[$key]) : $default;
}

function get_str($key, $default = '') {
    return isset($_GET[$key]) ? trim((string)$_GET[$key]) : $default;
}

function post_int($key, $default = 0) {
    return isset($_POST[$key]) ? (int)$_POST[$key] : $default;
}

function get_int($key, $default = 0) {
    return isset($_GET[$key]) ? (int)$_GET[$key] : $default;
}

// Prepared statement database helpers
function db_fetch_all($sql, $types = '', $params = []) {
    global $mysqli;
    if (!$mysqli || $mysqli->connect_error) {
        return [];
    }
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        error_log('SQL prepare error: ' . $mysqli->error);
        return [];
    }
    if ($types !== '' && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

function db_fetch_one($sql, $types = '', $params = []) {
    $rows = db_fetch_all($sql, $types, $params);
    return $rows[0] ?? null;
}

function db_execute($sql, $types = '', $params = []) {
    global $mysqli;
    if (!$mysqli || $mysqli->connect_error) {
        return false;
    }
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        error_log('SQL prepare error: ' . $mysqli->error);
        return false;
    }
    if ($types !== '' && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $ok = $stmt->execute();
    $stmt->close();
    return $ok;
}

// Site settings helper
function get_site_settings($refresh = false) {
    static $cached = null;
    if ($refresh || $cached === null) {
        $row = db_fetch_one('SELECT * FROM settings ORDER BY id ASC LIMIT 1');
        $cached = $row ?: [
            'id'          => 0,
            'site_name'   => 'Admin Starter',
            'tagline'     => 'Universal Raw PHP Admin Template',
            'logo'        => null,
            'favicon'     => null,
            'footer_text' => 'All rights reserved.',
        ];
    }
    return $cached;
}

// Upload helpers
function upload_logo_image(array $file, $prefix = 'logo') {
    if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return null;
    }
    if (($file['size'] ?? 0) > 4 * 1024 * 1024) {
        return null;
    }
    $dir = UPLOADS_PATH . '/logos';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $filename = $prefix . '_' . uniqid('', true) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
        return $filename;
    }
    return null;
}

function delete_uploaded_logo($filename) {
    if (empty($filename)) {
        return;
    }
    $safe = basename((string)$filename);
    $path = UPLOADS_PATH . '/logos/' . $safe;
    if (is_file($path)) {
        @unlink($path);
    }
}

// CSRF helpers
function csrf_token() {
    if (session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['csrf_token'])) {
        return $_SESSION['csrf_token'];
    }
    $token = bin2hex(random_bytes(24));
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['csrf_token'] = $token;
        $_SESSION['csrf_token_time'] = time();
    }
    return $token;
}

function csrf_token_tag() {
    return '<input type="hidden" name="csrf_token" value="' . esc(csrf_token()) . '">';
}

function csrf_token_is_valid() {
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($token !== '' && isset($_SESSION['csrf_token'])) {
        return hash_equals((string)$_SESSION['csrf_token'], (string)$token);
    }
    return false;
}

function require_valid_csrf() {
    if (!csrf_token_is_valid()) {
        set_flash('error', 'Security token mismatch. Please try again.');
        redirect_back('dashboard');
    }
}

function request_is_post() {
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST';
}

function humanize_label($text) {
    return ucwords(str_replace(['_', '.'], ' ', (string)$text));
}
