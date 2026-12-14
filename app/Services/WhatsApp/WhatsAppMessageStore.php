<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppMessage;
use App\Support\PhoneNumber;
use Illuminate\Database\Eloquent\Model;

class WhatsAppMessageStore
{
    /**
     * Update an existing outbound row (queue retries / manual resend).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function updateOutbound(WhatsAppMessage $message, array $attributes): WhatsAppMessage
    {
        $now = $attributes['status_at'] ?? now();
        $waMessageId = trim((string) ($attributes['wa_message_id'] ?? ''));

        $fill = [
            'status' => $attributes['status'] ?? $message->status,
            'status_at' => $now,
        ];

        if ($waMessageId !== '') {
            $fill['wa_message_id'] = $waMessageId;
        }
        if (array_key_exists('payload', $attributes)) {
            $fill['payload'] = $attributes['payload'];
        }
        if (array_key_exists('notification_delivery_id', $attributes)) {
            $fill['notification_delivery_id'] = $attributes['notification_delivery_id'];
        }
        if (array_key_exists('body', $attributes)) {
            $fill['body'] = $attributes['body'];
        }
        if (array_key_exists('message_type', $attributes)) {
            $fill['message_type'] = $attributes['message_type'];
        }
        if (array_key_exists('template_name', $attributes)) {
            $fill['template_name'] = $attributes['template_name'];
        }
        if (array_key_exists('template_language', $attributes)) {
            $fill['template_language'] = $attributes['template_language'];
        }
        if (array_key_exists('components', $attributes)) {
            $fill['components'] = $attributes['components'];
        }
        if (array_key_exists('media_id', $attributes)) {
            $fill['media_id'] = $attributes['media_id'];
        }
        if (array_key_exists('media_mime', $attributes)) {
            $fill['media_mime'] = $attributes['media_mime'];
        }
        if (array_key_exists('media_filename', $attributes)) {
            $fill['media_filename'] = $attributes['media_filename'];
        }
        if (array_key_exists('media_path', $attributes)) {
            $fill['media_path'] = $attributes['media_path'];
        }
        if (array_key_exists('media_size', $attributes)) {
            $fill['media_size'] = $attributes['media_size'];
        }
        if (array_key_exists('media_cached_at', $attributes)) {
            $fill['media_cached_at'] = $attributes['media_cached_at'];
        }

        $message->forceFill($fill)->save();

        return $message;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function recordOutbound(array $attributes): WhatsAppMessage
    {
        if (! empty($attributes['id'])) {
            $existingById = WhatsAppMessage::withoutGlobalScope('company')
                ->whereKey((int) $attributes['id'])
                ->where('direction', WhatsAppMessage::DIRECTION_OUT)
                ->first();
            if ($existingById) {
                return $this->updateOutbound($existingById, $attributes);
            }
        }

        $peerPhone = PhoneNumber::toWhatsAppDigits((string) ($attributes['peer_phone'] ?? ''))
            ?? (string) ($attributes['peer_phone'] ?? '');
        $now = $attributes['occurred_at'] ?? now();
        $waMessageId = trim((string) ($attributes['wa_message_id'] ?? ''));

        if ($waMessageId !== '') {
            $existing = WhatsAppMessage::withoutGlobalScope('company')
                ->where('wa_message_id', $waMessageId)
                ->where('direction', WhatsAppMessage::DIRECTION_OUT)
                ->orderByDesc('id')
                ->first();
            if ($existing) {
                return $this->updateOutbound($existing, $attributes);
            }
        }

        $participant = $attributes['participant'] ?? null;
        $participantType = null;
        $participantId = null;
        if ($participant instanceof Model) {
            $participantType = $participant->getMorphClass();
            $participantId = (int) $participant->getKey();
        } elseif (! empty($attributes['participant_type']) && ! empty($attributes['participant_id'])) {
            $participantType = (string) $attributes['participant_type'];
            $participantId = (int) $attributes['participant_id'];
        }

        $inheritOwner = ! array_key_exists('inherit_owner', $attributes)
            || (bool) $attributes['inherit_owner'];
        $userId = 0;
        if (array_key_exists('user_id', $attributes)) {
            $userId = (int) ($attributes['user_id'] ?? 0);
        } elseif (isset($attributes['sent_by_user_id'])) {
            $userId = (int) $attributes['sent_by_user_id'];
        }
        // Automated notification sends pass inherit_owner=false so threads stay
        // company-shared (null user_id) instead of attaching to a prior chat owner.
        if ($userId <= 0 && $inheritOwner) {
            $userId = (int) ($this->latestOwnerUserIdForParticipant(
                isset($attributes['company_id']) ? (int) $attributes['company_id'] : null,
                $participantType,
                $participantId
            ) ?? 0);
        }

        $message = new WhatsAppMessage();
        $message->forceFill([
            'company_id' => $attributes['company_id'] ?? null,
            'whatsapp_connection_id' => $attributes['whatsapp_connection_id'] ?? null,
            'phone_number_id' => $attributes['phone_number_id'] ?? null,
            'direction' => WhatsAppMessage::DIRECTION_OUT,
            'peer_phone' => $peerPhone,
            'wa_message_id' => $waMessageId !== '' ? $waMessageId : null,
            'message_type' => $attributes['message_type'] ?? null,
            'body' => $attributes['body'] ?? null,
            'media_id' => $attributes['media_id'] ?? null,
            'media_mime' => $attributes['media_mime'] ?? null,
            'media_filename' => $attributes['media_filename'] ?? null,
            'media_path' => $attributes['media_path'] ?? null,
            'media_size' => $attributes['media_size'] ?? null,
            'media_sha256' => $attributes['media_sha256'] ?? null,
            'media_cached_at' => $attributes['media_cached_at'] ?? null,
            'template_name' => $attributes['template_name'] ?? null,
            'template_language' => $attributes['template_language'] ?? null,
            'components' => $attributes['components'] ?? null,
            'status' => $attributes['status'] ?? WhatsAppMessage::STATUS_PENDING,
            'status_at' => $attributes['status_at'] ?? $now,
            'notification_delivery_id' => $attributes['notification_delivery_id'] ?? null,
            'source' => $attributes['source'] ?? null,
            'is_system' => (bool) ($attributes['is_system'] ?? false),
            'trigger_key' => $attributes['trigger_key'] ?? null,
            'user_id' => $userId > 0 ? $userId : null,
            'participant_conflict' => $attributes['participant_conflict'] ?? null,
            'payload' => $attributes['payload'] ?? null,
            'occurred_at' => $now,
        ]);

        if ($participant instanceof Model) {
            $message->participant()->associate($participant);
        } elseif ($participantType && $participantId) {
            $message->participant_type = $participantType;
            $message->participant_id = $participantId;
        }
        // Do not inherit "latest on this phone" — same number can belong to
        // different participants over time (separate chat threads).

        $message->save();

        return $message;
    }

    /**
     * Latest non-null inbox owner for this participant thread (e.g. rider), if any.
     */
    public function latestOwnerUserIdForParticipant(
        ?int $companyId,
        ?string $participantType,
        ?int $participantId
    ): ?int {
        $participantType = $participantType ? trim($participantType) : '';
        $participantId = $participantId ? (int) $participantId : 0;
        if ($participantType === '' || $participantId <= 0) {
            return null;
        }

        $ownerId = WhatsAppMessage::withoutGlobalScope('company')
            ->when($companyId && $companyId > 0, fn ($q) => $q->where('company_id', $companyId))
            ->when(! $companyId || $companyId <= 0, fn ($q) => $q->whereNull('company_id'))
            ->where('participant_type', $participantType)
            ->where('participant_id', $participantId)
            ->whereNotNull('user_id')
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->value('user_id');

        return $ownerId ? (int) $ownerId : null;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function recordInbound(array $attributes): ?WhatsAppMessage
    {
        $waMessageId = trim((string) ($attributes['wa_message_id'] ?? ''));
        if ($waMessageId !== '') {
            $exists = WhatsAppMessage::withoutGlobalScope('company')
                ->where('wa_message_id', $waMessageId)
                ->exists();
            if ($exists) {
                return null;
            }
        }

        $occurredAt = $attributes['occurred_at'] ?? now();
        $peerPhone = PhoneNumber::toWhatsAppDigits((string) ($attributes['peer_phone'] ?? ''))
            ?? (string) ($attributes['peer_phone'] ?? '');

        $message = new WhatsAppMessage();
        $message->forceFill([
            'company_id' => $attributes['company_id'] ?? null,
            'whatsapp_connection_id' => $attributes['whatsapp_connection_id'] ?? null,
            'phone_number_id' => $attributes['phone_number_id'] ?? null,
            'direction' => WhatsAppMessage::DIRECTION_IN,
            'peer_phone' => $peerPhone,
            'wa_message_id' => $waMessageId !== '' ? $waMessageId : null,
            'message_type' => $attributes['message_type'] ?? null,
            'body' => $attributes['body'] ?? null,
            'media_id' => $attributes['media_id'] ?? null,
            'media_mime' => $attributes['media_mime'] ?? null,
            'media_filename' => $attributes['media_filename'] ?? null,
            'media_path' => $attributes['media_path'] ?? null,
            'media_size' => $attributes['media_size'] ?? null,
            'media_sha256' => $attributes['media_sha256'] ?? null,
            'media_cached_at' => $attributes['media_cached_at'] ?? null,
            'status' => WhatsAppMessage::STATUS_RECEIVED,
            'status_at' => $occurredAt,
            'source' => $attributes['source'] ?? 'webhook',
            'is_system' => (bool) ($attributes['is_system'] ?? false),
            'user_id' => $attributes['user_id'] ?? null,
            'participant_conflict' => $attributes['participant_conflict'] ?? null,
            'payload' => $attributes['payload'] ?? null,
            'occurred_at' => $occurredAt,
        ]);

        $participant = $attributes['participant'] ?? null;
        if ($participant instanceof Model) {
            $message->participant()->associate($participant);
        } elseif (! empty($attributes['participant_type']) && ! empty($attributes['participant_id'])) {
            $message->participant_type = $attributes['participant_type'];
            $message->participant_id = $attributes['participant_id'];
        }

        $message->save();

        return $message;
    }

    /**
     * Local-only system row (no Meta API) — e.g. chat transfer stub.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function recordSystem(array $attributes): WhatsAppMessage
    {
        $attributes['is_system'] = true;
        $attributes['direction'] = $attributes['direction'] ?? WhatsAppMessage::DIRECTION_OUT;
        $attributes['status'] = $attributes['status'] ?? WhatsAppMessage::STATUS_SENT;
        $attributes['message_type'] = $attributes['message_type'] ?? 'system';
        $attributes['source'] = $attributes['source'] ?? WhatsAppMessage::SOURCE_CHAT_TRANSFER;

        return $this->recordOutbound($attributes);
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    public function applyStatus(string $waMessageId, string $status, ?array $payload = null): ?WhatsAppMessage
    {
        $waMessageId = trim($waMessageId);
        $status = strtolower(trim($status));
        if ($waMessageId === '' || $status === '') {
            return null;
        }

        $message = WhatsAppMessage::withoutGlobalScope('company')
            ->where('wa_message_id', $waMessageId)
            ->where('direction', WhatsAppMessage::DIRECTION_OUT)
            ->orderByDesc('id')
            ->first();

        if (! $message) {
            return null;
        }

        $mapped = match ($status) {
            'sent' => WhatsAppMessage::STATUS_SENT,
            'delivered' => WhatsAppMessage::STATUS_DELIVERED,
            'read' => WhatsAppMessage::STATUS_READ,
            'failed' => WhatsAppMessage::STATUS_FAILED,
            default => $status,
        };

        $provider = is_array($message->payload) ? $message->payload : [];
        if ($payload !== null) {
            $provider['webhook_status'] = $status;
            $provider['webhook_payload'] = $payload;
        }

        $message->forceFill([
            'status' => $mapped,
            'status_at' => now(),
            'payload' => $provider,
        ])->save();

        return $message;
    }
}
