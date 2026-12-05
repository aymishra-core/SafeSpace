<?php

declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_is_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    $known = $_SESSION['csrf_token'] ?? '';
    return is_string($sent) && is_string($known) && $known !== '' && hash_equals($known, $sent);
}

function csrf_verify(): void
{
    if (csrf_is_valid()) {
        return;
    }
    app_log('CSRF validation failed for ' . ($_SERVER['SCRIPT_NAME'] ?? 'unknown'));
    http_response_code(403);
    $errorCode = 403;
    include dirname(__DIR__) . '/htdocs/error.php';
    exit;
}
