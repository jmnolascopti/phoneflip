<?php

declare(strict_types=1);

function isAuthenticated(): bool
{
    return !empty($_SESSION['auth_user']) && is_array($_SESSION['auth_user']);
}

function getAuthUser(): ?array
{
    return isAuthenticated() ? $_SESSION['auth_user'] : null;
}

function requireAuth(string $redirectUrl = 'index.php'): void
{
    if (!isAuthenticated()) {
        redirect($redirectUrl);
    }
}

function attemptLogin(string $username, string $password): bool
{
    $users = readData('users');
    $cleanUser = trim($username);

    foreach ($users as $user) {
        if (strcasecmp((string)($user['username'] ?? ''), $cleanUser) === 0) {
            $hash = (string)($user['password_hash'] ?? '');
            if ($hash !== '' && password_verify($password, $hash)) {
                $_SESSION['auth_user'] = [
                    'id'        => $user['id'] ?? 'USR-OWNER',
                    'username'  => $user['username'] ?? $cleanUser,
                    'isolated_data' => !empty($user['isolated_data']),
                    'logged_in' => date('c'),
                ];
                return true;
            }
        }
    }

    return false;
}

function logoutUser(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
}