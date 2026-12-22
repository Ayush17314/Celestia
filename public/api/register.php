<?php
declare(strict_types=1);

define('JSON_ENDPOINT', true);
require dirname(__DIR__, 2) . '/src/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    jsonResponse(405, ['message' => 'Use POST to submit an application.']);
}
if ((int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) {
    jsonResponse(413, ['message' => 'The application is too large.']);
}
if (strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '', 2)[0])) !== 'application/x-www-form-urlencoded') {
    jsonResponse(415, ['message' => 'The request format is unsupported.']);
}

startSession();
$validToken = validCsrf($_POST['csrf'] ?? null);
session_write_close();
if (!$validToken) {
    jsonResponse(403, ['message' => 'Your form session has expired. Reload the page and try again.']);
}
if (!takeRateSlot('registration', 12, 600)) {
    header('Retry-After: 600');
    jsonResponse(429, ['message' => 'Too many submissions. Please wait a few minutes and try again.']);
}
if (($_POST['website'] ?? '') !== '') {
    jsonResponse(422, ['message' => 'The application could not be accepted. Please check your form and try again.']);
}

[$application, $errors] = validateApplication($_POST);
if ($errors !== []) {
    jsonResponse(422, ['message' => 'Please review the highlighted fields.', 'errors' => $errors]);
}

try {
    $id = (new ExcelManager())->register($application);
} catch (DuplicateApplication) {
    jsonResponse(409, ['message' => 'An application for this position already exists with this email address or mobile number.']);
}

jsonResponse(201, [
    'message' => 'Thank you for applying to Celestia! Your application has been received successfully. Our recruitment team will contact shortlisted candidates.',
    'applicationId' => $id,
]);

