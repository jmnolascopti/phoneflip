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

if ($action === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Security token mismatch. Refresh the page and try again.');
        redirect('../index.php');
    }

    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');
    if (strlen($username) < 3 || strlen($username) > 50 || strlen($password) < 8 || $password !== $confirmPassword) {
        setFlash('danger', 'Use a username with 3 to 50 characters and matching passwords of at least 8 characters.');
        redirect('../index.php?auth=register');
    }

    foreach (readData('users') as $user) {
        if (strcasecmp((string)($user['username'] ?? ''), $username) === 0) {
            setFlash('danger', 'That username is already in use.');
            redirect('../index.php?auth=register');
        }
    }

    $saved = insertRecord('users', [
        'id' => generateId('USR'),
        'username' => $username,
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'isolated_data' => true,
        'created_at' => date('c'),
        'updated_at' => date('c'),
    ]);
    if (!$saved) {
        setFlash('danger', 'Unable to create the account. Please try again.');
        redirect('../index.php?auth=register');
    }

    setFlash('success', 'Account created. Sign in with your username and password.');
    redirect('../index.php');
}

if ($action === 'request_password_reset' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Security token mismatch. Refresh the page and try again.');
        redirect('../index.php');
    }

    $username = trim((string)($_POST['username'] ?? ''));
    foreach (readData('users') as $user) {
        if (strcasecmp((string)($user['username'] ?? ''), $username) === 0 && !empty($user['isolated_data'])) {
            updateRecord('users', (string)$user['id'], ['password_reset_requested_at' => date('c')]);
            break;
        }
    }
    setFlash('info', 'If the username exists, its password reset request is available to the desk owner in Settings.');
    redirect('../index.php');
}

if ($action === 'reset_account_password' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    requireAuth('../index.php');
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Security token mismatch. Refresh the page and try again.');
        redirect('../index.php?page=settings');
    }

    if (isAccountDataIsolated()) {
        setFlash('danger', 'Only the desk owner can reset another account password.');
        redirect('../index.php?page=settings');
    }

    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');
    $targetId = trim((string)($_POST['user_id'] ?? ''));
    $targetUser = $targetId !== '' ? findRecordById('users', $targetId) : null;
    if (strlen($password) < 8 || $password !== $confirmPassword) {
        setFlash('danger', 'Enter matching passwords of at least 8 characters.');
        redirect('../index.php?page=settings');
    }
    if ($targetUser === null || empty($targetUser['isolated_data'])) {
        setFlash('danger', 'The selected account cannot be reset.');
        redirect('../index.php?page=settings');
    }

    $saved = updateRecord('users', $targetId, [
        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        'password_reset_requested_at' => '',
    ]);
    setFlash($saved ? 'success' : 'danger', $saved ? 'Account password reset.' : 'Unable to reset the account password.');
    redirect('../index.php?page=settings');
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

    if (strlen($newUsername) < 3 || strlen($newUsername) > 50) {
        setFlash('danger', 'Username must be between 3 and 50 characters.');
        redirect('../index.php?page=settings');
    }

    foreach (readData('users') as $user) {
        if ((string)($user['id'] ?? '') !== $userId
            && strcasecmp((string)($user['username'] ?? ''), $newUsername) === 0) {
            setFlash('danger', 'That username is already in use.');
            redirect('../index.php?page=settings');
        }
    }

    $updates = ['username' => $newUsername];

    if ($newPassword !== '') {
        if (strlen($newPassword) < 8) {
            setFlash('danger', 'New password must be at least 8 characters.');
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
        setFlash('success', 'Login credentials updated.');
    } else {
        setFlash('danger', 'Unable to update credentials.');
    }

    redirect('../index.php?page=settings');
}

redirect('../index.php');