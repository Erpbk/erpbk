@extends('layouts.app')
@section('title', 'Account Recycle Bin')
@php
  $hideModuleTopBarSlider = false;
  $__companySlug = \App\Support\CompanyRouteContext::slug();
  $moduleKey = $trashConfig['module_key'] ?? 'accounts';
@endphp
@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/accounts-module.css') }}?v={{ @filemtime(public_path('css/accounts-module.css')) ?: time() }}">
@endpush

@section('content')
<div class="module-list acc-trash" id="accountsTrash">
  <div class="rl-wrap">
    @include('flash::message')

    <div class="rl-toolbar no-print">
      <div class="rl-tb-left">
        <a class="rl-btn" href="{{ route($trashConfig['index_route'], ['company_slug' => $__companySlug]) }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M15 18l-6-6 6-6" />
          </svg>
          Back to Accounts
        </a>
      </div>
      <div class="rl-tb-right">
        <form method="GET" class="acc-trash-search" style="padding:0;margin:0;">
          <input class="rl-search" type="search" name="search" value="{{ $searchQuery }}" placeholder="Quick Search..." aria-label="Search deleted accounts">
          <button type="submit" class="rl-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
              <circle cx="11" cy="11" r="7" />
              <path d="m20 20-3.5-3.5" />
            </svg>
            Search
          </button>
        </form>
      </div>
    </div>

    <div class="nb-wave-stack">
      <div class="nb-wave-banner" aria-label="Account recycle bin summary">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-trash"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">Account Recycle Bin</h2>
            <p class="nb-wave-banner__sub">Restore or permanently delete removed accounts</p>
          </div>
        </div>
        <div class="nb-wave-banner__stats">
          <div class="nb-wave-banner__stat is-info" title="Deleted accounts">
            <div class="nb-wave-banner__stat-value">{{ number_format($data->total()) }}</div>
            <div class="nb-wave-banner__stat-label">Deleted</div>
          </div>
        </div>
      </div>

      @if($data->count() > 0)
      <div class="acc-trash-table">
      <div class="rl-tbox">
        <table class="table mb-0">
          <thead>
            <tr>
              <th>ID</th>
              <th>Details</th>
              <th>Deleted</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            @foreach($data as $item)
            <tr>
              <td>#{{ $item->id }}</td>
              <td class="name" style="text-align:left;white-space:normal;">
                @foreach($trashConfig['display_columns'] as $column)
                  @if(!empty($item->$column))
                    <span class="me-3"><b>{{ ucfirst(str_replace('_', ' ', $column)) }}:</b> {{ $item->$column }}</span>
                  @endif
                @endforeach
              </td>
              <td>
                {{ optional($item->deleted_at)->format('Y-m-d H:i') }}
                <div class="rl-status-days">{{ optional($item->deleted_at)->diffForHumans() }}</div>
              </td>
              <td>
                <div class="d-inline-flex align-items-center gap-2 flex-wrap justify-content-center">
                  @if(auth()->user()->can('trash_restore'))
                  <form action="{{ route('accounts.restore', ['company_slug' => $__companySlug, 'id' => $item->id]) }}" method="POST">
                    @csrf
                    <button type="submit" class="rl-btn" onclick="return confirm('Restore this account?')">Restore</button>
                  </form>
                  @endif
                  @if(auth()->user()->can('trash_force_delete'))
                  <form action="{{ route('accounts.force-destroy', ['company_slug' => $__companySlug, 'id' => $item->id]) }}" method="POST">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rl-btn danger" onclick="return confirm('WARNING! This will PERMANENTLY delete this record. This action CANNOT be undone! Are you absolutely sure?')">Delete Forever</button>
                  </form>
                  @endif
                </div>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
      <div class="no-print">{{ $data->links() }}</div>
      </div>
      @else
      <div class="acc-trash-empty">
        @if($searchQuery)
          No deleted records match "{{ $searchQuery }}".
        @else
          There are no deleted accounts in the recycle bin.
        @endif
      </div>
      @endif
    </div>

    <div class="acc-trash-note">
      Deleted records stay in the recycle bin for 90 days. Restore keeps the account. Delete Forever cannot be undone.
    </div>
  </div>
</div>
@endsection
