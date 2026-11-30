<?php

namespace App\Traits;

use App\Models\liveactivities;
use App\Models\RiderActivities;
use App\Models\UserTableSettings;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Model;

trait LogsActivity
{
    /**
     * High-churn / low-audit-value models — never write activity_logs rows.
     *
     * @var list<class-string>
     */
    protected static array $activityLogSkipModels = [
        liveactivities::class,
        RiderActivities::class,
        UserTableSettings::class,
    ];

    /**
     * Boot the trait and set up model event listeners.
     */
    protected static function bootLogsActivity()
    {
        // Log when a model is created
        static::created(function (Model $model) {
            if (static::shouldLogActivity()) {
                ActivityLogger::created(static::getModuleName(), $model);
            }
        });

        // Log when a model is updated
        static::updated(function (Model $model) {
            if (!static::shouldLogActivity()) {
                return;
            }

            if (!$model->wasChanged()) {
                return;
            }

            // Ignore timestamp-only touches
            $changes = $model->getChanges();
            unset($changes['updated_at'], $changes['created_at']);
            if ($changes === []) {
                return;
            }

            ActivityLogger::updated(static::getModuleName(), $model, $model->getOriginal());
        });

        // Keep the original deleting event for soft/regular deletes
        static::deleting(function (Model $model) {
            if (static::shouldLogActivity()) {
                ActivityLogger::deleted(static::getModuleName(), $model);
            }
        });
    }

    /**
     * Whether the current request has an authenticated actor worth logging.
     */
    protected static function shouldLogActivity(): bool
    {
        if (ActivityLogger::isSuppressed()) {
            return false;
        }

        if (in_array(static::class, static::$activityLogSkipModels, true)) {
            return false;
        }

        return auth()->guard('web')->check() || auth()->guard('admin')->check();
    }

    /**
     * Get the module name for this model.
     * Override this method in your model if you want a custom module name.
     */
    protected static function getModuleName(): string
    {
        return class_basename(static::class);
    }

    /**
     * Log a custom activity for this model.
     */
    public function logActivity(string $action, ?array $changes = null): void
    {
        if (static::shouldLogActivity()) {
            ActivityLogger::custom($action, static::getModuleName(), $this, $changes);
        }
    }

    /**
     * Get all activity logs for this model.
     */
    public function activityLogs()
    {
        return $this->hasMany(\App\Models\ActivityLog::class, 'model_id')
            ->where('model_type', static::class);
    }
}
