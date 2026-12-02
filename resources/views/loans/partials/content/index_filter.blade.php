{{-- Filter chrome for loans index; kept beside the fragment so soft-nav can re-bind after swap. --}}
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
