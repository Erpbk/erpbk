{{-- Soft-nav fragment hook: future partials return this view alone. --}}
{{-- Tab init scripts stay in this fragment so banks-profile-nav re-runs them after swap. --}}
@php
  $files = $files ?? collect();
  $canCreate = auth()->user()?->can('cash_&_banks_banks_create');
  $canEdit = auth()->user()?->can('cash_&_banks_banks_edit');
  $canDelete = auth()->user()?->can('cash_&_banks_banks_delete');

  $monthNames = [
    'january' => 1, 'jan' => 1,
    'february' => 2, 'feb' => 2,
    'march' => 3, 'mar' => 3,
    'april' => 4, 'apr' => 4,
    'may' => 5,
    'june' => 6, 'jun' => 6,
    'july' => 7, 'jul' => 7,
    'august' => 8, 'aug' => 8,
    'september' => 9, 'sep' => 9, 'sept' => 9,
    'october' => 10, 'oct' => 10,
    'november' => 11, 'nov' => 11,
    'december' => 12, 'dec' => 12,
  ];

  if (!function_exists('extractMonthYearBankDocs')) {
    function extractMonthYearBankDocs($fileName, $monthNames) {
      $fileName = strtolower((string) $fileName);
      $month = null;
      $year = null;

      foreach ($monthNames as $monthName => $monthNum) {
        if (strpos($fileName, $monthName) !== false) {
          $month = $monthNum;
          break;
        }
      }

      if (preg_match('/\b(20\d{2})\b/', $fileName, $matches)) {
        $year = (int) $matches[1];
      } elseif (preg_match('/\b(\d{2})\b/', $fileName, $matches)) {
        $twoDigitYear = (int) $matches[1];
        $year = $twoDigitYear < 50 ? 2000 + $twoDigitYear : 1900 + $twoDigitYear;
      }

      if ($year === null) {
        $year = (int) date('Y');
      }

      return ['month' => $month, 'year' => $year];
    }
  }

  $groupedFiles = [];
  $ungroupedFiles = [];

  if (!empty($files) && count($files) > 0) {
    foreach ($files as $bankFile) {
      $monthYear = extractMonthYearBankDocs($bankFile->name ?? '', $monthNames);

      if ($monthYear['month'] !== null) {
        $key = sprintf('%04d-%02d', $monthYear['year'], $monthYear['month']);
        $label = \Carbon\Carbon::create($monthYear['year'], $monthYear['month'], 1)->format('F Y');

        if (!isset($groupedFiles[$key])) {
          $groupedFiles[$key] = [
            'label' => $label,
            'sortKey' => $key,
            'files' => [],
          ];
        }
        $groupedFiles[$key]['files'][] = $bankFile;
      } else {
        $ungroupedFiles[] = $bankFile;
      }
    }
    krsort($groupedFiles);
  }

  $fileRows = [];
  foreach ($groupedFiles as $monthKey => $group) {
    foreach ($group['files'] as $bankFile) {
      $fileRows[] = [
        'file' => $bankFile,
        'monthKey' => $monthKey,
        'typeLabel' => 'Monthly',
        'typeClass' => 'bg-label-info',
        'subtitle' => $group['label'],
      ];
    }
  }
  foreach ($ungroupedFiles as $bankFile) {
    $fileRows[] = [
      'file' => $bankFile,
      'monthKey' => null,
      'typeLabel' => 'Other',
      'typeClass' => 'bg-label-secondary',
      'subtitle' => 'Bank document',
    ];
  }
@endphp
<style>
  .bank-prof .rider-docs-search .rider-field {
    width: 180px;
    height: 34px !important;
    min-height: 34px !important;
    max-height: 34px !important;
    margin: 0;
    padding: 0 12px !important;
    font-size: 13.5px !important;
    line-height: 1.25 !important;
    border: 1px solid #93C5FD !important;
    border-radius: 9px !important;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10) !important;
  }
  .bank-prof .rider-docs-search .rider-field:focus {
    border-color: #93C5FD !important;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.18) !important;
  }
  .bank-prof .rider-docs-table thead th {
    background: #f8fafc;
    color: #64748b;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    border-bottom: 1px solid #E0ECFF !important;
    border-right: 1px solid #E0ECFF !important;
    padding: 0.75rem 1rem;
    white-space: nowrap;
  }
  .bank-prof .rider-docs-table tbody td {
    padding: 0.9rem 1rem;
    border-color: #E0ECFF !important;
    vertical-align: middle;
  }
  .bank-prof .rider-docs-table tbody tr.file-row:hover {
    background: #f8fafc;
  }
  .bank-prof .rider-docs-table tbody tr.is-missing {
    background: #fcfcfd;
  }
  .bank-prof .rider-docs-file-icon {
    width: 2.15rem;
    height: 2.15rem;
    border-radius: 0.55rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
    flex-shrink: 0;
  }
  .bank-prof .rider-docs-file-icon.is-missing {
    background: #f1f5f9;
    color: #94a3b8;
  }
  .bank-prof .rider-docs-file-icon i {
    font-size: 1.05rem;
  }
  .bank-prof .rider-docs-name {
    color: #0f172a;
    text-decoration: none;
    display: block;
    line-height: 1.25;
  }
  .bank-prof .rider-docs-missing-badge {
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #e2e8f0;
    font-weight: 600;
    padding: 0.28rem 0.55rem;
  }
  .bank-prof .rider-docs-actions {
    float: none;
    vertical-align: middle;
    flex-wrap: wrap;
    gap: 6px;
  }
  .bank-prof .rider-docs-actions .rider-docs-ico-btn {
    width: 36px;
    min-width: 36px;
    padding: 7px 0;
    gap: 0;
  }
  .bank-prof.rider-prof .rider-docs-actions .rider-docs-ico-btn.is-upload,
  .bank-prof.rider-prof .rider-docs-actions .rider-docs-ico-btn.is-upload > i,
  .bank-prof.rider-prof .rider-docs-actions .rider-docs-ico-btn.is-upload > i::before {
    color: #2563EB !important;
  }
  .bank-prof.rider-prof .rider-docs-actions .rider-docs-ico-btn.is-edit,
  .bank-prof.rider-prof .rider-docs-actions .rider-docs-ico-btn.is-edit > i,
  .bank-prof.rider-prof .rider-docs-actions .rider-docs-ico-btn.is-edit > i::before {
    color: #2563EB !important;
  }
  .bank-prof.rider-prof .rider-docs-actions .rider-docs-ico-btn.is-delete,
  .bank-prof.rider-prof .rider-docs-actions .rider-docs-ico-btn.is-delete > i,
  .bank-prof.rider-prof .rider-docs-actions .rider-docs-ico-btn.is-delete > i::before {
    color: #DC2626 !important;
  }
  .bank-prof.rider-prof .rider-docs-actions .rider-docs-ico-btn:hover,
  .bank-prof.rider-prof .rider-docs-actions .rider-docs-ico-btn:hover > i,
  .bank-prof.rider-prof .rider-docs-actions .rider-docs-ico-btn:hover > i::before {
    color: #fff !important;
  }
  .bank-prof .rider-docs-actions .rider-docs-ico-btn > i {
    font-size: 18px !important;
  }
  @media (max-width: 576px) {
    .bank-prof .rider-docs-search {
      width: 100%;
      min-width: 100%;
      max-width: 100%;
    }
    .bank-prof .rider-docs-toolbar {
      width: 100%;
    }
  }
</style>
<div data-soft-nav-fragment="banks-documents">
  @can('cash_&_banks_banks_view')
  <div class="card rider-docs-card rider-mcard mb-4">
    <div class="rider-mhdr">
      <div class="rider-hic" aria-hidden="true"><i class="ti ti-folder"></i></div>
      <div class="rider-htt">
        <b>Documents</b>
        <span>Bank documents and uploads by name</span>
      </div>
    </div>
    <div class="rider-mbar">
      <div class="rider-docs-search">
        <input type="text" class="rider-field" id="file-search" placeholder="Quick Search..." autocomplete="off">
      </div>
      <div class="rider-acts rider-docs-toolbar">
        @if($canCreate)
        <a class="rider-btn show-modal rider-docs-upload-btn"
           href="javascript:void(0);"
           data-action="{{ route('files.create', ['type_id' => $banks->id, 'type' => 'bank']) }}"
           data-size="sm"
           data-title="Upload File">
          <i class="ti ti-upload"></i>Upload
        </a>
        @endif
      </div>
    </div>

    <div class="rider-mbody">
      <div class="rider-tw table-responsive">
        <table class="table table-hover align-middle mb-0 rider-docs-table" id="files-table">
          <thead>
            <tr>
              <th style="width: 56px;" class="text-center">#</th>
              <th class="text-start">Document</th>
              <th style="width: 120px;" class="text-center">Type</th>
              <th style="width: 140px;" class="text-center">Status</th>
              <th style="width: 160px;" class="text-center">Expiry</th>
              <th style="width: 160px;" class="text-end">Action</th>
            </tr>
          </thead>
          <tbody id="files-table-body">
            @php $counter = 1; @endphp

            @foreach ($fileRows as $row)
              @php
                $bankFile = $row['file'];
                $displayName = ucwords(str_replace('_', ' ', (string) ($bankFile->name ?? 'Document')));
                $fileUrl = storage_url($bankFile->type . '/' . $bankFile->type_id . '/' . $bankFile->file_name);
                $ext = strtolower((string) ($bankFile->file_type ?? pathinfo((string) $bankFile->file_name, PATHINFO_EXTENSION)));
                $iconClass = match (true) {
                  in_array($ext, ['pdf'], true) => 'ti-pdf text-danger',
                  in_array($ext, ['doc', 'docx'], true) => 'ti-file-type-doc text-primary',
                  in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) => 'ti-photo text-success',
                  default => 'ti-file-text text-secondary',
                };
                $subtitle = $row['subtitle'];
                if (!empty($bankFile->updated_at)) {
                  $subtitle .= ' · ' . \App\Helpers\General::DateFormat($bankFile->updated_at);
                }
                $searchBlob = strtolower($displayName . ' ' . ($bankFile->name ?? '') . ' ' . ($row['subtitle'] ?? ''));
              @endphp
              <tr class="file-row is-complete" data-name="{{ $searchBlob }}" @if($row['monthKey']) data-month-year="{{ $row['monthKey'] }}" @endif>
                <td class="row-counter text-center text-muted">{{ $counter++ }}</td>
                <td class="text-start">
                  <div class="d-flex align-items-center gap-2">
                    <span class="rider-docs-file-icon">
                      <i class="ti {{ $iconClass }}"></i>
                    </span>
                    <div class="min-w-0">
                      <a href="{{ $fileUrl }}"
                         class="js-vc-doc-view rider-docs-name fw-medium"
                         rel="noopener"
                         data-file-url="{{ $fileUrl }}"
                         data-file-name="{{ $bankFile->file_name ?: ($displayName . '.pdf') }}"
                         data-file-meta="{{ $displayName }}"
                         data-file-context="{{ $displayName }}">
                        {{ $displayName }}
                      </a>
                      <div class="text-muted small">{{ $subtitle }}</div>
                    </div>
                  </div>
                </td>
                <td class="text-center">
                  <span class="badge {{ $row['typeClass'] }}">{{ $row['typeLabel'] }}</span>
                </td>
                <td class="text-center">
                  <span class="badge bg-label-success">Uploaded</span>
                </td>
                <td class="text-center">
                  @if(!empty($bankFile->expiry_date))
                    @include('riders._document_expiry_badge', [
                      'badge' => \App\Support\EntityExpiry::badgeForDate($bankFile->expiry_date, $displayName),
                    ])
                  @else
                    <span class="text-muted">—</span>
                  @endif
                </td>
                <td class="text-end">
                  <div class="rider-docs-actions d-inline-flex align-items-center justify-content-end gap-1">
                    @if($canEdit)
                    <a class="rider-btn rider-docs-ico-btn is-edit show-modal"
                       href="javascript:void(0);"
                       data-action="{{ route('files.edit', $bankFile->id) }}"
                       data-size="sm"
                       data-title="Edit Document"
                       title="Edit"
                       aria-label="Edit">
                      <i class="ti ti-edit"></i>
                    </a>
                    @endif
                    @if($canDelete)
                    <a href="javascript:void(0);"
                       data-url="{{ route('files.destroy', $bankFile->id) }}"
                       class="rider-btn rider-docs-ico-btn is-delete delete-file"
                       title="Delete"
                       aria-label="Delete">
                      <i class="ti ti-trash"></i>
                    </a>
                    @endif
                  </div>
                </td>
              </tr>
            @endforeach

            @if(!empty($missingFiles))
              @foreach($missingFiles as $key => $fileName)
              <tr class="file-row is-missing" data-name="{{ strtolower($fileName) }}">
                <td class="row-counter text-center text-muted">{{ $counter++ }}</td>
                <td class="text-start">
                  <div class="d-flex align-items-center gap-2">
                    <span class="rider-docs-file-icon is-missing">
                      <i class="ti ti-file-off"></i>
                    </span>
                    <div class="min-w-0">
                      <div class="rider-docs-name fw-medium text-body">{{ $fileName }}</div>
                      <div class="text-muted small">Required · not uploaded yet</div>
                    </div>
                  </div>
                </td>
                <td class="text-center">
                  <span class="badge bg-label-secondary">Required</span>
                </td>
                <td class="text-center">
                  <span class="badge rider-docs-missing-badge">Missing</span>
                </td>
                <td class="text-center">
                  <span class="text-muted">—</span>
                </td>
                <td class="text-end">
                  <div class="rider-docs-actions d-inline-flex align-items-center justify-content-end gap-1">
                    @if($canCreate)
                    <a class="rider-btn rider-docs-ico-btn is-upload show-modal"
                       href="javascript:void(0);"
                       data-action="{{ route('files.create', [
                         'type_id' => $banks->id,
                         'type' => 'bank',
                         'suggested_name' => $fileName
                       ]) }}"
                       data-size="sm"
                       data-title="Upload {{ $fileName }}"
                       title="Upload"
                       aria-label="Upload">
                      <i class="ti ti-upload"></i>
                    </a>
                    @endif
                  </div>
                </td>
              </tr>
              @endforeach
            @endif
          </tbody>
          <tfoot id="no-results" style="display: none;">
            <tr>
              <td colspan="6" class="text-center py-5">
                <i class="ti ti-folder-off fs-2 text-muted d-block mb-2"></i>
                <div class="fw-medium">No documents found</div>
                <div class="text-muted small mb-0">Try a different search, or upload a new file</div>
              </td>
            </tr>
          </tfoot>
        </table>
      </div>
    </div>
  </div>
  @else
  <div class="alert alert-danger text-center m-3">
    <i class="fa fa-exclamation-triangle"></i> You don't have permission to view documents.
  </div>
  @endcan

<script>
(function () {
  function docsRoot() {
    return document.querySelector('[data-soft-nav-fragment="banks-documents"]');
  }

  function filterBankDocs(rawTerm) {
    var root = docsRoot();
    if (!root || !window.jQuery) return;
    var $ = window.jQuery;
    var searchTerm = String(rawTerm || '').toLowerCase().trim();
    var fileRows = $(root).find('.file-row');
    var visibleRows = 0;

    fileRows.each(function () {
      var fileName = String($(this).attr('data-name') || $(this).data('name') || '');
      if (!searchTerm || fileName.indexOf(searchTerm) !== -1) {
        $(this).show();
        visibleRows++;
      } else {
        $(this).hide();
      }
    });

    var counter = 1;
    fileRows.filter(':visible').each(function () {
      $(this).find('.row-counter').text(counter++);
    });

    if (visibleRows === 0 && searchTerm !== '') {
      $(root).find('#no-results').show();
      $(root).find('#files-table-body').hide();
    } else {
      $(root).find('#no-results').hide();
      $(root).find('#files-table-body').show();
    }
  }

  function initBankDocumentsTab() {
    if (!window.jQuery) return false;
    var $ = window.jQuery;
    var root = docsRoot();
    if (!root) return false;

    $(document).off('click.bankDocModal', '.rider-docs-upload-btn.show-modal, .rider-docs-card .show-modal')
      .on('click.bankDocModal', '.rider-docs-upload-btn.show-modal, .rider-docs-card .show-modal', function () {
        var title = String($(this).data('title') || '').toLowerCase();
        if (title === 'upload' || title.indexOf('upload') === 0 || title.indexOf('update') === 0 || title.indexOf('edit') === 0) {
          $('#modalTop').addClass('rider-doc-modal');
        }
      });
    $('#modalTop').off('shown.bs.modal.bankDocModal').on('shown.bs.modal.bankDocModal', function () {
      if ($(this).find('.rider-doc-create-form, .rider-doc-upload-form').length) {
        $(this).addClass('rider-doc-modal');
      }
    });
    $('#modalTop').off('hidden.bs.modal.bankDocModal').on('hidden.bs.modal.bankDocModal', function () {
      $(this).removeClass('rider-doc-modal');
    });
    $(document).off('click.bankDocModalClose', '#modalTop.rider-doc-modal .btn-close')
      .on('click.bankDocModalClose', '#modalTop.rider-doc-modal .btn-close', function (e) {
        e.preventDefault();
        e.stopPropagation();
        var modalEl = document.getElementById('modalTop');
        if (!modalEl) return;
        if (window.bootstrap && window.bootstrap.Modal) {
          window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
        } else if ($('#modalTop').modal) {
          $('#modalTop').modal('hide');
        }
      });

    $(document).off('click.bankProfTab', '.delete-file').on('click.bankProfTab', '.delete-file', function (e) {
      e.preventDefault();
      var url = $(this).data('url');
      if (typeof Swal === 'undefined') {
        if (confirm('Delete this file?')) {
          $.ajax({ url: url, type: 'DELETE', data: { _token: '{{ csrf_token() }}' }, success: function () { location.reload(); } });
        }
        return;
      }
      Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Yes, delete it!'
      }).then(function (result) {
        if (!result.isConfirmed) return;
        $.ajax({
          url: url,
          type: 'DELETE',
          data: { _token: '{{ csrf_token() }}' },
          success: function () {
            Swal.fire('Deleted!', 'File has been deleted.', 'success').then(function () { location.reload(); });
          },
          error: function () {
            Swal.fire('Error!', 'Failed to delete file.', 'error');
          }
        });
      });
    });

    // Document-delegated so soft-nav swaps and late jQuery still work.
    $(document)
      .off('input.bankDocSearch keyup.bankDocSearch', '#file-search')
      .on('input.bankDocSearch keyup.bankDocSearch', '#file-search', function () {
        filterBankDocs($(this).val());
      });

    if ($(root).find('#files-table-body tr').length === 0) {
      $(root).find('#no-results').show();
      $(root).find('#files-table-body').hide();
    } else {
      $(root).find('#no-results').hide();
      $(root).find('#files-table-body').show();
    }

    return true;
  }

  function scheduleInit() {
    if (initBankDocumentsTab()) return;
    var tries = 0;
    var timer = setInterval(function () {
      tries += 1;
      if (initBankDocumentsTab() || tries > 40) clearInterval(timer);
    }, 50);
  }

  scheduleInit();
  document.addEventListener('soft-nav:banks-profile', scheduleInit);
})();
</script>
</div>
