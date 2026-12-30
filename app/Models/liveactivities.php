<?php

namespace App\Models;

use App\Models\Customers;
use App\Traits\LogsActivity;

class liveactivities extends BaseModel
{
    use LogsActivity;

    public const MANUAL_COLUMNS = [
        'shifts',
        'shift_attendance',
        'live_status',
        'online_minutes',
        'online_saved_at',
        'went_offline_at',
        // login_at is shared with sheet import — reset must not wipe it.
        'orders_manual',
        'status_manual',
        'area',
        'alerts',
        'note',
        'manual_updated_by',
        'manual_updated_at',
    ];

    public $table = 'liveactivities';

    public $fillable = [
        'rider_id',
        'customer_id',
        'd_rider_id',
        'payout_type',
        'delivered_orders',
        'ontime_orders',
        'ontime_orders_percentage',
        'avg_time',
        'rejected_orders',
        'rejected_orders_percentage',
        'login_hr',
        'logout_at',
        'sessions_json',
        'date',
        'delivery_rating',
        'shifts',
        'shift_attendance',
        'live_status',
        'online_minutes',
        'online_saved_at',
        'went_offline_at',
        'login_at',
        'orders_manual',
        'status_manual',
        'area',
        'alerts',
        'note',
        'manual_updated_by',
        'manual_updated_at',
    ];

    protected $casts = [
        'payout_type' => 'string',
        'ontime_orders_percentage' => 'decimal:2',
        'avg_time' => 'decimal:2',
        'rejected_orders_percentage' => 'decimal:2',
        'login_hr' => 'decimal:2',
        'sessions_json' => 'array',
        'shifts' => 'array',
        'shift_attendance' => 'array',
        'alerts' => 'array',
        'online_minutes' => 'integer',
        'orders_manual' => 'integer',
        'online_saved_at' => 'datetime',
        'login_at' => 'datetime',
        'manual_updated_at' => 'datetime',
        'manual_updated_by' => 'integer',
    ];

    public static array $rules = [
        'rider_id' => 'nullable',
        'customer_id' => 'nullable|integer',
        'd_rider_id' => 'nullable',
        'payout_type' => 'nullable|string|max:20',
        'delivered_orders' => 'nullable',
        'ontime_orders' => 'nullable',
        'ontime_orders_percentage' => 'nullable|numeric',
        'avg_time' => 'nullable|numeric',
        'rejected_orders' => 'nullable',
        'rejected_orders_percentage' => 'nullable|numeric',
        'login_hr' => 'nullable|numeric',
        'logout_at' => 'nullable',
        'login_at' => 'nullable',
        'sessions_json' => 'nullable',
        'date' => 'nullable',
        'created_at' => 'nullable',
        'updated_at' => 'nullable',
    ];

    public function rider()
    {
        return $this->hasOne(Riders::class, 'id', 'rider_id');
    }

    public function project()
    {
        return $this->belongsTo(Customers::class, 'customer_id');
    }

    public function hasManualUpdate(): bool
    {
        return $this->manual_updated_at !== null
            || $this->live_status !== null
            || $this->online_minutes !== null
            || $this->orders_manual !== null
            || $this->status_manual !== null
            || $this->shifts !== null
            || $this->shift_attendance !== null
            || ($this->area !== null && $this->area !== '')
            || (! empty($this->alerts))
            || ($this->note !== null && $this->note !== '');
    }
}
