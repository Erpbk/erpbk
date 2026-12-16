@php
  $vehicleModels = $vehicleModels ?? collect();
  $bikeVehicleTypes = $bikeVehicleTypes ?? \App\Support\BikeVehicleTypes::types();
  $showVehicleModelsTab = ($moduleKey ?? '') === 'bike_list';
@endphp

@if($showVehicleModelsTab)
<div class="card mb-4">
  <div class="card-body d-flex justify-content-end">
    <button type="button"
      class="btn btn-primary"
      data-bs-toggle="modal"
      data-bs-target="#addBikeVehicleModelModal">
      <i class="ti ti-plus me-1"></i>
      Add company model
    </button>
  </div>
</div>

<div class="table-responsive">
  <table class="table table-bordered align-middle">
    <thead>
      <tr>
        <th style="width: 70px;">#</th>
        <th>Name</th>
        <th>Vehicle type</th>
        <th>Status</th>
        <th>Source</th>
        <th class="text-end" style="width: 140px;">Actions</th>
      </tr>
    </thead>
    <tbody>
      @forelse($vehicleModels as $index => $vm)
      @php
        $isShared = $vm->company_id === null || $vm->company_id === '';
        $isActive = (string) ($vm->status ?? '') === '1' || (int) ($vm->status ?? 0) === 1 || strcasecmp((string) ($vm->status ?? ''), 'active') === 0;
      @endphp
      <tr>
        <td class="align-middle">{{ $index + 1 }}</td>
        <td class="align-middle">{{ $vm->name }}</td>
        <td class="align-middle">{{ $vm->vehicle_type ?: '—' }}</td>
        <td class="align-middle">
          @if($isActive)
          <span class="badge bg-label-success">Active</span>
          @else
          <span class="badge bg-label-secondary">Inactive</span>
          @endif
        </td>
        <td class="align-middle">
          @if($isShared)
          <span class="badge bg-label-info" title="Shared catalog — read only">Shared</span>
          @else
          <span class="badge bg-label-primary">Company</span>
          @endif
        </td>
        <td class="text-end align-middle">
          @if($isShared)
          <span class="text-muted small" title="Shared models are managed by the system">View only</span>
          @else
          <div class="btn-group btn-group-sm" role="group">
            <button type="button"
              class="btn btn-outline-secondary btn-icon btn-edit-bike-vehicle-model"
              data-id="{{ $vm->id }}"
              data-name="{{ $vm->name }}"
              data-vehicle-type="{{ $vm->vehicle_type }}"
              data-status="{{ $isActive ? '1' : '0' }}"
              data-update-url="{{ route($settingsRoutePrefix . '.update-vehicle-model', array_merge($settingsRouteParams, ['id' => $vm->id])) }}"
              data-bs-toggle="modal"
              data-bs-target="#editBikeVehicleModelModal">
              <i class="ti ti-edit"></i>
            </button>
            <form method="POST"
              action="{{ route($settingsRoutePrefix . '.destroy-vehicle-model', array_merge($settingsRouteParams, ['id' => $vm->id])) }}"
              class="d-inline"
              onsubmit="return confirm('Delete this company vehicle model?')">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-outline-danger btn-icon">
                <i class="ti ti-trash"></i>
              </button>
            </form>
          </div>
          @endif
        </td>
      </tr>
      @empty
      <tr>
        <td colspan="6" class="text-center text-muted py-4">No vehicle models yet.</td>
      </tr>
      @endforelse
    </tbody>
  </table>
</div>

<div class="modal fade" id="addBikeVehicleModelModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" action="{{ route($settingsRoutePrefix . '.store-vehicle-model', $settingsRouteParams) }}">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title">Add company vehicle model</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" name="name" class="form-control" required maxlength="255">
          </div>
          <div class="mb-3">
            <label class="form-label">Vehicle type</label>
            <select name="vehicle_type" class="form-select" required>
              <option value="">Select type</option>
              @foreach($bikeVehicleTypes as $key => $label)
              <option value="{{ $key }}">{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select name="status" class="form-select">
              <option value="1" selected>Active</option>
              <option value="0">Inactive</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Save</button>
        </div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="editBikeVehicleModelModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="formEditBikeVehicleModel" method="POST">
        @csrf
        @method('PUT')
        <div class="modal-header">
          <h5 class="modal-title">Edit company vehicle model</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label class="form-label">Name</label>
            <input type="text" id="editBikeVehicleModelName" name="name" class="form-control" required maxlength="255">
          </div>
          <div class="mb-3">
            <label class="form-label">Vehicle type</label>
            <select id="editBikeVehicleModelType" name="vehicle_type" class="form-select" required>
              @foreach($bikeVehicleTypes as $key => $label)
              <option value="{{ $key }}">{{ $label }}</option>
              @endforeach
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Status</label>
            <select id="editBikeVehicleModelStatus" name="status" class="form-select">
              <option value="1">Active</option>
              <option value="0">Inactive</option>
            </select>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Update</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  document.addEventListener('show.bs.modal', function(e) {
    var btn = e.relatedTarget;
    if (!btn || !btn.classList.contains('btn-edit-bike-vehicle-model')) {
      return;
    }
    var form = document.getElementById('formEditBikeVehicleModel');
    if (!form) return;
    form.action = btn.getAttribute('data-update-url') || '';
    var nameInput = document.getElementById('editBikeVehicleModelName');
    var typeInput = document.getElementById('editBikeVehicleModelType');
    var statusInput = document.getElementById('editBikeVehicleModelStatus');
    if (nameInput) nameInput.value = btn.getAttribute('data-name') || '';
    if (typeInput) typeInput.value = btn.getAttribute('data-vehicle-type') || '';
    if (statusInput) statusInput.value = btn.getAttribute('data-status') || '1';
  });
</script>
@endif
