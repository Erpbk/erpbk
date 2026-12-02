{{--
  DomPDF-safe inline style map for download/PDF renders.
  Included from tax_invoice_styles so every invoice show view can use $invPdf[...].
  Screen/print leaves these empty so class-based CSS remains the source of truth.
--}}
@php
$__invBrand = $brand ?? ($companyBrand ?? []);
$__invBlue = $__invBrand['primary_color'] ?? '#004aad';
$__invSoft = $__invBrand['primary_soft'] ?? ($__invBrand['primary_light'] ?? '#eef4fc');
$__invLine = $__invBrand['border_color'] ?? '#c5d8f0';
$__isPdf = !empty($isPdf);

if ($__isPdf) {
    $invPdf = [
        'box' => 'max-width:100%;width:100%;margin:0;background:#ffffff;overflow:visible;font-family:DejaVu Sans,Arial,Helvetica,sans-serif;color:#0f172a;font-size:11px;line-height:1.3;',
        'sheet' => 'padding:0;',
        'parties' => 'width:100%;max-width:100%;border-collapse:collapse;table-layout:fixed;margin:0 0 4px 0;',
        'party' => 'display:block;background-color:#ffffff;border:1px solid ' . $__invLine . ';padding:0;border-radius:6px;overflow:visible;box-sizing:border-box;max-width:100%;',
        'partyFirst' => 'display:block;background-color:#ffffff;border:1px solid ' . $__invLine . ';padding:0;border-radius:6px;overflow:visible;box-sizing:border-box;max-width:100%;',
        'partyAlt' => 'display:block;background-color:#ffffff;border:1px solid ' . $__invLine . ';padding:0;border-radius:6px;overflow:visible;box-sizing:border-box;max-width:100%;',
        'partyTitle' => 'display:block;max-width:100%;margin:0;font-size:9px;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:#ffffff;text-align:left;white-space:nowrap;padding:4px 8px 4px 12px;background-color:' . $__invBlue . ';box-sizing:border-box;border-radius:6px 6px 0 0;border-left:4px solid #F2A900;',
        'partyName' => 'margin:4px 0 2px 0;padding:0 8px;font-size:12px;font-weight:700;color:#0f172a;text-align:left;line-height:1.3;word-break:break-word;white-space:normal;box-sizing:border-box;max-width:100%;',
        'partyLine' => 'width:100%;max-width:100%;border-collapse:collapse;table-layout:fixed;margin:0 0 2px 0;font-size:10px;line-height:1.3;',
        'partyK' => 'width:34%;color:#64748b;font-weight:500;text-align:left;padding:0 6px 0 0;white-space:nowrap;vertical-align:top;',
        'partyV' => 'width:66%;color:#0f172a;font-weight:700;text-align:right;white-space:normal;word-break:break-word;overflow-wrap:anywhere;vertical-align:top;padding:0;',
        'desc' => 'margin:0 0 6px 0;padding:0;border:1px solid ' . $__invLine . ';background-color:#ffffff;text-align:left;border-radius:6px;overflow:visible;max-width:100%;box-sizing:border-box;',
        'descTitle' => 'display:block;width:100%;max-width:100%;font-size:9px;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:#ffffff;margin:0;padding:4px 8px 4px 12px;text-align:left;background-color:' . $__invBlue . ';border-radius:6px 6px 0 0;box-sizing:border-box;border-left:4px solid #F2A900;',
        'descBody' => 'margin:0;padding:5px 8px;color:#64748b;font-size:10px;line-height:1.35;text-align:left;',
        'totalsArea' => 'display:table;width:100%;table-layout:fixed;border-collapse:separate;border-spacing:0;margin:4px 0;',
        'totalsNotes' => 'display:table-cell;width:55%;vertical-align:top;padding-right:10px;',
        'totalsCol' => 'display:table-cell;width:45%;vertical-align:top;',
        'noteBox' => 'background-color:#ffffff;border:1px solid ' . $__invLine . ';padding:0;box-sizing:border-box;height:auto;min-height:0;text-align:left;border-radius:6px;overflow:visible;max-width:100%;',
        'noteTitle' => 'display:block;width:100%;max-width:100%;font-size:9px;font-weight:800;letter-spacing:0.08em;text-transform:uppercase;color:#ffffff;margin:0;padding:4px 8px 4px 12px;text-align:left;background-color:' . $__invBlue . ';border-radius:6px 6px 0 0;box-sizing:border-box;border-left:4px solid #F2A900;',
        'noteBody' => 'font-size:10px;color:#64748b;line-height:1.35;padding:5px 8px;text-align:left;',
        'totalsTable' => 'width:100%;display:block;',
        'totalsRow' => 'display:table;width:100%;table-layout:fixed;padding:3px 2px;font-size:10px;border-bottom:none;box-sizing:border-box;',
        'totalsRowLast' => 'display:table;width:100%;table-layout:fixed;padding:3px 2px;font-size:10px;border-bottom:none;box-sizing:border-box;',
        'totalsRowGrand' => 'display:table;width:100%;table-layout:fixed;padding:4px 0;border-bottom:none;box-sizing:border-box;',
        'totalsK' => 'display:table-cell;color:#64748b;font-weight:500;text-align:left;vertical-align:middle;',
        'totalsV' => 'display:table-cell;color:#0f172a;font-weight:700;text-align:right;vertical-align:middle;white-space:nowrap;',
        'grand' => 'display:table;width:100%;table-layout:fixed;background-color:' . $__invBlue . ';padding:6px 8px;box-sizing:border-box;',
        'grandK' => 'display:table-cell;font-size:9px;font-weight:800;text-transform:uppercase;text-align:left;color:#ffffff;vertical-align:middle;',
        'grandV' => 'display:table-cell;font-size:12px;font-weight:800;text-align:right;color:#ffffff;vertical-align:middle;white-space:nowrap;',
        'hdr' => 'width:100%;border-collapse:collapse;margin:0 0 6px 0;border-bottom:2.5px solid ' . $__invBlue . ';',
        'badge' => 'display:inline-block;background-color:' . $__invBlue . ';color:#ffffff;font-size:10px;font-weight:700;letter-spacing:1px;text-transform:uppercase;padding:4px 8px;margin:0 0 6px 0;',
        'company' => 'font-size:13px;font-weight:700;color:' . $__invBlue . ';margin:0 0 4px 0;text-align:center;',
        'meta' => 'font-size:9px;color:#64748b;line-height:1.35;text-align:center;',
        'th' => 'background-color:' . $__invBlue . ';color:#ffffff;font-size:9.5px;font-weight:800;letter-spacing:0.3px;text-transform:uppercase;padding:2px 3px;border:none;border-bottom:1px solid rgba(255,255,255,0.12);text-align:center;white-space:nowrap;',
        'hide' => 'display:none;',
    ];
} else {
    $invPdf = [];
}
@endphp
