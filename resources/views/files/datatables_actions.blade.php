@php
  $storagePath = \App\Http\Controllers\FilesController::storageRelativePath((object) [
    'type' => $type ?? null,
    'type_id' => $type_id ?? null,
    'file_name' => $file_name ?? null,
  ]);
  $fileUrl = storage_url($storagePath);
  $fileViewPermissions = [
    'documents_view',
    'bikes_documents_view',
    'riders_documents_view',
    'employees_document_view',
    'customers_documents_view',
    'suppliers_documents_view',
    'leasing_companies_documents_view',
    'bike_on_rent_documents_view',
    'garages_documents_view',
    'cash_&_banks_banks_view',
  ];
  $fileDeletePermissions = [
    'documents_delete',
    'bikes_documents_delete',
    'riders_documents_delete',
    'employees_document_delete',
    'customers_documents_delete',
    'suppliers_documents_delete',
    'leasing_companies_documents_delete',
    'bike_on_rent_documents_delete',
    'garages_documents_delete',
    'cash_&_banks_banks_delete',
  ];
@endphp
<div class="docs-actions btn-group">
  @canany($fileViewPermissions)
    @if($fileUrl)
      <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer" class="rl-btn icon" title="View file" aria-label="View file">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" />
          <circle cx="12" cy="12" r="3" />
        </svg>
      </a>
    @endif
  @endcanany
  @canany($fileDeletePermissions)
    {!! Form::open(['route' => ['files.destroy', $id], 'method' => 'delete', 'id' => 'formajax', 'style' => 'display:inline']) !!}
      {!! Form::button(
        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/></svg>',
        [
          'type' => 'submit',
          'class' => 'rl-btn icon',
          'title' => 'Delete file',
          'aria-label' => 'Delete file',
          'onclick' => 'return confirm("Are you sure you want to delete this?")',
        ]
      ) !!}
    {!! Form::close() !!}
  @endcanany
</div>
