<?php
declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Your form expired. Refresh the page and try again.');
    }
}

function current_user(): ?array
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        redirect_to('/login');
    }
    $statement = db()->prepare('SELECT id, full_name, email, role, email_verified_at, is_active, session_version FROM users WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $user['id']]);
    $freshUser = $statement->fetch();
    if (!is_array($freshUser) || !(bool) $freshUser['is_active'] || $freshUser['email_verified_at'] === null
        || (int) ($user['session_version'] ?? 0) !== (int) $freshUser['session_version']) {
        $_SESSION = [];
        session_regenerate_id(true);
        redirect_to('/login');
    }
    $_SESSION['user'] = ['id' => (int) $freshUser['id'], 'full_name' => $freshUser['full_name'], 'email' => $freshUser['email'], 'role' => $freshUser['role'], 'session_version' => (int) $freshUser['session_version']];
    return $_SESSION['user'];
}

function require_role(array $allowedRoles): array
{
    $user = require_login();
    if (!in_array($user['role'] ?? '', $allowedRoles, true)) {
        http_response_code(403);
        exit('You do not have access to this page.');
    }
    return $user;
}

function is_authenticated(): bool
{
    return current_user() !== null;
}

