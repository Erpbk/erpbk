<?php

namespace App\Imports;

use App\Models\salik;
use App\Models\Bikes;
use App\Models\Riders;
use App\Models\BikeHistory;
use App\Models\BikeRentCompany;
use App\Models\FailedSalikImport;
use App\Services\ActivityLogger;
use App\Support\ExcelDate;
use App\Support\ExcelSlashDateFormat;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use DB;
use Auth;
use Carbon\Carbon;

class SalikImport extends DefaultValueBinder implements ToCollection, WithCustomValueBinder
{
    protected const END_OF_DATA_THRESHOLD = 5;

    protected $adminChargePerSalik;
    protected $salikVatPercent;
    protected $adminVatPercent;
    protected $columnMap;
    protected $importBatchId;
    protected $affectedInvoiceGroups = [];
    /** @var string 'own'|numeric leasing company id */
    protected $leasingCompanyFilter;
    /** @var string ExcelSlashDateFormat::ORDER_DMY|ORDER_MDY */
    protected $slashDateOrder = ExcelSlashDateFormat::ORDER_DMY;

    /** Summary counts available after import (for UI / controller). */
    public int $importedCount = 0;
    public int $updatedCount = 0;
    public int $missingDataCount = 0;
    public int $duplicateCount = 0;
    public int $noBikeCount = 0;
    public int $wrongCompanyCount = 0;
    public int $noRiderCount = 0;
    public int $noAccountCount = 0;
    public int $notSalikCount = 0;
    public int $rowCount = 0;
    public int $uniqueTransactionCount = 0;

    /** @var array<int, string> */
    public array $skippedLog = [];

    public function __construct($adminChargePerSalik = 0, array $columnMap = [], $salikVatPercent = 0, $adminVatPercent = 0, $leasingCompanyFilter = 'own')
    {
        $this->adminChargePerSalik = round((float) $adminChargePerSalik, 2);
        $this->salikVatPercent = (float) $salikVatPercent;
        $this->adminVatPercent = (float) $adminVatPercent;
        $this->columnMap = $columnMap ?: $this->defaultColumnMap();
        $this->leasingCompanyFilter = $leasingCompanyFilter === 'own' || $leasingCompanyFilter === null || $leasingCompanyFilter === ''
            ? 'own'
            : (string) $leasingCompanyFilter;
        $this->importBatchId = 'batch_' . time() . '_' . Auth::id();
    }

    /**
     * Keep slash/dash date strings as text so we can parse them as d/m/Y (not US m/d/Y).
     * Excel serial numbers are still accepted via numeric path in ExcelDate::parse.
     */
    public function bindValue(Cell $cell, $value)
    {
        if (is_string($value)) {
            $trimmed = trim($value);
            // d/m/Y or d-m-Y (optional time, optional am/pm) — do not let PhpSpreadsheet auto-cast to DateTime
            if (preg_match('/^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}(?:\s+\d{1,2}:\d{2}(?::\d{2})?(?:\s*[AaPp][Mm])?)?$/', $trimmed)) {
                $cell->setValueExplicit($trimmed, DataType::TYPE_STRING);
                return true;
            }
        }

        return parent::bindValue($cell, $value);
    }

    /**
     * Default 1-based columns matching Salik portal "ViewTrips" exports
     * (leading blank columns A–B are normal).
     */
    private function defaultColumnMap(): array
    {
        return [
            'transaction_id' => 3,
            'trip_date' => 4,
            'trip_time' => 6,
            'transaction_post_date' => 7,
            'toll_gate' => 8,
            'direction' => 10,
            'tag_number' => 11,
            'plate' => 16,
            'amount' => 17,
            'billing_month' => null,
            'admin_charges' => null,
        ];
    }

    /**
     * Read a cell by 1-based mapped column key.
     */
    private function cell($row, string $key)
    {
        $col = $this->columnMap[$key] ?? null;
        if ($col === null || $col === '') {
            return null;
        }

        $index = ((int) $col) - 1;
        if ($row instanceof Collection) {
            return $row->get($index);
        }

        return is_array($row) ? ($row[$index] ?? null) : null;
    }

    private function isMapped(string $key): bool
    {
        $col = $this->columnMap[$key] ?? null;
        return $col !== null && $col !== '';
    }

    /**
     * Admin charge priority: mapped column value → default form value → 0.
     */
    private function resolveAdminCharge($row): float
    {
        if ($this->isMapped('admin_charges')) {
            $raw = $this->cell($row, 'admin_charges');
            if ($this->isBlank($raw)) {
                return 0.0;
            }

            if (is_numeric($raw)) {
                return round((float) $raw, 2);
            }

            if (is_string($raw)) {
                $cleaned = preg_replace('/[^0-9.\-]/', '', $raw);
                if ($cleaned !== '' && is_numeric($cleaned)) {
                    return round((float) $cleaned, 2);
                }
            }

            return 0.0;
        }

        return round((float) ($this->adminChargePerSalik ?: 0), 2);
    }

    private function isBlank($value): bool
    {
        return $value === null || (is_string($value) && trim($value) === '');
    }

    public function collection(Collection $rows)
    {
        return ActivityLogger::withoutLogging(function () use ($rows) {
            return $this->importCollection($rows);
        });
    }

    /**
     * Import rows with activity logging suppressed (bulk create/update noise).
     */
    protected function importCollection(Collection $rows)
    {
        DB::beginTransaction();

        try {
            // Rebuild map from the sheet header so preview/SheetJS column-letter drift
            // (blank leading cols) cannot point Transaction ID at an empty Excel column.
            $headerRowIndex = $this->reconcileColumnMapFromHeader($rows);
            $this->slashDateOrder = $this->detectSheetSlashDateOrder($rows);

            $importedSalikIds = [];
            $rowCount = 0;
            $skippedCount = 0;
            $duplicateCount = 0;
            $missingDataCount = 0;
            $noBikeCount = 0;
            $wrongCompanyCount = 0;
            $noRiderCount = 0;
            $notSalikCount = 0;
            $updatedCount = 0;
            $processedTransactionIds = [];
            $consecutiveEmpty = 0;
            $seenTransactionData = false;

            foreach ($rows as $rowIndex => $row) {
                // Skip preamble + the header row itself (Salik exports often have title rows first).
                if (is_numeric($rowIndex) && (int) $rowIndex <= $headerRowIndex) {
                    continue;
                }

                $rowCount++;
                // Collection keys are 0-based; Excel rows are 1-based
                $excelRowNumber = is_numeric($rowIndex)
                    ? ((int) $rowIndex + 1)
                    : ($rowCount + 1);

                $transactionIdRaw = $this->cell($row, 'transaction_id');
                $transactionIdStr = $this->normalizeTransactionId($transactionIdRaw);

                // Empty Trans ID before any real trip row: keep scanning (preamble / blank lines).
                // After data has started, N consecutive empties mean end of sheet.
                if ($transactionIdStr === '') {
                    if (!$seenTransactionData) {
                        continue;
                    }
                    $consecutiveEmpty++;
                    if ($consecutiveEmpty >= self::END_OF_DATA_THRESHOLD) {
                        break;
                    }
                    continue;
                }

                // Non-numeric Trans ID still has data — do not count as empty / do not stop import
                if (!preg_match('/^\d+$/', $transactionIdStr)) {
                    if (!$seenTransactionData) {
                        // Preamble labels in the Trans ID column (e.g. section titles) — skip quietly
                        continue;
                    }
                    $consecutiveEmpty = 0;
                    $this->storeFailedImport(
                        $row,
                        $excelRowNumber,
                        'Not Salik Transaction',
                        'Transaction ID cell does not contain a pure number',
                        false
                    );
                    $notSalikCount++;
                    continue;
                }

                $seenTransactionData = true;
                $consecutiveEmpty = 0;
                $transactionId = $transactionIdStr;

                // Only parse remaining columns after Trans ID is confirmed numeric
                try {
                    $tripDateRaw = $this->cell($row, 'trip_date');
                    $tripTimeRaw = $this->cell($row, 'trip_time');
                    $tripDate = $this->parseTripDate($tripDateRaw);
                    $tripDateForStorage = $tripDate ? $tripDate->format('d M Y') : null;
                    $tripDateForQueries = $tripDate ? $tripDate->toDateString() : null;
                    $tripTime = $this->parseTripTime($tripTimeRaw);

                    $postDateRaw = $this->isMapped('transaction_post_date')
                        ? $this->cell($row, 'transaction_post_date')
                        : null;
                    $transactionPostDate = !$this->isBlank($postDateRaw)
                        ? $this->parseTransactionPostDate($postDateRaw)
                        : ($tripDate ? $tripDate->format('d M Y') : null);

                    $tollGate = $this->cell($row, 'toll_gate');
                    $direction = $this->cell($row, 'direction');
                    $tagNumber = $this->cell($row, 'tag_number');
                    $plateRaw = $this->cell($row, 'plate');
                    $plateNumber = $this->extractPlateNumber($plateRaw);
                    $amountRaw = $this->cell($row, 'amount');
                    $transactionAmount = round((float) ($amountRaw ?: 0), 2);

                    $billingMonthRaw = $this->isMapped('billing_month')
                        ? $this->cell($row, 'billing_month')
                        : null;

                    $adminCharge = $this->resolveAdminCharge($row);

                    $salikVatPercent = (float) $this->salikVatPercent;
                    $adminVatPercent = (float) $this->adminVatPercent;
                    $salikVatAmount = round($transactionAmount * $salikVatPercent / 100, 2);
                    $adminVatAmount = round($adminCharge * $adminVatPercent / 100, 2);

                    $details = $tripDate ? 'Salik Charges - ' . $tripDate->format('M-Y') : 'Salik Charges';

                    $totalVat = round($salikVatAmount + $adminVatAmount, 2);
                    $totalAmount = round($transactionAmount + $adminCharge + $totalVat, 2);

                    if (empty($tripDateForStorage) || empty($plateNumber) || empty($transactionAmount)) {
                        $this->storeFailedImport(
                            $row,
                            $excelRowNumber,
                            'Missing required fields',
                            "Transaction ID: {$transactionId}, Trip Date: {$tripDateForStorage}, Plate: {$plateNumber}, Amount: {$transactionAmount}"
                        );
                        $missingDataCount++;
                        continue;
                    }

                    if (in_array($transactionId, $processedTransactionIds, true)) {
                        $this->storeFailedImport(
                            $row,
                            $excelRowNumber,
                            'Duplicate transaction ID in Excel file',
                            "Transaction ID {$transactionId} appears multiple times in the same Excel file. Only the first occurrence will be imported."
                        );
                        $duplicateCount++;
                        continue;
                    }

                    $processedTransactionIds[] = $transactionId;

                    $existingSalik = salik::where('transaction_id', $transactionId)->first();
                    if ($existingSalik && $existingSalik->isPaid()) {
                        $this->storeFailedImport(
                            $row,
                            $excelRowNumber,
                            'Salik already exists in database and is paid',
                            "Transaction ID {$transactionId} already exists in the database and is marked as paid"
                        );
                        $duplicateCount++;
                        continue;
                    }

                    $bike = Bikes::where('plate', $plateNumber)->first();
                    if (!$bike) {
                        $this->storeFailedImport(
                            $row,
                            $excelRowNumber,
                            'No bike found with this plate number',
                            "Plate {$plateNumber} does not exist in the bikes table (raw: {$plateRaw})"
                        );
                        $noBikeCount++;
                        continue;
                    }

                    if (!$this->bikeMatchesLeasingFilter($bike)) {
                        $filterLabel = $this->leasingCompanyFilter === 'own'
                            ? 'Own'
                            : ('leasing company #' . $this->leasingCompanyFilter);
                        $this->storeFailedImport(
                            $row,
                            $excelRowNumber,
                            'Bike does not belong to selected company',
                            "Plate {$plateNumber} does not belong to selected company ({$filterLabel})"
                        );
                        $wrongCompanyCount++;
                        continue;
                    }

                    $assignment = $this->findChargePartyForTripDate($bike->id, $tripDateForQueries);
                    if (!$assignment) {
                        $this->storeFailedImport(
                            $row,
                            $excelRowNumber,
                            'No user was assigned for this trip date',
                            "Bike {$plateNumber} has no user assigned on trip date {$tripDateForQueries}"
                        );
                        $noRiderCount++;
                        continue;
                    }

                    $riderId = $assignment['rider_id'];
                    $rentalCompanyId = $assignment['rental_company_id'];

                    if ($riderId) {
                        $riderAccountId = $this->getRiderAccountId($riderId);
                        if (!$riderAccountId) {
                            $rider = Riders::find($riderId);
                            $riderName = $rider ? $rider->name : (string) $riderId;
                            $this->storeFailedImport(
                                $row,
                                $excelRowNumber,
                                'No account found for rider',
                                "Rider {$riderName} has no account_id set on the rider record"
                            );
                            $skippedCount++;
                            continue;
                        }
                    } else {
                        $company = BikeRentCompany::find($rentalCompanyId);
                        if (!$company || empty($company->account_id)) {
                            $companyName = $company ? $company->name : (string) $rentalCompanyId;
                            $this->storeFailedImport(
                                $row,
                                $excelRowNumber,
                                'No account found for rental company',
                                "Rental company {$companyName} has no associated account"
                            );
                            $skippedCount++;
                            continue;
                        }
                    }

                    $billingMonthCarbon = $this->parseBillingMonth(
                        !$this->isBlank($billingMonthRaw) ? $billingMonthRaw : $tripDate
                    );
                    $billingMonthForStore = $billingMonthCarbon ? $billingMonthCarbon->toDateString() : null;

                    $salikData = [
                        'transaction_id' => $transactionId,
                        'trip_date' => $tripDateForStorage,
                        'trip_time' => $tripTime,
                        'transaction_post_date' => $transactionPostDate,
                        'toll_gate' => $tollGate,
                        'direction' => $direction,
                        'tag_number' => $tagNumber,
                        'plate' => $plateNumber,
                        'bike_id' => $bike->id,
                        'leasing_company_id' => $this->resolveLeasingCompanyIdForImport(),
                        'amount' => $transactionAmount,
                        'salik_vat' => $salikVatPercent,
                        'salik_vat_amount' => $salikVatAmount,
                        'rider_id' => $riderId,
                        'rental_company_id' => $rentalCompanyId,
                        'admin_charges' => $adminCharge,
                        'admin_vat' => $adminVatPercent,
                        'admin_vat_amount' => $adminVatAmount,
                        'vat' => $totalVat,
                        'total_amount' => $totalAmount,
                        'details' => $details,
                        'branch_id' => $bike->branch_id,
                        'billing_month' => $billingMonthForStore,
                        'trans_date' => Carbon::today(),
                    ];

                    if ($existingSalik) {
                        $oldRiderId = $existingSalik->rider_id;
                        $oldBillingMonth = $existingSalik->billing_month;
                        $oldRentalCompanyId = $existingSalik->rental_company_id;

                        $salikData['updated_by'] = Auth::user()->id;
                        $existingSalik->update($salikData);
                        $salik = $existingSalik;
                        $updatedCount++;

                        $this->queueAffectedInvoiceGroup($riderId, $billingMonthForStore, $rentalCompanyId);
                        if (
                            (int) ($oldRiderId ?? 0) !== (int) ($riderId ?? 0)
                            || (int) ($oldRentalCompanyId ?? 0) !== (int) ($rentalCompanyId ?? 0)
                            || salik::normalizeBillingMonth($oldBillingMonth) !== salik::normalizeBillingMonth($billingMonthForStore)
                        ) {
                            $this->queueAffectedInvoiceGroup($oldRiderId, $oldBillingMonth, $oldRentalCompanyId);
                        }
                    } else {
                        $salikData['status'] = 'unpaid';
                        $salikData['created_by'] = Auth::user()->id;
                        $salik = salik::create($salikData);
                        $this->queueAffectedInvoiceGroup($riderId, $billingMonthForStore, $rentalCompanyId);
                    }

                    $importedSalikIds[] = $salik->id;
                } catch (\Exception $e) {
                    $this->storeFailedImport($row, $excelRowNumber, 'Processing error', $e->getMessage());
                    $missingDataCount++;
                    continue;
                }
            }

            $salikController = app(\App\Http\Controllers\SalikController::class);
            foreach ($this->affectedInvoiceGroups as $group) {
                $salikController->syncMonthlyInvoiceTransactions(
                    $group['rider_id'],
                    $group['billing_month'],
                    $group['rental_company_id']
                );
            }

            $this->rowCount = $rowCount;
            $this->importedCount = count($importedSalikIds);
            $this->updatedCount = $updatedCount;
            $this->missingDataCount = $missingDataCount;
            $this->duplicateCount = $duplicateCount;
            $this->noBikeCount = $noBikeCount;
            $this->wrongCompanyCount = $wrongCompanyCount;
            $this->noRiderCount = $noRiderCount;
            $this->noAccountCount = $skippedCount;
            $this->notSalikCount = $notSalikCount;
            $this->uniqueTransactionCount = count($processedTransactionIds);

            \Log::info("Import Summary - Total Rows: {$rowCount}, Imported: " . count($importedSalikIds) . ", Skipped - Missing Data: {$missingDataCount}, Duplicates: {$duplicateCount}, No Bike: {$noBikeCount}, No User Assigned: {$noRiderCount}, No Account: {$skippedCount}, Not Salik: {$notSalikCount}");
            \Log::info("Unique Transaction IDs processed in this import: " . count($processedTransactionIds));

            DB::commit();
            \Log::info("Salik import completed successfully. Imported " . count($importedSalikIds) . " records.");
            return $importedSalikIds;
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("Salik import failed with error: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Overwrite columnMap from the real header labels (1-based Excel positions).
     * Client preview can shift letters left when leading columns are blank.
     */
    private function reconcileColumnMapFromHeader(Collection $rows): int
    {
        $headerRowIndex = $this->findHeaderRowIndex($rows);
        $headerRow = $rows->get($headerRowIndex);
        if ($headerRow === null) {
            return $headerRowIndex;
        }

        $values = $headerRow instanceof Collection ? $headerRow->all() : (array) $headerRow;
        if ($values === []) {
            return $headerRowIndex;
        }

        $matchers = [
            'transaction_post_date' => ['/post\s*date/i', '/posting/i'],
            'transaction_id' => ['/^\s*transaction\s*id\s*$/i', '/trans\s*(id|no)/i'],
            'trip_date' => ['/trip\s*date/i'],
            'trip_time' => ['/trip\s*time/i', '/^\s*time\s*$/i'],
            'toll_gate' => ['/toll/i', '/gate/i'],
            'direction' => ['/direction/i'],
            'tag_number' => ['/\btag\b/i'],
            'plate' => ['/plate/i'],
            'amount' => ['/amount\s*\(?\s*aed/i', '/^\s*amount\s*$/i'],
            'billing_month' => ['/billing/i'],
            'admin_charges' => ['/admin\s*charge/i', '/admin\s*fee/i'],
        ];

        $detected = [];
        $used = [];
        foreach ($matchers as $field => $patterns) {
            foreach ($values as $idx => $label) {
                $col = ((int) $idx) + 1;
                if (isset($used[$col]) || !is_string($label) || trim($label) === '') {
                    continue;
                }
                $normalized = strtolower(trim(preg_replace('/\s+/', ' ', $label)));
                if ($field === 'amount' && (str_contains($normalized, 'vat') || str_contains($normalized, 'total'))) {
                    continue;
                }
                foreach ($patterns as $pattern) {
                    if (preg_match($pattern, $label) || preg_match($pattern, $normalized)) {
                        $detected[$field] = $col;
                        $used[$col] = $field;
                        break 2;
                    }
                }
            }
        }

        if (isset($detected['trip_date']) && !isset($detected['trip_time'])) {
            $dateLabel = strtolower((string) ($values[$detected['trip_date'] - 1] ?? ''));
            if (str_contains($dateLabel, 'time')) {
                $detected['trip_time'] = $detected['trip_date'];
            }
        }

        foreach ($detected as $field => $col) {
            $this->columnMap[$field] = $col;
        }

        // Optional fields (post date, billing month, admin charges): only overwrite when
        // a matching header is found. Keep the user's manual mapping otherwise — do not wipe.

        \Log::info('Salik import column map after header reconcile', [
            'header_row' => $headerRowIndex + 1,
            'column_map' => $this->columnMap,
        ]);

        return $headerRowIndex;
    }

    /**
     * Locate the Salik header row (may not be row 1 — portal exports add a report preamble).
     */
    private function findHeaderRowIndex(Collection $rows): int
    {
        foreach ($rows as $index => $row) {
            $values = $row instanceof Collection ? $row->all() : (array) $row;
            foreach ($values as $value) {
                if (!is_string($value)) {
                    continue;
                }
                if (preg_match('/^\s*transaction\s*id\s*$/i', trim($value))) {
                    return is_numeric($index) ? (int) $index : 0;
                }
            }
        }

        return 0;
    }

    /**
     * Normalize Excel Trans ID cells (strings, ints, floats, scientific notation) to digit text.
     */
    private function normalizeTransactionId($raw): string
    {
        if ($raw === null || $raw === '') {
            return '';
        }

        if (is_int($raw)) {
            return (string) $raw;
        }

        if (is_float($raw)) {
            return sprintf('%.0f', $raw);
        }

        $str = trim((string) $raw);
        if ($str === '') {
            return '';
        }

        if (preg_match('/^\d+(\.\d+)?[eE][+-]?\d+$/', $str)) {
            return sprintf('%.0f', (float) $str);
        }

        // Excel sometimes appends .0 to numeric IDs stored as text/number hybrids
        if (preg_match('/^\d+\.0+$/', $str)) {
            return substr($str, 0, strpos($str, '.'));
        }

        return str_replace([' ', ','], '', $str);
    }

    /**
     * Extract plate number as the longest contiguous digit run from a cell.
     */
    private function extractPlateNumber($raw): ?string
    {
        if ($this->isBlank($raw)) {
            return null;
        }

        $value = trim((string) $raw);
        if (preg_match_all('/\d+/', $value, $matches) && !empty($matches[0])) {
            usort($matches[0], fn ($a, $b) => strlen($b) <=> strlen($a));
            return $matches[0][0];
        }

        return null;
    }

    /**
     * Scan mapped date columns on the sheet to detect d/m/Y vs m/d/Y.
     */
    private function detectSheetSlashDateOrder(Collection $rows): string
    {
        $dateKeys = ['trip_date', 'trip_time', 'transaction_post_date', 'billing_month'];
        $samples = [];
        $headerRowIndex = $this->findHeaderRowIndex($rows);

        foreach ($rows as $rowIndex => $row) {
            if (is_numeric($rowIndex) && (int) $rowIndex <= $headerRowIndex) {
                continue;
            }

            foreach ($dateKeys as $key) {
                if (!$this->isMapped($key)) {
                    continue;
                }

                $value = $this->cell($row, $key);
                if (!$this->isBlank($value) && ExcelSlashDateFormat::extractDayMonthParts($value) !== null) {
                    $samples[] = $value;
                }
            }

            if (count($samples) >= 50) {
                break;
            }
        }

        return ExcelSlashDateFormat::detectOrder($samples);
    }

    private function parseTripDate($tripDate)
    {
        $parsed = ExcelDate::parse($tripDate, $this->slashDateOrder);

        return $parsed ? $parsed->startOfDay() : null;
    }

    private function parseBillingMonth($billingMonth)
    {
        return ExcelDate::parseBillingMonth($billingMonth, $this->slashDateOrder);
    }

    /**
     * Normalize trip time from various Excel formats to "h:i:s A".
     * Works on time-only cells and combined datetime cells.
     */
    private function parseTripTime($tripTime)
    {
        return ExcelDate::formatTime($tripTime, 'h:i:s A', $this->slashDateOrder);
    }

    private function parseTransactionPostDate($transactionPostDate)
    {
        return ExcelDate::format($transactionPostDate, 'd M Y', $this->slashDateOrder);
    }

    /**
     * Snapshot leasing company id for this import batch (null = own).
     */
    private function resolveLeasingCompanyIdForImport(): ?int
    {
        if ($this->leasingCompanyFilter === 'own') {
            return null;
        }

        $id = (int) $this->leasingCompanyFilter;
        return $id > 0 ? $id : null;
    }

    /**
     * Snapshot leasing company from bike. Null for owned / empty company bikes.
     */
    private function resolveLeasingCompanyIdFromBike(Bikes $bike): ?int
    {
        if (strcasecmp((string) ($bike->bike_owner ?? ''), 'Owned') === 0) {
            return null;
        }

        $companyId = (int) ($bike->company ?? 0);
        return $companyId > 0 ? $companyId : null;
    }

    private function bikeMatchesLeasingFilter(Bikes $bike): bool
    {
        $resolved = $this->resolveLeasingCompanyIdFromBike($bike);

        if ($this->leasingCompanyFilter === 'own') {
            return $resolved === null;
        }

        return $resolved !== null && (int) $resolved === (int) $this->leasingCompanyFilter;
    }

    /**
     * Resolve charge party for trip date from bike history.
     * Prefer rider when present; otherwise rental company.
     *
     * @return array{rider_id: ?int, rental_company_id: ?int}|null
     */
    private function findChargePartyForTripDate($bikeId, $tripDate): ?array
    {
        $trip = Carbon::parse($tripDate)->startOfDay();

        $history = BikeHistory::where('bike_id', $bikeId)
            ->where(function ($q) {
                $q->whereNotNull('rider_id')
                    ->orWhereNotNull('rental_company_id');
            })
            ->whereDate('note_date', '<=', $trip)
            ->where(function ($q) use ($trip) {
                $q->whereNull('return_date')
                    ->orWhereDate('return_date', '>=', $trip);
            })
            ->orderBy('note_date', 'desc')
            ->first();

        if (!$history) {
            return null;
        }

        if ($history->rider_id) {
            return [
                'rider_id' => (int) $history->rider_id,
                'rental_company_id' => null,
            ];
        }

        if ($history->rental_company_id) {
            return [
                'rider_id' => null,
                'rental_company_id' => (int) $history->rental_company_id,
            ];
        }

        return null;
    }

    private function getRiderAccountId($riderId)
    {
        $rider = Riders::find($riderId);
        return ($rider && $rider->account_id) ? (int) $rider->account_id : null;
    }

    private function queueAffectedInvoiceGroup($riderId, $billingMonth, $rentalCompanyId = null): void
    {
        $normalizedMonth = salik::normalizeBillingMonth($billingMonth) ?: $billingMonth;
        $key = ($riderId ?: 'c' . ($rentalCompanyId ?? '0')) . '|' . $normalizedMonth;

        $this->affectedInvoiceGroups[$key] = [
            'rider_id' => $riderId ? (int) $riderId : null,
            'billing_month' => $normalizedMonth,
            'rental_company_id' => $rentalCompanyId ? (int) $rentalCompanyId : null,
        ];
    }

    /**
     * Store a failed import row.
     * When $parseSalikFields is false (non-transaction / header / junk), only store
     * the raw Trans ID text plus reason/details/raw_data — do not treat other cells as Salik fields.
     */
    private function storeFailedImport($row, $rowNumber, $reason, $details, bool $parseSalikFields = true)
    {
        $logLine = 'Row('.$rowNumber.') - '.$reason;
        if ($details !== null && $details !== '') {
            $logLine .= ': '.$details;
        }
        $this->skippedLog[] = $logLine;

        try {
            $transactionId = $this->cell($row, 'transaction_id');
            $tripDate = null;
            $plateNumber = null;
            $amount = null;

            if ($parseSalikFields) {
                $parsedTripDate = $this->parseTripDate($this->cell($row, 'trip_date'));
                $tripDate = $parsedTripDate ? $parsedTripDate->format('Y-m-d') : null;
                $plateNumber = $this->extractPlateNumber($this->cell($row, 'plate'));
                $amount = $this->sanitizeFailedAmount($this->cell($row, 'amount'));
            }

            FailedSalikImport::create([
                'transaction_id' => $transactionId !== null ? trim((string) $transactionId) : null,
                'trip_date' => $tripDate,
                'plate_number' => $plateNumber,
                'amount' => $amount,
                'reason' => $reason,
                'details' => $details,
                'row_number' => $rowNumber,
                'raw_data' => $row->toArray(),
                'import_batch_id' => $this->importBatchId,
            ]);
        } catch (\Exception $e) {
            // Do not break the import loop if a failed-row log cannot be stored
        }
    }

    /**
     * Amount column for failed_salik_imports must be numeric or null.
     */
    private function sanitizeFailedAmount($value): ?float
    {
        if ($this->isBlank($value)) {
            return null;
        }

        if (is_numeric($value)) {
            return round((float) $value, 2);
        }

        if (is_string($value)) {
            $cleaned = preg_replace('/[^0-9.\-]/', '', $value);
            if ($cleaned !== '' && is_numeric($cleaned)) {
                return round((float) $cleaned, 2);
            }
        }

        return null;
    }
}
