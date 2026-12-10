<?php

namespace App\Http\Controllers;

use App\Exports\RosterImportTemplateExport;
use App\Models\Customers;
use App\Models\RosterImportBatch;
use App\Models\RosterImportError;
use App\Services\Attendance\RosterImportMappingService;
use App\Services\Attendance\RosterImportService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RosterImportController extends Controller
{
    public function __construct(
        private readonly RosterImportService $importService,
        private readonly RosterImportMappingService $mappingService
    ) {
        $this->middleware('auth');
        $this->middleware('permission:riders_attendance_view')->only(['page', 'errors', 'errorsExport', 'downloadSample']);
        $this->middleware('permission:riders_attendance_create|riders_attendance_edit')->only(['preview', 'start']);
    }

    public function page(Request $request)
    {
        if (! \App\Support\RoleFieldAccess::canAccessModule('attendance')) {
            abort(403, 'Unauthorized action.');
        }

        $projects = Customers::query()->orderBy('name')->get(['id', 'name']);

        // Accept ?project_id=3 or ?project_id[]=3 from roster "Import" links.
        $rawProjectIds = $request->input('project_id', $request->query('project_id'));
        if ($rawProjectIds === null || $rawProjectIds === '') {
            $preselected = [];
        } elseif (is_array($rawProjectIds)) {
            $preselected = array_values(array_unique(array_filter(array_map('intval', $rawProjectIds))));
        } else {
            $preselected = [(int) $rawProjectIds];
            if ($preselected[0] <= 0) {
                $preselected = [];
            }
        }

        // Keep only IDs that exist in the project list.
        $validIds = $projects->pluck('id')->map(fn ($id) => (int) $id)->all();
        $preselected = array_values(array_filter(
            $preselected,
            static fn (int $id) => in_array($id, $validIds, true)
        ));

        $projectSettings = [];
        foreach ($projects as $p) {
            $pid = (int) $p->id;
            $resolved = $this->mappingService->resolve($pid);
            // String keys so JSON stays an object (never a sparse array) for JS lookups.
            $projectSettings[(string) $pid] = [
                'ready' => $this->mappingService->isImportReady($pid),
                'enabled' => ! empty($resolved['enabled']),
                'format' => $resolved['format'] ?? null,
                'format_label' => RosterImportMappingService::formatLabels()[$resolved['format'] ?? ''] ?? ($resolved['format'] ?? ''),
                'min_hours_per_day' => $resolved['min_hours_per_day'] ?? 11,
                'settings' => $resolved,
            ];
        }

        $lastBatch = RosterImportBatch::query()->orderByDesc('id')->first();

        return view('attendance.roster_import.page', [
            'projects' => $projects,
            'preselected' => $preselected,
            'projectSettings' => $projectSettings,
            'lastBatch' => $lastBatch,
            'settingsUrl' => route('settings-panel.roster-import-settings.index', [
                'company_slug' => $request->route('company_slug'),
            ]),
            'rosterUrl' => route('attendance.roster', array_filter([
                'company_slug' => $request->route('company_slug'),
                'project_id' => $preselected[0] ?? null,
            ])),
            'sampleUrl' => route('attendance.roster_import.download_sample', [
                'company_slug' => $request->route('company_slug'),
                'project_id' => $preselected[0] ?? ($projects->first()->id ?? 0),
            ]),
        ]);
    }

    /**
     * Sample xlsx for the import page (attendance permission — not settings-panel admin gate).
     */
    public function downloadSample(Request $request)
    {
        if (! \App\Support\RoleFieldAccess::canAccessModule('attendance')) {
            abort(403, 'Unauthorized action.');
        }

        $projectId = (int) ($request->input('project_id', $request->query('project_id')) ?: 0);
        $settings = $projectId
            ? $this->mappingService->resolve($projectId)
            : RosterImportMappingService::defaultsForProject(null);

        return Excel::download(
            new RosterImportTemplateExport($settings, true),
            'roster-import-sample.xlsx'
        );
    }

    public function preview(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:51200',
            'project_ids' => 'required|array|min:1',
            'project_ids.*' => 'integer|exists:customers,id',
        ]);

        try {
            $preview = $this->importService->preview(
                $request->file('file'),
                array_map('intval', $request->input('project_ids', []))
            );
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Could not read the file. Upload a valid .xlsx, .xls, or .csv.',
            ], 422);
        }

        if (! $preview['ok']) {
            return response()->json($preview, 422);
        }

        return response()->json($preview);
    }

    public function start(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:51200',
            'project_ids' => 'required|array|min:1',
            'project_ids.*' => 'integer|exists:customers,id',
        ]);

        try {
            $result = $this->importService->import(
                $request->file('file'),
                array_map('intval', $request->input('project_ids', [])),
                auth()->id()
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Import failed: '.$e->getMessage()], 500);
        }

        $batch = $result['batch'];
        $projectCount = is_array($batch->project_ids) ? count($batch->project_ids) : 0;

        return response()->json([
            'ok' => true,
            'message' => sprintf(
                'Imported %d shifts across %d project(s). %d rows skipped — view errors.',
                $result['shifts_imported'],
                $projectCount,
                $result['skipped']
            ),
            'batch_id' => $batch->id,
            'shifts_imported' => $result['shifts_imported'],
            'errors_url' => route('attendance.roster_import.errors', [
                'company_slug' => $request->route('company_slug'),
                'batch_id' => $batch->id,
            ]),
        ]);
    }

    public function errors(Request $request)
    {
        $batchId = (int) $request->get('batch_id');
        $batch = $batchId
            ? RosterImportBatch::query()->findOrFail($batchId)
            : RosterImportBatch::query()->orderByDesc('id')->firstOrFail();

        $type = trim((string) $request->get('error_type', ''));
        $base = RosterImportError::query()->where('batch_id', $batch->id);
        if ($type !== '') {
            $base->where('error_type', $type);
        }

        $rawRows = (clone $base)->orderBy('row_number')->get([
            'row_number',
            'rider_id_raw',
            'date_raw',
            'error_type',
            'message',
        ]);
        $rawTotal = $rawRows->count();

        // One row per rider_id (+ error type): merge duplicate sheet rows in PHP
        // (avoids MariaDB quote / ONLY_FULL_GROUP_BY issues with selectRaw).
        $groupedMap = [];
        foreach ($rawRows as $row) {
            $riderKey = trim((string) ($row->rider_id_raw ?? ''));
            if ($riderKey === '') {
                $riderKey = '(blank)';
            }
            $typeKey = (string) ($row->error_type ?? '');
            $key = $riderKey."\0".$typeKey;
            if (! isset($groupedMap[$key])) {
                $groupedMap[$key] = (object) [
                    'rider_id_raw' => $riderKey,
                    'error_type' => $typeKey,
                    'message' => (string) ($row->message ?? ''),
                    'occurrences' => 0,
                    'first_row' => $row->row_number,
                    'last_row' => $row->row_number,
                    'date_count' => 0,
                    'date_min' => null,
                    'date_max' => null,
                    '_dates' => [],
                ];
            }
            $g = $groupedMap[$key];
            $g->occurrences++;
            $rn = $row->row_number;
            if ($rn !== null) {
                if ($g->first_row === null || $rn < $g->first_row) {
                    $g->first_row = $rn;
                }
                if ($g->last_row === null || $rn > $g->last_row) {
                    $g->last_row = $rn;
                }
            }
            $date = trim((string) ($row->date_raw ?? ''));
            if ($date !== '') {
                $g->_dates[$date] = true;
                if ($g->date_min === null || $date < $g->date_min) {
                    $g->date_min = $date;
                }
                if ($g->date_max === null || $date > $g->date_max) {
                    $g->date_max = $date;
                }
            }
            if ($g->message === '' && $row->message) {
                $g->message = (string) $row->message;
            }
        }

        $grouped = collect($groupedMap)
            ->map(function ($g) {
                $g->date_count = count($g->_dates);
                unset($g->_dates);

                return $g;
            })
            ->sortBy(fn ($row) => ((string) $row->rider_id_raw).'|'.((string) $row->error_type))
            ->values();

        $uniqueRiders = $grouped->pluck('rider_id_raw')->unique()->count();
        $page = max(1, (int) $request->get('page', 1));
        $perPage = 100;
        $errors = new LengthAwarePaginator(
            $grouped->forPage($page, $perPage)->values(),
            $grouped->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );

        return view('attendance.roster_import.errors', [
            'batch' => $batch,
            'errors' => $errors,
            'errorType' => $type,
            'rawTotal' => $rawTotal,
            'uniqueRiders' => (int) $uniqueRiders,
            'pageUrl' => route('attendance.roster_import.page', [
                'company_slug' => $request->route('company_slug'),
            ]),
        ]);
    }

    public function errorsExport(Request $request): StreamedResponse
    {
        $batchId = (int) $request->get('batch_id');
        $batch = RosterImportBatch::query()->findOrFail($batchId);
        $type = trim((string) $request->get('error_type', ''));

        $q = RosterImportError::query()->where('batch_id', $batch->id);
        if ($type !== '') {
            $q->where('error_type', $type);
        }

        $rawRows = $q->orderBy('row_number')->get([
            'row_number',
            'rider_id_raw',
            'date_raw',
            'error_type',
            'message',
        ]);

        $groupedMap = [];
        foreach ($rawRows as $row) {
            $riderKey = trim((string) ($row->rider_id_raw ?? ''));
            if ($riderKey === '') {
                $riderKey = '(blank)';
            }
            $typeKey = (string) ($row->error_type ?? '');
            $key = $riderKey."\0".$typeKey;
            if (! isset($groupedMap[$key])) {
                $groupedMap[$key] = (object) [
                    'rider_key' => $riderKey,
                    'error_type' => $typeKey,
                    'message' => (string) ($row->message ?? ''),
                    'occurrences' => 0,
                    'first_row' => $row->row_number,
                    'last_row' => $row->row_number,
                    'date_count' => 0,
                    'date_min' => null,
                    'date_max' => null,
                    '_dates' => [],
                ];
            }
            $g = $groupedMap[$key];
            $g->occurrences++;
            $rn = $row->row_number;
            if ($rn !== null) {
                if ($g->first_row === null || $rn < $g->first_row) {
                    $g->first_row = $rn;
                }
                if ($g->last_row === null || $rn > $g->last_row) {
                    $g->last_row = $rn;
                }
            }
            $date = trim((string) ($row->date_raw ?? ''));
            if ($date !== '') {
                $g->_dates[$date] = true;
                if ($g->date_min === null || $date < $g->date_min) {
                    $g->date_min = $date;
                }
                if ($g->date_max === null || $date > $g->date_max) {
                    $g->date_max = $date;
                }
            }
        }

        $rows = collect($groupedMap)
            ->map(function ($g) {
                $g->date_count = count($g->_dates);
                unset($g->_dates);

                return $g;
            })
            ->sortBy(fn ($row) => ((string) $row->rider_key).'|'.((string) $row->error_type))
            ->values();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [
                'rider_id',
                'error_type',
                'message',
                'occurrences',
                'first_row',
                'last_row',
                'date_count',
                'date_from',
                'date_to',
            ]);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->rider_key,
                    $r->error_type,
                    $r->message,
                    $r->occurrences,
                    $r->first_row,
                    $r->last_row,
                    $r->date_count,
                    $r->date_min,
                    $r->date_max,
                ]);
            }
            fclose($out);
        }, 'roster-import-errors-'.$batch->id.'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }
}
