@extends('bike_rent_companies.view')

@section('page_content')
@canany(['bike_on_rent_documents_view', 'garages_documents_view'])
@php
    $type = Route::is('bikeRentCompanies.files') ? 'rentCompany' : 'garage';
    $counter = 1;
    $uploadedCount = $files->count();
    $expiringCount = 0;
    $expiredCount = 0;
    foreach ($files as $file) {
        if (empty($file->expiry_date)) {
            continue;
        }
        $badge = \App\Support\EntityExpiry::badgeForDate($file->expiry_date, $file->name ?? 'Document');
        $status = $badge['status'] ?? 'none';
        if ($status === 'expired') {
            $expiredCount++;
        } elseif (in_array($status, ['expiring', 'critical', 'warning'], true)) {
            $expiringCount++;
        }
    }
@endphp
<div class="card rider-docs-card rider-mcard mb-4" id="customer-docs-card">
    <div class="rider-mhdr">
        <div class="rider-hic" aria-hidden="true"><i class="ti ti-folder"></i></div>
        <div class="rider-htt">
            <b>Documents</b>
            <span>Uploaded files for this customer</span>
        </div>
        <div class="rider-stats">
            <span class="rider-stat" style="--c:#16A34A"><b>{{ $uploadedCount }}</b><em>Uploaded</em></span>
            <span class="rider-stat" style="--c:#D97706"><b>{{ $expiringCount }}</b><em>Expiring</em></span>
            <span class="rider-stat" style="--c:#DC2626"><b>{{ $expiredCount }}</b><em>Expired</em></span>
        </div>
    </div>
    <div class="rider-mbar">
        <div class="rider-docs-search">
            <input type="text" class="rider-field" id="file-search" placeholder="Quick Search..." autocomplete="off">
        </div>
        <div class="rider-acts rider-docs-toolbar">
            <button type="button" class="rider-btn" data-rider-print data-print-root="#customer-docs-card" data-print-title="Customer Documents">
                <i class="ti ti-printer"></i>Print
            </button>
            <button type="button" class="rider-btn" data-rider-pdf data-print-root="#customer-docs-card" data-print-title="Customer Documents">
                <i class="fas fa-file-pdf"></i>PDF
            </button>
            @canany(['bike_on_rent_documents_create', 'garages_documents_create'])
            <a class="rider-btn show-modal rider-docs-upload-btn"
                href="javascript:void(0);"
                data-action="{{ route('files.create', ['type_id' => $customer->id, 'type' => $type]) }}"
                data-size="sm"
                data-title="Upload">
                <i class="ti ti-upload"></i>Upload
            </a>
            @endcanany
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
                        <th style="width: 140px;" class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody id="files-table-body">
                    @foreach($files as $riderFile)
                    @php
                        $fileUrl = storage_url($riderFile->type . '/' . $riderFile->type_id . '/' . $riderFile->file_name);
                        $extension = strtoupper(pathinfo((string) $riderFile->file_name, PATHINFO_EXTENSION) ?: 'File');
                        $badge = !empty($riderFile->expiry_date)
                            ? \App\Support\EntityExpiry::badgeForDate($riderFile->expiry_date, $riderFile->name ?? 'Document')
                            : null;
                        $status = $badge['status'] ?? 'none';
                        $statusLabel = $status === 'expired' ? 'Expired' : ($status === 'expiring' ? 'Expiring' : 'Uploaded');
                        $statusClass = $status === 'expired' ? 'bg-label-danger' : ($status === 'expiring' ? 'bg-label-warning' : 'bg-label-success');
                    @endphp
                    <tr class="file-row" data-name="{{ strtolower($riderFile->name . ' ' . $riderFile->file_name) }}">
                        <td class="row-counter text-center text-muted">{{ $counter++ }}</td>
                        <td class="text-start">
                            <div class="d-flex align-items-center gap-2">
                                <span class="rider-docs-file-icon"><i class="ti ti-file-check"></i></span>
                                <div class="min-w-0">
                                    <a href="{{ $fileUrl }}" class="rider-docs-name" target="_blank">{{ ucwords(str_replace('_', ' ', $riderFile->name)) }}</a>
                                    <div class="text-muted small">{{ $riderFile->file_name }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-center"><span class="badge bg-label-secondary">{{ $extension }}</span></td>
                        <td class="text-center"><span class="badge {{ $statusClass }}">{{ $statusLabel }}</span></td>
                        <td class="text-center">
                            @if($badge)
                                @include('riders._document_expiry_badge', ['badge' => $badge])
                            @else
                                <span class="text-muted">—</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="rider-docs-actions d-inline-flex align-items-center justify-content-end gap-1">
                                <a class="rider-btn rider-docs-ico-btn" href="{{ $fileUrl }}" target="_blank" title="View" aria-label="View">
                                    <i class="ti ti-eye"></i>
                                </a>
                                @canany(['bike_on_rent_documents_delete', 'garages_documents_delete'])
                                <a href="javascript:void(0);"
                                    data-url="{{ route('files.destroy', $riderFile->id) }}"
                                    class="rider-btn rider-docs-ico-btn delete-file"
                                    title="Delete"
                                    aria-label="Delete">
                                    <i class="ti ti-trash"></i>
                                </a>
                                @endcanany
                            </div>
                        </td>
                    </tr>
                    @endforeach
                    @if(!empty($missingFiles))
                    @foreach($missingFiles as $fileName)
                    <tr class="file-row is-missing" data-name="{{ strtolower($fileName) }}">
                        <td class="row-counter text-center text-muted">{{ $counter++ }}</td>
                        <td class="text-start">
                            <div class="d-flex align-items-center gap-2">
                                <span class="rider-docs-file-icon is-missing"><i class="ti ti-file-off"></i></span>
                                <div class="min-w-0">
                                    <div class="rider-docs-name">{{ $fileName }}</div>
                                    <div class="text-muted small">Required · not uploaded yet</div>
                                </div>
                            </div>
                        </td>
                        <td class="text-center"><span class="badge bg-label-secondary">Single</span></td>
                        <td class="text-center"><span class="badge bg-label-secondary">Missing</span></td>
                        <td class="text-center"><span class="text-muted">—</span></td>
                        <td class="text-end">
                            @canany(['bike_on_rent_documents_create', 'garages_documents_create'])
                            <a class="rider-btn rider-docs-ico-btn show-modal"
                                href="javascript:void(0);"
                                data-action="{{ route('files.create', ['type_id' => $customer->id, 'type' => $type, 'suggested_name' => $fileName]) }}"
                                data-size="md"
                                data-title="Upload {{ $fileName }}"
                                title="Upload">
                                <i class="ti ti-upload"></i>
                            </a>
                            @endcanany
                        </td>
                    </tr>
                    @endforeach
                    @endif
                    @if($files->isEmpty() && empty($missingFiles))
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">No documents found</td>
                    </tr>
                    @endif
                </tbody>
                <tfoot id="no-results" style="display: none;">
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">No documents found</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@push('page-scripts')
@include('partials.entity_files_table_script')
@endpush
@else
<div class="card">
    <div class="card-body">
        <h5>You are not authorized to access this page</h5>
    </div>
</div>
@endcanany
@endsection
