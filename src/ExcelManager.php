<?php
declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

final class DuplicateApplication extends RuntimeException {}
final class ApplicationNotFound extends RuntimeException {}

final class ExcelManager
{
    public const HEADERS = [
        'Serial Number', 'Application ID', 'Full Name', 'Mobile Number', 'Email Address',
        'City', 'State', 'Highest Qualification', 'Applied Position', 'Work Experience',
        'Previous Organisation', 'Expected Salary', 'Additional Information', 'Consent Status',
        'Application Date', 'Application Time', 'Application Status',
    ];
    private const NAME = 'celestia_applications.xlsx';

    private string $directory;
    private string $path;

    public function __construct()
    {
        if (!class_exists(Spreadsheet::class)) {
            throw new RuntimeException('Composer dependencies unavailable.');
        }
        $this->directory = privateDir();
        $this->path = $this->directory . '/' . self::NAME;
    }

    public function register(array $application): string
    {
        return $this->locked(LOCK_EX, function () use ($application): string {
            $book = $this->load();
            try {
                $sheet = $this->sheet($book);
                $rows = $this->dataRows($sheet);
                $serial = 0;
                $references = [];
                foreach ($rows as $row) {
                    $samePhone = substr(preg_replace('/[^0-9]/', '', (string) $row[3]), -10)
                        === substr($application['mobile'], -10);
                    $sameEmail = strtolower(trim((string) $row[4])) === $application['email'];
                    if ($row[8] === $application['position'] && ($samePhone || $sameEmail)) {
                        throw new DuplicateApplication();
                    }
                    $serial = max($serial, (int) $row[0]);
                    $references[(string) $row[1]] = true;
                }

                do {
                    $id = 'CEL-' . strtoupper(bin2hex(random_bytes(6)));
                } while (isset($references[$id]));

                $now = new DateTimeImmutable();
                $this->writeRow($sheet, $sheet->getHighestDataRow() + 1, [
                    $serial + 1, $id, ...array_map(static fn (string $field): string => $application[$field], array_keys(APPLICATION_FIELDS)),
                    'Consented', $now->format('Y-m-d'), $now->format('H:i:s'), 'Pending',
                ]);
                $this->save($book);
                return $id;
            } finally {
                $book->disconnectWorksheets();
            }
        });
    }

    public function rows(): array
    {
        return $this->locked(LOCK_SH, function (): array {
            $book = $this->load();
            try {
                return $this->dataRows($this->sheet($book));
            } finally {
                $book->disconnectWorksheets();
            }
        });
    }

    public function updateStatus(string $id, string $status): void
    {
        if (!in_array($status, STATUSES, true)) {
            throw new InvalidArgumentException('Invalid application status.');
        }
        $this->locked(LOCK_EX, function () use ($id, $status): void {
            $book = $this->load();
            try {
                $sheet = $this->sheet($book);
                for ($index = 2; $index <= $sheet->getHighestDataRow(); $index++) {
                    if ($sheet->getCell('B' . $index)->getValue() === $id) {
                        if ($sheet->getCell('Q' . $index)->getValue() !== $status) {
                            $sheet->setCellValueExplicit('Q' . $index, $status, DataType::TYPE_STRING);
                            $this->save($book);
                        }
                        return;
                    }
                }
                throw new ApplicationNotFound();
            } finally {
                $book->disconnectWorksheets();
            }
        });
    }

    public function download(?array $rows = null): string
    {
        if ($rows === null) {
            $bytes = $this->locked(LOCK_SH, function (): ?string {
                clearstatcache(true, $this->path);
                if (!file_exists($this->path)) {
                    return null;
                }
                $bytes = @file_get_contents($this->path);
                if ($bytes === false) {
                    throw new RuntimeException('Unable to read workbook download.');
                }
                return $bytes;
            });
            if ($bytes !== null) {
                return $bytes;
            }
        }
        $book = $this->newBook();
        $temp = null;
        try {
            $sheet = $this->sheet($book);
            foreach ($rows ?? [] as $index => $row) {
                $this->writeRow($sheet, $index + 2, $row);
            }
            $temp = $this->stage($book);
            $bytes = @file_get_contents($temp);
            if ($bytes === false) {
                throw new RuntimeException('Could not read the exported workbook.');
            }
            return $bytes;
        } finally {
            if ($temp !== null) {
                @unlink($temp);
            }
            $book->disconnectWorksheets();
        }
    }

    private function locked(int $mode, callable $operation): mixed
    {
        $handle = @fopen($this->directory . '/applications.lock', 'c');
        if ($handle === false) {
            throw new RuntimeException('Unable to open workbook lock.');
        }
        try {
            $deadline = microtime(true) + 8;
            do {
                if (flock($handle, $mode | LOCK_NB)) {
                    return $operation();
                }
                usleep(50_000);
            } while (microtime(true) < $deadline);
            throw new RuntimeException('Workbook lock timed out.');
        } finally {
            fclose($handle);
        }
    }

    private function load(): Spreadsheet
    {
        clearstatcache(true, $this->path);
        if (!file_exists($this->path)) {
            return $this->newBook();
        }
        return (new XlsxReader())->load($this->path);
    }

    private function sheet(Spreadsheet $book): Worksheet
    {
        $sheet = $book->getSheetByName('Applications');
        if ($sheet === null || $sheet->rangeToArray('A1:Q1', null, false, false)[0] !== self::HEADERS) {
            throw new RuntimeException('Workbook schema does not match.');
        }
        return $sheet;
    }

    private function newBook(): Spreadsheet
    {
        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Applications');
        $sheet->fromArray(self::HEADERS);
        $sheet->freezePane('A2');
        $sheet->setAutoFilter('A1:Q1');
        $sheet->getRowDimension(1)->setRowHeight(30);
        $sheet->getStyle('A1:Q1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'F8F5EF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '22201A']],
            'alignment' => ['vertical' => 'center'],
        ]);
        $widths = [16, 23, 30, 21, 36, 23, 23, 27, 44, 22, 32, 21, 52, 17, 19, 19, 24];
        foreach ($widths as $index => $width) {
            $sheet->getColumnDimension(chr(65 + $index))->setWidth($width);
        }
        return $book;
    }

    private function dataRows(Worksheet $sheet): array
    {
        $lastRow = $sheet->getHighestDataRow();
        if ($lastRow < 2) {
            return [];
        }
        return array_values(array_filter(
            $sheet->rangeToArray('A2:Q' . $lastRow, '', false, false),
            static fn (array $row): bool => $row[1] !== '',
        ));
    }

    private function writeRow(Worksheet $sheet, int $number, array $values): void
    {
        foreach ($values as $index => $value) {
            $sheet->setCellValueExplicit(
                chr(65 + $index) . $number,
                $index === 0 ? (int) $value : (string) $value,
                $index === 0 ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING,
            );
        }
        $sheet->getStyle('M' . $number)->getAlignment()->setWrapText(true);
    }

    private function stage(Spreadsheet $book): string
    {
        $sheet = $this->sheet($book);
        $sheet->setAutoFilter('A1:Q' . $sheet->getHighestDataRow());
        $path = tempnam($this->directory, 'workbook-');
        if ($path === false || !insidePath($path, $this->directory)) {
            if (is_string($path)) {
                @unlink($path);
            }
            throw new RuntimeException('Could not stage workbook in private storage.');
        }
        try {
            $writer = new XlsxWriter($book);
            $writer->setPreCalculateFormulas(false);
            $writer->save($path);
            $handle = @fopen($path, 'r+b');
            if ($handle === false) {
                throw new RuntimeException('Unable to open the staged workbook.');
            }
            try {
                if (!fsync($handle)) {
                    throw new RuntimeException('Unable to flush the staged workbook.');
                }
            } finally {
                fclose($handle);
            }
            return $path;
        } catch (Throwable $error) {
            @unlink($path);
            throw $error;
        }
    }

    private function save(Spreadsheet $book): void
    {
        $temp = $this->stage($book);
        try {
            if (file_exists($this->path)) {
                $this->backup();
            }
            // Rename on the same volume. Keep the current workbook if replacement fails.
            if (!@rename($temp, $this->path)) {
                throw new RuntimeException('Unable to replace workbook.');
            }
        } finally {
            if (is_file($temp)) {
                @unlink($temp);
            }
        }
    }

    private function backup(): void
    {
        $directory = privateDir('backups');
        $temporary = tempnam($directory, 'backup-');
        if ($temporary === false || !insidePath($temporary, $directory)) {
            if (is_string($temporary)) {
                @unlink($temporary);
            }
            throw new RuntimeException('Unable to stage a private backup.');
        }
        $name = $directory . '/applications-' . (new DateTimeImmutable())->format('Ymd-His-u')
            . '-' . bin2hex(random_bytes(4)) . '.xlsx';
        try {
            if (!@copy($this->path, $temporary) || !@rename($temporary, $name)) {
                throw new RuntimeException('Unable to create a workbook backup.');
            }
        } finally {
            if (is_file($temporary)) {
                @unlink($temporary);
            }
        }
        $backups = glob($directory . '/applications-*.xlsx') ?: [];
        rsort($backups, SORT_STRING);
        foreach (array_slice($backups, 10) as $old) {
            if (!@unlink($old)) {
                technicalError('backup_prune', new RuntimeException());
            }
        }
    }
}

