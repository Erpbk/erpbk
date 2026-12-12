<?php

namespace App\DataTables;

use App\Http\Controllers\FilesController;
use App\Models\CompanyDocumentType;
use App\Models\Files;
use App\Support\DocumentExpiryDashboard;
use Yajra\DataTables\Services\DataTable;
use Yajra\DataTables\EloquentDataTable;

class FilesDataTable extends DataTable
{
  /**
   * Build DataTable class.
   *
   * @param mixed $query Results from query() method.
   * @return \Yajra\DataTables\DataTableAbstract
   */
  public function dataTable($query)
  {
    $dataTable = new EloquentDataTable($query);
    $isGeneralDocuments = $this->isGeneralDocuments();
    $companyDocNames = $isGeneralDocuments ? $this->companyDocumentNamesById() : [];

    $dataTable->editColumn('name', function (Files $file) use ($companyDocNames) {
      $label = e($this->displayNameForFile($file, $companyDocNames));
      $type = trim((string) ($file->type ?? ''));
      $typeId = (int) ($file->type_id ?? 0);

      if ($type !== '' && $type !== 'company' && $typeId > 0 && method_exists(DocumentExpiryDashboard::class, 'resourceUrlForFile')) {
        $url = DocumentExpiryDashboard::resourceUrlForFile($type, $typeId);
        if ($url) {
          return '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer">' . $label . '</a>';
        }
      }

      $storagePath = FilesController::storageRelativePath($file);
      $fileUrl = storage_url($storagePath);
      if ($fileUrl) {
        return '<a href="' . e($fileUrl) . '" target="_blank" rel="noopener noreferrer">' . $label . '</a>';
      }

      return $label;
    });

    if ($isGeneralDocuments) {
      $dataTable
        ->addColumn('module', function (Files $file) {
          $type = trim((string) ($file->type ?? ''));
          if ($type === '' || $type === 'documents') {
            return __('Documents');
          }
          $config = DocumentExpiryDashboard::typeConfig()[$type] ?? null;

          return e((string) ($config['label'] ?? ucwords(str_replace('_', ' ', $type))));
        })
        ->editColumn('expiry_date', function (Files $file) {
          return $file->expiry_date
            ? $file->expiry_date->format('d M Y')
            : '—';
        });
    }

    return $dataTable
      ->addColumn('action', 'files.datatables_actions')
      ->rawColumns(['name', 'action']);
  }

  /**
   * Get query source of dataTable.
   *
   * @param \App\Models\Files $model
   * @return \Illuminate\Database\Eloquent\Builder
   */
  public function query(Files $model)
  {
    $query = $model->newQuery();

    // Documents module: general uploads + Company Documents from settings.
    if ($this->isGeneralDocuments()) {
      return $query->where(function ($q) {
        $q->where(function ($inner) {
          $inner->whereNull('type')->orWhere('type', '')->orWhere('type', 'documents');
        })->where(function ($inner) {
          $inner->whereNull('type_id')->orWhere('type_id', 0);
        })->orWhere('type', 'company');
      });
    }

    $type = $this->resolvedType();
    $typeId = $this->resolvedTypeId();

    $query->where('type', $type);
    if ($typeId > 0) {
      $query->where('type_id', $typeId);
    }

    return $query;
  }

  /**
   * Optional method if you want to use html builder.
   *
   * @return \Yajra\DataTables\Html\Builder
   */
  public function html()
  {
    $ajaxUrl = url()->current();
    if ($this->isGeneralDocuments()) {
      $ajaxUrl .= (str_contains($ajaxUrl, '?') ? '&' : '?') . 'documents=1';
    }

    $isGeneralDocuments = $this->isGeneralDocuments();

    $parameters = [
      // General Documents list uses module-list chrome (search + pager in blade).
      'dom' => $isGeneralDocuments ? 't' : 'Bfrtip',
      'stateSave' => false,
      'order' => [[0, 'desc']],
      'pageLength' => $isGeneralDocuments ? 10 : 25,
      'lengthMenu' => $isGeneralDocuments
        ? [[10, 25, 50, 100, 1000], [10, 25, 50, 100, 'All']]
        : [[10, 25, 50, 100], [10, 25, 50, 100]],
      'buttons' => [],
      'language' => [
        'processing' => '<div class="loading-overlay"><div class="spinner-border text-primary" role="status"></div></div>',
        'emptyTable' => 'No data available in table',
        'zeroRecords' => 'No matching documents found',
      ],
    ];

    if ($isGeneralDocuments) {
      $parameters['initComplete'] = 'function(settings, json) {
              if (typeof window.onDocumentsTableReady === "function") {
                window.onDocumentsTableReady(this.api());
              }
            }';
    }

    return $this->builder()
      ->columns($this->getColumns())
      ->minifiedAjax($ajaxUrl)
      ->addAction(['width' => '120px', 'printable' => false])
      ->parameters($parameters);
  }

  /**
   * Get columns.
   *
   * @return array
   */
  protected function getColumns()
  {
    if ($this->isGeneralDocuments()) {
      return [
        'name' => ['title' => __('File Name')],
        'module' => ['title' => __('Module'), 'orderable' => false, 'searchable' => false],
        'expiry_date' => ['title' => __('Expiry Date')],
      ];
    }

    return [
      'name',
    ];
  }

  protected function isGeneralDocuments(): bool
  {
    if (request()->query('documents') === '1' || request()->query('documents') === 1) {
      return true;
    }

    return $this->resolvedType() === '';
  }

  protected function resolvedType(): string
  {
    return trim((string) (request()->query('type', '') ?: ''));
  }

  protected function resolvedTypeId(): int
  {
    return (int) request()->query('type_id', 0);
  }

  /**
   * Prefer Company Documents settings name when linked.
   *
   * @param  array<int, string>  $companyDocNames
   */
  protected function displayNameForFile(Files $file, array $companyDocNames): string
  {
    $docTypeId = (int) ($file->document_type_id ?? 0);
    if ($docTypeId < 1) {
      $docTypeId = (int) data_get($file->field_values, 'company_document_type_id', 0);
    }

    if ($docTypeId > 0 && isset($companyDocNames[$docTypeId])) {
      return $companyDocNames[$docTypeId];
    }

    $name = trim((string) ($file->name ?: ''));
    if ($name !== '' && $name !== '0' && strcasecmp($name, 'document') !== 0) {
      return $name;
    }

    return (string) ($file->file_name ?: __('Document'));
  }

  /**
   * @return array<int, string>
   */
  protected function companyDocumentNamesById(): array
  {
    try {
      return CompanyDocumentType::query()
        ->where('is_active', true)
        ->orderBy('sort_order')
        ->pluck('name', 'id')
        ->map(static fn ($name) => (string) $name)
        ->all();
    } catch (\Throwable) {
      return [];
    }
  }

  /**
   * Get filename for export.
   *
   * @return string
   */
  protected function filename(): string
  {
    return 'files_datatable_' . time();
  }
}
