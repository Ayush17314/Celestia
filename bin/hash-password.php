<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

$password = rtrim((string) fgets(STDIN), "\r\n");
if (strlen($password) < 16 || strlen($password) > 72 || str_contains($password, "\0")) {
    fwrite(STDERR, "Provide a password of 16 to 72 bytes on standard input.\n");
    exit(1);
}

echo password_hash($password, PASSWORD_DEFAULT) . PHP_EOL;

