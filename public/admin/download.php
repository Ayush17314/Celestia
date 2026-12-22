<?php
declare(strict_types=1);

require dirname(__DIR__, 2) . '/src/bootstrap.php';
require ROOT . '/src/admin.php';

adminHeaders();
requireAdmin();
adminPost();

$scope = $_POST['scope'] ?? '';
if (!in_array($scope, ['all', 'filtered'], true)) {
    http_response_code(422);
    exit('Choose a valid export.');
}
$filters = $_SESSION['filters'] ?? candidateFilters([]);
session_write_close();

$book = new ExcelManager();
$filtered = $scope === 'filtered';
$bytes = $book->download($filtered ? filterCandidates($book->rows(), $filters) : null);
$filename = $filtered ? 'celestia_applications_filtered.xlsx' : 'celestia_applications.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($bytes));
echo $bytes;

