@can('loans_view')
<a href="{{ route('loans.index') }}"
   class="rl-btn ghost-nav {{ request()->routeIs('loans.index') ? 'on' : '' }}"
   data-loans-nav="1">
  <i class="ti ti-building-bank"></i> Loans
</a>
<a href="{{ route('loans.upcomingInstallments') }}"
   class="rl-btn ghost-nav {{ request()->routeIs('loans.upcomingInstallments') ? 'on' : '' }}"
   data-loans-nav="1">
  <i class="ti ti-calendar-event"></i> Upcoming Installments
</a>
<a href="{{ route('loans.interestSummary') }}"
   class="rl-btn ghost-nav {{ request()->routeIs('loans.interestSummary') ? 'on' : '' }}"
   data-loans-nav="1">
  <i class="ti ti-report-money"></i> Interest Summary
</a>
@endcan
