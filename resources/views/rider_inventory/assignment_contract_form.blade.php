@extends('layouts.app')

@section('title', 'Assignment Contract — ' . $rider->name)

@push('third_party_stylesheets')
<link rel="stylesheet" href="{{ asset('css/rider-report-demo.css') }}?v={{ @filemtime(public_path('css/rider-report-demo.css')) ?: time() }}">
<style>
  .ri-contract-page .nb-wave-banner { border-radius: 16px 16px 0 0; margin: 0; }
  .ri-contract-page .ri-contract-card {
    background: #fff;
    border: 1px solid #DBE7FB;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 4px 16px rgba(47, 95, 207, 0.08);
  }
  .ri-contract-page .ri-contract-foot {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    padding: 14px 16px;
    color: #64748B;
  }
  .ri-contract-page tr.is-off td:not(:first-child) { opacity: .45; }
  .ri-contract-page .ri-contract-btn {
    display: inline-flex; align-items: center; gap: 6px;
    background: linear-gradient(#fff, #f2f7ff);
    border: 1px solid #93c5fd; border-bottom: 4px solid #2563eb;
    border-radius: 9px; color: #1f3bff; font-weight: 700; font-size: 13px;
    height: 36px; padding: 0 12px; text-decoration: none; cursor: pointer; box-sizing: border-box;
  }
  .ri-contract-page .ri-contract-btn:hover { background: #eaf2ff; color: #1e3a8a; }
  .ri-contract-page .ri-contract-btn:disabled { opacity: .45; cursor: not-allowed; }
  .ri-contract-page input[type=checkbox] { width: 18px; height: 18px; accent-color: #2563eb; }
</style>
@endpush

@section('content')
@include('flash::message')

@if ($errors->any())
<div class="alert alert-danger">
    <ul class="mb-0">
        @foreach ($errors->all() as $error)
        <li>{{ $error }}</li>
        @endforeach
    </ul>
</div>
@endif

<div class="ri-contract-page rr-demo">
    <div class="mb-3">
        <a href="{{ route('rider.inventory', $rider->id) }}" class="ri-contract-btn">Back</a>
    </div>
    <form method="POST" action="{{ route('RiderInventory.assignmentContractProcess', $rider->id) }}" id="assignmentContractForm">
        @csrf
        <div class="ri-contract-card">
            <div class="nb-wave-banner" aria-label="Assignment contract">
                <div class="nb-wave-banner__brand">
                    <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-file-text"></i></div>
                    <div>
                        <h2 class="nb-wave-banner__title">Assignment Contract</h2>
                        <p class="nb-wave-banner__sub">{{ $rider->rider_id }} · {{ $rider->name }}</p>
                    </div>
                </div>
                <div class="nb-wave-banner__stats">
                    <div class="nb-wave-banner__stat">
                        <div class="nb-wave-banner__stat-value" id="contractSelected">0 / 0</div>
                        <div class="nb-wave-banner__stat-label">Selected</div>
                    </div>
                    <div class="nb-wave-banner__stat">
                        <div class="nb-wave-banner__stat-value" id="contractQty">0</div>
                        <div class="nb-wave-banner__stat-label">Total Qty</div>
                    </div>
                    <div class="nb-wave-banner__stat">
                        <div class="nb-wave-banner__stat-value" id="contractValue">0.00</div>
                        <div class="nb-wave-banner__stat-label">Total Value</div>
                    </div>
                </div>
            </div>
            <div class="rr-wrap">
                <table class="table" id="assignmentContractTable">
                    <thead>
                        <tr>
                            <th style="width:52px"><input type="checkbox" id="select-all-assignments" checked aria-label="Select all"></th>
                            <th>Item Name</th>
                            <th>Qty</th>
                            <th>Customer</th>
                            <th>Assigned Date</th>
                            <th>Unit Price</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($assignments as $row)
                        @php
                            $checked = collect(old('assignment_ids', $assignments->pluck('id')->all()))
                                ->map(fn ($id) => (int) $id)
                                ->contains((int) $row->id);
                            $qty = (int) ($row->qty ?? 1);
                            $total = (float) $row->lineTotal();
                        @endphp
                        <tr data-qty="{{ $qty }}" data-total="{{ $total }}">
                            <td>
                                <input type="checkbox"
                                    class="js-assignment-check"
                                    name="assignment_ids[]"
                                    value="{{ $row->id }}"
                                    {{ $checked ? 'checked' : '' }}
                                    aria-label="{{ $row->inventoryItem->name ?? 'Item' }}">
                            </td>
                            <td>{{ $row->inventoryItem->name ?? '—' }}</td>
                            <td>{{ $qty }}</td>
                            <td>
                                @if($row->customer)
                                    {{ $row->customer->name }}{{ $row->customer->company_name ? ' — ' . $row->customer->company_name : '' }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $row->assigned_date?->format('Y-m-d') ?? '—' }}</td>
                            <td>{{ number_format((float) $row->amount, 2) }}</td>
                            <td>{{ number_format($total, 2) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="ri-contract-foot">
                <span>Only checked items will appear on the contract.</span>
                <button type="submit" class="ri-contract-btn" id="generateContractBtn">Generate Assignment Contract</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('page-scripts')
<script>
    (function () {
        var selectAll = document.getElementById('select-all-assignments');
        var checks = Array.prototype.slice.call(document.querySelectorAll('.js-assignment-check'));
        var submit = document.getElementById('generateContractBtn');

        function money(n) {
            return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function sync() {
            var selected = 0;
            var qty = 0;
            var value = 0;
            checks.forEach(function (check) {
                var row = check.closest('tr');
                row.classList.toggle('is-off', !check.checked);
                if (!check.checked) return;
                selected += 1;
                qty += parseInt(row.getAttribute('data-qty'), 10) || 0;
                value += parseFloat(row.getAttribute('data-total')) || 0;
            });
            document.getElementById('contractSelected').textContent = selected + ' / ' + checks.length;
            document.getElementById('contractQty').textContent = String(qty);
            document.getElementById('contractValue').textContent = money(value);
            if (selectAll) {
                selectAll.checked = checks.length > 0 && selected === checks.length;
                selectAll.indeterminate = selected > 0 && selected < checks.length;
            }
            if (submit) submit.disabled = selected === 0;
        }

        if (selectAll) {
            selectAll.addEventListener('change', function () {
                checks.forEach(function (check) { check.checked = selectAll.checked; });
                sync();
            });
        }
        checks.forEach(function (check) {
            check.addEventListener('change', sync);
        });
        sync();
    })();
</script>
@endpush
