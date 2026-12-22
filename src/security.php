<?php
declare(strict_types=1);

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function isHttps(): bool
{
    return in_array(strtolower($_SERVER['HTTPS'] ?? ''), ['on', '1'], true);
}

function startSession(bool $admin = false): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name($admin ? 'CelestiaAdmin' : 'CelestiaCandidate');
    session_save_path(privateDir('sessions'));
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => isHttps(),
        'httponly' => true,
        'samesite' => $admin ? 'Strict' : 'Lax',
    ]);
    if (!session_start(['use_strict_mode' => 1, 'use_only_cookies' => 1, 'gc_maxlifetime' => 28800])) {
        throw new RuntimeException('Unable to start session.');
    }
}

function csrfToken(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function validCsrf(mixed $token): bool
{
    return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function jsonResponse(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_THROW_ON_ERROR);
    exit;
}

function technicalError(string $event, Throwable $error): void
{
    // Log only an event name and exception type. Error messages may contain paths or application data.
    $entry = sprintf("[%s] %s (%s)\n", date(DATE_ATOM), $event, get_class($error));
    try {
        $file = privateDir('logs') . '/technical-' . date('Y-m-d') . '.log';
        if (@file_put_contents($file, $entry, FILE_APPEND | LOCK_EX) !== false) {
            return;
        }
    } catch (Throwable) {
        // The server error log is the fallback when private storage cannot be reached.
    }
    error_log(trim($entry));
}

function takeRateSlot(string $scope, int $limit, int $window): bool
{
    $key = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $path = privateDir('limits') . '/' . $scope . '-' . substr($key, 0, 1) . '.json';
    $lock = @fopen($path . '.lock', 'c');
    if ($lock === false) {
        throw new RuntimeException('Rate limit lock is unavailable.');
    }
    try {
        if (!flock($lock, LOCK_EX)) {
            throw new RuntimeException('Unable to lock rate limit data.');
        }
        $data = is_file($path) ? json_decode(file_get_contents($path), true, 16, JSON_THROW_ON_ERROR) : [];
        $now = time();
        $data = array_filter($data, static fn (array $bucket): bool => $bucket['expires'] > $now);
        $bucket = $data[$key] ?? ['expires' => $now + $window, 'count' => 0];
        if ($bucket['count'] >= $limit) {
            return false;
        }
        $bucket['count']++;
        $data[$key] = $bucket;
        $temp = tempnam(dirname($path), 'limit-');
        if ($temp === false) {
            throw new RuntimeException('Unable to stage rate limit data.');
        }
        try {
            $json = json_encode($data, JSON_THROW_ON_ERROR);
            if (file_put_contents($temp, $json) !== strlen($json) || !@rename($temp, $path)) {
                throw new RuntimeException('Unable to save rate limit data.');
            }
        } finally {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }
        return true;
    } finally {
        fclose($lock);
    }
}

function credentialStamp(): string
{
    return hash('sha256', setting('CELESTIA_ADMIN_USERNAME') . "\0" . setting('CELESTIA_ADMIN_PASSWORD_HASH'));
}

function isAdmin(): bool
{
    return isset($_SESSION['admin_since'], $_SESSION['admin_seen'], $_SESSION['admin_stamp'])
        && hash_equals(credentialStamp(), $_SESSION['admin_stamp'])
        && time() - $_SESSION['admin_seen'] < 1800
        && time() - $_SESSION['admin_since'] < 28800;
}

function requireAdmin(): void
{
    startSession(true);
    if (!isAdmin()) {
        header('Location: login.php', true, 303);
        exit;
    }
    $_SESSION['admin_seen'] = time();
}

function adminHeaders(): void
{
    header('X-Robots-Tag: noindex, nofollow');
    header('Referrer-Policy: no-referrer');
}

