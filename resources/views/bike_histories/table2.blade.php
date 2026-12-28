@push('third_party_stylesheets')
<style>
    .bike-hist-sheet {
        background: #fff;
    }

    .bike-hist-table {
        width: 100%;
        margin: 0;
        border-collapse: collapse;
        table-layout: fixed;
        text-align: left;
    }

    .bike-hist-table thead th {
        padding: 11px 10px !important;
        border: 0 !important;
        border-bottom: 1px solid #e6edf6 !important;
        border-radius: 0 !important;
        background: #f7f9fc !important;
        color: #5b6b82 !important;
        font-size: 0.68rem !important;
        font-weight: 700 !important;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        text-align: left !important;
        white-space: nowrap;
    }

    .bike-hist-table thead th.col-status,
    .bike-hist-table thead th.col-notes,
    .bike-hist-table td.col-status,
    .bike-hist-table td.col-notes {
        text-align: center !important;
    }

    .bike-hist-table tbody td {
        padding: 13px 10px !important;
        border: 0 !important;
        border-bottom: 1px solid #eef2f7 !important;
        background: #fff;
        color: #1e293b;
        font-size: 0.82rem;
        vertical-align: middle;
        text-align: left !important;
    }

    .bike-hist-table .emp-name-link,
    .bike-hist-table .table-link,
    .bike-hist-table .bike-hist-project,
    .bike-hist-table .bike-hist-date,
    .bike-hist-table .bike-hist-by,
    .bike-hist-table .bike-hist-dash {
        text-align: left !important;
    }

    .bike-hist-table tbody tr:last-child td {
        border-bottom: 0 !important;
    }

    .bike-hist-table tbody tr:hover td {
        background: #f8fbff;
    }

    .bike-hist-table .col-party { width: 28%; }
    .bike-hist-table .col-project { width: 15%; }
    .bike-hist-table .col-date { width: 15%; }
    .bike-hist-table .col-status { width: 13%; }
    .bike-hist-table .col-notes { width: 14%; }

    .bike-hist-person {
        min-width: 0;
    }

    .bike-hist-person .emp-name-link,
    .bike-hist-person .table-link {
        display: block;
        color: #1e4b8e;
        font-weight: 600;
        line-height: 1.35;
        white-space: normal;
    }

    .bike-hist-project {
        color: #0f172a;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
    }

    .bike-hist-date {
        display: block;
        color: #1e4b8e;
        font-weight: 700;
        line-height: 1.25;
        white-space: nowrap;
    }

    .bike-hist-by {
        display: block;
        margin-top: 2px;
        color: #64748b;
        font-size: 0.72rem;
        line-height: 1.25;
    }

    .bike-hist-dash {
        color: #94a3b8;
        font-weight: 600;
    }

    .bike-hist-links {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 6px;
    }

    .bike-hist-links a {
        color: #2f5fcf;
        font-size: 0.7rem;
        font-weight: 600;
        text-decoration: none;
    }

    .bike-hist-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 74px;
        padding: 4px 8px;
        border-radius: 999px;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.02em;
        line-height: 1.2;
        white-space: nowrap;
    }

    .bike-hist-status.is-on {
        background: #e8f8ef;
        color: #157a3a;
    }

    .bike-hist-status.is-off {
        background: #fff4e8;
        color: #c2410c;
    }

    .bike-hist-status.is-absconded {
        background: #fdecec;
        color: #b42318;
    }

    .bike-hist-status.is-other {
        background: #f1f5f9;
        color: #475569;
    }

    .bike-hist-note {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        max-width: 100%;
        padding: 5px 8px;
        border: 0;
        border-radius: 6px;
        background: transparent;
        color: #1e4b8e;
        font-size: 0.74rem;
        font-weight: 600;
        line-height: 1.3;
        white-space: normal;
        cursor: pointer;
    }

    .bike-hist-note:hover {
        background: #f4f8ff;
        border-color: #b9cceb;
    }

    .bike-history-empty {
        padding: 42px 16px;
        text-align: center;
        color: #64748b;
    }

    .bike-history-empty h4 {
        margin: 0 0 6px;
        color: #334155;
        font-size: 1rem;
        font-weight: 700;
    }

    .bike-history-empty p {
        margin: 0;
        font-size: 0.86rem;
    }

    .bike-hist-note-layer {
        position: fixed;
        inset: 0;
        z-index: 1080;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(15, 23, 42, 0.45);
    }

    .bike-hist-note-layer.is-open {
        display: flex;
    }

    .bike-hist-note-card {
        width: min(460px, 100%);
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.18);
        overflow: hidden;
    }

    .bike-hist-note-card header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 16px;
        background: linear-gradient(90deg, #1E4B8E, #2F5FCF);
        color: #fff;
    }

    .bike-hist-note-card header h6 {
        margin: 0;
        color: #fff !important;
        font-size: 0.92rem;
        font-weight: 700;
    }

    .bike-hist-note-card header button {
        width: 28px;
        height: 28px;
        border: 0;
        border-radius: 6px;
        background: rgba(255, 255, 255, 0.16);
        color: #fff;
        font-size: 1.1rem;
        line-height: 1;
        cursor: pointer;
    }

    .bike-hist-note-card pre {
        margin: 0;
        max-height: 46vh;
        overflow: auto;
        padding: 16px;
        white-space: pre-wrap;
        word-break: break-word;
        color: #1e293b;
        font-family: inherit;
        font-size: 0.84rem;
        line-height: 1.5;
        background: #fff;
    }

    .bike-hist-note-card footer {
        display: flex;
        justify-content: flex-end;
        padding: 0 16px 16px;
    }

    .bike-hist-note-card .note-copy {
        padding: 7px 12px;
        border: 0;
        border-radius: 8px;
        background: #2F5FCF;
        color: #fff;
        font-size: 0.8rem;
        font-weight: 600;
        cursor: pointer;
    }

    @media (max-width: 767px) {
        .bike-hist-table,
        .bike-hist-table thead,
        .bike-hist-table tbody,
        .bike-hist-table tr,
        .bike-hist-table td {
            display: block;
            width: 100%;
        }

        .bike-hist-table thead {
            display: none;
        }

        .bike-hist-table tbody tr {
            padding: 12px 14px;
            border-bottom: 1px solid #eef2f7;
        }

        .bike-hist-table tbody td {
            padding: 4px 0 !important;
            border: 0 !important;
        }

        .bike-hist-table td.col-status,
        .bike-hist-table td.col-notes {
            text-align: left !important;
        }
    }
</style>
@endpush

@if(count($bikeHistory) === 0)
<div class="bike-history-empty">
    <h4>No history found</h4>
    <p>There are no bike assignment records to display.</p>
</div>
@else
<div class="bike-hist-sheet table-responsive">
    <table class="bike-hist-table" id="bikeHistoryTable">
        <thead>
            <tr>
                <th class="col-party">Rider / Company</th>
                <th class="col-project">Project</th>
                <th class="col-date">Assigned</th>
                <th class="col-date">Returned</th>
                <th class="col-status">Status</th>
                <th class="col-notes">Notes</th>
            </tr>
        </thead>
        <tbody>
            @foreach($bikeHistory as $r)
            @php
                $warehouse = strtolower(trim((string) $r->warehouse));
                $statusLabel = 'On Road';
                $statusClass = 'is-on';
                if ($warehouse === 'absconded') {
                    $statusLabel = 'Absconded';
                    $statusClass = 'is-absconded';
                } elseif (in_array($warehouse, ['return', 'vacation'], true)) {
                    $statusLabel = 'Off Road';
                    $statusClass = 'is-off';
                } elseif ($warehouse !== '' && $warehouse !== 'active') {
                    $statusLabel = $r->warehouse;
                    $statusClass = 'is-other';
                }

                $noteText = trim((string) ($r->notes ?? ''));
                $notePreview = '';
                if ($noteText !== '') {
                    if (preg_match('/\*Reason:\*\s*(.+)/i', $noteText, $reasonMatch)) {
                        $notePreview = trim($reasonMatch[1]);
                    } else {
                        $notePreview = trim(preg_replace('/\s+/', ' ', str_replace('*', '', $noteText)));
                    }
                    $notePreview = \Illuminate\Support\Str::limit($notePreview, 28);
                }
                $assignedBy = $r->created_by ? optional(\App\Models\User::find($r->created_by))->name : null;
                $returnedBy = ($r->return_date && $r->updated_by) ? optional(\App\Models\User::find($r->updated_by))->name : null;
                $projectName = $r->customer_id
                    ? (company_table('customers')->where('id', $r->customer_id)->value('name') ?? '-')
                    : '-';
                $assignConditionUrl = $r->conditionAttachmentUrl('assign');
                $returnConditionUrl = $r->return_date ? $r->conditionAttachmentUrl('return') : null;
            @endphp
            <tr>
                <td class="col-party">
                    <div class="bike-hist-person">
                            @if($r->rider_id)
                            <x-entity-name-link
                                class="table-link"
                                :name="$r->rider->name ?? '-'"
                                :code="$r->rider->rider_id ?? ''"
                                :image-name="$r->rider->image_name ?? null"
                                :href="route('riders.show', $r->rider_id)"
                                target="_blank"
                            />
                            @elseif($r->rental_company_id)
                            <a href="{{ route('bikeRentCompanies.show', $r->rental_company_id) }}"
                                class="table-link"
                                target="_blank">
                                {{ $r->rentalCompany->name ?? '-' }}
                            </a>
                            @else
                            <span class="text-muted">-</span>
                            @endif
                    </div>
                </td>
                <td class="col-project">
                    <span class="bike-hist-project">{{ $projectName }}</span>
                </td>
                <td class="col-date">
                    <a href="{{ route('bikes.assignContract', $r->id) }}"
                        class="bike-hist-date"
                        data-toggle="tooltip"
                        title="View assignment details"
                        target="_blank">
                        {{ $r->note_date ? \Carbon\Carbon::parse($r->note_date)->format('d M Y') : '-' }}
                    </a>
                    <span class="bike-hist-by">{{ $assignedBy ?: '—' }}</span>
                    @if($r->contract || $assignConditionUrl)
                    <div class="bike-hist-links">
                        @if($r->contract)
                        <a href="{{ storage_url('app/contract/'.$r->contract) }}" target="_blank">Contract</a>
                        @endif
                        @if($assignConditionUrl)
                        <a href="{{ $assignConditionUrl }}" target="_blank">Condition</a>
                        @endif
                    </div>
                    @endif
                </td>
                <td class="col-date">
                    @if($r->return_date)
                    <a href="{{ route('bikes.returnContract', $r->id) }}"
                        class="bike-hist-date"
                        data-toggle="tooltip"
                        title="View return details"
                        target="_blank">
                        {{ \Carbon\Carbon::parse($r->return_date)->format('d M Y') }}
                    </a>
                    <span class="bike-hist-by">{{ $returnedBy ?: '—' }}</span>
                    @if($returnConditionUrl)
                    <div class="bike-hist-links">
                        <a href="{{ $returnConditionUrl }}" target="_blank">Condition</a>
                    </div>
                    @endif
                    @else
                    <span class="bike-hist-dash">—</span>
                    @endif
                </td>
                <td class="col-status">
                    <span class="bike-hist-status {{ $statusClass }}">{{ $statusLabel }}</span>
                </td>
                <td class="col-notes">
                    @if($noteText !== '')
                    <button type="button" class="bike-hist-note" data-notes="{{ $noteText }}" title="View note">
                        {{ $notePreview }}
                    </button>
                    @else
                    <span class="bike-hist-dash">—</span>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>

<div class="bike-hist-note-layer" id="bikeHistNoteLayer" hidden>
    <div class="bike-hist-note-card" role="dialog" aria-modal="true" aria-labelledby="bikeHistNoteTitle">
        <header>
            <h6 id="bikeHistNoteTitle">Assignment note</h6>
            <button type="button" class="bike-hist-note-close" aria-label="Close">&times;</button>
        </header>
        <pre id="bikeHistNoteBody"></pre>
        <footer>
            <button type="button" class="note-copy">Copy note</button>
        </footer>
    </div>
</div>
@endif

@push('page-scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var layer = document.getElementById('bikeHistNoteLayer');
        if (!layer) return;

        var body = document.getElementById('bikeHistNoteBody');
        var copyBtn = layer.querySelector('.note-copy');
        var currentNote = '';

        function closeNote() {
            layer.classList.remove('is-open');
            layer.hidden = true;
            currentNote = '';
        }

        function openNote(note) {
            currentNote = note || '';
            body.textContent = currentNote;
            layer.hidden = false;
            layer.classList.add('is-open');
        }

        document.querySelectorAll('.bike-hist-note').forEach(function (button) {
            button.addEventListener('click', function () {
                openNote(button.getAttribute('data-notes') || '');
            });
        });

        layer.querySelector('.bike-hist-note-close').addEventListener('click', closeNote);
        layer.addEventListener('click', function (event) {
            if (event.target === layer) closeNote();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && layer.classList.contains('is-open')) closeNote();
        });

        function copyNote(text) {
            var fallback = function () {
                var area = document.createElement('textarea');
                area.value = text;
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.left = '-9999px';
                document.body.appendChild(area);
                area.select();
                var copied = document.execCommand('copy');
                document.body.removeChild(area);
                if (!copied) throw new Error('copy failed');
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                return navigator.clipboard.writeText(text).catch(fallback);
            }
            return Promise.resolve().then(fallback);
        }

        copyBtn.addEventListener('click', function () {
            if (!currentNote) return;
            copyNote(currentNote).then(function () {
                if (window.toastr) toastr.success('Notes copied to clipboard');
            }).catch(function () {
                if (window.toastr) toastr.error('Failed to copy');
            });
        });
    });
</script>
@endpush
