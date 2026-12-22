<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';
require ROOT . '/src/views/layout.php';

pageHead('Privacy Policy | Celestia Careers', 'How Celestia collects and handles information submitted with recruitment applications.', 'privacy-policy.php');
siteHeader(false);
?>
<main id="main" class="section policy">
    <div class="container reading">
        <a class="link-button standalone" href="./">Back to Careers <?= icon('arrow-up-right') ?></a>
        <h1>Privacy Policy</h1>
        <p>This notice applies to recruitment applications submitted to <?= e(BUSINESS) ?>.</p>

        <h2>Information we collect</h2>
        <p>The application form asks for your name, mobile number, email address, city, state, highest qualification, preferred position, experience and consent. You may also provide your previous organisation, expected salary and additional information. We record your application reference, submission time and recruiting status.</p>
        <p>Please keep Aadhaar, PAN, bank details and other sensitive information out of your application.</p>

        <h2>How we use your information</h2>
        <p>Celestia uses your application to review your suitability, identify duplicate applications and contact shortlisted candidates about their application. The site uses session cookies to protect form submissions and remember when the application popup has opened. A short-lived rate-limit record derived from your IP address helps reduce spam.</p>

        <h2>Storage and access</h2>
        <p>Applications are stored in an Excel workbook in private server storage. Access to the workbook, downloads and backups is restricted to authorised personnel who need access for recruitment or system administration.</p>

        <h2>Retention and data requests</h2>
        <p>Contact Celestia to ask about retention for your application or to request access, correction or deletion of your information. Contact us at <a href="mailto:<?= EMAIL ?>"><?= EMAIL ?></a> or write to Celestia, Mall de Core, 6th Floor, Office No. 610, Lalpur Chowk, Ranchi, Jharkhand – 834001.</p>
    </div>
</main>
<?php siteFooter(); ?>
<script src="assets/js/main.js" defer></script>
</body>
</html>

