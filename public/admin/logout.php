<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/bootstrap.php';
require ROOT . '/src/admin.php';

adminHeaders();
requireAdmin();
adminPost();
$_SESSION = [];
session_destroy();
$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires' => time() - 3600,
    'path' => $params['path'],
    'secure' => $params['secure'],
    'httponly' => true,
    'samesite' => 'Strict',
]);
header('Location: login.php', true, 303);

