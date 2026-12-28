@extends('riders.view')

@section('page_content')

@php
$allowedTabs = ['status', 'sim', 'bike', 'fuel', 'inventory'];
$activeTab = $activeTab ?? (in_array(request('tab'), $allowedTabs, true) ? request('tab') : 'status');
$fuelCardsById = $fuelCardsById ?? collect();
$historyBikesById = $historyBikesById ?? collect();
$historyBikesByNumber = $historyBikesByNumber ?? collect();
$historyStats = [];
if ($statusHistories !== null) {
$historyStats[] = ['value' => (int) ($statusChangeCount ?? 0), 'label' => 'Status changes', 'color' => '#8B5CF6', 'tab' => 'status', 'tab_id' => 'rider-status-history-tab'];
}
if ($simHistories !== null) {
$historyStats[] = ['value' => (int) ($simHistoryCount ?? 0), 'label' => 'SIM', 'color' => '#0891B2', 'tab' => 'sim', 'tab_id' => 'rider-sim-history-tab'];
}
if ($bikeHistories !== null) {
$historyStats[] = ['value' => (int) ($bikeHistoryCount ?? 0), 'label' => 'Bike', 'color' => '#3B82F6', 'tab' => 'bike', 'tab_id' => 'rider-bike-history-tab'];
}
if ($fuelHistories !== null) {
$historyStats[] = ['value' => (int) ($fuelHistoryCount ?? 0), 'label' => 'Fuel', 'color' => '#D97706', 'tab' => 'fuel', 'tab_id' => 'rider-fuel-history-tab'];
}
if ($inventoryHistories !== null) {
$historyStats[] = ['value' => (int) ($inventoryHistoryCount ?? 0), 'label' => 'Inventory', 'color' => '#059669', 'tab' => 'inventory', 'tab_id' => 'rider-inventory-history-tab'];
}

$companyModel = view()->shared('currentCompany') ?? null;
$printCompanyName = trim((string) (
$companyModel->name
?? \App\Helpers\Common::getSetting('company_name')
?? config('app.name')
?? 'Company'
));
$printCompanyTrn = trim((string) (\App\Helpers\Common::getSetting('vat_number') ?? $companyModel->ntn_number ?? ''));
$printCompanyTel = trim((string) (\App\Helpers\Common::getSetting('company_phone') ?? ''));
$printCompanyEmail = trim((string) (\App\Helpers\Common::getSetting('company_email') ?? ''));
$printCompanyAddr = trim((string) (\App\Helpers\Common::getSetting('company_address') ?? ''));
$printRiderName = trim((string) ($riders->name ?? ''));
$printRiderCode = trim((string) ($riders->rider_id ?? $riders->id ?? ''));
$printProject = trim((string) (optional($riders->customer)->name ?? '—'));
$assignedBike = method_exists($riders, 'bikes')
? $riders->bikes()->orderByDesc('id')->first()
: null;
$printBike = trim((string) (
optional($assignedBike)->plate
?: (optional($assignedBike)->bike_code ?: ($riders->bike_number ?? '—'))
));
$printNationality = '—';
if (!empty($riders->nationality_name)) {
$printNationality = trim((string) $riders->nationality_name);
} elseif (!empty($riders->nationality)) {
$printNationality = trim((string) (company_table('countries')->where('id', $riders->nationality)->value('name') ?? '—'));
}
$printDoj = !empty($riders->doj) ? \App\Helpers\General::DateFormat($riders->doj) : '—';
$printPhone = trim((string) ($riders->personal_contact ?? $riders->company_contact ?? '—'));
$printCounts = [
'status' => (int) ($statusChangeCount ?? 0),
'sim' => (int) ($simHistoryCount ?? 0),
'bike' => (int) ($bikeHistoryCount ?? 0),
'fuel' => (int) ($fuelHistoryCount ?? 0),
'inventory' => (int) ($inventoryHistoryCount ?? 0),
];
$printLabels = [
'status' => 'Status changes',
'sim' => 'SIM',
'bike' => 'Bike',
'fuel' => 'Fuel',
'inventory' => 'Inventory',
];
$printCompanyLogo = trim((string) ($companyLogoUrl ?? ''));
if ($printCompanyLogo === '' && !empty($companyModel?->logo)) {
$printCompanyLogo = \App\Support\PublicStorageDisk::url($companyModel->logo) ?: storage_url($companyModel->logo);
}
$printCompanyBrand = trim((string) (\App\Helpers\Common::getSetting('company_short_name') ?? ''));
if ($printCompanyBrand === '') {
$printCompanyBrand = explode(' ', $printCompanyName)[0] ?: 'Company';
}
$historyPrintMeta = [
'company' => [
'name' => $printCompanyName,
'brand' => $printCompanyBrand,
'tagline' => trim((string) (\App\Helpers\Common::getSetting('company_tagline') ?? 'FAST DELIVERY')),
'logo' => $printCompanyLogo,
'trn' => $printCompanyTrn,
'tel' => $printCompanyTel,
'email' => $printCompanyEmail,
'address' => $printCompanyAddr,
],
'rider' => [
'name' => $printRiderName,
'id' => $printRiderCode,
'project' => $printProject !== '' ? $printProject : '—',
'bike' => $printBike !== '' ? $printBike : '—',
'nationality' => $printNationality !== '' ? $printNationality : '—',
'doj' => $printDoj,
'phone' => $printPhone !== '' ? $printPhone : '—',
],
'counts' => $printCounts,
'labels' => $printLabels,
'issued' => now()->format('d-M-Y'),
];
@endphp
<div class="card card-action rider-mcard mb-6">
  <div class="rider-mhdr">
    <div class="rider-hic"><i class="ti ti-history"></i></div>
    <div class="rider-htt">
      <b>Rider History</b>
      <span>Project, SIM, bike, fuel &amp; inventory changes</span>
    </div>
    @if(!empty($historyStats))
    <div class="rider-stats">
      @foreach($historyStats as $stat)
      <button
        type="button"
        class="rider-stat rider-stat-link"
        style="--c: {{ $stat['color'] }}"
        data-history-tab="{{ $stat['tab_id'] }}"
        title="Open {{ $stat['label'] }}">
        <b>{{ $stat['value'] }}</b>
        <em>{{ $stat['label'] }}</em>
      </button>
      @endforeach
    </div>
    @endif
  </div>
  <ul class="nav nav-tabs rider-subtabs flex-nowrap overflow-auto" role="tablist"
    id="rider-history-subtabs"
    data-print-meta='@json($historyPrintMeta)'
    data-rider-name="{{ $printRiderName }}"
    data-rider-id="{{ $printRiderCode }}">
    <li class="nav-item" role="presentation">
      <button class="nav-link {{ $activeTab === 'status' ? 'active' : '' }}" id="rider-status-history-tab" data-bs-toggle="tab"
        data-bs-target="#rider-status-history-pane" type="button" role="tab"
        aria-controls="rider-status-history-pane" aria-selected="{{ $activeTab === 'status' ? 'true' : 'false' }}">
        <i class="ti ti-user-check me-1"></i>Status
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link {{ $activeTab === 'sim' ? 'active' : '' }}" id="rider-sim-history-tab" data-bs-toggle="tab"
        data-bs-target="#rider-sim-history-pane" type="button" role="tab"
        aria-controls="rider-sim-history-pane" aria-selected="{{ $activeTab === 'sim' ? 'true' : 'false' }}">
        <i class="ti ti-device-mobile me-1"></i>SIM
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link {{ $activeTab === 'bike' ? 'active' : '' }}" id="rider-bike-history-tab" data-bs-toggle="tab"
        data-bs-target="#rider-bike-history-pane" type="button" role="tab"
        aria-controls="rider-bike-history-pane" aria-selected="{{ $activeTab === 'bike' ? 'true' : 'false' }}">
        <i class="ti ti-motorbike me-1"></i>Bike
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link {{ $activeTab === 'fuel' ? 'active' : '' }}" id="rider-fuel-history-tab" data-bs-toggle="tab"
        data-bs-target="#rider-fuel-history-pane" type="button" role="tab"
        aria-controls="rider-fuel-history-pane" aria-selected="{{ $activeTab === 'fuel' ? 'true' : 'false' }}">
        <i class="ti ti-gas-station me-1"></i>Fuel
      </button>
    </li>
    <li class="nav-item" role="presentation">
      <button class="nav-link {{ $activeTab === 'inventory' ? 'active' : '' }}" id="rider-inventory-history-tab" data-bs-toggle="tab"
        data-bs-target="#rider-inventory-history-pane" type="button" role="tab"
        aria-controls="rider-inventory-history-pane" aria-selected="{{ $activeTab === 'inventory' ? 'true' : 'false' }}">
        <i class="ti ti-package me-1"></i>Inventory
      </button>
    </li>
    <li class="nav-item rider-subtabs-acts ms-auto" role="presentation">
      <button type="button" class="rider-btn" id="rider-history-print" title="Print current history tab">
        <i class="ti ti-printer"></i>Print
      </button>
      <button type="button" class="rider-btn" id="rider-history-pdf" title="Save current history tab as PDF">
        <i class="fas fa-file-pdf"></i>PDF
      </button>
    </li>
  </ul>
  <div class="card-body rider-mbody">
    <div class="tab-content p-0">
      {{-- Status history --}}
      <div class="tab-pane fade {{ $activeTab === 'status' ? 'show active' : '' }}" id="rider-status-history-pane" role="tabpanel"
        aria-labelledby="rider-status-history-tab">
        @if($statusHistories === null)
        <p class="text-muted mb-0">The rider history table is not available yet. Run database migrations to enable this feature.</p>
        @elseif($statusHistories->isEmpty())
        <p class="text-muted mb-0">No status history yet. Project moves, bike assignments, fleet supervisor changes, and employment status updates will appear here.</p>
        @else
        <div class="rider-tw table-responsive">
          <table class="table table-striped align-middle mb-0 rider-history-table">
            <thead>
              <tr>
                <th class="nosort" style="width: 50px;">#</th>
                <th class="sorting" data-sort="date" tabindex="0">Date<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Project<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Branch<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Bike number<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Fleet supervisor<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">User<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Details<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Status<span class="ar">⇅</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($statusHistories as $row)
              @php
              $meta = is_array($row->meta) ? $row->meta : [];
              $performedByName = $row->creator->name ?? '—';
              $projectName = $row->customer->name ?? ($meta['new_project_name'] ?? ($meta['old_project_name'] ?? '—'));
              $employmentStatus = $meta['employment_status'] ?? null;
              if ($employmentStatus === null && $row->event_type === 'status_change') {
              $employmentStatus = $meta['new_employment_status'] ?? null;
              }
              $displayLabel = trim((string) (
              $meta['new_display_status']
              ?? $meta['display_status']
              ?? ($meta['rider_status_option_label'] ?? '')
              ));
              if ($displayLabel === '' && !empty($meta['card_id']) && !empty($meta['on'])) {
              $displayLabel = \App\Services\Rider\RiderEmploymentStatusService::displayLabelForCardId((string) $meta['card_id']);
              }
              // Never treat raw card ids as display labels.
              $cardIds = \App\Services\Rider\RiderEmploymentStatusService::PROFILE_CARD_IDS;
              if ($displayLabel !== '' && in_array($displayLabel, $cardIds, true)) {
              $displayLabel = \App\Services\Rider\RiderEmploymentStatusService::displayLabelForCardId($displayLabel);
              }
              $historyStatus = trim((string) ($row->history_status ?? ''));
              $historyLower = strtolower($historyStatus);
              if ($displayLabel === '' && $historyStatus !== '') {
              if (in_array($historyLower, $cardIds, true)) {
              $displayLabel = \App\Services\Rider\RiderEmploymentStatusService::displayLabelForCardId($historyLower);
              } elseif ($historyLower === 'joining') {
              $displayLabel = 'active';
              } elseif (in_array($historyLower, ['return', 'theft', 'total loss', 'impound'], true)) {
              $displayLabel = 'inactive';
              } else {
              $displayLabel = $historyStatus;
              }
              }
              $detailsText = trim((string) ($row->details ?? ''));
              $titleText = trim((string) ($row->title ?? ''));
              if ($row->event_type === 'status_change') {
              $prevDisplay = trim((string) ($meta['previous_display_status'] ?? ''));
              $nextDisplay = trim((string) ($meta['new_display_status'] ?? ($meta['display_status'] ?? '')));
              if ($prevDisplay !== '' && in_array($prevDisplay, $cardIds, true)) {
              $prevDisplay = \App\Services\Rider\RiderEmploymentStatusService::displayLabelForCardId($prevDisplay);
              }
              if ($nextDisplay !== '' && in_array($nextDisplay, $cardIds, true)) {
              $nextDisplay = \App\Services\Rider\RiderEmploymentStatusService::displayLabelForCardId($nextDisplay);
              }
              // Prefer a plain "Changed from X to Y" line (also rewrites legacy "X → Y" details).
              $transition = '';
              if ($prevDisplay !== '' && $nextDisplay !== '' && strcasecmp($prevDisplay, $nextDisplay) !== 0) {
              $transition = 'Changed from ' . $prevDisplay . ' to ' . $nextDisplay;
              } elseif ($nextDisplay !== '' && $prevDisplay === '') {
              $transition = 'Set to ' . $nextDisplay;
              } elseif (preg_match('/^(.+?)\s*→\s*(.+)$/u', $detailsText, $m)) {
              $transition = 'Changed from ' . trim($m[1]) . ' to ' . trim($m[2]);
              } elseif (preg_match('/^Changed from\s+(.+?)\s+to\s+(.+)$/iu', $detailsText, $m)) {
              $transition = 'Changed from ' . trim($m[1]) . ' to ' . trim($m[2]);
              }
              // Keep extra notes (project fold, rider note) that are not the transition itself.
              $extraNotes = $detailsText;
              if ($extraNotes !== '') {
              $extraNotes = preg_replace('/^Status set:\s*[^—]+—\s*/iu', '', $extraNotes);
              $extraNotes = preg_replace('/^(.+?)\s*→\s*(.+?)(?:\s*—\s*|$)/u', '', $extraNotes);
              $extraNotes = preg_replace('/^Changed from\s+.+?\s+to\s+.+?(?:\s*—\s*|$)/iu', '', $extraNotes);
              $extraNotes = preg_replace('/^Set to\s+.+?(?:\s*—\s*|$)/iu', '', $extraNotes);
              $extraNotes = trim((string) $extraNotes, " \t\n\r\0\x0B—-");
              }
              if ($transition !== '') {
              $detailsText = $extraNotes !== '' ? ($transition . ' — ' . $extraNotes) : $transition;
              } elseif ($titleText !== '') {
              $detailsText = $extraNotes !== '' && !str_contains($extraNotes, $titleText)
              ? ($titleText . ' — ' . $extraNotes)
              : $titleText;
              } elseif ($extraNotes !== '') {
              $detailsText = $extraNotes;
              }
              } elseif ($detailsText === '' && $titleText !== '') {
              $detailsText = $titleText;
              }
              $rowNum = ($statusHistories->currentPage() - 1) * $statusHistories->perPage() + $loop->iteration;
              $bikeId = (int) ($meta['bike_id'] ?? 0);
              $bikeNumber = trim((string) ($row->bike_number ?? ''));
              $linkedBike = $bikeId > 0
              ? ($historyBikesById->get($bikeId) ?? null)
              : ($bikeNumber !== '' ? ($historyBikesByNumber->get($bikeNumber) ?? null) : null);
              $branchName = $row->branch->name ?? ($row->branch_id ? (string) $row->branch_id : null);
              @endphp
              <tr>
                <td>{{ $rowNum }}</td>
                <td>{{ $row->effective_date ? \App\Helpers\General::DateFormat($row->effective_date) : '—' }}</td>
                <td>
                  @if($row->customer_id && $projectName !== '—')
                  <a href="{{ route('customers.show', $row->customer_id) }}" class="text-primary">{{ $projectName }}</a>
                  @else
                  {{ $projectName }}
                  @endif
                </td>
                <td>
                  @if($row->branch_id && $branchName)
                  <a href="{{ route('settings-panel.branches.show', $row->branch_id) }}" class="text-primary">{{ $branchName }}</a>
                  @else
                  {{ $branchName ?: '—' }}
                  @endif
                </td>
                <td>
                  @if($linkedBike)
                  <a href="{{ route('bikes.show', $linkedBike->id) }}" class="text-primary">{{ $bikeNumber !== '' ? $bikeNumber : ($linkedBike->plate ?: $linkedBike->bike_code) }}</a>
                  @elseif($bikeNumber !== '')
                  {{ $bikeNumber }}
                  @else
                  —
                  @endif
                </td>
                <td>{{ $row->fleet_supervisor ?? '—' }}</td>
                <td>{{ $performedByName }}</td>
                <td>{{ $detailsText !== '' ? $detailsText : '—' }}</td>
                <td>
                  @if($displayLabel !== '' || $employmentStatus !== null)
                  @include('riders._status_badges', [
                  'employmentStatus' => $employmentStatus,
                  'optionText' => $displayLabel !== '' ? $displayLabel : null,
                  ])
                  @elseif($historyStatus !== '')
                  <span class="badge {{ strtolower($historyStatus) === 'joining' ? 'bg-label-success' : 'bg-label-primary' }}">{{ $historyStatus }}</span>
                  @else
                  —
                  @endif
                </td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="rl-pager-host rider-history-pager">
          <x-global-pagination :paginator="$statusHistories->appends(['tab' => 'status'])->withQueryString()" item-label="entries" />
        </div>
        @endif
      </div>

      {{-- SIM history --}}
      <div class="tab-pane fade {{ $activeTab === 'sim' ? 'show active' : '' }}" id="rider-sim-history-pane" role="tabpanel"
        aria-labelledby="rider-sim-history-tab">
        @if($simHistories === null)
        <p class="text-muted mb-0">The SIM history table is not available yet. Run database migrations to enable this feature.</p>
        @elseif($simHistories->isEmpty())
        <p class="text-muted mb-0">No SIM assignment history for this rider yet.</p>
        @else
        <div class="rider-tw table-responsive">
          <table class="table table-striped align-middle mb-0 rider-history-table">
            <thead>
              <tr>
                <th class="nosort" style="width: 50px;">#</th>
                <th class="sorting" tabindex="0">SIM number<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Company<span class="ar">⇅</span></th>
                <th class="sorting" data-sort="date" tabindex="0">Assign date<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Assigned by<span class="ar">⇅</span></th>
                <th class="sorting" data-sort="date" tabindex="0">Return date<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Returned by<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Notes<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Status<span class="ar">⇅</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($simHistories as $row)
              @php
              $sim = $row->sim;
              $assignedBy = $row->assigned_by ? \App\Models\User::find($row->assigned_by) : null;
              $returnedBy = $row->returned_by ? \App\Models\User::find($row->returned_by) : null;
              $rowNum = ($simHistories->currentPage() - 1) * $simHistories->perPage() + $loop->iteration;
              $isReturned = !empty($row->return_date);
              @endphp
              <tr>
                <td>{{ $rowNum }}</td>
                <td>
                  @if($sim)
                  <a href="{{ route('sims.show', $sim->id) }}" class="text-primary">{{ $sim->number ?? '—' }}</a>
                  @else
                  —
                  @endif
                </td>
                <td>{{ $sim->company ?? '—' }}</td>
                <td>{{ $row->note_date ? \App\Helpers\General::DateFormat($row->note_date) : '—' }}</td>
                <td>{{ $assignedBy->name ?? '—' }}</td>
                <td>{{ $row->return_date ? \App\Helpers\General::DateFormat($row->return_date) : '—' }}</td>
                <td>{{ $returnedBy->name ?? '—' }}</td>
                <td>{{ $row->notes ?: '—' }}</td>
                <td>
                  @if($isReturned)
                  <span class="rider-pill p-grey">Returned</span>
                  @else
                  <span class="rider-pill p-blue">Assigned</span>
                  @endif
                </td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="rl-pager-host rider-history-pager">
          <x-global-pagination :paginator="$simHistories->appends(['tab' => 'sim'])->withQueryString()" item-label="entries" />
        </div>
        @endif
      </div>

      {{-- Bike history --}}
      <div class="tab-pane fade {{ $activeTab === 'bike' ? 'show active' : '' }}" id="rider-bike-history-pane" role="tabpanel"
        aria-labelledby="rider-bike-history-tab">
        @if($bikeHistories === null)
        <p class="text-muted mb-0">The bike history table is not available yet. Run database migrations to enable this feature.</p>
        @elseif($bikeHistories->isEmpty())
        <p class="text-muted mb-0">No bike assignment history for this rider yet.</p>
        @else
        <div class="rider-tw table-responsive">
          <table class="table table-striped align-middle mb-0 rider-history-table">
            <thead>
              <tr>
                <th class="nosort" style="width: 50px;">#</th>
                <th class="sorting" tabindex="0">Bike<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Company<span class="ar">⇅</span></th>
                <th class="sorting" data-sort="date" tabindex="0">Assign date<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Assigned by<span class="ar">⇅</span></th>
                <th class="sorting" data-sort="date" tabindex="0">Return date<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Returned by<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Status<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Notes<span class="ar">⇅</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($bikeHistories as $row)
              @php
              $bike = $row->bike;
              $assignedBy = $row->created_by ? \App\Models\User::find($row->created_by) : null;
              $returnedBy = $row->updated_by ? \App\Models\User::find($row->updated_by) : null;
              $rowNum = ($bikeHistories->currentPage() - 1) * $bikeHistories->perPage() + $loop->iteration;
              $isReturned = !empty($row->return_date);
              $plate = $bike ? $bike->emiratesPlateLabel() : ($row->bike_number ?: '—');
              @endphp
              <tr>
                <td>{{ $rowNum }}</td>
                <td>
                  @if($bike)
                  <a href="{{ route('bikes.show', $bike->id) }}" class="text-primary">{{ $plate }}</a>
                  @else
                  {{ $plate }}
                  @endif
                </td>
                <td>{{ optional($bike?->LeasingCompany)->name ?? '—' }}</td>
                <td>{{ $row->note_date ? \App\Helpers\General::DateFormat($row->note_date) : '—' }}</td>
                <td>{{ $assignedBy->name ?? '—' }}</td>
                <td>{{ $row->return_date ? \App\Helpers\General::DateFormat($row->return_date) : '—' }}</td>
                <td>{{ $isReturned ? ($returnedBy->name ?? '—') : '—' }}</td>
                <td>
                  @if($isReturned)
                  <span class="rider-pill p-grey">Returned</span>
                  @else
                  <span class="rider-pill p-blue">{{ $row->warehouse ?: 'Assigned' }}</span>
                  @endif
                </td>
                <td>{{ $row->notes ?: '—' }}</td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="rl-pager-host rider-history-pager">
          <x-global-pagination :paginator="$bikeHistories->appends(['tab' => 'bike'])->withQueryString()" item-label="entries" />
        </div>
        @endif
      </div>

      {{-- Fuel history --}}
      <div class="tab-pane fade {{ $activeTab === 'fuel' ? 'show active' : '' }}" id="rider-fuel-history-pane" role="tabpanel"
        aria-labelledby="rider-fuel-history-tab">
        @if($fuelHistories === null)
        <p class="text-muted mb-0">The fuel card history table is not available yet. Run database migrations to enable this feature.</p>
        @elseif($fuelHistories->isEmpty())
        <p class="text-muted mb-0">No fuel card assignment history for this rider yet.</p>
        @else
        <div class="rider-tw table-responsive">
          <table class="table table-striped align-middle mb-0 rider-history-table">
            <thead>
              <tr>
                <th class="nosort" style="width: 50px;">#</th>
                <th class="sorting" tabindex="0">Card number<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Company<span class="ar">⇅</span></th>
                <th class="sorting" data-sort="date" tabindex="0">Assign date<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Assigned by<span class="ar">⇅</span></th>
                <th class="sorting" data-sort="date" tabindex="0">Return date<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Returned by<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Notes<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Status<span class="ar">⇅</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($fuelHistories as $row)
              @php
              $card = $fuelCardsById->get($row->card_id);
              $rowNum = ($fuelHistories->currentPage() - 1) * $fuelHistories->perPage() + $loop->iteration;
              $isReturned = !empty($row->return_date);
              @endphp
              <tr>
                <td>{{ $rowNum }}</td>
                <td>
                  @if($card)
                  <a href="{{ route('fuelCards.show', $card->id) }}" class="text-primary">{{ $card->card_number ?? '—' }}</a>
                  @else
                  —
                  @endif
                </td>
                <td>{{ optional($card?->fuelCompany)->name ?? '—' }}</td>
                <td>{{ $row->assign_date ? \App\Helpers\General::DateFormat($row->assign_date) : '—' }}</td>
                <td>{{ $row->assignedBy->name ?? '—' }}</td>
                <td>{{ $row->return_date ? \App\Helpers\General::DateFormat($row->return_date) : '—' }}</td>
                <td>{{ $row->returnedBy->name ?? '—' }}</td>
                <td>{{ $row->note ?: '—' }}</td>
                <td>
                  @if($isReturned)
                  <span class="rider-pill p-grey">Returned</span>
                  @else
                  <span class="rider-pill p-blue">Assigned</span>
                  @endif
                </td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="rl-pager-host rider-history-pager">
          <x-global-pagination :paginator="$fuelHistories->appends(['tab' => 'fuel'])->withQueryString()" item-label="entries" />
        </div>
        @endif
      </div>

      {{-- Inventory history --}}
      <div class="tab-pane fade {{ $activeTab === 'inventory' ? 'show active' : '' }}" id="rider-inventory-history-pane" role="tabpanel"
        aria-labelledby="rider-inventory-history-tab">
        @if($inventoryHistories === null)
        <p class="text-muted mb-0">The inventory history table is not available yet. Run database migrations to enable this feature.</p>
        @elseif($inventoryHistories->isEmpty())
        <p class="text-muted mb-0">No inventory assignment history for this rider yet.</p>
        @else
        <div class="rider-tw table-responsive">
          <table class="table table-striped align-middle mb-0 rider-history-table">
            <thead>
              <tr>
                <th class="nosort" style="width: 50px;">#</th>
                <th class="sorting" tabindex="0">Item<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Customer<span class="ar">⇅</span></th>
                <th class="sorting" data-sort="number" tabindex="0">Qty<span class="ar">⇅</span></th>
                <th class="sorting" data-sort="number" tabindex="0">Total<span class="ar">⇅</span></th>
                <th class="sorting" data-sort="date" tabindex="0">Assigned<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Assigned by<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Status<span class="ar">⇅</span></th>
                <th class="sorting" data-sort="date" tabindex="0">Return / Loss<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Handled by<span class="ar">⇅</span></th>
                <th class="sorting" tabindex="0">Remarks<span class="ar">⇅</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach($inventoryHistories as $row)
              @php
              $rowNum = ($inventoryHistories->currentPage() - 1) * $inventoryHistories->perPage() + $loop->iteration;
              $statusLabel = match ($row->status) {
              \App\Models\RiderInventoryAssignment::STATUS_ASSIGNED => 'Assigned',
              \App\Models\RiderInventoryAssignment::STATUS_RETURNED => 'Returned',
              \App\Models\RiderInventoryAssignment::STATUS_RETURNED_TO_CUSTOMER => 'Returned to Customer',
              \App\Models\RiderInventoryAssignment::STATUS_LOST => 'Lost',
              default => ucfirst(str_replace('_', ' ', (string) $row->status)),
              };
              $statusBadge = match ($row->status) {
              'assigned' => 'rider-pill p-blue',
              'returned' => 'rider-pill p-green',
              'returned_to_customer' => 'rider-pill p-cyan',
              'lost' => 'rider-pill p-red',
              default => 'rider-pill p-grey',
              };
              $handledBy = $row->status === 'lost'
              ? ($row->lostByUser->name ?? '—')
              : (in_array($row->status, ['returned', 'returned_to_customer'], true) ? ($row->returnedByUser->name ?? '—') : '—');
              @endphp
              <tr>
                <td>{{ $rowNum }}</td>
                <td>
                  @if($row->inventory_item_id && $row->inventoryItem)
                  <a href="{{ route('items.show', $row->inventory_item_id) }}" class="text-primary">{{ $row->inventoryItem->name }}</a>
                  @else
                  {{ $row->inventoryItem->name ?? '—' }}
                  @endif
                </td>
                <td>
                  @if($row->customer_id && $row->customer)
                  <a href="{{ route('customers.show', $row->customer_id) }}" class="text-primary">{{ $row->customer->name }}{{ $row->customer->company_name ? ' — ' . $row->customer->company_name : '' }}</a>
                  @else
                  —
                  @endif
                </td>
                <td>{{ (int) ($row->qty ?? 1) }}</td>
                <td>{{ number_format($row->lineTotal(), 2) }}</td>
                <td>{{ $row->assigned_date ? \App\Helpers\General::DateFormat($row->assigned_date) : '—' }}</td>
                <td>{{ $row->assignedByUser->name ?? '—' }}</td>
                <td><span class="{{ $statusBadge }}">{{ $statusLabel }}</span></td>
                <td>
                  @if($row->return_date)
                  {{ \App\Helpers\General::DateFormat($row->return_date) }}
                  @elseif($row->loss_date)
                  {{ \App\Helpers\General::DateFormat($row->loss_date) }}
                  @else
                  —
                  @endif
                </td>
                <td>{{ $handledBy }}</td>
                <td>{{ $row->remarks ?: '—' }}</td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="rl-pager-host rider-history-pager">
          <x-global-pagination :paginator="$inventoryHistories->appends(['tab' => 'inventory'])->withQueryString()" item-label="entries" />
        </div>
        @endif
      </div>
    </div>
  </div>
</div>

@push('page-styles')
<style>
  .rider-prof .rider-stat.rider-stat-link {
    cursor: pointer;
    appearance: none;
    font: inherit;
    text-align: left;
    color: inherit;
  }

  .rider-prof .rider-stat.rider-stat-link:hover {
    background: linear-gradient(135deg, rgb(31, 79, 191) 0%, rgb(47, 99, 216) 55%, rgb(74, 127, 230) 100%) !important;
    background-image: linear-gradient(135deg, rgb(31, 79, 191) 0%, rgb(47, 99, 216) 55%, rgb(74, 127, 230) 100%) !important;
  }

  .rider-prof .rider-stat.rider-stat-link:focus-visible {
    outline: 2px solid #fff;
    outline-offset: 2px;
  }
</style>
@endpush

@push('page-scripts')
<script>
  document.addEventListener('DOMContentLoaded', function() {
    const tabMap = {
      'rider-status-history-tab': 'status',
      'rider-sim-history-tab': 'sim',
      'rider-bike-history-tab': 'bike',
      'rider-fuel-history-tab': 'fuel',
      'rider-inventory-history-tab': 'inventory'
    };
    const tabButtons = document.querySelectorAll(Object.keys(tabMap).map(function(id) {
      return '#' + id;
    }).join(', '));
    tabButtons.forEach(function(btn) {
      btn.addEventListener('shown.bs.tab', function(e) {
        const tab = tabMap[e.target.id] || 'status';
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tab);
        window.history.replaceState({}, '', url);
      });
    });

    function historySortValue(text, type) {
      const raw = String(text == null ? '' : text).replace(/\s+/g, ' ').trim();
      if (!raw || raw === '—' || raw === '-') {
        return { empty: true, value: '' };
      }
      if (type === 'date') {
        const m = raw.match(/^(\d{1,2})-(\d{1,2})-(\d{4})$/);
        if (m) {
          return { empty: false, value: Date.UTC(+m[3], +m[2] - 1, +m[1]) };
        }
        const ts = Date.parse(raw);
        return { empty: false, value: isNaN(ts) ? raw.toLowerCase() : ts };
      }
      const numeric = raw.replace(/,/g, '');
      if (type === 'number' || (numeric !== '' && !isNaN(numeric))) {
        return { empty: false, value: parseFloat(numeric) };
      }
      return { empty: false, value: raw.toLowerCase() };
    }

    document.querySelectorAll('.rider-history-table').forEach(function(table) {
      const head = table.querySelector('thead');
      const body = table.querySelector('tbody');
      if (!head || !body) return;
      head.querySelectorAll('th.sorting').forEach(function(th) {
        th.addEventListener('click', function() {
          const colIndex = Array.from(th.parentNode.children).indexOf(th);
          const isAsc = th.classList.contains('sorted-asc');
          const sortType = th.getAttribute('data-sort') || '';
          head.querySelectorAll('th').forEach(function(h) {
            h.classList.remove('sorted-asc', 'sorted-desc', 'on');
            const ar = h.querySelector('.ar');
            if (ar) ar.textContent = '⇅';
          });
          th.classList.add(isAsc ? 'sorted-desc' : 'sorted-asc', 'on');
          const ar = th.querySelector('.ar');
          if (ar) ar.textContent = isAsc ? '↓' : '↑';
          const rows = Array.from(body.querySelectorAll('tr'));
          rows.sort(function(a, b) {
            const aParsed = historySortValue(a.children[colIndex] ? a.children[colIndex].textContent : '', sortType);
            const bParsed = historySortValue(b.children[colIndex] ? b.children[colIndex].textContent : '', sortType);
            if (aParsed.empty && bParsed.empty) return 0;
            if (aParsed.empty) return 1;
            if (bParsed.empty) return -1;
            if (aParsed.value < bParsed.value) return isAsc ? 1 : -1;
            if (aParsed.value > bParsed.value) return isAsc ? -1 : 1;
            return 0;
          });
          rows.forEach(function(row, index) {
            body.appendChild(row);
            if (row.children[0]) {
              row.children[0].textContent = String(index + 1);
            }
          });
        });
      });
    });

    document.querySelectorAll('[data-history-tab]').forEach(function(stat) {
      stat.addEventListener('click', function() {
        const tabId = stat.getAttribute('data-history-tab');
        const tabEl = tabId ? document.getElementById(tabId) : null;
        if (!tabEl) return;
        if (window.bootstrap && bootstrap.Tab) {
          bootstrap.Tab.getOrCreateInstance(tabEl).show();
        } else {
          tabEl.click();
        }
      });
    });

    function escHtml(s) {
      return String(s == null ? '' : s)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function getPrintMeta() {
      const el = document.getElementById('rider-history-subtabs');
      if (!el) return null;
      try {
        return JSON.parse(el.getAttribute('data-print-meta') || '{}');
      } catch (e) {
        return null;
      }
    }

    function activeHistoryMeta() {
      const activeBtn = document.querySelector('.rider-subtabs .nav-link.active');
      const paneId = activeBtn ? activeBtn.getAttribute('data-bs-target') : null;
      const pane = paneId ? document.querySelector(paneId) : document.querySelector('.tab-pane.show.active');
      const tabKey = (activeBtn && activeBtn.id || '')
        .replace('rider-', '')
        .replace('-history-tab', '') || 'status';
      const tabLabel = activeBtn ? activeBtn.textContent.replace(/\s+/g, ' ').trim() : 'Status';
      return {
        pane: pane,
        tabKey: tabKey,
        tabLabel: tabLabel
      };
    }

    function extractPeriod(table) {
      if (!table) return '';
      const rows = Array.from(table.querySelectorAll('tbody tr'));
      const dates = [];
      rows.forEach(function(tr) {
        const tds = tr.querySelectorAll('td');
        if (tds.length > 1) {
          const t = (tds[1].textContent || '').trim();
          if (t && t !== '—') dates.push(t);
        }
      });
      if (!dates.length) return '';
      return dates[dates.length - 1] + ' to ' + dates[0];
    }

    function buildVatTableHtml(sourceTable) {
      if (!sourceTable) {
        return '<p style="text-align:center;color:#6B7280;padding:24px 0">No records to print.</p>';
      }
      const clone = sourceTable.cloneNode(true);
      clone.querySelectorAll('a').forEach(function(a) {
        const span = document.createElement('span');
        span.textContent = a.textContent;
        a.replaceWith(span);
      });
      const thead = Array.from(clone.querySelectorAll('thead th')).map(function(th) {
        return '<th>' + escHtml(th.textContent.replace(/[⇅↑↓]/g, '').trim()) + '</th>';
      }).join('');
      const bodyRows = Array.from(clone.querySelectorAll('tbody tr')).map(function(tr) {
        const cells = Array.from(tr.querySelectorAll('td')).map(function(td, i) {
          const cls = i === 1 ? ' class="nw"' : '';
          return '<td' + cls + '>' + td.innerHTML + '</td>';
        }).join('');
        return '<tr>' + cells + '</tr>';
      }).join('');
      if (!bodyRows) {
        return '<p style="text-align:center;color:#6B7280;padding:24px 0">No records to print.</p>';
      }
      return '<table class="tbl"><thead><tr>' + thead + '</tr></thead><tbody>' + bodyRows + '</tbody></table>';
    }

    function openHistoryPrint(mode) {
      const meta = activeHistoryMeta();
      const cfg = getPrintMeta() || {};
      if (!meta.pane) return;
      const globalMeta = (window.RiderProfileUI && window.RiderProfileUI.getPrintMeta)
        ? (window.RiderProfileUI.getPrintMeta() || {})
        : {};
      const company = Object.assign({}, cfg.company || {}, globalMeta.company || {});
      const rider = Object.assign({}, globalMeta.rider || {}, cfg.rider || {});
      const counts = cfg.counts || {};
      const labels = cfg.labels || {};
      const sourceTable = meta.pane.querySelector('.rider-tw table') || meta.pane.querySelector('table');
      const emptyMsg = meta.pane.querySelector('p.text-muted');
      const sectionTitle = 'Rider ' + meta.tabLabel + ' History';
      const countLabel = labels[meta.tabKey] || meta.tabLabel;
      const countValue = counts[meta.tabKey] != null ? counts[meta.tabKey] : '';
      const period = extractPeriod(sourceTable);
      const tableHtml = sourceTable ?
        buildVatTableHtml(sourceTable) :
        ('<p style="text-align:center;color:#6B7280;padding:24px 0">' + escHtml(emptyMsg ? emptyMsg.textContent : 'No records to print.') + '</p>');

      const letterhead = (window.RiderProfileUI && window.RiderProfileUI.companyLetterheadHtml)
        ? window.RiderProfileUI.companyLetterheadHtml(company)
        : '';
      const printMeta = Object.assign({}, globalMeta, cfg, {
        company: company,
        rider: rider,
        issued: cfg.issued || globalMeta.issued || '',
        reportType: 'RIDER HISTORY'
      });
      const html = (window.RiderProfileUI && window.RiderProfileUI.buildModulePrintHtml)
        ? window.RiderProfileUI.buildModulePrintHtml(
          sectionTitle,
          tableHtml,
          printMeta,
          [{ label: countLabel, value: String(countValue) }],
          (period ? [{ label: 'Section:', value: (meta.tabLabel || '').toUpperCase() }, { label: 'Period:', value: period }]
            : [{ label: 'Section:', value: (meta.tabLabel || '').toUpperCase() }]).concat([
            { label: 'Nationality:', value: rider.nationality || '—' },
            { label: 'Date of Joining:', value: rider.doj || '—' },
            { label: 'Phone:', value: rider.phone || '—' }
          ])
        )
        : ('<div class="doc">' + letterhead + tableHtml + '</div>');

      const css = (window.RiderProfileUI && window.RiderProfileUI.modulePrintCss)
        ? (window.RiderProfileUI.modulePrintCss +
          '.rider-pill,.badge{display:inline-block;border-radius:20px;padding:3px 10px;font-weight:700;font-size:11px}' +
          '.p-blue,.bg-label-primary{background:#DBEAFE;color:#1D4ED8}.p-green,.bg-label-success{background:#DCFCE7;color:#15803D}' +
          '.p-grey,.bg-label-secondary{background:#F1F5F9;color:#64748B}.p-red,.bg-label-danger{background:#FEE2E2;color:#B91C1C}' +
          '.p-cyan,.bg-label-info{background:#CFFAFE;color:#0E7490}')
        : ('' +
        '*{box-sizing:border-box}body{margin:0;font-family:Public Sans,Inter,Arial,sans-serif;color:#1F2937;background:#fff}' +
        '.lg img{max-width:160px;max-height:56px;object-fit:contain}' +
        '.lg b{display:block;font-weight:900;font-style:italic;color:#1E3A8A;font-size:24px;line-height:1}' +
        '.lg small{display:block;font-size:8px;letter-spacing:3px;font-weight:700;color:#111;margin-top:2px}' +
        '.doc{padding:14px 12px}.head{display:grid;grid-template-columns:180px 1fr 180px;align-items:center;padding-bottom:14px;border-bottom:3px solid #2563EB}' +
        '.co{text-align:center}.co h1{margin:0 0 6px;color:#2563EB;font-size:24px}.co div{color:#4B5563;font-size:13px;line-height:1.7}' +
        '.top{display:grid;grid-template-columns:1fr 1fr;gap:28px;margin:18px 0 20px}.top table{width:100%;border-collapse:collapse;font-size:13px}' +
        '.top td{padding:5px 12px;border-bottom:1px solid #E5E7EB;line-height:1.35}.top td:last-child{text-align:right;font-weight:600}.top tr:last-child td{border-bottom:2px solid #111}' +
        '.title{display:flex;align-items:center;gap:20px;margin:4px 0 14px}.title span{width:80px;height:5px;background:#F2C200}.title h2{margin:0;font-size:22px;font-weight:600}' +
        '.tbl{width:100%;border-collapse:collapse;font-size:12.5px}.tbl th{padding:9px 7px;border-bottom:2px solid #111;text-align:left;white-space:nowrap}' +
        '.tbl td{padding:8px 7px;border-bottom:1px solid #E5E7EB;vertical-align:top}.tbl .nw{white-space:nowrap}' +
        '.rider-pill,.badge{display:inline-block;border-radius:20px;padding:3px 10px;font-weight:700;font-size:11px}' +
        '.p-blue,.bg-label-primary{background:#DBEAFE;color:#1D4ED8}.p-green,.bg-label-success{background:#DCFCE7;color:#15803D}' +
        '.p-grey,.bg-label-secondary{background:#F1F5F9;color:#64748B}.p-red,.bg-label-danger{background:#FEE2E2;color:#B91C1C}' +
        '.p-cyan,.bg-label-info{background:#CFFAFE;color:#0E7490}.foot{margin-top:16px;color:#6B7280;font-size:10.5px;text-align:center}' +
        '@page{size:A4 landscape;margin:10mm}@media print{.doc{padding:0}}');

      if (window.RiderProfileUI && typeof window.RiderProfileUI.openPrintPreview === 'function') {
        window.RiderProfileUI.openPrintPreview({
          mode: mode,
          title: sectionTitle,
          html: html,
          css: css
        });
        return;
      }
      window.print();
    }

    const printBtn = document.getElementById('rider-history-print');
    const pdfBtn = document.getElementById('rider-history-pdf');
    if (printBtn) printBtn.addEventListener('click', function() {
      openHistoryPrint('print');
    });
    if (pdfBtn) pdfBtn.addEventListener('click', function() {
      openHistoryPrint('pdf');
    });
  });
</script>
@endpush

@endsection