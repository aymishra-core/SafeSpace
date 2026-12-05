<?php

declare(strict_types=1);

require dirname(__DIR__) . '/includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    redirect('index.php');
}

if (!csrf_is_valid()) {
    $_SESSION['login_error'] = 'Your sign-in page expired. Please try again.';
    redirect('index.php');
}

$email = post_string('email');
$password = $_POST['password'] ?? '';
$password = is_string($password) ? $password : '';
$postedRole = post_string('role', 20);

if ($email === '' || $password === '') {
    $_SESSION['login_error'] = 'Please enter both email and password.';
    redirect('index.php');
}

$clientIp = login_client_ip();
if (login_throttle_blocked($email, $clientIp)) {
    $_SESSION['login_error'] = 'Too many sign-in attempts. Please try again later.';
    redirect('index.php');
}

$expected = [
    'student' => 'student',
    'counsellor' => 'counsellor',
    'admin' => 'faculty',
];
if (!isset($expected[$postedRole])) {
    $_SESSION['login_error'] = 'Please choose Student, Counsellor, or Admin.';
    redirect('index.php');
}

$stmt = db()->prepare('SELECT id, email, password, role, full_name FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

$stored = is_array($user) ? (string) $user['password'] : '';
if (!is_array($user) || !password_matches($password, $stored)) {
    login_throttle_fail($email, $clientIp);
    $_SESSION['login_error'] = 'The email or password is not correct.';
    redirect('index.php');
}

if ((string) $user['role'] !== $expected[$postedRole]) {
    login_throttle_fail($email, $clientIp);
    $_SESSION['login_error'] = 'Invalid role! You are registered as ' . ucfirst((string) $user['role']) . '.';
    redirect('index.php');
}

login_throttle_clear($email);

if (stored_password_needs_upgrade($stored)) {
    $update = db()->prepare('UPDATE users SET password = ? WHERE id = ?');
    $update->execute([password_hash($password, PASSWORD_DEFAULT), (int) $user['id']]);
}

login_user($user);
redirect_for_role((string) $user['role']);
