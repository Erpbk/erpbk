{!! Form::open(['route' => 'asset-categories.store', 'id' => 'formajax', 'class' => 'asset-category-form rider-doc-upload-form']) !!}

<div class="rider-doc-upload rider-dz-ui">
  <div class="rider-dz-card rider-dz-details">
    <h4><span>Category details</span></h4>
    <div class="rider-dz-in rider-dz-details-body">
      <div class="row g-3 text-start">
        <div class="form-group col-md-6">
          {!! Form::label('name', 'Category Name', ['class' => 'form-label']) !!}
          {!! Form::text('name', null, ['class' => 'form-control', 'required' => true, 'maxlength' => 255, 'placeholder' => 'e.g. Office Equipment']) !!}
        </div>
        <div class="form-group col-md-6">
          {!! Form::label('code', 'Code', ['class' => 'form-label']) !!}
          {!! Form::text('code', null, ['class' => 'form-control', 'maxlength' => 50, 'placeholder' => 'Optional code']) !!}
        </div>
        <div class="form-group col-12">
          {!! Form::label('description', 'Description', ['class' => 'form-label']) !!}
          {!! Form::textarea('description', null, ['class' => 'form-control', 'rows' => 2, 'placeholder' => 'Optional notes']) !!}
        </div>
        <div class="form-group col-md-6">
          <label class="form-label d-block">Status</label>
          <div class="form-check form-switch mt-2">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active_switch" checked>
            <label class="form-check-label" for="is_active_switch">Category enabled</label>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="rider-dz-card rider-dz-details mt-3">
    <h4><span>Depreciation defaults</span></h4>
    <div class="rider-dz-in rider-dz-details-body">
      @include('fixed_assets.partials.depreciation_fields', [
        'depreciationMethods' => $depreciationMethods,
        'depreciationFrequencies' => $depreciationFrequencies,
        'showSalvagePercent' => true,
        'showSalvageValue' => false,
      ])
      <div class="alert alert-info mt-3 mb-0">
        <small>Accounts are created under: Non-Current Assets → Fixed Assets → [category], Non-Current Assets → Accumulated Depreciation → Accumulated Depreciation - [category], and Operating Expenses → Depreciation Expense → Depreciation Expense - [category].</small>
      </div>
    </div>
  </div>
</div>

<div class="rider-dz-footer">
  <button type="button" class="rider-btn rider-btn-muted" data-bs-dismiss="modal">Cancel</button>
  <button type="submit" class="rider-btn">
    <i class="ti ti-device-floppy"></i>Save Category
  </button>
</div>

{!! Form::close() !!}

@include('files.partials.documents_upload_modal_styles')
<style>
  .asset-category-form .rider-dz-details-body textarea.form-control {
    height: auto;
    min-height: 72px;
    padding-top: 10px;
    padding-bottom: 10px;
  }
  .asset-category-form .rider-dz-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 14px;
  }
  .asset-category-form .rider-btn-muted {
    background: #e2e8f0;
    color: #334155;
  }
  .asset-category-form .form-check-input {
    width: 2.2em;
    height: 1.15em;
  }
</style>
