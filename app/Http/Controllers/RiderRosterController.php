<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Riders;
use App\Services\Attendance\RiderRosterService;
use App\Support\ExcelDate;
use App\Support\ExcelSlashDateFormat;
use App\Support\CompanyGlobalPreferences;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class RiderRosterController extends Controller
{
    public function __construct(
        private RiderRosterService $roster
    ) {
        $this->middleware('auth');
        $this->middleware('permission:riders_attendance_view')->only(['index', 'export']);
        $this->middleware('permission:riders_attendance_create|riders_attendance_edit')->only([
            'updateCell',
            'updateWeekOff',
            'toggleFavourite',
            'import',
            'importTemplate',
        ]);
    }

    public function index(Request $request)
    {
        if (! \App\Support\RoleFieldAccess::canAccessModule('attendance')) {
            abort(403, 'Unauthorized action.');
        }

        ['projects' => $projects] = $this->riderFilterOptions();

        $projectId = $request->filled('project_id') ? (int) $request->get('project_id') : null;
        if (! $projectId && $projects->isNotEmpty()) {
            $projectId = (int) $projects->first()->id;
        }

        $rawDate = trim((string) $request->get('date', ''));
        if ($rawDate === '') {
            $rawDate = now()->format('Y-m-d');
        } elseif (preg_match('/^\d{4}-\d{2}$/', $rawDate)) {
            $rawDate .= '-01';
        }
        $date = Carbon::parse($rawDate);

        $viewMode = $request->get('view_mode', 'week') ?: 'week';
        if (! in_array($viewMode, ['week', 'ten_days', 'month'], true)) {
            $viewMode = 'week';
        }
        $viewStart = max(1, (int) $request->get('view_start', 1));

        $monthStart = $date->copy()->startOfMonth();
        $monthEnd = $date->copy()->endOfMonth();

        // Wide buffer so previous/next week arrows can move across many months without dying at the edge.
        $rangeStart = $monthStart->copy()->subMonths(6)->startOfMonth();
        $rangeEnd = $monthEnd->copy()->addMonths(4)->endOfMonth();

        $allRiders = $projectId
            ? $this->roster->projectRiders($projectId)
            : collect();

        $activeRiders = $allRiders->filter(fn(Riders $r) => $this->roster->isRiderActive($r))->values();
        $riderIds = $activeRiders->pluck('id')->map(fn($id) => (int) $id)->all();

        $settings = $projectId
            ? $this->roster->settingsMap($projectId, $riderIds)
            : [];
        $cells = $projectId
            ? $this->roster->cellsMap($projectId, $riderIds, $rangeStart, $rangeEnd)
            : [];
        $orders = $this->roster->ordersMap($riderIds, $rangeStart, $rangeEnd);
        $favourites = ($projectId && Auth::id())
            ? $this->roster->favouriteRiderIds((int) Auth::id(), $projectId)
            : [];

        $rosterCounts = $this->roster->rosterCountsByProject(
            $projects->pluck('id')->map(fn($id) => (int) $id)->all()
        );

        $projectName = $projectId
            ? (string) ($projects->firstWhere('id', $projectId)->name ?? 'Project')
            : 'Roster';

        $maxOff = $this->roster->maxOff($activeRiders);
        $online = max(0, $activeRiders->count() - $maxOff);

        $payloadRiders = $activeRiders->map(function (Riders $r) use ($settings, $cells, $orders, $favourites) {
            $status = Riders::currentStatusDisplay($r);
            $imageName = trim((string) ($r->image_name ?? ''));
            $photoUrl = ($imageName !== '' && ! in_array(strtolower($imageName), ['default.png', 'default.jpg'], true))
                ? (storage_url('profile/' . $imageName) ?: null)
                : null;

            return [
                'id' => (int) $r->id,
                'name' => (string) $r->name,
                'rider_id' => (string) ($r->rider_id ?? ''),
                'active' => true,
                'status_label' => $status['label'] ?? 'Active',
                'fleet_supervisor' => trim((string) ($r->fleet_supervisor ?? '')),
                'photo' => $photoUrl,
                'profile_url' => safe_route('riders.show', ['rider' => $r->id], 'riders/' . $r->id),
                'week_off_day' => $settings[(int) $r->id]['week_off_day'] ?? null,
                'break_time' => $settings[(int) $r->id]['break_time'] ?? null,
                'cells' => $cells[(int) $r->id] ?? [],
                'orders' => $orders[(int) $r->id] ?? [],
                'favourite' => in_array((int) $r->id, $favourites, true),
            ];
        })->values();

        $fleetSupervisors = $payloadRiders
            ->pluck('fleet_supervisor')
            ->filter()
            ->unique()
            ->sort()
            ->values();

        $projectsPayload = $projects->map(function ($p) use ($rosterCounts, $allRiders, $projectId) {
            $countRiders = $projectId && (int) $p->id === (int) $projectId
                ? $allRiders->filter(fn(Riders $r) => $this->roster->isRiderActive($r))->count()
                : null;

            return [
                'id' => (int) $p->id,
                'name' => (string) $p->name,
                'has_roster' => ((int) ($rosterCounts[(int) $p->id] ?? 0)) > 0,
                'rider_count' => $countRiders,
            ];
        })->values();

        $todayKey = now()->format('Y-m-d');
        $projectAttendanceCards = $this->buildProjectAttendanceCards($projects, $projectId, $todayKey);

        $boot = [
            'project_id' => $projectId,
            'project_name' => $projectName,
            'projects' => $projectsPayload,
            'date' => $date->format('Y-m-d'),
            'today' => $todayKey,
            'view_mode' => $viewMode,
            'view_start' => $viewStart,
            'range_start' => $rangeStart->format('Y-m-d'),
            'range_end' => $rangeEnd->format('Y-m-d'),
            'month_start' => $monthStart->format('Y-m-d'),
            'month_end' => $monthEnd->format('Y-m-d'),
            'max_off' => $maxOff,
            'online' => $online,
            'active_count' => $activeRiders->count(),
            'has_roster_data' => $projectId ? $this->roster->projectHasRoster($projectId) : false,
            'station' => '',
            'values' => $this->roster->allowedValues(),
            'weekdays' => RiderRosterService::WEEKDAYS,
            'riders' => $payloadRiders,
            'fleet_supervisors' => $fleetSupervisors,
            'urls' => [
                'page' => route('attendance.roster'),
                'cell' => route('attendance.roster.cell'),
                'weekOff' => route('attendance.roster.weekOff'),
                'favourite' => route('attendance.roster.favourite'),
                'import' => route('attendance.roster.import'),
                'importTemplate' => route('attendance.roster.import.template', array_filter([
                    'project_id' => $projectId,
                ])),
                'export' => route('attendance.roster.export', array_filter([
                    'project_id' => $projectId,
                    'date' => $date->format('Y-m-d'),
                ])),
                'summary' => route('attendance.summary', ['user_type' => 'rider']),
                'report' => route('attendance.index', ['ref_type' => 'rider']),
            ],
            'csrf' => csrf_token(),
            'can_import' => auth()->user()
                && (auth()->user()->can('riders_attendance_create') || auth()->user()->can('riders_attendance_edit')),
        ];

        return view('attendance.roster', [
            'userType' => 'rider',
            'projectId' => $projectId,
            'projectName' => $projectName,
            'projects' => $projects,
            'projectAttendanceCards' => $projectAttendanceCards,
            'fleetSupervisors' => $fleetSupervisors,
            'date' => $date,
            'viewMode' => $viewMode,
            'boot' => $boot,
            'rosterExportUrl' => route('attendance.roster.export', array_filter([
                'project_id' => $projectId,
                'date' => $date->format('Y-m-d'),
            ])),
        ]);
    }

    public function export(Request $request)
    {
        if (! \App\Support\RoleFieldAccess::canAccessModule('attendance')) {
            abort(403, 'Unauthorized action.');
        }

        $projectId = $request->filled('project_id') ? (int) $request->get('project_id') : null;
        if (! $projectId) {
            return redirect()
                ->route('attendance.roster')
                ->with('error', 'Select a project before exporting the roster.');
        }

        $rawDate = trim((string) $request->get('date', ''));
        if ($rawDate === '') {
            $rawDate = now()->format('Y-m-d');
        } elseif (preg_match('/^\d{4}-\d{2}$/', $rawDate)) {
            $rawDate .= '-01';
        }
        $date = Carbon::parse($rawDate);
        $monthStart = $date->copy()->startOfMonth();
        $monthEnd = $date->copy()->endOfMonth();

        $riders = $this->roster->projectRiders($projectId)
            ->filter(fn(Riders $r) => $this->roster->isRiderActive($r))
            ->values();
        $riderIds = $riders->pluck('id')->map(fn($id) => (int) $id)->all();
        $settings = $this->roster->settingsMap($projectId, $riderIds);
        $cells = $this->roster->cellsMap($projectId, $riderIds, $monthStart, $monthEnd);

        $projectName = (string) (company_table('customers')->where('id', $projectId)->value('name') ?: 'project');
        $safeName = preg_replace('/[^A-Za-z0-9_-]+/', '-', strtolower($projectName)) ?: 'project';
        $filename = 'roster-' . $safeName . '-' . $date->format('Y-m') . '.csv';
        $phpDateFormat = CompanyGlobalPreferences::phpDateFormat();

        return response()->streamDownload(function () use ($riders, $settings, $cells, $monthStart, $monthEnd, $phpDateFormat) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, ['Date', 'Rider Name', 'Transporter ID', 'Status', 'Break Time', 'Week Off Day', 'Shift / Status']);

            $cursor = $monthStart->copy();
            while ($cursor->lte($monthEnd)) {
                $ymd = $cursor->format('Y-m-d');
                $displayDate = $cursor->format($phpDateFormat);
                foreach ($riders as $rider) {
                    $riderId = (int) $rider->id;
                    $value = $cells[$riderId][$ymd] ?? null;
                    if ($value === null || $value === '') {
                        continue;
                    }
                    $setting = $settings[$riderId] ?? ['week_off_day' => null, 'break_time' => null];
                    fputcsv($handle, [
                        $displayDate,
                        (string) $rider->name,
                        (string) ($rider->rider_id ?? ''),
                        'Active',
                        (string) ($setting['break_time'] ?? ''),
                        (string) ($setting['week_off_day'] ?? ''),
                        (string) $value,
                    ]);
                }
                $cursor->addDay();
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  \Illuminate\Support\Collection  $projects
     * @return \Illuminate\Support\Collection<int, array{id:int,name:string,present:int,absent:int,sel:bool}>
     */
    private function buildProjectAttendanceCards($projects, ?int $projectId, string $todayKey)
    {
        $cardRiders = $this->roster->projectRiders(null);
        if ($cardRiders->isEmpty() || $projects->isEmpty()) {
            return collect();
        }

        $todayAttByRider = Attendance::where('ref_type', 'rider')
            ->whereDate('date', $todayKey)
            ->whereIn('ref_id', $cardRiders->pluck('id'))
            ->get(['ref_id', 'status'])
            ->keyBy('ref_id');

        $projectNames = $projects->keyBy('id');

        return $cardRiders
            ->groupBy(fn($rider) => (int) ($rider->customer_id ?: 0))
            ->map(function ($group, $customerId) use ($todayAttByRider, $projectNames, $projectId) {
                $customerId = (int) $customerId;
                if ($customerId <= 0 || ! $projectNames->has($customerId)) {
                    return null;
                }

                $present = 0;
                $absent = 0;
                foreach ($group as $rider) {
                    $status = $todayAttByRider[$rider->id]->status ?? null;
                    if (in_array($status, ['present', 'late', 'half day'], true)) {
                        $present++;
                    } elseif ($status === 'absent') {
                        $absent++;
                    }
                }

                return [
                    'id' => $customerId,
                    'name' => (string) $projectNames[$customerId]->name,
                    'present' => $present,
                    'absent' => $absent,
                    'sel' => $projectId !== null && (int) $projectId === $customerId,
                ];
            })
            ->filter()
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    public function updateCell(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|integer',
            'rider_id' => 'required|integer',
            'date' => 'required|date',
            'value' => 'nullable|string|max:64',
            'range_end' => 'nullable|date',
        ]);

        $this->assertRiderInProject((int) $data['project_id'], (int) $data['rider_id']);

        $rangeEnd = Carbon::parse($data['range_end'] ?? Carbon::parse($data['date'])->endOfMonth()->addDays(45));

        try {
            $result = $this->roster->setCell(
                (int) $data['project_id'],
                (int) $data['rider_id'],
                $data['date'],
                $data['value'] ?? null,
                $rangeEnd
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true] + $result);
    }

    public function updateWeekOff(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|integer',
            'rider_id' => 'required|integer',
            'week_off_day' => 'nullable|string|max:16',
            'from_date' => 'nullable|date',
            'range_end' => 'nullable|date',
        ]);

        $this->assertRiderInProject((int) $data['project_id'], (int) $data['rider_id']);

        $from = Carbon::parse($data['from_date'] ?? now()->addDay()->format('Y-m-d'))->startOfDay();
        $rangeEnd = Carbon::parse($data['range_end'] ?? $from->copy()->endOfMonth()->addDays(45));

        try {
            $result = $this->roster->setWeekOffDay(
                (int) $data['project_id'],
                (int) $data['rider_id'],
                $data['week_off_day'] ?? null,
                $from,
                $rangeEnd
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json(['success' => true] + $result);
    }

    public function toggleFavourite(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|integer',
            'rider_id' => 'required|integer',
        ]);

        $this->assertRiderInProject((int) $data['project_id'], (int) $data['rider_id']);

        $on = $this->roster->toggleFavourite(
            (int) Auth::id(),
            (int) $data['project_id'],
            (int) $data['rider_id']
        );

        return response()->json(['success' => true, 'favourite' => $on]);
    }

    public function import(Request $request)
    {
        if ($request->isMethod('get')) {
            return redirect()->route('attendance.roster', array_filter([
                'project_id' => $request->get('project_id'),
                'import' => 1,
            ]));
        }

        $request->validate([
            'file' => 'required|file|mimes:csv,txt,xlsx,xls|max:10240',
            'project_id' => 'required|integer',
        ]);

        $projectId = (int) $request->input('project_id');
        $path = $request->file('file')->getRealPath();
        $ext = strtolower($request->file('file')->getClientOriginalExtension());

        $rows = [];
        if (in_array($ext, ['xlsx', 'xls'], true)) {
            if (class_exists(\Maatwebsite\Excel\Facades\Excel::class)) {
                $import = new class implements \Maatwebsite\Excel\Concerns\ToArray {
                    public function array(array $array) {}
                };
                $sheet = \Maatwebsite\Excel\Facades\Excel::toArray($import, $request->file('file'));
                $rows = $sheet[0] ?? [];
            } else {
                return back()->with('error', 'Please upload a CSV file for roster import.');
            }
        } else {
            $handle = fopen($path, 'r');
            if ($handle === false) {
                return back()->with('error', 'Unable to read uploaded file.');
            }
            while (($row = fgetcsv($handle)) !== false) {
                $rows[] = $row;
            }
            fclose($handle);
        }

        if ($rows === []) {
            return back()->with('error', 'Import file is empty.');
        }

        $header = array_map(fn($h) => strtolower(trim((string) $h)), array_shift($rows) ?: []);
        $col = function (array $aliases) use ($header): ?int {
            foreach ($aliases as $alias) {
                $i = array_search($alias, $header, true);
                if ($i !== false) {
                    return (int) $i;
                }
            }

            return null;
        };

        // Date, Rider Name, Transporter ID, Status, Break Time, Week Off Day, Shift / Status
        $iDate = $col(['date']);
        $iName = $col(['rider name', 'name', 'rider']);
        $iTid = $col(['transporter id', 'transporter_id', 'rider_id', 'rider id']);
        $iBreak = $col(['break time', 'break_time', 'break']);
        $iWo = $col(['week off day', 'week_off_day', 'off day', 'week off']);
        $iShift = $col(['shift / status', 'shift/status', 'shift', 'status', 'value']);

        $phpDateFormat = CompanyGlobalPreferences::phpDateFormat();
        $slashOrder = str_starts_with($phpDateFormat, 'm')
            ? ExcelSlashDateFormat::ORDER_MDY
            : ExcelSlashDateFormat::ORDER_DMY;

        $imported = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            if (! is_array($row) || count(array_filter($row, fn($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }

            $name = $iName !== null ? trim((string) ($row[$iName] ?? '')) : '';
            $tid = $iTid !== null ? trim((string) ($row[$iTid] ?? '')) : '';
            $dateRaw = $iDate !== null ? trim((string) ($row[$iDate] ?? '')) : '';
            $break = $iBreak !== null ? trim((string) ($row[$iBreak] ?? '')) : null;
            $wo = $iWo !== null ? trim((string) ($row[$iWo] ?? '')) : null;
            $shift = $iShift !== null ? trim((string) ($row[$iShift] ?? '')) : null;

            if ($name === '' && $tid === '') {
                $skipped++;
                continue;
            }

            $riderQuery = Riders::query()->where('customer_id', $projectId);
            $rider = null;
            if ($tid !== '') {
                $rider = (clone $riderQuery)->where('rider_id', $tid)->first();
            }
            if (! $rider && $name !== '') {
                $rider = (clone $riderQuery)->where('name', $name)->first();
            }
            if (! $rider && $tid !== '') {
                $rider = Riders::query()->where('rider_id', $tid)->first();
            }
            if (! $rider && $name !== '') {
                $rider = Riders::query()->where('name', $name)->first();
            }

            if (! $rider) {
                $skipped++;
                continue;
            }

            $parsedDate = null;
            if ($dateRaw !== '') {
                $parsedDate = ExcelDate::parse($dateRaw, $slashOrder);
                if (! $parsedDate) {
                    try {
                        $parsedDate = Carbon::createFromFormat($phpDateFormat, $dateRaw);
                    } catch (\Throwable $e) {
                        $parsedDate = null;
                    }
                }
                if (! $parsedDate) {
                    try {
                        $parsedDate = Carbon::parse($dateRaw);
                    } catch (\Throwable $e) {
                        $parsedDate = null;
                    }
                }
            }

            $ok = $this->roster->importRow(
                $projectId,
                $rider,
                $parsedDate,
                $shift !== '' ? $shift : null,
                $wo !== '' ? $wo : null,
                $break !== '' ? $break : null
            );

            if ($ok) {
                $imported++;
            } else {
                $skipped++;
            }
        }

        $message = "Imported {$imported} roster row(s). Skipped {$skipped}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'imported' => $imported,
                'skipped' => $skipped,
                'redirect' => route('attendance.roster', ['project_id' => $projectId]),
            ]);
        }

        return redirect()
            ->route('attendance.roster', ['project_id' => $projectId])
            ->with('success', $message);
    }

    public function importTemplate(Request $request)
    {
        $projectId = (int) $request->get('project_id');
        $phpDateFormat = CompanyGlobalPreferences::phpDateFormat();
        $today = now()->format($phpDateFormat);

        $riders = $projectId
            ? $this->roster->projectRiders($projectId)->take(5)
            : collect();

        $lines = [];
        $lines[] = ['Date', 'Rider Name', 'Transporter ID', 'Status', 'Break Time', 'Week Off Day', 'Shift / Status'];
        if ($riders->isEmpty()) {
            $lines[] = [$today, 'Sample Rider', 'SAMPLEID', 'Active', '8 to 9pm', 'Wednesday', '3:00 PM'];
        } else {
            foreach ($riders as $r) {
                $lines[] = [
                    $today,
                    $r->name,
                    $r->rider_id,
                    'Active',
                    '',
                    '',
                    '3:00 PM',
                ];
            }
        }

        $csv = '';
        foreach ($lines as $line) {
            $csv .= collect($line)->map(function ($v) {
                $v = (string) $v;
                if (str_contains($v, ',') || str_contains($v, '"')) {
                    return '"' . str_replace('"', '""', $v) . '"';
                }

                return $v;
            })->implode(',') . "\n";
        }

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="roster-import-template.csv"',
        ]);
    }

    private function assertRiderInProject(int $projectId, int $riderId): void
    {
        $ok = Riders::query()
            ->where('id', $riderId)
            ->where('customer_id', $projectId)
            ->exists();

        if (! $ok) {
            // Allow update if rider exists (imported before project reassignment)
            if (! Riders::query()->where('id', $riderId)->exists()) {
                abort(404, 'Rider not found.');
            }
        }
    }

    /**
     * @return array{projects: \Illuminate\Support\Collection}
     */
    private function riderFilterOptions(): array
    {
        $projectIds = company_table('riders')
            ->whereNotNull('customer_id')
            ->where('customer_id', '!=', '')
            ->pluck('customer_id')
            ->unique()
            ->filter()
            ->values();

        return [
            'projects' => company_table('customers')
                ->whereIn('id', $projectIds)
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }
}
