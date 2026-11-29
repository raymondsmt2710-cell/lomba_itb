<?php
/**
 * FlameGuard — Authentication Helpers
 */

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        $savePath = session_save_path();
        if ($savePath === '' || !is_writable($savePath)) {
            session_save_path(sys_get_temp_dir());
        }
        session_start([
            'cookie_httponly' => true,
            'cookie_samesite' => 'Strict',
            'use_strict_mode' => true,
        ]);
    }
}

function isLoggedIn(): bool
{
    startSecureSession();
    return isset($_SESSION['coordinator_id']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        header('Location: /coordinator/login.php');
        exit;
    }
}

function loginCoordinator(PDO $pdo, string $username, string $password): bool
{
    $stmt = $pdo->prepare('SELECT * FROM coordinators WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['coordinator_id']   = $user['id'];
        $_SESSION['coordinator_name'] = $user['full_name'];
        $_SESSION['coordinator_user'] = $user['username'];
        return true;
    }
    return false;
}

function logoutCoordinator(): void
{
    startSecureSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool
{
    startSecureSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
