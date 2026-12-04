<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiderShiftChange extends BaseModel
{
    public const STATUS_LATE = 'late';
    public const STATUS_OFF = 'off';
    public const STATUS_ABSENT = 'absent';
    public const STATUS_ACCIDENT = 'accident';
    public const STATUS_SUSPENDED = 'suspended';
    public const STATUS_CHANGED = 'changed';

    public const BLOCK_STATUSES = [
        self::STATUS_OFF,
        self::STATUS_ABSENT,
        self::STATUS_ACCIDENT,
        self::STATUS_SUSPENDED,
    ];

    public $table = 'rider_shift_changes';

    public $fillable = [
        'company_id',
        'rider_id',
        'date',
        'roster_time',
        'new_time',
        'status',
        'note',
        'created_by',
    ];

    protected $casts = [
        'rider_id' => 'integer',
        'date' => 'date',
        'created_by' => 'integer',
    ];

    public function rider(): BelongsTo
    {
        return $this->belongsTo(Riders::class, 'rider_id');
    }

    public function isBlockStatus(): bool
    {
        return in_array((string) $this->status, self::BLOCK_STATUSES, true);
    }
}
