@php
  $companyName = $employer['Establishment Name'] ?? 'Company';
  $trade = trim(($employer['Trade License'] ?? '').'');
  $web = trim(($employer['Website'] ?? '').'');
  $metaBits = array_filter([
    $trade !== '' && $trade !== '—' ? 'Trade License '.$trade : null,
    ($employer['Emirate'] ?? '') !== '' ? ($employer['Emirate'].', UAE') : 'UAE',
    $web !== '' && $web !== '—' ? $web : null,
  ]);
  $riderName = $employee['Name'] ?? 'Rider';
  $repName = $employer['Represented by'] ?? '—';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Labour Contract - {{ $riderName }}</title>
  <style>
    @page { size: A4; margin: 14mm; }
    body { font-family: Arial, sans-serif; color: #111827; font-size: 11.5px; margin: 0; }
    .hd { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 3px solid #1d4ed8; padding-bottom: 8px; margin-bottom: 12px; }
    .hd h1 { margin: 0; font-size: 18px; color: #1d4ed8; }
    .c { font-weight: 700; font-size: 13px; }
    small { color: #64748b; }
    h3 { background: #1d4ed8; color: #fff; font-size: 12px; margin: 12px 0 0; padding: 5px 10px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    table { width: 100%; border-collapse: collapse; }
    th, td { border: 1px solid #cbd5e1; padding: 5px 8px; text-align: left; vertical-align: top; }
    th { width: 20%; background: #f1f5f9; font-weight: 600; color: #334155; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    td { width: 30%; }
    h3, table { page-break-inside: avoid; }
    .sig { display: flex; justify-content: space-between; margin-top: 40px; gap: 40px; }
    .sig div { flex: 1; border-top: 1px solid #111; padding-top: 6px; text-align: center; }
    .ft { margin-top: 18px; font-size: 10px; color: #64748b; text-align: center; }
    .no-print { margin: 12px 0; }
    @media print { .no-print { display: none !important; } }
  </style>
</head>
<body>
  <div class="no-print">
    <button onclick="window.print()">Print</button>
    <a href="{{ route('riderLabourContracts.pdf', $contract->id) }}">Download PDF</a>
  </div>

  <div class="hd">
    <div>
      <div class="c">{{ $companyName }}</div>
      <small>{{ implode(' · ', $metaBits) }}</small>
    </div>
    <div style="text-align:right">
      <h1>{{ $contract->contract_type ?: 'Employment Contract – Full Work' }}</h1>
      <small>Printed {{ now()->format('d/m/Y H:i') }}</small>
    </div>
  </div>

  @foreach($sections as $title => $rows)
    <h3>{{ $title }}</h3>
    <table>
      @for($i = 0; $i < count($rows); $i += 2)
        @php $a = $rows[$i]; $b = $rows[$i + 1] ?? null; @endphp
        <tr>
          <th>{{ $a[0] }}</th>
          <td>{{ $a[1] }}</td>
          @if($b)
            <th>{{ $b[0] }}</th>
            <td>{{ $b[1] }}</td>
          @else
            <th></th><td></td>
          @endif
        </tr>
      @endfor
    </table>
  @endforeach

  <div class="sig">
    <div>First Party Signature<br><b>{{ $repName }}</b></div>
    <div>Second Party Signature<br><b>{{ $riderName }}</b></div>
  </div>
  <div class="ft">Provisions of Federal Decree-Law No. 33 of 2021 regulating labour relations apply to all matters not provided for in this contract.</div>

  <script>
    @if(request()->boolean('autoprint'))
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 300); });
    @endif
  </script>
</body>
</html>
