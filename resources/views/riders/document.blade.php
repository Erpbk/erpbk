@extends('riders.view')

@section('page_content')
@php
  $checklist = $checklist ?? [];
  $allFiles = collect($files ?? []);
  $uploadedCount = isset($uploadedCount) ? (int) $uploadedCount : collect($checklist)->where('status', 'complete')->count();
  $pendingCount = isset($pendingCount) ? (int) $pendingCount : collect($checklist)->whereIn('status', ['missing', 'partial'])->count();
  $expiringCount = 0;
  $expiredCount = 0;
  $checklistFileIds = [];
  foreach ($checklist as $row) {
    $checkFiles = array_filter([
      $row['file'] ?? null,
      $row['front_file'] ?? null,
      $row['back_file'] ?? null,
    ]);
    foreach ($checkFiles as $f) {
      if (!empty($f->id)) {
        $checklistFileIds[] = (int) $f->id;
      }
      $meta = \App\Support\RiderDocumentReplacement::expiryMetaForFile($f, $riders);
      $status = $meta['status'] ?? 'none';
      if (in_array($status, ['expired'], true)) {
        $expiredCount++;
      } elseif (in_array($status, ['expiring', 'critical', 'warning'], true)) {
        $expiringCount++;
      }
    }
  }
  $extraFiles = $allFiles->filter(function ($f) use ($checklistFileIds) {
    return !in_array((int) ($f->id ?? 0), $checklistFileIds, true);
  })->values();
  foreach ($extraFiles as $f) {
    $meta = \App\Support\RiderDocumentReplacement::expiryMetaForFile($f, $riders);
    $status = $meta['status'] ?? 'none';
    if (in_array($status, ['expired'], true)) {
      $expiredCount++;
    } elseif (in_array($status, ['expiring', 'critical', 'warning'], true)) {
      $expiringCount++;
    }
  }
@endphp

<div class="card-action mb-0">
  @can('riders_documents_view')
  <div class="card rider-docs-card rider-mcard mb-4">
    <div class="rider-mhdr">
      <div class="rider-hic" aria-hidden="true"><i class="ti ti-folder"></i></div>
      <div class="rider-htt">
        <b>Documents</b>
        <span>Checklist uploads and additional documents by name</span>
      </div>
      <div class="rider-stats">
        <span class="rider-stat" style="--c:#16A34A"><b>{{ $uploadedCount }}</b><em>Complete</em></span>
        <span class="rider-stat" style="--c:#D97706"><b>{{ $pendingCount }}</b><em>Pending</em></span>
        @if($extraFiles->isNotEmpty())
        <span class="rider-stat" style="--c:#3B82F6"><b>{{ $extraFiles->count() }}</b><em>Other</em></span>
        @endif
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
        <button type="button" class="rider-btn" data-rider-print data-print-root=".rider-docs-card" data-print-title="Rider Documents">
          <i class="ti ti-printer"></i>Print
        </button>
        <button type="button" class="rider-btn" data-rider-pdf data-print-root=".rider-docs-card" data-print-title="Rider Documents">
          <i class="fas fa-file-pdf"></i>PDF
        </button>
        @can('riders_documents_create')
        <a class="rider-btn show-modal rider-docs-upload-btn"
          href="javascript:void(0);"
          data-action="{{ route('files.create', ['type_id' => $riders->id, 'type' => 'rider']) }}"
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
          @forelse ($checklist as $row)
          @php
            $status = $row['status'] ?? 'missing';
            $isDual = ($row['kind'] ?? '') === 'dual';
            $primaryFile = $isDual
              ? ($row['front_file'] ?? $row['back_file'] ?? null)
              : ($row['file'] ?? null);
            $docBadge = $primaryFile
              ? \App\Support\RiderDocumentReplacement::expiryMetaForFile($primaryFile, $riders)
              : ['status' => 'none', 'expiry' => null, 'label' => null];
            $uploadUrl = route('files.rider-document-upload', [
              'rider' => $riders->id,
              'documentType' => $row['document_type_id'],
            ]);
            $modalTitle = ($status === 'complete' || $status === 'partial' ? 'Update' : 'Upload') . ' ' . \App\Support\RiderDocumentChecklist::cleanDocumentLabel($row['label'] ?? '');
            $searchBlob = strtolower(($row['label'] ?? '') . ' ' . ($row['key'] ?? '') . ' ' . ($row['front_label'] ?? '') . ' ' . ($row['back_label'] ?? ''));
          @endphp
          <tr class="file-row is-{{ $status }}" data-name="{{ $searchBlob }}">
            <td class="row-counter text-center text-muted">{{ $counter++ }}</td>
            <td class="text-start">
              <div class="d-flex align-items-center gap-2">
                <span class="rider-docs-file-icon {{ $status === 'missing' ? 'is-missing' : '' }}">
                  <i class="ti {{ $isDual ? 'ti-copy' : ($status === 'complete' ? 'ti-file-check' : 'ti-file-off') }}"></i>
                </span>
                <div class="min-w-0">
                  <div class="rider-docs-name fw-medium text-body">{{ $row['label'] }}</div>
                  <div class="text-muted small">
                    @if($isDual)
                      @if(!empty($row['front_file']))
                        @php
                          $frontUrl = storage_url($row['front_file']->type . '/' . $row['front_file']->type_id . '/' . $row['front_file']->file_name);
                          $frontName = $row['front_file']->file_name ?: (($row['front_label'] ?: 'Front') . '.pdf');
                          $frontLabel = $row['front_label'] ?: 'Front';
                        @endphp
                        <a href="{{ $frontUrl }}"
                          class="js-vc-doc-view"
                          rel="noopener"
                          data-file-url="{{ $frontUrl }}"
                          data-file-name="{{ $frontName }}"
                          data-file-meta="{{ $row['label'] }} · {{ $frontLabel }}"
                          data-file-context="{{ $row['label'] }}">{{ $frontLabel }}</a>
                      @else
                        <span>{{ $row['front_label'] ?: 'Front' }}</span>
                      @endif
                      <span class="mx-1">·</span>
                      @if(!empty($row['back_file']))
                        @php
                          $backUrl = storage_url($row['back_file']->type . '/' . $row['back_file']->type_id . '/' . $row['back_file']->file_name);
                          $backName = $row['back_file']->file_name ?: (($row['back_label'] ?: 'Back') . '.pdf');
                          $backLabel = $row['back_label'] ?: 'Back';
                        @endphp
                        <a href="{{ $backUrl }}"
                          class="js-vc-doc-view"
                          rel="noopener"
                          data-file-url="{{ $backUrl }}"
                          data-file-name="{{ $backName }}"
                          data-file-meta="{{ $row['label'] }} · {{ $backLabel }}"
                          data-file-context="{{ $row['label'] }}">{{ $backLabel }}</a>
                      @else
                        <span>{{ $row['back_label'] ?: 'Back' }}</span>
                      @endif
                    @elseif(!empty($row['file']))
                      @php
                        $fileUrl = storage_url($row['file']->type . '/' . $row['file']->type_id . '/' . $row['file']->file_name);
                        $fileName = $row['file']->file_name ?: (($row['label'] ?? 'Document') . '.pdf');
                      @endphp
                      <a href="{{ $fileUrl }}"
                        class="js-vc-doc-view"
                        rel="noopener"
                        data-file-url="{{ $fileUrl }}"
                        data-file-name="{{ $fileName }}"
                        data-file-meta="{{ $row['label'] }}"
                        data-file-context="{{ $row['label'] }}">View file</a>
                      @if(!empty($row['file']->updated_at))
                        · {{ \App\Helpers\General::DateFormat($row['file']->updated_at) }}
                      @endif
                    @else
                      Required · not uploaded yet
                    @endif
                  </div>
                </div>
              </div>
            </td>
            <td class="text-center">
              <span class="badge {{ $isDual ? 'bg-label-info' : 'bg-label-secondary' }}">
                {{ $isDual ? 'Dual' : 'Single' }}
              </span>
            </td>
            <td class="text-center">
              @if($status === 'complete')
                <span class="badge bg-label-success">Complete</span>
              @elseif($status === 'partial')
                <span class="badge bg-label-warning">Partial</span>
              @else
                <span class="badge rider-docs-missing-badge">Missing</span>
              @endif
            </td>
            <td class="text-center">
              @if($primaryFile)
                @include('riders._document_expiry_badge', ['badge' => $docBadge])
              @else
                <span class="text-muted">—</span>
              @endif
            </td>
            <td class="text-end">
              <div class="rider-docs-actions d-inline-flex align-items-center justify-content-end gap-1">
                @if(auth()->user()?->can('riders_documents_create') || auth()->user()?->can('riders_documents_edit') || auth()->user()?->can('documents_create') || auth()->user()?->can('documents_edit'))
                <a class="rider-btn rider-docs-ico-btn {{ $status === 'complete' ? 'is-edit' : 'is-upload' }} show-modal"
                  href="javascript:void(0);"
                  data-action="{{ $uploadUrl }}"
                  data-size="lg"
                  data-title="{{ $modalTitle }}"
                  title="{{ $status === 'complete' ? 'Edit' : 'Upload' }}"
                  aria-label="{{ $status === 'complete' ? 'Edit' : 'Upload' }}">
                  <i class="ti {{ $status === 'complete' ? 'ti-edit' : 'ti-upload' }}"></i>
                </a>
                @endif
                @can('riders_documents_delete')
                  @php
                    $deleteIds = [];
                    if (!empty($row['file'])) { $deleteIds[] = $row['file']->id; }
                    if (!empty($row['front_file'])) { $deleteIds[] = $row['front_file']->id; }
                    if (!empty($row['back_file'])) { $deleteIds[] = $row['back_file']->id; }
                  @endphp
                  @if(!empty($deleteIds))
                  <a href="javascript:void(0);"
                    data-ids="{{ implode(',', $deleteIds) }}"
                    class="rider-btn rider-docs-ico-btn is-delete delete-doc-type"
                    title="Delete"
                    aria-label="Delete">
                    <i class="ti ti-trash"></i>
                  </a>
                  @endif
                @endcan
              </div>
            </td>
          </tr>
          @empty
          @if($extraFiles->isEmpty())
          <tr>
            <td colspan="6" class="text-center py-5">
              <i class="ti ti-folder-off fs-2 text-muted d-block mb-2"></i>
              <div class="fw-medium">No document types configured</div>
              <div class="text-muted small mb-3">Add document types in Rider Document Settings, or upload a document by name</div>
              @can('riders_documents_create')
              <a class="rider-btn show-modal rider-docs-upload-btn"
                href="javascript:void(0);"
                data-action="{{ route('files.create', ['type_id' => $riders->id, 'type' => 'rider']) }}"
                data-size="sm"
                data-title="Upload">
                <i class="ti ti-upload"></i>Upload
              </a>
              @endcan
            </td>
          </tr>
          @endif
          @endforelse

          @foreach($extraFiles as $riderFile)
          @php
            $docBadge = \App\Support\RiderDocumentReplacement::expiryMetaForFile($riderFile, $riders);
            $displayName = ucwords(str_replace('_', ' ', (string) ($riderFile->name ?? 'Document')));
            $fileUrl = storage_url($riderFile->type . '/' . $riderFile->type_id . '/' . $riderFile->file_name);
            $ext = strtolower((string) ($riderFile->file_type ?? pathinfo((string) $riderFile->file_name, PATHINFO_EXTENSION)));
            $iconClass = match (true) {
              in_array($ext, ['pdf'], true) => 'ti-pdf text-danger',
              in_array($ext, ['doc', 'docx'], true) => 'ti-file-type-doc text-primary',
              in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) => 'ti-photo text-success',
              default => 'ti-file-text text-secondary',
            };
          @endphp
          <tr class="file-row is-complete" data-name="{{ strtolower($displayName . ' ' . ($riderFile->name ?? '')) }}">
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
                    data-file-name="{{ $riderFile->file_name ?: ($displayName . '.pdf') }}"
                    data-file-meta="{{ $displayName }}"
                    data-file-context="{{ $displayName }}">
                    {{ $displayName }}
                  </a>
                  <div class="text-muted small">
                    Additional document
                    @if(!empty($riderFile->updated_at))
                      · {{ \App\Helpers\General::DateFormat($riderFile->updated_at) }}
                    @endif
                  </div>
                </div>
              </div>
            </td>
            <td class="text-center">
              <span class="badge bg-label-secondary">Other</span>
            </td>
            <td class="text-center">
              <span class="badge bg-label-success">Uploaded</span>
            </td>
            <td class="text-center">
              @include('riders._document_expiry_badge', ['badge' => $docBadge])
            </td>
            <td class="text-end">
              <div class="rider-docs-actions d-inline-flex align-items-center justify-content-end gap-1">
                @if(auth()->user()?->can('riders_documents_edit') || auth()->user()?->can('riders_documents_create') || auth()->user()?->can('documents_edit'))
                <a class="rider-btn rider-docs-ico-btn is-edit show-modal"
                  href="javascript:void(0);"
                  data-action="{{ route('files.edit', $riderFile->id) }}"
                  data-size="sm"
                  data-title="Edit Document"
                  title="Edit"
                  aria-label="Edit">
                  <i class="ti ti-edit"></i>
                </a>
                @endif
                @can('riders_documents_delete')
                <a href="javascript:void(0);"
                  data-url="{{ route('files.destroy', $riderFile->id) }}"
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
      <p class="text-muted mb-0">You are not authorized to view rider documents.</p>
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

    $(document).on('click', '.delete-doc-type', function(e) {
      e.preventDefault();
      const ids = String($(this).data('ids') || '').split(',').filter(Boolean);
      if (!ids.length) return;

      Swal.fire({
        title: 'Delete document?',
        text: ids.length > 1
          ? 'This will remove all sides of this document.'
          : 'This cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, delete'
      }).then((result) => {
        if (!result.isConfirmed) return;

        const token = '{{ csrf_token() }}';
        const destroyTpl = @json(route('files.destroy', ['file' => '__ID__']));
        const deletes = ids.map(function(id) {
          return $.ajax({
            url: destroyTpl.replace('__ID__', id),
            type: 'DELETE',
            data: { _token: token }
          });
        });

        $.when.apply($, deletes).done(function() {
          Swal.fire('Deleted!', 'Document has been deleted.', 'success').then(() => location.reload());
        }).fail(function() {
          Swal.fire('Error!', 'Failed to delete document.', 'error');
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
      if (title === 'upload' || title.indexOf('upload') === 0 || title.indexOf('update') === 0 || title.indexOf('edit') === 0) {
        $('#modalTop').addClass('rider-doc-modal');
      }
    });
    $('#modalTop').on('shown.bs.modal', function() {
      if ($(this).find('.rider-doc-create-form, .rider-doc-upload-form').length) {
        $(this).addClass('rider-doc-modal');
      }
    });
    $('#modalTop').on('hidden.bs.modal', function() {
      $(this).removeClass('rider-doc-modal');
    });
    $(document).on('click', '#modalTop.rider-doc-modal .btn-close', function(e) {
      e.preventDefault();
      e.stopPropagation();
      const modalEl = document.getElementById('modalTop');
      if (!modalEl) return;
      if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      } else if (window.jQuery && $('#modalTop').modal) {
        $('#modalTop').modal('hide');
      }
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

  });
</script>

<style>
  .rider-docs-card {
    border: 1px solid #E0ECFF !important;
    border-radius: 0.85rem;
    overflow: hidden;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
  }

  .rider-docs-header {
    background: #fff;
    padding: 0.85rem 1rem;
  }

  .rider-docs-icon {
    width: 1.85rem;
    height: 1.85rem;
    border-radius: 0.45rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(30, 75, 142, 0.08);
    color: #1e4b8e;
    flex-shrink: 0;
  }

  .rider-docs-icon i {
    font-size: 0.95rem;
  }

  .rider-docs-title {
    font-size: 1rem;
    line-height: 1.2;
  }

  .rider-docs-subtitle {
    font-size: 0.72rem;
    line-height: 1.25;
  }

  .rider-docs-stat {
    display: inline-flex;
    align-items: center;
    gap: 0.3rem;
    padding: 0.15rem 0.45rem;
    border-radius: 999px;
    background: #f8fafc;
    border: 1px solid #eef2f7;
    color: #475569;
    font-size: 0.7rem;
  }

  .rider-docs-stat-dot {
    width: 0.4rem;
    height: 0.4rem;
    border-radius: 50%;
    background: #94a3b8;
  }

  .rider-docs-stat-dot.is-uploaded { background: #22c55e; }
  .rider-docs-stat-dot.is-pending { background: #64748b; }
  .rider-docs-stat-dot.is-expiring { background: #f97316; }
  .rider-docs-stat-dot.is-expired { background: #ef4444; }

  .rider-docs-toolbar {
    flex-shrink: 0;
  }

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

  .rider-docs-table tbody tr.file-row:hover {
    background: #f8fafc;
  }

  .rider-docs-table tbody tr.is-missing {
    background: #fcfcfd;
  }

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

  .rider-docs-file-icon.is-missing {
    background: #f1f5f9;
    color: #94a3b8;
  }

  .rider-docs-file-icon i {
    font-size: 1.05rem;
  }

  .rider-docs-name {
    color: #0f172a;
    text-decoration: none;
    display: block;
    line-height: 1.25;
  }

  .rider-docs-missing-badge {
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #e2e8f0;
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
  .rider-prof .rider-docs-actions .rider-docs-ico-btn.is-upload > i::before {
    color: #2563EB !important;
  }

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

  .rider-docs-actions .rider-docs-ico-btn > i {
    font-size: 18px !important;
  }

  .rider-docs-empty {
    background: #fff;
  }

  @media (max-width: 576px) {
    .rider-docs-search {
      width: 100%;
      min-width: 100%;
      max-width: 100%;
    }

    .rider-docs-toolbar {
      width: 100%;
    }
  }
</style>

{{-- Document viewer is included once from layouts.commonMaster --}}
@endsection
