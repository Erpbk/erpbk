@extends('riders.view')

@section('page_content')
@php
  $sw = function (string $hex) {
    return '<span class="rider-dt-sw" style="background:'.$hex.'"></span><code>'.$hex.'</code>';
  };
  $gaps = [
    ['Information', 'done', 'Info cards, expiry pills, left profile card'],
    ['Timeline', 'done', 'Day rail, status boxes, filters, latest panel'],
    ['History', 'done', 'Sub-tabs, stats, Print/PDF, module links, inventory pills'],
    ['Inventory', 'done', 'Assigned assets, clearance certificate, Print/PDF'],
    ['Files', 'partial', 'Documents tab exists; dual upload boxes + delete-request modal still incomplete'],
    ['Invoices', 'partial', 'Tab exists; Billing Month + Print/PDF row needs demo parity'],
    ['Visa Expense', 'partial', 'Tab exists; demo form header + salary-slip Print/PDF polish pending'],
    ['Salary', 'done', 'Existing Salary / items tab'],
    ['Ledger', 'partial', 'Module card + filter; Export/Print/PDF + Month column polish pending'],
    ['Activities', 'partial', 'Print/PDF routes exist; totals bar / pill polish pending'],
    ['Emails', 'done', 'Existing Emails tab'],
    ['Design Details', 'done', 'This page (developer spec from demo HTML)'],
    ['Print preview modal', 'done', 'Right-side preview panel (shared)'],
    ['Popup form shell', 'done', 'Shared Add Document / Expense / Plan modal chrome'],
    ['Delete request dialog', 'partial', 'UI shell ready; backend approve/reject flow still needed'],
  ];
@endphp

<div class="card card-action rider-mcard mb-6 rider-dt">
  <div class="rider-mhdr">
    <div class="rider-hic"><i class="ti ti-list-details"></i></div>
    <div class="rider-htt">
      <b>Design Details</b>
      <span>Everything in the Rider Profile redesign — for the FleetValue developer</span>
    </div>
  </div>

  <div class="rider-mbody rider-dt-body">
    <h3>Laravel implementation status</h3>
    <table class="rider-dt-table">
      <thead>
        <tr><th>Area</th><th>Status</th><th>Notes</th></tr>
      </thead>
      <tbody>
        @foreach($gaps as [$area, $status, $note])
        <tr>
          <td><b>{{ $area }}</b></td>
          <td>
            @if($status === 'done')
              <span class="rider-pill p-green">Done</span>
            @elseif($status === 'partial')
              <span class="rider-pill p-orange">Partial</span>
            @else
              <span class="rider-pill p-red">Missing</span>
            @endif
          </td>
          <td>{{ $note }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>

    <h3>What was changed (summary)</h3>
    <ul>
      <li>Colour theme: blue gradient headers with gold left border and gold icon; stat boxes with coloured left border (number on top, label below).</li>
      <li>Tabs: selected tab gets a light background pill + navy bottom line; same for History sub-tabs and the Visa "2nd Visa" tab.</li>
      <li>Profile photo bigger (350 × 350 on FleetValue).</li>
      <li>Every "AED" text replaced by the Dirham symbol — on the page, in stat boxes and in Print/PDF.</li>
      <li>History: project-change history only in Status; Print/PDF in VAT report style.</li>
      <li>Inventory: only assigned items; Clearance Certificate button.</li>
      <li>Files: Type column removed; only Expiry is coloured (red blinking when expired); Action column centred; search box on the left.</li>
      <li>Files upload/update form: both file boxes same size; already-uploaded file shown inside the box with a "Current file" tag.</li>
      <li>Delete document: compact dialog with item name; designed to send a delete REQUEST with a reason (needs backend).</li>
      <li>Invoices: Billing Month filter, Print/PDF before search; Print/PDF statement.</li>
      <li>Visa Expense: 2nd Visa + Installments cards, buttons in one straight line; New expense form redesigned; Installment Plan invoice; Salary-Slip style Print/PDF.</li>
      <li>Ledger: Ledger Account column removed; Month before Reference; Debit/Credit/Balance all black; blue totals bar; Export button; portrait A4 statement.</li>
      <li>Activities: stats, Valid/Invalid/Off pills, Ontime% 100%/0%, no pagination, blue totals bar, portrait A4 report.</li>
      <li>Buttons: all action buttons white with lavender border and indigo text (like Print/PDF); Export green.</li>
      <li>Table and "Showing … entries" box are separate; confirmation pop-ups redesigned.</li>
    </ul>

    <h3>Colours, sizes &amp; components (all tabs)</h3>
    <table class="rider-dt-table">
      <tbody>
        <tr><td>Font</td><td>Public Sans (400–800)</td></tr>
        <tr><td>Card header background</td><td>linear-gradient(100deg, {!! $sw('#2F5FCF') !!} → {!! $sw('#3B7BE6') !!} → {!! $sw('#7AB0F5') !!})</td></tr>
        <tr><td>Card header left border</td><td>5px solid {!! $sw('#F2A900') !!} (gold)</td></tr>
        <tr><td>Header icon</td><td>40px gold circle {!! $sw('#F2A900') !!}, icon colour {!! $sw('#0B2A5B') !!}, ring 5px rgba(255,255,255,.22)</td></tr>
        <tr><td>Header title / subtitle</td><td>Black #0F1E36 17px bold / dark #1E293B 11px</td></tr>
        <tr><td>Stat boxes</td><td>Min 94px, padding 6px 12px, radius 8px, rgba white fill; number 17px/800 on top, label 10px UPPERCASE below. No icon.</td></tr>
        <tr><td>Stat left border (3px)</td><td>Debit / Unpaid / Expired {!! $sw('#DC2626') !!} · Credit / Paid / Valid {!! $sw('#16A34A') !!} · Balance / Pending {!! $sw('#D97706') !!} · Count {!! $sw('#3B82F6') !!}</td></tr>
        <tr><td>Action buttons (Print, PDF, …)</td><td>White, 1px lavender border {!! $sw('#C7D2FE') !!}, indigo text {!! $sw('#3B3FD8') !!}, 40px high, radius 11px; hover #F2F4FF</td></tr>
        <tr><td>Export / Clearance Certificate</td><td>Green {!! $sw('#16A34A') !!}</td></tr>
        <tr><td>Inputs</td><td>40px high, radius 11px, border {!! $sw('#BFDBFE') !!}, glow rgba(147,197,253,.28)</td></tr>
        <tr><td>Totals bar</td><td>Same blue gradient as card header, gold top border, white text</td></tr>
        <tr><td>Table</td><td>Header #F7F8FA, 12px bold UPPERCASE; zebra #F7F9FD; hover #DBEAFE; border {!! $sw('#BFDBFE') !!} radius 12px</td></tr>
        <tr><td>Status pills</td><td>Paid/Active/Valid green, Unpaid red, Assigned blue, Pending/Invalid orange, Off grey; radius 20px</td></tr>
        <tr><td>Popup forms</td><td>Blue gradient header + gold border + gold "+" circle + white title; Cancel white / Save blue {!! $sw('#2563EB') !!}</td></tr>
        <tr><td>Print / PDF</td><td>Full-height preview panel on the RIGHT. Print prints; PDF = Save as PDF in the print window. A4.</td></tr>
        <tr><td>Profile photo</td><td>350 × 350 px, object-fit cover</td></tr>
        <tr><td>Active tab</td><td>White → #F2F7FF gradient, border 1px #C9DAFB, radius 9px, navy text, navy bottom line #1E4B8E</td></tr>
      </tbody>
    </table>

    <h3>Information tab</h3>
    <ul>
      <li>Three cards: Rider Information, Visa Information, Labor Information – 4 fields per row.</li>
      <li>Each value in a white box with 3px dark left border.</li>
      <li>Expiry dates: green label if valid, <b>red blinking</b> label if expired.</li>
    </ul>

    <h3>History tab</h3>
    <ul>
      <li>Header: "Rider History" + stat boxes Project changes, SIM, Bike, Fuel, Inventory.</li>
      <li>Sub-tabs: Status, SIM, Bike, Fuel, Inventory – with Print / PDF on the right of the same line.</li>
      <li>Status sub-tab shows project / employment history; bike numbers and projects are linked.</li>
      <li>Print/PDF: VAT-report style, landscape A4.</li>
    </ul>

    <h3>Inventory tab</h3>
    <ul>
      <li>Shows only items currently <b>assigned</b>.</li>
      <li>Stat boxes: Assigned count, Items value.</li>
      <li>Bar: Last customer pill on left; Print, PDF, Clearance Certificate (green) on right.</li>
    </ul>

    <h3>Files tab</h3>
    <ul>
      <li>Header "Documents" + stat boxes Complete, Pending, Other, Expired.</li>
      <li>Columns: #, Document, Status, Expiry, Action.</li>
      <li>Only the Expiry label is coloured: red blinking when expired.</li>
      <li>Search + Print + PDF + Add Document on one line.</li>
      <li>Document update: dual Front/Back boxes 300×240 with Current file tag.</li>
      <li>Delete: reason required → Send delete request (Pending until approved).</li>
    </ul>

    <h3>Invoices tab</h3>
    <ul>
      <li>Stat boxes: Invoices, Paid, Unpaid, Balance.</li>
      <li>Billing Month filter left; Print, PDF then Quick Search on the right.</li>
      <li>Print/PDF: "Rider Invoices Statement", landscape A4, with totals row.</li>
    </ul>

    <h3>Visa Expense tab</h3>
    <ul>
      <li>Two cards: <b>2nd Visa</b> and <b>Installments of loans</b>.</li>
      <li>Action buttons left; Print, PDF, Search right; all same size.</li>
      <li>Print/PDF: Salary-Slip style, portrait A4.</li>
    </ul>

    <h3>Ledger tab</h3>
    <ul>
      <li>Stat boxes: Entries, Debit (red), Credit (green), Balance (orange).</li>
      <li>Filters: From, To, Month, Filter; right: Print, PDF, Export, Quick Search.</li>
      <li>Columns: Date, Month (before Reference), Reference, Voucher, Narration, Debit, Credit, Balance.</li>
      <li>Totals bar under the table; Print/PDF: "Rider Account Statement", portrait A4.</li>
    </ul>

    <h3>Activities tab</h3>
    <ul>
      <li>Stat boxes: Working, Valid, Invalid, Off, Orders, Hours.</li>
      <li>Month picker left; Print, PDF, Quick Search right.</li>
      <li>Valid Day pills: Valid green, Invalid orange, Off grey.</li>
      <li>Totals bar + Print/PDF: "Rider Daily Activities", portrait A4.</li>
    </ul>

    <h3>Needs FleetValue developer (backend)</h3>
    <ul>
      <li><b>Delete request (Files):</b> pressing delete must not delete. Save a request with document, reason (required), requested by, date, status <code>Pending</code>. Show a "Delete requested" tag on the document.</li>
      <li><b>Approval:</b> Owner/Admin sees pending delete requests → Approve deletes the document and logs it; Reject removes the tag.</li>
      <li><b>Document thumbnails (optional):</b> save a small preview image when a document is uploaded, so the upload form can show it full-size.</li>
    </ul>

    <div class="rider-dt-note">
      Source of truth: <code>rider-profile-redesign-demo-v2 (6).html</code> Design Details tab + SPEC_GLOBAL.
      Shared Print preview / form / delete dialog shells are included on the rider profile layout for reuse by each tab.
    </div>

    <div class="rider-dt-actions">
      <button type="button" class="rider-btn" data-rider-open-form="doc">
        <i class="ti ti-plus"></i>Preview Add Document modal
      </button>
      <button type="button" class="rider-btn" data-rider-open-form="expense">
        <i class="ti ti-plus"></i>Preview New Expense modal
      </button>
      <button type="button" class="rider-btn" data-rider-open-form="plan">
        <i class="ti ti-plus"></i>Preview Installment Plan modal
      </button>
      <button type="button" class="rider-btn" data-rider-open-delete-demo>
        <i class="ti ti-trash"></i>Preview Delete request dialog
      </button>
      <button type="button" class="rider-btn" id="rider-dt-print-demo">
        <i class="ti ti-printer"></i>Preview Print panel
      </button>
    </div>
  </div>
</div>
@endsection
