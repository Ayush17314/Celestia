<?php
declare(strict_types=1);

const APPLICATION_FIELDS = [
    'name' => ['Full Name', 100, true],
    'mobile' => ['Mobile Number', 24, true],
    'email' => ['Email Address', 254, true],
    'city' => ['City', 100, true],
    'state' => ['State', 100, true],
    'qualification' => ['Highest Qualification', 150, true],
    'position' => ['Position Applying For', 100, true],
    'experience' => ['Work Experience', 30, true],
    'organisation' => ['Previous Organisation', 160, false],
    'salary' => ['Expected Salary', 80, false],
    'information' => ['Additional Information', 1500, false],
];

function validateApplication(array $input): array
{
    $data = [];
    $errors = [];
    foreach (APPLICATION_FIELDS as $field => [$label, $max, $required]) {
        $value = $input[$field] ?? '';
        if (!is_string($value) || !mb_check_encoding($value, 'UTF-8')) {
            $errors[$field] = 'Enter a valid value.';
            continue;
        }
        $value = trim(str_replace(["\r\n", "\r"], "\n", $value));
        $controls = $field === 'information' ? '/[\x00-\x08\x0B-\x1F\x7F]/' : '/[\x00-\x1F\x7F]/';
        if ($value === '' && $required) {
            $errors[$field] = 'This field is required.';
        } elseif (mb_strlen($value) > $max) {
            $errors[$field] = "Use at most $max characters.";
        } elseif (preg_match($controls, $value)) {
            $errors[$field] = 'Remove unsupported characters.';
        }
        $data[$field] = $value;
    }
    if (!isset($errors['mobile'])) {
        $digits = preg_replace('/[\s()-]/', '', $data['mobile']);
        if (!preg_match('/^(?:(?:\+91|91|0))?([6-9][0-9]{9})$/D', $digits, $match)) {
            $errors['mobile'] = 'Enter a valid 10-digit Indian mobile number.';
        } else {
            $data['mobile'] = '+91' . $match[1];
        }
    }
    if (!isset($errors['email'])) {
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        } else {
            $data['email'] = strtolower($data['email']);
        }
    }
    if (!isset($errors['position']) && !array_key_exists($data['position'], JOBS)) {
        $errors['position'] = 'Choose a listed position.';
    }
    if (!isset($errors['experience']) && !in_array($data['experience'], EXPERIENCES, true)) {
        $errors['experience'] = 'Choose a listed experience level.';
    }
    if (($input['consent'] ?? null) !== 'yes') {
        $errors['consent'] = 'Consent is required to submit your application.';
    }

    return [$data, $errors];
}

