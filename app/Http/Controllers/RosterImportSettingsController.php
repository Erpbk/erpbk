<?php

namespace App\Http\Controllers;

use App\Exports\RosterImportTemplateExport;
use App\Models\Customers;
use App\Services\Attendance\RosterImportMappingService;
use App\Services\Attendance\RosterImportParser;
use Flash;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class RosterImportSettingsController extends Controller
{
    public function __construct(
        private readonly RosterImportMappingService $mappingService,
        private readonly RosterImportParser $parser
    ) {
        $this->middleware('auth');
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if (! $user || (! $user->can('gn_settings') && ! $user->can('riders_attendance_view') && ! $user->can('riders_attendance_edit'))) {
            abort(403, 'Unauthorized action.');
        }
    }

    public function index(Request $request)
    {
        $this->authorizeManage();

        $projects = Customers::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $selectedProjectId = (int) ($request->get('project_id') ?: ($projects->first()->id ?? 0));
        if ($projects->isNotEmpty() && ! $projects->contains('id', $selectedProjectId)) {
            $selectedProjectId = (int) $projects->first()->id;
        }

        $resolved = $selectedProjectId
            ? $this->mappingService->resolve($selectedProjectId)
            : RosterImportMappingService::defaultsForProject(null);

        $importPageUrl = null;
        try {
            $importPageUrl = route('attendance.roster_import.page', [
                'company_slug' => $request->route('company_slug'),
                'project_id' => $selectedProjectId,
            ]);
        } catch (\Throwable) {
            $importPageUrl = null;
        }

        return view('settings.roster_import.index', [
            'projects' => $projects,
            'selectedProjectId' => $selectedProjectId,
            'settings' => $resolved,
            'fieldLabels' => RosterImportMappingService::fieldLabels(),
            'formatLabels' => RosterImportMappingService::formatLabels(),
            'dateFormatLabels' => RosterImportMappingService::dateFormatLabels(),
            'matchKeyLabels' => RosterImportMappingService::matchKeyLabels(),
            'importPageUrl' => $importPageUrl,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'project_id' => 'required|integer|exists:customers,id',
            'enabled' => 'sometimes|boolean',
            'format' => 'required|in:fleetvalue,keeta,custom',
            'header_rows_skip' => 'required|integer|min:0|max:10',
            'date_format' => 'required|string|max:32',
            'match_key' => 'required|in:rider_id,transporter_id,name',
            'column_map' => 'required|array',
            'column_map.*.col' => 'nullable|string|max:4',
            'column_map.*.heading' => 'nullable|string|max:255',
            'column_map.*.field' => 'nullable|string|max:64',
            'slot_rules' => 'sometimes|array',
            'accepted_statuses' => 'nullable',
            'merge_adjacent' => 'sometimes|boolean',
            'merge_same_zone_only' => 'sometimes|boolean',
            'max_shifts_per_day' => 'required|integer|min:1|max:48',
            'min_hours_per_day' => 'required|numeric|min:0|max:24',
            'overnight_mode' => 'required|in:keep_split,join',
            'existing_mode' => 'required|in:replace,add,skip',
            'missing_riders_mode' => 'required|in:leave,not_marked',
        ]);

        $statuses = $validated['accepted_statuses'] ?? ['Confirmed'];
        if (is_string($statuses)) {
            $statuses = array_filter(array_map('trim', explode(',', $statuses)));
        }

        $data = array_merge($validated, [
            'enabled' => $request->boolean('enabled', true),
            'merge_adjacent' => $request->boolean('merge_adjacent', true),
            'merge_same_zone_only' => $request->boolean('merge_same_zone_only', true),
            'accepted_statuses' => array_values($statuses),
        ]);

        $this->mappingService->save((int) $validated['project_id'], $data, auth()->id());

        Flash::success('Roster import settings saved for the selected project.');

        return redirect()->route('settings-panel.roster-import-settings.index', [
            'company_slug' => $request->route('company_slug'),
            'project_id' => (int) $validated['project_id'],
        ]);
    }

    public function reset(Request $request)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'project_id' => 'required|integer|exists:customers,id',
        ]);

        $this->mappingService->resetToDefault((int) $validated['project_id'], auth()->id());

        Flash::success('Roster import settings reset to defaults.');

        return redirect()->route('settings-panel.roster-import-settings.index', [
            'company_slug' => $request->route('company_slug'),
            'project_id' => (int) $validated['project_id'],
        ]);
    }

    public function copy(Request $request)
    {
        $this->authorizeManage();

        $validated = $request->validate([
            'from_project_id' => 'required|integer|exists:customers,id',
            'to_project_id' => 'required|integer|exists:customers,id|different:from_project_id',
        ]);

        $this->mappingService->copyFromProject(
            (int) $validated['from_project_id'],
            (int) $validated['to_project_id'],
            auth()->id()
        );

        Flash::success('Roster import settings copied.');

        return redirect()->route('settings-panel.roster-import-settings.index', [
            'company_slug' => $request->route('company_slug'),
            'project_id' => (int) $validated['to_project_id'],
        ]);
    }

    public function preview(Request $request)
    {
        $this->authorizeManage();

        $request->validate([
            'file' => 'required|file|max:20480',
            'project_id' => 'required|integer|exists:customers,id',
        ]);

        try {
            $settings = $this->mappingService->resolve((int) $request->input('project_id'));
            // Allow override of form values for unsaved preview
            foreach (['format', 'header_rows_skip', 'date_format', 'match_key'] as $key) {
                if ($request->filled($key)) {
                    $settings[$key] = $request->input($key);
                }
            }
            if ($request->filled('column_map')) {
                $settings['column_map'] = $this->mappingService->sanitizeColumnMap($request->input('column_map'));
            }

            $result = $this->parser->parse(
                $request->file('file'),
                $settings,
                [],
                [(int) $request->input('project_id')],
                50
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Could not read the Excel file. Please upload a valid .xlsx, .xls, or .csv file.',
            ], 422);
        }

        return response()->json([
            'rows' => array_slice($result['rows'], 0, 50),
            'errors' => $result['errors'],
            'meta' => $result['meta'],
        ]);
    }

    public function exportTemplate(Request $request)
    {
        $this->authorizeManage();

        $projectId = (int) ($request->input('project_id', $request->get('project_id')) ?: 0);
        $settings = $projectId ? $this->mappingService->resolve($projectId) : RosterImportMappingService::defaultsForProject(null);

        return Excel::download(
            new RosterImportTemplateExport($settings, false),
            'roster-import-template.xlsx'
        );
    }

    public function downloadSample(Request $request)
    {
        $this->authorizeManage();

        $projectId = (int) ($request->input('project_id', $request->get('project_id')) ?: 0);
        $settings = $projectId ? $this->mappingService->resolve($projectId) : RosterImportMappingService::defaultsForProject(null);

        return Excel::download(
            new RosterImportTemplateExport($settings, true),
            'roster-import-sample.xlsx'
        );
    }
}
