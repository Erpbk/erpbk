@extends('layouts.app', ['hideModuleTopBarSlider' => true])

@section('title', 'Roster Import Errors')

@php
  $slug = request()->route('company_slug');
  $typeHelp = [
    'RIDER_NOT_FOUND' => 'Rider ID is not in this company — add the rider first, then re-import.',
    'RIDER_IN_OTHER_PROJECT' => 'Rider belongs to another project (not the one selected for this import).',
    'BAD_DATE' => 'Date in the sheet could not be read.',
    'BAD_TIME' => 'Shift time range in the sheet is invalid.',
    'MISSING_COLUMN' => 'A required column is missing from the file or mapping.',
    'TOO_MANY_SHIFTS' => 'Too many shifts on one day after merge.',
  ];
@endphp

@push('third_party_stylesheets')
<style>
  .rie-page { padding: 0 0 28px; }
  .rie-hdr {
    display: flex; flex-wrap: wrap; align-items: flex-start; gap: 12px;
    padding: 14px 16px; border-radius: 14px; margin-bottom: 14px;
    background: linear-gradient(90deg, #7f1d1d, #b45309);
    color: #fff;
  }
  .rie-hdr h1 { margin: 0; font-size: 18px; font-weight: 800; }
  .rie-hdr p { margin: 2px 0 0; font-size: 12px; opacity: .9; }
  .rie-stats { display: flex; flex-wrap: wrap; gap: 8px; margin-left: auto; }
  .rie-stat {
    min-width: 110px; padding: 6px 10px; border-radius: 10px;
    background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.22);
  }
  .rie-stat .v { font-size: 15px; font-weight: 800; line-height: 1.2; }
  .rie-stat .l { font-size: 9px; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; opacity: .9; }
  .rie-actions { display: flex; gap: 8px; flex-wrap: wrap; }
  .rie-actions a {
    height: 32px; padding: 0 12px; border-radius: 9px; display: inline-flex; align-items: center; gap: 6px;
    font-size: 12px; font-weight: 700; text-decoration: none;
  }
  .rie-btn-light { background: #fff; color: #7f1d1d; }
  .rie-btn-outline { background: transparent; color: #fff; border: 1px solid rgba(255,255,255,.55); }
  .rie-btn-outline:hover { background: rgba(255,255,255,.12); color: #fff; }
  .rie-card {
    background: #fff; border: 1px solid #e5e9f2; border-radius: 14px;
    box-shadow: 0 4px 18px rgba(15,23,42,.05); padding: 14px 16px;
  }
  .rie-note {
    margin-bottom: 12px; padding: 10px 12px; border-radius: 10px;
    background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412;
    font-size: 13px; font-weight: 600;
  }
  .rie-filter { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-end; margin-bottom: 12px; }
  .rie-filter label { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: #64748b; margin-bottom: 4px; }
  .rie-filter input, .rie-filter select {
    height: 34px; border: 1px solid #cbd5e1; border-radius: 9px; padding: 0 10px; min-width: 220px; font-size: 13px;
  }
  .rie-filter button {
    height: 34px; border: 0; border-radius: 9px; padding: 0 14px;
    background: #1e4b8e; color: #fff; font-weight: 700; font-size: 12px;
  }
  .rie-table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 13px; }
  .rie-table th {
    text-align: left; padding: 10px 12px; background: #0f172a; color: #fff;
    font-size: 11px; letter-spacing: .04em; text-transform: uppercase; font-weight: 700;
  }
  .rie-table th:first-child { border-radius: 10px 0 0 0; }
  .rie-table th:last-child { border-radius: 0 10px 0 0; }
  .rie-table td { padding: 10px 12px; border-bottom: 1px solid #eef2f7; vertical-align: top; }
  .rie-table tr:hover td { background: #f8fafc; }
  .rie-rider { font-weight: 800; color: #0f172a; font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 12.5px; }
  .rie-type {
    display: inline-block; padding: 2px 8px; border-radius: 6px;
    background: #fee2e2; color: #b91c1c; font-weight: 800; font-size: 11px;
  }
  .rie-msg { color: #334155; font-weight: 600; }
  .rie-help { display: block; margin-top: 3px; color: #64748b; font-size: 12px; font-weight: 500; }
  .rie-meta { color: #64748b; font-size: 12px; white-space: nowrap; }
  .rie-badge {
    display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 999px;
    background: #eff6ff; color: #1d4ed8; font-size: 11px; font-weight: 700;
  }
  .rie-empty { text-align: center; padding: 36px 12px; color: #64748b; }
</style>
@endpush

@section('content')
<div class="container-fluid rie-page">
  <div class="rie-hdr">
    <div>
      <h1>⚠ Last Import Errors</h1>
      <p>
        Batch #{{ $batch->id }} · {{ $batch->file_name }} ·
        {{ $batch->shifts_imported }} shifts imported · {{ $batch->status }}
      </p>
    </div>
    <div class="rie-stats">
      <div class="rie-stat">
        <div class="v">{{ $uniqueRiders }}</div>
        <div class="l">Unique riders</div>
      </div>
      <div class="rie-stat">
        <div class="v">{{ $rawTotal }}</div>
        <div class="l">Sheet rows with errors</div>
      </div>
    </div>
    <div class="rie-actions">
      <a class="rie-btn-light" href="{{ $pageUrl }}">← Back to import</a>
      <a class="rie-btn-outline" href="{{ route('attendance.roster_import.errors_export', ['company_slug' => $slug, 'batch_id' => $batch->id, 'error_type' => $errorType]) }}">Export Excel/CSV</a>
    </div>
  </div>

  <div class="rie-card">
    <div class="rie-note">
      Each <strong>Rider ID</strong> is listed once. Duplicate sheet rows for the same rider are merged
      (see “Rows in file” / dates). Fix the rider or project, then import again.
    </div>

    <form method="get" class="rie-filter">
      <input type="hidden" name="batch_id" value="{{ $batch->id }}">
      <div>
        <label for="rieType">Error type</label>
        <select id="rieType" name="error_type">
          <option value="">All types</option>
          @foreach($typeHelp as $code => $desc)
            <option value="{{ $code }}" @selected($errorType === $code)>{{ $code }}</option>
          @endforeach
          @if($errorType !== '' && !isset($typeHelp[$errorType]))
            <option value="{{ $errorType }}" selected>{{ $errorType }}</option>
          @endif
        </select>
      </div>
      <button type="submit">Filter</button>
    </form>

    <div class="table-responsive">
      <table class="rie-table">
        <thead>
          <tr>
            <th>Rider ID</th>
            <th>Error</th>
            <th>What it means</th>
            <th>Rows in file</th>
            <th>Dates</th>
          </tr>
        </thead>
        <tbody>
          @forelse($errors as $err)
            @php
              $code = (string) ($err->error_type ?? '');
              $help = $typeHelp[$code] ?? ($err->message ?? 'See message.');
              $occ = (int) ($err->occurrences ?? 1);
              $first = $err->first_row;
              $last = $err->last_row;
              $rowLabel = $first === $last
                ? ('Row '.$first)
                : ('Rows '.$first.'–'.$last);
            @endphp
            <tr>
              <td>
                <div class="rie-rider">{{ $err->rider_id_raw }}</div>
                @if($occ > 1)
                  <span class="rie-badge">{{ $occ }} sheet rows merged</span>
                @endif
              </td>
              <td><span class="rie-type">{{ $code }}</span></td>
              <td>
                <div class="rie-msg">{{ $err->message }}</div>
                <span class="rie-help">{{ $help }}</span>
              </td>
              <td class="rie-meta">{{ $rowLabel }} · {{ $occ }}×</td>
              <td class="rie-meta">
                @if((int) ($err->date_count ?? 0) <= 1)
                  {{ $err->date_min ?: '—' }}
                @else
                  {{ $err->date_min }} → {{ $err->date_max }}
                  <div>{{ $err->date_count }} dates</div>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="rie-empty">No errors for this batch.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div class="mt-3">{{ $errors->links() }}</div>
  </div>
</div>
@endsection
