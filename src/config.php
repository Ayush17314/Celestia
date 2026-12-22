<?php
declare(strict_types=1);

const ROOT = __DIR__ . '/..';
const BUSINESS = 'Celestia – Institute of Air Hostess & Hospitality';
const SITE_TITLE = 'Celestia Careers | Aviation & Hospitality Job Opportunities in Ranchi';
const PHONE = '+919110191893';
const EMAIL = 'infocelestiaaviation@gmail.com';
const BUSINESS_URL = 'https://celestiaaviation.in';
const MAP_URL = 'https://www.google.com/maps/search/?api=1&query=Mall+de+Core+Office+610+Lalpur+Chowk+Ranchi+834001';
const WHATSAPP = 'https://wa.me/919110191893';

const JOBS = [
    'Counsellor' => ['messages-square', 'Guide prospective students through counselling and admissions.'],
    'Receptionist' => ['bell-ring', 'Welcome visitors, manage the front desk and coordinate daily office activities.'],
    'English Educator' => ['graduation-cap', 'Teach spoken English and help students develop professional communication skills.'],
    'Aviation / Cabin Crew Trainer' => ['plane-takeoff', 'Train students in aviation, cabin crew routines and hospitality.'],
    'Beautician / Personal Grooming Trainer' => ['sparkles', 'Teach personal grooming, personality development and professional etiquette.'],
    'Sales Executive' => ['chart-no-axes-combined', 'Respond to student enquiries, follow up with prospects and support admissions.'],
];
const EXPERIENCES = ['Fresher', 'Less than 1 year', '1–2 years', '2–5 years', 'More than 5 years'];
const STATUSES = ['Pending', 'Shortlisted', 'Interview Scheduled', 'Selected', 'Rejected'];

function setting(string $name, string $default = ''): string
{
    $value = getenv($name);
    return $value !== false ? $value : ($_ENV[$name] ?? $default);
}

function baseUrl(): string
{
    $url = rtrim(setting('CELESTIA_BASE_URL', BUSINESS_URL), '/');
    $parts = parse_url($url);
    if (!filter_var($url, FILTER_VALIDATE_URL) || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
        throw new RuntimeException('Invalid canonical URL configuration.');
    }
    return $url;
}

function privateDir(string $name = ''): string
{
    $root = realpath(setting('CELESTIA_STORAGE', ROOT . '/storage'));
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? ROOT . '/public');
    if ($docRoot === false && PHP_SAPI === 'cli') {
        $docRoot = realpath(ROOT . '/public');
    }
    if ($root === false || $docRoot === false || insidePath($root, $docRoot) || !is_dir($root)) {
        throw new RuntimeException('Private storage configuration is invalid.');
    }
    if ($name === '') {
        return $root;
    }
    $path = $root . DIRECTORY_SEPARATOR . $name;
    if (!is_dir($path) && !@mkdir($path, 0700) && !is_dir($path)) {
        throw new RuntimeException('Private directory creation failed.');
    }
    $resolved = realpath($path);
    if ($resolved === false || !insidePath($resolved, $root) || insidePath($resolved, $docRoot)) {
        throw new RuntimeException('Private directory configuration is invalid.');
    }
    return $resolved;
}

function insidePath(string $path, string $parent): bool
{
    $path = str_replace('\\', '/', $path) . '/';
    $parent = rtrim(str_replace('\\', '/', $parent), '/') . '/';
    if (DIRECTORY_SEPARATOR === '\\') {
        return str_starts_with(strtolower($path), strtolower($parent));
    }
    return str_starts_with($path, $parent);
}

