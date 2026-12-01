{!! Form::open([
    'route' => 'VisaExpense.store',
    'id' => 'formajax',
    'class' => 'visa-expense-ticket-form',
]) !!}

<input type="hidden" id="reload_page" value="1">
<input type="hidden" name="rider_id" value="{{ $data->id }}">
<input type="hidden" name="renewal_category_id" value="{{ $activeRenewalCategory->id ?? '' }}">

<div class="visa-expense-ticket-grid">
    @include('visa_expenses.fields')
</div>

<div class="visa-expense-ticket-actions">
    <button type="button" class="visa-expense-ticket-cancel" data-bs-dismiss="modal">Cancel</button>
    {!! Form::submit('Save', ['class' => 'visa-expense-ticket-save']) !!}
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
