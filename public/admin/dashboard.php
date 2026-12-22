<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/bootstrap.php';
require ROOT . '/src/admin.php';

adminHeaders();
requireAdmin();

$filterError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    adminPost();
    $submitted = candidateFilters(isset($_POST['clear']) ? [] : $_POST);
    if ($submitted['from'] !== '' && $submitted['to'] !== '' && $submitted['from'] > $submitted['to']) {
        http_response_code(422);
        $filterError = 'The start date must be on or before the end date.';
    } else {
        $_SESSION['filters'] = $submitted;
        header('Location: dashboard.php#applications', true, 303);
        exit;
    }
} elseif (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD, POST');
    http_response_code(405);
    exit;
}

$filters = $_SESSION['filters'] ?? candidateFilters([]);
$formFilters = $filterError === '' ? $filters : $submitted;
$token = csrfToken();
session_write_close();
$rows = (new ExcelManager())->rows();
$counts = array_fill_keys(array_keys(JOBS), 0);
foreach ($rows as $row) {
    $position = (string) $row[8];
    $counts[$position] = ($counts[$position] ?? 0) + 1;
}
$matching = filterCandidates(array_reverse($rows), $filters);
$pageCount = max(1, (int) ceil(count($matching) / 25));
$requestedPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
$page = min(max(1, $requestedPage), $pageCount);
$visible = array_slice($matching, ($page - 1) * 25, 25);
adminHeader('Dashboard');
?>
<main id="main" class="section admin-main">
    <div class="container">
        <div class="admin-heading">
            <div>
                <p class="kicker">Celestia Careers</p>
                <h1>Recruitment Dashboard</h1>
            </div>
            <form action="download.php" method="post">
                <input type="hidden" name="csrf" value="<?= e($token) ?>">
                <button class="button button-dark" type="submit" name="scope" value="all">Download Workbook <?= icon('download', '../') ?></button>
            </form>
        </div>
        <section class="summary" aria-label="Applications by position">
            <article class="summary-total"><p>Total applications</p><strong><?= count($rows) ?></strong></article>
            <?php foreach ($counts as $position => $count): ?>
            <article><p><?= e($position) ?></p><strong><?= $count ?></strong></article>
            <?php endforeach; ?>
        </section>
        <section class="admin-panel" id="applications" aria-labelledby="applications-heading">
            <div class="admin-heading">
                <div><h2 id="applications-heading">Applications</h2><p><?= count($matching) ?> matching</p></div>
                <form method="post" action="download.php">
                    <input type="hidden" name="csrf" value="<?= e($token) ?>">
                    <button class="button button-dark" type="submit" name="scope" value="filtered">Export Filtered <?= icon('download', '../') ?></button>
                </form>
            </div>
            <?php if ($filterError !== ''): ?><p class="form-error" role="alert"><?= e($filterError) ?></p><?php endif; ?>
            <form class="filter-form" method="post" action="dashboard.php#applications">
                <input type="hidden" name="csrf" value="<?= e($token) ?>">
                <div class="filter-grid">
                    <div class="field search-field"><label for="q">Search applications</label><input id="q" name="q" type="search" value="<?= e($formFilters['q']) ?>" maxlength="120" placeholder="Name, email or reference"></div>
                    <?php adminSelect('position', 'Position', array_keys(JOBS), $formFilters['position'], 'All positions'); ?>
                    <?php adminSelect('experience', 'Experience', EXPERIENCES, $formFilters['experience'], 'All experience'); ?>
                    <?php adminSelect('status', 'Status', STATUSES, $formFilters['status'], 'All statuses'); ?>
                    <div class="field"><label for="from">From date</label><input id="from" name="from" type="date" value="<?= e($formFilters['from']) ?>"></div>
                    <div class="field"><label for="to">To date</label><input id="to" name="to" type="date" value="<?= e($formFilters['to']) ?>"></div>
                </div>
                <div class="admin-actions">
                    <button class="button button-gold" type="submit">Apply Filters <?= icon('search', '../') ?></button>
                    <button class="button button-secondary" type="submit" name="clear" value="yes" formnovalidate>Clear</button>
                </div>
            </form>
            <?php if ($visible === []): ?>
            <p class="empty-state"><?= $rows === [] ? 'No applications have been received yet.' : 'No applications match these filters.' ?></p>
            <?php else: ?>
            <div class="table-scroll" tabindex="0" role="region" aria-label="Applications table">
                <table>
                    <thead><tr><th scope="col">Candidate</th><th scope="col">Position</th><th scope="col">Experience</th><th scope="col">Date</th><th scope="col">Status</th><th scope="col">Details</th></tr></thead>
                    <tbody>
                    <?php foreach ($visible as $row): ?>
                    <tr>
                        <td><strong><?= e($row[2]) ?></strong><small><?= e($row[1]) ?></small></td>
                        <td><?= e($row[8]) ?></td><td><?= e($row[9]) ?></td><td><?= e($row[14]) ?></td>
                        <td><span class="status <?= e(statusClass((string) $row[16])) ?>"><?= e($row[16]) ?></span></td>
                        <td><a class="link-button" href="applications.php?id=<?= urlencode((string) $row[1]) ?>" aria-label="View application <?= e($row[1]) ?>">View <?= icon('arrow-up-right', '../') ?></a></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($pageCount > 1): ?>
            <nav class="pagination" aria-label="Application pages">
                <?php if ($page > 1): ?><a href="?page=<?= $page - 1 ?>#applications">Previous</a><?php endif; ?>
                <span>Page <?= $page ?> of <?= $pageCount ?></span>
                <?php if ($page < $pageCount): ?><a href="?page=<?= $page + 1 ?>#applications">Next</a><?php endif; ?>
            </nav>
            <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</main>
</body>
</html>

