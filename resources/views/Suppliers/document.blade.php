@extends('Suppliers.view')

@section('page_content')
@php
  $allFiles = collect($files ?? []);
  $missingFiles = $missingFiles ?? [];
  $completeCount = $allFiles->count();
  $pendingCount = count($missingFiles);
  $expiredCount = 0;
  foreach ($allFiles as $f) {
    if (empty($f->expiry_date)) {
      continue;
    }
    $badge = \App\Support\EntityExpiry::badgeForDate($f->expiry_date, $f->name ?? 'Document');
    if (($badge['status'] ?? '') === 'expired') {
      $expiredCount++;
    }
  }
@endphp

<div class="card-action mb-0">
  @can('suppliers_documents_view')
  <div class="card rider-docs-card rider-mcard mb-4" id="supplier-docs-card">
    <div class="rider-mhdr">
      <div class="rider-hic" aria-hidden="true"><i class="ti ti-folder"></i></div>
      <div class="rider-htt">
        <b>Documents</b>
        <span>Checklist uploads and additional documents by name</span>
      </div>
      <div class="rider-stats">
        <span class="rider-stat" style="--c:#16A34A"><b>{{ $completeCount }}</b><em>Complete</em></span>
        <span class="rider-stat" style="--c:#D97706"><b>{{ $pendingCount }}</b><em>Pending</em></span>
        <span class="rider-stat" style="--c:#DC2626"><b>{{ $expiredCount }}</b><em>Expired</em></span>
      </div>
    </div>

    <div class="rider-mbar">
      <div class="rider-docs-search">
        <input type="text"
          class="rider-field"
          id="file-search"
          placeholder="Quick Search..."
          autocomplete="off">
      </div>
      <div class="rider-acts rider-docs-toolbar">
        <button type="button" class="rider-btn" id="supplier-docs-print">
          <i class="ti ti-printer"></i>Print
        </button>
        <button type="button" class="rider-btn" id="supplier-docs-pdf">
          <i class="fas fa-file-pdf"></i>PDF
        </button>
        @can('suppliers_documents_create')
        <a class="rider-btn show-modal rider-docs-upload-btn"
          href="javascript:void(0);"
          data-action="{{ route('files.create', ['type_id' => $supplier->id, 'type' => 'supplier']) }}"
          data-size="sm"
          data-title="Upload">
          <i class="ti ti-upload"></i>Upload
        </a>
        @endcan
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

            @foreach($allFiles as $supplierFile)
            @php
              $displayName = ucwords(str_replace('_', ' ', (string) ($supplierFile->name ?? 'Document')));
              $fileUrl = storage_url($supplierFile->type . '/' . $supplierFile->type_id . '/' . $supplierFile->file_name);
              $ext = strtolower((string) ($supplierFile->file_type ?? pathinfo((string) $supplierFile->file_name, PATHINFO_EXTENSION)));
              $iconClass = match (true) {
                in_array($ext, ['pdf'], true) => 'ti-file-check text-success',
                in_array($ext, ['doc', 'docx'], true) => 'ti-file-type-doc text-primary',
                in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) => 'ti-photo text-success',
                default => 'ti-file-text text-secondary',
              };
              $docBadge = !empty($supplierFile->expiry_date)
                ? \App\Support\EntityExpiry::badgeForDate($supplierFile->expiry_date, $displayName, $fileUrl)
                : ['status' => 'none', 'label' => 'No expiry', 'class' => 'bg-secondary', 'text' => 'No expiry', 'expiry' => null, 'name' => $displayName];
              $rowStatus = ($docBadge['status'] ?? '') === 'expired' ? 'expired' : 'complete';
            @endphp
            <tr class="file-row is-{{ $rowStatus }}" data-name="{{ strtolower($displayName . ' ' . ($supplierFile->name ?? '')) }}">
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
                      data-file-name="{{ $supplierFile->file_name ?: ($displayName . '.pdf') }}"
                      data-file-meta="{{ $displayName }}"
                      data-file-context="{{ $displayName }}">
                      {{ $displayName }}
                    </a>
                    <div class="text-muted small">
                      Uploaded document
                      @if(!empty($supplierFile->updated_at))
                        · {{ \App\Helpers\General::DateFormat($supplierFile->updated_at) }}
                      @endif
                    </div>
                  </div>
                </div>
              </td>
              <td class="text-center">
                <span class="badge bg-label-secondary">Single</span>
              </td>
              <td class="text-center">
                @if($rowStatus === 'expired')
                  <span class="badge bg-label-danger">Expired</span>
                @else
                  <span class="badge bg-label-success">Complete</span>
                @endif
              </td>
              <td class="text-center">
                @include('riders._document_expiry_badge', ['badge' => $docBadge])
              </td>
              <td class="text-end">
                <div class="rider-docs-actions d-inline-flex align-items-center justify-content-end gap-1">
                  @can('suppliers_documents_edit')
                  <a class="rider-btn rider-docs-ico-btn is-edit show-modal"
                    href="javascript:void(0);"
                    data-action="{{ route('files.edit', $supplierFile->id) }}"
                    data-size="sm"
                    data-title="Edit Document"
                    title="Edit"
                    aria-label="Edit">
                    <i class="ti ti-edit"></i>
                  </a>
                  @endcan
                  @can('suppliers_documents_delete')
                  <a href="javascript:void(0);"
                    data-url="{{ route('files.destroy', $supplierFile->id) }}"
                    class="rider-btn rider-docs-ico-btn is-delete delete-file"
                    title="Delete"
                    aria-label="Delete">
                    <i class="ti ti-trash"></i>
                  </a>
                  @endcan
                </div>
              </td>
            </tr>
            @endforeach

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
                <span class="badge bg-label-secondary">Single</span>
              </td>
              <td class="text-center">
                <span class="badge rider-docs-missing-badge">Missing</span>
              </td>
              <td class="text-center">
                <span class="text-muted">—</span>
              </td>
              <td class="text-end">
                <div class="rider-docs-actions d-inline-flex align-items-center justify-content-end gap-1">
                  @can('suppliers_documents_create')
                  <a class="rider-btn rider-docs-ico-btn is-upload show-modal"
                    href="javascript:void(0);"
                    data-action="{{ route('files.create', [
                      'type_id' => $supplier->id,
                      'type' => 'supplier',
                      'suggested_name' => $fileName
                    ]) }}"
                    data-size="sm"
                    data-title="Upload {{ $fileName }}"
                    title="Upload"
                    aria-label="Upload">
                    <i class="ti ti-upload"></i>
                  </a>
                  @endcan
                </div>
              </td>
            </tr>
            @endforeach

            @if($allFiles->isEmpty() && empty($missingFiles))
            <tr>
              <td colspan="6" class="text-center py-5">
                <i class="ti ti-folder-off fs-2 text-muted d-block mb-2"></i>
                <div class="fw-medium">No documents uploaded</div>
                <div class="text-muted small mb-3">Upload a supplier document to get started</div>
                @can('suppliers_documents_create')
                <a class="rider-btn show-modal rider-docs-upload-btn"
                  href="javascript:void(0);"
                  data-action="{{ route('files.create', ['type_id' => $supplier->id, 'type' => 'supplier']) }}"
                  data-size="sm"
                  data-title="Upload">
                  <i class="ti ti-upload"></i>Upload
                </a>
                @endcan
              </td>
            </tr>
            @endif
          </tbody>
        </table>

        <div id="no-results" class="rider-docs-empty text-center py-5" style="display: none;">
          <i class="ti ti-search-off fs-2 text-muted d-block mb-2"></i>
          <div class="fw-medium">No documents found</div>
          <div class="text-muted small">Try a different search term</div>
        </div>
      </div>
    </div>
  </div>
  @else
  <div class="card">
    <div class="card-body text-center py-5">
      <i class="ti ti-lock fs-2 text-muted d-block mb-2"></i>
      <h5 class="mb-1">Access denied</h5>
      <p class="text-muted mb-0">You are not authorized to view supplier documents.</p>
    </div>
  </div>
  @endcan
</div>
@endsection

@section('page-script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script type="text/javascript">
  $(document).ready(function() {
    $(document).on('click', '.delete-file', function(e) {
      e.preventDefault();
      const url = $(this).data('url');
      if (!url) return;

      Swal.fire({
        title: 'Delete document?',
        text: 'This cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete it'
      }).then((result) => {
        if (!result.isConfirmed) return;
        $.ajax({
          url: url,
          type: 'DELETE',
          data: { _token: '{{ csrf_token() }}' },
          success: function() {
            Swal.fire('Deleted!', 'Document has been deleted.', 'success').then(() => location.reload());
          },
          error: function() {
            Swal.fire('Error!', 'Failed to delete document.', 'error');
          }
        });
      });
    });

    function recalculateCounters() {
      let counter = 1;
      $('.file-row:visible').each(function() {
        $(this).find('.row-counter').text(counter++);
      });
    }

    $(document).on('click', '.rider-docs-upload-btn.show-modal, .rider-docs-card .show-modal', function() {
      const title = String($(this).data('title') || '').toLowerCase();
      if (title === 'upload' || title.indexOf('upload') === 0 || title.indexOf('edit') === 0) {
        $('#modalTop').addClass('rider-doc-modal');
      }
    });
    $('#modalTop').on('shown.bs.modal', function() {
      if ($(this).find('.rider-doc-create-form, .rider-doc-upload-form, .supplier-form').length) {
        $(this).addClass('rider-doc-modal');
      }
    });
    $('#modalTop').on('hidden.bs.modal', function() {
      $(this).removeClass('rider-doc-modal');
    });

    $('#file-search').on('keyup', function() {
      const searchTerm = $(this).val().toLowerCase().trim();
      const rows = $('.file-row');
      let visibleRows = 0;

      rows.each(function() {
        const fileName = String($(this).data('name') || '');
        if (!searchTerm || fileName.includes(searchTerm)) {
          $(this).show();
          visibleRows++;
        } else {
          $(this).hide();
        }
      });

      recalculateCounters();

      if (visibleRows === 0 && searchTerm !== '') {
        $('#no-results').show();
        $('#files-table-body').hide();
      } else {
        $('#no-results').hide();
        $('#files-table-body').show();
      }
    });

    function printDocs() {
      const card = document.getElementById('supplier-docs-card');
      if (!card) return;
      const w = window.open('', '_blank');
      if (!w) return;
      w.document.write('<html><head><title>Supplier Documents</title>');
      w.document.write('<link rel="stylesheet" href="{{ asset('css/rider-profile-demo.css') }}">');
      w.document.write('<style>body{font-family:Inter,sans-serif;padding:16px} .rider-mbar,.rider-docs-actions{display:none!important}</style>');
      w.document.write('</head><body>');
      w.document.write(card.outerHTML);
      w.document.write('</body></html>');
      w.document.close();
      setTimeout(function() { w.focus(); w.print(); }, 300);
    }

    $('#supplier-docs-print, #supplier-docs-pdf').on('click', printDocs);
  });
</script>

<style>
  .rider-docs-card {
    border: 1px solid #E0ECFF !important;
    border-radius: 0.85rem;
    overflow: hidden;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
  }

  .rider-docs-toolbar { flex-shrink: 0; }

  .rider-docs-search {
    display: flex;
    align-items: center;
    flex: 0 0 auto;
    width: auto;
  }

  .rider-docs-search .rider-field {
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

  .rider-docs-search .rider-field:focus {
    border-color: #93C5FD !important;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.18) !important;
  }

  .rider-docs-table thead th {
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

  .rider-docs-table tbody td {
    padding: 0.9rem 1rem;
    border-color: #E0ECFF !important;
    vertical-align: middle;
  }

  .rider-docs-table tbody tr.file-row:hover { background: #f8fafc; }
  .rider-docs-table tbody tr.is-missing { background: #fcfcfd; }

  .rider-docs-file-icon {
    width: 2.15rem;
    height: 2.15rem;
    border-radius: 0.55rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
    flex-shrink: 0;
  }
  .rider-docs-file-icon.is-missing { color: #94a3b8; }
  .rider-docs-file-icon i { font-size: 1.05rem; }

  .rider-docs-name {
    color: #0f172a;
    text-decoration: none;
    display: block;
    line-height: 1.25;
  }

  .rider-docs-missing-badge {
    background: #EFF6FF;
    color: #1D4ED8;
    border: 1px solid #BFDBFE;
    font-weight: 600;
    padding: 0.28rem 0.55rem;
  }

  .rider-docs-actions {
    float: none;
    vertical-align: middle;
    flex-wrap: wrap;
    gap: 6px;
  }

  .rider-docs-actions .rider-docs-ico-btn {
    width: 36px;
    min-width: 36px;
    padding: 7px 0;
    gap: 0;
  }

  .rider-prof .rider-docs-actions .rider-docs-ico-btn.is-upload,
  .rider-prof .rider-docs-actions .rider-docs-ico-btn.is-upload > i,
  .rider-prof .rider-docs-actions .rider-docs-ico-btn.is-upload > i::before,
  .rider-prof .rider-docs-actions .rider-docs-ico-btn.is-edit,
  .rider-prof .rider-docs-actions .rider-docs-ico-btn.is-edit > i,
  .rider-prof .rider-docs-actions .rider-docs-ico-btn.is-edit > i::before {
    color: #2563EB !important;
  }

  .rider-prof .rider-docs-actions .rider-docs-ico-btn.is-delete,
  .rider-prof .rider-docs-actions .rider-docs-ico-btn.is-delete > i,
  .rider-prof .rider-docs-actions .rider-docs-ico-btn.is-delete > i::before {
    color: #DC2626 !important;
  }

  .rider-prof .rider-docs-actions .rider-docs-ico-btn:hover,
  .rider-prof .rider-docs-actions .rider-docs-ico-btn:hover > i,
  .rider-prof .rider-docs-actions .rider-docs-ico-btn:hover > i::before {
    color: #fff !important;
  }

  .rider-docs-actions .rider-docs-ico-btn > i { font-size: 18px !important; }
  .rider-docs-empty { background: #fff; }

  @media (max-width: 576px) {
    .rider-docs-search {
      width: 100%;
      min-width: 100%;
      max-width: 100%;
    }
    .rider-docs-toolbar { width: 100%; }
  }
</style>
@endsection
