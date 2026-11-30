<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use App\Jobs\LogActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class ActivityLogger
{
    protected static bool $loggedThisRequest = false;

    /**
     * Nested suppress depth so bulk imports can nest withoutLogging safely.
     */
    protected static int $suppressDepth = 0;

    /**
     * Reset the per-request logging flag (called at the start of each HTTP request).
     */
    public static function resetRequestFlag(): void
    {
        static::$loggedThisRequest = false;
    }

    /**
     * Whether any activity was already logged during this request.
     */
    public static function wasLoggedThisRequest(): bool
    {
        return static::$loggedThisRequest;
    }

    /**
     * Whether activity logging is currently suppressed (e.g. inside a bulk import).
     */
    public static function isSuppressed(): bool
    {
        return static::$suppressDepth > 0;
    }

    /**
     * Run a callback with activity logging disabled (model + ActivityLogger::log*).
     *
     * @template T
     * @param  callable(): T  $callback
     * @return T
     */
    public static function withoutLogging(callable $callback): mixed
    {
        static::$suppressDepth++;

        try {
            return $callback();
        } finally {
            static::$suppressDepth = max(0, static::$suppressDepth - 1);
        }
    }

    /**
     * Resolve a valid users.id for activity_logs.user_id (nullable FK).
     * Admin guard sessions and stale web sessions may reference ids that
     * do not exist in users — those must be stored as null.
     */
    protected static function resolveUserId(): ?int
    {
        $userId = Auth::guard('web')->id() ?? Auth::id();

        if ($userId === null) {
            return null;
        }

        return User::query()->whereKey($userId)->exists() ? (int) $userId : null;
    }

    /**
     * Build a diff-only changes payload for updates (changed keys only).
     *
     * @param  array<string, mixed>  $oldData
     * @return array{old: array<string, mixed>, new: array<string, mixed>}|null  Null when nothing meaningful changed
     */
    public static function diffChanges($model, array $oldData): ?array
    {
        $ignore = ['updated_at', 'created_at'];
        $old = [];
        $new = [];

        $eloquentChanges = method_exists($model, 'getChanges') ? $model->getChanges() : [];

        if ($eloquentChanges !== []) {
            foreach ($eloquentChanges as $key => $newVal) {
                if (in_array($key, $ignore, true)) {
                    continue;
                }
                $old[$key] = $oldData[$key] ?? null;
                $new[$key] = $newVal;
            }
        } else {
            $newData = method_exists($model, 'attributesToArray')
                ? $model->attributesToArray()
                : (method_exists($model, 'toArray') ? $model->toArray() : []);

            foreach ($newData as $key => $value) {
                if (in_array($key, $ignore, true)) {
                    continue;
                }
                if (!array_key_exists($key, $oldData)) {
                    $old[$key] = null;
                    $new[$key] = $value;
                    continue;
                }
                if ($oldData[$key] != $value) {
                    $old[$key] = $oldData[$key];
                    $new[$key] = $value;
                }
            }
        }

        if ($old === [] && $new === []) {
            return null;
        }

        return ['old' => $old, 'new' => $new];
    }

    /**
     * Log an activity to the activity_logs table.
     *
     * @param string $action The action performed (e.g., 'created', 'updated', 'deleted')
     * @param string $moduleName The module name (e.g., 'invoices', 'users', 'payments')
     * @param mixed $model The model instance that was affected (optional)
     * @param array|null $changes Array containing 'old' and 'new' values (optional)
     * @return ActivityLog|null
     */
    public static function log(string $action, string $moduleName, $model = null, $changes = null): ?ActivityLog
    {
        if (self::isSuppressed()) {
            return null;
        }

        static::$loggedThisRequest = true;

        return ActivityLog::create([
            'user_id' => self::resolveUserId(),
            'action' => $action,
            'module_name' => $moduleName,
            'model_type' => $model ? get_class($model) : null,
            'model_id' => $model?->id,
            'changes' => $changes,
            'ip_address' => Request::ip(),
        ]);
    }

    /**
     * Log a created action.
     *
     * @param string $moduleName
     * @param mixed $model
     * @return ActivityLog|null
     */
    public static function created(string $moduleName, $model): ?ActivityLog
    {
        return self::log('created', $moduleName, $model, ['new' => $model->toArray()]);
    }

    /**
     * Log an updated action (changed fields only).
     *
     * @param string $moduleName
     * @param mixed $model
     * @param array $oldData
     * @return ActivityLog|null
     */
    public static function updated(string $moduleName, $model, array $oldData): ?ActivityLog
    {
        $diff = self::diffChanges($model, $oldData);

        if ($diff === null) {
            return null;
        }

        return self::log('updated', $moduleName, $model, $diff);
    }

    /**
     * Log a deleted action.
     *
     * @param string $moduleName
     * @param mixed $model
     * @return ActivityLog|null
     */
    public static function deleted(string $moduleName, $model): ?ActivityLog
    {
        return self::log('deleted', $moduleName, $model, ['old' => $model->toArray()]);
    }

    /**
     * Log a login action.
     *
     * @param mixed $user
     * @return ActivityLog|null
     */
    public static function login($user): ?ActivityLog
    {
        return self::log('logged_in', 'authentication', $user);
    }

    /**
     * Log a logout action.
     *
     * @param mixed $user
     * @return ActivityLog|null
     */
    public static function logout($user): ?ActivityLog
    {
        return self::log('logged_out', 'authentication', $user);
    }

    /**
     * Log a custom action.
     *
     * @param string $action
     * @param string $moduleName
     * @param mixed $model
     * @param array|null $changes
     * @return ActivityLog|null
     */
    public static function custom(string $action, string $moduleName, $model = null, $changes = null): ?ActivityLog
    {
        return self::log($action, $moduleName, $model, $changes);
    }

    /**
     * Log an activity asynchronously using a queued job.
     *
     * @param string $action
     * @param string $moduleName
     * @param mixed $model
     * @param array|null $changes
     * @return void
     */
    public static function logAsync(string $action, string $moduleName, $model = null, $changes = null): void
    {
        if (self::isSuppressed()) {
            return;
        }

        static::$loggedThisRequest = true;

        LogActivity::dispatch(
            self::resolveUserId(),
            $action,
            $moduleName,
            $model ? get_class($model) : null,
            $model?->id,
            $changes,
            Request::ip()
        );
    }

    /**
     * Log a created action asynchronously.
     *
     * @param string $moduleName
     * @param mixed $model
     * @return void
     */
    public static function createdAsync(string $moduleName, $model): void
    {
        self::logAsync('created', $moduleName, $model, ['new' => $model->toArray()]);
    }

    /**
     * Log an updated action asynchronously (changed fields only).
     *
     * @param string $moduleName
     * @param mixed $model
     * @param array $oldData
     * @return void
     */
    public static function updatedAsync(string $moduleName, $model, array $oldData): void
    {
        $diff = self::diffChanges($model, $oldData);

        if ($diff === null) {
            return;
        }

        self::logAsync('updated', $moduleName, $model, $diff);
    }

    /**
     * Log a deleted action asynchronously.
     *
     * @param string $moduleName
     * @param mixed $model
     * @return void
     */
    public static function deletedAsync(string $moduleName, $model): void
    {
        self::logAsync('deleted', $moduleName, $model, ['old' => $model->toArray()]);
    }
}
