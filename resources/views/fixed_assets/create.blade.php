{!! Form::open(['route' => 'fixed-assets.store', 'id' => 'formajax', 'class' => 'fixed-asset-form rider-doc-upload-form']) !!}

<div class="rider-doc-upload rider-dz-ui">
  <div class="rider-dz-card rider-dz-details">
    <h4><span>Asset details</span></h4>
    <div class="rider-dz-in rider-dz-details-body">
      <div class="row g-3 text-start">
        <div class="form-group col-md-4">
          {!! Form::label('asset_category_id', 'Asset Category', ['class' => 'form-label']) !!}
          <select name="asset_category_id" id="asset_category_id" class="form-control select2" required>
            <option value="">Select category</option>
            @foreach($categories as $category)
              @php $acc = $category->assetAccount; @endphp
              <option value="{{ $category->id }}"
                data-method="{{ $category->depreciation_method }}"
                data-frequency="{{ $category->depreciation_frequency }}"
                data-life="{{ $category->useful_life_months }}"
                data-salvage-percent="{{ $category->salvage_value_percent }}"
                data-asset-account-id="{{ $category->asset_account_id }}"
                data-asset-account-name="{{ $acc?->name ?? $category->name }}"
                data-code="{{ $category->code }}"
                data-is-vehicles="{{ $category->isVehicles() ? '1' : '0' }}">
                {{ $category->name }}
              </option>
            @endforeach
          </select>
        </div>
        @include('fixed_assets.partials.asset_identity_fields', [
          'availableBikes' => $availableBikes ?? [],
          'nameValue' => null,
          'bikeIdValue' => null,
        ])
        <div class="form-group col-md-4">
          {!! Form::label('asset_code', 'Asset Code', ['class' => 'form-label']) !!}
          {!! Form::text('asset_code', null, ['class' => 'form-control', 'placeholder' => 'Leave blank to auto-generate']) !!}
          <small class="text-muted">Leave blank to auto-generate.</small>
        </div>
        <div class="form-group col-md-4">
          {!! Form::label('serial_number', 'Serial Number', ['class' => 'form-label']) !!}
          {!! Form::text('serial_number', null, ['class' => 'form-control', 'id' => 'serial_number']) !!}
        </div>
        <div class="form-group col-md-4">
          {!! Form::label('branch_id', 'Branch', ['class' => 'form-label']) !!}
          {!! Form::select('branch_id', auth()->user()->branchDropdown(true), null, ['class' => 'form-control select2', 'required' => true, 'id' => 'branch_id']) !!}
        </div>
        <div class="form-group col-md-4">
          {!! Form::label('acquisition_date', 'Acquisition Date', ['class' => 'form-label']) !!}
          {!! Form::date('acquisition_date', date('Y-m-d'), ['class' => 'form-control', 'required' => true, 'id' => 'acquisition_date']) !!}
          <small class="text-muted" id="acquisition_date_help">Date the asset was purchased.</small>
        </div>
        <div class="form-group col-md-4">
          {!! Form::label('in_service_date', 'In-Service Date', ['class' => 'form-label']) !!}
          {!! Form::date('in_service_date', date('Y-m-d'), ['class' => 'form-control', 'required' => true, 'id' => 'in_service_date']) !!}
          <small class="text-muted" id="in_service_date_help">Depreciation schedule is based on this date.</small>
        </div>
        <div class="form-group col-md-4">
          {!! Form::label('acquisition_cost', 'Acquisition Cost', ['class' => 'form-label']) !!}
          {!! Form::number('acquisition_cost', null, ['class' => 'form-control', 'step' => '0.01', 'min' => '0.01', 'required' => true, 'id' => 'acquisition_cost']) !!}
        </div>
        <div class="form-group col-12">
          {!! Form::label('description', 'Description', ['class' => 'form-label']) !!}
          {!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => 'Optional description']) !!}
        </div>
      </div>
    </div>
  </div>

  <div class="rider-dz-card rider-dz-details mt-3">
    <h4><span>Acquisition</span></h4>
    <div class="rider-dz-in rider-dz-details-body">
      <div class="row g-3 text-start">
        @include('fixed_assets.partials.acquisition_fields')
        @include('fixed_assets.partials.past_depreciation_fields')
      </div>
    </div>
  </div>

  <div class="rider-dz-card rider-dz-details mt-3">
    <h4><span>Status &amp; posting</span></h4>
    <div class="rider-dz-in rider-dz-details-body">
      <div class="row g-3 text-start">
        @include('fixed_assets.partials.status_acquisition_fields', [
          'creditAccounts' => $creditAccounts,
          'statusValue' => 'draft',
          'acquisitionPostingValue' => 'already_posted',
        ])
      </div>
    </div>
  </div>

  <div class="rider-dz-card rider-dz-details mt-3">
    <h4><span>Depreciation settings</span></h4>
    <div class="rider-dz-in rider-dz-details-body">
      @include('fixed_assets.partials.depreciation_fields', [
        'depreciationMethods' => $depreciationMethods,
        'depreciationFrequencies' => $depreciationFrequencies,
        'showSalvagePercent' => false,
        'showSalvageValue' => true,
        'salvageValueAmount' => 0,
      ])
      <div class="row g-3 text-start mt-1">
        <div class="form-group col-12">
          {!! Form::label('notes', 'Notes', ['class' => 'form-label']) !!}
          {!! Form::textarea('notes', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => 'Optional notes']) !!}
        </div>
      </div>
    </div>
  </div>
</div>

<div class="rider-dz-footer">
  <button type="button" class="rider-btn rider-btn-muted" data-bs-dismiss="modal">Cancel</button>
  <button type="submit" class="rider-btn">
    <i class="ti ti-device-floppy"></i>Save Asset
  </button>
</div>

{!! Form::close() !!}

@include('files.partials.documents_upload_modal_styles')
<style>
  .fixed-asset-form .rider-dz-details-body textarea.form-control {
    height: auto;
    min-height: 72px;
    padding-top: 10px;
    padding-bottom: 10px;
  }
  .fixed-asset-form .rider-dz-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 14px;
  }
  .fixed-asset-form .rider-btn-muted {
    background: #e2e8f0;
    color: #334155;
  }
  .fixed-asset-form .select2-container { width: 100% !important; }
</style>

<script>
(function () {
    var defaultsTemplate = @json(route('fixed-assets.category-defaults', ['categoryId' => '__ID__']));
    var scriptUrl = @json(asset('js/fixed_asset_form.js') . '?v=' . (@filemtime(public_path('js/fixed_asset_form.js')) ?: time()));
    var $form = $('.fixed-asset-form').last();

    function boot() {
        if (typeof window.initFixedAssetForm !== 'function') return;
        window.initFixedAssetForm({
            $form: $form,
            lastMonthStart: @json(\App\Models\FixedAsset::lastMonthStartDate()->toDateString()),
            getCategoryDefaultsUrl: function (form) {
                var id = (form || $form).find('#asset_category_id').val() || '0';
                return defaultsTemplate.replace('__ID__', id);
            }
        });
    }

    if (typeof window.initFixedAssetForm === 'function') {
        boot();
    } else {
        $.getScript(scriptUrl).done(boot);
    }
})();
</script>
