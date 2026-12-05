<?php

namespace App\Imports;

use App\Models\Riders;
use App\Models\liveactivities;
use App\Services\RiderActivities\RiderActivityImportMappingService;
use App\Support\ExcelDate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;

class ImportLiveActivities implements ToCollection, WithCalculatedFormulas
{
  private array $importErrors = [];
  private array $missingRecords = [];
  private int $successCount = 0;
  private int $skippedCount = 0;
  private int $updatedCount = 0;
  private int $addedCount = 0;
  private int $removedCount = 0;
  private ?string $importedDateFrom = null;
  private ?string $importedDateTo = null;
  private int $headerRowsToSkip;
  /** @var array<string, int> */
  private array $columnMappings;
  /** @var array<string, bool> */
  private array $requiredFields;
  /** @var array<string, string> */
  private array $fieldLabels;
  /** @var array<string, array<int, true>> date => [rider_id => true] */
  private array $importedRiderIdsByDate = [];

  public function __construct(
    private readonly int $customerId = RiderActivityImportMappingService::DEFAULT_CUSTOMER_ID,
    ?RiderActivityImportMappingService $mappingService = null
  ) {
    $mappingService ??= app(RiderActivityImportMappingService::class);
    $resolved = $mappingService->resolve($this->customerId, RiderActivityImportMappingService::TYPE_LIVE);
    $this->headerRowsToSkip = $resolved['header_rows_to_skip'];
    $this->columnMappings = $resolved['column_mappings'];
    $this->requiredFields = $resolved['required_fields'] ?? RiderActivityImportMappingService::requiredFields();
    $this->fieldLabels = RiderActivityImportMappingService::fieldLabels();
  }

  public function collection(Collection $rows)
  {
    $rowNumber = 0;
    $validRows = [];

    foreach ($rows as $row) {
      $rowNumber++;

      if ($rowNumber <= $this->headerRowsToSkip) {
        continue;
      }

      if (collect($row)->filter()->isEmpty()) {
        $this->skippedCount++;
        continue;
      }

      $error = $this->validateRow($row, $rowNumber);
      if ($error) {
        if ($error['error_type'] === 'Rider Not Found') {
          $this->missingRecords[] = [
            'row'        => $rowNumber,
            'rider_id'   => $error['rider_id'] ?? 'N/A',
            'date'       => $this->columnValue($row, 'date') ?? 'N/A',
            'error_type' => 'Rider Not Found',
            'message'    => 'Rider ID does not exist in system',
            'raw_data'   => [
              'rider_id' => $this->columnValue($row, 'rider_id'),
              'date' => $this->columnValue($row, 'date'),
              'payout_type' => $this->columnValue($row, 'payout_type'),
              'delivered_orders' => $this->columnValue($row, 'delivered_orders'),
            ],
          ];
          $this->skippedCount++;
          continue;
        }

        $this->importErrors[] = $error;
        $this->skippedCount++;
        continue;
      }

      $validRows[] = ['row' => $row, 'rowNumber' => $rowNumber];
    }

    if (!empty($this->importErrors)) {
      $errorMessages = [];
      foreach ($this->importErrors as $error) {
        $riderId = $error['rider_id'] ?? 'N/A';
        $errorMessages[] = 'Row(' . $error['row'] . ') - ' . $error['error_type'] . ': ' . $error['message'] . ($riderId !== 'N/A' ? ' (Rider ID: ' . $riderId . ')' : '');
      }

      session([
        'activities_import_summary' => [
          'success' => 0,
          'skipped' => $this->skippedCount,
          'errors'  => $this->importErrors,
          'missing_records' => $this->missingRecords,
          'customer_id' => $this->customerId,
          'import_type' => RiderActivityImportMappingService::TYPE_LIVE,
        ]
      ]);
      session()->save();

      throw ValidationException::withMessages(['file' => $errorMessages]);
    }

    if (empty($validRows)) {
      session([
        'activities_import_summary' => [
          'success' => 0,
          'skipped' => $this->skippedCount,
          'errors'  => $this->importErrors,
          'missing_records' => $this->missingRecords,
          'customer_id' => $this->customerId,
          'import_type' => RiderActivityImportMappingService::TYPE_LIVE,
        ]
      ]);
      session()->save();

      throw ValidationException::withMessages(['file' => ['No valid rows found to import. All rows were empty or skipped.']]);
    }

    DB::beginTransaction();
    try {
      foreach ($validRows as $validRowData) {
        try {
          $result = $this->processRow($validRowData['row'], $validRowData['rowNumber']);
          if ($result !== null) {
            $this->successCount++;
          }
        } catch (\Throwable $rowError) {
          Log::error('Live Activity Import - Row Processing Failed', [
            'row' => $validRowData['rowNumber'],
            'rider_id' => $this->columnValue($validRowData['row'], 'rider_id') ?? 'N/A',
            'customer_id' => $this->customerId,
            'error' => $rowError->getMessage(),
          ]);

          $this->importErrors[] = [
            'row'        => $validRowData['rowNumber'],
            'error_type' => 'Processing Error',
            'message'    => 'Failed to save row: ' . $rowError->getMessage(),
            'rider_id'   => $this->columnValue($validRowData['row'], 'rider_id') ?? 'N/A',
          ];
        }
      }

      if (!empty($this->importErrors)) {
        DB::rollBack();

        $errorMessages = [];
        foreach ($this->importErrors as $error) {
          $riderId = $error['rider_id'] ?? 'N/A';
          $errorMessages[] = 'Row(' . $error['row'] . ') - ' . $error['error_type'] . ': ' . $error['message'] . ($riderId !== 'N/A' ? ' (Rider ID: ' . $riderId . ')' : '');
        }

        session([
          'activities_import_summary' => [
            'success' => 0,
            'skipped' => $this->skippedCount,
            'errors'  => $this->importErrors,
            'missing_records' => $this->missingRecords,
            'customer_id' => $this->customerId,
            'import_type' => RiderActivityImportMappingService::TYPE_LIVE,
          ]
        ]);
        session()->save();

        throw ValidationException::withMessages(['file' => $errorMessages]);
      }

      // Full project replace for this upload:
      // 1) within imported dates, drop riders not in the file
      // 2) drop other (previous) dates for this project entirely
      // Does NOT touch rider_shift_changes or roster.
      $this->removedCount = $this->replaceProjectLiveRows();

      DB::commit();

      Log::info('Live Activity Import Successful', [
        'success_count' => $this->successCount,
        'updated_count' => $this->updatedCount,
        'added_count' => $this->addedCount,
        'removed_count' => $this->removedCount,
        'skipped_count' => $this->skippedCount,
        'missing_records_count' => count($this->missingRecords),
        'customer_id' => $this->customerId,
      ]);
    } catch (ValidationException $ve) {
      throw $ve;
    } catch (\Throwable $e) {
      DB::rollBack();

      $this->importErrors[] = [
        'row'        => 'N/A',
        'error_type' => 'System Error',
        'message'    => 'Database transaction failed: ' . $e->getMessage(),
        'rider_id'   => 'N/A',
      ];

      Log::error('Live Activity Import Failed - Transaction Error', [
        'error' => $e->getMessage(),
        'customer_id' => $this->customerId,
        'trace' => $e->getTraceAsString(),
      ]);

      $errorMessages = [];
      foreach ($this->importErrors as $error) {
        $riderId = $error['rider_id'] ?? 'N/A';
        $errorMessages[] = 'Row(' . $error['row'] . ') - ' . $error['error_type'] . ': ' . $error['message'] . ($riderId !== 'N/A' ? ' (Rider ID: ' . $riderId . ')' : '');
      }

      session([
        'activities_import_summary' => [
          'success' => 0,
          'skipped' => $this->skippedCount,
          'errors'  => $this->importErrors,
          'missing_records' => $this->missingRecords,
          'customer_id' => $this->customerId,
          'import_type' => RiderActivityImportMappingService::TYPE_LIVE,
        ]
      ]);
      session()->save();

      throw ValidationException::withMessages(['file' => $errorMessages]);
    }

    session([
      'activities_import_summary' => [
        'success' => $this->successCount,
        'updated' => $this->updatedCount,
        'added' => $this->addedCount,
        'removed' => $this->removedCount,
        'skipped' => $this->skippedCount,
        'errors'  => $this->importErrors,
        'missing_records' => $this->missingRecords,
        'customer_id' => $this->customerId,
        'import_type' => RiderActivityImportMappingService::TYPE_LIVE,
        'date_from' => $this->importedDateFrom,
        'date_to' => $this->importedDateTo,
      ]
    ]);
    session()->save();
  }

  private function validateRow($row, $rowNumber)
  {
    $riderIdValue = $this->columnValue($row, 'rider_id');

    if ($riderIdValue === null || $riderIdValue === '') {
      return [
        'row'        => $rowNumber,
        'error_type' => 'Empty Rider ID',
        'message'    => 'Rider ID is missing',
      ];
    }

    $rider = Riders::where('rider_id', trim((string) $riderIdValue))->first();
    if (!$rider) {
      return [
        'row'        => $rowNumber,
        'error_type' => 'Rider Not Found',
        'message'    => 'Rider ID does not exist in system',
        'rider_id'   => $riderIdValue,
      ];
    }

    $dateValue = $this->columnValue($row, 'date');
    $parsedDate = $this->parseDateValue($dateValue);
    if ($parsedDate === null) {
      return [
        'row'        => $rowNumber,
        'error_type' => 'Invalid Date',
        'message'    => 'Invalid or empty date',
        'rider_id'   => $riderIdValue,
      ];
    }

    foreach ($this->requiredFields as $field => $isRequired) {
      if (! $isRequired || ! $this->isMapped($field)) {
        continue;
      }
      if (in_array($field, ['date', 'rider_id'], true)) {
        continue;
      }

      $value = $this->columnValue($row, $field);
      if ($value === null || $value === '') {
        $label = $this->fieldLabels[$field] ?? $field;

        return [
          'row'        => $rowNumber,
          'error_type' => 'Required Field Missing',
          'message'    => $label . ' is required for this project but the mapped Excel cell is empty',
          'rider_id'   => $riderIdValue,
        ];
      }
    }

    return null;
  }

  private function processRow($row, $rowNumber = null)
  {
    $riderIdValue = trim((string) $this->columnValue($row, 'rider_id'));
    $rider = Riders::where('rider_id', $riderIdValue)->first();

    if (!$rider) {
      $this->missingRecords[] = [
        'row'        => $rowNumber ?? 'N/A',
        'rider_id'   => $riderIdValue ?: 'N/A',
        'date'       => $this->columnValue($row, 'date') ?? 'N/A',
        'error_type' => 'Rider Not Found',
        'message'    => 'Rider ID does not exist in system',
      ];
      $this->skippedCount++;

      return null;
    }

    $date = $this->parseDateValue($this->columnValue($row, 'date'));

    if ($date === null) {
      throw new \Exception('Invalid date format: ' . $this->columnValue($row, 'date'));
    }

    // Only write fields configured for this project's Live Activity mappings.
    $data = [
      'rider_id'   => $rider->id,
      'd_rider_id' => $riderIdValue,
      'date'       => $date,
    ];

    if ($this->isMapped('payout_type')) {
      $data['payout_type'] = $this->columnValue($row, 'payout_type');
    }
    if ($this->isMapped('delivered_orders')) {
      $data['delivered_orders'] = (int) ($this->columnValue($row, 'delivered_orders') ?? 0);
    }
    if ($this->isMapped('ontime_orders_percentage')) {
      $ontimePercentage = $this->columnValue($row, 'ontime_orders_percentage');
      $data['ontime_orders_percentage'] = (float) str_replace('%', '', (string) ($ontimePercentage ?? 0));
    }
    if ($this->isMapped('rejected_orders')) {
      $data['rejected_orders'] = (int) ($this->columnValue($row, 'rejected_orders') ?? 0);
    }
    if ($this->isMapped('login_hr')) {
      $data['login_hr'] = (float) ($this->columnValue($row, 'login_hr') ?? 0);
    }
    if ($this->isMapped('delivery_rating')) {
      $data['delivery_rating'] = $this->columnValue($row, 'delivery_rating') ?? '-';
    }
    if ($this->isMapped('first_login_time')) {
      $data['first_login_at'] = $this->parseTimeValue($this->columnValue($row, 'first_login_time'));
    }
    if ($this->isMapped('logout_time')) {
      $data['logout_at'] = $this->parseTimeValue($this->columnValue($row, 'logout_time'));
    }

    $existing = liveactivities::query()
      ->where('rider_id', $rider->id)
      ->whereDate('date', $date)
      ->first();

    // Only imported metrics are in $data — manual Keeta columns are never overwritten.
    $result = liveactivities::updateOrCreate(
      [
        'rider_id' => $rider->id,
        'date' => $date,
      ],
      $data
    );

    if (!$result || !$result->id) {
      throw new \Exception('Failed to save live activity for Rider ID: ' . $riderIdValue . ', Date: ' . $date);
    }

    if ($existing) {
      $this->updatedCount++;
    } else {
      $this->addedCount++;
    }

    $this->importedRiderIdsByDate[$date][(int) $rider->id] = true;

    if ($this->importedDateFrom === null || $date < $this->importedDateFrom) {
      $this->importedDateFrom = $date;
    }
    if ($this->importedDateTo === null || $date > $this->importedDateTo) {
      $this->importedDateTo = $date;
    }

    return $result;
  }

  /**
   * Replace this project's live data with the uploaded file:
   * - For each date in the file: delete project riders missing from that date
   * - Delete all other dates for this project's riders (previous uploads)
   * Never touches rider_shift_changes or roster.
   */
  private function replaceProjectLiveRows(): int
  {
    if ($this->importedRiderIdsByDate === []) {
      return 0;
    }

    $projectRiderIds = Riders::query()
      ->where('customer_id', $this->customerId)
      ->pluck('id')
      ->map(fn ($id) => (int) $id)
      ->all();

    if ($projectRiderIds === []) {
      return 0;
    }

    $importedDates = array_keys($this->importedRiderIdsByDate);
    $removed = 0;

    foreach ($this->importedRiderIdsByDate as $date => $keepMap) {
      $keepIds = array_map('intval', array_keys($keepMap));
      $query = liveactivities::query()
        ->whereDate('date', $date)
        ->whereIn('rider_id', $projectRiderIds);

      if ($keepIds !== []) {
        $query->whereNotIn('rider_id', $keepIds);
      }

      $removed += (int) $query->delete();
    }

    // Remove previous (and any other) dates for this project that are not in the new file.
    $removed += (int) liveactivities::query()
      ->whereIn('rider_id', $projectRiderIds)
      ->whereNotIn('date', $importedDates)
      ->delete();

    return $removed;
  }

  /**
   * Normalize Excel/time cell to H:i:s for TIME column, or null.
   */
  private function parseTimeValue(mixed $value): ?string
  {
    if ($value === null || $value === '' || $value === 0 || $value === '0') {
      return null;
    }

    if (is_numeric($value)) {
      // Excel serial fraction of a day
      $seconds = (int) round(((float) $value - floor((float) $value)) * 86400);
      $seconds = max(0, min(86399, $seconds));

      return sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
    }

    $raw = trim((string) $value);
    if ($raw === '' || $this->isDashPlaceholder($raw)) {
      return null;
    }

    if (preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?\s*(AM|PM)?$/i', $raw, $m)) {
      $h = (int) $m[1];
      $min = (int) $m[2];
      $sec = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : 0;
      $ap = isset($m[4]) ? strtoupper($m[4]) : null;
      if ($ap === 'PM' && $h < 12) {
        $h += 12;
      }
      if ($ap === 'AM' && $h === 12) {
        $h = 0;
      }
      if ($h > 23 || $min > 59) {
        return null;
      }

      return sprintf('%02d:%02d:%02d', $h, $min, $sec);
    }

    try {
      return \Carbon\Carbon::parse($raw, \App\Support\AppTimezone::forCompany(
          (int) (\App\Support\CompanyContext::id() ?? 0) ?: null
      ))->format('H:i:s');
    } catch (\Throwable $e) {
      return null;
    }
  }

  private function isMapped(string $field): bool
  {
    return array_key_exists($field, $this->columnMappings);
  }

  /**
   * Normalize Excel date cells (serial numbers, DateTime, strings) to Y-m-d.
   */
  private function parseDateValue($value): ?string
  {
    return ExcelDate::format($value, 'Y-m-d');
  }

  private function columnValue($row, string $field)
  {
    if (! $this->isMapped($field)) {
      return null;
    }

    $index = (int) $this->columnMappings[$field];
    $value = data_get($row, $index);

    if ($value === null || $value === '') {
      return null;
    }

    $value = is_string($value) ? trim($value) : $value;

    // Dash placeholders in metric/text cells mean zero (except identity/time fields).
    if (! in_array($field, ['date', 'rider_id', 'first_login_time', 'logout_time'], true) && $this->isDashPlaceholder($value)) {
      return 0;
    }

    return $value;
  }

  private function isDashPlaceholder(mixed $value): bool
  {
    if (! is_scalar($value)) {
      return false;
    }

    $normalized = trim((string) $value);

    return in_array($normalized, ['-', '–', '—', '−', '--', '---'], true);
  }
}
