@php
  $companySlug = $companySlug ?? request()->route('company_slug');
  $assignModule = $assignModule ?? '';
  $preselectedModule = old('assigned_modules', $assignModule !== '' ? $assignModule : '');
  $groupKey = $groupKey ?? 'rider_agreements';
  $modules = $modules ?? [];
@endphp

{!! Form::open([
  'url' => route('agreements.store-agreement', ['company_slug' => $companySlug]),
  'method' => 'POST',
  'id' => 'formajax',
  'class' => 'rider-doc-upload-form agreement-create-form',
]) !!}
  @csrf
  <input type="hidden" name="group_key" value="{{ $groupKey }}">
  @if($assignModule !== '')
    <input type="hidden" name="return_module" value="{{ $assignModule }}">
  @endif

  <div class="rider-doc-upload rider-dz-ui">
    <div class="rider-dz-card rider-dz-details">
      <h4><span>Agreement details</span></h4>
      <div class="rider-dz-in rider-dz-details-body">
        <div class="row g-3 text-start">
          <div class="col-md-6">
            <label class="form-label" for="agreement_name">Agreement name <span class="text-danger">*</span></label>
            <input type="text" name="agreement_name" id="agreement_name" class="form-control" value="{{ old('agreement_name') }}" required placeholder="e.g. Bike Rider Contract">
          </div>
          <div class="col-md-6">
            <label class="form-label" for="agreement_code">Agreement code <span class="text-danger">*</span></label>
            <input type="text" name="agreement_code" id="agreement_code" class="form-control" value="{{ old('agreement_code') }}" required placeholder="e.g. RIDER_CONTRACT">
          </div>
          <div class="col-12">
            <label class="form-label" for="agreement_description">Description</label>
            <textarea name="description" id="agreement_description" class="form-control" rows="3" placeholder="Optional notes">{{ old('description') }}</textarea>
          </div>
          <div class="col-12">
            <label class="form-label">Module <span class="text-danger">*</span></label>
            <p class="text-muted small mb-2">Assign to one module, or choose <strong>General</strong> for every module.</p>
            <select name="assigned_modules" id="assigned_modules" class="form-control form-select" required>
              <option value="">Select module</option>
              @foreach($modules as $moduleKey => $label)
                <option value="{{ $moduleKey }}" {{ (string) $preselectedModule === (string) $moduleKey ? 'selected' : '' }}>{{ $label }}</option>
              @endforeach
            </select>
            @error('assigned_modules')
              <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
          </div>
          <div class="col-md-6">
            <label class="form-label d-block">Status</label>
            <div class="form-check form-switch mt-2">
              <input type="hidden" name="status" value="0">
              <input class="form-check-input" type="checkbox" name="status" value="1" id="statusSwitch" {{ old('status', true) ? 'checked' : '' }}>
              <label class="form-check-label" for="statusSwitch">Agreement enabled</label>
            </div>
          </div>
        </div>
      </div>
    </div>

    <p class="text-muted small mt-2 mb-0 px-1">
      After saving, open Edit to set letterhead, template style, and contract content.
    </p>
  </div>

  <div class="rider-dz-footer">
    <button type="submit" class="rider-btn">
      <i class="ti ti-device-floppy"></i>Create Agreement
    </button>
  </div>
{!! Form::close() !!}

@include('files.partials.documents_upload_modal_styles')

<style>
  .rider-dz-details-body textarea.form-control {
    height: auto;
    min-height: 88px;
    padding-top: 10px;
    padding-bottom: 10px;
  }
  .agreement-create-form .form-check-input {
    width: 2.2em;
    height: 1.15em;
  }
</style>
