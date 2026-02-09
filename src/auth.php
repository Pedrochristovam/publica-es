<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

function ensure_session(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function current_user(): ?array
{
    ensure_session();
    return $_SESSION['user'] ?? null;
}

function login_user(array $user): void
{
    ensure_session();
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'email' => $user['email'],
        'full_name' => $user['full_name'],
        'role' => $user['role'],
    ];
}

function logout_user(): void
{
    ensure_session();
    unset($_SESSION['user']);
}

function user_is_admin(?array $user): bool
{
    return $user && ($user['role'] ?? '') === 'admin';
}

function user_can_delete_post(array $post, ?array $user): bool
{
    if (!$user) {
        return false;
    }
    return user_is_admin($user) || (int) $post['user_id'] === (int) $user['id'];
}

function hash_password(string $password): string
{
    return password_hash($password, PASSWORD_BCRYPT);
}

function verify_password(string $password, string $hash): bool
{
    return password_verify($password, $hash);
}
