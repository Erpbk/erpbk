@php
  // Full-page edit now lives on the loan workspace Information tab.
@endphp
<script>window.location.href = @json(route('loans.show', $loan->id) . '?tab=information&edit=1');</script>
