<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RosterImportError extends Model
{
    public $table = 'roster_import_errors';

    public $fillable = [
        'batch_id',
        'row_number',
        'rider_id_raw',
        'date_raw',
        'error_type',
        'message',
    ];

    protected $casts = [
        'batch_id' => 'integer',
        'row_number' => 'integer',
    ];

    public function batch(): BelongsTo
    {
        return $this->belongsTo(RosterImportBatch::class, 'batch_id');
    }
}
