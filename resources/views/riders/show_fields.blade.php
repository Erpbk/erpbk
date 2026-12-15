@extends('riders.view')
@section('page_content')
<div id="rider-details-print-root">
@if(isset($fieldsByCategory) && count($fieldsByCategory) > 0)
  @include('riders.show_fields_by_category')
@else
@php
  $dateExpired = function ($date) {
      if ($date === null || $date === '') {
          return false;
      }
      $ts = strtotime((string) $date);
      return $ts !== false && $ts <= strtotime(date('Y-m-d'));
  };
@endphp
<div data-rfp-entity="rider">
<div class="card border">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center w-100 gap-2">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <div class="rider-hic" aria-hidden="true"><i class="ti ti-user"></i></div>
                <div class="rider-htt"><b>Personal Information</b></div>
            </div>
            <button type="button" class="btn btn-sm edit-btn" data-section="personal">
                <i class="ti ti-edit me-1"></i>
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 form-group col-3">
                <label class="required">Rider ID </label>
                <p>{{ $result['rider_id'] ?? '' }}</p>
            </div>
            {{-- <!--col-->
            <div class="col-md-3 form-group col-3">
                <label>Courier ID </label>
                <p>{{@$result['courier_id']}}</p>
        </div> --}}
        <!--col-->
        <div class="col-md-3 form-group col-3">
            <label>Rider Name </label>
            <p>{{@$result['name']}}</p>
        </div>
        <!--col-->
        <div class="col-md-3 form-group col-3">
            <label>Date of Joining </label>
            <p>{{@App\Helpers\General::DateFormat($result['doj'])}}</p>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>Rider Contact</label>
            <p>{{@$result['personal_contact']}}</p>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>Company Contact</label>
            <p>{{@$result['company_contact']}}</p>
        </div>
        <!--col-->
        <div class="col-md-3 form-group col-3">
            <label>Email ID </label>
            <p>{{@$result['email']}}</p>
        </div>
        <!--col-->
        <div class="col-md-3 form-group col-3">
            <label>Nationality </label>
            <p>{{$rider?->country?->name}}</p>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>Passport </label>
            <p>{{@$result['passport']}}</p>
        </div>
        <div class="col-md-3 form-group col-3">
            <label @if($dateExpired($result['passport_expiry'] ?? null)) style="color:red;" @endif>Passport Expiry
                @include('riders._document_field_badges', ['fieldKey' => 'passport_expiry'])
            </label>
            <p @if($dateExpired($result['passport_expiry'] ?? null)) style="color:red;" @endif>{{@App\Helpers\General::DateFormat($result['passport_expiry'] ?? null)}}</p>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>Ethnicity</label>
            <p>{{@$result['ethnicity']}}</p>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>Academic Qualification</label>
            <p>{{@$result['academic_qualification'] ?: '—'}}</p>
        </div>
        <!--col-->
        <div class="col-md-3 form-group col-3">
            <label>DOB </label>
            <p>{{@App\Helpers\General::DateFormat($result['dob'])}}</p>
        </div>
    </div>

</div>
<!-- Edit Form for Personal Information -->
<div class="card-body edit-form" id="edit-personal" style="display: none;" data-rfp-entity="rider">
    <form class="section-form" data-section="personal" data-rfp-entity="rider" enctype="multipart/form-data">
        @csrf
        <div class="row">
            <div class="col-md-3 form-group col-3">
                <label class="required">Rider ID</label>
                <input type="text" class="form-control form-control-sm" name="rider_id" value="{{ $result['rider_id'] ?? '' }}" @fieldReadonly('rider', 'rider_id')>
            </div>
            {{-- <div class="col-md-3 form-group col-3">
                    <label>Courier ID</label>
                    <input type="text" class="form-control form-control-sm" name="courier_id" value="{{@$result['courier_id']}}">
        </div> --}}
        <div class="col-md-3 form-group col-3">
            <label>Rider Name</label>
            <input type="text" class="form-control form-control-sm" name="name" value="{{@$result['name']}}" @fieldReadonly('rider', 'name')>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>Rider Contact</label>
            <input type="text" class="form-control form-control-sm" name="personal_contact" value="{{@$result['personal_contact']}}" @fieldReadonly('rider', 'personal_contact')>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>Date of Joining</label>
            <input type="date" class="form-control form-control-sm" name="doj" value="{{@$result['doj']}}" @fieldReadonly('rider', 'doj')>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>Email ID</label>
            <input type="email" class="form-control form-control-sm" name="email" value="{{@$result['email']}}" @fieldReadonly('rider', 'email')>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>Nationality</label>
            <select class="form-control form-control-sm select2" name="nationality" @fieldReadonly('rider', 'nationality')>
                @foreach($countries as $id => $name)
                <option value="{{$id}}" {{ ($result['nationality'] ?? null) == $id ? 'selected' : '' }}>{{$name}}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>Passport</label>
            <input type="text" class="form-control form-control-sm" name="passport" value="{{@$result['passport']}}" @fieldReadonly('rider', 'passport')>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>Passport Expiry</label>
            <input type="date" class="form-control form-control-sm" name="passport_expiry" value="{{@$result['passport_expiry']}}" @fieldReadonly('rider', 'passport_expiry')>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>Ethnicity</label>
            <input type="text" class="form-control form-control-sm" name="ethnicity" value="{{@$result['ethnicity']}}" @fieldReadonly('rider', 'ethnicity')>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>Academic Qualification</label>
            <input type="text" class="form-control form-control-sm" name="academic_qualification" value="{{@$result['academic_qualification']}}" @fieldReadonly('rider', 'academic_qualification')>
        </div>
        <div class="col-md-3 form-group col-3">
            <label>DOB</label>
            <input type="date" class="form-control form-control-sm" name="dob" value="{{@$result['dob']}}" @fieldReadonly('rider', 'dob')>
        </div>
</div>
<div class="row mt-3">
    <div class="col-12">
        <button type="submit" class="btn btn-success btn-sm">
            <i class="ti ti-check me-1"></i>Update
        </button>
        <button type="button" class="btn btn-secondary btn-sm cancel-edit">
            <i class="ti ti-x me-1"></i>
        </button>
    </div>
</div>
</form>
</div>
</div>

<div class="card border">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center w-100 gap-2">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <div class="rider-hic" aria-hidden="true"><i class="ti ti-id"></i></div>
                <div class="rider-htt"><b>Visa & Registerations</b></div>
            </div>
            <button type="button" class="btn btn-sm edit-btn" data-section="visa">
                <i class="ti ti-edit me-1"></i>
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 form-group col-3">
                <label>Licence No </label>
                <p>{{@$result['license_no']}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label @if($dateExpired($result['license_expiry'] ?? null)) style="color:red;" @endif>Licence Expiry
                    @include('riders._document_field_badges', ['fieldKey' => 'license_expiry'])
                </label>
                <p @if($dateExpired($result['license_expiry'] ?? null)) style="color:red;" @endif>{{@App\Helpers\General::DateFormat($result['license_expiry'] ?? null)}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label>Road Permit No.</label>
                <p>{{$result['road_permit'] ?? ''}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label @if($dateExpired($result['road_permit_expiry'] ?? null)) style="color:red;" @endif>ROAD PERMIT EXPIRY
                    @include('riders._document_field_badges', ['fieldKey' => 'road_permit_expiry'])
                </label>
                <p @if($dateExpired($result['road_permit_expiry'] ?? null)) style="color:red;" @endif>{{@App\Helpers\General::DateFormat($result['road_permit_expiry'] ?? null)}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label>Visa Status</label>
                <p>{{@$result['visa_status']}}</p>

            </div>
            <div class="col-md-3 form-group col-3">
                <label>Passport Handover </label>
                <p>{{@$result['passport_handover']}}</p>
            </div>
        </div>
    </div>
    <!-- Edit Form for Visa & Registrations -->
    <div class="card-body edit-form" id="edit-visa" style="display: none;">
        <form class="section-form" data-section="visa" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-md-3 form-group col-3">
                    <label>Licence No</label>
                    <input type="text" class="form-control form-control-sm" name="license_no" value="{{@$result['license_no']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Licence Expiry</label>
                    <input type="date" class="form-control form-control-sm" name="license_expiry" value="{{@$result['license_expiry']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Road Permit</label>
                    <input type="text" class="form-control form-control-sm" name="road_permit" value="{{@$result['road_permit']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Road Permit Expiry</label>
                    <input type="date" class="form-control form-control-sm" name="road_permit_expiry" value="{{@$result['road_permit_expiry']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Visa Status</label>
                    <input type="text" class="form-control form-control-sm" name="visa_status" value="{{@$result['visa_status']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Passport Handover</label>
                    <input type="text" class="form-control form-control-sm" name="passport_handover" value="{{@$result['passport_handover']}}">
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="ti ti-check me-1"></i>Update
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm cancel-edit">
                        <i class="ti ti-x me-1"></i>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>


<div class="card border">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center w-100 gap-2">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <div class="rider-hic" aria-hidden="true"><i class="ti ti-briefcase"></i></div>
                <div class="rider-htt"><b>Job Detail</b></div>
            </div>
            <button type="button" class="btn btn-sm edit-btn" data-section="job">
                <i class="ti ti-edit me-1"></i>
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <!--col-->
            <div class="col-md-3 form-group col-3">
                <label>Emirate ID </label>
                <p>{{@$result['emirate_id']}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label @if($dateExpired($result['emirate_exp'] ?? null)) style="color:red;" @endif>EID EXP Date
                    @include('riders._document_field_badges', ['fieldKey' => 'emirate_exp'])
                </label>
                <p @if($dateExpired($result['emirate_exp'] ?? null)) style="color:red;" @endif>{{@App\Helpers\General::DateFormat($result['emirate_exp'] ?? null)}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label>Fleet Supervisor </label>
                <p>{{@$result['fleet_supervisor']}}</p>

            </div>
            <div class="col-md-3 form-group col-3">
                <label>Salary Model </label>
                <p>{{@$result['salary_model']}}</p>

            </div>
            <div class="col-md-3 form-group col-3">
                <label>Vendor </label>
                <p>{{@$rider->vendor->name}}</p>

            </div>
            <div class="col-md-3 form-group col-3">
                <label>Recruiter </label>
                <p>{{@$rider->recruiter->name}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label>Visa Sponsor</label>
                <p>{{@$result['visa_sponsor']}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label>Occupation on Visa </label>
                <p>{{@$result['visa_occupation']}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label>VAT</label>
                <p>{{ (int) ($result['vat'] ?? 2) === 1 ? 'Apply on Invoice' : 'No' }}</p>
            </div>
        </div>
    </div>
    <!-- Edit Form for Job Detail -->
    <div class="card-body edit-form" id="edit-job" style="display: none;">
        <form class="section-form" data-section="job" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-md-3 form-group col-3">
                    <label>Emirate ID</label>
                    <input type="text" class="form-control form-control-sm" name="emirate_id" value="{{@$result['emirate_id']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>EID EXP Date</label>
                    <input type="date" class="form-control form-control-sm" name="emirate_exp" value="{{@$result['emirate_exp']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Fleet Supervisor</label>
                    <select class="form-control form-control-sm select2" name="fleet_supervisor">
                        <option value="">Select Fleet Supervisor</option>
                        @php
                        $supervisorRow = company_table('dropdowns')
                        ->where('label', 'Fleet Supervisor')
                        ->whereNotNull('values')
                        ->first();
                        $fleetSupervisors = [];
                        if ($supervisorRow && $supervisorRow->values) {
                        $fleetSupervisors = json_decode($supervisorRow->values, true);
                        }
                        @endphp
                        @foreach($fleetSupervisors as $supervisor)
                        <option value="{{ $supervisor }}" {{ @$result['fleet_supervisor'] == $supervisor ? 'selected' : '' }}>{{ $supervisor }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Salary Model</label>
                    <input type="text" class="form-control form-control-sm" name="salary_model" value="{{@$result['salary_model']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Vendor</label>
                    <select class="form-control form-control-sm select2" name="VID">
                        @foreach($vendors as $id => $name)
                        <option value="{{$id}}" {{ ($result['VID'] ?? null) == $id ? 'selected' : '' }}>{{$name}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Recruiter</label>
                    <select class="form-control form-control-sm select2" name="recruiter_id">
                        <option value="">Select Recruiter</option>
                        @foreach(company_table('recruiters')->where('status', 1)->get() as $key => $value)
                        <option value="{{$value->id}}" {{ ($result['recruiter_id'] ?? null) == $value->id ? 'selected' : '' }}>{{$value->name}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Visa Sponsor</label>
                    <input type="text" class="form-control form-control-sm" name="visa_sponsor" value="{{@$result['visa_sponsor']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Occupation on Visa</label>
                    <input type="text" class="form-control form-control-sm" name="visa_occupation" value="{{@$result['visa_occupation']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>VAT</label>
                    <div class="form-check">
                        <input type="hidden" name="vat" value="2" />
                        <input type="checkbox" name="vat" id="vat_edit" class="form-check-input" value="1" {{ @$result['vat'] == 1 ? 'checked' : '' }} />
                        <label for="vat_edit" class="pt-0">Apply on Invoice</label>
                    </div>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="ti ti-check me-1"></i>Update
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm cancel-edit">
                        <i class="ti ti-x me-1"></i>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>


<div class="card border">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center w-100 gap-2">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <div class="rider-hic" aria-hidden="true"><i class="ti ti-id-badge-2"></i></div>
                <div class="rider-htt"><b>Labor Info</b></div>
            </div>
            <button type="button" class="btn btn-sm edit-btn" data-section="labor">
                <i class="ti ti-edit me-1"></i>
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 form-group col-3">
                <label>Person Code</label>
                <p>{{@$result['person_code']}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label>Labor Card Number</label>
                <p>{{@$result['labor_card_number']}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label @if($dateExpired($result['labor_card_expiry'] ?? null)) style="color:red;" @endif>Labor Card Expiry
                    @include('riders._document_field_badges', ['fieldKey' => 'labor_card_expiry'])
                </label>
                <p @if($dateExpired($result['labor_card_expiry'] ?? null)) style="color:red;" @endif>{{@App\Helpers\General::DateFormat($result['labor_card_expiry'] ?? null)}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label>Insurance</label>
                <p>{{@$result['insurance']}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label @if($dateExpired($result['insurance_expiry'] ?? null)) style="color:red;" @endif>Insurance Expiry
                    @include('riders._document_field_badges', ['fieldKey' => 'insurance_expiry'])
                </label>
                <p @if($dateExpired($result['insurance_expiry'] ?? null)) style="color:red;" @endif>{{@App\Helpers\General::DateFormat($result['insurance_expiry'] ?? null)}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label>Policy No: </label>
                <p>{{@$result['policy_no']}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label>WPS: </label>
                <p>{{@$result['wps']}}</p>
            </div>
            <div class="col-md-3 form-group col-3">
                <label>Salary Card:</label>
                <p>{{@$result['c3_card']}}</p>
            </div>
        </div>
    </div>
    <!-- Edit Form for Labor Info -->
    <div class="card-body edit-form" id="edit-labor" style="display: none;">
        <form class="section-form" data-section="labor" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-md-3 form-group col-3">
                    <label>Person Code</label>
                    <input type="text" class="form-control form-control-sm" name="person_code" value="{{@$result['person_code']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Labor Card Number</label>
                    <input type="text" class="form-control form-control-sm" name="labor_card_number" value="{{@$result['labor_card_number']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Labor Card Expiry</label>
                    <input type="date" class="form-control form-control-sm" name="labor_card_expiry" value="{{@$result['labor_card_expiry']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Insurance</label>
                    <input type="text" class="form-control form-control-sm" name="insurance" value="{{@$result['insurance']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Insurance Expiry</label>
                    <input type="date" class="form-control form-control-sm" name="insurance_expiry" value="{{@$result['insurance_expiry']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Policy No:</label>
                    <input type="text" class="form-control form-control-sm" name="policy_no" value="{{@$result['policy_no']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>WPS:</label>
                    <input type="text" class="form-control form-control-sm" name="wps" value="{{@$result['wps']}}">
                </div>
                <div class="col-md-3 form-group col-3">
                    <label>Salary Card:</label>
                    {!! Form::select('c3_card',
                    Common::Dropdowns('c3-card'),
                    null,
                    [
                    'class' => 'form-select',
                    'placeholder' => 'Select Sallary Type'
                    ]) !!}
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="ti ti-check me-1"></i>Update
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm cancel-edit">
                        <i class="ti ti-x me-1"></i>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Additional Information Section -->
<div class="card border">
    <div class="card-header">
        <div class="d-flex justify-content-between align-items-center w-100 gap-2">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <div class="rider-hic" aria-hidden="true"><i class="ti ti-info-circle"></i></div>
                <div class="rider-htt"><b>Additional Information</b></div>
            </div>
            <button type="button" class="btn btn-sm edit-btn" data-section="additional">
                <i class="ti ti-edit me-1"></i>
            </button>
        </div>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-3 form-group col-3">
                <label>Rider Reference</label>
                <p>{{@$result['rider_reference']}}</p>
            </div>
            <div class="col-md-9 form-group col-9">
                <label>Other Details</label>
                <p>{{@$result['other_details']}}</p>
            </div>
        </div>
    </div>
    <!-- Edit Form for Additional Information -->
    <div class="card-body edit-form" id="edit-additional" style="display: none;">
        <form class="section-form" data-section="additional" enctype="multipart/form-data">
            @csrf
            <div class="row">
                <div class="col-md-3 form-group col-3">
                    <label>Rider Reference</label>
                    <input type="text" class="form-control form-control-sm" name="rider_reference" value="{{@$result['rider_reference']}}">
                </div>
                <div class="col-md-9 form-group col-9">
                    <label>Other Details</label>
                    <textarea class="form-control form-control-sm" name="other_details" rows="2">{{@$result['other_details']}}</textarea>
                </div>
            </div>
            <div class="row mt-3">
                <div class="col-12">
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="ti ti-check me-1"></i>Update
                    </button>
                    <button type="button" class="btn btn-secondary btn-sm cancel-edit">
                        <i class="ti ti-x me-1"></i>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
</div>
@endif
</div>{{-- /#rider-details-print-root --}}

{{-- <div class="row m-1 border">
  <div class="col-md-4 border-right border-bottom" style="height: 45px;">
      <b>Name</b><br/> {{@$rider->name}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Rider ID</b><br /> {{@$rider->rider_id}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Contact</b><br /> {{@$rider->personal_contact}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Rider ID</b><br /> {{@$rider->rider_id}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Vendor</b><br /> {{@$rider->vendor->name}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Company Contact</b><br /> {{@$rider->company_contact}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Nationality</b><br /> {{@$rider->nationality}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Email ID</b><br /> {{@$rider->email}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Email ID</b><br /> {{@$rider->email}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Visa Sponsor</b><br /> {{@$rider->visa_sponsor}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Occupation On Visa</b><br /> {{@$rider->visa_occupation}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Visa Status</b><br /> {{@$rider->visa_status}}
</div>

<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>CDM Deposit ID</b><br /> {{@$rider->cdm_deposit_id}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Mashreq ID</b><br /> {{@$rider->mashreq_id}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Date of Joining</b><br /> {{@$rider->doj}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Project</b><br /> {{@$rider->project->name}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Designation</b><br /> {{@$rider->designation}}
</div>

<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Ethnicity</b><br /> {{@$rider->ethnicity}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>DOB</b><br /> {{@$rider->dob}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Branded Plate Number</b><br /> {{@$rider->branded_plate_no}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Fleet Supervisor</b><br /> {{@$rider->fleet_supervisor}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Passport Handover</b><br /> {{@$rider->passport_handover}}
</div>
<div class="col-md-4 border-right border-bottom" style="min-height: 45px;">
    <b>Status</b><br />
    @include('riders._status_badges', [
        'current' => \App\Models\Riders::currentStatusDisplay($rider ?? null),
        'rider' => $rider ?? null,
        'wrapperClass' => 'align-items-start',
    ])
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Emirate (Hub)</b><br /> {{@$rider->emirate_hub}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Emirate ID</b><br /> {{@$rider->emirate_id}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Licence No</b><br /> {{@$rider->license_no}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>Passport</b><br /> {{@$rider->passport}}
</div>

<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>WPS</b><br /> {{@$rider->wps}}
</div>
<div class="col-md-4 border-right border-bottom" style="height: 45px;">
    <b>C3 Card</b><br /> {{@$rider->c3_card}}
</div>
<div class="col-md-12">
    <b>Other Details</b><br /> {{@$rider->other_details}}
</div>

</div>
--}}


<style>
    .edit-form {
        background-color: #fff;
        border-top: 0;
        border-radius: 0;
        padding: 0 !important;
    }

    .edit-btn {
        font-size: 12px;
        padding: 4px 1px;
        border-radius: 70px;
    }

    .section-form .form-control-sm {
        font-size: 12px;
    }

    .card-header .d-flex {
        align-items: center;
    }

    /* Select2 styling for small forms */
    .edit-form .select2-container .select2-selection--single {
        height: 31px;
        font-size: 12px;
    }

    .edit-form .select2-container .select2-selection--single .select2-selection__rendered {
        line-height: 29px;
        padding-left: 8px;
        padding-right: 20px;
    }

    .edit-form .select2-container .select2-selection--single .select2-selection__arrow {
        height: 29px;
        right: 3px;
    }

    .edit-form .select2-dropdown {
        font-size: 12px;
    }

    .edit-form .select2-container--bootstrap4 .select2-selection--single {
        border: 1px solid #ced4da;
        border-radius: 0.25rem;
    }
</style>

@endsection
@section('page-script')
<script>
    $(document).ready(function() {
        // Initialize Select2 for all select elements
        function initializeSelect2() {
            $('.select2').select2({
                theme: 'bootstrap4',
                width: '100%',
                placeholder: 'Select an option'
            });
        }

        // Handle edit button clicks
        $('.edit-btn').click(function() {
            const section = $(this).data('section');
            const editForm = $('#edit-' + section);
            const displaySection = $(this).closest('.card').find('.card-body').first();

            // Hide display section and show edit form
            displaySection.hide();
            editForm.show();

            // Initialize Select2 for this section's dropdowns
            editForm.find('.select2').select2({
                width: '100%',
                placeholder: 'Select an option'
            });

  // After edit form is shown, re-apply field permission locks (incl. Select2).
            if (typeof window.applyFieldPermissionLocks === 'function') {
                window.applyFieldPermissionLocks(editForm[0] || document);
            }

            // Change button text to Cancel
            $(this).html('<i class="ti ti-x me-1"></i>').removeClass('btn-primary').addClass('btn-secondary').addClass('cancel-edit');
        });

        // Handle cancel button clicks
        $(document).on('click', '.cancel-edit', function() {
            const section = $(this).data('section') || $(this).closest('form').data('section');
            const editForm = $('#edit-' + section);
            const displaySection = $(this).closest('.card').find('.card-body').first();
            const editBtn = $(this).closest('.card').find('.edit-btn');

            // Note: Select2 instances will be re-initialized when the form is shown again

            // Hide edit form and show display section
            editForm.hide();
            displaySection.show();

            // Reset button
            editBtn.html('<i class="ti ti-edit me-1"></i>').removeClass('btn-secondary cancel-edit').addClass('btn-primary');
        });

        // Handle form submissions
        $('.section-form').submit(function(e) {
            e.preventDefault();

            const form = $(this);
            const section = form.data('section');
            const formData = new FormData(this);
            formData.append('section', section);

            if (typeof window.riderDocumentReplacementValidate === 'function'
                && !window.riderDocumentReplacementValidate(this)) {
                return;
            }

            // Add loading state
            const submitBtn = form.find('button[type="submit"]');
            const originalText = submitBtn.html();
            submitBtn.html('<i class="fa fa-spinner fa-spin"></i> Updating...').prop('disabled', true);

            $.ajax({
                url: '{{ route("riders.updateSection", $rider->id) }}',
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    if (response.success) {
                        // Show success message
                        toastr.success(response.message);

                        // Reload the page to show updated data
                        location.reload();
                    } else {
                        toastr.error('Error updating ' + section + ' information');
                    }
                },
                error: function(xhr) {
                    if (xhr.status === 422) {
                        const payload = xhr.responseJSON || {};
                        const errors = payload.errors || {};
                        let errorMessage = payload.message || 'Validation errors:\n';
                        Object.keys(errors).forEach(function(key) {
                            errorMessage += errors[key][0] + '\n';
                        });
                        if (typeof window.riderDocumentReplacementShowErrors === 'function') {
                            window.riderDocumentReplacementShowErrors(errors);
                        }
                        toastr.error(errorMessage);
                    } else {
                        toastr.error('Error updating ' + section + ' information');
                    }
                },
                complete: function() {
                    // Reset button state
                    submitBtn.html(originalText).prop('disabled', false);
                }
            });
        });
    });
</script>
@endsection