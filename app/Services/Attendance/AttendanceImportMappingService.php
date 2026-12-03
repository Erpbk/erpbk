<?php

namespace App\Services\Attendance;

use App\Services\ExcelImport\ExcelImportMappingService;
use App\Support\ExcelImport\ExcelImportMappingRegistry;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class AttendanceImportMappingService
{
    public function __construct(
        private readonly ExcelImportMappingService $excelMappings
    ) {
    }

    public static function moduleKeyForRefType(string $refType): string
    {
        return $refType === 'rider'
            ? ExcelImportMappingRegistry::MODULE_ATTENDANCE_RIDER
            : ExcelImportMappingRegistry::MODULE_ATTENDANCE_EMPLOYEE;
    }

    /**
     * @return array<string, string>
     */
    public static function fieldLabels(): array
    {
        return [
            'name' => 'Name',
            'date' => 'Date',
            'status' => 'Status',
            'check_in' => 'Check In',
            'check_out' => 'Check Out',
        ];
    }

    /**
     * 1-based Excel column indexes (A=1).
     *
     * @return array<string, int>
     */
    public static function defaultColumnMappings(): array
    {
        return [
            'name' => 1,
            'date' => 2,
            'status' => 3,
            'check_in' => 4,
            'check_out' => 5,
        ];
    }

    public static function defaultHeaderRowsToSkip(): int
    {
        return 1;
    }

    /**
     * Resolve mappings for import UI / processing. Always returns usable defaults
     * when a project/employee mapping has not been saved yet.
     *
     * @return array{
     *   configured: bool,
     *   module_key: string,
     *   header_rows_to_skip: int,
     *   column_mappings: array<string, int>,
     *   ordered_field_keys: list<string>
     * }
     */
    public function resolveForImport(string $refType, ?int $projectId = null): array
    {
        $refType = $refType === 'rider' ? 'rider' : 'employee';
        $moduleKey = self::moduleKeyForRefType($refType);
        $scopeId = $refType === 'rider' ? $projectId : null;

        $defaults = self::defaultColumnMappings();
        $resolved = $this->excelMappings->resolve($moduleKey, $scopeId);

        $mappings = [];
        foreach ($defaults as $field => $defaultCol) {
            $stored = $resolved['column_mappings'][$field] ?? null;
            $mappings[$field] = ($stored !== null && $stored !== '')
                ? max(1, (int) $stored)
                : $defaultCol;
        }

        // Keep only mapped optional fields when a saved config intentionally omitted them.
        if ($resolved['configured']) {
            foreach (['status', 'check_in', 'check_out'] as $optional) {
                if (! array_key_exists($optional, $resolved['column_mappings'])) {
                    unset($mappings[$optional]);
                }
            }
        }

        return [
            'configured' => (bool) $resolved['configured'],
            'module_key' => $moduleKey,
            'header_rows_to_skip' => $resolved['configured']
                ? max(0, (int) $resolved['header_rows_to_skip'])
                : self::defaultHeaderRowsToSkip(),
            'column_mappings' => $mappings,
            'ordered_field_keys' => array_keys($mappings),
        ];
    }

    /**
     * Preview payloads keyed by project id (rider) or "0" (employee).
     *
     * @return array<int|string, array{header_rows_to_skip:int,column_mappings:array<string,int>,configured:bool}>
     */
    public function previewConfigs(string $refType): array
    {
        $refType = $refType === 'rider' ? 'rider' : 'employee';
        if ($refType !== 'rider') {
            $resolved = $this->resolveForImport('employee', null);

            return [
                0 => [
                    'header_rows_to_skip' => $resolved['header_rows_to_skip'],
                    'column_mappings' => $resolved['column_mappings'],
                    'configured' => $resolved['configured'],
                ],
            ];
        }

        $payload = [];
        $scopes = $this->excelMappings->scopeOptions(
            $this->excelMappings->profile(ExcelImportMappingRegistry::MODULE_ATTENDANCE_RIDER)
        );
        foreach ($scopes as $scope) {
            $id = (int) $scope->id;
            $resolved = $this->resolveForImport('rider', $id);
            $payload[$id] = [
                'header_rows_to_skip' => $resolved['header_rows_to_skip'],
                'column_mappings' => $resolved['column_mappings'],
                'configured' => $resolved['configured'],
            ];
        }

        return $payload;
    }

    /**
     * Read spreadsheet/CSV rows as list of string cells (no header skipping).
     *
     * @return list<list<string>>
     */
    public function readUploadedRows(UploadedFile $file, int $maxRows = 20000, int $maxCols = 40): array
    {
        $extension = strtolower((string) $file->getClientOriginalExtension());
        if (! in_array($extension, ['xlsx', 'xls', 'csv', 'txt'], true)) {
            throw new \InvalidArgumentException('Please upload a valid .xlsx, .xls, or .csv file.');
        }

        $readerType = match ($extension) {
            'csv', 'txt' => 'Csv',
            'xls' => 'Xls',
            default => 'Xlsx',
        };

        $reader = IOFactory::createReader($readerType);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(false);
        }

        $spreadsheet = $reader->load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = (int) $sheet->getHighestRow();
        $highestColumn = $sheet->getHighestColumn() ?: 'A';
        $highestColIndex = max(1, (int) Coordinate::columnIndexFromString($highestColumn));
        $previewRows = min($highestRow, $maxRows);
        $previewCols = min($highestColIndex, $maxCols);

        $rows = [];
        for ($row = 1; $row <= $previewRows; $row++) {
            $cells = [];
            for ($col = 1; $col <= $previewCols; $col++) {
                $coordinate = Coordinate::stringFromColumnIndex($col) . $row;
                $cells[] = $this->formatCell($sheet->getCell($coordinate));
            }
            $rows[] = $cells;
        }

        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        return $rows;
    }

    /**
     * @param  array<string, int>  $columnMappings  1-based
     * @param  list<list<string>>  $rows
     * @return list<array{name:string,date:string,status:string,check_in:string,check_out:string,row:int}>
     */
    public function mapRows(array $rows, array $columnMappings, int $headerRowsToSkip): array
    {
        $skip = max(0, $headerRowsToSkip);
        $mapped = [];

        foreach ($rows as $index => $row) {
            if ($index < $skip) {
                continue;
            }
            if (! is_array($row) || count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $pick = function (string $field) use ($row, $columnMappings): string {
                if (! isset($columnMappings[$field])) {
                    return '';
                }
                $col = max(1, (int) $columnMappings[$field]) - 1;

                return trim((string) ($row[$col] ?? ''));
            };

            $mapped[] = [
                'name' => $pick('name'),
                'date' => $pick('date'),
                'status' => $pick('status'),
                'check_in' => $pick('check_in'),
                'check_out' => $pick('check_out'),
                'row' => $index + 1,
            ];
        }

        return $mapped;
    }

    private function formatCell(Cell $cell): string
    {
        try {
            $value = $cell->getCalculatedValue();
        } catch (\Throwable $e) {
            try {
                $value = $cell->getOldCalculatedValue();
            } catch (\Throwable $e2) {
                $value = $cell->getValue();
            }
        }

        if ($value === null || $value === '') {
            return '';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_numeric($value)) {
            $numeric = (float) $value;
            if (ExcelDate::isDateTime($cell) || ($numeric >= 36526 && $numeric <= 73415)) {
                try {
                    return ExcelDate::excelToDateTimeObject($numeric)->format('Y-m-d');
                } catch (\Throwable $e) {
                    // fall through
                }
            }
            if (abs($numeric - round($numeric)) > 0.0000001) {
                return number_format($numeric, 2, '.', '');
            }

            return (string) (int) round($numeric);
        }

        $formatted = $cell->getFormattedValue();

        return is_scalar($formatted) || $formatted === null ? (string) $formatted : '';
    }
}
