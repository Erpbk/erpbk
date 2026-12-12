@php
  $isCredit = $closingBalance < 0;
  $absBalance = abs($closingBalance);
  $ledgerPaginator = $ledgerPaginator ?? null;
  $perPage = $ledgerPaginator ? $ledgerPaginator->perPage() : 25;
  $__companySlug = \App\Support\CompanyRouteContext::slug();
  $isGlobalLinked = $account->isLinkedToGlobalAccount();
  $isActive = (int) $account->status === 1;
  $coaMenuCount = 0;
@endphp
<div class="chart-account-detail-panel coa-detail module-list" data-account-id="{{ $account->id }}">
  <div class="coa-detail__top">
    <div class="coa-detail__identity min-w-0">
      <div class="coa-detail__badges">
        <span class="coa-pill">{{ $account->account_type ?: 'Account' }}</span>
        @if($account->account_code)
        <span class="coa-pill coa-pill--code">{{ $account->account_code }}</span>
        @endif
        @if($account->is_fixed || $isGlobalLinked)
        <span class="coa-pill coa-pill--fixed">Fixed</span>
        @endif
        @if($isActive)
        <span class="coa-pill coa-pill--ok">Active</span>
        @else
        <span class="coa-pill">Inactive</span>
        @endif
      </div>
      <h5 class="coa-detail__title">{{ $account->name }}</h5>
    </div>
    <div class="coa-detail__actions">
      @can('accounts_coa_edit')
      @if(!$isGlobalLinked && !$account->is_locked)
      <a href="javascript:void(0);" class="coa-ico-btn show-modal"
        data-action="{{ route('accounts.edit', ['company_slug' => $__companySlug, 'id' => $account->id]) }}"
        data-size="lg" data-title="Edit Account" title="Edit">
        <i class="fa fa-pencil"></i>
      </a>
      @endif
      @endcan
      <div class="rl-dd coa-detail-dd">
        <button type="button" class="coa-ico-btn" id="coaDetailActBtn" aria-haspopup="true" aria-expanded="false" title="More options">
          <i class="fa fa-ellipsis-v"></i>
        </button>
        <div class="rl-menu coa-detail-menu" id="coaDetailActMenu" hidden role="menu">
          <div class="rl-menu-hd">
            <span class="rl-menu-hd-bar" aria-hidden="true"></span>
            <b>Account Actions</b>
          </div>
          <div class="rl-menu-body">
            @can('accounts_coa_edit')
            @if(!$isGlobalLinked)
            @if(!$account->is_locked)
            @php $coaMenuCount++; @endphp
            <a role="menuitem" class="mi show-modal" href="javascript:void(0);"
               data-action="{{ route('accounts.edit', ['company_slug' => $__companySlug, 'id' => $account->id]) }}"
               data-size="lg" data-title="Edit Account">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M12 20h9" /><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z" />
              </svg>
              <span><b>Edit</b><small>Update account details</small></span>
            </a>
            @endif
            @php $coaMenuCount++; @endphp
            <button type="button" role="menuitem" class="mi toggle-status"
                    data-id="{{ $account->id }}"
                    data-url="{{ route('accounts.toggleStatus', ['company_slug' => $__companySlug, 'id' => $account->id]) }}"
                    data-active="{{ $isActive ? '1' : '0' }}">
              @if($isActive)
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9" /><path d="M10 9v6M14 9v6" />
              </svg>
              <span><b>Mark as Inactive</b><small>Disable this account</small></span>
              @else
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="12" cy="12" r="9" /><path d="M10 8l6 4-6 4V8z" />
              </svg>
              <span><b>Mark as Active</b><small>Enable this account</small></span>
              @endif
            </button>
            @endif
            @endcan
            @php $coaMenuCount++; @endphp
            <a role="menuitem" class="mi" href="{{ route('accounts.ledger', ['company_slug' => $__companySlug]) }}?account={{ $account->id }}">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" />
                <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
              </svg>
              <span><b>Full ledger</b><small>Open the full ledger report</small></span>
            </a>
            @can('accounts_coa_delete')
            @if(!$isGlobalLinked && !$account->is_locked)
            @php $coaMenuCount++; @endphp
            <button type="button" role="menuitem" class="mi mi-danger delete-account"
                    data-id="{{ $account->id }}"
                    data-url="{{ route('accounts.destroy', ['company_slug' => $__companySlug, 'id' => $account->id]) }}">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6" />
              </svg>
              <span><b>Delete</b><small>Move this account to trash</small></span>
            </button>
            @endif
            @endcan
          </div>
          <div class="rl-menu-ft">Account · {{ $coaMenuCount }} actions</div>
        </div>
      </div>
      <button type="button" class="coa-ico-btn chart-detail-close" title="Close" aria-label="Close">
        <i class="fa fa-times"></i>
      </button>
    </div>
  </div>

  <div class="coa-balance">
    <div class="coa-balance__label">Closing balance</div>
    <div class="coa-balance__value">
      {{ number_format($absBalance, 2) }}
      <span class="coa-balance__side">{{ $isCredit ? 'Cr' : 'Dr' }}</span>
    </div>
    @if($account->notes)
    <p class="coa-balance__notes">{{ $account->notes }}</p>
    @endif
  </div>

  <div class="coa-ledger">
    <div class="coa-ledger__head">
      <h6 class="coa-ledger__title">Ledger</h6>
    </div>
    <div class="coa-ledger__table-wrap ledger-table-scroll">
      <table class="coa-ledger__table ledger-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Voucher No.</th>
            <th>Transaction Details</th>
            <th>Type</th>
            <th class="text-end">Debit</th>
            <th class="text-end">Credit</th>
          </tr>
        </thead>
        <tbody id="ledgerTableBody">
          @if($ledgerPaginator && $ledgerPaginator->count() > 0)
            @include('accounts._ledger_entries_rows', ['transactions' => $ledgerPaginator->items()])
          @else
            <tr>
              <td colspan="6" class="text-center text-muted py-4">No transactions yet.</td>
            </tr>
          @endif
        </tbody>
      </table>
    </div>
  </div>

  @if($ledgerPaginator && $ledgerPaginator->total() > 0)
  @php
    $lpCurrent = (int) $ledgerPaginator->currentPage();
    $lpLast = max(1, (int) $ledgerPaginator->lastPage());
    $lpNums = [];
    for ($p = 1; $p <= $lpLast; $p++) {
      if ($p === 1 || $p === $lpLast || abs($p - $lpCurrent) <= 1) {
        $lpNums[] = $p;
      } elseif (end($lpNums) !== '…') {
        $lpNums[] = '…';
      }
    }
  @endphp
  <div id="ledgerPagination" class="rl-pager coa-ledger__pager"
    data-account-id="{{ $account->id }}" data-per-page="{{ $perPage }}">
    <div class="d-flex align-items-center gap-2 flex-wrap rl-pager-left">
      <span class="info ledger-pagination-info">
        Showing {{ $ledgerPaginator->firstItem() }}-{{ $ledgerPaginator->lastItem() }} of {{ number_format($ledgerPaginator->total()) }} entries
      </span>
      <select class="rl-per-page ledger-per-page" aria-label="Rows per page">
        @foreach ([10, 25, 50, 100] as $opt)
          <option value="{{ $opt }}" @selected((int) $perPage === $opt)>{{ $opt }}</option>
        @endforeach
      </select>
    </div>
    <div class="rl-pages ledger-pagination-controls">
      @if($lpCurrent <= 1)
        <span class="rl-pg disabled ledger-page-prev">‹ Previous</span>
      @else
        <button type="button" class="rl-pg ledger-page-prev" data-page="{{ $lpCurrent - 1 }}">‹ Previous</button>
      @endif
      @foreach($lpNums as $n)
        @if($n === '…')
          <span class="rl-pg disabled">…</span>
        @elseif($n === $lpCurrent)
          <span class="rl-pg cur ledger-page-info" aria-current="page">{{ $n }}</span>
        @else
          <button type="button" class="rl-pg ledger-page-num" data-page="{{ $n }}">{{ $n }}</button>
        @endif
      @endforeach
      @if($lpCurrent >= $lpLast)
        <span class="rl-pg disabled ledger-page-next">Next ›</span>
      @else
        <button type="button" class="rl-pg ledger-page-next" data-page="{{ $lpCurrent + 1 }}">Next ›</button>
      @endif
    </div>
  </div>
  @endif

  <div class="coa-detail__footer">
    <a href="{{ $ledgerUrl }}" class="coa-detail__full-link" target="_blank">
      Open full ledger report
      <i class="fa fa-external-link"></i>
    </a>
  </div>
</div>
