<?php
declare(strict_types=1);

function icon(string $name, string $prefix = ''): string
{
    return '<svg class="icon" viewBox="0 0 24 24" aria-hidden="true"><use href="'
        . e($prefix . 'assets/images/lucide.svg#' . $name) . '"></use></svg>';
}

function pageHead(string $title, string $description, string $page = '', string $prefix = ''): void
{
    $admin = $prefix !== '';
    $url = $admin ? '' : baseUrl() . '/' . $page;
    ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0d0d0d">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <?php if ($admin): ?>
    <meta name="robots" content="noindex, nofollow">
    <?php else: ?>
    <link rel="canonical" href="<?= e($url) ?>">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Celestia">
    <meta property="og:title" content="<?= e($title) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:url" content="<?= e($url) ?>">
    <meta property="og:image" content="<?= e(baseUrl()) ?>/assets/images/airport-crew.webp">
    <meta property="og:image:alt" content="Two cabin crew professionals in a sunlit airport terminal">
    <?php endif; ?>
    <link rel="icon" type="image/png" href="<?= e($prefix) ?>assets/images/favicon.png">
    <link rel="stylesheet" href="<?= e($prefix) ?>assets/css/style.css">
    <link rel="stylesheet" href="<?= e($prefix) ?>assets/css/responsive.css">
    <?php if ($admin): ?>
    <link rel="stylesheet" href="../assets/css/admin.css">
    <?php endif; ?>
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>
    <?php
}

function siteHeader(bool $home): void
{
    $href = $home ? '' : './';
    $sections = ['home' => 'Home', 'about' => 'About Us', 'openings' => 'Current Openings', 'why' => 'Why Join Us', 'contact' => 'Contact Us'];
    ?>
<header class="site-header">
    <div class="container nav-shell">
        <a class="brand" href="<?= $href ?>#home">
            <img src="assets/images/celestia-logo.webp" width="228" height="62" alt="<?= e(BUSINESS) ?>">
        </a>
        <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="navigation" aria-label="Open menu">
            <?= icon('menu') ?>
        </button>
        <nav id="navigation" class="navigation" aria-label="Primary">
            <?php foreach ($sections as $section => $label): ?>
            <a href="<?= $href ?>#<?= e($section) ?>"<?= $home && $section === 'home' ? ' aria-current="location"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
            <?php if ($home): ?>
            <button class="button button-gold mobile-apply" type="button" data-apply>Apply Now <?= icon('arrow-up-right') ?></button>
            <?php else: ?>
            <a class="button button-gold mobile-apply" href="./?apply=1">Apply Now <?= icon('arrow-up-right') ?></a>
            <?php endif; ?>
        </nav>
        <?php if ($home): ?>
        <button class="button button-gold desktop-apply" type="button" data-apply>Apply Now <?= icon('arrow-up-right') ?></button>
        <?php else: ?>
        <a class="button button-gold desktop-apply" href="./?apply=1">Apply Now <?= icon('arrow-up-right') ?></a>
        <?php endif; ?>
    </div>
</header>
    <?php
}

function siteFooter(): void
{
    ?>
<footer class="site-footer">
    <div class="container footer-content">
        <a class="brand" href="./#home"><img src="assets/images/celestia-logo.webp" width="184" height="50" alt="<?= e(BUSINESS) ?>"></a>
        <p>© <?= date('Y') ?> Celestia Institute of Air Hostess &amp; Hospitality</p>
        <a href="privacy-policy.php">Privacy Policy</a>
    </div>
</footer>
    <?php
}

