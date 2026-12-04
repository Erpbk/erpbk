<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class RosterImportBatch extends BaseModel
{
    public $table = 'roster_import_batches';

    public $fillable = [
        'company_id',
        'project_ids',
        'file_name',
        'file_path',
        'rows_in_file',
        'riders_in_file',
        'shifts_imported',
        'rider_days_under_min',
        'skipped_not_found',
        'skipped_other_project',
        'status',
        'started_at',
        'finished_at',
        'created_by',
    ];

    protected $casts = [
        'project_ids' => 'array',
        'rows_in_file' => 'integer',
        'riders_in_file' => 'integer',
        'shifts_imported' => 'integer',
        'rider_days_under_min' => 'integer',
        'skipped_not_found' => 'integer',
        'skipped_other_project' => 'integer',
        'started_at' => 'datetime',
        'finished_at' => 'datetime',
        'created_by' => 'integer',
    ];

    public function errors(): HasMany
    {
        return $this->hasMany(RosterImportError::class, 'batch_id');
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(RosterShift::class, 'import_batch_id');
    }
}
