<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Roster extends Model
{
    protected $table = 'roster';

    protected $fillable = [
        'rider_id',
        'project_id',
        'date',
        'value',
    ];

    protected $casts = [
        'date' => 'date',
        'rider_id' => 'integer',
        'project_id' => 'integer',
    ];

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Riders::class, 'rider_id');
    }
}
