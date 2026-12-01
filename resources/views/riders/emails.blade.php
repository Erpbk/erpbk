@extends('riders.view')

@section('page_content')
@php
  $emailStats = $emailStats ?? ['all' => 0, 'sent' => 0, 'pending' => 0, 'failed' => 0];
  $groupedEmails = $groupedEmails ?? collect();
  $senderFilters = $senderFilters ?? collect();
@endphp

<div class="card rider-mcard rider-email-log mb-1" id="rider-emails-card">
  <div class="rider-mhdr">
    <div class="rider-hic"><i class="ti ti-mail"></i></div>
    <div class="rider-htt">
      <b>Email log</b>
      <span>Which user sent which email to this rider, and when</span>
    </div>
    <div class="rider-stats" id="email-log-stats">
      <button type="button" class="rider-stat" style="--c:#3B82F6" data-status="all" aria-pressed="true">
        <b data-stat="all">{{ (int) $emailStats['all'] }}</b><em>Emails</em>
      </button>
      <button type="button" class="rider-stat" style="--c:#16A34A" data-status="sent" aria-pressed="false">
        <b data-stat="sent">{{ (int) $emailStats['sent'] }}</b><em>Sent</em>
      </button>
      <button type="button" class="rider-stat" style="--c:#D97706" data-status="pending" aria-pressed="false">
        <b data-stat="pending">{{ (int) $emailStats['pending'] }}</b><em>Pending</em>
      </button>
      <button type="button" class="rider-stat" style="--c:#DC2626" data-status="failed" aria-pressed="false">
        <b data-stat="failed">{{ (int) $emailStats['failed'] }}</b><em>Failed</em>
      </button>
    </div>
  </div>

  <div class="rider-mbar rider-email-log-bar">
    <div class="d-flex align-items-center gap-2 flex-wrap">
      <div class="rider-inv-search-wrap">
        <input type="search" id="email-log-search" class="rider-field" placeholder="Quick Search..." autocomplete="off" aria-label="Search emails">
        <i class="ti ti-search"></i>
      </div>
      <div class="rider-email-user-filters" id="email-user-filters" role="group" aria-label="Sent by">
        <span class="rider-email-lbl">Sent by</span>
        <button type="button" class="rider-btn" data-user="all" aria-pressed="true">All users</button>
        @foreach($senderFilters as $senderName)
          @php
            $parts = preg_split('/\s+/', trim((string) $senderName)) ?: [];
            $av = strtoupper((string) mb_substr($parts[0] ?? 'U', 0, 1));
          @endphp
          <button type="button" class="rider-btn" data-user="{{ strtolower($senderName) }}" aria-pressed="false">
            <span class="rider-email-av">{{ $av }}</span>{{ $senderName }}
          </button>
        @endforeach
      </div>
    </div>

    <div class="rider-acts rider-email-log-acts">
      <button type="button" class="rider-btn" data-rider-print data-print-root="#rider-emails-card" data-print-title="Rider Email Log">
        <i class="ti ti-printer"></i>Print
      </button>
      <button type="button" class="rider-btn" data-rider-pdf data-print-root="#rider-emails-card" data-print-title="Rider Email Log">
        <i class="fas fa-file-pdf"></i>PDF
      </button>
      @can('email_create')
      <a href="javascript:void(0);"
        class="rider-btn green show-modal"
        data-action="{{ route('rider.sendemail', ['id' => $riders->id]) }}"
        data-size="md"
        data-title="Send Email">
        <i class="ti ti-send"></i>Send
      </a>
      @endcan
    </div>
  </div>

  <div class="rider-mbody rider-email-log-body">
    @if($groupedEmails->isEmpty())
      <div class="rider-email-empty" id="email-log-empty-all">
        <b>No emails yet</b>
        Messages sent to this rider will appear here, grouped by date.
      </div>
    @else
      <div class="rider-email-panel" id="email-log-panel">
        @foreach($groupedEmails as $dayKey => $dayRows)
          <section class="rider-email-day" data-day="{{ $dayKey }}">
            <h3 class="rider-email-day-title">{{ $dayRows->first()->day_label }}</h3>
            <div class="rider-email-scroll">
              <table class="rider-email-table">
                <thead>
                  <tr>
                    <th>Sent by</th>
                    <th>Email</th>
                    <th>Rider</th>
                    <th>Date and time</th>
                    <th>Status</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($dayRows as $row)
                    <tr
                      class="rider-email-row"
                      style="--c: {{ $row->status === 'failed' ? '#DC2626' : ($row->status === 'pending' ? '#D97706' : '#16A34A') }}"
                      data-user="{{ $row->sender_key }}"
                      data-status="{{ $row->status }}"
                      data-search="{{ strtolower($row->subject.' '.$row->type.' '.$row->mail_to.' '.$row->sender.' '.$row->rider_name) }}"
                    >
                      <td>
                        <div class="rider-email-user">
                          <span class="rider-email-av">{{ $row->initial }}</span>
                          <div>
                            <b>{{ $row->sender }}</b>
                            <small>Fleetvalue ERP user</small>
                          </div>
                        </div>
                      </td>
                      <td>
                        <div class="rider-email-subj">{{ $row->subject }}</div>
                        <div class="rider-email-type">{{ $row->type }} · {{ $row->mail_to }}</div>
                      </td>
                      <td class="rider-email-rider">
                        {{ $row->rider_name }}
                        <small>#{{ $row->rider_code }}</small>
                      </td>
                      <td class="rider-email-when">
                        <b>{{ $row->day_label }}</b>
                        <small>{{ $row->time_label }}@if($row->ago) · {{ $row->ago }}@endif</small>
                      </td>
                      <td>
                        <span class="rider-email-pill {{ $row->status }}">{{ ucfirst($row->status) }}</span>
                      </td>
                      <td class="text-center">
                        @can('email_view')
                        <a href="javascript:void(0);"
                          data-action="{{ route('riderEmails.show', $row->id) }}"
                          data-title="View Email"
                          data-size="md"
                          class="rider-email-action show-modal"
                          title="View email">
                          <i class="ti ti-eye"></i>
                        </a>
                        @endcan
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </section>
        @endforeach
      </div>
      <p class="rider-email-empty" id="email-log-empty" hidden>No emails match.</p>
    @endif
  </div>
</div>

<style>
  .rider-prof .rider-email-log-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    width: 100%;
  }
  .rider-prof .rider-email-log-bar > .d-flex {
    flex: 1 1 auto;
    min-width: 0;
  }
  .rider-prof .rider-email-user-filters {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
  }
  .rider-prof .rider-email-lbl {
    font-size: 12.5px;
    font-weight: 600;
    color: #64748B;
    margin-right: 2px;
  }
  .rider-prof .rider-email-user-filters .rider-btn[aria-pressed="true"] {
    background: #3B3FD8 !important;
    border-color: #3B3FD8 !important;
    color: #fff !important;
  }
  .rider-prof .rider-email-av {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: linear-gradient(135deg, #2F5FCF, #7AB0F5);
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex: none;
  }
  .rider-prof .rider-email-log-acts {
    margin-left: auto !important;
    margin-right: 0;
    flex: 0 0 auto;
    justify-content: flex-end;
  }
  .rider-prof .rider-email-log-bar .rider-inv-search-wrap {
    position: relative;
    width: 220px;
    height: 34px;
  }
  .rider-prof .rider-email-log-bar .rider-inv-search-wrap .rider-field {
    width: 100%;
    height: 34px;
    min-height: 34px;
    max-height: 34px;
    padding-right: 34px;
  }
  .rider-prof .rider-email-log-bar .rider-inv-search-wrap i {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #94A3B8;
    pointer-events: none;
  }

  .rider-prof .rider-email-log-body {
    padding: 0 16px 16px;
  }
  .rider-prof .rider-email-day {
    margin-bottom: 16px;
  }
  .rider-prof .rider-email-day-title {
    margin: 0 0 8px;
    font-size: 13px;
    font-weight: 800;
    color: #0F1E36;
    letter-spacing: .02em;
  }
  .rider-prof .rider-email-panel .rider-email-scroll {
    border: 1px solid #E0ECFF !important;
    border-radius: 12px;
    overflow: hidden;
    background: #fff;
  }
  .rider-prof .rider-email-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 860px;
    margin: 0;
  }
  .rider-prof .rider-email-table thead th {
    text-align: left !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    color: #fff !important;
    padding: 11px 16px !important;
    background: linear-gradient(100deg, #2F5FCF, #3B7BE6) !important;
    white-space: nowrap;
    border: 0 !important;
    letter-spacing: .02em;
    text-transform: none !important;
  }
  .rider-prof .rider-email-table thead th:first-child {
    border-left: 4px solid #F2A900 !important;
  }
  .rider-prof .rider-email-table tbody td {
    padding: 13px 16px !important;
    border-top: 1px solid #E0ECFF !important;
    border-bottom: 0 !important;
    border-right: 0 !important;
    border-left: 0 !important;
    vertical-align: middle;
    text-align: left !important;
    white-space: normal !important;
    background: #fff !important;
  }
  .rider-prof .rider-email-table tbody tr.rider-email-row {
    box-shadow: inset 4px 0 0 var(--c);
  }
  .rider-prof .rider-email-table tbody tr.rider-email-row:hover td {
    background: #F8FAFF !important;
  }
  .rider-prof .rider-email-user {
    display: flex;
    align-items: center;
    gap: 10px;
  }
  .rider-prof .rider-email-user .rider-email-av {
    width: 30px;
    height: 30px;
    font-size: 13px;
  }
  .rider-prof .rider-email-user b {
    color: #2563EB;
    font-weight: 700;
    display: block;
    line-height: 1.2;
  }
  .rider-prof .rider-email-user small,
  .rider-prof .rider-email-type,
  .rider-prof .rider-email-rider small,
  .rider-prof .rider-email-when small {
    color: #64748B;
    font-size: 11.5px;
  }
  .rider-prof .rider-email-subj {
    font-weight: 600;
    color: #0F1E36;
  }
  .rider-prof .rider-email-rider {
    font-weight: 500;
    color: #0F1E36;
  }
  .rider-prof .rider-email-rider small {
    display: block;
  }
  .rider-prof .rider-email-when b {
    display: block;
    font-weight: 700;
    color: #0F1E36;
    font-variant-numeric: tabular-nums;
  }
  .rider-prof .rider-email-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 600;
    font-size: 12px;
    border-radius: 99px;
    padding: 2px 10px 2px 8px;
  }
  .rider-prof .rider-email-pill:before {
    content: "";
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
  }
  .rider-prof .rider-email-pill.sent { color: #16A34A; background: #E3F6EA; }
  .rider-prof .rider-email-pill.pending { color: #D97706; background: #FDF0DC; }
  .rider-prof .rider-email-pill.failed { color: #DC2626; background: #FEE9E9; }
  .rider-prof .rider-email-action {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 9px;
    border: 1px solid #E0ECFF !important;
    background: #fff;
    color: #2563EB;
    text-decoration: none;
  }
  .rider-prof .rider-email-action:hover {
    background: #EFF6FF;
    color: #1D4ED8;
  }
  .rider-prof .rider-email-empty {
    text-align: center;
    color: #64748B;
    padding: 36px 12px;
    font-size: 13px;
  }
  .rider-prof .rider-email-empty b {
    display: block;
    color: #0F1E36;
    font-size: 15px;
    margin-bottom: 4px;
  }
  .rider-prof #email-log-stats .rider-stat {
    cursor: pointer;
  }
  .rider-prof #email-log-stats .rider-stat[aria-pressed="true"] {
    outline: 2px solid rgba(255, 255, 255, 0.85);
    outline-offset: 1px;
    filter: brightness(1.08);
  }
  @media (max-width: 767.98px) {
    .rider-prof .rider-email-log-acts { margin-left: 0; width: 100%; }
    .rider-prof .rider-email-log-bar .rider-inv-search-wrap { width: 100%; }
  }
</style>

@push('page-scripts')
<script>
(function () {
  var userFilter = 'all';
  var statusFilter = 'all';
  var query = '';
  var userBtns = document.querySelectorAll('#email-user-filters [data-user]');
  var statusBtns = document.querySelectorAll('#email-log-stats [data-status]');
  var rows = document.querySelectorAll('.rider-email-row');
  var days = document.querySelectorAll('.rider-email-day');
  var empty = document.getElementById('email-log-empty');
  var search = document.getElementById('email-log-search');

  function applyFilters() {
    var visible = 0;
    rows.forEach(function (row) {
      var okUser = userFilter === 'all' || row.getAttribute('data-user') === userFilter;
      var okStatus = statusFilter === 'all' || row.getAttribute('data-status') === statusFilter;
      var hay = row.getAttribute('data-search') || '';
      var okQuery = !query || hay.indexOf(query) !== -1;
      var show = okUser && okStatus && okQuery;
      row.hidden = !show;
      if (show) visible++;
    });
    days.forEach(function (day) {
      var any = false;
      day.querySelectorAll('.rider-email-row').forEach(function (row) {
        if (!row.hidden) any = true;
      });
      day.hidden = !any;
    });
    if (empty) empty.hidden = visible > 0;
  }

  userBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      userFilter = btn.getAttribute('data-user') || 'all';
      userBtns.forEach(function (b) {
        b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
      });
      applyFilters();
    });
  });

  statusBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      statusFilter = btn.getAttribute('data-status') || 'all';
      statusBtns.forEach(function (b) {
        b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
      });
      applyFilters();
    });
  });

  if (search) {
    search.addEventListener('input', function () {
      query = (search.value || '').trim().toLowerCase();
      applyFilters();
    });
  }
})();
</script>
@endpush

@endsection
