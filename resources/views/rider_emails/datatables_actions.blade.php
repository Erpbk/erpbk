@can('email_view')
<a href="javascript:void(0);"
  data-action="{{ route('riderEmails.show', $id) }}"
  data-title="View Email"
  data-size="md"
  class="rider-email-action show-modal"
  title="View email">
  <i class="ti ti-eye"></i>
</a>
@endcan
