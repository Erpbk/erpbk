<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RosterFavourite extends Model
{
    protected $table = 'roster_favourites';

    protected $fillable = [
        'user_id',
        'rider_id',
        'project_id',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'rider_id' => 'integer',
        'project_id' => 'integer',
    ];

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Riders::class, 'rider_id');
    }
}
