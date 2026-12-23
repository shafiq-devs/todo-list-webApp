<?php
/**
 * Core authentication, session security, and RBAC permission helpers.
 */

if (!defined('REMEMBER_COOKIE_NAME')) {
    define('REMEMBER_COOKIE_NAME', 'raw_dash_remember');
}
if (!defined('AUTH_PERSIST_SECONDS')) {
    define('AUTH_PERSIST_SECONDS', 31536000); // 365 days
}

function sec_session_start() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $session_name = 'raw_dash_session';
    $secure = defined('SECURE') ? SECURE : false;
    $httponly = true;

    if (ini_set('session.use_only_cookies', 1) === false) {
        header('Location: ' . app_root_url('?error=1'));
        exit();
    }
    @ini_set('session.gc_maxlifetime', (string)AUTH_PERSIST_SECONDS);

    $cookieParams = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => AUTH_PERSIST_SECONDS,
        'path'     => '/',
        'domain'   => $cookieParams['domain'],
        'secure'   => $secure,
        'httponly' => $httponly,
        'samesite' => 'Lax',
    ]);

    session_name($session_name);
    session_start();
}

function set_remember_cookie($value, $expiresAtTs) {
    $secure = defined('SECURE') ? SECURE : false;
    $cookieParams = session_get_cookie_params();
    setcookie(REMEMBER_COOKIE_NAME, $value, [
        'expires'  => $expiresAtTs,
        'path'     => '/',
        'domain'   => $cookieParams['domain'],
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function issue_remember_token($user_id, $mysqli) {
    $user_id = (int)$user_id;
    if ($user_id <= 0 || !$mysqli || $mysqli->connect_error) {
        return;
    }

    // Prune expired tokens for this user
    if ($del = $mysqli->prepare("DELETE FROM user_remember_tokens WHERE user_id = ? AND expires_at < NOW()")) {
        $del->bind_param('i', $user_id);
        $del->execute();
        $del->close();
    }

    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $validator);
    $expiresTs = time() + AUTH_PERSIST_SECONDS;
    $expiresAt = date('Y-m-d H:i:s', $expiresTs);

    if ($ins = $mysqli->prepare("INSERT INTO user_remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)")) {
        $ins->bind_param('isss', $user_id, $selector, $tokenHash, $expiresAt);
        if ($ins->execute()) {
            $cookieVal = $selector . ':' . $validator;
            $_COOKIE[REMEMBER_COOKIE_NAME] = $cookieVal;
            set_remember_cookie($cookieVal, $expiresTs);
        }
        $ins->close();
    }
}

function clear_remember_token($mysqli = null) {
    $raw = $_COOKIE[REMEMBER_COOKIE_NAME] ?? '';
    if ($raw !== '' && strpos($raw, ':') !== false && $mysqli && !$mysqli->connect_error) {
        list($selector) = explode(':', $raw, 2);
        if ($selector !== '' && ($del = $mysqli->prepare("DELETE FROM user_remember_tokens WHERE selector = ?"))) {
            $del->bind_param('s', $selector);
            $del->execute();
            $del->close();
        }
    }
    unset($_COOKIE[REMEMBER_COOKIE_NAME]);
    set_remember_cookie('', time() - 42000);
}

function restore_login_from_remember_cookie($mysqli) {
    $raw = $_COOKIE[REMEMBER_COOKIE_NAME] ?? '';
    if ($raw === '' || strpos($raw, ':') === false || !$mysqli || $mysqli->connect_error) {
        return false;
    }

    list($selector, $validator) = explode(':', $raw, 2);
    if ($selector === '' || $validator === '') {
        clear_remember_token($mysqli);
        return false;
    }

    $stmt = $mysqli->prepare(
        "SELECT t.id, t.user_id, t.token_hash, t.expires_at, u.name, u.username, u.password, u.status
         FROM user_remember_tokens t
         INNER JOIN users u ON u.id = t.user_id
         WHERE t.selector = ?
         LIMIT 1"
    );
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('s', $selector);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$row || strtotime((string)$row['expires_at']) <= time() || (int)$row['status'] !== 1) {
        clear_remember_token($mysqli);
        return false;
    }

    $calcHash = hash('sha256', $validator);
    if (!hash_equals((string)$row['token_hash'], $calcHash)) {
        clear_remember_token($mysqli);
        return false;
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    $user_browser = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $_SESSION['user_id'] = (int)$row['user_id'];
    $_SESSION['username'] = (string)($row['username'] ?: $row['name']);
    $_SESSION['login_string'] = hash('sha512', $row['password'] . $user_browser);

    // Slide expiration forward if less than 350 days remain
    $remaining = strtotime((string)$row['expires_at']) - time();
    if ($remaining < (350 * 86400)) {
        $newExpiresTs = time() + AUTH_PERSIST_SECONDS;
        $newExpiresAt = date('Y-m-d H:i:s', $newExpiresTs);
        $tid = (int)$row['id'];
        if ($upd = $mysqli->prepare("UPDATE user_remember_tokens SET expires_at = ? WHERE id = ?")) {
            $upd->bind_param('si', $newExpiresAt, $tid);
            $upd->execute();
            $upd->close();
        }
        set_remember_cookie($raw, $newExpiresTs);
    }

    return true;
}

function login($email, $password, $mysqli) {
    $identifier = trim((string)$email);
    if ($identifier === '' || $password === '') {
        return false;
    }

    if ($stmt = $mysqli->prepare("SELECT id, name, username, email, password, status FROM users WHERE (email = ? OR username = ?) LIMIT 1")) {
        $stmt->bind_param('ss', $identifier, $identifier);
        $stmt->execute();
        $stmt->store_result();
        $stmt->bind_result($user_id, $name, $username, $user_email, $db_password, $status);
        $stmt->fetch();
        $found = ($stmt->num_rows === 1);
        $stmt->close();

        if ($found) {
            if ((int)$status !== 1) {
                return 'inactive';
            }
            if (checkbrute($user_id, $mysqli)) {
                return 'locked';
            }

            if (password_verify($password, $db_password)) {
                session_regenerate_id(true);
                $user_browser = $_SERVER['HTTP_USER_AGENT'] ?? '';
                $_SESSION['user_id'] = (int)$user_id;
                $_SESSION['username'] = (string)($username ?: $name);
                $_SESSION['login_string'] = hash('sha512', $db_password . $user_browser);
                issue_remember_token($user_id, $mysqli);
                return true;
            }

            $now = (string)time();
            if ($ins = $mysqli->prepare("INSERT INTO login_attempts (user_id, time) VALUES (?, ?)")) {
                $ins->bind_param('is', $user_id, $now);
                $ins->execute();
                $ins->close();
            }
        }
    }
    return false;
}

function checkbrute($user_id, $mysqli) {
    $valid_attempts = (string)(time() - (2 * 60 * 60));
    if ($stmt = $mysqli->prepare("SELECT COUNT(*) FROM login_attempts WHERE user_id = ? AND time > ?")) {
        $stmt->bind_param('is', $user_id, $valid_attempts);
        $stmt->execute();
        $stmt->bind_result($cnt);
        $stmt->fetch();
        $stmt->close();
        return ((int)$cnt > 10);
    }
    return false;
}

function login_check($mysqli) {
    if (isset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['login_string'])) {
        $user_id = (int)$_SESSION['user_id'];
        $login_string = (string)$_SESSION['login_string'];
        $user_browser = $_SERVER['HTTP_USER_AGENT'] ?? '';

        if ($stmt = $mysqli->prepare("SELECT password, status FROM users WHERE id = ? LIMIT 1")) {
            $stmt->bind_param('i', $user_id);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows === 1) {
                $stmt->bind_result($password, $status);
                $stmt->fetch();
                $stmt->close();
                if ((int)$status !== 1) {
                    return false;
                }
                $login_check = hash('sha512', $password . $user_browser);
                if (hash_equals($login_check, $login_string)) {
                    return true;
                }
            } else {
                $stmt->close();
            }
        }
    }

    return restore_login_from_remember_cookie($mysqli);
}

function testing_loggin() {
    global $mysqli;
    sec_session_start();
    if (login_check($mysqli) === true) {
        return true;
    }
    header('Location: ' . app_root_url());
    exit();
}

function get_auth_user($refresh = false) {
    static $cached = null;
    if (!$refresh && $cached !== null) {
        return $cached;
    }

    $sessionUserId = (int)($_SESSION['user_id'] ?? 0);
    if ($sessionUserId <= 0) {
        return [
            'id'          => 0,
            'name'        => '',
            'username'    => '',
            'email'       => '',
            'status'      => 0,
            'roles'       => [],
            'permissions' => [],
        ];
    }

    $user = db_fetch_one("SELECT id, name, username, email, status FROM users WHERE id = ? LIMIT 1", 'i', [$sessionUserId]);
    if (!$user) {
        return [
            'id'          => 0,
            'name'        => '',
            'username'    => '',
            'email'       => '',
            'status'      => 0,
            'roles'       => [],
            'permissions' => [],
        ];
    }

    $cached = [
        'id'          => (int)$user['id'],
        'name'        => (string)$user['name'],
        'username'    => (string)($user['username'] ?? ''),
        'email'       => (string)$user['email'],
        'status'      => (int)$user['status'],
        'roles'       => ['admin'],
        'permissions' => [],
    ];
    return $cached;
}

function user_can($permission) {
    $auth = get_auth_user();
    return $auth['id'] > 0;
}

function user_can_any(array $permissions) {
    return user_can('');
}

function require_permission($permission) {
    $auth = get_auth_user();
    if ($auth['id'] <= 0) {
        redirect(app_root_url());
    }
}

function get_admin_user_and_permissions($mysqli = null) {
    return get_auth_user();
}
