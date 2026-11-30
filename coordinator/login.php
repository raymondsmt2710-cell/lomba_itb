<?php
/**
 * Pantau Api — Coordinator Login
 *
 * Editorial treatment: a dark field with the mark floating above a clean
 * paper card. One column, two fields, one action — a coordinator may be
 * opening this on a low-end phone at a village post.
 */
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/ui.php';
startSecureSession();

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
        $error = 'Your session timed out. Please sign in again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please fill in both your username and password.';
    } else {
        try {
            $pdo = getDB();
            if (loginCoordinator($pdo, $username, $password)) {
                header('Location: /coordinator/dashboard.php');
                exit;
            }
            $error = 'That username and password do not match. Please try again.';
        } catch (Throwable $e) {
            $error = 'We cannot reach the database right now. Please tell your site administrator.';
        }
    }
}

fgHead('Coordinator sign in');
?>
<div class="auth-page">
  <div class="auth-wrap rise">

    <div class="auth-card">
      <div class="auth-head">
        <span class="auth-mark"><?= fgLogo(72, fg_text('app.name')) ?></span>
        <h1 class="auth-title">Coordinator sign in</h1>
        <p class="auth-sub">Review reports and manage equipment at your post</p>
      </div>

      <?php if ($error !== ''): ?>
        <?= fgAlert('danger', e($error), ['title' => 'Sign in failed']) ?>
        <div class="mb-4"></div>
      <?php endif; ?>

      <form method="POST" class="stack">
        <input type="hidden" name="csrf_token" value="<?= e(csrfToken()) ?>">

        <?= fgField([
            'id' => 'username',
            'label' => 'Username',
            'required' => true,
            'control' => fgInput([
                'id' => 'username', 'name' => 'username', 'required' => true,
                'autofocus' => true, 'autocomplete' => 'username',
                'value' => $_POST['username'] ?? '', 'placeholder' => 'Your username',
            ]),
        ]) ?>

        <?= fgField([
            'id' => 'password',
            'label' => 'Password',
            'required' => true,
            'control' => fgInput([
                'id' => 'password', 'name' => 'password', 'type' => 'password',
                'required' => true, 'autocomplete' => 'current-password',
                'placeholder' => 'Your password',
            ]),
        ]) ?>

        <?= fgButton([
            'label' => 'Sign in', 'type' => 'submit', 'block' => true,
            'icon' => 'lock', 'attrs' => 'style="padding-block:.875rem"',
        ]) ?>
      </form>

      <div class="creds">
        <span class="creds-title">Demonstration accounts</span>
        <p><code>coordinator1</code> / <code>flameguard123</code></p>
        <p><code>admin</code> / <code>flameguard123</code></p>
      </div>
    </div>

    <p class="text-center mt-6">
      <a href="/" class="auth-back"><?= fg_icon('arrow-left') ?> Back to the public map</a>
    </p>

  </div>
</div>
</body>
</html>
