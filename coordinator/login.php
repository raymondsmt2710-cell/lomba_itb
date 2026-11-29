<?php
/**
 * FlameGuard — Coordinator Login Page
 */
require_once __DIR__ . '/../includes/helpers.php';
startSecureSession();

// Already logged in?
if (isLoggedIn()) {
    header('Location: /coordinator/dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf     = $_POST['csrf_token'] ?? '';

    if (!verifyCsrf((string)$csrf)) {
        $error = 'Invalid session token. Please refresh and try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $pdo = getDB();
        if (loginCoordinator($pdo, $username, $password)) {
            header('Location: /coordinator/dashboard.php');
            exit;
        }
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coordinator Login — <?= e(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-orange-500 via-red-600 to-red-800 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Logo -->
        <div class="text-center mb-8">
            <span class="text-6xl">🔥</span>
            <h1 class="text-3xl font-extrabold text-white mt-2">FlameGuard</h1>
            <p class="text-orange-200">Coordinator Portal</p>
        </div>

        <!-- Login Card -->
        <div class="bg-white rounded-2xl shadow-2xl p-8">
            <h2 class="text-xl font-bold text-gray-800 mb-6 text-center">Sign In</h2>

            <?php if ($error): ?>
            <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg mb-4 text-sm">
                <?= e($error) ?>
            </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                    <input type="text" name="username" required autofocus
                           value="<?= e($_POST['username'] ?? '') ?>"
                           class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none transition"
                           placeholder="Enter your username">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" name="password" required
                           class="w-full border border-gray-300 rounded-lg px-4 py-2.5 focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none transition"
                           placeholder="Enter your password">
                </div>
                <button type="submit"
                        class="w-full bg-gradient-to-r from-orange-500 to-red-600 hover:from-orange-600 hover:to-red-700 text-white font-bold py-3 rounded-xl shadow-lg transition">
                    🔐 Sign In
                </button>
            </form>

            <div class="mt-6 p-4 bg-gray-50 rounded-lg text-xs text-gray-500">
                <p class="font-medium text-gray-700 mb-1">Demo Credentials:</p>
                <p><strong>Username:</strong> coordinator1 &nbsp;|&nbsp; <strong>Password:</strong> flameguard123</p>
                <p><strong>Username:</strong> admin &nbsp;|&nbsp; <strong>Password:</strong> flameguard123</p>
            </div>
        </div>

        <p class="text-center mt-6">
            <a href="/" class="text-orange-200 hover:text-white text-sm transition">← Back to Public Map</a>
        </p>
    </div>
</body>
</html>
