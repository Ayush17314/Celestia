<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';
require ROOT . '/src/views/layout.php';

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!in_array($path, ['/', '/index.php'], true)) {
    http_response_code(404);
    exit('Page not found.');
}

startSession();
$token = csrfToken();
session_write_close();
pageHead(SITE_TITLE, 'Explore current job openings at Celestia Institute of Air Hostess & Hospitality in Ranchi and apply for aviation, hospitality and institute roles.');
siteHeader(true);
?>
<main id="main">
    <section class="hero" id="home" aria-labelledby="hero-title">
        <picture class="hero-picture">
            <source media="(max-width: 640px)" srcset="assets/images/airport-crew-mobile.webp">
            <img src="assets/images/airport-crew.webp" width="1536" height="1024" fetchpriority="high" alt="Cabin crew professionals walking through an airport terminal at sunset">
        </picture>
        <div class="container hero-inner">
            <div class="hero-copy">
                <p class="kicker"><?= icon('plane-takeoff') ?> Careers at Celestia</p>
                <h1 id="hero-title">We Are <em>Hiring</em></h1>
                <p class="hero-subtitle">Take Your Career to New Heights with Celestia.</p>
                <div class="hero-actions">
                    <button class="button button-gold" type="button" data-apply>Apply Now <?= icon('arrow-up-right') ?></button>
                    <a class="button button-outline" href="#openings">Explore Job Openings <?= icon('arrow-down') ?></a>
                </div>
            </div>
            <p class="hero-location"><?= icon('map-pin') ?> Ranchi, Jharkhand</p>
        </div>
    </section>

    <section class="section openings-section" id="openings" aria-labelledby="openings-title">
        <div class="container">
            <div class="section-intro openings-intro">
                <div>
                    <p class="kicker">Recruitment</p>
                    <h2 id="openings-title">Current Openings</h2>
                </div>
                <p>Find your next role in training, admissions or institute operations.</p>
            </div>
            <div class="job-grid">
                <?php foreach (JOBS as $position => [$jobIcon, $description]): ?>
                <article class="job-card">
                    <div class="job-top">
                        <span class="icon-tile"><?= icon($jobIcon) ?></span>
                        <span class="job-location"><?= icon('map-pin') ?> Ranchi, Jharkhand</span>
                    </div>
                    <h3><?= e($position) ?></h3>
                    <p><?= e($description) ?></p>
                    <button class="link-button" type="button" data-apply data-position="<?= e($position) ?>" aria-label="Apply Now for <?= e($position) ?>">
                        Apply Now <?= icon('arrow-up-right') ?>
                    </button>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section about-section" id="about" aria-labelledby="about-title">
        <div class="container about-grid">
            <div class="about-photo">
                <img src="assets/images/cabin-training.webp" width="1080" height="720" loading="lazy" alt="An aviation instructor demonstrating a cabin welcome to two trainees">
            </div>
            <div>
                <p class="kicker">About the institute</p>
                <h2 id="about-title">About Celestia</h2>
                <p>Celestia is a Ranchi-based institute focused on aviation, air hostess training and hospitality. Our approach brings together industry knowledge, professional communication and personality development.</p>
                <p>Our educators, trainers and student-facing teams help learners build the confidence and practical skills to work in service-focused roles.</p>
                <a class="link-button standalone" href="#openings">Find your role <?= icon('arrow-up-right') ?></a>
            </div>
        </div>
    </section>

    <section class="section benefit-section" id="why" aria-labelledby="why-title">
        <div class="container">
            <div class="section-intro"><h2 id="why-title">Why Join Celestia?</h2></div>
            <div class="benefit-grid">
                <?php foreach ([
                    ['briefcase-business', 'Professional work environment', 'Work with a team focused on training and supporting students.'],
                    ['trending-up', 'Career growth', 'Develop your skills and grow your responsibilities as part of the institute.'],
                    ['badge-check', 'Attractive salary', 'Compensation is based on your skills and experience.'],
                ] as [$benefitIcon, $benefit, $detail]): ?>
                <article class="benefit">
                    <?= icon($benefitIcon) ?>
                    <h3><?= e($benefit) ?></h3>
                    <p><?= e($detail) ?></p>
                </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section contact-section" id="contact" aria-labelledby="contact-title">
        <div class="container contact-grid">
            <div>
                <p class="kicker">Ranchi, Jharkhand</p>
                <h2 id="contact-title">Contact Us</h2>
                <address>
                    <strong><?= e(BUSINESS) ?></strong><br>
                    Mall de Core, 6th Floor,<br>
                    Office No. 610, Lalpur Chowk,<br>
                    Ranchi, Jharkhand – 834001
                </address>
                <a class="button button-dark" href="<?= e(MAP_URL) ?>" target="_blank" rel="noopener noreferrer">
                    Get Directions <?= icon('arrow-up-right') ?>
                </a>
            </div>
            <div class="contact-links">
                <?php foreach ([
                    ['phone', 'Call', '+91 9110191893', 'tel:' . PHONE],
                    ['message-circle', 'WhatsApp', '+91 9110191893', WHATSAPP],
                    ['mail', 'Email', EMAIL, 'mailto:' . EMAIL],
                    ['globe', 'Website', 'celestiaaviation.in', BUSINESS_URL],
                ] as [$contactIcon, $label, $value, $url]): ?>
                <a href="<?= e($url) ?>"<?= str_starts_with($url, 'https://') ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                    <span class="icon-tile"><?= icon($contactIcon) ?></span>
                    <span><strong><?= e($label) ?></strong><span class="contact-value"><?= e($value) ?></span></span>
                    <?= icon('arrow-up-right') ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>
<?php siteFooter(); ?>
<a class="whatsapp-float" href="<?= WHATSAPP ?>" target="_blank" rel="noopener noreferrer" aria-label="Message Celestia on WhatsApp">
    <svg class="icon" aria-hidden="true" viewBox="0 0 24 24"><path d="M20.5 11.7a8.5 8.5 0 0 1-12.6 7.5l-4.4 1.1 1.2-4.3a8.5 8.5 0 1 1 15.8-4.3Z"/><path d="m9.2 7.9-1-.2c-.8.1-1.4 1-1.3 1.8.2 2.1 3.1 5.5 5.6 6.2 1.1.3 2.5 0 3-1l.2-.8-2.3-1.2-.8.9c-.2.2-.5.2-.7.1-1.1-.6-1.9-1.4-2.5-2.5-.1-.2-.1-.5.1-.7l.7-.8-.9-1.8Z"/></svg>
</a>
<?php require ROOT . '/src/views/registration.php'; ?>
<noscript><p class="noscript-message">Enable JavaScript to use the application form. For help, call <a href="tel:<?= PHONE ?>">+91 9110191893</a>.</p></noscript>
<script src="assets/js/main.js" defer></script>
<script src="assets/js/registration.js" defer></script>
</body>
</html>

