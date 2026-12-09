<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/storage.php';
require_once BASE_PATH . '/includes/auth.php';

initializeStorage();

$action = (string)($_POST['action'] ?? $_GET['action'] ?? '');

if ($action === 'login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'CSRF token mismatch. Refresh the page and try again.');
        redirect('../index.php');
    }

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        setFlash('danger', 'Please enter both username and password.');
        redirect('../index.php');
    }

    if (attemptLogin($username, $password)) {
        setFlash('success', 'Welcome back, ' . $username . '.');
        redirect('../index.php?page=dashboard');
    }

    setFlash('danger', 'Invalid username or password.');
    redirect('../index.php');
}

if ($action === 'logout') {
    logoutUser();
    session_start();
    setFlash('info', 'You have been signed out.');
    redirect('../index.php');
}

if ($action === 'update_credentials' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAuth('../index.php');

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Security token mismatch. Please try again.');
        redirect('../index.php?page=settings');
    }

    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newUsername = trim((string)($_POST['new_username'] ?? ''));
    $newPassword = (string)($_POST['new_password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    $authUser = getAuthUser();
    $userId = (string)($authUser['id'] ?? 'USR-OWNER');
    $userRecord = findRecordById('users', $userId);

    if ($userRecord === null || !password_verify($currentPassword, (string)($userRecord['password_hash'] ?? ''))) {
        setFlash('danger', 'Current password is incorrect.');
        redirect('../index.php?page=settings');
    }

    if ($newUsername === '') {
        setFlash('danger', 'Username cannot be empty.');
        redirect('../index.php?page=settings');
    }

    $updates = ['username' => $newUsername];

    if ($newPassword !== '') {
        if (strlen($newPassword) < 6) {
            setFlash('danger', 'New password must be at least 6 characters.');
            redirect('../index.php?page=settings');
        }
        if ($newPassword !== $confirmPassword) {
            setFlash('danger', 'New password and confirmation do not match.');
            redirect('../index.php?page=settings');
        }
        $updates['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
    }

    if (updateRecord('users', $userId, $updates)) {
        $_SESSION['auth_user']['username'] = $newUsername;
        setFlash('success', 'Login credentials updated in data/users.txt.');
    } else {
        setFlash('danger', 'Unable to update credentials.');
    }

    redirect('../index.php?page=settings');
}

redirect('../index.php');