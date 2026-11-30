@extends('riders.view')

@section('page_content')
@php
$timelineRows = collect($job_status ?? []);

$classify = function ($row) {
$reason = strtolower(trim((string) ($row->reason ?? '')));
$code = (int) ($row->job_status ?? 0);

// Reason keywords first (matches demo semantics)
if (preg_match('/\b(on duty|onduty|present|working)\b/', $reason)) {
return ['key' => 'green', 'label' => 'On duty'];
}
if (preg_match('/\b(not answering|no response|number is off|message sent|warning email|unreachable|switched off)\b/', $reason)) {
return ['key' => 'amber', 'label' => 'No response'];
}
if (preg_match('/\b(follow[- ]?up|discuss|change.*(platform|project)|asked to come|office)\b/', $reason)) {
return ['key' => 'blue', 'label' => 'Follow-up'];
}
if (preg_match('/\b(leav(e|ing)|join|resign|terminate|abscond|quit|amazon from tomorrow)\b/', $reason)) {
return ['key' => 'red', 'label' => 'Leaving'];
}

// Fallback from stored job_status codes
return match ($code) {
1 => ['key' => 'green', 'label' => 'On duty'],
2, 7 => ['key' => 'blue', 'label' => 'Follow-up'],
8 => ['key' => 'amber', 'label' => 'No response'],
3, 4, 5, 6, 9 => ['key' => 'red', 'label' => 'Leaving'],
default => ['key' => 'blue', 'label' => 'Follow-up'],
};
};

$entries = $timelineRows->map(function ($row) use ($classify) {
$tone = $classify($row);
$userName = $row->user->name ?? 'System';
$parts = preg_split('/\s+/', trim($userName)) ?: [];
$initial = strtoupper((string) mb_substr($parts[0] ?? 'S', 0, 1));
$created = $row->created_at ? \Carbon\Carbon::parse($row->created_at) : null;

return (object) [
'id' => $row->id,
'reason' => trim((string) ($row->reason ?? '')) ?: 'No reason provided.',
'user' => $userName,
'initial' => $initial,
'tone' => $tone['key'],
'label' => $tone['label'],
'created' => $created,
'day_key' => $created ? $created->format('Y-m-d') : 'unknown',
'day_label' => $created ? $created->format('d-m-Y') : '—',
'time_label' => $created ? $created->format('h:i A') : '—',
'ago' => $created ? $created->diffForHumans() : '',
];
});

$totalCount = $entries->count();
$counts = [
'green' => $entries->where('tone', 'green')->count(),
'amber' => $entries->where('tone', 'amber')->count(),
'blue' => $entries->where('tone', 'blue')->count(),
'red' => $entries->where('tone', 'red')->count(),
];
$statusBoxes = [
['key' => 'all', 'value' => $totalCount, 'label' => 'Entries', 'color' => '#6366F1'],
['key' => 'green', 'value' => $counts['green'], 'label' => 'On duty', 'color' => '#16A34A'],
['key' => 'amber', 'value' => $counts['amber'], 'label' => 'No response', 'color' => '#D97706'],
['key' => 'blue', 'value' => $counts['blue'], 'label' => 'Follow-up', 'color' => '#3B82F6'],
['key' => 'red', 'value' => $counts['red'], 'label' => 'Leaving', 'color' => '#DC2626'],
];
$initialShow = 6;
@endphp

@push('third_party_stylesheets')
<style>
  .rt-wrap {
    --g1: #2F5FCF;
    --g2: #3B7BE6;
    --g3: #7AB0F5;
    --gold: #F2A900;
    --ink: #0F1E36;
    --ink2: #1E293B;
    --navy: #0B2A5B;
    --link: #2563EB;
    --indigo: #3B3FD8;
    --lav: #C7D2FE;
    --lav-bg: #F2F4FF;
    --red: #DC2626;
    --green: #16A34A;
    --amber: #D97706;
    --blue: #3B82F6;
    --red-bg: #FEE9E9;
    --green-bg: #E3F6EA;
    --amber-bg: #FDF0DC;
    --blue-bg: #E6F0FF;
    --card: #fff;
    --line: #DDE5F3;
    --mute: #64748B;
    color: var(--ink);
  }

  .rt-head {
    background: linear-gradient(100deg, var(--g1), var(--g2) 55%, var(--g3));
    border-left: 5px solid var(--gold);
    border-radius: 12px;
    padding: 16px 18px;
    box-shadow: 0 6px 18px rgba(47, 95, 207, .18);
  }

  .rt-top {
    display: flex;
    align-items: center;
    gap: 14px;
    flex-wrap: wrap;
  }

  .rt-top .rt-stats {
    flex: 1 1 320px;
    justify-content: flex-end;
  }

  .rt-ico {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: var(--gold);
    color: var(--navy);
    display: grid;
    place-items: center;
    box-shadow: 0 0 0 5px rgba(255, 255, 255, .22);
    flex: none;
  }

  .rt-ico svg {
    width: 20px;
    height: 20px;
  }

  .rt-ttl {
    flex: 1;
    min-width: 180px;
  }

  .rt-ttl h1 {
    margin: 0;
    font: 700 17px/1.2 Public Sans, system-ui, sans-serif;
    color: #FFFFFF;
  }

  .rt-ttl .sub {
    margin: 2px 0 0;
    font-size: 11px;
    color: rgba(255, 255, 255, 0.92);
  }

  .rt-stats {
    margin-left: auto;
    display: flex;
    gap: 8px;
    max-width: 100%;
    overflow-x: auto;
    flex-wrap: nowrap;
  }

  .rt-stat {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    justify-content: center;
    gap: 2px;
    min-width: 94px;
    padding: 6px 12px;
    border-radius: 8px;
    cursor: pointer;
    background: rgba(255, 255, 255, .18);
    border: 1px solid rgba(255, 255, 255, .38);
    border-left: 3px solid var(--c, var(--blue));
    color: inherit;
    font: inherit;
    text-align: left;
  }

  .rt-stat:hover {
    background: rgba(255, 255, 255, .28);
  }

  .rt-stat[aria-pressed="true"] {
    background: rgba(255, 255, 255, .42);
    box-shadow: 0 0 0 2px rgba(255, 255, 255, .55);
  }

  .rt-stat b {
    display: block;
    font: 800 17px/1.15 Public Sans, system-ui, sans-serif;
    color: var(--ink);
  }

  .rt-stat em {
    font-style: normal;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--ink2);
    letter-spacing: .04em;
    white-space: nowrap;
  }

  .rt-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 600;
    font-size: 12px;
    border-radius: 99px;
    padding: 2px 10px 2px 8px;
    background: var(--bg-c);
    color: var(--c);
  }

  .rt-pill:before {
    content: "";
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
  }

  .rt-pill.red {
    --c: var(--red);
    --bg-c: var(--red-bg);
  }

  .rt-pill.amber {
    --c: var(--amber);
    --bg-c: var(--amber-bg);
  }

  .rt-pill.green {
    --c: var(--green);
    --bg-c: var(--green-bg);
  }

  .rt-pill.blue {
    --c: var(--blue);
    --bg-c: var(--blue-bg);
  }

  .rt-filters {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
    margin: 18px 0 6px;
  }

  .rt-filters-chips {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    align-items: center;
  }

  .rt-filters-acts {
    display: flex;
    gap: 8px;
    align-items: center;
    margin-left: auto;
  }

  .rt-btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: auto;
    padding: 7px 12px;
    border-radius: 9px;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%);
    border: 1px solid #C9DAFB;
    color: #2563EB;
    font: 700 13.5px Public Sans, system-ui, sans-serif;
    cursor: pointer;
    line-height: 1.25;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10);
    transition: background .15s ease, border-color .15s ease, color .15s ease;
  }

  .rt-btn::after {
    content: "";
    position: absolute;
    left: -1px;
    right: -1px;
    bottom: -1px;
    height: 9px;
    border: 0;
    border-bottom: 4px solid #2563EB;
    border-left: 1.5px solid #2563EB;
    border-right: 1.5px solid #2563EB;
    border-radius: 0 0 10px 10px;
    pointer-events: none;
  }

  .rt-btn:hover {
    background: #2563EB;
    border-color: #2563EB;
    color: #fff;
  }

  .rt-btn[aria-pressed="true"] {
    background: #2563EB;
    border-color: #2563EB;
    color: #fff;
  }

  .rt-filters-acts .rider-btn {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    height: auto;
    padding: 7px 12px;
    border: 1px solid #93C5FD;
    border-radius: 9px;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%);
    color: #2563EB;
    font: 700 13.5px Public Sans, system-ui, sans-serif;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10);
    text-decoration: none;
    cursor: pointer;
    transition: background .15s ease, border-color .15s ease, color .15s ease;
  }

  .rt-filters-acts .rider-btn::after {
    content: "";
    position: absolute;
    left: -1px;
    right: -1px;
    bottom: -1px;
    height: 9px;
    border: 0;
    border-bottom: 4px solid #2563EB;
    border-left: 1.5px solid #2563EB;
    border-right: 1.5px solid #2563EB;
    border-radius: 0 0 10px 10px;
    pointer-events: none;
  }

  .rt-filters-acts .rider-btn:hover {
    background: #2563EB;
    border-color: #2563EB;
    color: #fff;
  }

  .rt-filters-acts .rider-btn:hover > i,
  .rt-filters-acts .rider-btn:hover > i::before {
    color: #fff !important;
  }

  .rt-day {
    margin-top: 22px;
  }

  .rt-day h2 {
    margin: 0 0 10px 142px;
    font: 700 12.5px/1 Public Sans, system-ui, sans-serif;
    color: var(--link);
  }

  .rt-row {
    display: grid;
    grid-template-columns: 84px 44px 1fr;
    margin-bottom: 12px;
  }

  .rt-time {
    text-align: right;
    padding-top: 13px;
    font: 700 13.5px/1.2 Public Sans, system-ui, sans-serif;
    color: var(--ink);
    font-variant-numeric: tabular-nums;
  }

  .rt-time span {
    display: block;
    color: var(--mute);
    font: 400 11.5px Public Sans, system-ui, sans-serif;
    margin-top: 2px;
  }

  .rt-rail {
    position: relative;
    display: flex;
    justify-content: center;
  }

  .rt-rail:before {
    content: "";
    position: absolute;
    top: -12px;
    bottom: -12px;
    width: 12px;
    background: var(--ink);
    border-radius: 2px;
  }

  .rt-rail:after {
    content: "";
    position: absolute;
    top: -12px;
    bottom: -12px;
    width: 2px;
    background: repeating-linear-gradient(180deg, var(--gold) 0 8px, transparent 8px 15px);
  }

  .rt-day:first-of-type .rt-row:first-child .rt-rail:before,
  .rt-day:first-of-type .rt-row:first-child .rt-rail:after {
    top: 10px;
  }

  .rt-node {
    position: relative;
    z-index: 1;
    margin-top: 9px;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: #fff;
    border: 3px solid var(--c);
    color: var(--c);
    display: grid;
    place-items: center;
  }

  .rt-node svg {
    width: 13px;
    height: 13px;
  }

  .rt-row.red {
    --c: var(--red);
  }

  .rt-row.amber {
    --c: var(--amber);
  }

  .rt-row.green {
    --c: var(--green);
  }

  .rt-row.blue {
    --c: var(--blue);
  }

  .rt-card {
    margin-left: 6px;
    background: var(--card);
    border: 1px solid var(--line);
    border-left: 4px solid var(--c);
    border-radius: 6px 12px 12px 6px;
    padding: 11px 15px 12px;
    box-shadow: 0 1px 2px rgba(15, 30, 54, .04);
  }

  .rt-who {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 5px;
    font-size: 12.5px;
    color: var(--mute);
  }

  .rt-av {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--g1), var(--g3));
    color: #fff;
    font: 700 11px/22px Public Sans, system-ui, sans-serif;
    text-align: center;
  }

  .rt-who strong {
    color: var(--link);
    font-weight: 700;
  }

  .rt-card p {
    margin: 0;
    font-size: 14.5px;
    color: var(--ink);
    white-space: pre-wrap;
    word-break: break-word;
  }

  .rt-when {
    display: none;
  }

  .rt-more {
    display: block;
    margin: 20px auto 0;
  }

  .rt-empty {
    display: none;
    text-align: center;
    color: var(--mute);
    padding: 36px 0;
  }

  .rt-empty-all {
    text-align: center;
    color: var(--mute);
    padding: 42px 16px;
    border: 1px dashed #BFDBFE;
    border-radius: 12px;
    background: #F8FBFF;
    margin-top: 18px;
  }

  @media (max-width:640px) {
    .rt-row {
      grid-template-columns: 44px 1fr;
    }

    .rt-time {
      display: none;
    }

    .rt-day h2 {
      margin-left: 50px;
    }

    .rt-when {
      display: inline;
    }

    .rt-top .rt-stats {
      justify-content: flex-start;
    }
  }

  @media (prefers-reduced-motion:no-preference) {
    .rt-row {
      animation: rt-in .45s both;
    }

    .rt-row:nth-child(2) {
      animation-delay: .06s;
    }

    .rt-row:nth-child(3) {
      animation-delay: .12s;
    }

    @keyframes rt-in {
      from {
        opacity: 0;
        transform: translateY(8px);
      }

      to {
        opacity: 1;
        transform: none;
      }
    }
  }
</style>
@endpush

<div class="rt-wrap">
  <header class="rt-head">
    <div class="rt-top">
      <div class="rt-ico" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round">
          <path d="M3 17l6-6 4 4 8-8" />
        </svg>
      </div>
      <div class="rt-ttl">
        <h1>Timeline</h1>
        <p class="sub">Status and reason history for this rider</p>
      </div>
      <div class="rt-stats" role="group" aria-label="Status entry counts">
        @foreach($statusBoxes as $box)
        <button
          type="button"
          class="rt-stat"
          style="--c: {{ $box['color'] }}"
          data-f="{{ $box['key'] }}"
          aria-pressed="{{ $box['key'] === 'all' ? 'true' : 'false' }}">
          <b>{{ $box['value'] }}</b>
          <em>{{ $box['label'] }}</em>
        </button>
        @endforeach
      </div>
    </div>

  </header>

  @if($totalCount > 0)
  <div class="rt-filters" role="group" aria-label="Filter entries">
    <div class="rt-filters-chips">
      <button type="button" class="rt-btn" data-f="all" aria-pressed="true">All</button>
      <button type="button" class="rt-btn" data-f="green" aria-pressed="false">On duty</button>
      <button type="button" class="rt-btn" data-f="amber" aria-pressed="false">No response</button>
      <button type="button" class="rt-btn" data-f="blue" aria-pressed="false">Follow-up</button>
      <button type="button" class="rt-btn" data-f="red" aria-pressed="false">Leaving</button>
    </div>
    <div class="rt-filters-acts">
      <button type="button" class="rider-btn" data-rider-print data-print-root=".rt-wrap" data-print-title="Rider Timeline">
        <i class="ti ti-printer"></i>Print
      </button>
      <button type="button" class="rider-btn" data-rider-pdf data-print-root=".rt-wrap" data-print-title="Rider Timeline">
        <i class="fas fa-file-pdf"></i>PDF
      </button>
    </div>
  </div>

  <main id="rt-main">
    @php
    $index = 0;
    $grouped = $entries->groupBy('day_key');
    @endphp
    @foreach($grouped as $dayKey => $dayRows)
    <section class="rt-day" data-day="{{ $dayKey }}">
      <h2>{{ $dayRows->first()->day_label }}</h2>
      @foreach($dayRows as $entry)
      @php $index++; @endphp
      <article
        class="rt-row {{ $entry->tone }}"
        data-tone="{{ $entry->tone }}"
        data-index="{{ $index }}"
        @if($index> $initialShow) style="display:none" data-extra="1" @endif
        >
        <div class="rt-time">
          {{ $entry->time_label }}
          <span>{{ $entry->ago }}</span>
        </div>
        <div class="rt-rail">
          <div class="rt-node">
            @if($entry->tone === 'green')
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M5 12.5l4.5 4.5L19 7" />
            </svg>
            @elseif($entry->tone === 'amber')
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round">
              <path d="M6 6l12 12M18 6L6 18" />
            </svg>
            @elseif($entry->tone === 'red')
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
              <path d="M5 12h14M13 6l6 6-6 6" />
            </svg>
            @else
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
              <path d="M7 7h11l-3-3M17 17H6l3 3" />
            </svg>
            @endif
          </div>
        </div>
        <div class="rt-card">
          <div class="rt-who">
            <span class="rt-av">{{ $entry->initial }}</span>
            <strong>{{ $entry->user }}</strong>
            added a reason note
            <span class="rt-when">· {{ $entry->time_label }}</span>
            <span class="rt-pill {{ $entry->tone }}">{{ $entry->label }}</span>
            </div>
          <p>{{ $entry->reason }}</p>
        </div>
      </article>
      @endforeach
    </section>
    @endforeach
  </main>

  <p class="rt-empty" id="rt-empty">No entries with this status.</p>

  @if($totalCount > $initialShow)
  <button class="rt-btn rt-more" type="button" id="rt-more" data-step="5" data-shown="{{ $initialShow }}" data-total="{{ $totalCount }}">
    Show {{ min(5, $totalCount - $initialShow) }} earlier {{ Str::plural('entry', min(5, $totalCount - $initialShow)) }}
  </button>
  @endif
  @else
  <div class="rt-empty-all">
    <b style="display:block;color:#0F1E36;font-size:15px;margin-bottom:4px">No timeline entries yet</b>
    Status notes and reason updates for this rider will appear here.
  </div>
  @endif
</div>

@push('page-scripts')
<script>
  (function() {
    var chips = document.querySelectorAll('.rt-filters-chips .rt-btn');
    var boxes = document.querySelectorAll('.rt-stats .rt-stat');
    var days = document.querySelectorAll('.rt-day');
    var empty = document.getElementById('rt-empty');
    var moreBtn = document.getElementById('rt-more');
    var activeFilter = 'all';

    function visibleByFilter(row) {
      return activeFilter === 'all' || row.classList.contains(activeFilter);
    }

    function setFilter(filter) {
      activeFilter = filter || 'all';
      chips.forEach(function(x) {
        x.setAttribute('aria-pressed', (x.getAttribute('data-f') || 'all') === activeFilter ? 'true' : 'false');
      });
      boxes.forEach(function(x) {
        x.setAttribute('aria-pressed', (x.getAttribute('data-f') || 'all') === activeFilter ? 'true' : 'false');
      });
      refreshDays();
    }

    function refreshDays() {
      var any = false;
      days.forEach(function(day) {
        var n = 0;
        day.querySelectorAll('.rt-row').forEach(function(row) {
          var show = visibleByFilter(row) && row.getAttribute('data-hidden') !== '1';
          row.style.display = show ? '' : 'none';
          if (show) n++;
        });
        day.style.display = n ? '' : 'none';
        if (n) any = true;
      });
      if (empty) empty.style.display = any ? 'none' : 'block';
    }

    chips.forEach(function(chip) {
      chip.addEventListener('click', function() {
        setFilter(chip.getAttribute('data-f') || 'all');
      });
    });

    boxes.forEach(function(box) {
      box.addEventListener('click', function() {
        setFilter(box.getAttribute('data-f') || 'all');
      });
    });

    if (moreBtn) {
      // Initially mark extras as hidden for filter logic
      document.querySelectorAll('.rt-row[data-extra="1"]').forEach(function(row) {
        row.setAttribute('data-hidden', '1');
      });

      moreBtn.addEventListener('click', function() {
        var step = parseInt(moreBtn.getAttribute('data-step') || '5', 10);
        var shown = parseInt(moreBtn.getAttribute('data-shown') || '0', 10);
        var total = parseInt(moreBtn.getAttribute('data-total') || '0', 10);
        var revealed = 0;

        document.querySelectorAll('.rt-row[data-hidden="1"]').forEach(function(row) {
          if (revealed >= step) return;
          row.removeAttribute('data-hidden');
          row.removeAttribute('data-extra');
          revealed++;
        });

        shown += revealed;
        moreBtn.setAttribute('data-shown', String(shown));
        var remaining = Math.max(total - shown, 0);
        if (remaining <= 0) {
          moreBtn.style.display = 'none';
        } else {
          var next = Math.min(step, remaining);
          moreBtn.textContent = 'Show ' + next + ' earlier ' + (next === 1 ? 'entry' : 'entries');
        }
        refreshDays();
      });
    }

    refreshDays();
  })();
</script>
@endpush
@endsection