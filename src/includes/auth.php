<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

function currentUser(): ?array
{
    $user = $_SESSION['user'] ?? null;

    return is_array($user) ? $user : null;
}

function completeLogin(array $user): void
{
    session_regenerate_id(true);

    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'username' => (string) $user['username'],
        'role' => (string) $user['role'],
    ];

    unset($_SESSION['pending_2fa']);
}

function requireAuthentication(): array
{
    $user = currentUser();

    if ($user === null) {
        redirect('/login.php');
    }

    return $user;
}

function requireAdministrator(): array
{
    $user = requireAuthentication();

    if (($user['role'] ?? null) !== 'admin') {
        redirect('/');
    }

    return $user;
}