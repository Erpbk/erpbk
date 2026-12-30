<?php

namespace Tests\Unit;

use App\Services\WhatsApp\WhatsAppInboundContent;
use Tests\TestCase;

class WhatsAppInboundContentTest extends TestCase
{
    public function test_flow_nfm_reply_is_readable(): void
    {
        $body = WhatsAppInboundContent::bodyFromMessage([
            'type' => 'interactive',
            'interactive' => [
                'type' => 'nfm_reply',
                'nfm_reply' => [
                    'name' => 'flow',
                    'body' => 'Sent',
                    'response_json' => json_encode([
                        'flow_token' => 'unused',
                        'screen_0_Late_reason_0' => 'Traffic',
                        'screen_0_Note_1' => 'On the way',
                    ]),
                ],
            ],
        ]);

        $this->assertNotNull($body);
        $this->assertStringContainsString('Flow reply', $body);
        $this->assertStringContainsString('Late reason 0: Traffic', $body);
        $this->assertStringContainsString('Note 1: On the way', $body);
        $this->assertStringNotContainsString('unused', $body);
    }

    public function test_button_list_location_and_reaction_replies(): void
    {
        $this->assertSame('Yes', WhatsAppInboundContent::bodyFromMessage([
            'type' => 'button',
            'button' => ['text' => 'Yes', 'payload' => 'YES'],
        ]));

        $this->assertSame('Morning shift', WhatsAppInboundContent::bodyFromMessage([
            'type' => 'interactive',
            'interactive' => [
                'type' => 'button_reply',
                'button_reply' => ['id' => '1', 'title' => 'Morning shift'],
            ],
        ]));

        $list = WhatsAppInboundContent::bodyFromMessage([
            'type' => 'interactive',
            'interactive' => [
                'type' => 'list_reply',
                'list_reply' => ['id' => 'a', 'title' => 'Duty', 'description' => 'Late'],
            ],
        ]);
        $this->assertSame("Duty\nLate", $list);

        $location = WhatsAppInboundContent::bodyFromMessage([
            'type' => 'location',
            'location' => [
                'name' => 'Warehouse',
                'address' => 'Dubai',
                'latitude' => 25.2,
                'longitude' => 55.3,
            ],
        ]);
        $this->assertStringContainsString('Warehouse', (string) $location);
        $this->assertStringContainsString('25.2, 55.3', (string) $location);

        $this->assertSame('Reacted 👍', WhatsAppInboundContent::bodyFromMessage([
            'type' => 'reaction',
            'reaction' => ['emoji' => '👍'],
        ]));
    }

    public function test_display_body_rebuilds_empty_interactive_payload(): void
    {
        $payload = [
            'type' => 'interactive',
            'interactive' => [
                'type' => 'nfm_reply',
                'nfm_reply' => [
                    'body' => 'Sent',
                    'response_json' => '{"reason":"Bike issue","flow_token":"unused"}',
                ],
            ],
        ];

        $body = WhatsAppInboundContent::displayBody(null, 'interactive', $payload);
        $this->assertStringContainsString('Bike issue', (string) $body);
    }
}
