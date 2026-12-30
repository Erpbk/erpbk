<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Rider Daily Activities</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        @page { margin: 5mm; size: A4 portrait; }
        body { font-family: DejaVu Sans, Arial, sans-serif; font-size: 10px; color: #111827; }
        .print-letterhead { width: 100%; border-bottom: 3px solid #2563EB; padding-bottom: 8px; margin-bottom: 10px; }
        .print-letterhead:after { content: ""; display: table; clear: both; }
        .print-lh-logo { float: left; width: 22%; min-height: 48px; }
        .print-lh-logo img { max-width: 140px; max-height: 52px; }
        .print-lh-brand { font-weight: 700; font-style: italic; color: #1E3A8A; font-size: 22px; line-height: 1; }
        .print-lh-tag { font-size: 8px; letter-spacing: 2px; font-weight: 700; color: #0F172A; margin-top: 2px; }
        .print-lh-co { float: left; width: 56%; text-align: center; }
        .print-lh-co h1 { margin: 0 0 4px; color: #2563EB; font-size: 18px; font-weight: 700; }
        .print-lh-co div { color: #4B5563; font-size: 9px; line-height: 1.45; }
        .print-lh-right { float: left; width: 22%; }
        .meta { width: 100%; border-collapse: collapse; margin: 8px 0 12px; }
        .meta td { width: 50%; vertical-align: top; padding: 0 8px; }
        .meta table { width: 100%; border-collapse: collapse; font-size: 10px; }
        .meta table td { padding: 4px 6px; border-bottom: 1px solid #E5E7EB; }
        .meta table td:first-child { color: #374151; font-weight: 600; width: 48%; text-align: left; }
        .meta table td:last-child { text-align: right; font-weight: 700; color: #0F172A; }
        .meta table tr:last-child td { border-bottom: 2px solid #111; }
        .section-title { text-align: center; font-size: 16px; font-weight: 700; margin: 6px 0 10px; color: #0F172A; }
        .section-title .bar { display: inline-block; width: 70px; height: 5px; background: #F2C200; vertical-align: middle; margin: 0 12px; }
        table.data { width: 100%; border-collapse: collapse; font-size: 9px; }
        table.data th { padding: 5px 4px; border-bottom: 2px solid #111; text-align: center; font-size: 9px; font-weight: 700; text-transform: uppercase; }
        table.data td { padding: 4px; border-bottom: 1px solid #E5E7EB; text-align: center; }
        .bad { color: #D97706; font-weight: 700; }
        .ok { color: #0F172A; font-weight: 700; }
        .foot { margin-top: 10px; color: #6B7280; font-size: 8px; text-align: center; border-top: 1px solid #E5E7EB; padding-top: 6px; }
    </style>
</head>
<body>
@include('riders.partials.print_letterhead', ['printCompany' => $printCompany ?? []])

<table class="meta">
    <tr>
        <td>
            <table>
                <tr><td>Rider Name</td><td>{{ $printRider['name'] ?? ($rider->name ?? '—') }}</td></tr>
                <tr><td>Rider ID</td><td>{{ $printRider['id'] ?? ($rider->rider_id ?? '—') }}</td></tr>
                <tr><td>Project / Client</td><td>{{ $printRider['project'] ?? '—' }}</td></tr>
                <tr><td>Working Days</td><td>{{ (int) ($totals['working_days'] ?? 0) }}</td></tr>
                <tr><td>Valid / Invalid / Off</td><td>{{ (int) ($totals['valid_days'] ?? 0) }} - {{ (int) ($totals['invalid_days'] ?? 0) }} - {{ (int) ($totals['off_days'] ?? 0) }}</td></tr>
                <tr><td>Total Hours</td><td>{{ number_format((float) ($totals['total_hours'] ?? 0), 2) }}</td></tr>
                <tr><td>Rejection</td><td>{{ number_format((float) ($totals['total_rejected'] ?? 0)) }}</td></tr>
                <tr><td>Total Orders</td><td>{{ number_format((float) ($totals['total_orders'] ?? 0)) }}</td></tr>
            </table>
        </td>
        <td>
            <table>
                <tr><td>Date Issued:</td><td>{{ $issued ?? now()->format('d-M-Y') }}</td></tr>
                <tr><td>Report Type:</td><td>RIDER ACTIVITIES</td></tr>
                <tr><td>Period:</td><td>{{ $periodLabel ?? \Carbon\Carbon::parse(($month ?? date('Y-m')) . '-01')->format('M-Y') }}</td></tr>
                <tr><td>Bike Number:</td><td>{{ $printRider['bike'] ?? '—' }}</td></tr>
                <tr><td>Nationality:</td><td>{{ $printRider['nationality'] ?? '—' }}</td></tr>
                <tr><td>Date of Joining:</td><td>{{ $printRider['doj'] ?? '—' }}</td></tr>
                <tr><td>Phone:</td><td>{{ $printRider['phone'] ?? '—' }}</td></tr>
            </table>
        </td>
    </tr>
</table>

<div class="section-title"><span class="bar"></span>Rider Daily Activities<span class="bar"></span></div>

<table class="data">
    <thead>
        <tr>
            <th>Date</th>
            <th>Day</th>
            <th>Fleet Supr</th>
            <th>Project</th>
            <th>Delivered</th>
            <th>HR</th>
            <th>Ontime%</th>
            <th>Rejected</th>
            <th>Valid Day</th>
        </tr>
    </thead>
    <tbody>
        @foreach($data as $r)
            @php
                $rowRider = company_table('riders')->where('id', $r->rider_id)->first();
                $customer = \App\Support\RiderActivityProject::customerForActivity($r);
                if (! $customer && ! empty($rowRider->customer_id)) {
                    $customer = \App\Models\Customers::query()->find($rowRider->customer_id);
                }
                $projectName = optional($customer)->name
                    ?? (company_table('customers')->where('id', $r->customer_id ?? $rowRider->customer_id ?? 0)->value('name') ?: '—');
                $orders = (float) ($r->delivered_orders ?? 0);
                $hours = (float) ($r->login_hr ?? 0);
                $dayStatus = \App\Models\Customers::validDayLabel($customer, $hours, $orders);
                $dayClass = $dayStatus === 'Valid' ? 'ok' : 'bad';
            @endphp
            <tr>
                <td>{{ \Carbon\Carbon::parse($r->date)->format('d M Y') }}</td>
                <td>{{ \Carbon\Carbon::parse($r->date)->format('l') }}</td>
                <td>{{ $rowRider->fleet_supervisor ?? '—' }}</td>
                <td>{{ $projectName }}</td>
                <td><strong>{{ $r->delivered_orders }}</strong></td>
                <td>{{ $r->login_hr }}</td>
                <td>
                    @if($r->ontime_orders_percentage)
                        {{ number_format($r->ontime_orders_percentage * 100, 2) }}%
                    @else
                        -
                    @endif
                </td>
                <td>{{ $r->rejected_orders }}</td>
                <td class="{{ $dayClass }}">{{ $dayStatus }}</td>
            </tr>
        @endforeach
    </tbody>
</table>

<div class="foot">Generated from FleetValue · {{ $printRider['name'] ?? '' }} ({{ $printRider['id'] ?? '' }}) · {{ $issued ?? '' }}</div>
</body>
</html>
