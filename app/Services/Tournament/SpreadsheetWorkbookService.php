<?php

declare(strict_types=1);

namespace App\Services\Tournament;

use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\ReaderInterface;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Throwable;

class SpreadsheetWorkbookService
{
    private const MAX_REPORT_LOGS = 100;

    /**
     * Build a consistent import summary and row-level log report payload.
     *
     * @param array<string, int|string> $details
     * @param list<array{row: string, status: string, label: string, message: string}> $logs
     * @return array<string, mixed>
     */
    public function buildImportReport(
        string $scope,
        string $title,
        int $processed,
        int $succeeded,
        int $skipped,
        int $failed,
        array $details,
        array $logs,
    ): array {
        $totalLogs = count($logs);

        return [
            'scope'          => $scope,
            'title'          => $title,
            'processed'      => $processed,
            'succeeded'      => $succeeded,
            'skipped'        => $skipped,
            'failed'         => $failed,
            'details'        => $details,
            'logs'           => array_slice($logs, 0, self::MAX_REPORT_LOGS),
            'truncated_logs' => max(0, $totalLogs - self::MAX_REPORT_LOGS),
        ];
    }
    /**
     * Write a plain .xlsx workbook to a temporary file and return its path.
     *
     * @param list<string> $headerRow
     * @param list<list<string>> $rows
     */
    public function writeXlsx(string $filenamePrefix, array $headerRow, array $rows): string
    {
        return $this->writeMultiSheetXlsx($filenamePrefix, [
            [
                'name'   => 'Sheet1',
                'header' => $headerRow,
                'rows'   => $rows,
            ],
        ]);
    }

    /**
     * Write a multi-sheet plain .xlsx workbook to a temporary file and return its path.
     *
     * @param list<array{name: string, header: list<string>, rows: list<list<string>>}> $sheets
     */
    public function writeMultiSheetXlsx(string $filenamePrefix, array $sheets): string
    {
        $tempPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $filenamePrefix . Str::random(10) . '.xlsx';
        $writer   = new XlsxWriter();
        $writer->openToFile($tempPath);

        foreach ($sheets as $index => $sheetSpec) {
            $sheet = $index === 0 ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $sheet->setName(substr($sheetSpec['name'], 0, 31));

            $writer->addRow(Row::fromValues($sheetSpec['header']));

            foreach ($sheetSpec['rows'] as $rowValues) {
                $writer->addRow(Row::fromValues($rowValues));
            }
        }

        $writer->close();

        return $tempPath;
    }

    /**
     * Read all non-blank rows across all worksheets of an uploaded .xlsx or .csv file.
     *
     * @return list<array{
     *     index: int,
     *     name: string,
     *     rows: list<array{row_number: int, cells: list<string>}>
     * }>
     *
     * @throws ValidationException
     */
    public function readAllSheets(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $reader    = $this->createReader($extension);

        try {
            $reader->open($file->getRealPath());
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'file' => 'Unable to read spreadsheet file: ' . $e->getMessage(),
            ]);
        }

        $sheets = [];
        $index  = 0;

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $sheetRows = [];
                foreach ($sheet->getRowIterator() as $rowIndex => $row) {
                    $cells = array_map(fn ($value): string => $this->normalizeCell($value), $row->toArray());

                    if ($this->isBlankRow($cells)) {
                        continue;
                    }

                    $sheetRows[] = [
                        'row_number' => (int) $rowIndex,
                        'cells'      => $cells,
                    ];
                }

                $sheets[] = [
                    'index' => $index,
                    'name'  => method_exists($sheet, 'getName') ? (string) $sheet->getName() : "Sheet" . ($index + 1),
                    'rows'  => $sheetRows,
                ];
                $index++;
            }
        } finally {
            $reader->close();
        }

        return $sheets;
    }

    /**
     * Read the first worksheet of an uploaded .xlsx or .csv file and resolve its column mapping.
     *
     * @param array<string, list<string>> $headerAliases
     * @param list<string> $requiredColumns
     * @return array{
     *     column_map: array<string, int>,
     *     rows: list<array{row_number: int, cells: list<string>}>
     * }
     *
     * @throws ValidationException
     */
    public function readSpreadsheet(
        UploadedFile $file,
        array $headerAliases,
        array $requiredColumns,
        string $missingHeaderMessage,
    ): array {
        $extension = strtolower($file->getClientOriginalExtension());
        $reader    = $this->createReader($extension);

        try {
            $reader->open($file->getRealPath());
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'file' => 'Unable to read spreadsheet file: ' . $e->getMessage(),
            ]);
        }

        $columnMap = null;
        $rows      = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $rowIndex => $row) {
                    $cells = array_map(fn ($value): string => $this->normalizeCell($value), $row->toArray());

                    if ($this->isBlankRow($cells)) {
                        continue;
                    }

                    if ($columnMap === null) {
                        $columnMap = $this->resolveHeaderMap($cells, $headerAliases, $requiredColumns);
                        continue;
                    }

                    $rows[] = [
                        'row_number' => (int) $rowIndex,
                        'cells'      => $cells,
                    ];
                }

                break; // First worksheet only
            }
        } finally {
            $reader->close();
        }

        if ($columnMap === null) {
            throw ValidationException::withMessages([
                'file' => $missingHeaderMessage,
            ]);
        }

        return [
            'column_map' => $columnMap,
            'rows'       => $rows,
        ];
    }

    /**
     * @param list<string> $cells
     * @param array<string, int> $columnMap
     */
    public function pickCell(array $cells, array $columnMap, string $key): ?string
    {
        if (! isset($columnMap[$key])) {
            return null;
        }

        return $cells[$columnMap[$key]] ?? null;
    }

    /**
     * @param list<string> $cells
     * @param array<string, int> $columnMap
     */
    public function pickNullableCell(array $cells, array $columnMap, string $key): ?string
    {
        $val = $this->pickCell($cells, $columnMap, $key);

        return ($val === null || $val === '') ? null : $val;
    }

    private function createReader(string $extension): ReaderInterface
    {
        return match ($extension) {
            'csv', 'txt' => new CsvReader(),
            default      => new XlsxReader(),
        };
    }

    /**
     * @param list<string> $headerCells
     * @param array<string, list<string>> $headerAliases
     * @param list<string> $requiredColumns
     * @return array<string, int>
     *
     * @throws ValidationException
     */
    public function resolveHeaderMap(
        array $headerCells,
        array $headerAliases,
        array $requiredColumns,
        string $sheetLabel = '',
    ): array {
        $map = [];

        foreach ($headerCells as $idx => $rawHeader) {
            $normalized = strtolower((string) preg_replace('/[^a-z0-9]+/i', '_', trim($rawHeader)));
            $normalized = trim($normalized, '_');

            foreach ($headerAliases as $canonical => $aliases) {
                if (in_array($normalized, $aliases, true) && ! isset($map[$canonical])) {
                    $map[$canonical] = $idx;
                }
            }
        }

        $prefix = $sheetLabel !== '' ? "{$sheetLabel}: " : '';
        foreach ($requiredColumns as $required) {
            if (! isset($map[$required])) {
                throw ValidationException::withMessages([
                    'file' => "{$prefix}Missing required \"{$required}\" column in the header row.",
                ]);
            }
        }

        return $map;
    }

    private function normalizeCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_float($value)) {
            if (floor($value) === $value) {
                return sprintf('%.0f', $value);
            }

            return trim((string) $value);
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return trim((string) $value);
    }

    /**
     * @param list<string> $cells
     */
    private function isBlankRow(array $cells): bool
    {
        foreach ($cells as $cell) {
            if ($cell !== '') {
                return false;
            }
        }

        return true;
    }
}

