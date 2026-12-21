@extends('layouts.app')

@section('title', 'Rider Inventory')

@push('third_party_stylesheets')
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}?v={{ @filemtime(public_path('css/riders-styles.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/employees-demo.css') }}?v={{ @filemtime(public_path('css/employees-demo.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/rider-report-demo.css') }}?v={{ @filemtime(public_path('css/rider-report-demo.css')) ?: time() }}">
<style>
  .ri-demo .ri-module-toolbar { margin-bottom: 0; }
  .ri-demo .ri-module-toolbar + .nb-wave-stack { margin-top: 16px !important; }
  .ri-demo .nb-wave-stack > #riStatsBanner {
    margin: 0;
    border-radius: 16px 16px 0 0;
    border-bottom: 0;
  }
  .ri-demo .nb-wave-stack > .rr-wrap {
    margin-top: 0 !important;
    border-top: 0;
    border-radius: 0 0 12px 12px;
  }
  .ri-demo #riStatsBanner .nb-wave-banner__stat {
    text-decoration: none;
    color: #fff;
    cursor: pointer;
  }
  .ri-demo #riStatsBanner .nb-wave-banner__stat.is-on {
    outline: 2px solid rgba(255, 255, 255, 0.85);
    outline-offset: 1px;
  }
  /* Name cell = riders list (star + round av + name) */
  .ri-demo #dataTableBuilder tbody td.name,
  .ri-demo #dataTableBuilder tbody td.l {
    text-align: left !important;
  }
  .ri-demo #dataTableBuilder {
    min-width: 920px;
  }
  .ri-demo #dataTableBuilder tbody td.ri-rider-id,
  .ri-demo #dataTableBuilder thead th:first-child {
    text-align: center !important;
    white-space: nowrap;
    font-weight: 600;
  }
  .ri-demo #dataTableBuilder tbody td.name,
  .ri-demo #dataTableBuilder thead th:nth-child(2) {
    min-width: 220px;
    white-space: normal;
  }
  .ri-demo .rl-nmw .emp-name-link {
    white-space: normal;
    overflow-wrap: anywhere;
  }
  .ri-demo .rl-nmw {
    display: flex;
    align-items: center;
    gap: 8px;
    text-align: left;
    min-width: 0;
  }
  .ri-demo .rl-av {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: #14148c;
    color: #fff;
    font-weight: 700;
    font-size: 11.5px;
    display: grid;
    place-items: center;
    flex: 0 0 auto;
    overflow: hidden;
    position: relative;
    line-height: 1;
  }
  .ri-demo .rl-av-ini {
    display: grid;
    place-items: center;
    width: 100%;
    height: 100%;
    color: #fff;
    z-index: 0;
  }
  .ri-demo .rl-av.has-img { background: #cbd5e1; }
  .ri-demo .rl-av.has-img .rl-av-ini { visibility: hidden; }
  .ri-demo .rl-av img {
    position: absolute; inset: 0; z-index: 1;
    width: 100%; height: 100%;
    object-fit: cover; display: block;
    border-radius: inherit; background: #cbd5e1;
  }
  .ri-demo .rl-star {
    all: unset;
    cursor: pointer;
    color: #cbd5e1;
    font-size: 14px;
    line-height: 1;
    flex: 0 0 auto;
  }
  .ri-demo .rl-star.on { color: #f59e0b; }
  .ri-demo .rl-nmw .emp-name-link {
    color: #445ee2 !important;
    font-weight: 600;
    text-decoration: none;
  }
  .ri-demo .rl-nmw .emp-name-link:hover { text-decoration: underline; }
  .ri-demo .ri-pill {
    display: inline-flex; align-items: center; justify-content: center;
    min-width: 28px; padding: 2px 10px; border-radius: 999px;
    font-size: 12px; font-weight: 700;
  }
  .ri-demo .ri-pill.a { background: #E0EAFF; color: #1D4ED8; }
  .ri-demo .ri-pill.g { background: #DCFCE7; color: #15803D; }
  .ri-demo .ri-pill.r { background: #FEE2E2; color: #B91C1C; }
  .ri-demo .ri-manage {
    display: inline-flex; align-items: center; gap: 6px;
    height: 36px; padding: 0 12px; border-radius: 9px;
    background: #2F5FCF; border: 1px solid #2F5FCF; color: #fff !important;
    font: 700 13px/1 Inter, system-ui, sans-serif; text-decoration: none !important;
  }
  .ri-demo .ri-manage:hover { background: #274FBA; border-color: #274FBA; color: #fff !important; }
  .ri-demo .ri-pager { margin: 12px 0 0; }
</style>
@endpush

@section('content')
@php
  $statusFilter = $statusFilter ?? '';
  $filterSub = match ($statusFilter) {
    'assigned' => 'Assigned items',
    'returned' => 'Returned items',
    'lost' => 'Lost items',
    'returned_to_customer' => 'Returned to customer',
    default => 'All inventory',
  };
@endphp

@include('flash::message')

@php
  $toggleFavoriteBase = preg_replace('#/0$#', '', route('riders.toggleFavorite', ['id' => 0]));
@endphp
<div class="rr-demo ri-demo module-list"
     data-toggle-favorite="{{ $toggleFavoriteBase }}"
     data-csrf="{{ csrf_token() }}">
  <div class="module-list ri-module-toolbar">
    <div class="rl-toolbar">
      <div class="rl-tb-left">
        @canany(['riders_inventory_create', 'riders_inventory_edit'])
        <div class="rl-dd">
          <button type="button" class="rl-btn" id="riActBtn" aria-haspopup="true" aria-expanded="false">
            Actions
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="m6 9 6 6 6-6"/></svg>
          </button>
          <div class="rl-menu" id="riActMenu" hidden role="menu">
            <div class="rl-menu-hd">
              <span class="rl-menu-hd-bar" aria-hidden="true"></span>
              <b>Inventory Actions</b>
            </div>
            <div class="rl-menu-body">
              @can('riders_inventory_create')
              <a role="menuitem" class="mi show-modal" href="javascript:void(0);"
                 data-action="{{ route('RiderInventory.assignForm') }}"
                 data-size="xl" data-title="Assign Inventory">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                  <path d="M3.3 7 12 12l8.7-5M12 22V12"/>
                </svg>
                <span><b>Assign Inventory</b><small>Assign items to a rider</small></span>
              </a>
              @endcan
              @can('riders_inventory_edit')
              <a role="menuitem" class="mi" href="{{ route('RiderInventory.returnToCustomerForm') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                  <path d="M3 7h13v10H3z"/><path d="M16 10h4l1 3v4h-5"/><circle cx="7.5" cy="17.5" r="1.5"/><circle cx="18.5" cy="17.5" r="1.5"/>
                </svg>
                <span><b>Return to Customer</b><small>Send returned items back to customer</small></span>
              </a>
              @endcan
            </div>
            <div class="rl-menu-ft">Rider Inventory</div>
          </div>
        </div>
        @endcanany
      </div>
      <div class="rl-tb-right">
        <input class="rl-search" type="search" id="quickSearch" name="quick_search"
               placeholder="Quick Search..." value="{{ request('quick_search') }}" aria-label="Quick search">
        <a class="rl-btn" href="{{ route('RiderInventory.reports') }}">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/>
            <path d="M14 3v6h6M8 13h8M8 17h5"/>
          </svg>
          Reports
        </a>
      </div>
    </div>
  </div>

  <div class="nb-wave-stack">
    <div class="nb-wave-banner" id="riStatsBanner" aria-label="Rider inventory stats">
      <div class="nb-wave-banner__brand">
        <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-package"></i></div>
        <div>
          <h2 class="nb-wave-banner__title">Rider Inventory</h2>
          <p class="nb-wave-banner__sub">{{ $filterSub }}</p>
        </div>
      </div>
      <div class="nb-wave-banner__stats">
        <a class="nb-wave-banner__stat is-info{{ $statusFilter === '' ? ' is-on' : '' }}"
           href="javascript:void(0);" onclick="filterByInventoryStatus('')" title="All riders">
          <div class="nb-wave-banner__stat-value">{{ number_format((int) ($riderCount ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Riders</div>
        </a>
        <a class="nb-wave-banner__stat{{ $statusFilter === '' ? ' is-on' : '' }}"
           href="javascript:void(0);" onclick="filterByInventoryStatus('')" title="Total items">
          <div class="nb-wave-banner__stat-value">{{ number_format((int) ($totalItemsCount ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Total Items</div>
        </a>
        <a class="nb-wave-banner__stat is-info{{ $statusFilter === 'assigned' ? ' is-on' : '' }}"
           href="javascript:void(0);" onclick="filterByInventoryStatus('assigned')" title="Assigned">
          <div class="nb-wave-banner__stat-value">{{ number_format((int) ($assignedCount ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Assigned</div>
        </a>
        <a class="nb-wave-banner__stat is-success{{ $statusFilter === 'returned' ? ' is-on' : '' }}"
           href="javascript:void(0);" onclick="filterByInventoryStatus('returned')" title="Returned">
          <div class="nb-wave-banner__stat-value">{{ number_format((int) ($returnedCount ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Returned</div>
        </a>
        <a class="nb-wave-banner__stat is-danger{{ $statusFilter === 'lost' ? ' is-on' : '' }}"
           href="javascript:void(0);" onclick="filterByInventoryStatus('lost')" title="Lost">
          <div class="nb-wave-banner__stat-value">{{ number_format((int) ($lostCount ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">Lost</div>
        </a>
        <a class="nb-wave-banner__stat is-warning{{ $statusFilter === 'returned_to_customer' ? ' is-on' : '' }}"
           href="javascript:void(0);" onclick="filterByInventoryStatus('returned_to_customer')" title="To customer">
          <div class="nb-wave-banner__stat-value">{{ number_format((int) ($returnedToCustomerCount ?? 0)) }}</div>
          <div class="nb-wave-banner__stat-label">To Customer</div>
        </a>
      </div>
    </div>

    <div class="rr-wrap" id="riderInventoryTableWrapper">
      @include('rider_inventory.assignment_index_table', ['riders' => $riders])
    </div>
  </div>

  <div class="ri-pager" id="paginationLinks">
    @if(method_exists($riders, 'links'))
      {!! $riders->links('components.global-pagination') !!}
    @endif
  </div>

  <div class="emp-hv" id="riderHv" role="tooltip" aria-hidden="true"></div>
</div>
@endsection

@push('page-scripts')
@include('delete_requests._confirm_delete_script', [
  'entityName' => 'Inventory Assignment',
  'confirmText' => 'Delete this assignment? It will be moved to the Recycle Bin.',
])
<script>
function filterByInventoryStatus(status) {
  const url = new URL(window.location.href);
  const current = url.searchParams.get('status_filter') || '';
  if (status && status === current) {
    url.searchParams.delete('status_filter');
  } else if (status) {
    url.searchParams.set('status_filter', status);
  } else {
    url.searchParams.delete('status_filter');
  }
  url.searchParams.delete('page');
  window.location.href = url.toString();
}

$(document).ready(function () {
  const actBtn = document.getElementById('riActBtn');
  const actMenu = document.getElementById('riActMenu');
  const actDd = actBtn ? actBtn.closest('.rl-dd') : null;
  if (actBtn && actMenu) {
    actBtn.addEventListener('click', function () {
      const open = actMenu.hidden;
      actMenu.hidden = !open;
      actBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      actBtn.classList.toggle('is-open', open);
      actDd?.classList.toggle('is-open', open);
    });
    document.addEventListener('click', function (e) {
      if (actBtn.contains(e.target) || actMenu.contains(e.target)) return;
      actMenu.hidden = true;
      actBtn.setAttribute('aria-expanded', 'false');
      actBtn.classList.remove('is-open');
      actDd?.classList.remove('is-open');
    });
  }

  $('#quickSearch').on('keyup', function (e) {
    if (e.keyCode === 13 || $(this).val().length === 0) {
      const searchValue = $(this).val();
      const url = new URL(window.location.href);
      if (searchValue) url.searchParams.set('quick_search', searchValue);
      else url.searchParams.delete('quick_search');
      url.searchParams.delete('page');
      window.location.href = url.toString();
    }
  });

  // Favorites — same API as riders list (shared favorite_rider_ids)
  const favBase = document.querySelector('.ri-demo')?.dataset.toggleFavorite || '';
  const favCsrf = document.querySelector('.ri-demo')?.dataset.csrf || '';
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.ri-demo [data-fav]');
    if (!btn) return;
    e.preventDefault();
    e.stopPropagation();
    if (!favBase) return;
    fetch(favBase + '/' + btn.dataset.fav, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': favCsrf,
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
      },
      body: new URLSearchParams({ _token: favCsrf }),
    })
      .then((r) => r.json())
      .then((data) => {
        if (!data.success) return;
        btn.classList.toggle('on', !!data.favorited);
        btn.setAttribute('aria-label', data.favorited ? 'Remove from favorites' : 'Add to favorites');
      })
      .catch(() => {});
  });

  // Name hover card (same as riders / attendance)
  (function () {
    const tip = document.getElementById('riderHv');
    if (!tip) return;
    let hideT;
    const esc = (s) => String(s || '')
      .replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    const show = (a) => {
      clearTimeout(hideT);
      const photo = a.dataset.hvPhoto || '';
      const initials = esc(a.dataset.hvInitials || '');
      const av = photo
        ? `<img class="ava" src="${esc(photo)}" alt="">`
        : `<div class="ava ph">${initials}</div>`;
      tip.innerHTML = `<div class="rider-hv-card">${av}<div class="rider-hv-meta"><span class="idpill">${esc(a.dataset.hvId || '')}</span><div class="nm">${esc(a.dataset.hvName || '')}</div></div></div>`;
      const img = tip.querySelector('img.ava');
      if (img) {
        img.addEventListener('error', () => {
          const ph = document.createElement('div');
          ph.className = 'ava ph';
          ph.textContent = a.dataset.hvInitials || '';
          img.replaceWith(ph);
        }, { once: true });
      }
      tip.classList.add('show');
      tip.setAttribute('aria-hidden', 'false');
      const r = a.getBoundingClientRect();
      const tw = tip.offsetWidth || 176;
      const th = tip.offsetHeight || 210;
      let left = r.left;
      let top = r.bottom + 8;
      if (left + tw > window.innerWidth - 12) left = window.innerWidth - tw - 12;
      if (top + th > window.innerHeight - 12) top = r.top - th - 8;
      tip.style.left = Math.max(8, left) + 'px';
      tip.style.top = Math.max(8, top) + 'px';
    };
    const hide = () => {
      hideT = setTimeout(() => {
        tip.classList.remove('show');
        tip.setAttribute('aria-hidden', 'true');
      }, 120);
    };
    document.addEventListener('mouseover', (e) => {
      const a = e.target.closest('.ri-demo .emp-name-link');
      if (a) show(a);
    });
    document.addEventListener('mouseout', (e) => {
      const a = e.target.closest('.ri-demo .emp-name-link');
      if (a && !e.relatedTarget?.closest?.('.emp-hv')) hide();
    });
    tip.addEventListener('mouseenter', () => clearTimeout(hideT));
    tip.addEventListener('mouseleave', hide);
  })();
});
</script>
@endpush
