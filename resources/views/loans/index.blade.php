@extends('loans.viewindex')

@section('toolbar_right')
<button type="button" class="rl-btn icon" id="copyBtn" title="Copy table" aria-label="Copy table">
  <i class="ti ti-copy"></i>
</button>
<input class="rl-search" id="q" type="search" placeholder="Quick Search..." aria-label="Quick search" value="{{ request('quick_search') }}">
<button type="button" class="rl-btn openFilterSidebar" id="filterBtn">
  <i class="ti ti-search"></i> Filter
</button>
@endsection

@section('page_kpis')
@php
  $active = (int) ($summary['active_count'] ?? 0);
  $draft = (int) ($summary['draft_count'] ?? 0);
  $closed = (int) ($summary['closed_count'] ?? 0);
@endphp
<div class="lm-cards lm-cards--list">
  <div class="lm-card c-blue">
    <div class="l"><i class="ti ti-building-bank"></i> Active Loans</div>
    <div class="v">{{ $active }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-stack-2"></i>{{ ($active + $draft + $closed) }} {{ \Illuminate\Support\Str::plural('loan', $active + $draft + $closed) }} total</span>
    </div>
  </div>
  <div class="lm-card c-red">
    <div class="l"><i class="ti ti-scale"></i> Outstanding</div>
    <div class="v red">{{ \App\Helpers\Currency::format($summary['total_outstanding'] ?? 0, 2) }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-building-bank"></i>{{ $active }} {{ \Illuminate\Support\Str::plural('loan', $active) }}</span>
    </div>
  </div>
  <div class="lm-card c-green">
    <div class="l"><i class="ti ti-check"></i> Paid Principal</div>
    <div class="v">{{ \App\Helpers\Currency::format($summary['paid_principal'] ?? 0, 2) }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-building-bank"></i>{{ $active }} {{ \Illuminate\Support\Str::plural('loan', $active) }}</span>
    </div>
  </div>
  <div class="lm-card c-teal">
    <div class="l"><i class="ti ti-percentage"></i> Paid Interest</div>
    <div class="v">{{ \App\Helpers\Currency::format($summary['paid_interest'] ?? 0, 2) }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-building-bank"></i>{{ $active }} {{ \Illuminate\Support\Str::plural('loan', $active) }}</span>
    </div>
  </div>
  <div class="lm-card c-amber">
    <div class="l"><i class="ti ti-list"></i> Status</div>
    <div class="sr" style="color:#15803d"><span>Active</span><b>{{ $active }}</b></div>
    <div class="sr" style="color:#d97706"><span>Draft</span><b>{{ $draft }}</b></div>
    <div class="sr" style="color:#475569"><span>Closed</span><b>{{ $closed }}</b></div>
  </div>
</div>
@endsection

@section('page_content')
<div class="rl-tbox" id="tbox">
  @include('loans.table', ['data' => $data, 'favoriteLoanIds' => $favoriteLoanIds ?? []])
</div>
<div id="rlPagerWrap">
  @if(method_exists($data, 'links'))
  @include('components.riders-demo-pagination', ['paginator' => $data, 'entityLabel' => 'loans'])
  @endif
</div>
@endsection

@section('loan_page_after')
<div id="filterOverlay" class="filter-overlay"></div>
<div id="filterSidebar" class="filter-sidebar riders-filter-sidebar">
  <div class="filter-header">
    <h5>Filter</h5>
    <button type="button" class="btn-close" id="closeSidebar" aria-label="Close"></button>
  </div>
  <div class="filter-body" id="searchTopbody">
    <form id="filterForm" action="{{ route('loans.index') }}" method="GET">
      <div class="row">
        @if(auth()->user()->hasMultiplebranches())
        <div class="form-group col-md-12">
          <label for="branch_id">Branch</label>
          <select class="form-control" id="branch_id" name="branch_id">
            @foreach(auth()->user()->branchDropdown() as $bid => $bname)
            <option value="{{ $bid }}" {{ request('branch_id') == $bid ? 'selected' : '' }}>{{ $bname }}</option>
            @endforeach
          </select>
        </div>
        @endif
        <div class="form-group col-md-12">
          <label for="loan_number">Loan Number</label>
          <input type="text" name="loan_number" class="form-control" value="{{ request('loan_number') }}" placeholder="LN-2026-0001">
        </div>
        <div class="form-group col-md-12">
          <label for="bank_name">Lender Bank</label>
          <input type="text" name="bank_name" id="bank_name" class="form-control" value="{{ request('bank_name') }}" placeholder="Bank name">
        </div>
        <div class="form-group col-md-12">
          <label for="status">Status</label>
          <select class="form-control" id="status" name="status">
            <option value="" {{ request('status') ? '' : 'selected' }}>Select</option>
            <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
            <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
            <option value="closed" {{ request('status') == 'closed' ? 'selected' : '' }}>Closed</option>
            <option value="defaulted" {{ request('status') == 'defaulted' ? 'selected' : '' }}>Defaulted</option>
          </select>
        </div>
        <div class="form-group col-md-12">
          <label for="maturity_month">Maturity Month</label>
          <input type="month" name="maturity_month" class="form-control" value="{{ request('maturity_month') }}">
        </div>
        <div class="col-md-12 form-group text-center">
          <button type="submit" class="rl-btn mt-3"><i class="ti ti-filter"></i> Filter</button>
        </div>
      </div>
    </form>
  </div>
</div>
@endsection

@section('loan_page_script')
@include('delete_requests._confirm_delete_script', [
    'entityName' => 'Loan',
    'confirmText' => 'This will move the loan (and its installments) to the Recycle Bin, or submit a delete request if approval is required.',
])
<script>
function confirmDisburse(url) {
  Swal.fire({
    title: 'Disburse this loan?',
    text: 'This will create the COA account and post GL entries.',
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: 'Yes, disburse'
  }).then((result) => {
    if (!result.isConfirmed) return;
    $('#loading-overlay').show();
    $.ajax({
      url: url,
      type: 'POST',
      data: { _token: '{{ csrf_token() }}' },
      success: function(response) {
        $('#loading-overlay').hide();
        Swal.fire({ icon: 'success', title: 'Disbursed', text: response.message || 'Loan disbursed successfully.' }).then(() => location.reload());
      },
      error: function(xhr) {
        $('#loading-overlay').hide();
        Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Disbursement failed.' });
      }
    });
  });
}

$(document).ready(function() {
  $('#status, #branch_id').each(function () {
    $(this).select2({ dropdownParent: $('#searchTopbody'), allowClear: true, placeholder: 'Select' });
  });

  function refreshLoansTable(extra) {
    $('#loading-overlay').show();
    const params = $('#filterForm').serializeArray()
      .filter(f => f.name !== '_token' && String(f.value || '').trim() !== '');
    if (extra) {
      Object.keys(extra).forEach(function (k) {
        params.push({ name: k, value: extra[k] });
      });
    }
    const qs = $.param(params);
    $.get("{{ route('loans.index') }}", qs, function(data) {
      if (data.tableData) $('#tbox').html(data.tableData);
      if (data.pagination !== undefined) $('#rlPagerWrap').html(data.pagination);
      history.pushState(null, '', "{{ route('loans.index') }}" + (qs ? '?' + qs : ''));
      $('#loading-overlay').hide();
    }).fail(function () {
      $('#loading-overlay').hide();
    });
  }

  $('#filterForm').on('submit', function(e) {
    e.preventDefault();
    refreshLoansTable({ page: 1 });
  });

  $('#rlPagerWrap').on('click', 'a.rl-pg[data-page]', function (e) {
    e.preventDefault();
    refreshLoansTable({ page: this.dataset.page });
    const tbox = document.getElementById('tbox');
    if (tbox) tbox.scrollTop = 0;
  });
  $('#rlPagerWrap').on('change', '#rlPerPage', function () {
    refreshLoansTable({ per_page: this.value, page: 1 });
  });

  $('#filterBtn, .openFilterSidebar').on('click', function() {
    $('#filterSidebar').addClass('open');
    $('#filterOverlay').addClass('show');
  });
  $('#closeSidebar, #filterOverlay').on('click', function() {
    $('#filterSidebar').removeClass('open');
    $('#filterOverlay').removeClass('show');
  });

  $('#q').on('input', function () {
    const q = this.value.toLowerCase();
    $('#tbox tbody tr').each(function () {
      $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1);
    });
  });

  $('#copyBtn').on('click', function () {
    const rows = [];
    $('#tbox table tr').each(function () {
      const cols = [];
      $(this).find('th,td').each(function () { cols.push($(this).text().trim()); });
      rows.push(cols.join('\t'));
    });
    navigator.clipboard.writeText(rows.join('\n')).then(function () {
      Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Copied', showConfirmButton: false, timer: 1200 });
    });
  });
});
</script>
@endsection
