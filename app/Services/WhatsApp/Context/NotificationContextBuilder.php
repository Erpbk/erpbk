<?php

namespace App\Services\WhatsApp\Context;

use App\Models\Company;
use App\Models\Riders;
use App\Models\User;
use App\Models\UserNotification;
use App\Support\PhoneNumber;
use App\Support\WhatsApp\WhatsAppSendContext;

/**
 * Context for notification:{type_key} triggers.
 */
class NotificationContextBuilder implements WhatsAppContextBuilder
{
    public function provides(): array
    {
        return [
            'notification_title',
            'notification_body',
            'company_name',
            'recipient_name',
            'recipient_phone',
            'cheque_number',
            'amount',
            'cheque_date',
            'rider_name',
            'rider_code',
            'rider_phone',
            'fleet_supervisor',
            'project_name',
            'hours',
            'duty_date',
            'duty_time',
        ];
    }

    public function build(array $payload): WhatsAppSendContext
    {
        $notification = $payload['notification'] ?? null;
        $user = $payload['user'] ?? null;
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        if ($notification instanceof UserNotification) {
            $data = array_merge(is_array($notification->data) ? $notification->data : [], $data);
            if (! $user instanceof User && $notification->user_id) {
                $user = User::query()->find($notification->user_id);
            }
        }

        $companyId = (int) ($payload['company_id']
            ?? ($notification instanceof UserNotification ? $notification->company_id : 0)
            ?? 0);
        $companyName = $payload['company_name'] ?? null;
        if (($companyName === null || $companyName === '') && $companyId > 0) {
            $companyName = Company::query()->whereKey($companyId)->value('name');
        }

        $title = $payload['notification_title']
            ?? ($notification instanceof UserNotification ? $notification->title : null);
        $body = $payload['notification_body']
            ?? ($notification instanceof UserNotification ? $notification->body : null);

        $rider = $payload['rider'] ?? $payload['rider_model'] ?? null;
        if (! $rider instanceof Riders && isset($payload['rider_id'])) {
            $rider = Riders::query()->find((int) $payload['rider_id']);
        }
        if (! $rider instanceof Riders && isset($data['rider_id'])) {
            $rider = Riders::query()->find((int) $data['rider_id']);
        }

        $phoneRaw = $payload['rider_phone']
            ?? $payload['recipient_phone']
            ?? $payload['to']
            ?? $data['whatsapp_to']
            ?? null;
        if ($phoneRaw === null && $rider instanceof Riders) {
            $phoneRaw = $rider->company_contact ?: $rider->personal_contact;
        }
        $riderPhone = PhoneNumber::toWhatsAppDigits(is_string($phoneRaw) ? $phoneRaw : null);
        if (! PhoneNumber::isValidWhatsAppDigits($riderPhone)) {
            $riderPhone = null;
        }

        return WhatsAppSendContext::fromArray([
            'notification_title' => $title,
            'notification_body' => $body,
            'company_name' => $companyName,
            'recipient_name' => $payload['recipient_name']
                ?? ($rider instanceof Riders ? $rider->name : null)
                ?? ($user instanceof User ? $user->name : null),
            'recipient_phone' => $payload['recipient_phone'] ?? $riderPhone ?? $payload['to'] ?? null,
            'cheque_number' => $data['cheque_number'] ?? $payload['cheque_number'] ?? null,
            'amount' => isset($data['amount']) ? (string) $data['amount'] : ($payload['amount'] ?? null),
            'cheque_date' => $data['cheque_date'] ?? $payload['cheque_date'] ?? null,
            'rider_name' => $payload['rider_name'] ?? ($rider instanceof Riders ? $rider->name : null),
            'rider_code' => $payload['rider_code'] ?? ($rider instanceof Riders ? $rider->rider_id : null),
            'rider_phone' => $riderPhone,
            'fleet_supervisor' => $payload['fleet_supervisor']
                ?? ($rider instanceof Riders ? $rider->fleet_supervisor : null),
            'project_name' => $payload['project_name'] ?? $data['project_name'] ?? null,
            'hours' => isset($payload['hours']) ? (string) $payload['hours'] : (isset($data['hours']) ? (string) $data['hours'] : null),
            'duty_date' => $payload['duty_date'] ?? $data['duty_date'] ?? null,
            'duty_time' => $payload['duty_time'] ?? $data['duty_time'] ?? null,
        ]);
    }
}
