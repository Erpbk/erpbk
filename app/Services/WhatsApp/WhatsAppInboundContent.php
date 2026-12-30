<?php

namespace App\Services\WhatsApp;

/**
 * Turn a Meta inbound webhook message into inbox text.
 */
class WhatsAppInboundContent
{
    /**
     * @param  array<string, mixed>  $message
     */
    public static function bodyFromMessage(array $message): ?string
    {
        $type = strtolower(trim((string) ($message['type'] ?? '')));
        $body = match ($type) {
            'text' => self::stringOrNull(data_get($message, 'text.body')),
            'button' => self::stringOrNull(
                data_get($message, 'button.text') ?: data_get($message, 'button.payload')
            ),
            'interactive' => self::interactiveBody($message),
            'location' => self::locationBody($message),
            'contacts' => self::contactsBody($message),
            'reaction' => self::reactionBody($message),
            'order' => self::orderBody($message),
            'system' => self::stringOrNull(data_get($message, 'system.body')) ?? 'System message',
            'unsupported' => self::unsupportedBody($message),
            'request_welcome' => 'Requested a chat',
            'sticker' => self::stringOrNull(data_get($message, 'sticker.caption')) ?? 'Sticker',
            'image', 'audio', 'video', 'document' => self::stringOrNull(data_get($message, $type.'.caption')),
            default => self::fallbackBody($message, $type),
        };

        $errors = self::errorSuffix($message);
        if ($errors !== null) {
            $body = trim(($body ? $body."\n" : '').$errors);
        }

        return $body !== null && $body !== '' ? $body : null;
    }

    /**
     * Prefer a stored body, otherwise rebuild from the saved Meta payload.
     *
     * @param  array<string, mixed>|null  $payload
     */
    public static function displayBody(?string $storedBody, ?string $messageType, ?array $payload): ?string
    {
        $stored = is_string($storedBody) ? trim($storedBody) : '';
        $type = strtolower(trim((string) $messageType));
        $fromPayload = is_array($payload) ? self::bodyFromMessage($payload) : null;

        if ($fromPayload !== null && ($stored === '' || strcasecmp($stored, $type) === 0 || strcasecmp($stored, 'interactive') === 0)) {
            return $fromPayload;
        }

        return $stored !== '' ? $stored : $fromPayload;
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private static function interactiveBody(array $message): ?string
    {
        $interactiveType = strtolower(trim((string) data_get($message, 'interactive.type', '')));

        if ($interactiveType === 'button_reply') {
            return self::stringOrNull(data_get($message, 'interactive.button_reply.title'))
                ?? self::stringOrNull(data_get($message, 'interactive.button_reply.id'));
        }

        if ($interactiveType === 'list_reply') {
            $title = self::stringOrNull(data_get($message, 'interactive.list_reply.title'));
            $description = self::stringOrNull(data_get($message, 'interactive.list_reply.description'));
            if ($title && $description) {
                return $title."\n".$description;
            }

            return $title ?? self::stringOrNull(data_get($message, 'interactive.list_reply.id'));
        }

        if ($interactiveType === 'nfm_reply') {
            return self::flowReplyBody($message);
        }

        return self::stringOrNull(data_get($message, 'interactive.button_reply.title'))
            ?? self::stringOrNull(data_get($message, 'interactive.list_reply.title'))
            ?? self::flowReplyBody($message);
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private static function flowReplyBody(array $message): ?string
    {
        $reply = data_get($message, 'interactive.nfm_reply');
        if (! is_array($reply)) {
            return null;
        }

        $lines = ['Flow reply'];
        $name = self::stringOrNull($reply['name'] ?? null);
        if ($name !== null && strcasecmp($name, 'flow') !== 0) {
            $lines[] = $name;
        }

        $summary = self::stringOrNull($reply['body'] ?? null);
        if ($summary !== null && strcasecmp($summary, 'Sent') !== 0) {
            $lines[] = $summary;
        }

        $decoded = self::decodeJsonObject($reply['response_json'] ?? null);
        foreach ($decoded as $key => $value) {
            if (in_array((string) $key, ['flow_token', 'flow_token_signature'], true)) {
                continue;
            }
            $label = self::humanizeKey((string) $key);
            $text = self::stringifyValue($value);
            if ($text === '') {
                continue;
            }
            $lines[] = $label !== '' ? $label.': '.$text : $text;
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private static function locationBody(array $message): ?string
    {
        $location = is_array($message['location'] ?? null) ? $message['location'] : [];
        $parts = [];
        $name = self::stringOrNull($location['name'] ?? null);
        $address = self::stringOrNull($location['address'] ?? null);
        if ($name) {
            $parts[] = $name;
        }
        if ($address && $address !== $name) {
            $parts[] = $address;
        }
        $lat = $location['latitude'] ?? null;
        $lng = $location['longitude'] ?? null;
        if (is_numeric($lat) && is_numeric($lng)) {
            $parts[] = $lat.', '.$lng;
        }

        return $parts !== [] ? "Location\n".implode("\n", $parts) : 'Location';
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private static function contactsBody(array $message): ?string
    {
        $contacts = is_array($message['contacts'] ?? null) ? $message['contacts'] : [];
        $lines = [];
        foreach ($contacts as $contact) {
            if (! is_array($contact)) {
                continue;
            }
            $name = self::stringOrNull(data_get($contact, 'name.formatted_name'))
                ?? self::stringOrNull(data_get($contact, 'name.first_name'));
            $phones = [];
            foreach ((array) ($contact['phones'] ?? []) as $phone) {
                if (! is_array($phone)) {
                    continue;
                }
                $value = self::stringOrNull($phone['phone'] ?? $phone['wa_id'] ?? null);
                if ($value) {
                    $phones[] = $value;
                }
            }
            $line = trim(($name ?? 'Contact').($phones !== [] ? ' ('.implode(', ', $phones).')' : ''));
            if ($line !== '') {
                $lines[] = $line;
            }
        }

        return $lines !== [] ? "Contact\n".implode("\n", $lines) : 'Contact';
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private static function reactionBody(array $message): ?string
    {
        $emoji = self::stringOrNull(data_get($message, 'reaction.emoji'));

        return $emoji ? 'Reacted '.$emoji : 'Reaction removed';
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private static function orderBody(array $message): ?string
    {
        $order = is_array($message['order'] ?? null) ? $message['order'] : [];
        $lines = ['Order'];
        $catalog = self::stringOrNull($order['catalog_id'] ?? null);
        if ($catalog) {
            $lines[] = 'Catalog: '.$catalog;
        }
        $text = self::stringOrNull($order['text'] ?? null);
        if ($text) {
            $lines[] = $text;
        }
        foreach ((array) ($order['product_items'] ?? []) as $item) {
            if (! is_array($item)) {
                continue;
            }
            $sku = self::stringOrNull($item['product_retailer_id'] ?? null) ?? 'Item';
            $qty = $item['quantity'] ?? null;
            $price = $item['item_price'] ?? null;
            $currency = self::stringOrNull($item['currency'] ?? null);
            $line = $sku;
            if (is_numeric($qty)) {
                $line .= ' × '.$qty;
            }
            if (is_numeric($price)) {
                $line .= ' · '.$price.($currency ? ' '.$currency : '');
            }
            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private static function unsupportedBody(array $message): string
    {
        $detail = self::stringOrNull(data_get($message, 'unsupported.type'))
            ?? self::stringOrNull(data_get($message, 'errors.0.title'))
            ?? self::stringOrNull(data_get($message, 'errors.0.message'));

        return $detail ? 'Unsupported message: '.$detail : 'Unsupported message';
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private static function fallbackBody(array $message, string $type): ?string
    {
        foreach (['body', 'text', 'caption', 'title'] as $key) {
            $value = self::stringOrNull(data_get($message, $type.'.'.$key));
            if ($value) {
                return $value;
            }
        }

        return $type !== '' && $type !== 'unknown' ? ucfirst(str_replace('_', ' ', $type)) : 'Message';
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private static function errorSuffix(array $message): ?string
    {
        $errors = $message['errors'] ?? null;
        if (! is_array($errors) || $errors === []) {
            return null;
        }
        $first = $errors[0] ?? null;
        if (! is_array($first)) {
            return null;
        }
        $title = self::stringOrNull($first['title'] ?? $first['message'] ?? null);

        return $title ? 'Error: '.$title : null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function decodeJsonObject(mixed $value): array
    {
        if (is_array($value)) {
            return $value;
        }
        if (! is_string($value) || trim($value) === '') {
            return [];
        }
        $decoded = json_decode($value, true);

        return is_array($decoded) ? $decoded : [];
    }

    private static function stringifyValue(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }
        if (is_scalar($value)) {
            return trim((string) $value);
        }
        if (is_array($value)) {
            $parts = [];
            foreach ($value as $item) {
                $text = self::stringifyValue($item);
                if ($text !== '') {
                    $parts[] = $text;
                }
            }

            return implode(', ', $parts);
        }

        return '';
    }

    private static function humanizeKey(string $key): string
    {
        $key = trim($key);
        if ($key === '') {
            return '';
        }
        $key = preg_replace('/^screen_\d+_?/i', '', $key) ?? $key;
        $key = str_replace(['_', '-'], ' ', $key);
        $key = trim(preg_replace('/\s+/', ' ', $key) ?? $key);

        return $key !== '' ? ucfirst($key) : '';
    }

    private static function stringOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $text = trim((string) $value);

        return $text !== '' ? $text : null;
    }
}
