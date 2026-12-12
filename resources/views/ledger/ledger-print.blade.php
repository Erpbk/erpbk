<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Account Ledger</title>
  <style>
    :root {
      --ldg-ink: #111827;
      --ldg-muted: #6b7280;
      --ldg-blue: #3f3dd6;
      --ldg-line: #d1d5db;
      --ldg-gold: #f5c518;
    }
    * { box-sizing: border-box; }
    html, body {
      margin: 0;
      padding: 0;
      background: rgba(17, 24, 39, 0.55);
      color: var(--ldg-ink);
      font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    }
    .ldg-ov {
      min-height: 100vh;
      padding: 12px 20px;
      overflow: auto;
    }
    .ldg-box {
      background: #fff;
      border-radius: 22px;
      max-width: 1420px;
      margin: 0 auto;
      padding: 36px 40px 60px;
    }
    .ldg-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      margin-bottom: 26px;
      flex-wrap: wrap;
    }
    .ldg-tip {
      background: #fffbea;
      border: 1px solid #f6df8c;
      color: #b45309;
      border-radius: 10px;
      padding: 10px 18px;
      font-size: 15px;
    }
    .ldg-bar-actions { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
    .ldg-close {
      border: 2px solid #c7d7f5;
      background: #fff;
      color: var(--ldg-blue);
      border-radius: 12px;
      padding: 11px 22px;
      font-weight: 700;
      font-size: 16px;
      cursor: pointer;
    }
    .ldg-dl {
      border: 0;
      background: var(--ldg-blue);
      color: #fff;
      border-radius: 12px;
      padding: 13px 22px;
      font-weight: 700;
      font-size: 16px;
      cursor: pointer;
    }
    .ldg-top {
      display: flex;
      align-items: center;
      border-bottom: 3px solid var(--ldg-blue);
      padding-bottom: 26px;
      gap: 16px;
    }
    .ldg-logo {
      width: 220px;
      flex-shrink: 0;
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .ldg-logo img {
      max-height: 64px;
      max-width: 200px;
      object-fit: contain;
    }
    .ldg-logo-fallback {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      background: linear-gradient(135deg, #111 50%, #2b5ce6 50%);
      flex-shrink: 0;
    }
    .ldg-co {
      flex: 1;
      text-align: center;
      min-width: 0;
    }
    .ldg-co h1 {
      color: var(--ldg-blue);
      font-size: 28px;
      font-weight: 700;
      margin: 0 0 8px;
    }
    .ldg-co p {
      color: var(--ldg-muted);
      font-size: 15px;
      margin: 3px 0;
    }
    .ldg-sum {
      display: flex;
      justify-content: space-between;
      gap: 30px;
      margin: 28px 0 34px;
      flex-wrap: wrap;
      text-align: left;
    }
    .ldg-l, .ldg-r {
      border-collapse: collapse;
      font-size: 15px;
      text-align: left;
    }
    .ldg-l { width: min(480px, 100%); }
    .ldg-l td {
      padding: 10px 14px;
      border-bottom: 1px solid var(--ldg-line);
    }
    .ldg-l td:first-child { font-weight: 500; }
    .ldg-l td:last-child { text-align: right; font-weight: 700; }
    .ldg-r td {
      padding: 5px 0;
      vertical-align: top;
    }
    .ldg-r td:first-child {
      font-weight: 700;
      padding-right: 40px;
      white-space: nowrap;
    }
    .ldg-h {
      display: flex;
      align-items: center;
      gap: 18px;
      font-size: 24px;
      font-weight: 700;
      margin: 0 0 22px;
    }
    .ldg-h span {
      display: inline-block;
      width: 72px;
      height: 7px;
      background: var(--ldg-gold);
      flex-shrink: 0;
    }
    .ldg-t {
      width: 100%;
      border-collapse: collapse;
      font-size: 13px;
    }
    .ldg-t th {
      font-weight: 700;
      padding: 10px 6px;
      border-bottom: 2px solid #111;
      text-align: center;
      white-space: nowrap;
    }
    .ldg-t td {
      padding: 9px 6px;
      border-bottom: 1px solid var(--ldg-line);
      text-align: center;
      vertical-align: top;
    }
    .ldg-t td:nth-child(1),
    .ldg-t td:nth-child(2),
    .ldg-t td:nth-child(3),
    .ldg-t td:nth-child(4),
    .ldg-t td:nth-child(6),
    .ldg-t td:nth-child(7),
    .ldg-t td:nth-child(8) {
      white-space: nowrap;
    }
    .ldg-t td.ds { text-align: left; white-space: normal; }
    .ldg-t td.r,
    .ldg-t th.r { text-align: right; }
    .ldg-t .b { font-weight: 700; }
    .ldg-tot td {
      border-top: 2px solid #111;
      border-bottom: 2px solid #111;
    }
    .ldg-ft {
      border-top: 1px solid var(--ldg-line);
      margin-top: 28px;
      padding-top: 14px;
      color: var(--ldg-muted);
      font-size: 14px;
    }

    @page { size: A4 landscape; margin: 12mm; }

    @media print {
      html, body { background: #fff !important; }
      .ldg-ov { padding: 0 !important; }
      .ldg-box {
        padding: 0 !important;
        border-radius: 0 !important;
        max-width: none !important;
        box-shadow: none !important;
      }
      .ldg-bar { display: none !important; }
      .ldg-t tr { page-break-inside: avoid; }
      .ldg-t thead { display: table-header-group; }
      * {
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
      }
    }
  </style>
</head>
<body>
@php
  use Carbon\Carbon;
  use Illuminate\Support\Facades\Storage;

  $settings = company_table('settings')->pluck('value', 'name')->toArray();
  $companyName = ucwords((string) ($settings['company_name'] ?? 'Company'));
  $companyAddress = (string) ($settings['company_address'] ?? '');
  $companyTrn = (string) ($settings['vat_number'] ?? '');
  $companyPhone = (string) ($settings['company_phone'] ?? '');
  $companyEmail = (string) ($settings['company_email'] ?? '');
  $currency = (string) ($settings['currency'] ?? $settings['company_currency'] ?? 'AED');
  $logoPath = (string) ($settings['company_logo'] ?? '');
  $logoUrl = ($logoPath !== '' && Storage::disk('public')->exists($logoPath))
    ? storage_url($logoPath)
    : '';

  $account = null;
  $accountCode = '—';
  $accountName = 'All Accounts';
  if (request('account')) {
    $account = \App\Models\Accounts::find(request('account'));
    if ($account) {
      $accountCode = (string) ($account->account_code ?? '—');
      $accountName = (string) ($account->name ?? $accountName);
    }
  }

  if (request('from_date') || request('to_date')) {
    $from = request('from_date') ? Carbon::parse(request('from_date'))->format('d-M-Y') : '…';
    $to = request('to_date') ? Carbon::parse(request('to_date'))->format('d-M-Y') : '…';
    $periodLabel = $from . ' to ' . $to;
  } elseif (request('month')) {
    $periodLabel = Carbon::parse(request('month') . '-01')->format('M-Y');
  } else {
    $periodLabel = 'All periods';
  }

  $runningBalance = (float) $openingBalance;
  $totalDebit = 0.0;
  $totalCredit = 0.0;
  $entryCount = $transactions->count();
  $dateIssued = now()->format('d-M-Y');
  $autoPrint = request()->boolean('autoprint');

  $fmt = static function ($n) {
    return number_format((float) $n, 2);
  };
@endphp

<div class="ldg-ov">
  <div class="ldg-box">
    <div class="ldg-bar no-print">
      <div class="ldg-tip">In the print window choose <b>Save as PDF</b>, then Save.</div>
      <div class="ldg-bar-actions">
        <button type="button" class="ldg-close" id="ldgPrintClose">Close</button>
        <button type="button" class="ldg-dl" id="ldgPrintDownload">⬇ Download PDF</button>
      </div>
    </div>

    <div class="ldg-top">
      <div class="ldg-logo">
        @if($logoUrl)
          <img src="{{ $logoUrl }}" alt="{{ $companyName }}">
        @else
          <div class="ldg-logo-fallback" aria-hidden="true"></div>
        @endif
      </div>
      <div class="ldg-co">
        <h1>{{ $companyName }}</h1>
        <p>
          @if($companyTrn !== '') TRN: {{ $companyTrn }}@endif
          @if($companyTrn !== '' && $companyPhone !== '') · @endif
          @if($companyPhone !== '') Tel: {{ $companyPhone }}@endif
          @if(($companyTrn !== '' || $companyPhone !== '') && $companyEmail !== '') · @endif
          @if($companyEmail !== '') {{ $companyEmail }}@endif
        </p>
        @if($companyAddress !== '')
          <p>{{ $companyAddress }}</p>
        @endif
      </div>
    </div>

    <div class="ldg-sum">
      <table class="ldg-l">
        <tr>
          <td>Account Code</td>
          <td>{{ $accountCode }}</td>
        </tr>
        <tr>
          <td>Account Name</td>
          <td>{{ $accountName }}</td>
        </tr>
        <tr>
          <td>Period</td>
          <td>{{ $periodLabel }}</td>
        </tr>
        <tr>
          <td>Entries</td>
          <td>{{ number_format($entryCount) }}</td>
        </tr>
      </table>

      <table class="ldg-r">
        <tr>
          <td>Date Issued</td>
          <td>{{ $dateIssued }}</td>
        </tr>
        <tr>
          <td>Total Debit</td>
          <td id="ldgSumDebit">0.00</td>
        </tr>
        <tr>
          <td>Total Credit</td>
          <td id="ldgSumCredit">0.00</td>
        </tr>
        <tr>
          <td>Closing Balance</td>
          <td id="ldgSumClosing">0.00</td>
        </tr>
        <tr>
          <td>Currency</td>
          <td>{{ $currency }}</td>
        </tr>
      </table>
    </div>

    <h2 class="ldg-h"><span></span>Account Ledger<span></span></h2>

    <table class="ldg-t">
      <thead>
        <tr>
          <th>Date</th>
          <th>Reference</th>
          <th>Month</th>
          <th>Voucher</th>
          <th>Narration</th>
          <th class="r">Debit</th>
          <th class="r">Credit</th>
          <th class="r">Balance</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td></td>
          <td></td>
          <td></td>
          <td></td>
          <td class="b ds">Balance Forward</td>
          <td class="r"></td>
          <td class="r"></td>
          <td class="r b">{{ $fmt($openingBalance) }}</td>
        </tr>

        @foreach($transactions as $row)
          @php
            $debit = (float) ($row->debit ?? 0);
            $credit = (float) ($row->credit ?? 0);
            $runningBalance += ($debit - $credit);
            $totalDebit += $debit;
            $totalCredit += $credit;
            $ref = $row->voucher?->reference_number ?? '';
            $voucherNo = $row->voucher_number ?? '';
            $monthLabel = '';
            if (!empty($row->billing_month)) {
              try {
                $monthLabel = Carbon::parse($row->billing_month)->format('M-Y');
              } catch (\Throwable $e) {
                $monthLabel = (string) $row->billing_month;
              }
            }
            $transDate = '';
            if (!empty($row->trans_date)) {
              try {
                $transDate = Carbon::parse($row->trans_date)->format('d-M-Y');
              } catch (\Throwable $e) {
                $transDate = (string) $row->trans_date;
              }
            }
          @endphp
          <tr>
            <td>{{ $transDate }}</td>
            <td>{{ $ref }}</td>
            <td>{{ $monthLabel }}</td>
            <td>{{ $voucherNo }}</td>
            <td class="ds">{!! $row->narration !!}</td>
            <td class="r">{{ $debit > 0 ? $fmt($debit) : '' }}</td>
            <td class="r">{{ $credit > 0 ? $fmt($credit) : '' }}</td>
            <td class="r b">{{ $fmt($runningBalance) }}</td>
          </tr>
        @endforeach

        @php
          $displayClosing = ($closingBalance != 0 || (request('from_date') || request('to_date') || request('month')))
            ? (float) $closingBalance
            : (float) $runningBalance;
        @endphp

        <tr class="ldg-tot">
          <td></td>
          <td></td>
          <td></td>
          <td></td>
          <td class="b ds">TOTAL</td>
          <td class="r b">{{ $fmt($totalDebit) }}</td>
          <td class="r b">{{ $fmt($totalCredit) }}</td>
          <td class="r b">{{ $fmt($displayClosing) }}</td>
        </tr>
      </tbody>
    </table>

    <div class="ldg-ft">
      This is a computer generated document and does not require a signature.
      Printed on {{ $dateIssued }}
      @if($companyName !== '') · {{ $companyName }}@endif
      @if($companyPhone !== '') · {{ $companyPhone }}@endif
    </div>
  </div>
</div>

<script>
  (function () {
    var debitEl = document.getElementById('ldgSumDebit');
    var creditEl = document.getElementById('ldgSumCredit');
    var closingEl = document.getElementById('ldgSumClosing');
    if (debitEl) debitEl.textContent = @json($fmt($totalDebit));
    if (creditEl) creditEl.textContent = @json($fmt($totalCredit));
    if (closingEl) closingEl.textContent = @json($fmt($displayClosing));

    document.getElementById('ldgPrintClose')?.addEventListener('click', function () {
      window.close();
    });
    document.getElementById('ldgPrintDownload')?.addEventListener('click', function () {
      window.print();
    });

    @if($autoPrint)
    window.addEventListener('load', function () {
      setTimeout(function () { window.print(); }, 150);
    });
    @endif
  })();
</script>
</body>
</html>
