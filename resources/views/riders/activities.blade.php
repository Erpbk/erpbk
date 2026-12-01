@extends('riders.view')
@section('page_content')
<style>
  .rider-activities-page .card-header {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    flex-wrap: wrap;
    gap: 0.5rem;
    background: #e3e4f9 !important;
    border-bottom: 1px solid #d8daf0 !important;
    padding: 0.55rem 0.85rem !important;
  }

  .rider-activities-page .card-action-title {
    margin: 0 !important;
    font-size: 0.72rem !important;
    font-weight: 700 !important;
    letter-spacing: 0.45px;
    text-transform: uppercase;
    color: var(--company-brand-primary, #4338ca) !important;
  }

  .rider-activities-page .card-action-title i {
    font-size: 0.95rem !important;
    color: inherit !important;
  }

  .rider-activities-toolbar {
    display: inline-flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 0.35rem;
  }

  .rider-activities-toolbar .form-control {
    min-height: 1.7rem;
    padding: 0.15rem 0.45rem;
    font-size: 0.72rem;
    width: auto;
  }

  .rider-activities-toolbar .btn {
    display: inline-flex !important;
    align-items: center;
    justify-content: center;
    gap: 0.25rem;
    padding: 0.2rem 0.5rem !important;
    font-size: 0.68rem !important;
    font-weight: 600 !important;
    line-height: 1.2 !important;
    min-height: 1.7rem;
    border-radius: 0.35rem !important;
  }

  .totals-cards {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.45rem;
  }

  .total-card {
    background: #fff;
    border: 1px solid #E0ECFF !important;
    border-left-width: 3px;
    border-radius: 0.5rem;
    padding: 0.45rem 0.55rem;
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
    min-width: 0;
  }

  .total-card .label {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 0.62rem;
    text-transform: uppercase;
    letter-spacing: .3px;
    color: #6b7280;
    margin-bottom: 0.15rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .total-card .label i {
    font-size: 0.7rem;
  }

  .total-card .value {
    font-size: 0.95rem;
    font-weight: 700;
    color: #111827;
    line-height: 1.2;
  }

  .total-delivered {
    border-left-color: #10b981;
    background: linear-gradient(180deg, rgba(16, 185, 129, 0.06), rgba(16, 185, 129, 0.02));
  }

  .total-rejected {
    border-left-color: #ef4444;
    background: linear-gradient(180deg, rgba(239, 68, 68, 0.06), rgba(239, 68, 68, 0.02));
  }

  .total-hours {
    border-left-color: #3b82f6;
    background: linear-gradient(180deg, rgba(59, 130, 246, 0.06), rgba(59, 130, 246, 0.02));
  }

  .total-ontime {
    border-left-color: #8b5cf6;
    background: linear-gradient(180deg, rgba(139, 92, 246, 0.06), rgba(139, 92, 246, 0.02));
  }

  .total-valid-days {
    border-left-color: #f59e0b;
    background: linear-gradient(180deg, rgba(245, 158, 11, 0.06), rgba(245, 158, 11, 0.02));
  }

  .rider-activities-page #dataTableBuilder {
    margin-bottom: 0;
  }

  .rider-activities-page #dataTableBuilder thead th,
  .rider-activities-page #dataTableBuilder tfoot th {
    font-weight: 700;
    font-size: 0.72rem;
    white-space: nowrap;
    padding: 0.45rem 0.35rem;
    vertical-align: middle;
  }

  .rider-activities-page #dataTableBuilder tbody td {
    padding: 0.4rem 0.35rem;
    vertical-align: middle;
    font-size: 0.78rem;
  }

  .rider-activities-page #dataTableBuilder thead th,
  .rider-activities-page #dataTableBuilder tfoot th,
  .rider-activities-page #dataTableBuilder tbody td {
    border-color: #E0ECFF !important;
  }

  .rider-activities-page #dataTableBuilder tbody tr + tr td {
    border-top: 1px solid #E0ECFF !important;
  }

  .rider-activities-page .badge {
    font-size: 0.65rem;
    padding: 0.2rem 0.4rem;
  }

  .rider-activities-page .status-cell {
    display: inline-flex;
    flex-direction: column;
    align-items: center;
    gap: 0.1rem;
    line-height: 1.15;
  }

  .rider-activities-page .status-cell small {
    font-size: 0.62rem;
  }

  @media (max-width: 1199.98px) {
    .totals-cards {
      grid-template-columns: repeat(3, minmax(0, 1fr));
    }
  }

  @media (max-width: 767.98px) {
    .totals-cards {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
</style>
<div class="card card-action mb-0 rider-activities-page rider-mcard">
  <div class="rider-mhdr">
    <div class="rider-hic"><i class="ti ti-calendar-check"></i></div>
    <div class="rider-htt">
      <b>Activities</b>
      <span>Daily orders, hours &amp; valid days</span>
    </div>
    <div class="rider-stats" id="totalsBar">
      <span class="rider-stat" style="--c:#3B82F6"><b id="working_days">{{ (int) ($totals['working_days'] ?? 0) }}</b><em>Working</em></span>
      <span class="rider-stat" style="--c:#16A34A"><b id="valid_days">{{ (int) ($totals['valid_days'] ?? 0) }}</b><em>Valid</em></span>
      <span class="rider-stat" style="--c:#EA580C"><b id="invalid_days">{{ (int) ($totals['invalid_days'] ?? 0) }}</b><em>Invalid</em></span>
      <span class="rider-stat" style="--c:#64748B"><b id="off_days">{{ (int) ($totals['off_days'] ?? 0) }}</b><em>Off</em></span>
      <span class="rider-stat" style="--c:#7C3AED"><b id="total_orders">{{ number_format((float) ($totals['total_orders'] ?? 0)) }}</b><em>Orders</em></span>
      <span class="rider-stat" style="--c:#D97706"><b id="total_hours">{{ number_format((float) ($totals['total_hours'] ?? 0), 2) }}</b><em>Hours</em></span>
    </div>
  </div>
  <div class="rider-mbar">
    <form action="" method="get" class="mb-0 d-flex align-items-center gap-2 flex-wrap">
      <input type="month" name="month" value="{{ request('month') ?? date('Y-m') }}" class="rider-field" style="width:190px" onchange="this.form.submit();" title="Month" />
    </form>
    <div class="rider-acts rider-activities-toolbar">
      <button type="button" class="rider-btn" id="rider-act-print">
        <i class="ti ti-printer"></i>Print
      </button>
      <button type="button" class="rider-btn" id="rider-act-pdf">
        <i class="fas fa-file-pdf"></i>PDF
      </button>
    </div>
  </div>
  <div class="card-body rider-mbody pt-0 px-3" id="rider-activities-print-root"
    data-period="{{ \Carbon\Carbon::parse((request('month') ?? date('Y-m')) . '-01')->format('M-Y') }}"
    data-working="{{ (int) ($totals['working_days'] ?? 0) }}"
    data-valid="{{ (int) ($totals['valid_days'] ?? 0) }}"
    data-invalid="{{ (int) ($totals['invalid_days'] ?? 0) }}"
    data-off="{{ (int) ($totals['off_days'] ?? 0) }}"
    data-orders="{{ (float) ($totals['total_orders'] ?? 0) }}"
    data-rejected="{{ (float) ($totals['total_rejected'] ?? 0) }}"
    data-hours="{{ number_format((float) ($totals['total_hours'] ?? 0), 2, '.', '') }}">
    @push('third_party_stylesheets')
    @include('layouts.datatables_css')
    @endpush
    <div class="px-0 pt-0">
      {{-- keep hidden ids used by JS refresh if present --}}
      <span id="avg_ontime" class="d-none">{{ number_format((float) ($totals['avg_ontime'] ?? 0), 2) }}%</span>
      <span id="total_rejected" class="d-none">{{ number_format((float) ($totals['total_rejected'] ?? 0)) }}</span>
      <div class="rider-tw table-responsive">
      <table id="dataTableBuilder" class="table table-sm text-center mb-0" width="100%">
        <thead class="text-center">
          <tr role="row">
            <th title="Date" class="sorting" tabindex="0" aria-controls="dataTableBuilder" rowspan="1" colspan="1" aria-sort="descending" aria-label="Date: activate to sort column ascending">Date</th>
            <th title="Day" class="sorting" tabindex="0" aria-controls="dataTableBuilder" rowspan="1" colspan="1" aria-label="Day: activate to sort column ascending">Day</th>
            <th title="ID" class="sorting" tabindex="0" aria-controls="dataTableBuilder" rowspan="1" colspan="1" aria-label="ID: activate to sort column ascending">ID</th>
            <th title="Name" class="sorting" tabindex="0" aria-controls="dataTableBuilder" rowspan="1" colspan="1" aria-label="Name: activate to sort column ascending">Name</th>
            <th title="Fleet Supr" class="sorting_disabled" rowspan="1" colspan="1" aria-label="Fleet Supr">Fleet Supr</th>
            <th title="Project" class="sorting_disabled" rowspan="1" colspan="1" aria-label="Project">Project</th>
            <th title="Status" tabindex="0" aria-controls="dataTableBuilder" rowspan="1" colspan="1" aria-label="Status: activate to sort column ascending">Status</th>
            <th title="Delivered" class="sorting" tabindex="0" aria-controls="dataTableBuilder" rowspan="1" colspan="1" aria-label="Delivered: activate to sort column ascending">Delivered</th>
            <th title="HR" class="sorting" tabindex="0" aria-controls="dataTableBuilder" rowspan="1" colspan="1" aria-label="HR: activate to sort column ascending">HR</th>
            <th title="Ontime%" class="sorting" tabindex="0" aria-controls="dataTableBuilder" rowspan="1" colspan="1" aria-label="Ontime%: activate to sort column ascending">Ontime%</th>
            <th title="Rejected" class="sorting" tabindex="0" aria-controls="dataTableBuilder" rowspan="1" colspan="1" aria-label="Rejected: activate to sort column ascending">Rejected</th>
            <th title="Rating" class="sorting" tabindex="0" aria-controls="dataTableBuilder" rowspan="1" colspan="1" aria-label="Rating: activate to sort column ascending">Valid Day</th>
          </tr>
        </thead>
        <tbody>
          @foreach($data as $r)
          @php
            $rowOrders = (float) ($r->delivered_orders ?? 0);
            $rowHours = (float) ($r->login_hr ?? 0);
            if ($rowHours == 0.0) {
              $rowDayType = 'off';
            } elseif (($rowOrders >= 5 && $rowHours >= 10) || ($rowOrders >= 10)) {
              $rowDayType = 'valid';
            } else {
              $rowDayType = 'invalid';
            }
          @endphp
          <tr class="text-center"
            data-delivered="{{ $r->delivered_orders ?? 0 }}"
            data-rejected="{{ $r->rejected_orders ?? 0 }}"
            data-hours="{{ $r->login_hr ?? 0 }}"
            data-ontime="{{ $r->ontime_orders_percentage ?? 0 }}"
            data-valid="{{ $rowDayType === 'valid' ? 1 : 0 }}"
            data-invalid="{{ $rowDayType === 'invalid' ? 1 : 0 }}"
            data-off="{{ $rowDayType === 'off' ? 1 : 0 }}">
            <td>{{ \Carbon\Carbon::parse($r->date)->format('d M Y') }}</td>
            <td>{{ \Carbon\Carbon::parse($r->date)->format('l') }}</td>
            <td>{{ $r->d_rider_id }}</td>
            @php
            $rider = company_table('riders')->where('id' , $r->rider_id)->first();
            @endphp
            <td> <a href="{{route('rider.activities',$r->rider_id)}}">{{ $rider->name }}</a> </td>
            <td>{{ $rider->fleet_supervisor }}</td>
            <td>{{ company_table('customers')->where('id', $rider->customer_id)->first()->name ?? '-' }}</td>
            @php
            $hasActiveBike = company_table('bikes')->where('rider_id', $rider->id)->where('warehouse', 'Active')->exists();
            $isWalker = $rider->designation === 'Walker';
            $employmentStatus = \App\Models\Riders::employmentStatusDisplay($rider->status ?? null);
            $isEmploymentInactive = (int) ($rider->status ?? 1) !== 1;

            if ($isEmploymentInactive) {
            $statusText = $employmentStatus['label'];
            $badgeClass = $employmentStatus['badge'];
            } elseif ($isWalker) {
            $statusText = 'Active';
            $badgeClass = 'bg-label-success';
            } else {
            $statusText = $hasActiveBike ? 'Active' : 'Inactive';
            $badgeClass = $hasActiveBike ? 'bg-label-success' : 'bg-label-danger';
            }
            $statusDaysInfo = \App\Models\Riders::resolveEmploymentStatusDays($rider);
            $statusDaysTitle = !empty($statusDaysInfo['changed_at'])
            ? 'Status changed on ' . \Carbon\Carbon::parse($statusDaysInfo['changed_at'])->format('d M Y')
            : 'Days in current status';
            @endphp
            <td class="text-center">
              <div class="status-cell">
                <span class="badge {{ $badgeClass }}">{{ $statusText }}</span>
                @if($statusDaysInfo['days'] !== null)
                <small class="text-muted" title="{{ $statusDaysTitle }}">{{ (int) $statusDaysInfo['days'] }} {{ (int) $statusDaysInfo['days'] === 1 ? 'day' : 'days' }}</small>
                @endif
              </div>
            </td>
            <td>{{ $r->delivered_orders }}</td>
            <td>{{ $r->login_hr }}</td>
            <td>@if($r->ontime_orders_percentage){{ number_format($r->ontime_orders_percentage * 100, 2) }}% @else - @endif</td>
            <td>{{ $r->rejected_orders }}</td>
            <td>
              @php
              $orders = $r->delivered_orders ?? 0;
              $hours = $r->login_hr ?? 0;

              // Determine status based on new logic
              if ($hours == 0) {
              $status = 'Off';
              $badgeClass = 'bg-danger';
              } elseif (($orders >= 5 && $hours >= 10) || ($orders >= 10)) {
              $status = 'Valid';
              $badgeClass = 'bg-success';
              } else {
              $status = 'Invalid';
              $badgeClass = 'bg-warning';
              }
              @endphp
              <span class="badge {{ $badgeClass }}">{{ $status }}</span>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
      </div>
    </div>
  </div>
</div>

@push('page-scripts')
<script>
  $(document).ready(function() {
    if ($.fn.DataTable) {
      $('#dataTableBuilder').on('draw.dt', function() {
        calculateTotals();
      });
    }

    function openActivitiesPrint(mode) {
      if (!window.RiderProfileUI || typeof window.RiderProfileUI.openPrintPreview !== 'function') {
        console.warn('RiderProfileUI print preview is not available');
        return;
      }
      var root = document.getElementById('rider-activities-print-root');
      var table = document.getElementById('dataTableBuilder');
      var meta = window.RiderProfileUI.getPrintMeta ? window.RiderProfileUI.getPrintMeta() : {};
      var rider = meta.rider || {};
      var working = root ? (root.getAttribute('data-working') || '0') : '0';
      var valid = root ? (root.getAttribute('data-valid') || '0') : '0';
      var invalid = root ? (root.getAttribute('data-invalid') || '0') : '0';
      var off = root ? (root.getAttribute('data-off') || '0') : '0';
      var orders = root ? (root.getAttribute('data-orders') || '0') : '0';
      var rejected = root ? (root.getAttribute('data-rejected') || '0') : '0';
      var hours = root ? (root.getAttribute('data-hours') || '0') : '0';
      var period = root ? (root.getAttribute('data-period') || '') : '';

      // Sync from live totals bar when present
      var wEl = document.getElementById('working_days');
      var vEl = document.getElementById('valid_days');
      var iEl = document.getElementById('invalid_days');
      var oEl = document.getElementById('off_days');
      var orEl = document.getElementById('total_orders');
      var hEl = document.getElementById('total_hours');
      var rjEl = document.getElementById('total_rejected');
      if (wEl) working = (wEl.textContent || working).replace(/,/g, '').trim();
      if (vEl) valid = (vEl.textContent || valid).replace(/,/g, '').trim();
      if (iEl) invalid = (iEl.textContent || invalid).replace(/,/g, '').trim();
      if (oEl) off = (oEl.textContent || off).replace(/,/g, '').trim();
      if (orEl) orders = (orEl.textContent || orders).replace(/,/g, '').trim();
      if (hEl) hours = (hEl.textContent || hours).replace(/,/g, '').trim();
      if (rjEl) rejected = (rjEl.textContent || rejected).replace(/,/g, '').trim();

      var keepIdx = [0, 1, 4, 5, 7, 8, 9, 10, 11];
      var bodyHtml = '<p style="text-align:center;color:#6B7280;padding:24px 0">No activities to print.</p>';
      if (table) {
        var headers = Array.from(table.querySelectorAll('thead th'));
        var thead = keepIdx.map(function (i) {
          var th = headers[i];
          return '<th class="ctr">' + String(th ? th.textContent : '').replace(/\s+/g, ' ').trim() + '</th>';
        }).join('');
        var rows = Array.from(table.querySelectorAll('tbody tr')).map(function (tr) {
          if (tr.classList.contains('dataTables_empty')) return '';
          var cells = Array.from(tr.children);
          var tds = keepIdx.map(function (i) {
            var td = cells[i];
            var val = td ? (td.textContent || '').replace(/\s+/g, ' ').trim() : '';
            var cls = ' class="ctr"';
            if (i === 7) cls = ' class="ctr num"';
            if (i === 11) {
              if (/invalid/i.test(val)) cls = ' class="ctr bad"';
              else if (/valid/i.test(val)) cls = ' class="ctr ok"';
            }
            return '<td' + cls + '>' + val.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;') + '</td>';
          }).join('');
          return tds ? '<tr>' + tds + '</tr>' : '';
        }).filter(Boolean).join('');
        if (rows) {
          bodyHtml = '<table class="tbl"><thead><tr>' + thead + '</tr></thead><tbody>' + rows + '</tbody></table>';
        }
      }

      var printMeta = Object.assign({}, meta, { reportType: 'RIDER ACTIVITIES' });
      var html = window.RiderProfileUI.buildModulePrintHtml(
        'Rider Daily Activities',
        bodyHtml,
        printMeta,
        [
          { label: 'Working Days', value: working },
          { label: 'Valid / Invalid / Off', value: valid + ' - ' + invalid + ' - ' + off },
          { label: 'Total Hours', value: hours },
          { label: 'Rejection', value: rejected },
          { label: 'Total Orders', value: orders }
        ],
        [
          { label: 'Period:', value: period || '—' },
          { label: 'Bike Number:', value: rider.bike || '—' },
          { label: 'Nationality:', value: rider.nationality || '—' },
          { label: 'Date of Joining:', value: rider.doj || '—' },
          { label: 'Phone:', value: rider.phone || '—' }
        ]
      );
      html = String(html || '').replace('class="doc"', 'class="doc doc-fit"');
      html = '<div class="page-shell">' + html + '</div>';

      window.RiderProfileUI.openPrintPreview({
        mode: mode || 'print',
        title: 'Rider Daily Activities',
        html: html,
        css: window.RiderProfileUI.activitiesPrintCss || window.RiderProfileUI.modulePrintCss,
        fitSinglePage: true,
        pageOrientation: 'portrait'
      });
    }

    var printBtn = document.getElementById('rider-act-print');
    var pdfBtn = document.getElementById('rider-act-pdf');
    if (printBtn) printBtn.addEventListener('click', function () { openActivitiesPrint('print'); });
    if (pdfBtn) pdfBtn.addEventListener('click', function () { openActivitiesPrint('pdf'); });
  });

  function calculateTotals() {
    let workingDays = 0;
    let validDays = 0;
    let invalidDays = 0;
    let offDays = 0;
    let totalOrders = 0;
    let totalRejected = 0;
    let totalHours = 0;
    let totalOntime = 0;
    let ontimeCount = 0;

    $('#dataTableBuilder tbody tr').each(function() {
      const delivered = parseFloat($(this).data('delivered')) || 0;
      const rejected = parseFloat($(this).data('rejected')) || 0;
      const hours = parseFloat($(this).data('hours')) || 0;
      const ontime = parseFloat($(this).data('ontime')) || 0;
      const valid = parseInt($(this).data('valid')) || 0;
      const invalid = parseInt($(this).data('invalid')) || 0;
      const off = parseInt($(this).data('off')) || 0;

      workingDays++;
      if (valid === 1) validDays++;
      if (invalid === 1) invalidDays++;
      if (off === 1) offDays++;
      totalOrders += delivered;
      totalRejected += rejected;
      totalHours += hours;
      if (ontime > 0) {
        totalOntime += ontime;
        ontimeCount++;
      }
    });

    const avgOntime = ontimeCount > 0 ? (totalOntime / ontimeCount) * 100 : 0;
    $('#working_days').text(workingDays);
    $('#valid_days').text(validDays);
    $('#invalid_days').text(invalidDays);
    $('#off_days').text(offDays);
    $('#total_orders').text(totalOrders.toLocaleString());
    $('#avg_ontime').text(avgOntime.toFixed(2) + '%');
    $('#total_rejected').text(totalRejected.toLocaleString());
    $('#total_hours').text(totalHours.toFixed(2));

    var root = document.getElementById('rider-activities-print-root');
    if (root) {
      root.setAttribute('data-working', String(workingDays));
      root.setAttribute('data-valid', String(validDays));
      root.setAttribute('data-invalid', String(invalidDays));
      root.setAttribute('data-off', String(offDays));
      root.setAttribute('data-orders', String(totalOrders));
      root.setAttribute('data-rejected', String(totalRejected));
      root.setAttribute('data-hours', totalHours.toFixed(2));
    }
  }
</script>
@endpush

@endsection