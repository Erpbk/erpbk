@php
  $__companySlug = \App\Support\CompanyRouteContext::slug();
  $vf = static fn (string $f): bool => field_visible('asset', $f);

  $settings = $settings ?? company_table('settings')->pluck('value', 'name')->toArray();
  $brand = $brand ?? app(\App\Services\Agreements\AgreementPdfBranding::class)
      ->forCompany(\App\Support\CompanyContext::id());

  $acquisitionTypeLabel = \App\Models\FixedAsset::acquisitionTypes()[$asset->acquisition_type ?? 'new_purchase']
      ?? ($asset->acquisition_type ?: '—');
  $methodLabel = \App\Models\AssetCategory::depreciationMethods()[$asset->depreciation_method]
      ?? ($asset->depreciation_method ?: '—');
  $frequencyLabel = \App\Models\AssetCategory::depreciationFrequencies()[$asset->depreciation_frequency ?? 'monthly']
      ?? ($asset->depreciation_frequency ?: '—');
  $statusLabel = \App\Models\FixedAsset::allStatuses()[$asset->status] ?? ucfirst((string) $asset->status);
  $statusBadgeClass = match ($asset->status) {
      'active' => 'bg-success',
      'draft' => 'bg-warning text-dark',
      'fully_depreciated' => 'bg-info',
      default => 'bg-secondary',
  };

  $bookValue = method_exists($asset, 'currentBookValue')
      ? (float) $asset->currentBookValue()
      : (float) $asset->acquisition_cost;
  $money = static fn ($n) => number_format((float) $n, 2);
  $currency = $settings['currency'] ?? (\App\Helpers\Common::getSetting('currency') ?? 'AED');

  $createdByName = '—';
  if (!empty($asset->created_by)) {
      $createdByName = optional(\App\Models\User::find($asset->created_by))->name ?? ('#'.$asset->created_by);
  }

  $narration = trim((string) ($asset->description ?: $asset->notes ?: ''));
  if ($narration === '') {
      $narration = ($asset->name ?: 'Fixed asset').' — '.($asset->category?->name ?: 'Uncategorized');
  }

  $assetNameDisplay = $asset->name ?: '—';
  $bikeUrl = $asset->bike_id
      ? route('bikes.show', array_filter(['company_slug' => $__companySlug, 'bike' => $asset->bike_id]))
      : null;

  $invoiceTitle = 'Fixed Asset';
  $invoiceSubtitle = trim(($asset->category?->name ?: 'Assets').($asset->bike_id ? ' · Vehicle' : ''));
  $invoiceNumber = $asset->asset_code ?: ('#'.$asset->id);
  $invoiceDateLabel = $asset->acquisition_date?->format('d M Y') ?: '';
  $billingLabel = $statusLabel;
@endphp

@include('invoices.partials.tax_invoice_styles')
@include('rider_invoices.partials.salary_slip_styles', [
  'brand' => $brand,
  'isPdf' => false,
])

<style>
  .fa-ss-wrap { padding: 2px 0 8px; }
  .fa-ss-wrap .invoice-box {
    max-width: 100%;
    margin: 0 auto;
    box-shadow: none;
    border: 1px solid #e5ebf5;
    border-radius: 10px;
    overflow: hidden;
  }
  .fa-ss-wrap .invoice-box .sheet { padding: 18px 18px 16px; }
  .fa-ss-wrap .controls {
    display: flex;
    flex-wrap: wrap;
    justify-content: flex-end;
    gap: 8px;
    margin: 0 0 12px;
  }
  .fa-ss-wrap .controls .btn {
    border-radius: 8px;
    font-weight: 600;
    font-size: 12.5px;
    padding: 6px 12px;
  }
  .fa-ss-wrap .fa-status-pill {
    display: inline-flex;
    align-items: center;
    border-radius: 999px;
    padding: 4px 10px;
    font-size: 12px;
    font-weight: 700;
  }
  .fa-ss-wrap .items-table .num {
    text-align: right;
    font-variant-numeric: tabular-nums;
    white-space: nowrap;
  }
  .fa-ss-wrap .items-table .ctr { text-align: center; }
  .fa-ss-wrap .status-label {
    display: inline-block;
    font-size: 11px;
    font-weight: 700;
    line-height: 1.1;
    padding: 3px 8px;
    border-radius: 999px;
  }
  .fa-ss-wrap .status-posted { color: #15803d; background: rgba(34, 197, 94, 0.12); }
  .fa-ss-wrap .status-skipped { color: #64748b; background: rgba(148, 163, 184, 0.16); }
  .fa-ss-wrap .status-pending { color: #92400e; background: rgba(245, 158, 11, 0.18); }
  .fa-ss-wrap .fa-doc-link {
    color: #2F5FCF;
    font-weight: 700;
    text-decoration: none;
  }
  .fa-ss-wrap .fa-doc-link:hover { text-decoration: underline; }
  .fa-ss-wrap .desc { margin: 0 0 14px; }
</style>

<div class="fa-ss-wrap voucher-modal-content">
  <div class="controls no-print">
    <span class="fa-status-pill badge {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
    @can('assets_edit')
    <a href="javascript:void(0);"
       class="btn btn-sm btn-outline-primary show-modal"
       data-size="xl"
       data-title="Edit Asset"
       data-action="{{ route('fixed-assets.edit', $asset->id) }}"
       data-collapse-sidebar="1">
      <i class="ti ti-edit me-1"></i> Edit
    </a>
    @endcan
    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
      <i class="ti ti-x me-1"></i> Close
    </button>
  </div>

  <div class="invoice-box invoice-layout-modern">
    <div class="band"></div>
    <div class="sheet">
      @include('rider_invoices.partials.salary_slip_header', [
        'settings' => $settings,
        'brand' => $brand,
        'invoiceTitle' => $invoiceTitle,
        'invoiceSubtitle' => $invoiceSubtitle,
        'invoiceNumber' => $invoiceNumber,
        'invoiceDateLabel' => $invoiceDateLabel,
        'billingLabel' => $billingLabel,
        'numberLabel' => 'Asset No',
        'dateLabel' => 'Date',
        'billingStampLabel' => 'Status',
        'isPdf' => false,
      ])

      <table class="parties-table" width="100%" cellpadding="0" cellspacing="0">
        <colgroup>
          <col style="width:49%">
          <col style="width:2%">
          <col style="width:49%">
        </colgroup>
        <tr>
          <td class="parties-cell" width="49%" valign="top">
            <div class="party">
              <div class="party-title">Asset Detail</div>
              <div class="party-grid">
                @if($vf('name'))
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Name</td>
                    <td class="v" width="68%">
                      <div class="party-val">
                        @if($bikeUrl)
                          <a class="fa-doc-link" href="{{ $bikeUrl }}" target="_blank" rel="noopener">{{ $assetNameDisplay }}</a>
                        @else
                          {{ $assetNameDisplay }}
                        @endif
                      </div>
                    </td>
                  </tr>
                </table>
                @endif

                @if($vf('asset_code'))
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Asset Code</td>
                    <td class="v" width="68%"><div class="party-val">{{ $asset->asset_code ?: '—' }}</div></td>
                  </tr>
                </table>
                @endif

                @if($vf('category_id'))
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Category</td>
                    <td class="v" width="68%"><div class="party-val">{{ $asset->category?->name ?: '—' }}</div></td>
                  </tr>
                </table>
                @endif

                @if($vf('branch_id'))
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Branch</td>
                    <td class="v" width="68%"><div class="party-val">{{ $asset->branch?->name ?: '—' }}</div></td>
                  </tr>
                </table>
                @endif

                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Serial No</td>
                    <td class="v" width="68%"><div class="party-val">{{ $asset->serial_number ?: '—' }}</div></td>
                  </tr>
                </table>

                @if($asset->bike_id)
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Vehicle</td>
                    <td class="v" width="68%">
                      <div class="party-val">
                        @if($bikeUrl)
                          <a class="fa-doc-link" href="{{ $bikeUrl }}" target="_blank" rel="noopener">{{ $assetNameDisplay }}</a>
                        @else
                          {{ $assetNameDisplay }}
                        @endif
                      </div>
                    </td>
                  </tr>
                </table>
                @endif

                @if($vf('status'))
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Status</td>
                    <td class="v" width="68%">
                      <div class="party-val-badge">
                        <span class="status-badge badge {{ $statusBadgeClass }}">{{ $statusLabel }}</span>
                      </div>
                    </td>
                  </tr>
                </table>
                @endif

                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Created By</td>
                    <td class="v" width="68%"><div class="party-val">{{ $createdByName }}</div></td>
                  </tr>
                </table>
              </div>
            </div>
          </td>
          <td class="parties-gap" width="2%">&nbsp;</td>
          <td class="parties-cell" width="49%" valign="top">
            <div class="party alt">
              <div class="party-title">Acquisition Detail</div>
              <div class="party-grid">
                @if($vf('acquisition_type'))
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Type</td>
                    <td class="v" width="68%"><div class="party-val">{{ $acquisitionTypeLabel }}</div></td>
                  </tr>
                </table>
                @endif

                @if($vf('acquisition_date'))
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Acquisition</td>
                    <td class="v" width="68%"><div class="party-val">{{ $asset->acquisition_date?->format('d M Y') ?: '—' }}</div></td>
                  </tr>
                </table>
                @endif

                @if($vf('in_service_date'))
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">In-Service</td>
                    <td class="v" width="68%"><div class="party-val">{{ $asset->in_service_date?->format('d M Y') ?: '—' }}</div></td>
                  </tr>
                </table>
                @endif

                @if($vf('acquisition_cost'))
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Cost</td>
                    <td class="v" width="68%"><div class="party-val">{{ $money($asset->acquisition_cost) }}</div></td>
                  </tr>
                </table>
                @endif

                @if($vf('salvage_value'))
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Salvage</td>
                    <td class="v" width="68%"><div class="party-val">{{ $money($asset->salvage_value) }}</div></td>
                  </tr>
                </table>
                @endif

                @if($asset->isOpeningBalance())
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Opening Acc. Dep</td>
                    <td class="v" width="68%"><div class="party-val">{{ $money($asset->opening_accumulated_depreciation) }}</div></td>
                  </tr>
                </table>
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Dep. As Of</td>
                    <td class="v" width="68%"><div class="party-val">{{ $asset->depreciation_as_of_date?->format('d M Y') ?: '—' }}</div></td>
                  </tr>
                </table>
                @endif

                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Method</td>
                    <td class="v" width="68%"><div class="party-val">{{ $methodLabel }}</div></td>
                  </tr>
                </table>
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Posting</td>
                    <td class="v" width="68%"><div class="party-val">{{ $frequencyLabel }}</div></td>
                  </tr>
                </table>
                <table class="party-line" width="100%" cellpadding="0" cellspacing="0">
                  <tr>
                    <td class="k" width="32%">Useful Life</td>
                    <td class="v" width="68%"><div class="party-val">{{ $asset->useful_life_months }} months</div></td>
                  </tr>
                </table>
              </div>
            </div>
          </td>
        </tr>
      </table>

      <div class="desc">
        <span class="t">Description</span>
        <p>{{ $narration }}</p>
      </div>

      <div class="tbl-wrap tbl-wrap-items">
        <table class="items-table" width="100%" cellpadding="0" cellspacing="0">
          <thead>
            <tr>
              <th class="ctr">#</th>
              <th class="ctr">Trans Date</th>
              <th class="ctr">Bill Month</th>
              <th class="num">Depreciation</th>
              <th class="num">Accumulated</th>
              <th class="num">Book Value</th>
              <th class="ctr">Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse($asset->depreciationSchedules as $row)
              <tr>
                <td class="ctr">{{ $row->period_number }}</td>
                <td class="ctr">{{ $row->period_date?->format('d/m/y') ?: '—' }}</td>
                <td class="ctr">{{ $row->period_date?->format('M-y') ?: '—' }}</td>
                <td class="num">{{ $money($row->depreciation_amount) }}</td>
                <td class="num">{{ $money($row->accumulated_depreciation) }}</td>
                <td class="num">{{ $money($row->book_value) }}</td>
                <td class="ctr">
                  @if($row->status === 'posted')
                    <span class="status-label status-posted">Posted</span>
                  @elseif($row->status === 'skipped')
                    <span class="status-label status-skipped">Skipped</span>
                  @else
                    <span class="status-label status-pending">Pending</span>
                  @endif
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="7" class="ctr text-muted">No depreciation schedule generated.</td>
              </tr>
            @endforelse
          </tbody>
          <tfoot>
            <tr class="accent-total">
              <td colspan="5" style="text-align:right;">Current Book Value</td>
              <td class="num">{{ $currency }} {{ $money($bookValue) }}</td>
              <td></td>
            </tr>
          </tfoot>
        </table>
      </div>

      @if($vf('acquisition_cost'))
      <div class="inv-totals-area" style="margin-top:8px;">
        <div class="inv-grand" style="max-width:360px;margin-left:auto;">
          <div class="inv-totals-row" style="display:flex;justify-content:space-between;gap:12px;">
            <span class="k" style="color:#dbe7ff;">Acquisition Cost</span>
            <span class="v" style="color:#fff;">{{ $currency }} {{ $money($asset->acquisition_cost) }}</span>
          </div>
          <div class="inv-totals-row" style="display:flex;justify-content:space-between;gap:12px;">
            <span class="k" style="color:#dbe7ff;">Salvage Value</span>
            <span class="v" style="color:#fff;">{{ $currency }} {{ $money($asset->salvage_value) }}</span>
          </div>
        </div>
      </div>
      @endif
    </div>
  </div>
</div>
