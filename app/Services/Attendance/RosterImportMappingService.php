<?php

namespace App\Services\Attendance;

use App\Models\Customers;
use App\Models\RosterImportSetting;
use App\Support\CompanyContext;

class RosterImportMappingService
{
    public const FORMAT_FLEETVALUE = 'fleetvalue';

    public const FORMAT_KEETA = 'keeta';

    public const FORMAT_CUSTOM = 'custom';

    public const MATCH_RIDER_ID = 'rider_id';

    public const MATCH_TRANSPORTER_ID = 'transporter_id';

    public const MATCH_NAME = 'name';

    public const OVERNIGHT_KEEP_SPLIT = 'keep_split';

    public const OVERNIGHT_JOIN = 'join';

    public const EXISTING_REPLACE = 'replace';

    public const EXISTING_ADD = 'add';

    public const EXISTING_SKIP = 'skip';

    public const MISSING_LEAVE = 'leave';

    public const MISSING_NOT_MARKED = 'not_marked';

    /**
     * FleetValue field keys available in mapping dropdown.
     *
     * @return array<string, string>
     */
    public static function fieldLabels(): array
    {
        return [
            'date' => 'Date',
            'rider_id' => 'Rider ID',
            'rider_name' => 'Rider name',
            'transporter_id' => 'Transporter ID',
            'status' => 'Status',
            'shift_start' => 'Shift start',
            'shift_end' => 'Shift end',
            'shift_single' => 'Shift (single time)',
            'break_time' => 'Break time',
            'week_off_day' => 'Week off day',
            'zone' => 'Zone',
            'vehicle_type' => 'Vehicle type',
            'total_shift_hours' => 'Total shift hours (file)',
            'scheduling_status_summary' => 'Scheduling status summary',
            'supervisor' => 'Supervisor',
            'branch' => 'Branch',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function formatLabels(): array
    {
        return [
            self::FORMAT_FLEETVALUE => 'FleetValue roster template',
            self::FORMAT_KEETA => 'Keeta scheduling export',
            self::FORMAT_CUSTOM => 'Custom columns',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function dateFormatLabels(): array
    {
        return [
            'YYYYMMDD' => 'YYYYMMDD',
            'YYYY-MM-DD' => 'YYYY-MM-DD',
            'DD/MM/YYYY' => 'DD/MM/YYYY',
            'MM/DD/YYYY' => 'MM/DD/YYYY',
            'excel_serial' => 'Excel serial',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function matchKeyLabels(): array
    {
        return [
            self::MATCH_RIDER_ID => 'Rider ID',
            self::MATCH_TRANSPORTER_ID => 'Transporter ID',
            self::MATCH_NAME => 'Rider name',
        ];
    }

    /**
     * Default zone short codes for popover display.
     *
     * @return array<string, string>
     */
    public static function zoneCodes(): array
    {
        return [
            'Dubai Silicon Oasis' => 'DSO',
            'Deira & Mirdif' => 'DRA',
            'Deira & Mirdif (sub-area)' => 'DRA',
            'Dubai Marina' => 'MAR',
            'Dubai Marina (sub-area)' => 'MAR',
            'Jumeirah & Business Bay' => 'JBB',
            'Jumeirah & Business Bay (sub-area)' => 'JBB',
            'Al Rams' => 'RMS',
            'Al Nakheel' => 'NKH',
        ];
    }

    public static function zoneCode(?string $zone): string
    {
        $zone = trim((string) $zone);
        if ($zone === '') {
            return '';
        }

        $codes = self::zoneCodes();
        if (isset($codes[$zone])) {
            return $codes[$zone];
        }

        foreach ($codes as $full => $code) {
            if (stripos($zone, $full) !== false || stripos($full, $zone) !== false) {
                return $code;
            }
        }

        $words = preg_split('/\s+/', $zone) ?: [];
        $abbr = '';
        foreach (array_slice($words, 0, 3) as $w) {
            $abbr .= strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $w) ?: 'X', 0, 1));
        }

        return $abbr !== '' ? $abbr : 'ZN';
    }

    public static function defaultSlotRules(): array
    {
        return [
            'slot_separator' => '|',
            'field_separator' => ',',
            'time_position' => 1,
            'status_position' => 2,
            'zone_position' => 3,
        ];
    }

    /**
     * Keeta default column map: col letter => [heading, field].
     *
     * @return list<array{col:string,heading:string,field:?string}>
     */
    public static function keetaDefaultColumnMap(): array
    {
        return [
            ['col' => 'A', 'heading' => 'Date', 'field' => 'date'],
            ['col' => 'B', 'heading' => 'Headquarters', 'field' => null],
            ['col' => 'C', 'heading' => 'Branch', 'field' => 'branch'],
            ['col' => 'D', 'heading' => 'Supervisor', 'field' => 'supervisor'],
            ['col' => 'E', 'heading' => 'Courier ID', 'field' => 'rider_id'],
            ['col' => 'F', 'heading' => 'Courier last name', 'field' => null],
            ['col' => 'G', 'heading' => 'Courier first name', 'field' => 'rider_name'],
            ['col' => 'H', 'heading' => 'Vehicle type', 'field' => 'vehicle_type'],
            ['col' => 'I', 'heading' => 'Total shift hours', 'field' => 'total_shift_hours'],
            ['col' => 'J', 'heading' => 'Scheduling Status Summary', 'field' => 'scheduling_status_summary'],
        ];
    }

    /**
     * FleetValue template column map (legacy one-shift-per-row).
     *
     * @return list<array{col:string,heading:string,field:?string}>
     */
    public static function fleetvalueDefaultColumnMap(): array
    {
        return [
            ['col' => 'A', 'heading' => 'Date', 'field' => 'date'],
            ['col' => 'B', 'heading' => 'Rider Name', 'field' => 'rider_name'],
            ['col' => 'C', 'heading' => 'Transporter ID', 'field' => 'transporter_id'],
            ['col' => 'D', 'heading' => 'Status', 'field' => 'status'],
            ['col' => 'E', 'heading' => 'Break Time', 'field' => 'break_time'],
            ['col' => 'F', 'heading' => 'Week Off Day', 'field' => 'week_off_day'],
            ['col' => 'G', 'heading' => 'Shift / Status', 'field' => 'shift_single'],
        ];
    }

    public static function isKeetaProjectName(?string $name): bool
    {
        $name = strtolower(trim((string) $name));

        return $name !== '' && str_contains($name, 'keeta');
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaultsForProject(?string $projectName = null): array
    {
        $isKeeta = self::isKeetaProjectName($projectName);

        return [
            'enabled' => true,
            'format' => $isKeeta ? self::FORMAT_KEETA : self::FORMAT_FLEETVALUE,
            'header_rows_skip' => 0,
            'date_format' => $isKeeta ? 'YYYYMMDD' : 'YYYY-MM-DD',
            'match_key' => self::MATCH_RIDER_ID,
            'column_map' => $isKeeta ? self::keetaDefaultColumnMap() : self::fleetvalueDefaultColumnMap(),
            'slot_rules' => self::defaultSlotRules(),
            'accepted_statuses' => ['Confirmed'],
            'merge_adjacent' => true,
            'merge_same_zone_only' => true,
            'max_shifts_per_day' => 4,
            'min_hours_per_day' => 11.0,
            'overnight_mode' => self::OVERNIGHT_KEEP_SPLIT,
            'existing_mode' => self::EXISTING_REPLACE,
            'missing_riders_mode' => self::MISSING_LEAVE,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function resolve(int $projectId): array
    {
        $project = Customers::query()->find($projectId);
        $defaults = self::defaultsForProject($project?->name);

        $stored = RosterImportSetting::query()
            ->where('project_id', $projectId)
            ->first();

        if (! $stored) {
            $out = array_merge($defaults, [
                'project_id' => $projectId,
                'project_name' => $project?->name,
                'stored' => false,
            ]);
        } else {
            $out = [
                'project_id' => $projectId,
                'project_name' => $project?->name,
                'stored' => true,
                'enabled' => (bool) $stored->enabled,
                'format' => (string) ($stored->format ?: $defaults['format']),
                'header_rows_skip' => (int) $stored->header_rows_skip,
                'date_format' => (string) ($stored->date_format ?: $defaults['date_format']),
                'match_key' => (string) ($stored->match_key ?: $defaults['match_key']),
                'column_map' => is_array($stored->column_map) && count($stored->column_map)
                    ? $stored->column_map
                    : $defaults['column_map'],
                'slot_rules' => is_array($stored->slot_rules) && count($stored->slot_rules)
                    ? array_merge(self::defaultSlotRules(), $stored->slot_rules)
                    : $defaults['slot_rules'],
                'accepted_statuses' => is_array($stored->accepted_statuses) && count($stored->accepted_statuses)
                    ? $stored->accepted_statuses
                    : $defaults['accepted_statuses'],
                'merge_adjacent' => (bool) $stored->merge_adjacent,
                'merge_same_zone_only' => (bool) $stored->merge_same_zone_only,
                'max_shifts_per_day' => (int) ($stored->max_shifts_per_day ?: 4),
                'min_hours_per_day' => (float) ($stored->min_hours_per_day ?: 11),
                'overnight_mode' => (string) ($stored->overnight_mode ?: self::OVERNIGHT_KEEP_SPLIT),
                'existing_mode' => (string) ($stored->existing_mode ?: self::EXISTING_REPLACE),
                'missing_riders_mode' => (string) ($stored->missing_riders_mode ?: self::MISSING_LEAVE),
            ];
        }

        // Customer Hours requirement wins for under-min / valid-day checks (e.g. "8h / 11h").
        if ($project) {
            $out['min_hours_per_day'] = $project->effectiveDutyReqHours(
                (float) ($out['min_hours_per_day'] ?? 11)
            );
            $out['min_orders_per_day'] = $project->effectiveDutyReqOrders();
            $out['duty_req_mode'] = $project->dutyReqModeNormalized();
        }

        return $out;
    }

    public function isImportReady(int $projectId): bool
    {
        $resolved = $this->resolve($projectId);

        if (! $resolved['enabled']) {
            return false;
        }

        // Keeta defaults are considered ready even without a stored row.
        if (self::isKeetaProjectName($resolved['project_name'] ?? null)) {
            return true;
        }

        if ($resolved['stored'] ?? false) {
            return true;
        }

        // FleetValue defaults are also usable out of the box.
        return ($resolved['format'] ?? '') === self::FORMAT_FLEETVALUE;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(int $projectId, array $data, ?int $userId = null): RosterImportSetting
    {
        $defaults = self::defaultsForProject(
            Customers::query()->where('id', $projectId)->value('name')
        );

        $payload = [
            'company_id' => CompanyContext::id(),
            'enabled' => (bool) ($data['enabled'] ?? true),
            'format' => (string) ($data['format'] ?? $defaults['format']),
            'header_rows_skip' => max(0, min(10, (int) ($data['header_rows_skip'] ?? 0))),
            'date_format' => (string) ($data['date_format'] ?? $defaults['date_format']),
            'match_key' => (string) ($data['match_key'] ?? $defaults['match_key']),
            'column_map' => $this->sanitizeColumnMap($data['column_map'] ?? $defaults['column_map']),
            'slot_rules' => array_merge(self::defaultSlotRules(), (array) ($data['slot_rules'] ?? [])),
            'accepted_statuses' => array_values(array_filter(array_map(
                static fn ($s) => trim((string) $s),
                (array) ($data['accepted_statuses'] ?? ['Confirmed'])
            ))),
            'merge_adjacent' => (bool) ($data['merge_adjacent'] ?? true),
            'merge_same_zone_only' => (bool) ($data['merge_same_zone_only'] ?? true),
            'max_shifts_per_day' => max(1, min(8, (int) ($data['max_shifts_per_day'] ?? 4))),
            'min_hours_per_day' => max(0, (float) ($data['min_hours_per_day'] ?? 11)),
            'overnight_mode' => (string) ($data['overnight_mode'] ?? self::OVERNIGHT_KEEP_SPLIT),
            'existing_mode' => (string) ($data['existing_mode'] ?? self::EXISTING_REPLACE),
            'missing_riders_mode' => (string) ($data['missing_riders_mode'] ?? self::MISSING_LEAVE),
            'updated_by' => $userId,
        ];

        $existing = RosterImportSetting::query()
            ->where('project_id', $projectId)
            ->first();

        if ($existing) {
            $existing->fill($payload);
            $existing->save();

            return $existing;
        }

        $payload['project_id'] = $projectId;
        $payload['created_by'] = $userId;

        return RosterImportSetting::create($payload);
    }

    public function resetToDefault(int $projectId, ?int $userId = null): RosterImportSetting
    {
        $name = Customers::query()->where('id', $projectId)->value('name');

        return $this->save($projectId, self::defaultsForProject($name), $userId);
    }

    public function copyFromProject(int $fromProjectId, int $toProjectId, ?int $userId = null): RosterImportSetting
    {
        $source = $this->resolve($fromProjectId);
        unset($source['project_id'], $source['project_name'], $source['stored']);

        return $this->save($toProjectId, $source, $userId);
    }

    /**
     * Seed Keeta defaults for projects whose name contains "Keeta".
     */
    public function seedKeetaDefaults(?int $userId = null): int
    {
        $count = 0;
        $projects = Customers::query()->orderBy('name')->get(['id', 'name']);

        foreach ($projects as $project) {
            if (! self::isKeetaProjectName($project->name)) {
                continue;
            }

            $exists = RosterImportSetting::query()
                ->where('project_id', $project->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $this->save($project->id, self::defaultsForProject($project->name), $userId);
            $count++;
        }

        return $count;
    }

    /**
     * @param  mixed  $map
     * @return list<array{col:string,heading:string,field:?string}>
     */
    public function sanitizeColumnMap($map): array
    {
        $out = [];
        if (! is_array($map)) {
            return $out;
        }

        $allowed = array_keys(self::fieldLabels());
        $colIndex = 0;

        foreach ($map as $row) {
            if (! is_array($row)) {
                continue;
            }

            $col = strtoupper(trim((string) ($row['col'] ?? '')));
            if ($col === '') {
                $col = $this->indexToLetter($colIndex);
            }
            $heading = trim((string) ($row['heading'] ?? ''));
            $field = $row['field'] ?? null;
            $field = is_string($field) && $field !== '' && in_array($field, $allowed, true)
                ? $field
                : null;

            $out[] = [
                'col' => $col,
                'heading' => $heading,
                'field' => $field,
            ];
            $colIndex++;
        }

        return $out;
    }

    public function indexToLetter(int $index): string
    {
        $index = max(0, $index);
        $letter = '';
        $n = $index + 1;

        while ($n > 0) {
            $n--;
            $letter = chr(65 + ($n % 26)) . $letter;
            $n = intdiv($n, 26);
        }

        return $letter;
    }

    public function letterToIndex(string $letter): int
    {
        $letter = strtoupper((string) preg_replace('/[^A-Za-z]/', '', $letter));
        if ($letter === '') {
            return 0;
        }

        $index = 0;
        $length = strlen($letter);
        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letter[$i]) - 64);
        }

        return max(0, $index - 1);
    }

    /**
     * Build field => column index map from column_map rows.
     *
     * @param  list<array{col:string,heading:string,field:?string}>  $columnMap
     * @return array<string, int>
     */
    public function fieldToColumnIndex(array $columnMap): array
    {
        $out = [];
        foreach ($columnMap as $row) {
            $field = $row['field'] ?? null;
            if (! is_string($field) || $field === '') {
                continue;
            }
            $out[$field] = $this->letterToIndex((string) ($row['col'] ?? 'A'));
        }

        return $out;
    }

    /**
     * @param  list<array{col:string,heading:string,field:?string}>  $columnMap
     * @return array<string, string> field => expected heading
     */
    public function fieldToHeading(array $columnMap): array
    {
        $out = [];
        foreach ($columnMap as $row) {
            $field = $row['field'] ?? null;
            if (! is_string($field) || $field === '') {
                continue;
            }
            $out[$field] = trim((string) ($row['heading'] ?? ''));
        }

        return $out;
    }
}
