<?php

namespace App\Jobs\WhatsApp;

use App\Models\NotificationDelivery;
use App\Models\User;
use App\Models\WhatsAppConnection;
use App\Models\WhatsAppMessage;
use App\Services\Notifications\CompanyNotificationChannels;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsApp\WhatsAppCloudApiClient;
use App\Services\WhatsApp\WhatsAppConnectionService;
use App\Services\WhatsApp\WhatsAppMediaService;
use App\Services\WhatsApp\WhatsAppMessageStore;
use App\Services\WhatsApp\WhatsAppTemplateInjector;
use App\Support\PhoneNumber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SendWhatsAppComposeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 30, 60];

    /**
     * @param  list<string>  $templateParams
     */
    public function __construct(
        public int $companyId,
        public int $userId,
        public int $connectionId,
        public string $toPhone,
        public string $mode,
        public ?string $body = null,
        public ?string $templateName = null,
        public string $templateLanguage = 'en',
        public array $templateParams = [],
        public bool $asAdmin = false,
        public ?string $participantType = null,
        public ?int $participantId = null,
        public ?string $mediaPath = null,
        public ?string $mediaMime = null,
        public ?string $mediaFilename = null,
        public ?string $mediaType = null,
        public ?int $mediaSize = null,
        public ?int $messageId = null,
        public ?int $deliveryId = null,
        public ?string $sendToken = null,
    ) {
        // Stable across queue retries so delivery + inbox row are reused.
        if ($this->sendToken === null || $this->sendToken === '') {
            $this->sendToken = (string) Str::uuid();
        }
    }

    public function handle(
        WhatsAppConnectionService $connections,
        WhatsAppCloudApiClient $client,
        WhatsAppMessageStore $messages
    ): void {
        $to = PhoneNumber::toWhatsAppDigits($this->toPhone);
        if (! PhoneNumber::isValidWhatsAppDigits($to)) {
            Log::warning('whatsapp.compose_invalid_phone', [
                'company_id' => $this->companyId,
                'to' => $this->toPhone,
            ]);

            return;
        }

        if ($this->asAdmin || $this->userId <= 0) {
            $prepared = $connections->prepareConnectionById($this->connectionId);
        } else {
            $user = User::query()->find($this->userId);
            if (! $user) {
                return;
            }
            $prepared = $connections->prepareUserConnection($user, $this->connectionId);
        }

        if (! ($prepared['ready'] ?? false) || ! ($prepared['connection'] instanceof WhatsAppConnection)) {
            Log::warning('whatsapp.compose_connection_not_ready', [
                'company_id' => $this->companyId,
                'user_id' => $this->userId,
                'as_admin' => $this->asAdmin,
                'message' => $prepared['message'] ?? null,
            ]);

            return;
        }

        /** @var WhatsAppConnection $connection */
        $connection = $prepared['connection'];

        $deliveryCompanyId = $this->companyId > 0
            ? $this->companyId
            : (int) ($connection->company_id ?? 0);

        [$delivery, $outboundMessage] = $this->resolveDeliveryAndMessage(
            $messages,
            $connection,
            $to,
            $deliveryCompanyId
        );

        $components = [];
        $metaMediaId = null;
        $messageType = 'text';
        $bodyForStore = (string) $this->body;

        if ($this->mode === 'template') {
            $messageType = 'template';
            $catalog = WhatsAppTemplate::query()
                ->with('variables')
                ->where('name', (string) $this->templateName)
                ->where('language', $this->templateLanguage ?: 'en')
                ->first();
            if ($catalog) {
                $components = app(WhatsAppTemplateInjector::class)
                    ->componentsFromOrderedValues($catalog, $this->templateParams);
            } elseif ($this->templateParams !== []) {
                $components[] = [
                    'type' => 'body',
                    'parameters' => array_map(
                        fn (string $param) => ['type' => 'text', 'text' => $param],
                        array_values($this->templateParams)
                    ),
                ];
            }
            $result = $client->sendTemplate(
                $connection,
                $to,
                (string) $this->templateName,
                $this->templateLanguage ?: 'en',
                $components
            );
            $bodyForStore = ($this->templateName ?: 'template')
                .($this->templateParams !== [] ? ' · '.implode(' · ', $this->templateParams) : '');
        } elseif ($this->mode === 'media') {
            $mediaType = in_array((string) $this->mediaType, WhatsAppMediaService::TYPES, true)
                ? (string) $this->mediaType
                : null;
            if (! $mediaType || ! $this->mediaPath || ! $this->mediaMime) {
                $result = ['ok' => false, 'error' => 'Media payload is incomplete.'];
            } else {
                $upload = $client->uploadMedia(
                    $connection,
                    (string) $this->mediaPath,
                    (string) $this->mediaMime,
                    $this->mediaFilename
                );
                if (! ($upload['ok'] ?? false) || empty($upload['media_id'])) {
                    $result = [
                        'ok' => false,
                        'error' => (string) ($upload['error'] ?? 'Media upload failed.'),
                        'response' => $upload['response'] ?? null,
                    ];
                } else {
                    $metaMediaId = (string) $upload['media_id'];
                    $caption = $this->body !== null && trim($this->body) !== '' ? trim($this->body) : null;
                    $result = match ($mediaType) {
                        'image' => $client->sendImage($connection, $to, $metaMediaId, $caption),
                        'audio' => $client->sendAudio($connection, $to, $metaMediaId),
                        'video' => $client->sendVideo($connection, $to, $metaMediaId, $caption),
                        'sticker' => $client->sendSticker($connection, $to, $metaMediaId),
                        'document' => $client->sendDocument(
                            $connection,
                            $to,
                            $metaMediaId,
                            $this->mediaFilename,
                            $caption
                        ),
                        default => ['ok' => false, 'error' => 'Unsupported media type.'],
                    };
                    $messageType = $mediaType;
                    $bodyForStore = $caption
                        ?: ($this->mediaFilename ?: ucfirst($mediaType));
                }
            }
        } else {
            $result = $client->sendText($connection, $to, (string) $this->body);
            $messageType = 'text';
            $bodyForStore = (string) $this->body;
        }

        $ok = (bool) ($result['ok'] ?? false);
        $provider = array_merge($delivery->provider_response ?? [], [
            'mode' => $this->mode,
            'source' => $this->asAdmin ? 'admin_compose' : 'compose',
            'user_id' => $this->userId > 0 ? $this->userId : null,
            'connection_id' => $connection->id,
            'send_token' => $this->sendToken,
        ]);

        $delivery->forceFill($ok
            ? [
                'status' => NotificationDelivery::STATUS_SENT,
                'sent_at' => now(),
                'provider_response' => array_merge($provider, [
                    'ok' => true,
                    'message_id' => $result['message_id'] ?? null,
                    'response' => $result['response'] ?? null,
                    'media_id' => $metaMediaId,
                    'error' => null,
                ]),
            ]
            : [
                'status' => NotificationDelivery::STATUS_FAILED,
                'provider_response' => array_merge($provider, [
                    'ok' => false,
                    'error' => $result['error'] ?? 'send_failed',
                    'response' => $result['response'] ?? null,
                ]),
            ]
        )->save();

        $outbound = [
            'id' => $outboundMessage->id,
            'company_id' => $deliveryCompanyId > 0 ? $deliveryCompanyId : null,
            'whatsapp_connection_id' => $connection->id,
            'phone_number_id' => $connection->phone_number_id,
            'peer_phone' => $to,
            'wa_message_id' => $result['message_id'] ?? null,
            'message_type' => $messageType,
            'body' => $bodyForStore,
            'template_name' => $this->mode === 'template' ? $this->templateName : null,
            'template_language' => $this->mode === 'template' ? ($this->templateLanguage ?: 'en') : null,
            'components' => $components !== [] ? $components : null,
            'status' => $ok ? WhatsAppMessage::STATUS_SENT : WhatsAppMessage::STATUS_FAILED,
            'notification_delivery_id' => $delivery->id,
            'source' => $this->asAdmin ? 'admin_compose' : 'compose',
            'user_id' => $this->userId > 0 ? $this->userId : null,
            'participant_type' => $this->participantType,
            'participant_id' => $this->participantId,
            'payload' => [
                'send_token' => $this->sendToken,
                'result' => $result['response'] ?? null,
                'error' => $ok ? null : ($result['error'] ?? null),
                'attempts' => (int) $delivery->attempts,
            ],
        ];

        if ($this->mode === 'media') {
            $outbound['media_id'] = $metaMediaId;
            $outbound['media_mime'] = $this->mediaMime;
            $outbound['media_filename'] = $this->mediaFilename;
            $outbound['media_path'] = $this->mediaPath;
            $outbound['media_size'] = $this->mediaSize;
            $outbound['media_cached_at'] = $ok && $this->mediaPath ? now() : null;
        }

        $messages->recordOutbound($outbound);

        if (! $ok) {
            throw new \RuntimeException((string) ($result['error'] ?? 'WhatsApp compose send failed.'));
        }
    }

    /**
     * @return array{0: NotificationDelivery, 1: WhatsAppMessage}
     */
    private function resolveDeliveryAndMessage(
        WhatsAppMessageStore $messages,
        WhatsAppConnection $connection,
        string $to,
        int $deliveryCompanyId
    ): array {
        $delivery = null;
        $outboundMessage = null;

        if ($this->messageId && $this->messageId > 0) {
            $outboundMessage = WhatsAppMessage::withoutGlobalScope('company')
                ->whereKey($this->messageId)
                ->where('direction', WhatsAppMessage::DIRECTION_OUT)
                ->first();
            if ($outboundMessage && $outboundMessage->notification_delivery_id) {
                $delivery = NotificationDelivery::query()->find($outboundMessage->notification_delivery_id);
            }
        }

        if (! $delivery && $this->deliveryId && $this->deliveryId > 0) {
            $delivery = NotificationDelivery::query()->find($this->deliveryId);
        }

        if (! $delivery && $this->sendToken) {
            $delivery = NotificationDelivery::query()
                ->where('channel', CompanyNotificationChannels::CHANNEL_WHATSAPP)
                ->where('provider_response->send_token', $this->sendToken)
                ->orderByDesc('id')
                ->first();
        }

        if ($delivery && ! $outboundMessage) {
            $outboundMessage = WhatsAppMessage::withoutGlobalScope('company')
                ->where('notification_delivery_id', $delivery->id)
                ->where('direction', WhatsAppMessage::DIRECTION_OUT)
                ->orderByDesc('id')
                ->first();
        }

        $source = $this->asAdmin ? 'admin_compose' : 'compose';
        $providerBase = [
            'mode' => $this->mode,
            'source' => $source,
            'user_id' => $this->userId > 0 ? $this->userId : null,
            'connection_id' => $connection->id,
            'send_token' => $this->sendToken,
        ];

        if (! $delivery) {
            $delivery = NotificationDelivery::query()->create([
                'company_id' => $deliveryCompanyId > 0 ? $deliveryCompanyId : 0,
                'user_notification_id' => null,
                'channel' => CompanyNotificationChannels::CHANNEL_WHATSAPP,
                'to_phone' => $to,
                'status' => NotificationDelivery::STATUS_PENDING,
                'attempts' => 1,
                'last_attempt_at' => now(),
                'provider_response' => $providerBase,
            ]);
        } else {
            $delivery->forceFill([
                'status' => NotificationDelivery::STATUS_PENDING,
                'attempts' => max(1, (int) $delivery->attempts) + 1,
                'last_attempt_at' => now(),
                'provider_response' => array_merge($delivery->provider_response ?? [], $providerBase),
            ])->save();
        }

        if (! $outboundMessage) {
            $seed = [
                'company_id' => $deliveryCompanyId > 0 ? $deliveryCompanyId : null,
                'whatsapp_connection_id' => $connection->id,
                'phone_number_id' => $connection->phone_number_id,
                'peer_phone' => $to,
                'message_type' => $this->mode === 'media'
                    ? ($this->mediaType ?: 'document')
                    : ($this->mode === 'template' ? 'template' : 'text'),
                'body' => $this->body,
                'template_name' => $this->mode === 'template' ? $this->templateName : null,
                'template_language' => $this->mode === 'template' ? ($this->templateLanguage ?: 'en') : null,
                'status' => WhatsAppMessage::STATUS_PENDING,
                'notification_delivery_id' => $delivery->id,
                'source' => $source,
                'user_id' => $this->userId > 0 ? $this->userId : null,
                'participant_type' => $this->participantType,
                'participant_id' => $this->participantId,
                'payload' => [
                    'send_token' => $this->sendToken,
                    'attempts' => (int) $delivery->attempts,
                ],
            ];
            if ($this->mode === 'media') {
                $seed['media_mime'] = $this->mediaMime;
                $seed['media_filename'] = $this->mediaFilename;
                $seed['media_path'] = $this->mediaPath;
                $seed['media_size'] = $this->mediaSize;
            }
            $outboundMessage = $messages->recordOutbound($seed);
        } else {
            $messages->updateOutbound($outboundMessage, [
                'status' => WhatsAppMessage::STATUS_PENDING,
                'notification_delivery_id' => $delivery->id,
                'payload' => array_merge(is_array($outboundMessage->payload) ? $outboundMessage->payload : [], [
                    'send_token' => $this->sendToken,
                    'attempts' => (int) $delivery->attempts,
                    'error' => null,
                ]),
            ]);
            $outboundMessage->refresh();
        }

        return [$delivery, $outboundMessage];
    }
}
