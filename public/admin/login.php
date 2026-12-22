<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/bootstrap.php';
require ROOT . '/src/admin.php';

adminHeaders();
startSession(true);
if (isAdmin()) {
    header('Location: dashboard.php', true, 303);
    exit;
}
$errorMessage = '';
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'POST') {
    if (!validCsrf($_POST['csrf'] ?? null)) {
        http_response_code(403);
        $errorMessage = 'Your form session has expired. Please try again.';
    } elseif (!takeRateSlot('admin-login', 8, 900)) {
        http_response_code(429);
        header('Retry-After: 900');
        $errorMessage = 'Too many sign-in attempts. Try again in 15 minutes.';
    } else {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        $hash = setting('CELESTIA_ADMIN_PASSWORD_HASH');
        $expected = setting('CELESTIA_ADMIN_USERNAME');
        if (is_string($username) && strlen($username) <= 120
            && is_string($password) && strlen($password) <= 72 && !str_contains($password, "\0")
            && $expected !== '' && $hash !== '') {
            $verified = password_verify($password, $hash);
            if ($verified && hash_equals($expected, $username)) {
                session_regenerate_id(true);
                $_SESSION = ['admin_since' => time(), 'admin_seen' => time(), 'admin_stamp' => credentialStamp()];
                session_write_close();
                header('Location: dashboard.php', true, 303);
                exit;
            }
        }
        http_response_code(401);
        $errorMessage = 'The username or password was incorrect.';
    }
} elseif ($method !== 'GET' && $method !== 'HEAD') {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}

adminHeader('Admin sign-in', false);
?>
<main id="main" class="section admin-login">
    <div class="login-card">
        <p class="kicker">Recruitment administration</p>
        <h1>Admin sign-in</h1>
        <?php if ($errorMessage !== ''): ?><p class="form-error" role="alert"><?= e($errorMessage) ?></p><?php endif; ?>
        <form action="login.php" method="post">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <div class="field"><label for="username">Username</label><input id="username" name="username" required maxlength="120" autocomplete="username"></div>
            <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" required maxlength="72" autocomplete="current-password"></div>
            <button class="button button-gold" type="submit">Sign in <?= icon('arrow-right', '../') ?></button>
        </form>
        <a class="link-button standalone" href="../">Back to Careers <?= icon('arrow-up-right', '../') ?></a>
    </div>
</main>
</body>
</html>

