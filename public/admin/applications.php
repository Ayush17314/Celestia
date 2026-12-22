<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/bootstrap.php';
require ROOT . '/src/admin.php';

adminHeaders();
requireAdmin();
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST') {
    adminPost();
} elseif (!in_array($method, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}

$id = ($method === 'POST' ? $_POST['id'] : $_GET['id']) ?? '';
if (!is_string($id) || !preg_match('/^CEL-[A-F0-9]{12}$/D', $id)) {
    http_response_code(404);
    exit('Application not found.');
}

$book = new ExcelManager();
if ($method === 'POST') {
    $status = $_POST['status'] ?? '';
    if (!in_array($status, STATUSES, true)) {
        http_response_code(422);
        exit('Choose a valid application status.');
    }
    try {
        $book->updateStatus($id, $status);
    } catch (ApplicationNotFound) {
        http_response_code(404);
        exit('Application not found.');
    }
    $_SESSION['status_updated'] = $id;
    header('Location: applications.php?id=' . urlencode($id), true, 303);
    exit;
}
$token = csrfToken();
$updated = ($_SESSION['status_updated'] ?? '') === $id;
if ($updated) {
    unset($_SESSION['status_updated']);
}
session_write_close();
$candidate = null;
foreach ($book->rows() as $row) {
    if ($row[1] === $id) {
        $candidate = $row;
        break;
    }
}
if ($candidate === null) {
    http_response_code(404);
    exit('Application not found.');
}
adminHeader('Application ' . $id);
?>
<main id="main" class="section admin-main">
    <div class="container">
        <a class="link-button" href="dashboard.php#applications">Back to Applications</a>
        <div class="admin-heading candidate-heading">
            <div><p class="kicker"><?= e($id) ?></p><h1><?= e($candidate[2]) ?></h1></div>
            <span class="status <?= e(statusClass((string) $candidate[16])) ?>"><?= e($candidate[16]) ?></span>
        </div>
        <?php if ($updated): ?><p class="update-success" role="status">Application status updated.</p><?php endif; ?>
        <div class="candidate-layout">
            <section class="admin-panel" aria-labelledby="details-title">
                <h2 id="details-title">Candidate Details</h2>
                <dl class="candidate-details">
                    <?php foreach (ExcelManager::HEADERS as $index => $label): ?>
                    <div>
                        <dt><?= e($label) ?></dt>
                        <dd><?= $candidate[$index] === '' ? '—' : e((string) $candidate[$index]) ?></dd>
                    </div>
                    <?php endforeach; ?>
                </dl>
            </section>
            <section class="admin-panel" aria-labelledby="status-title">
                <h2 id="status-title">Update Status</h2>
                <form action="applications.php" method="post" class="status-form">
                    <input type="hidden" name="csrf" value="<?= e($token) ?>">
                    <input type="hidden" name="id" value="<?= e($id) ?>">
                    <?php adminSelect('status', 'Application status', STATUSES, (string) $candidate[16]); ?>
                    <button class="button button-gold" type="submit">Save Status</button>
                </form>
            </section>
        </div>
    </div>
</main>
</body>
</html>

