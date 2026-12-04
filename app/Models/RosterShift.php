<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RosterShift extends BaseModel
{
    public $table = 'roster_shifts';

    public $fillable = [
        'company_id',
        'project_id',
        'rider_id',
        'roster_date',
        'shift_no',
        'start_time',
        'end_time',
        'end_next_day',
        'hours',
        'zone',
        'status',
        'source',
        'import_batch_id',
        'created_by',
    ];

    protected $casts = [
        'roster_date' => 'date',
        'project_id' => 'integer',
        'rider_id' => 'integer',
        'shift_no' => 'integer',
        'end_next_day' => 'boolean',
        'hours' => 'float',
        'import_batch_id' => 'integer',
        'created_by' => 'integer',
    ];

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Riders::class, 'rider_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Customers::class, 'project_id');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(RosterImportBatch::class, 'import_batch_id');
    }
}
