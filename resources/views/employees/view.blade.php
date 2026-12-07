@extends('layouts.app', ['hideModuleTopBarSlider' => true])

@section('title', 'Employee Profile')

@section('content')
@include('partials.entity_profile_styles')
<link rel="stylesheet" href="{{ asset('css/employees-demo.css') }}?v=20261102notes">
@if(isset($employee) && !request()->routeIs('employees.edit') && !request()->routeIs('employees.create'))
  <a href="{{ route('employees.index') }}" class="emp-back ghost-back">‹ Back to Employees</a>
@endif
<style>
  .emp-back.ghost-back {
    display: inline-flex; align-items: center; gap: 4px;
    height: 34px; padding: 0 12px; margin: 0 0 12px;
    border: 1px solid #e2e8f0; border-radius: 8px; background: #fff;
    color: #3A4256; font: 500 13px Inter, system-ui, sans-serif;
    text-decoration: none !important;
  }
  .emp-back.ghost-back:hover { background: #F7F8FB; color: #1e1ec8; border-color: #c7d2fe; }
  .myform .required:after {
    content: " *";
    color: red;
    font-weight: 200;
  }

  @media print {
    body .content {
      font-size: 18px !important;
    }
  }

  /* Status cards — matches rider profile (after shared styles so these win) */
  .entity-view-card #employee-status-cards {
    margin-top: 0.9rem;
    padding-top: 0.9rem;
    border-top: 1px solid #eef0f3;
    display: flex !important;
    flex-direction: column;
    gap: 0.85rem;
    grid-template-columns: none !important;
  }

  .entity-view-card #employee-status-cards .employee-status-group {
    min-width: 0;
    width: 100%;
  }

  .entity-view-card #employee-status-cards .employee-status-group-label {
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: #94a3b8;
    margin-bottom: 0.4rem;
    padding-left: 0.1rem;
  }

  .entity-view-card #employee-status-cards .employee-status-group-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 0.45rem;
  }

  .entity-view-card #employee-status-cards .status-card {
    min-width: 0;
    max-width: none;
    width: 100%;
    flex: unset;
    padding: 0 !important;
    background: #f8fafc;
    border: 1px solid #e8edf3;
    border-radius: 0.65rem;
    box-shadow: none;
    color: #1e293b;
    overflow: hidden;
    cursor: pointer;
  }

  .entity-view-card #employee-status-cards .status-card-main {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    padding: 0.65rem 0.7rem;
    min-height: 2.75rem;
  }

  .entity-view-card #employee-status-cards .status-card:hover {
    background: #fff;
    border-color: #c5d0de;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06);
  }

  .entity-view-card #employee-status-cards .status-card.active,
  .entity-view-card #employee-status-cards .status-card.active-success,
  .entity-view-card #employee-status-cards .status-card.active-info,
  .entity-view-card #employee-status-cards .status-card.active-danger {
    background: linear-gradient(135deg, #1e4b8e 0%, #2a5fa8 100%);
    border-color: #1e4b8e;
    box-shadow: 0 4px 12px rgba(30, 75, 142, 0.22);
    color: #fff;
  }

  .entity-view-card #employee-status-cards .status-icon {
    flex: 0 0 1.85rem;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 1.85rem;
    height: 1.85rem;
    font-size: 0.9rem;
    margin-bottom: 0;
    border-radius: 0.45rem;
    background: #fff;
    color: #64748b;
    border: 1px solid #e8edf3;
  }

  .entity-view-card #employee-status-cards .status-card.active .status-icon,
  .entity-view-card #employee-status-cards .status-card.active-success .status-icon,
  .entity-view-card #employee-status-cards .status-card.active-info .status-icon,
  .entity-view-card #employee-status-cards .status-card.active-danger .status-icon {
    background: rgba(255, 255, 255, 0.18);
    border-color: rgba(255, 255, 255, 0.28);
    color: #fff;
  }

  .entity-view-card #employee-status-cards .status-content {
    flex: 1 1 auto;
    min-width: 0;
    margin-bottom: 0;
  }

  .entity-view-card #employee-status-cards .status-title {
    font-size: 0.78rem;
    font-weight: 650;
    line-height: 1.25;
    color: #1e293b;
    margin-bottom: 0.05rem;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .entity-view-card #employee-status-cards .status-subtitle {
    font-size: 0.65rem;
    font-weight: 500;
    color: #94a3b8;
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .entity-view-card #employee-status-cards .status-card.active .status-title,
  .entity-view-card #employee-status-cards .status-card.active-success .status-title,
  .entity-view-card #employee-status-cards .status-card.active-info .status-title,
  .entity-view-card #employee-status-cards .status-card.active-danger .status-title {
    color: #fff;
  }

  .entity-view-card #employee-status-cards .status-card.active .status-subtitle,
  .entity-view-card #employee-status-cards .status-card.active-success .status-subtitle,
  .entity-view-card #employee-status-cards .status-card.active-info .status-subtitle,
  .entity-view-card #employee-status-cards .status-card.active-danger .status-subtitle {
    color: rgba(255, 255, 255, 0.75);
  }

  .entity-view-card #employee-status-cards .status-toggle {
    flex: 0 0 auto;
    margin: 0;
    display: flex;
    align-items: center;
  }

  .entity-view-card #employee-status-cards .status-radio,
  .entity-view-card #employee-status-cards .employee-top-option-checkbox {
    display: none;
  }

  .entity-view-card #employee-status-cards .toggle-switch {
    position: relative;
    width: 34px;
    height: 18px;
    background: #dbe3ee;
    border-radius: 999px;
    cursor: pointer;
    display: inline-block;
    transition: background 0.2s ease;
  }

  .entity-view-card #employee-status-cards .toggle-switch::after {
    display: none !important;
    content: none !important;
  }

  .entity-view-card #employee-status-cards .toggle-slider {
    position: absolute;
    top: 2px;
    left: 2px;
    width: 14px;
    height: 14px;
    background: #fff;
    border-radius: 50%;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.2);
    transition: transform 0.2s ease;
  }

  .entity-view-card #employee-status-cards .status-radio:checked+.toggle-switch,
  .entity-view-card #employee-status-cards .employee-top-option-checkbox:checked+.toggle-switch {
    background: rgba(255, 255, 255, 0.9);
  }

  .entity-view-card #employee-status-cards .status-radio:checked+.toggle-switch .toggle-slider,
  .entity-view-card #employee-status-cards .employee-top-option-checkbox:checked+.toggle-switch .toggle-slider {
    background: #1e4b8e;
    transform: translateX(16px);
  }

  .entity-view-card #employee-status-cards .status-card:not(.active) .status-radio:checked+.toggle-switch,
  .entity-view-card #employee-status-cards .status-card:not(.active) .employee-top-option-checkbox:checked+.toggle-switch {
    background: #1e4b8e;
  }

  .entity-view-card #employee-status-cards .status-card:not(.active) .status-radio:checked+.toggle-switch .toggle-slider,
  .entity-view-card #employee-status-cards .status-card:not(.active) .employee-top-option-checkbox:checked+.toggle-switch .toggle-slider {
    background: #fff;
  }

  .entity-view-card #employee-status-cards .status-card.loading {
    opacity: 0.7;
    pointer-events: none;
  }

  .entity-view-card #employee-status-cards .status-card.loading .toggle-switch {
    animation: emp-status-pulse 1s infinite;
  }

  @keyframes emp-status-pulse {
    0% {
      opacity: 1;
    }

    50% {
      opacity: 0.5;
    }

    100% {
      opacity: 1;
    }
  }

  .entity-view-card .user_list_content .is-whatsapp,
  .entity-view-card .user_list_content .is-whatsapp a {
    color: #16a34a;
  }

  .entity-view-card .user_list_content .is-phone,
  .entity-view-card .user_list_content .is-phone a {
    color: #2f6fed;
  }
</style>
@php
$employee = $employee ?? null;
if ($employee && !isset($result)) {
$result = $employee->toArray();
}
// Ledger-linked account for balance display (create form has no employee yet)
$account = null;
if (!request()->routeIs('employees.create') && isset($employee) && !empty($employee->account_id)) {
$account = App\Models\Accounts::find($employee->account_id);
}
$employeeTopViewCategories = collect();
if (isset($employee)) {
$employeeTopViewCategories = \App\Services\Permissions\TopBarPermissionSync::filterCategories(
'employees',
\App\Models\EmployeeTopCategory::with(['options' => function ($q) {
$q->where('is_active', 1)->orderBy('display_order')->orderBy('id');
}])->where('show_in_view_cards', 1)->orderBy('display_order')->orderBy('id')->get()
)->map(function ($category) {
$category->setRelation(
'options',
\App\Services\Permissions\TopBarOptionPermissionSync::filterOptions('employees', $category->options)
);
return $category;
})->filter(fn ($cat) => $cat->options->isNotEmpty())->values();
}
$currentStatus = isset($employee) ? (string) ($employee->status ?? 'active') : 'active';
$employeeStatusLabel = match ($currentStatus) {
'on_leave' => 'On Leave',
'inactive' => 'Inactive',
default => isset($employee) ? 'Active' : 'New',
};
$employeeStatusClass = $currentStatus === 'on_leave' ? 'is-vacation' : ($currentStatus === 'inactive' || !isset($employee) ? 'is-inactive' : '');
$employeeExpiry = isset($employee)
? \App\Support\EntityExpiry::countsFor('employee', $employee)
: ['info_expired' => 0, 'info_expiring' => 0, 'files_expired' => 0, 'files_expiring' => 0];
if (isset($employee)) {
$profile = company_table('files')
->where('type', 'employee')
->where('type_id', $employee->id)
->where(function ($query) {
$query->where('name', 'LIKE', '%photo%')
->orWhere('name', 'LIKE', '%Photo%')
->orWhere('name', 'LIKE', '%picture%')
->orWhere('name', 'LIKE', '%Picture%')
->orWhere('name', 'LIKE', '%profile%')
->orWhere('name', 'LIKE', '%Profile%');
})
->first();
if ($employee->profile_image) {
$image_name = $employee->profile_image_url;
} elseif (isset($profile)) {
$image_name = storage_url($profile->type . '/' . $profile->type_id . '/' . $profile->file_name);
} else {
$image_name = asset('uploads/default.png');
}
} else {
$image_name = asset('uploads/default.png');
}
$whatsappHtml = 'N/A';
if ($employee?->company_contact) {
$phone = preg_replace('/[^0-9]/', '', $employee->company_contact);
$whatsappNumber = '+971' . ltrim($phone, '0');
$whatsappHtml = '<a href="https://wa.me/' . $whatsappNumber . '" target="_blank">' . e($employee->company_contact) . '</a>';
}
$cardPhone = $employee?->personal_contact ?? $employee?->company_contact ?? null;
$cardEmail = $employee?->company_email ?? $employee?->personal_email ?? null;
$cardNationality = $employee?->nationality?->name ?? null;
$cardDob = !empty($employee?->dob) ? \App\Helpers\General::DateFormat($employee->dob) : null;
$cardAge = null;
if (!empty($employee?->dob)) {
try {
$dobDate = $employee->dob instanceof \Carbon\CarbonInterface
? $employee->dob->copy()->startOfDay()
: null;
if (! $dobDate) {
$dobRaw = trim((string) $employee->dob);
if ($dobRaw !== '' && $dobRaw !== '0000-00-00') {
if (preg_match('/^\d{4}-\d{2}-\d{2}/', $dobRaw)) {
$dobDate = \Carbon\Carbon::createFromFormat('Y-m-d', substr($dobRaw, 0, 10))->startOfDay();
} elseif (preg_match('/^\d{2}-\d{2}-\d{4}$/', $dobRaw)) {
$dobDate = \Carbon\Carbon::createFromFormat('d-m-Y', $dobRaw)->startOfDay();
} elseif (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $dobRaw)) {
$dobDate = \Carbon\Carbon::createFromFormat('d/m/Y', $dobRaw)->startOfDay();
} else {
$dobDate = \Carbon\Carbon::parse($dobRaw)->startOfDay();
}
}
}
if ($dobDate && $dobDate->isValid() && ! $dobDate->isFuture()) {
$years = (int) $dobDate->age;
$cardAge = $years . ($years === 1 ? ' Year' : ' Years');
}
} catch (\Throwable $e) {
$cardAge = null;
}
}
$cardDoj = !empty($employee?->doj) ? \App\Helpers\General::DateFormat($employee->doj) : null;
$cardAddress = trim((string) ($employee?->address ?? ''));
if ($cardAddress === '') {
$cardAddress = null;
}
@endphp

@php
  $employeeBalance = (isset($account) && $account)
    ? (App\Helpers\Accounts::getBalance($account->id) . ' ' . \App\Helpers\Currency::code())
    : ('0.00 ' . \App\Helpers\Currency::code());
  $employeeBalanceHtml = isset($employee)
    ? '<a href="' . e(route('employee.ledger', $employee->id)) . '">' . e($employeeBalance) . '</a>'
    : e($employeeBalance);
  $dash = '—';
  $branchLabel = $employee?->branch
    ? trim($employee->branch->name . (isset($employee->branch->code) ? ' (' . $employee->branch->code . ')' : ''))
    : $dash;
  $isEmpShowChrome = isset($employee) && ! request()->routeIs(['employees.edit', 'employees.create']);
@endphp
<div class="emp-demo {{ $isEmpShowChrome ? 'emp-prof' : 'row mb-5' }}">
  <div class="{{ $isEmpShowChrome ? 'emp-prof-side' : 'col-xl-3 col-md-5 col-lg-5 order-1 order-md-0' }}">
    <x-entity-profile-card
      icon="ti ti-user"
      :photo="$image_name"
      :is-active="$currentStatus === 'active' && isset($employee)"
      :status-label="$employeeStatusLabel"
      :status-class="$employeeStatusClass"
      status-id="employee-status-value-badge"
      name-id="employee-profile-name"
      :name="$employee?->name ?? 'New Employee'"
      :subtitle="$employee?->employee_id ?? ($empId ?? '—')"
      :edit-href="null"
      edit-title="Edit Employee Details"
      section-title="Basic Information">
      <x-slot name="photoAction">
        @if(isset($employee))
        <button type="button" class="entity-view-card-camera" id="employee-photo-edit-btn" title="Change photo" aria-label="Change photo">
          <i class="ti ti-camera"></i>
        </button>
        @endif
      </x-slot>
      <x-slot name="meta">
        <span class="badge bg-label-primary mt-2" id="employee-designation-badge">{{ $employee?->designation ?: '—' }}</span>
      </x-slot>
      <x-slot name="afterHero">
        @if(isset($employee))
        <div id="employee-photo-upload-form" class="mt-2 text-center" style="display: none;">
          <form action="{{ route('employees.updateSection', $employee->id) }}" method="POST" enctype="multipart/form-data" id="employee-photo-form">
            @csrf
            <div class="button-wrapper">
              <label for="employee-profile-image-upload" class="btn btn-sm btn-outline-primary me-2 mb-2" tabindex="0">
                <span class="d-none d-sm-inline">Change Photo</span>
                <i class="ti ti-upload d-sm-none"></i>
                <input type="file" id="employee-profile-image-upload" name="profile_image" class="account-file-input" hidden accept="image/png, image/jpeg" />
              </label>
              <input type="hidden" name="section" value="photo">
              <button type="submit" class="btn btn-sm btn-primary mb-2">Upload</button>
            </div>
          </form>
        </div>
        @endif
      </x-slot>
      {{-- HTML demo Basic Information set --}}
      <x-entity-profile-info-row icon="ti ti-phone" label="Phone" :value="$cardPhone ?: $dash" field-key="personal_contact" value-class="is-phone" />
      <x-entity-profile-info-row icon="ti ti-brand-whatsapp" label="WhatsApp" :value="$whatsappHtml === 'N/A' ? $dash : $whatsappHtml" :html="$whatsappHtml !== 'N/A'" field-key="company_contact_html" value-class="is-whatsapp" />
      <x-entity-profile-info-row icon="ti ti-mail" label="Email" :value="$cardEmail ?: $dash" field-key="company_email" />
      <x-entity-profile-info-row icon="ti ti-briefcase" label="Department" :value="$employee?->department?->name ?: $dash" field-key="department" />
      <x-entity-profile-info-row icon="ti ti-building" label="Branch" :value="$branchLabel" field-key="branch" />
      <x-entity-profile-info-row icon="ti ti-cash-banknote" label="Balance" :value="$employeeBalanceHtml" :html="true" />
      @unless($isEmpShowChrome)
      <x-entity-profile-info-row icon="ti ti-cash" label="Salary" :value="number_format($employee?->salary ?? 0, 2) . ' ' . \App\Helpers\Currency::code()" field-key="salary" />
      <x-entity-profile-info-row icon="ti ti-flag" label="Nationality" :value="$cardNationality" field-key="nationality" />
      <x-entity-profile-info-row icon="ti ti-calendar" label="Date of Birth" :value="$cardDob" field-key="dob" />
      <x-entity-profile-info-row icon="ti ti-cake" label="Age" :value="$cardAge" field-key="age" />
      <x-entity-profile-info-row icon="ti ti-calendar-due" label="Date of Joining" :value="$cardDoj" field-key="doj" />
      <x-entity-profile-info-row icon="ti ti-id" label="Emirates ID" :value="$employee?->emirate_id" field-key="emirate_id" />
      <x-slot name="footer">
        @if(isset($employee))
        @include('employees._status_cards', ['employee' => $employee, 'employeeTopViewCategories' => $employeeTopViewCategories])
        @endif
      </x-slot>
      @endunless
    </x-entity-profile-card>
  </div>

  <div class="{{ $isEmpShowChrome ? 'emp-prof-main' : 'col-xl-9 col-md-7 col-lg-7 order-0 order-md-1 position-relative' }}">
    <div class="{{ $isEmpShowChrome ? 'emp-prof-main-stack' : '' }}">
    <x-entity-profile-tabs>
      <li class="nav-item nav-priority-1">
        <a class="nav-link @if(request()->routeIs('employees.show') || request()->routeIs('employees.edit') || request()->routeIs('employees.create')) active @endif"
          @if(isset($employee)) href="{{ route('employees.show', $employee->id) }}" @else href="javascript:void(0);" @endif>
          <i class="ti ti-user-check ti-sm me-1_5"></i>Information
          @include('riders._document_status_badges', ['expiredCount' => $employeeExpiry['info_expired'], 'expiringCount' => $employeeExpiry['info_expiring']])
        </a>
      </li>
      @if(isset($employee))
      @can('employees_document_view')
      <li class="nav-item nav-priority-2">
        <a class="nav-link @if(request()->routeIs('employee.files')) active @endif"
          href="{{ route('employee.files', $employee->id) }}">
          <i class="ti ti-file-upload ti-sm me-1_5"></i>Files
          @include('riders._document_status_badges', ['expiredCount' => $employeeExpiry['files_expired'], 'expiringCount' => $employeeExpiry['files_expiring']])
        </a>
      </li>
      @endcan
      @can('employees_ledger_view')
      <li class="nav-item nav-priority-3">
        <a class="nav-link @if(request()->routeIs('employee.ledger')) active @endif"
          href="{{ route('employee.ledger', $employee->id) }}">
          <i class="ti ti-file-stack ti-sm me-1_5"></i>Ledger
        </a>
      </li>
      @endcan
      @can('employees_invoice_view')
      <li class="nav-item nav-priority-3b">
        <a class="nav-link @if(request()->routeIs('employee.invoices')) active @endif"
          href="{{ route('employee.invoices', $employee->id) }}">
          <i class="ti ti-file-invoice ti-sm me-1_5"></i>Invoices
        </a>
      </li>
      @endcan
      <li class="nav-item nav-priority-4">
        <a class="nav-link @if(request()->routeIs('employee.salary')) active @endif"
          href="{{ route('employee.salary', $employee->id) }}">
          <i class="ti ti-cash-banknote ti-sm me-1"></i>Salary
        </a>
      </li>
      @can('employees_attendance_view')
      <li class="nav-item nav-priority-5">
        <a class="nav-link @if(request()->routeIs('employee.attendance')) active @endif"
          href="{{ route('employee.attendance', $employee->id) }}">
          <i class="ti ti-calendar-check ti-sm me-1_5"></i>Attendance
        </a>
      </li>
      @endcan
      <li class="nav-item nav-priority-7">
        <a class="nav-link @if(request()->routeIs('employee.history')) active @endif"
          href="{{ route('employee.history', $employee->id) }}">
          <i class="ti ti-history ti-sm me-1_5"></i>History
        </a>
      </li>
      @can('email_create')
      <li class="nav-item nav-priority-7b">
        <a href="javascript:void(0);"
          data-action="{{ route('employee.sendemail', ['company_slug' => request()->route('company_slug'), 'id' => $employee->id]) }}"
          data-size="md"
          data-title="{{ ($employee->name ?? 'Employee') . ' (' . ($employee->employee_id ?? '') . ')' }}"
          class="nav-link show-modal">
          <i class="ti ti-mail ti-sm me-1_5"></i>Emails
        </a>
      </li>
      @endcan
      @if(\App\Support\CompanyModuleVisibility::enabled('visa_expense'))
      @if(\App\Support\VisaExpenseAccess::visibleInRiderTab())
      @php
        $visaExpenseAccount = company_table('expense_accounts')
          ->where('employee_id', $employee->id)
          ->where('module', 'visa')
          ->orderByDesc('id')
          ->first()
          ?? company_table('expense_accounts')
          ->where('employee_id', $employee->id)
          ->whereNotNull('renewal_category_id')
          ->orderByDesc('id')
          ->first();
        $employeeVisaExpiryCounts = \App\Support\EntityExpiry::visaExpenseCounts(null, (int) $employee->id, 30);
        $employeeVisaExpiredCount = $employeeVisaExpiryCounts['expired'] ?? 0;
        $employeeVisaExpiringCount = $employeeVisaExpiryCounts['expiring'] ?? 0;
      @endphp
      @if($visaExpenseAccount)
      <li class="nav-item nav-priority-6" @if($employeeVisaExpiredCount > 0 || $employeeVisaExpiringCount > 0) style="z-index: 5;" @endif>
        <a class="nav-link @if(Route::is('VisaExpense.generatentries') || Route::is('VisaExpense.showForRider')) active @endif"
          href="{{ \App\Support\VisaRenewalCategoryService::generatentriesUrl((int) $visaExpenseAccount->id) }}">
          <i class="ti ti-file-invoice ti-sm me-1_5"></i>Visa Expense
          @include('riders._document_status_badges', [
            'expiredCount' => $employeeVisaExpiredCount,
            'expiringCount' => $employeeVisaExpiringCount,
          ])
        </a>
      </li>
      @endif
      @endif
      @endif
      @endif
    </x-entity-profile-tabs>

    <div class="@if(request()->routeIs('employees.create') || request()->routeIs('employees.edit')) card @else card entity-info-section @endif mb-5" id="cardBody" style="margin-top: 12px; position: relative;">
      @yield('page_content')
      @yield('page-content')
    </div>
    </div>{{-- /.emp-prof-main-stack --}}
  </div>
</div>
@include('partials.entity_profile_nav_script')
@include('employees.action-buttons')

@endsection

@section('page-script')
<script>
  $(document).ready(function() {
    window.loadEmployeeProfileImagePreview = function(event) {
      var image = document.getElementById("output");
      if (image && event.target.files && event.target.files[0]) {
        image.src = URL.createObjectURL(event.target.files[0]);
      }
    };

    function refreshEmployeeSidebar(emp) {
      if (!emp) return;
      const nameEl = document.getElementById('employee-profile-name');
      if (nameEl && emp.name) nameEl.textContent = emp.name;
      if (emp.designation !== undefined) {
        const designationBadge = document.getElementById('employee-designation-badge');
        if (designationBadge) designationBadge.textContent = emp.designation || 'Not Set';
      }
      if (emp.status && typeof window.syncEmployeeStatusCards === 'function') {
        window.syncEmployeeStatusCards(emp.status);
      }
      document.querySelectorAll('[data-employee-field]').forEach((el) => {
        const key = el.getAttribute('data-employee-field');
        if (!key || emp[key] === undefined || emp[key] === null) return;
        if (key === 'company_contact_html') {
          el.innerHTML = emp[key] || 'N/A';
          return;
        }
        el.textContent = emp[key] === '' ? 'not-set' : emp[key];
      });
    }
    window.refreshEmployeeSidebar = refreshEmployeeSidebar;

    function employeePhotoNotify(message, type) {
      if (typeof showNotification === 'function') {
        showNotification(message, type);
      } else if (window.toastr) {
        toastr[type === 'success' ? 'success' : 'error'](message);
      } else {
        alert(message);
      }
    }

    const employeePhotoEditBtn = document.getElementById('employee-photo-edit-btn');
    const employeePhotoUploadPanel = document.getElementById('employee-photo-upload-form');
    if (employeePhotoEditBtn && employeePhotoUploadPanel) {
      employeePhotoEditBtn.addEventListener('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const isHidden = employeePhotoUploadPanel.style.display === 'none' ||
          window.getComputedStyle(employeePhotoUploadPanel).display === 'none';
        employeePhotoUploadPanel.style.display = isHidden ? 'block' : 'none';
      });
    }

    const employeeProfileImageInput = document.getElementById('employee-profile-image-upload');
    if (employeeProfileImageInput) {
      employeeProfileImageInput.addEventListener('change', function(e) {
        if (typeof window.loadEmployeeProfileImagePreview === 'function') {
          window.loadEmployeeProfileImagePreview(e);
        }
      });
    }

    const employeePhotoForm = document.getElementById('employee-photo-form');
    if (employeePhotoForm) {
      employeePhotoForm.addEventListener('submit', function(e) {
        e.preventDefault();
        e.stopPropagation();

        const fileInput = this.querySelector('input[name="profile_image"]');
        if (!fileInput || !fileInput.files || !fileInput.files.length) {
          employeePhotoNotify('Please choose a photo before uploading.', 'error');
          return;
        }

        const formData = new FormData(this);
        const submitBtn = this.querySelector('button[type="submit"]');
        if (submitBtn) submitBtn.disabled = true;

        fetch(this.action, {
            method: 'POST',
            headers: {
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
              'Accept': 'application/json',
              'X-Requested-With': 'XMLHttpRequest',
            },
            body: formData,
          })
          .then((r) => r.json().then((data) => ({
            ok: r.ok,
            data
          })))
          .then(({
            ok,
            data
          }) => {
            if (ok && data.success) {
              if (data.image_url) {
                const img = document.getElementById('output');
                if (img) img.src = data.image_url;
              }
              employeePhotoNotify(data.message || 'Photo updated', 'success');
              if (employeePhotoUploadPanel) employeePhotoUploadPanel.style.display = 'none';
              if (fileInput) fileInput.value = '';
            } else {
              let msg = data.message || 'Failed to upload photo';
              if (data.errors) {
                const flat = Object.values(data.errors).flat();
                if (flat.length) msg = flat.join(' ');
              }
              employeePhotoNotify(msg, 'error');
            }
          })
          .catch(() => employeePhotoNotify('Failed to upload photo', 'error'))
          .finally(() => {
            if (submitBtn) submitBtn.disabled = false;
          });
      });
    }

    const employeeStatusCards = document.getElementById('employee-status-cards');
    if (employeeStatusCards) {
      const employeeId = employeeStatusCards.getAttribute('data-employee-id');
      const updateStatusUrl = "{{ route('employee.update-status') }}";
      const updateFieldUrl = "{{ route('employee.update-profile-field') }}";
      const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
      const employeeTopOptionDateModalEl = document.getElementById('employeeTopOptionDateModal');
      const employeeTopOptionModal = employeeTopOptionDateModalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal ?
        new bootstrap.Modal(employeeTopOptionDateModalEl) :
        null;
      let pendingEmployeeChange = null;

      function employeeTopOptionTodayYmd() {
        const t = new Date();
        return t.getFullYear() + '-' + String(t.getMonth() + 1).padStart(2, '0') + '-' + String(t.getDate()).padStart(2, '0');
      }

      function openEmployeeDateModal(label) {
        const nameEl = document.getElementById('employeeTopOptionModalStatusName');
        if (nameEl) nameEl.textContent = label || 'Change';
        const dateInput = document.getElementById('employeeTopOptionEffectiveDate');
        const today = employeeTopOptionTodayYmd();
        if (dateInput) {
          dateInput.max = today;
          dateInput.value = today;
        }
        if (employeeTopOptionModal) {
          employeeTopOptionModal.show();
        } else {
          showNotification('Date dialog is unavailable', 'error');
          pendingEmployeeChange = null;
        }
      }

      window.syncEmployeeStatusCards = function syncEmployeeStatusCards(activeStatus) {
        const map = {
          active: 'employee-status-active-card',
          on_leave: 'employee-status-leave-card',
          inactive: 'employee-status-inactive-card',
        };
        Object.keys(map).forEach((key) => {
          const card = document.getElementById(map[key]);
          const radio = card ? card.querySelector('input[name="employee_status_toggle"]') : null;
          const subtitle = card ? card.querySelector('.status-subtitle') : null;
          if (!card) return;
          const isActive = activeStatus === key;
          card.classList.toggle('active', isActive);
          card.classList.remove('active-success', 'active-info', 'active-danger');
          if (radio) radio.checked = isActive;
          if (subtitle) subtitle.textContent = isActive ? 'Assigned' : 'Tap to set';
        });
        const badge = document.getElementById('employee-status-value-badge');
        if (badge) {
          const label = (activeStatus || 'active').replace('_', ' ');
          badge.textContent = label.charAt(0).toUpperCase() + label.slice(1);
          badge.className = 'entity-view-card-active' + (
            activeStatus === 'active' ? '' :
            activeStatus === 'inactive' ? ' is-inactive' : ' is-vacation'
          );
        }
      }

      function syncEmployeeTopOptionCards(column) {
        employeeStatusCards.querySelectorAll('.employee-top-option-card[data-column="' + column + '"]').forEach((c) => {
          const cb = c.querySelector('.employee-top-option-checkbox');
          const subtitle = c.querySelector('.status-subtitle');
          const isActive = !!(cb && cb.checked);
          c.classList.toggle('active', isActive);
          c.classList.remove('active-success', 'active-info', 'active-danger');
          if (subtitle) subtitle.textContent = isActive ? 'Assigned' : 'Tap to set';
        });
      }

      function getActiveEmployeeStatus() {
        const checked = employeeStatusCards.querySelector('input[name="employee_status_toggle"]:checked');
        return checked ? checked.value : 'active';
      }

      function submitEmployeeStatusChange(status, effectiveDate) {
        const card = document.getElementById(
          status === 'active' ? 'employee-status-active-card' :
          status === 'on_leave' ? 'employee-status-leave-card' : 'employee-status-inactive-card'
        );
        if (card) card.classList.add('loading');

        return fetch(updateStatusUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify({
              employee_id: employeeId,
              status: status,
              effective_date: effectiveDate,
            }),
          })
          .then((r) => r.json().then((data) => ({
            ok: r.ok,
            data
          })))
          .then(({
            ok,
            data
          }) => {
            if (ok && data.success) {
              syncEmployeeStatusCards(status);
              refreshEmployeeSidebar(data.employee);
              showNotification(data.message || 'Status updated', 'success');
              return true;
            }
            const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Failed to update status');
            showNotification(msg, 'error');
            syncEmployeeStatusCards(getActiveEmployeeStatus());
            return false;
          })
          .catch(() => {
            showNotification('Failed to update status', 'error');
            syncEmployeeStatusCards(getActiveEmployeeStatus());
            return false;
          })
          .finally(() => {
            if (card) card.classList.remove('loading');
          });
      }

      function submitEmployeeFieldChange(checkbox, value, effectiveDate) {
        const column = checkbox.getAttribute('data-column');
        const card = checkbox.closest('.status-card');
        const categoryName = card ? card.getAttribute('data-category') : null;
        if (!column) return Promise.resolve(false);
        if (card) card.classList.add('loading');

        const payload = {
          employee_id: employeeId,
          column: column,
          value: value,
          category_name: categoryName,
        };
        if (value) payload.effective_date = effectiveDate;

        return fetch(updateFieldUrl, {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'Accept': 'application/json',
              'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(payload),
          })
          .then((r) => r.json().then((data) => ({
            ok: r.ok,
            data
          })))
          .then(({
            ok,
            data
          }) => {
            if (ok && data.success) {
              if (value) {
                employeeStatusCards.querySelectorAll('.employee-top-option-card[data-column="' + column + '"]').forEach((c) => {
                  const cb = c.querySelector('.employee-top-option-checkbox');
                  if (cb && cb !== checkbox) cb.checked = false;
                });
                checkbox.checked = true;
              } else {
                checkbox.checked = false;
              }
              syncEmployeeTopOptionCards(column);
              refreshEmployeeSidebar(data.employee);
              showNotification(data.message || 'Updated', 'success');
              return true;
            }
            const msg = data.message || (data.errors ? Object.values(data.errors).flat().join(' ') : 'Failed to update');
            showNotification(msg, 'error');
            return false;
          })
          .catch(() => {
            showNotification('Failed to update', 'error');
            return false;
          })
          .finally(() => {
            if (card) card.classList.remove('loading');
          });
      }

      employeeStatusCards.addEventListener('click', function(e) {
        const toggleArea = e.target.closest('.status-toggle');
        if (!toggleArea || !employeeStatusCards.contains(toggleArea)) return;

        const radio = toggleArea.querySelector('input[name="employee_status_toggle"]');
        if (radio) {
          if (radio.checked) return;
          e.preventDefault();
          e.stopPropagation();
          const titleEl = radio.closest('.status-card')?.querySelector('.status-title');
          pendingEmployeeChange = {
            type: 'status',
            status: radio.value,
          };
          openEmployeeDateModal(titleEl ? titleEl.textContent.trim() : 'Status');
          return;
        }

        const checkbox = toggleArea.querySelector('.employee-top-option-checkbox');
        if (checkbox) {
          if (checkbox.checked) return;
          e.preventDefault();
          e.stopPropagation();
          const card = checkbox.closest('.status-card');
          const titleEl = card ? card.querySelector('.status-title') : null;
          pendingEmployeeChange = {
            type: 'field',
            checkbox: checkbox,
            value: checkbox.getAttribute('data-value'),
          };
          openEmployeeDateModal(titleEl ? titleEl.textContent.trim() : 'Option');
        }
      }, true);

      if (employeeTopOptionDateModalEl) {
        employeeTopOptionDateModalEl.addEventListener('hidden.bs.modal', function() {
          pendingEmployeeChange = null;
        });
      }

      document.getElementById('employeeTopOptionDateSave')?.addEventListener('click', function() {
        const pending = pendingEmployeeChange;
        if (!pending) return;
        const dateInput = document.getElementById('employeeTopOptionEffectiveDate');
        const effectiveDate = dateInput ? dateInput.value : '';
        const today = employeeTopOptionTodayYmd();
        if (!effectiveDate) {
          showNotification('Please select an effective date', 'error');
          return;
        }
        if (effectiveDate > today) {
          showNotification('Future dates are not allowed', 'error');
          return;
        }

        if (pending.type === 'status') {
          submitEmployeeStatusChange(pending.status, effectiveDate).then((ok) => {
            if (ok && employeeTopOptionModal) employeeTopOptionModal.hide();
          });
          return;
        }

        if (pending.type === 'field' && pending.checkbox) {
          submitEmployeeFieldChange(pending.checkbox, pending.value, effectiveDate).then((ok) => {
            if (ok && employeeTopOptionModal) employeeTopOptionModal.hide();
          });
        }
      });

      employeeStatusCards.addEventListener('change', function(e) {
        const target = e.target;
        if (!employeeId || !csrfToken) return;

        if (target.classList.contains('employee-top-option-checkbox') && !target.checked) {
          submitEmployeeFieldChange(target, null, null).then((ok) => {
            if (!ok) target.checked = true;
          });
        }
      });
    }

    // Function to show notifications
    function showNotification(message, type) {
      const $notification = $('<div>', {
        class: `notification notification-${type}`,
        html: `
                <div class="notification-content">
                    <i class="ti ti-${type === 'success' ? 'check' : 'x'}"></i>
                    <span>${message}</span>
                </div>
            `,
        css: {
          position: 'fixed',
          top: '20px',
          right: '20px',
          background: type === 'success' ? '#28a745' : '#dc3545',
          color: 'white',
          padding: '12px 20px',
          borderRadius: '8px',
          boxShadow: '0 4px 12px rgba(0, 0, 0, 0.15)',
          zIndex: 9999,
          animation: 'slideIn 0.3s ease',
          maxWidth: '300px'
        }
      });

      $('body').append($notification);

      setTimeout(() => {
        $notification.css('animation', 'slideOut 0.3s ease');
        setTimeout(() => {
          $notification.remove();
        }, 300);
      }, 3000);
    }

    // Add CSS for notifications if not already present
    if (!$('#notification-styles').length) {
      $('<style>', {
        id: 'notification-styles',
        text: `
                @keyframes slideIn {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
                @keyframes slideOut {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }
                .notification-content {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                }
            `
      }).appendTo('head');
    }
  });
</script>
@endsection