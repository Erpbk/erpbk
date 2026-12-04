<?php

namespace App\Services\Attendance;

use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class RosterImportParser
{
    public function __construct(
        private readonly RosterImportMappingService $mappingService = new RosterImportMappingService
    ) {
    }

    /**
     * Parse an uploaded file using project settings.
     *
     * @param  array<string, mixed>  $projectSettings  from RosterImportMappingService::resolve()
     * @param  array<int, array{id:int,rider_id:?string,transporter_id:?string,name:?string,project_id:int,project_name:?string}>  $ridersByKey
     * @param  list<int>  $selectedProjectIds
     * @return array{
     *   rows: list<array<string,mixed>>,
     *   errors: list<array<string,mixed>>,
     *   meta: array<string,mixed>
     * }
     */
    public function parse(
        UploadedFile|string $file,
        array $projectSettings,
        array $ridersByKey = [],
        array $selectedProjectIds = [],
        ?int $limitRows = null
    ): array {
        $sheetRows = $this->readSheetRows($file);
        $headerSkip = max(0, (int) ($projectSettings['header_rows_skip'] ?? 0));
        $columnMap = (array) ($projectSettings['column_map'] ?? []);
        $format = (string) ($projectSettings['format'] ?? RosterImportMappingService::FORMAT_FLEETVALUE);

        // Prefer matching Excel headings (trimmed, case-insensitive). Fall back to mapped column letters.
        // Do not abort the whole file on a heading typo — resolve what we can and keep parsing.
        $resolved = $this->resolveColumns($sheetRows, $headerSkip, $columnMap, $format);
        $headerSkip = $resolved['header_skip'];
        $headerRow = $resolved['header_row'];
        $fieldIndex = $resolved['field_index'];
        $errors = $resolved['errors'];

        $required = ['date'];
        if ($format === RosterImportMappingService::FORMAT_KEETA) {
            $required[] = 'scheduling_status_summary';
            $required[] = 'rider_id';
        } else {
            $required[] = 'rider_id';
        }
        // transporter_id can substitute for rider_id on FleetValue templates
        if (! isset($fieldIndex['rider_id']) && isset($fieldIndex['transporter_id'])) {
            $required = array_values(array_filter($required, static fn ($f) => $f !== 'rider_id'));
        }

        $missingRequired = [];
        foreach ($required as $field) {
            if (! isset($fieldIndex[$field])) {
                $missingRequired[] = $field;
            }
        }
        if ($missingRequired !== []) {
            foreach ($missingRequired as $field) {
                $errors[] = $this->err(
                    $headerSkip + 1,
                    null,
                    null,
                    'MISSING_COLUMN',
                    'Required column not found for field "'.$field.'". Check Roster Import Settings mapping / Excel headings.'
                );
            }

            return [
                'rows' => [],
                'errors' => $errors,
                'meta' => [
                    'rows_in_file' => max(0, count($sheetRows) - $headerSkip - 1),
                    'columns' => count($headerRow),
                    'header' => array_map(static fn ($v) => is_scalar($v) || $v === null ? $v : (string) $v, $headerRow),
                    'format' => $format,
                    'field_index' => $fieldIndex,
                    'confirmed_slots' => 0,
                    'shifts_to_import' => 0,
                    'riders_in_file' => 0,
                ],
            ];
        }

        $dataStart = $headerSkip + 1;
        $parsed = [];
        $confirmedSlots = 0;
        $noShiftSlots = 0;
        $riderIdsSeen = [];

        $dataCount = 0;
        for ($i = $dataStart; $i < count($sheetRows); $i++) {
            $raw = $sheetRows[$i];
            if ($this->rowIsEmpty($raw)) {
                continue;
            }

            $dataCount++;
            if ($limitRows !== null && $dataCount > $limitRows) {
                break;
            }

            $excelRowNumber = $i + 1;
            $riderRaw = $this->cellAsText($raw, $fieldIndex['rider_id'] ?? null);
            if ($riderRaw === '' && isset($fieldIndex['transporter_id'])) {
                $riderRaw = $this->cellAsText($raw, $fieldIndex['transporter_id']);
            }

            $dateRaw = $this->cellAsText($raw, $fieldIndex['date'] ?? null);
            $date = $this->parseDate($dateRaw, (string) ($projectSettings['date_format'] ?? 'YYYY-MM-DD'), $raw[$fieldIndex['date'] ?? -1] ?? null);

            if ($date === null) {
                $errors[] = $this->err($excelRowNumber, $riderRaw, $dateRaw, 'BAD_DATE', 'Could not parse date.');
                continue;
            }

            $matchKey = (string) ($projectSettings['match_key'] ?? 'rider_id');
            $lookupKey = $this->buildLookupKey($matchKey, $raw, $fieldIndex, $riderRaw);
            $riderMatch = $ridersByKey[$lookupKey] ?? null;

            $shifts = [];
            $rowError = null;

            if ($format === RosterImportMappingService::FORMAT_KEETA) {
                $summary = $this->cellAsText($raw, $fieldIndex['scheduling_status_summary'] ?? null);
                $slotResult = $this->parseKeetaSlots(
                    $summary,
                    (array) ($projectSettings['slot_rules'] ?? RosterImportMappingService::defaultSlotRules()),
                    (array) ($projectSettings['accepted_statuses'] ?? ['Confirmed']),
                    (bool) ($projectSettings['merge_adjacent'] ?? true),
                    (bool) ($projectSettings['merge_same_zone_only'] ?? true),
                    (int) ($projectSettings['max_shifts_per_day'] ?? 4)
                );
                $shifts = $slotResult['shifts'];
                $confirmedSlots += $slotResult['confirmed_slots'];
                $noShiftSlots += $slotResult['no_shift_slots'];
                if ($slotResult['error']) {
                    $rowError = $slotResult['error'];
                }
            } else {
                $shiftResult = $this->parseFleetValueRow($raw, $fieldIndex, (int) ($projectSettings['max_shifts_per_day'] ?? 4));
                $shifts = $shiftResult['shifts'];
                if ($shiftResult['error']) {
                    $rowError = $shiftResult['error'];
                }
            }

            if ($rowError) {
                $errors[] = $this->err($excelRowNumber, $riderRaw, $dateRaw, $rowError['type'], $rowError['message']);
                continue;
            }

            $totalHours = array_sum(array_column($shifts, 'hours'));
            $minHours = (float) ($projectSettings['min_hours_per_day'] ?? 11);
            $underMin = $totalHours > 0 && $totalHours < $minHours;

            $result = 'import';
            $projectId = null;
            $projectName = null;
            $riderDbId = null;
            $riderName = $this->cellAsText($raw, $fieldIndex['rider_name'] ?? null);

            if ($riderMatch) {
                $riderDbId = (int) $riderMatch['id'];
                $projectId = (int) $riderMatch['project_id'];
                $projectName = $riderMatch['project_name'] ?? null;
                $riderName = $riderMatch['name'] ?? $riderName;
                $riderIdsSeen[$lookupKey] = true;

                if ($selectedProjectIds !== [] && ! in_array($projectId, $selectedProjectIds, true)) {
                    $result = 'skip_other_project';
                    $errors[] = $this->err($excelRowNumber, $riderRaw, $dateRaw, 'RIDER_IN_OTHER_PROJECT', 'Rider belongs to a project that is not selected.');
                } elseif ($underMin) {
                    $result = 'import_under_min';
                }
            } else {
                $result = 'skip_not_found';
                $errors[] = $this->err($excelRowNumber, $riderRaw, $dateRaw, 'RIDER_NOT_FOUND', 'Rider not found.');
            }

            $zone = $shifts[0]['zone'] ?? $this->cellAsText($raw, $fieldIndex['zone'] ?? null);
            $vehicle = $this->cellAsText($raw, $fieldIndex['vehicle_type'] ?? null);

            $parsed[] = [
                'row_number' => $excelRowNumber,
                'rider_id_raw' => $riderRaw,
                'rider_db_id' => $riderDbId,
                'rider_name' => $riderName,
                'project_id' => $projectId,
                'project_name' => $projectName,
                'date' => $date,
                'date_raw' => $dateRaw,
                'shifts' => $shifts,
                'shift_count' => count($shifts),
                'total_hours' => round($totalHours, 2),
                'under_min' => $underMin,
                'min_hours' => $minHours,
                'zone' => $zone,
                'vehicle_type' => $vehicle,
                'result' => $result,
                'status' => $this->cellAsText($raw, $fieldIndex['status'] ?? null) ?: ($shifts[0]['status'] ?? null),
            ];
        }

        if (($projectSettings['overnight_mode'] ?? '') === RosterImportMappingService::OVERNIGHT_JOIN) {
            $parsed = $this->applyOvernightJoin($parsed);
        }

        $importable = array_filter($parsed, static fn ($r) => in_array($r['result'], ['import', 'import_under_min'], true));
        $shiftsToImport = array_sum(array_map(static fn ($r) => count($r['shifts']), $importable));

        return [
            'rows' => array_values($parsed),
            'errors' => $errors,
            'meta' => [
                'rows_in_file' => max(0, count($sheetRows) - $headerSkip - 1),
                'columns' => count($headerRow),
                'header' => $headerRow,
                'format' => $format,
                'riders_in_file' => count($riderIdsSeen) + count(array_unique(array_column(
                    array_filter($parsed, static fn ($r) => $r['result'] === 'skip_not_found'),
                    'rider_id_raw'
                ))),
                'confirmed_slots' => $confirmedSlots,
                'no_shift_slots' => $noShiftSlots,
                'shifts_to_import' => $shiftsToImport,
                'rider_days_under_min' => count(array_filter($parsed, static fn ($r) => ! empty($r['under_min']) && in_array($r['result'], ['import', 'import_under_min'], true))),
                'date_min' => $this->minDate($parsed),
                'date_max' => $this->maxDate($parsed),
            ],
        ];
    }

    /**
     * Parse Keeta scheduling status summary into merged shifts.
     *
     * @param  array<string, mixed>  $slotRules
     * @param  list<string>  $acceptedStatuses
     * @return array{shifts:list<array>,confirmed_slots:int,no_shift_slots:int,error:?array}
     */
    public function parseKeetaSlots(
        string $summary,
        array $slotRules,
        array $acceptedStatuses,
        bool $mergeAdjacent = true,
        bool $mergeSameZoneOnly = true,
        int $maxShifts = 4
    ): array {
        $slotSep = (string) ($slotRules['slot_separator'] ?? '|');
        $fieldSep = (string) ($slotRules['field_separator'] ?? ',');
        $timePos = max(1, (int) ($slotRules['time_position'] ?? 1)) - 1;
        $statusPos = max(1, (int) ($slotRules['status_position'] ?? 2)) - 1;
        $zonePos = max(1, (int) ($slotRules['zone_position'] ?? 3)) - 1;

        $accepted = array_map(static fn ($s) => strtolower(trim((string) $s)), $acceptedStatuses);
        $parts = $summary === '' ? [] : explode($slotSep, $summary);

        $slots = [];
        $confirmed = 0;
        $noShift = 0;

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $fields = array_map('trim', explode($fieldSep, $part));
            $timeRange = $fields[$timePos] ?? '';
            $status = $fields[$statusPos] ?? '';
            $zone = $fields[$zonePos] ?? null;

            if (strcasecmp($status, 'No shift') === 0) {
                $noShift++;
                continue;
            }

            if (! in_array(strtolower($status), $accepted, true)) {
                continue;
            }

            $confirmed++;
            $times = $this->parseTimeRange($timeRange);
            if ($times === null) {
                return [
                    'shifts' => [],
                    'confirmed_slots' => $confirmed,
                    'no_shift_slots' => $noShift,
                    'error' => ['type' => 'BAD_TIME', 'message' => "Invalid time range: {$timeRange}"],
                ];
            }

            $slots[] = [
                'start_minutes' => $times['start'],
                'end_minutes' => $times['end'],
                'status' => $status,
                'zone' => $zone !== null && $zone !== '' ? $zone : null,
            ];
        }

        usort($slots, static fn ($a, $b) => $a['start_minutes'] <=> $b['start_minutes']);

        $merged = [];
        foreach ($slots as $slot) {
            if ($merged === []) {
                $merged[] = $slot;
                continue;
            }

            $prev = &$merged[count($merged) - 1];
            $canMerge = $mergeAdjacent
                && $slot['start_minutes'] === $prev['end_minutes']
                && (! $mergeSameZoneOnly || (($slot['zone'] ?? null) === ($prev['zone'] ?? null)));

            if ($canMerge) {
                $prev['end_minutes'] = $slot['end_minutes'];
                if (($prev['zone'] ?? null) === null && ($slot['zone'] ?? null) !== null) {
                    $prev['zone'] = $slot['zone'];
                }
            } else {
                $merged[] = $slot;
            }
            unset($prev);
        }

        if (count($merged) > $maxShifts) {
            return [
                'shifts' => [],
                'confirmed_slots' => $confirmed,
                'no_shift_slots' => $noShift,
                'error' => [
                    'type' => 'TOO_MANY_SHIFTS',
                    'message' => 'More than '.$maxShifts.' shifts after merge.',
                ],
            ];
        }

        $shifts = [];
        $n = 1;
        foreach ($merged as $m) {
            $hours = ($m['end_minutes'] - $m['start_minutes']) / 60;
            $endNextDay = $m['end_minutes'] >= 24 * 60;
            $endMinutes = $m['end_minutes'];
            if ($endMinutes === 24 * 60) {
                // Store 24:00 as 23:59:59 with end_next_day, or as 24:00 conceptually
                $endTime = '23:59:59';
                $endNextDay = true;
                // hours still based on 24:00
            } else {
                $endTime = $this->minutesToTime($endMinutes % (24 * 60));
            }

            $shifts[] = [
                'shift_no' => $n++,
                'start_time' => $this->minutesToTime($m['start_minutes']),
                'end_time' => $endTime,
                'end_minutes' => $m['end_minutes'],
                'start_minutes' => $m['start_minutes'],
                'end_next_day' => $endNextDay || $m['end_minutes'] > 24 * 60,
                'hours' => round($hours, 2),
                'zone' => $m['zone'] ?? null,
                'status' => $m['status'] ?? 'Confirmed',
            ];
        }

        return [
            'shifts' => $shifts,
            'confirmed_slots' => $confirmed,
            'no_shift_slots' => $noShift,
            'error' => null,
        ];
    }

    /**
     * @param  array<int, mixed>  $raw
     * @param  array<string, int>  $fieldIndex
     * @return array{shifts:list<array>,error:?array}
     */
    public function parseFleetValueRow(array $raw, array $fieldIndex, int $maxShifts = 4): array
    {
        $status = $this->cellAsText($raw, $fieldIndex['status'] ?? null);
        $single = $this->cellAsText($raw, $fieldIndex['shift_single'] ?? null);
        $startRaw = $this->cellAsText($raw, $fieldIndex['shift_start'] ?? null);
        $endRaw = $this->cellAsText($raw, $fieldIndex['shift_end'] ?? null);
        $zone = $this->cellAsText($raw, $fieldIndex['zone'] ?? null) ?: null;

        $special = ['week off', 'suspended', 'accident', 'absent', 'extra work', 'not marked'];
        if ($status !== '' && in_array(strtolower($status), $special, true)) {
            return ['shifts' => [], 'error' => null, 'legacy_value' => $status];
        }

        if ($single !== '' && in_array(strtolower($single), $special, true)) {
            return ['shifts' => [], 'error' => null, 'legacy_value' => $single];
        }

        $startMin = null;
        $endMin = null;

        if ($startRaw !== '' && $endRaw !== '') {
            $startMin = $this->parseClockToMinutes($startRaw);
            $endMin = $this->parseClockToMinutes($endRaw);
        } elseif ($single !== '') {
            // Single time like "1 PM" → treat as start, assume 8h or parse range "9 AM - 5 PM"
            if (preg_match('/(\d{1,2}(?::\d{2})?\s*(?:AM|PM)?)\s*[-–]\s*(\d{1,2}(?::\d{2})?\s*(?:AM|PM)?|24:00)/i', $single, $m)) {
                $startMin = $this->parseClockToMinutes($m[1]);
                $endMin = $this->parseClockToMinutes($m[2]);
            } else {
                $startMin = $this->parseClockToMinutes($single);
                if ($startMin !== null) {
                    $endMin = $startMin + 8 * 60;
                }
            }
        }

        if ($startMin === null || $endMin === null) {
            if ($status !== '' || $single !== '') {
                // Non-shift status stored as legacy — no shifts
                return ['shifts' => [], 'error' => null, 'legacy_value' => $single ?: $status];
            }

            return [
                'shifts' => [],
                'error' => ['type' => 'BAD_TIME', 'message' => 'Missing shift start/end.'],
            ];
        }

        if ($endMin <= $startMin) {
            return [
                'shifts' => [],
                'error' => ['type' => 'BAD_TIME', 'message' => 'Shift end must be after start.'],
            ];
        }

        $hours = ($endMin - $startMin) / 60;
        $endNextDay = $endMin >= 24 * 60;
        $endTime = $endMin === 24 * 60 ? '23:59:59' : $this->minutesToTime($endMin % (24 * 60));

        $shifts = [[
            'shift_no' => 1,
            'start_time' => $this->minutesToTime($startMin),
            'end_time' => $endTime,
            'end_minutes' => $endMin,
            'start_minutes' => $startMin,
            'end_next_day' => $endNextDay,
            'hours' => round($hours, 2),
            'zone' => $zone,
            'status' => $status !== '' ? $status : 'Confirmed',
        ]];

        if (count($shifts) > $maxShifts) {
            return [
                'shifts' => [],
                'error' => ['type' => 'TOO_MANY_SHIFTS', 'message' => 'More than '.$maxShifts.' shifts.'],
            ];
        }

        return ['shifts' => $shifts, 'error' => null];
    }

    /**
     * @param  list<array<string,mixed>>  $parsed
     * @return list<array<string,mixed>>
     */
    public function applyOvernightJoin(array $parsed): array
    {
        // Index by rider_db_id + date
        $byKey = [];
        foreach ($parsed as $idx => $row) {
            if (! $row['rider_db_id'] || empty($row['shifts'])) {
                continue;
            }
            $byKey[$row['rider_db_id'].'|'.$row['date']] = $idx;
        }

        foreach ($parsed as $idx => &$row) {
            if (empty($row['shifts']) || ! $row['rider_db_id']) {
                continue;
            }

            $last = $row['shifts'][count($row['shifts']) - 1];
            if (($last['end_minutes'] ?? 0) < 24 * 60 && empty($last['end_next_day'])) {
                continue;
            }
            // Ends at 24:00
            if (($last['end_minutes'] ?? 0) !== 24 * 60 && empty($last['end_next_day'])) {
                continue;
            }

            $nextDate = Carbon::parse($row['date'])->addDay()->toDateString();
            $nextKey = $row['rider_db_id'].'|'.$nextDate;
            if (! isset($byKey[$nextKey])) {
                continue;
            }

            $nextIdx = $byKey[$nextKey];
            $nextRow = &$parsed[$nextIdx];
            if (empty($nextRow['shifts'])) {
                unset($nextRow);
                continue;
            }

            $first = $nextRow['shifts'][0];
            if (($first['start_minutes'] ?? -1) !== 0) {
                unset($nextRow);
                continue;
            }
            if (($last['zone'] ?? null) !== ($first['zone'] ?? null)) {
                unset($nextRow);
                continue;
            }

            // Extend previous day's last shift
            $extra = (int) ($first['end_minutes'] ?? 0);
            $row['shifts'][count($row['shifts']) - 1]['end_minutes'] = 24 * 60 + $extra;
            $row['shifts'][count($row['shifts']) - 1]['end_time'] = $this->minutesToTime($extra);
            $row['shifts'][count($row['shifts']) - 1]['end_next_day'] = true;
            $row['shifts'][count($row['shifts']) - 1]['hours'] = round(
                ($row['shifts'][count($row['shifts']) - 1]['end_minutes'] - $row['shifts'][count($row['shifts']) - 1]['start_minutes']) / 60,
                2
            );
            $row['total_hours'] = round(array_sum(array_column($row['shifts'], 'hours')), 2);
            $row['under_min'] = $row['total_hours'] > 0 && $row['total_hours'] < (float) $row['min_hours'];

            // Remove first shift from next day and renumber
            array_shift($nextRow['shifts']);
            $n = 1;
            foreach ($nextRow['shifts'] as &$s) {
                $s['shift_no'] = $n++;
            }
            unset($s);
            $nextRow['shift_count'] = count($nextRow['shifts']);
            $nextRow['total_hours'] = round(array_sum(array_column($nextRow['shifts'], 'hours')), 2);
            $nextRow['under_min'] = $nextRow['total_hours'] > 0 && $nextRow['total_hours'] < (float) $nextRow['min_hours'];
            unset($nextRow);
        }
        unset($row);

        return $parsed;
    }

    /**
     * @return array{start:int,end:int}|null  minutes from midnight; 24:00 = 1440
     */
    public function parseTimeRange(string $range): ?array
    {
        $range = trim($range);
        if (! preg_match('/^(\d{1,2}):(\d{2})\s*-\s*(\d{1,2}):(\d{2})$/', $range, $m)) {
            return null;
        }

        $sh = (int) $m[1];
        $sm = (int) $m[2];
        $eh = (int) $m[3];
        $em = (int) $m[4];

        if ($sm > 59 || $em > 59 || $sh > 24 || $eh > 24) {
            return null;
        }

        $start = $sh * 60 + $sm;
        $end = $eh * 60 + $em;
        if ($eh === 24 && $em === 0) {
            $end = 24 * 60;
        }

        if ($end <= $start) {
            return null;
        }

        return ['start' => $start, 'end' => $end];
    }

    public function parseClockToMinutes(string $value): ?int
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        if (preg_match('/^24:00$/', $value)) {
            return 24 * 60;
        }

        if (preg_match('/^(\d{1,2}):(\d{2})$/', $value, $m)) {
            return ((int) $m[1]) * 60 + (int) $m[2];
        }

        if (preg_match('/^(\d{1,2})\s*(AM|PM)$/i', $value, $m)) {
            $h = (int) $m[1];
            $ampm = strtoupper($m[2]);
            if ($h === 12) {
                $h = $ampm === 'AM' ? 0 : 12;
            } elseif ($ampm === 'PM') {
                $h += 12;
            }

            return $h * 60;
        }

        if (preg_match('/^(\d{1,2}):(\d{2})\s*(AM|PM)$/i', $value, $m)) {
            $h = (int) $m[1];
            $min = (int) $m[2];
            $ampm = strtoupper($m[3]);
            if ($h === 12) {
                $h = $ampm === 'AM' ? 0 : 12;
            } elseif ($ampm === 'PM') {
                $h += 12;
            }

            return $h * 60 + $min;
        }

        return null;
    }

    public function minutesToTime(int $minutes): string
    {
        $minutes = max(0, $minutes);
        if ($minutes >= 24 * 60) {
            $minutes = $minutes % (24 * 60);
        }
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return sprintf('%02d:%02d:00', $h, $m);
    }

    public function format12hRange(string $startTime, string $endTime, bool $endNextDay = false): string
    {
        return $this->format12h($startTime).' – '.$this->format12h($endTime, $endNextDay && str_starts_with($endTime, '23:59'));
    }

    public function format12h(string $time, bool $asEndOfDay = false): string
    {
        if ($asEndOfDay || $time === '24:00:00' || $time === '24:00') {
            return '12:00 AM';
        }
        if (str_starts_with($time, '23:59')) {
            // Only show as end-of-day when flagged by caller via asEndOfDay
        }

        try {
            $c = Carbon::createFromFormat('H:i:s', strlen($time) === 5 ? $time.':00' : $time);
        } catch (\Throwable) {
            try {
                $c = Carbon::createFromFormat('H:i', substr($time, 0, 5));
            } catch (\Throwable) {
                return $time;
            }
        }

        $h = (int) $c->format('G');
        $i = (int) $c->format('i');
        $suffix = $h >= 12 ? 'PM' : 'AM';
        $h12 = $h % 12;
        if ($h12 === 0) {
            $h12 = 12;
        }

        // Same as roster grid values already in DB: "7:00 AM" (minutes always present).
        return sprintf('%d:%02d %s', $h12, $i, $suffix);
    }

    /**
     * @return list<list<mixed>>
     */
    public function readSheetRows(UploadedFile|string $file): array
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;
        $spreadsheet = IOFactory::load($path);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = (int) $sheet->getHighestDataRow();
        $highestCol = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        $rows = [];
        for ($r = 1; $r <= $highestRow; $r++) {
            $row = [];
            for ($c = 1; $c <= $highestCol; $c++) {
                $coordinate = Coordinate::stringFromColumnIndex($c).$r;
                $cell = $sheet->getCell($coordinate);
                $value = $cell->getValue();
                // Prefer calculated; keep numeric for date serial detection
                if (is_string($value) && str_starts_with($value, '=')) {
                    try {
                        $value = $cell->getCalculatedValue();
                    } catch (\Throwable) {
                        // keep formula value
                    }
                }
                $row[] = $value;
            }
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Resolve field → column index from headings (preferred) or configured letters.
     * Also slides header_skip if the configured header row does not look like headings.
     *
     * @param  list<list<mixed>>  $sheetRows
     * @param  list<array{col?:string,heading?:string,field?:?string}>  $columnMap
     * @return array{
     *   header_skip:int,
     *   header_row:list<mixed>,
     *   field_index:array<string,int>,
     *   errors:list<array<string,mixed>>
     * }
     */
    public function resolveColumns(array $sheetRows, int $headerSkip, array $columnMap, string $format): array
    {
        $errors = [];
        $headerSkip = max(0, $headerSkip);

        // If configured header row looks empty / numeric, try the next few rows.
        $headerRow = $sheetRows[$headerSkip] ?? [];
        if (! $this->rowLooksLikeHeader($headerRow)) {
            $maxProbe = min(count($sheetRows) - 1, $headerSkip + 5);
            for ($i = $headerSkip; $i <= $maxProbe; $i++) {
                if ($this->rowLooksLikeHeader($sheetRows[$i] ?? [])) {
                    $headerSkip = $i;
                    $headerRow = $sheetRows[$i];
                    break;
                }
            }
        }

        $byHeading = [];
        foreach ($headerRow as $idx => $value) {
            $label = $this->normalizeHeading($value);
            if ($label === '') {
                continue;
            }
            // First wins — keep left-most column for duplicate headings.
            if (! isset($byHeading[$label])) {
                $byHeading[$label] = (int) $idx;
            }
        }

        $fieldIndex = [];
        foreach ($columnMap as $row) {
            $field = $row['field'] ?? null;
            if (! is_string($field) || $field === '') {
                continue;
            }

            $heading = $this->normalizeHeading($row['heading'] ?? '');
            $letterIdx = $this->mappingService->letterToIndex((string) ($row['col'] ?? 'A'));

            if ($heading !== '' && isset($byHeading[$heading])) {
                $fieldIndex[$field] = $byHeading[$heading];
                continue;
            }

            // Fuzzy: heading contained in Excel header or vice-versa
            $found = null;
            if ($heading !== '') {
                foreach ($byHeading as $actual => $idx) {
                    if (str_contains($actual, $heading) || str_contains($heading, $actual)) {
                        $found = $idx;
                        break;
                    }
                }
            }
            if ($found !== null) {
                $fieldIndex[$field] = $found;
                continue;
            }

            // Fall back to configured column letter even when heading text differs.
            if (array_key_exists($letterIdx, $headerRow)) {
                $fieldIndex[$field] = $letterIdx;
                if ($heading !== '') {
                    $actual = $this->normalizeHeading($headerRow[$letterIdx] ?? '');
                    if ($actual !== '' && $actual !== $heading) {
                        $errors[] = $this->err(
                            $headerSkip + 1,
                            null,
                            null,
                            'MISSING_COLUMN',
                            'Heading warning for '.$field.': expected "'.($row['heading'] ?? '').'", found "'.trim((string) ($headerRow[$letterIdx] ?? '')).'" in column '.$this->mappingService->indexToLetter($letterIdx).' — using column letter anyway.'
                        );
                    }
                }
            }
        }

        // Keeta convenience aliases if mapping omitted headings but file has standard Keeta headers.
        if ($format === RosterImportMappingService::FORMAT_KEETA) {
            $aliases = [
                'date' => ['date', 'scheduling date'],
                'rider_id' => ['courier id', 'courier_id', 'rider id', 'rider_id'],
                'rider_name' => ['courier first name', 'courier name', 'rider name'],
                'scheduling_status_summary' => ['scheduling status summary', 'scheduling status', 'status summary'],
                'vehicle_type' => ['vehicle type', 'vehicle'],
                'total_shift_hours' => ['total shift hours', 'shift hours'],
                'branch' => ['branch'],
                'supervisor' => ['supervisor'],
            ];
            foreach ($aliases as $field => $names) {
                if (isset($fieldIndex[$field])) {
                    continue;
                }
                foreach ($names as $name) {
                    if (isset($byHeading[$name])) {
                        $fieldIndex[$field] = $byHeading[$name];
                        break;
                    }
                }
            }
        }

        return [
            'header_skip' => $headerSkip,
            'header_row' => $headerRow,
            'field_index' => $fieldIndex,
            'errors' => $errors,
        ];
    }

    protected function normalizeHeading(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return '';
        }
        $label = strtolower(trim((string) $value));
        $label = preg_replace('/\s+/', ' ', $label) ?? $label;

        return $label;
    }

    /**
     * @param  list<mixed>  $row
     */
    protected function rowLooksLikeHeader(array $row): bool
    {
        $text = 0;
        $nonEmpty = 0;
        foreach ($row as $value) {
            if ($value === null || trim((string) $value) === '') {
                continue;
            }
            $nonEmpty++;
            if ($value instanceof \DateTimeInterface || (is_numeric($value) && ! is_string($value))) {
                continue;
            }
            $s = trim((string) $value);
            if ($s !== '' && ! preg_match('/^\d+(\.\d+)?$/', $s)) {
                $text++;
            }
        }

        return $nonEmpty >= 3 && $text >= 2;
    }

    /**
     * @param  array<int, mixed>  $raw
     */
    protected function cellAsText(array $raw, ?int $index): string
    {
        if ($index === null || ! array_key_exists($index, $raw)) {
            return '';
        }

        $value = $raw[$index];
        if ($value === null) {
            return '';
        }

        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance(\DateTimeImmutable::createFromInterface($value))->format('Ymd');
        }

        if ($value instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            return trim($value->getPlainText());
        }

        // Never cast large IDs through float
        if (is_float($value)) {
            // If it looks like an integer float, format without scientific notation
            if (floor($value) === $value) {
                return sprintf('%.0f', $value);
            }

            return rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');
        }

        if (is_int($value)) {
            return (string) $value;
        }

        return trim((string) $value);
    }

    /**
     * @param  mixed  $rawCell
     */
    public function parseDate(string $dateRaw, string $format, $rawCell = null): ?string
    {
        $dateRaw = trim($dateRaw);
        if ($dateRaw === '' && ! is_numeric($rawCell)) {
            return null;
        }

        try {
            if ($format === 'excel_serial' || (is_numeric($rawCell) && $format === 'excel_serial')) {
                $dt = ExcelDate::excelToDateTimeObject((float) $rawCell);

                return Carbon::instance($dt)->toDateString();
            }

            if ($rawCell instanceof \DateTimeInterface) {
                return Carbon::instance(\DateTimeImmutable::createFromInterface($rawCell))->toDateString();
            }

            // Auto-detect excel serial (common when Excel stores dates as numbers)
            $serialCandidate = is_numeric($rawCell) ? (float) $rawCell : (is_numeric($dateRaw) ? (float) $dateRaw : null);
            if ($serialCandidate !== null
                && $serialCandidate > 20000
                && $serialCandidate < 100000
                && ! preg_match('/^\d{8}$/', $dateRaw)
            ) {
                $dt = ExcelDate::excelToDateTimeObject($serialCandidate);

                return Carbon::instance($dt)->toDateString();
            }

            return match ($format) {
                'YYYYMMDD' => Carbon::createFromFormat('Ymd', preg_replace('/\D/', '', $dateRaw) ?: $dateRaw)->toDateString(),
                'YYYY-MM-DD' => Carbon::parse($dateRaw)->toDateString(),
                'DD/MM/YYYY' => Carbon::createFromFormat('d/m/Y', $dateRaw)->toDateString(),
                'MM/DD/YYYY' => Carbon::createFromFormat('m/d/Y', $dateRaw)->toDateString(),
                default => Carbon::parse($dateRaw)->toDateString(),
            };
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<int, mixed>  $raw
     * @param  array<string, int>  $fieldIndex
     */
    protected function buildLookupKey(string $matchKey, array $raw, array $fieldIndex, string $riderRaw): string
    {
        return match ($matchKey) {
            RosterImportMappingService::MATCH_TRANSPORTER_ID => strtolower($this->cellAsText($raw, $fieldIndex['transporter_id'] ?? null) ?: $riderRaw),
            RosterImportMappingService::MATCH_NAME => strtolower($this->cellAsText($raw, $fieldIndex['rider_name'] ?? null)),
            default => $riderRaw,
        };
    }

    /**
     * @param  array<int, mixed>  $raw
     */
    protected function rowIsEmpty(array $raw): bool
    {
        foreach ($raw as $v) {
            if ($v !== null && trim((string) $v) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array{row_number:int,rider_id_raw:?string,date_raw:?string,error_type:string,message:string}
     */
    protected function err(int $row, ?string $rider, ?string $date, string $type, string $message): array
    {
        return [
            'row_number' => $row,
            'rider_id_raw' => $rider,
            'date_raw' => $date,
            'error_type' => $type,
            'message' => $message,
        ];
    }

    /**
     * @param  list<array<string,mixed>>  $parsed
     */
    protected function minDate(array $parsed): ?string
    {
        $dates = array_column($parsed, 'date');
        $dates = array_filter($dates);

        return $dates === [] ? null : min($dates);
    }

    /**
     * @param  list<array<string,mixed>>  $parsed
     */
    protected function maxDate(array $parsed): ?string
    {
        $dates = array_column($parsed, 'date');
        $dates = array_filter($dates);

        return $dates === [] ? null : max($dates);
    }
}
