<?php
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');
umask(0077);

require __DIR__ . '/config.php';
require __DIR__ . '/security.php';

set_exception_handler(static function (Throwable $error): void {
    technicalError('uncaught', $error);
    if (defined('JSON_ENDPOINT')) {
        jsonResponse(503, ['message' => 'The service is temporarily unavailable. Please try again shortly.']);
    }
    http_response_code(503);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'The service is temporarily unavailable. Please try again shortly.';
});

if (is_file(ROOT . '/vendor/autoload.php')) {
    require ROOT . '/vendor/autoload.php';
    Dotenv\Dotenv::createImmutable(ROOT)->safeLoad();
} elseif (is_file(ROOT . '/.env')) {
    throw new RuntimeException('Composer dependencies unavailable.');
}

date_default_timezone_set('Asia/Kolkata');
header_remove('X-Powered-By');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self'; font-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
if (PHP_SAPI !== 'cli') {
    header('Cache-Control: no-store');
    $public = realpath(ROOT . '/public');
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($public === false || $documentRoot === false || !insidePath($documentRoot, $public)) {
        throw new RuntimeException('Set the document root to public.');
    }
    if (setting('CELESTIA_ENV') === 'production') {
        if (!str_starts_with(baseUrl(), 'https://')) {
            throw new RuntimeException('Production requires a canonical HTTPS URL.');
        }
        if (!isHttps()) {
            // Use a configured origin, never the incoming Host or Forwarded headers.
            header('Location: ' . baseUrl() . '/', true, 303);
            exit;
        }
        header('Strict-Transport-Security: max-age=31536000');
    }
}

require __DIR__ . '/validation.php';
require __DIR__ . '/ExcelManager.php';

