<?php

namespace App\Imports;

use App\Models\Customers;
use App\Models\Riders;
use App\Models\RiderActivities;
use App\Support\RiderActivityProject;
use App\Services\Attendance\RiderAttendanceActivitySync;
use App\Services\Rider\RiderHistoricalIdResolver;
use App\Services\RiderActivities\ActivityClockTime;
use App\Services\RiderActivities\LiveActivityToRiderActivitySync;
use App\Services\RiderActivities\RiderActivityImportMappingService;
use App\Support\ExcelDate;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithCalculatedFormulas;

class ImportRiderActivities implements ToCollection, WithCalculatedFormulas
{
  private array $importErrors = [];
  private array $missingRecords = [];
  private int $successCount = 0;
  private int $skippedCount = 0;
  private ?string $importedDateFrom = null;
  private ?string $importedDateTo = null;
  private int $headerRowsToSkip;
  /** @var array<string, int> */
  private array $columnMappings;
  /** @var array<string, bool> */
  private array $requiredFields;
  /** @var array<string, string> */
  private array $fieldLabels;
  private RiderHistoricalIdResolver $riderIdResolver;

  public function __construct(
    private readonly int $customerId = RiderActivityImportMappingService::DEFAULT_CUSTOMER_ID,
    ?RiderActivityImportMappingService $mappingService = null,
    private readonly string $importType = RiderActivityImportMappingService::TYPE_RIDER,
    ?RiderHistoricalIdResolver $riderIdResolver = null
  ) {
    $mappingService ??= app(RiderActivityImportMappingService::class);
    $resolved = $mappingService->resolve($this->customerId, $this->importType);
    $this->headerRowsToSkip = $resolved['header_rows_to_skip'];
    $this->columnMappings = $resolved['column_mappings'];
    $this->requiredFields = $resolved['required_fields'] ?? RiderActivityImportMappingService::requiredFields();
    $this->fieldLabels = RiderActivityImportMappingService::fieldLabels();
    $this->riderIdResolver = $riderIdResolver ?? new RiderHistoricalIdResolver();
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
        // Missing riders are skipped so admins can still import the rest of the sheet.
        if (($error['error_type'] ?? '') === 'Rider Not Found') {
          $this->missingRecords[] = [
            'row'        => $rowNumber,
            'rider_id'   => $error['rider_id'] ?? 'N/A',
            'date'       => $this->columnValue($row, 'date') ?? 'N/A',
            'error_type' => 'Rider Not Found',
            'message'    => $error['message'] ?? 'Rider ID does not exist in system',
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

    // Hard validation errors (bad dates, empty IDs, required fields) still fail the import.
    // Rider-not-found rows are never hard errors — they stay in missing_records only.
    if (!empty($this->importErrors)) {
      $errorMessages = $this->buildImportErrorMessages();

      session([
        'activities_import_summary' => [
          'success' => 0,
          'skipped' => $this->skippedCount,
          'errors'  => $this->importErrors,
          'missing_records' => $this->missingRecords,
          'unmatched_rider_ids' => $this->uniqueUnmatchedRiderIds(),
          'customer_id' => $this->customerId,
          'import_type' => RiderActivityImportMappingService::TYPE_RIDER,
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
          'unmatched_rider_ids' => $this->uniqueUnmatchedRiderIds(),
          'customer_id' => $this->customerId,
          'import_type' => RiderActivityImportMappingService::TYPE_RIDER,
        ]
      ]);
      session()->save();

      // Only missing riders in the file — treat as soft failure with details, not a crash dump of IDs.
      if (! empty($this->missingRecords)) {
        throw ValidationException::withMessages([
          'file' => [
            'No matching riders found to import. '
            . count($this->uniqueUnmatchedRiderIds())
            . ' rider ID(s) from the sheet are not in the system. See Last Import Errors for details.',
          ],
        ]);
      }

      throw ValidationException::withMessages(['file' => ['No valid rows found to import. All rows were empty or skipped.']]);
    }

    DB::beginTransaction();
    try {
      foreach ($validRows as $validRowData) {
        try {
          $this->processRow($validRowData['row']);
          $this->successCount++;
        } catch (\Throwable $rowError) {
          Log::error('Rider Activity Import - Row Processing Failed', [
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
          $this->skippedCount++;
        }
      }

      // Keep successful rows; only abort/rollback when every valid row failed to save.
      if (!empty($this->importErrors) && $this->successCount === 0) {
        DB::rollBack();

        session([
          'activities_import_summary' => [
            'success' => 0,
            'skipped' => $this->skippedCount,
            'errors'  => $this->importErrors,
            'missing_records' => $this->missingRecords,
            'unmatched_rider_ids' => $this->uniqueUnmatchedRiderIds(),
            'customer_id' => $this->customerId,
            'import_type' => RiderActivityImportMappingService::TYPE_RIDER,
          ]
        ]);
        session()->save();

        throw ValidationException::withMessages(['file' => $this->buildImportErrorMessages()]);
      }

      DB::commit();

      Log::info('Rider Activity Import Successful', [
        'success_count' => $this->successCount,
        'skipped_count' => $this->skippedCount,
        'missing_records_count' => count($this->missingRecords),
        'processing_errors' => count($this->importErrors),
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

      Log::error('Rider Activity Import Failed - Transaction Error', [
        'error' => $e->getMessage(),
        'customer_id' => $this->customerId,
        'trace' => $e->getTraceAsString(),
      ]);

      session([
        'activities_import_summary' => [
          'success' => 0,
          'skipped' => $this->skippedCount,
          'errors'  => $this->importErrors,
          'missing_records' => $this->missingRecords,
          'unmatched_rider_ids' => $this->uniqueUnmatchedRiderIds(),
          'customer_id' => $this->customerId,
          'import_type' => RiderActivityImportMappingService::TYPE_RIDER,
        ]
      ]);
      session()->save();

      throw ValidationException::withMessages(['file' => $this->buildImportErrorMessages()]);
    }

    // Soft row errors (if any) stay in the summary for Last Import Errors, but do not fail the import.
    session([
      'activities_import_summary' => [
        'success' => $this->successCount,
        'skipped' => $this->skippedCount,
        'errors'  => [],
        'row_warnings' => $this->importErrors,
        'missing_records' => $this->missingRecords,
        'unmatched_rider_ids' => $this->uniqueUnmatchedRiderIds(),
        'customer_id' => $this->customerId,
        'import_type' => RiderActivityImportMappingService::TYPE_RIDER,
        'date_from' => $this->importedDateFrom,
        'date_to' => $this->importedDateTo,
      ]
    ]);
    session()->save();
  }

  private function uniqueUnmatchedRiderIds(): array
  {
    $ids = [];
    foreach ($this->missingRecords as $error) {
      if (($error['error_type'] ?? '') !== 'Rider Not Found') {
        continue;
      }
      $riderId = trim((string) ($error['rider_id'] ?? ''));
      if ($riderId === '' || $riderId === 'N/A') {
        continue;
      }
      $ids[$riderId] = $riderId;
    }

    return array_values($ids);
  }

  private function buildImportErrorMessages(): array
  {
    $errorMessages = [];

    foreach ($this->importErrors as $error) {
      $riderId = $error['rider_id'] ?? 'N/A';
      $errorMessages[] = 'Row(' . $error['row'] . ') - ' . ($error['error_type'] ?? 'Error') . ': '
        . ($error['message'] ?? '')
        . ($riderId !== 'N/A' ? ' (Rider ID: ' . $riderId . ')' : '');
    }

    return $errorMessages !== [] ? $errorMessages : ['Import failed.'];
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

    $rider = $this->resolveRider(trim((string) $riderIdValue), $parsedDate);
    if (!$rider) {
      return [
        'row'        => $rowNumber,
        'error_type' => 'Rider Not Found',
        'message'    => "The rider_id '{$riderIdValue}' does not exist or has no historical match for {$parsedDate}.",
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

  private function processRow($row)
  {
    $riderIdValue = trim((string) $this->columnValue($row, 'rider_id'));
    $date = $this->parseDateValue($this->columnValue($row, 'date'));

    if ($date === null) {
      throw new \Exception('Invalid date format: ' . $this->columnValue($row, 'date'));
    }

    $rider = $this->resolveRider($riderIdValue, $date);

    if (!$rider) {
      throw new \Exception('Rider not found for ID: ' . $riderIdValue);
    }

    // Only write fields configured for this project — never overwrite with defaults for unmapped columns.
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

    $loginHours = null;
    if ($this->isMapped('login_hr')) {
      $loginHours = RiderActivityImportMappingService::parseDurationHours($this->columnValue($row, 'login_hr'));
      $data['login_hr'] = $loginHours;
    }

    if ($this->isMapped('login_at')) {
      $loginHms = ActivityClockTime::parseToHms($this->columnValue($row, 'login_at'));
      if ($loginHms !== null) {
        $data['login_at'] = ActivityClockTime::combineDateAndTime($date, $loginHms);
      }
    }
    if ($this->isMapped('logout_at')) {
      $logoutHms = ActivityClockTime::parseToHms($this->columnValue($row, 'logout_at'));
      if ($logoutHms !== null) {
        $data['logout_at'] = $logoutHms;
      }
    }

    // Prefer project duty rules (Orders / Hours / Both|Either) over sheet Valid Day.
    if ($this->isMapped('login_hr') || $this->isMapped('delivered_orders')) {
      $importProject = RiderActivityProject::customerById($this->customerId);
      if (! $importProject) {
        $rider->loadMissing('customer');
        $importProject = $rider->customer;
      }
      $data['delivery_rating'] = Customers::deliveryRatingValue(
        $importProject,
        (float) ($loginHours ?? ($data['login_hr'] ?? 0)),
        (float) ($data['delivered_orders'] ?? 0)
      );
    } elseif ($this->isMapped('delivery_rating')) {
      $validDay = $this->columnValue($row, 'delivery_rating');
      if ($validDay === null || $validDay === '' || $validDay === 0 || $validDay === '0') {
        $data['delivery_rating'] = '-';
      } else {
        $normalized = strtolower(trim((string) $validDay));
        if (in_array($normalized, ['yes', 'y', '1', 'true'], true)) {
          $data['delivery_rating'] = 'Yes';
        } elseif (in_array($normalized, ['no', 'n', 'false'], true)) {
          $data['delivery_rating'] = 'No';
        } else {
          $data['delivery_rating'] = (string) $validDay;
        }
      }
    }

    $projectId = $this->customerId > 0 ? $this->customerId : null;
    $data['customer_id'] = $projectId;
    $result = RiderActivities::updateOrCreate(
      [
        'rider_id' => $rider->id,
        'date'     => $date,
        'customer_id' => $projectId,
      ],
      $data
    );

    if (!$result || !$result->id) {
      throw new \Exception('Failed to save rider activity for Rider ID: ' . $riderIdValue . ', Date: ' . $date);
    }

    LiveActivityToRiderActivitySync::fillMissingTimesFromLive($result->fresh());

    if ($this->importedDateFrom === null || $date < $this->importedDateFrom) {
      $this->importedDateFrom = $date;
    }
    if ($this->importedDateTo === null || $date > $this->importedDateTo) {
      $this->importedDateTo = $date;
    }

    $attendancePayload = [];
    if ($this->isMapped('delivered_orders')) {
      $attendancePayload['total_orders'] = (int) ($this->columnValue($row, 'delivered_orders') ?? 0);
    }
    if ($loginHours !== null) {
      $attendancePayload['working_hours'] = $loginHours;
    }
    if ($this->isMapped('cancelled_orders')) {
      $attendancePayload['cancelled_orders'] = (int) ($this->columnValue($row, 'cancelled_orders') ?? 0);
    }
    if ($this->isMapped('rejected_orders')) {
      $attendancePayload['rejected_orders'] = (int) ($this->columnValue($row, 'rejected_orders') ?? 0);
    }

    // Sync attendance only when activity metrics are present.
    // 0 hours + 0 orders = activity "off/absent" — must not mark attendance present/absent.
    if ($attendancePayload !== []) {
      $hours = (float) ($attendancePayload['working_hours'] ?? 0);
      $orders = (int) ($attendancePayload['total_orders'] ?? 0);
      $onShift = $this->isMapped('on_shift')
        ? $this->parseYesNo($this->columnValue($row, 'on_shift'))
        : null;
      $status = null;
      if ($hours > 0 || $orders > 0 || $onShift === true) {
        $status = 'present';
      } elseif ($onShift === false && $hours <= 0 && $orders <= 0) {
        $status = null;
      }
      RiderAttendanceActivitySync::syncAttendanceFromActivity($rider, $date, $attendancePayload, $status);
    }

    return $result;
  }

  private function resolveRider(string $businessId, string $activityDate): ?Riders
  {
    return $this->riderIdResolver->resolve($businessId, $activityDate);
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

    // Dash placeholders in metric cells mean zero (except identity / Yes-No / clock fields).
    if (
      ! in_array($field, ['date', 'rider_id', 'delivery_rating', 'on_shift', 'payout_type', 'login_at', 'logout_at'], true)
      && $this->isDashPlaceholder($value)
    ) {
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

  private function parseYesNo(mixed $value): ?bool
  {
    if ($value === null || $value === '' || $value === 0 || $value === '0') {
      return null;
    }

    $normalized = strtolower(trim((string) $value));
    if (in_array($normalized, ['yes', 'y', '1', 'true'], true)) {
      return true;
    }
    if (in_array($normalized, ['no', 'n', 'false'], true)) {
      return false;
    }

    return null;
  }
}
