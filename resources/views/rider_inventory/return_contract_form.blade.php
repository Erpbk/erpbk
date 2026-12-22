@extends('layouts.app')

@section('title', 'Bulk Return — ' . $rider->name)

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
  .ri-contract-page .ri-contract-fields {
    display: grid;
    grid-template-columns: minmax(180px, 1fr) minmax(0, 2fr);
    gap: 14px;
    padding: 16px;
  }
  .ri-contract-page .ri-contract-fields label {
    display: block;
    font-weight: 700;
    color: #1e3a8a;
    margin-bottom: 6px;
  }
  .ri-contract-page .ri-contract-fields label.required::after { content: " *"; color: #dc2626; }
  .ri-contract-page .ri-contract-fields input {
    width: 100%;
    border: 1px solid #c7d4ea;
    border-radius: 10px;
    padding: 10px 12px;
    background: #fff;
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
  .ri-contract-page .ri-contract-btn {
    display: inline-flex; align-items: center; gap: 6px;
    background: linear-gradient(#fff, #f2f7ff);
    border: 1px solid #93c5fd; border-bottom: 4px solid #2563eb;
    border-radius: 9px; color: #1f3bff; font-weight: 700; font-size: 13px;
    height: 36px; padding: 0 12px; text-decoration: none; cursor: pointer; box-sizing: border-box;
  }
  .ri-contract-page .ri-contract-btn:hover { background: #eaf2ff; color: #1e3a8a; }
  .ri-contract-page .ri-contract-btn:disabled { opacity: .45; cursor: not-allowed; }
  .ri-contract-page .form-control.is-bad,
  .ri-contract-page input.is-bad { border-color: #dc2626; background: #fef2f2; }
  .ri-contract-page td input { min-width: 80px; }
  @media (max-width: 760px) {
    .ri-contract-page .ri-contract-fields { grid-template-columns: 1fr; }
  }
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
    <form method="POST" action="{{ route('RiderInventory.returnContractProcess', $rider->id) }}" id="bulkReturnForm">
        @csrf
        <div class="ri-contract-card">
            <div class="nb-wave-banner" aria-label="Bulk return">
                <div class="nb-wave-banner__brand">
                    <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-arrow-back-up"></i></div>
                    <div>
                        <h2 class="nb-wave-banner__title">Bulk Return</h2>
                        <p class="nb-wave-banner__sub">{{ $rider->rider_id }} · {{ $rider->name }}</p>
                    </div>
                </div>
                <div class="nb-wave-banner__stats">
                    <div class="nb-wave-banner__stat">
                        <div class="nb-wave-banner__stat-value" id="bulkReturning">0</div>
                        <div class="nb-wave-banner__stat-label">Returning</div>
                    </div>
                    <div class="nb-wave-banner__stat">
                        <div class="nb-wave-banner__stat-value" id="bulkLost">0</div>
                        <div class="nb-wave-banner__stat-label">Lost</div>
                    </div>
                    <div class="nb-wave-banner__stat">
                        <div class="nb-wave-banner__stat-value" id="bulkCharge">0.00</div>
                        <div class="nb-wave-banner__stat-label">Rider charge</div>
                    </div>
                </div>
            </div>
            <div class="ri-contract-fields">
                <div>
                    <label class="required" for="return_date">Return / Process Date</label>
                    <input type="date" name="return_date" id="return_date" value="{{ old('return_date', date('Y-m-d')) }}" required>
                </div>
                <div>
                    <label for="remarks">Remarks</label>
                    <input type="text" name="remarks" id="remarks" value="{{ old('remarks') }}" placeholder="Optional remarks for this return contract">
                </div>
            </div>
            <div class="rr-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Item Name</th>
                            <th>Open Qty</th>
                            <th>Assignment Date</th>
                            <th>Unit Price</th>
                            <th>Returned Qty</th>
                            <th>Lost Qty</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($assignments as $row)
                        @php
                            $openQty = max(1, (int) ($row->qty ?? 1));
                            $oldReturned = old('returned_qty.' . $row->id);
                            $oldLost = old('lost_qty.' . $row->id);
                            $returnedValue = $oldReturned !== null ? (int) $oldReturned : $openQty;
                            $lostValue = $oldLost !== null ? (int) $oldLost : 0;
                        @endphp
                        <tr data-assignment-row="{{ $row->id }}" data-open-qty="{{ $openQty }}">
                            <td>{{ $row->inventoryItem->name ?? '—' }}</td>
                            <td>{{ $openQty }}</td>
                            <td>{{ $row->assigned_date?->format('Y-m-d') }}</td>
                            <td>
                                <input type="number"
                                    name="amounts[{{ $row->id }}]"
                                    class="form-control form-control-sm js-assignment-amount"
                                    step="0.01"
                                    min="0"
                                    value="{{ old('amounts.' . $row->id, number_format((float) $row->amount, 2, '.', '')) }}">
                            </td>
                            <td>
                                <input type="number"
                                    name="returned_qty[{{ $row->id }}]"
                                    class="form-control form-control-sm js-returned-qty"
                                    min="0"
                                    max="{{ $openQty }}"
                                    step="1"
                                    value="{{ $returnedValue }}">
                            </td>
                            <td>
                                <input type="number"
                                    name="lost_qty[{{ $row->id }}]"
                                    class="form-control form-control-sm js-lost-qty"
                                    min="0"
                                    max="{{ $openQty }}"
                                    step="1"
                                    value="{{ $lostValue }}">
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="ri-contract-foot">
                <span id="bulkReturnMessage">Leave both quantities at 0 to keep an item assigned.</span>
                <button type="submit" class="ri-contract-btn" id="bulkReturnBtn">Process Bulk Return</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('page-scripts')
<script>
    (function () {
        var submit = document.getElementById('bulkReturnBtn');
        var message = document.getElementById('bulkReturnMessage');
        var dateInput = document.getElementById('return_date');

        function money(n) {
            return Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        function whole(value) {
            return value !== '' && Number.isInteger(Number(value)) && Number(value) >= 0;
        }

        function sync() {
            var returning = 0;
            var lost = 0;
            var charge = 0;
            var bad = false;
            document.querySelectorAll('[data-assignment-row]').forEach(function (row) {
                var openQty = parseInt(row.getAttribute('data-open-qty'), 10) || 0;
                var returnedInput = row.querySelector('.js-returned-qty');
                var lostInput = row.querySelector('.js-lost-qty');
                var priceInput = row.querySelector('.js-assignment-amount');
                var returnedQty = returnedInput.value;
                var lostQty = lostInput.value;
                var price = priceInput.value;
                var rowBad = !whole(returnedQty) || !whole(lostQty) || price === '' || Number(price) < 0
                    || Number(returnedQty) + Number(lostQty) > openQty;
                returnedInput.classList.toggle('is-bad', rowBad);
                lostInput.classList.toggle('is-bad', rowBad);
                priceInput.classList.toggle('is-bad', price === '' || Number(price) < 0);
                bad = bad || rowBad;
                if (!rowBad) {
                    returning += Number(returnedQty);
                    lost += Number(lostQty);
                    charge += Number(lostQty) * Number(price);
                }
            });
            document.getElementById('bulkReturning').textContent = String(returning);
            document.getElementById('bulkLost').textContent = String(lost);
            document.getElementById('bulkCharge').textContent = money(charge);
            message.textContent = bad
                ? 'Returned + lost must be whole numbers and not exceed the open quantity.'
                : 'Leave both quantities at 0 to keep an item assigned.';
            submit.disabled = bad || (returning + lost) === 0 || !dateInput.value;
        }

        document.querySelectorAll('.js-returned-qty, .js-lost-qty, .js-assignment-amount').forEach(function (input) {
            input.addEventListener('input', sync);
            input.addEventListener('change', sync);
        });
        dateInput.addEventListener('input', sync);
        dateInput.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
