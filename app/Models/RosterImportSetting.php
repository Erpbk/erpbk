<?php

namespace App\Models;

class RosterImportSetting extends BaseModel
{
    public $table = 'roster_import_settings';

    public $fillable = [
        'company_id',
        'project_id',
        'enabled',
        'format',
        'header_rows_skip',
        'date_format',
        'match_key',
        'column_map',
        'slot_rules',
        'accepted_statuses',
        'merge_adjacent',
        'merge_same_zone_only',
        'max_shifts_per_day',
        'min_hours_per_day',
        'overnight_mode',
        'existing_mode',
        'missing_riders_mode',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'header_rows_skip' => 'integer',
        'column_map' => 'array',
        'slot_rules' => 'array',
        'accepted_statuses' => 'array',
        'merge_adjacent' => 'boolean',
        'merge_same_zone_only' => 'boolean',
        'max_shifts_per_day' => 'integer',
        'min_hours_per_day' => 'float',
        'created_by' => 'integer',
        'updated_by' => 'integer',
    ];

    public function project()
    {
        return $this->belongsTo(Customers::class, 'project_id', 'id');
    }
}
