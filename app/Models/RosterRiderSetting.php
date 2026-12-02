<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RosterRiderSetting extends Model
{
    protected $table = 'roster_rider_settings';

    protected $fillable = [
        'rider_id',
        'project_id',
        'week_off_day',
        'break_time',
    ];

    protected $casts = [
        'rider_id' => 'integer',
        'project_id' => 'integer',
    ];

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Riders::class, 'rider_id');
    }
}
