<?php
declare(strict_types=1);

require ROOT . '/src/views/layout.php';

function adminHeader(string $title, bool $signedIn = true): void
{
    pageHead($title . ' | Celestia Recruitment', 'Celestia recruitment administration.', '', '../');
    ?>
<header class="site-header admin-header">
    <div class="container nav-shell">
        <a class="brand" href="<?= $signedIn ? 'dashboard.php' : '../' ?>">
            <img src="../assets/images/celestia-logo.webp" width="228" height="62" alt="<?= e(BUSINESS) ?>">
        </a>
        <?php if ($signedIn): ?>
        <form action="logout.php" method="post">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <button class="button button-outline" type="submit">Sign out <?= icon('log-out', '../') ?></button>
        </form>
        <?php endif; ?>
    </div>
</header>
    <?php
}

function adminPost(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit('Use POST for this action.');
    }
    if (!validCsrf($_POST['csrf'] ?? null)) {
        http_response_code(403);
        exit('Your form session has expired. Return to the dashboard and try again.');
    }
}

function candidateFilters(array $input): array
{
    $filters = ['q' => '', 'position' => '', 'from' => '', 'to' => '', 'experience' => '', 'status' => ''];
    foreach ($filters as $field => $default) {
        if (isset($input[$field]) && is_string($input[$field]) && mb_check_encoding($input[$field], 'UTF-8')) {
            $filters[$field] = mb_substr(trim($input[$field]), 0, 120);
        }
    }
    foreach (['position' => array_keys(JOBS), 'experience' => EXPERIENCES, 'status' => STATUSES] as $field => $options) {
        if (!in_array($filters[$field], $options, true)) {
            $filters[$field] = '';
        }
    }
    foreach (['from', 'to'] as $field) {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $filters[$field], $date)
            || !checkdate((int) $date[2], (int) $date[3], (int) $date[1])) {
            $filters[$field] = '';
        }
    }
    return $filters;
}

function filterCandidates(array $rows, array $filters): array
{
    return array_values(array_filter($rows, static function (array $row) use ($filters): bool {
        foreach (['position' => 8, 'experience' => 9, 'status' => 16] as $field => $column) {
            if ($filters[$field] !== '' && $filters[$field] !== $row[$column]) {
                return false;
            }
        }
        if (($filters['from'] !== '' && $row[14] < $filters['from'])
            || ($filters['to'] !== '' && $row[14] > $filters['to'])) {
            return false;
        }
        if ($filters['q'] === '') {
            return true;
        }
        foreach ([1, 2, 3, 4, 5, 6, 7, 8, 10] as $column) {
            if (mb_stripos((string) $row[$column], $filters['q']) !== false) {
                return true;
            }
        }
        return false;
    }));
}

function adminSelect(string $id, string $label, array $options, string $selected, ?string $emptyLabel = null): void
{
    ?>
    <div class="field">
        <label for="<?= e($id) ?>"><?= e($label) ?></label>
        <select id="<?= e($id) ?>" name="<?= e($id) ?>">
            <?php if ($emptyLabel !== null): ?><option value=""><?= e($emptyLabel) ?></option><?php endif; ?>
            <?php foreach ($options as $option): ?>
                <option value="<?= e($option) ?>"<?= $option === $selected ? ' selected' : '' ?>><?= e($option) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php
}

function statusClass(string $status): string
{
    return strtolower(str_replace(' ', '-', $status));
}

