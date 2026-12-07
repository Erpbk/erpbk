<?php

namespace App\Imports;

use App\Models\Riders;
use App\Models\liveactivities;
use App\Services\RiderActivities\LiveManualUpdateService;
use App\Services\RiderActivities\RiderActivityImportMappingService;
use App\Support\AppTimezone;
use App\Support\ExcelDate;
use Carbon\Carbon;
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
  /** @var array<int, list<array{start:string,end:string,zone:?string,hours?:float}>> */
  private array $rosterShiftsByRider = [];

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

    $this->warmRosterShiftsCache($validRows);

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
      // Sheet values win over any previous manual order override.
      $data['orders_manual'] = null;
    }
    if ($this->isMapped('ontime_orders_percentage')) {
      $ontimePercentage = $this->columnValue($row, 'ontime_orders_percentage');
      $data['ontime_orders_percentage'] = (float) str_replace('%', '', (string) ($ontimePercentage ?? 0));
    }
    if ($this->isMapped('rejected_orders')) {
      $data['rejected_orders'] = (int) ($this->columnValue($row, 'rejected_orders') ?? 0);
    }
    if ($this->isMapped('login_hr')) {
      $hours = RiderActivityImportMappingService::parseDurationHours($this->columnValue($row, 'login_hr'));
      $data['login_hr'] = $hours;
      $data['online_minutes'] = (int) round($hours * 60);
      $data['online_saved_at'] = null;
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

    $onlineFlag = $this->isMapped('online_status')
      ? $this->parseYesNo($this->columnValue($row, 'online_status'))
      : null;
    if ($onlineFlag !== null) {
      $data['live_status'] = $onlineFlag ? 'online' : 'offline';
    }

    $currentlyOnShift = $this->isMapped('currently_on_shift')
      ? $this->parseYesNo($this->columnValue($row, 'currently_on_shift'))
      : null;
    $onShift = $this->isMapped('on_shift')
      ? $this->parseYesNo($this->columnValue($row, 'on_shift'))
      : null;

    if ($currentlyOnShift !== null || $onShift !== null) {
      $attendance = $this->buildShiftAttendance(
        (int) $rider->id,
        $date,
        $currentlyOnShift,
        $onShift
      );
      if ($attendance !== null) {
        $data['shift_attendance'] = $attendance;
      }
    }

    $existing = liveactivities::query()
      ->where('rider_id', $rider->id)
      ->whereDate('date', $date)
      ->first();

    // Imported sheet metrics overwrite mapped columns; other manual fields stay unless mapped above.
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

  /**
   * Parse Keeta duration cells like "5 hr, 18 min", "0 sec", or numeric hours.
   */
  private function parseHoursValue(mixed $value): float
  {
    if ($value === null || $value === '') {
      return 0.0;
    }

    if (is_numeric($value)) {
      return round((float) $value, 2);
    }

    $raw = strtolower(trim((string) $value));
    if ($raw === '' || $this->isDashPlaceholder($raw)) {
      return 0.0;
    }

    $hours = 0.0;
    if (preg_match('/(\d+)\s*hr/', $raw, $m)) {
      $hours += (int) $m[1];
    }
    if (preg_match('/(\d+)\s*min/', $raw, $m)) {
      $hours += ((int) $m[1]) / 60;
    }
    if (preg_match('/(\d+)\s*sec/', $raw, $m) && ! preg_match('/\bhr\b|\bmin\b/', $raw)) {
      $hours += ((int) $m[1]) / 3600;
    }

    if ($hours > 0) {
      return round($hours, 2);
    }

    return is_numeric($raw) ? round((float) $raw, 2) : 0.0;
  }

  private function parseYesNo(mixed $value): ?bool
  {
    if ($value === null || $value === '') {
      return null;
    }

    $normalized = strtolower(trim((string) $value));
    if (in_array($normalized, ['yes', 'y', '1', 'true', 'online'], true)) {
      return true;
    }
    if (in_array($normalized, ['no', 'n', '0', 'false', 'offline'], true)) {
      return false;
    }

    return null;
  }

  /**
   * @param  list<array{row:mixed,rowNumber:int}>  $validRows
   */
  private function warmRosterShiftsCache(array $validRows): void
  {
    if (! $this->isMapped('currently_on_shift') && ! $this->isMapped('on_shift')) {
      return;
    }

    $riderIds = [];
    $projectMap = [];
    $date = null;

    foreach ($validRows as $validRowData) {
      $riderIdValue = trim((string) ($this->columnValue($validRowData['row'], 'rider_id') ?? ''));
      if ($riderIdValue === '') {
        continue;
      }
      $rider = Riders::where('rider_id', $riderIdValue)->first();
      if (! $rider) {
        continue;
      }
      $rid = (int) $rider->id;
      $riderIds[$rid] = $rid;
      $projectMap[$rid] = (int) ($rider->customer_id ?? $this->customerId);
      $date ??= $this->parseDateValue($this->columnValue($validRowData['row'], 'date'));
    }

    if ($riderIds === [] || $date === null) {
      return;
    }

    $manual = app(LiveManualUpdateService::class);
    $this->rosterShiftsByRider = $manual->rosterShiftsForRiders(
      array_values($riderIds),
      $projectMap,
      Carbon::parse($date, AppTimezone::forProject($this->customerId))->startOfDay()
    );
  }

  /**
   * @return list<string>|null
   */
  private function buildShiftAttendance(
    int $riderId,
    string $date,
    ?bool $currentlyOnShift,
    ?bool $onShift
  ): ?array {
    $shifts = $this->rosterShiftsByRider[$riderId] ?? [];
    if ($shifts === []) {
      return null;
    }

    $tz = AppTimezone::forProject($this->customerId);
    $now = AppTimezone::now($tz);
    $rowDate = Carbon::parse($date, $tz)->toDateString();
    $nowMin = $now->toDateString() === $rowDate
      ? (((int) $now->format('G')) * 60 + (int) $now->format('i'))
      : (24 * 60);

    $attendance = [];
    foreach ($shifts as $i => $shift) {
      $start = $this->hmToMinutes((string) ($shift['start'] ?? ''));
      $end = $this->hmToMinutes((string) ($shift['end'] ?? ''));
      $isRunning = false;
      if ($start !== null && $end !== null) {
        $endMin = $end;
        $cursor = $nowMin;
        if ($end <= $start) {
          $endMin = $end + 24 * 60;
          if ($cursor < $start) {
            $cursor += 24 * 60;
          }
        }
        $isRunning = $cursor >= $start && $cursor < $endMin;
      }

      if ($onShift === false) {
        $attendance[$i] = 'no';
        continue;
      }

      if ($isRunning && $currentlyOnShift !== null) {
        $attendance[$i] = $currentlyOnShift ? 'yes' : 'no';
        continue;
      }

      $attendance[$i] = 'auto';
    }

    return array_values($attendance);
  }

  private function hmToMinutes(string $hm): ?int
  {
    if (! preg_match('/^(\d{1,2}):(\d{2})$/', trim($hm), $m)) {
      return null;
    }
    $h = (int) $m[1];
    $min = (int) $m[2];
    if ($h > 23 || $min > 59) {
      return null;
    }

    return $h * 60 + $min;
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
