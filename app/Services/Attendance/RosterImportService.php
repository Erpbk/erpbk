<?php

namespace App\Services\Attendance;

use App\Models\Customers;
use App\Models\Roster;
use App\Models\RosterImportBatch;
use App\Models\RosterImportError;
use App\Models\RosterShift;
use App\Models\Riders;
use App\Support\CompanyContext;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class RosterImportService
{
    public function __construct(
        private readonly RosterImportMappingService $mappingService = new RosterImportMappingService,
        private readonly RosterImportParser $parser = new RosterImportParser,
        private readonly RiderRosterService $rosterService = new RiderRosterService
    ) {
    }

    /**
     * Build rider lookup keyed by match value for selected projects.
     *
     * @param  list<int>  $projectIds
     * @return array<string, array{id:int,rider_id:?string,transporter_id:?string,name:?string,project_id:int,project_name:?string}>
     */
    public function buildRiderLookup(array $projectIds, string $matchKey = 'rider_id'): array
    {
        $projectIds = array_values(array_filter(array_map('intval', $projectIds)));
        if ($projectIds === []) {
            return [];
        }

        $projects = Customers::query()
            ->whereIn('id', $projectIds)
            ->pluck('name', 'id');

        $riders = Riders::query()
            ->whereIn('customer_id', $projectIds)
            ->get(['id', 'name', 'rider_id', 'customer_id']);

        $out = [];
        foreach ($riders as $r) {
            $entry = [
                'id' => (int) $r->id,
                'rider_id' => $r->rider_id !== null ? (string) $r->rider_id : null,
                'transporter_id' => $r->rider_id !== null ? (string) $r->rider_id : null,
                'name' => $r->name,
                'project_id' => (int) $r->customer_id,
                'project_name' => $projects[(int) $r->customer_id] ?? null,
            ];

            $keys = [];
            if ($matchKey === RosterImportMappingService::MATCH_NAME) {
                $keys[] = strtolower(trim((string) $r->name));
            } else {
                // rider_id and transporter_id both resolve against riders.rider_id
                $keys[] = (string) $r->rider_id;
            }

            foreach ($keys as $k) {
                if ($k === '' || $k === '0') {
                    continue;
                }
                $out[$k] = $entry;
            }
        }

        return $out;
    }

    /**
     * Also index all company riders so we can detect RIDER_IN_OTHER_PROJECT.
     *
     * @param  list<int>  $selectedProjectIds
     * @return array<string, array{id:int,rider_id:?string,transporter_id:?string,name:?string,project_id:int,project_name:?string}>
     */
    public function buildCompanyRiderLookup(array $selectedProjectIds, string $matchKey = 'rider_id'): array
    {
        $projects = Customers::query()->pluck('name', 'id');
        $riders = Riders::query()->get(['id', 'name', 'rider_id', 'customer_id']);

        $out = [];
        foreach ($riders as $r) {
            $entry = [
                'id' => (int) $r->id,
                'rider_id' => $r->rider_id !== null ? (string) $r->rider_id : null,
                'transporter_id' => $r->rider_id !== null ? (string) $r->rider_id : null,
                'name' => $r->name,
                'project_id' => (int) $r->customer_id,
                'project_name' => $projects[(int) $r->customer_id] ?? null,
            ];

            $key = $matchKey === RosterImportMappingService::MATCH_NAME
                ? strtolower(trim((string) $r->name))
                : (string) $r->rider_id;

            if ($key === '' || $key === '0') {
                continue;
            }
            $out[$key] = $entry;
        }

        return $out;
    }

    /**
     * Preview parse for one or more projects. Uses first project's format; validates formats match.
     *
     * @param  list<int>  $projectIds
     * @return array{ok:bool,message?:string,result?:array,settings_by_project?:array}
     */
    public function preview(UploadedFile $file, array $projectIds): array
    {
        $projectIds = array_values(array_unique(array_filter(array_map('intval', $projectIds))));
        if ($projectIds === []) {
            return ['ok' => false, 'message' => 'Select at least one project.'];
        }

        $settingsByProject = [];
        $formats = [];
        foreach ($projectIds as $pid) {
            $settings = $this->mappingService->resolve($pid);
            if (! $settings['enabled']) {
                return [
                    'ok' => false,
                    'message' => 'Import is disabled for project: '.($settings['project_name'] ?? $pid),
                ];
            }
            if (! $this->mappingService->isImportReady($pid)) {
                return [
                    'ok' => false,
                    'message' => 'Mappings not configured yet for project: '.($settings['project_name'] ?? $pid),
                ];
            }
            $settingsByProject[$pid] = $settings;
            $formats[] = $settings['format'];
        }

        if (count(array_unique($formats)) > 1) {
            return [
                'ok' => false,
                'message' => 'Selected projects use different import formats',
            ];
        }

        // Use first project's settings for column layout (same format across selection)
        $primary = $settingsByProject[$projectIds[0]];
        $matchKey = (string) ($primary['match_key'] ?? 'rider_id');
        $lookup = $this->buildCompanyRiderLookup($projectIds, $matchKey);

        $result = $this->parser->parse($file, $primary, $lookup, $projectIds);

        // Aggregate KPIs per selected project
        $perProject = [];
        foreach ($projectIds as $pid) {
            $perProject[$pid] = [
                'project_id' => $pid,
                'project_name' => $settingsByProject[$pid]['project_name'] ?? null,
                'riders' => 0,
                'shifts' => 0,
                'under_min' => 0,
            ];
        }
        $notFound = 0;
        $otherProject = 0;
        $riderSeen = [];
        foreach ($result['rows'] as $row) {
            if ($row['result'] === 'skip_not_found') {
                $notFound++;
                continue;
            }
            if ($row['result'] === 'skip_other_project') {
                $otherProject++;
                continue;
            }
            $pid = (int) $row['project_id'];
            if (! isset($perProject[$pid])) {
                continue;
            }
            $rk = $pid.'|'.$row['rider_id_raw'];
            if (! isset($riderSeen[$rk])) {
                $riderSeen[$rk] = true;
                $perProject[$pid]['riders']++;
            }
            $perProject[$pid]['shifts'] += count($row['shifts']);
            if (! empty($row['under_min'])) {
                $perProject[$pid]['under_min']++;
            }
        }

        $result['meta']['per_project'] = array_values($perProject);
        $result['meta']['not_found'] = $notFound;
        $result['meta']['other_project'] = $otherProject;
        $result['meta']['format_label'] = RosterImportMappingService::formatLabels()[$primary['format']] ?? $primary['format'];

        return [
            'ok' => true,
            'result' => $result,
            'settings_by_project' => $settingsByProject,
            'primary_settings' => $primary,
        ];
    }

    /**
     * Persist import from a previously parsed result or re-parse the file.
     *
     * @param  list<int>  $projectIds
     * @return array{batch:RosterImportBatch,shifts_imported:int,skipped:int}
     */
    public function import(UploadedFile $file, array $projectIds, ?int $userId = null): array
    {
        $preview = $this->preview($file, $projectIds);
        if (! $preview['ok']) {
            throw new \InvalidArgumentException($preview['message'] ?? 'Preview failed.');
        }

        $result = $preview['result'];
        $primary = $preview['primary_settings'];
        $existingMode = (string) ($primary['existing_mode'] ?? 'replace');
        $missingMode = (string) ($primary['missing_riders_mode'] ?? 'leave');

        $path = $file->store('roster-imports');
        $batch = RosterImportBatch::create([
            'company_id' => CompanyContext::id(),
            'project_ids' => $projectIds,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'rows_in_file' => (int) ($result['meta']['rows_in_file'] ?? 0),
            'riders_in_file' => (int) ($result['meta']['riders_in_file'] ?? 0),
            'shifts_imported' => 0,
            'rider_days_under_min' => (int) ($result['meta']['rider_days_under_min'] ?? 0),
            'skipped_not_found' => (int) ($result['meta']['not_found'] ?? 0),
            'skipped_other_project' => (int) ($result['meta']['other_project'] ?? 0),
            'status' => 'running',
            'started_at' => now(),
            'created_by' => $userId,
        ]);

        $errorRows = [];
        foreach ($result['errors'] as $err) {
            $errorRows[] = [
                'batch_id' => $batch->id,
                'row_number' => $err['row_number'] ?? null,
                'rider_id_raw' => $err['rider_id_raw'] ?? null,
                'date_raw' => $err['date_raw'] ?? null,
                'error_type' => $err['error_type'] ?? null,
                'message' => $err['message'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }
        foreach (array_chunk($errorRows, 500) as $chunk) {
            RosterImportError::insert($chunk);
        }

        // Prefer date order so later file rows overwrite Week-off regen from setCell().
        $datasetRows = array_values(array_filter(
            $result['rows'],
            static fn ($r) => in_array($r['result'], ['import', 'import_under_min'], true)
                && ! empty($r['rider_db_id'])
                && ! empty($r['date'])
        ));
        usort($datasetRows, static function ($a, $b) {
            $byDate = strcmp((string) $a['date'], (string) $b['date']);
            if ($byDate !== 0) {
                return $byDate;
            }

            return ((int) $a['rider_db_id']) <=> ((int) $b['rider_db_id']);
        });

        $shiftsImported = 0;
        $runtimeErrors = [];
        $chunks = array_chunk($datasetRows, 200);

        foreach ($chunks as $chunk) {
            DB::transaction(function () use ($chunk, $batch, $existingMode, $userId, &$shiftsImported, &$runtimeErrors) {
                foreach ($chunk as $row) {
                    $riderId = (int) $row['rider_db_id'];
                    $projectId = (int) $row['project_id'];
                    $date = (string) $row['date'];
                    $shifts = array_values((array) ($row['shifts'] ?? []));

                    $existingCount = RosterShift::query()
                        ->where('rider_id', $riderId)
                        ->where('roster_date', $date)
                        ->count();

                    if ($existingMode === 'skip' && $existingCount > 0) {
                        continue;
                    }

                    $legacyValue = $row['legacy_value'] ?? null;
                    if (is_string($legacyValue)) {
                        $legacyValue = trim($legacyValue);
                        if ($legacyValue === '') {
                            $legacyValue = null;
                        }
                    } else {
                        $legacyValue = null;
                    }

                    // Status in Shift cell → same path as roster form updateCell (clear shifts + setCell).
                    if ($shifts === [] && $legacyValue !== null) {
                        try {
                            $this->rosterService->clearShiftsForDate($riderId, $date);
                            // Week off is capped to +30 days inside setCell; other statuses ignore rangeEnd.
                            $rangeEnd = $this->rosterService->weekOffRangeEnd(Carbon::parse($date));
                            $this->rosterService->setCell(
                                $projectId,
                                $riderId,
                                $date,
                                $legacyValue,
                                $rangeEnd
                            );
                        } catch (\InvalidArgumentException $e) {
                            $runtimeErrors[] = [
                                'batch_id' => $batch->id,
                                'row_number' => $row['row_number'] ?? null,
                                'rider_id_raw' => $row['rider_id_raw'] ?? null,
                                'date_raw' => $row['date_raw'] ?? $date,
                                'error_type' => 'STATUS_REJECTED',
                                'message' => $e->getMessage(),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }

                        continue;
                    }

                    // Replace (default): wipe only this rider+date from the uploaded dataset,
                    // then write the new shifts (or leave empty if the file has no Confirmed slots).
                    if ($existingMode === 'replace') {
                        RosterShift::query()
                            ->where('rider_id', $riderId)
                            ->where('roster_date', $date)
                            ->delete();
                        $shiftNoBase = 0;
                    } else {
                        // add — keep prior shifts for this rider+date; append new ones
                        $shiftNoBase = (int) RosterShift::query()
                            ->where('rider_id', $riderId)
                            ->where('roster_date', $date)
                            ->max('shift_no');
                    }

                    $n = $shiftNoBase;
                    foreach ($shifts as $shift) {
                        $n++;
                        RosterShift::create([
                            'company_id' => CompanyContext::id(),
                            'project_id' => $projectId,
                            'rider_id' => $riderId,
                            'roster_date' => $date,
                            'shift_no' => $n,
                            'start_time' => $shift['start_time'],
                            'end_time' => $shift['end_time'],
                            'end_next_day' => ! empty($shift['end_next_day']),
                            'hours' => $shift['hours'],
                            'zone' => $shift['zone'] ?? null,
                            'status' => $shift['status'] ?? 'Confirmed',
                            'source' => 'import',
                            'import_batch_id' => $batch->id,
                            'created_by' => $userId,
                        ]);
                        $shiftsImported++;
                    }

                    if ($shifts !== []) {
                        $label = $this->shiftLabel($shifts[0]);
                        Roster::query()->updateOrCreate(
                            [
                                'rider_id' => $riderId,
                                'project_id' => $projectId,
                                'date' => $date,
                            ],
                            ['value' => $label]
                        );
                    } elseif ($existingMode === 'replace') {
                        Roster::query()
                            ->where('rider_id', $riderId)
                            ->where('project_id', $projectId)
                            ->where('date', $date)
                            ->delete();
                    }
                }
            });
        }

        if ($runtimeErrors !== []) {
            foreach (array_chunk($runtimeErrors, 500) as $chunk) {
                RosterImportError::insert($chunk);
            }
        }

        if ($missingMode === 'not_marked') {
            // Optional: mark riders in selected projects with no file row as Not marked for date range
            // Left as no-op for safety unless dates are clear; prompt allows Leave unchanged as default.
        }

        $batch->update([
            'shifts_imported' => $shiftsImported,
            'status' => 'completed',
            'finished_at' => now(),
        ]);

        return [
            'batch' => $batch->fresh(),
            'shifts_imported' => $shiftsImported,
            'skipped' => (int) $batch->skipped_not_found + (int) $batch->skipped_other_project,
        ];
    }

    /**
     * @param  array<string,mixed>  $shift
     */
    protected function shiftLabel(array $shift): string
    {
        $parser = $this->parser;
        $start = $parser->format12h((string) $shift['start_time']);

        return $start;
    }
}
