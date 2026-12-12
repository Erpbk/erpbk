@php $__companySlug = \App\Support\CompanyRouteContext::slug(); @endphp
@include('accounts.partials.coa_form_chrome')

{!! Form::model($accounts, ['route' => ['accounts.update', ['company_slug' => $__companySlug, 'id' => $accounts->id]], 'method' => 'patch', 'id' => 'formajax']) !!}
<input type="hidden" id="reload_page" value="1"/>
<div class="coa-account-form">
  <div class="coa-account-form__body">
    <div class="coa-account-form__card">
      @include('accounts.fields')
    </div>
  </div>
  <div class="coa-account-form__ft">
    <button type="button" class="coa-form-btn coa-form-btn--ghost" data-bs-dismiss="modal">Cancel</button>
    <button type="submit" class="coa-form-btn coa-form-btn--primary">Save</button>
  </div>
</div>
{!! Form::close() !!}
