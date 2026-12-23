<?php
require_once dirname(__DIR__, 3) . '/core/bootstrap.php';
testing_loggin();
if (!request_is_post()) {
    redirect_admin('profile');
}
require_valid_csrf();

$authUser = get_auth_user();
$userId = (int)$authUser['id'];

$name = post_str('name');
$username = post_str('username');
$email = post_str('email');
$password = (string)($_POST['password'] ?? '');
$passwordConfirm = (string)($_POST['password_confirmation'] ?? '');

$errors = [];
if ($name === '') {
    $errors['name'] = 'Full name is required.';
}
if ($username === '') {
    $errors['username'] = 'Username is required.';
} elseif (db_fetch_one("SELECT id FROM users WHERE username = ? AND id != ? LIMIT 1", 'si', [$username, $userId])) {
    $errors['username'] = 'This username is already taken.';
}
if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'A valid email address is required.';
} elseif (db_fetch_one("SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1", 'si', [$email, $userId])) {
    $errors['email'] = 'This email is already registered.';
}
if ($password !== '') {
    if (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    } elseif ($password !== $passwordConfirm) {
        $errors['password'] = 'Password confirmation does not match.';
    }
}

if (!empty($errors)) {
    set_validation_errors($errors, ['name' => $name, 'username' => $username, 'email' => $email]);
    set_flash('error', reset($errors));
    redirect_admin('profile');
}

if ($password !== '') {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    db_execute("UPDATE users SET name = ?, username = ?, email = ?, password = ? WHERE id = ?", 'ssssi', [$name, $username, $email, $hash, $userId]);
    // Refresh login_string so session stays valid after password change
    $user_browser = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $_SESSION['login_string'] = hash('sha512', $hash . $user_browser);
} else {
    db_execute("UPDATE users SET name = ?, username = ?, email = ? WHERE id = ?", 'sssi', [$name, $username, $email, $userId]);
}
$_SESSION['username'] = $username;

set_flash('success', 'Profile updated successfully.');
redirect_admin('profile');
