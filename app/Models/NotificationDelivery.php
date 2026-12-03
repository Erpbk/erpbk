<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationDelivery extends BaseModel
{
    protected $fillable = [
        'company_id',
        'user_notification_id',
        'channel',
        'to_email',
        'to_phone',
        'status',
        'provider_response',
        'attempts',
        'last_attempt_at',
        'sent_at',
    ];

    protected $casts = [
        'provider_response' => 'array',
        'last_attempt_at' => 'datetime',
        'sent_at' => 'datetime',
    ];

    public const STATUS_PENDING = 'pending';
    public const STATUS_SENT = 'sent';
    public const STATUS_FAILED = 'failed';
    public const STATUS_SKIPPED = 'skipped';

    /** Max FAILED outbound rows (same fingerprint) before giving up for that day/key. */
    public const OUTBOUND_MAX_FAILED_ATTEMPTS = 5;

    public function notification(): BelongsTo
    {
        return $this->belongsTo(UserNotification::class, 'user_notification_id');
    }

    /**
     * Decide whether a rider-direct / unbound outbound send may proceed for this fingerprint.
     *
     * @return null when send is allowed, otherwise a skip reason for logs
     */
    public static function outboundSkipReason(
        int $companyId,
        string $channel,
        string $dedupeKey,
        ?string $toPhone = null,
        ?string $toEmail = null,
        int $maxFailedAttempts = self::OUTBOUND_MAX_FAILED_ATTEMPTS
    ): ?string {
        $query = static::query()
            ->where('company_id', $companyId)
            ->whereNull('user_notification_id')
            ->where('channel', $channel)
            ->where('provider_response->dedupe_key', $dedupeKey);

        if ($toPhone !== null) {
            $query->where('to_phone', $toPhone);
        }
        if ($toEmail !== null) {
            $query->where('to_email', $toEmail);
        }

        $statuses = $query->pluck('status')->map(fn ($s) => (string) $s)->all();
        if ($statuses === []) {
            return null;
        }

        if (in_array(self::STATUS_SENT, $statuses, true)) {
            return 'duplicate';
        }
        if (in_array(self::STATUS_PENDING, $statuses, true)) {
            return 'pending';
        }
        if (in_array(self::STATUS_SKIPPED, $statuses, true)) {
            return 'skipped';
        }

        $failed = 0;
        foreach ($statuses as $status) {
            if ($status === self::STATUS_FAILED) {
                $failed++;
            }
        }
        if ($failed >= max(1, $maxFailedAttempts)) {
            return 'max_attempts';
        }

        return null;
    }
}
