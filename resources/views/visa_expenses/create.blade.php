{!! Form::open([
    'route' => 'VisaExpense.store',
    'id' => 'formajax',
    'class' => 'visa-expense-ticket-form',
]) !!}

<input type="hidden" id="reload_page" value="1">
<input type="hidden" name="rider_id" value="{{ $data->id }}">
<input type="hidden" name="renewal_category_id" value="{{ $activeRenewalCategory->id ?? '' }}">

<div class="modal-body">
    <div class="row">
        @include('visa_expenses.fields')
    </div>
</div>

<div class="action-btn visa-expense-ticket-actions">
    <button type="submit" class="rider-btn visa-expense-ticket-save">
        <i class="ti ti-device-floppy"></i>Save
    </button>
</div>

{!! Form::close() !!}

<script>
(function () {
  var modal = document.getElementById('modalTop');
  if (modal) {
    modal.classList.add('visa-expense-modal');
  }
  if (window.jQuery) {
    var $modal = window.jQuery('#modalTop');
    $modal.off('hidden.bs.modal.visaExpenseTicket')
      .on('hidden.bs.modal.visaExpenseTicket', function () {
        window.jQuery(this).removeClass('visa-expense-modal');
      });
  }
})();
</script>
