<?php

declare(strict_types=1);

function app_session_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    session_name('SAFESESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $timeout = (int) (app_config()['app']['idle_timeout'] ?? 3600);
    $now = time();
    if (
        !empty($_SESSION['user_id'])
        && isset($_SESSION['last_activity'])
        && ($now - (int) $_SESSION['last_activity']) > $timeout
    ) {
        $_SESSION = [];
        session_destroy();
        session_start();
        $_SESSION['login_error'] = 'Your session expired after a period of inactivity. Please sign in again.';
        $_SESSION['last_activity'] = $now;
        $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
        if ($script !== 'index.php' && $script !== 'error.php') {
            header('Location: index.php');
            exit;
        }
        return;
    }
    $_SESSION['last_activity'] = $now;
}

function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 0);
}

function current_role(): string
{
    return (string) ($_SESSION['role'] ?? '');
}

function is_admin_role(?string $role = null): bool
{
    $role ??= current_role();
    return $role === 'faculty' || $role === 'admin';
}

function require_login(): void
{
    if (current_user_id() <= 0 || current_role() === '' || empty($_SESSION['email'])) {
        header('Location: index.php');
        exit;
    }
}

/**
 * @param array<int, string> $roles
 */
function require_role(array $roles): void
{
    require_login();
    if (!in_array(current_role(), $roles, true)) {
        header('Location: index.php');
        exit;
    }
}

function require_student(): void
{
    require_role(['student']);
}

function require_admin(): void
{
    require_login();
    if (!is_admin_role()) {
        header('Location: index.php');
        exit;
    }
}

function require_counsellor(): void
{
    require_role(['counsellor']);
}

/** Student who has consented and started the assessment, and has not already submitted. */
function require_student_survey(): void
{
    require_student();
    if (empty($_SESSION['consent_given'])) {
        header('Location: consent.php');
        exit;
    }
    if (empty($_SESSION['survey_started'])) {
        header('Location: instruction.php');
        exit;
    }
    if (survey_is_complete(current_user_id())) {
        header('Location: survey_success.php');
        exit;
    }
}

function login_user(array $user): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        app_session_start();
    }
    $csrf = $_SESSION['csrf_token'] ?? null;
    session_regenerate_id(true);
    if (is_string($csrf) && $csrf !== '') {
        $_SESSION['csrf_token'] = $csrf;
    }
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['email'] = (string) $user['email'];
    $_SESSION['role'] = (string) $user['role'];
    $_SESSION['full_name'] = (string) $user['full_name'];
    $_SESSION['last_activity'] = time();
    unset($_SESSION['login_error']);
}

function redirect_for_role(string $role): void
{
    if ($role === 'student') {
        header('Location: student_dashboard.php');
    } elseif ($role === 'counsellor') {
        header('Location: counsellor_dashboard.php');
    } else {
        header('Location: admin_dashboard.php');
    }
    exit;
}

function password_matches(string $plain, string $stored): bool
{
    $info = password_get_info($stored);
    if (($info['algo'] ?? 0) === 0 || ($info['algo'] ?? null) === null) {
        return false;
    }
    return password_verify($plain, $stored);
}

function stored_password_needs_upgrade(string $stored): bool
{
    $info = password_get_info($stored);
    if (($info['algo'] ?? 0) === 0 || ($info['algo'] ?? null) === null) {
        return false;
    }
    return password_needs_rehash($stored, PASSWORD_DEFAULT);
}

function home_for_role(): string
{
    if (current_role() === 'student') {
        return 'student_dashboard.php';
    }
    if (current_role() === 'counsellor') {
        return 'counsellor_dashboard.php';
    }
    if (is_admin_role()) {
        return 'admin_dashboard.php';
    }
    return 'index.php';
}
