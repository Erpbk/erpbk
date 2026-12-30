<?php

namespace Tests\Unit;

use App\Services\WhatsApp\WhatsAppMediaService;
use Tests\TestCase;

class WhatsAppMediaTypeTest extends TestCase
{
    public function test_webp_is_treated_as_sticker(): void
    {
        $media = app(WhatsAppMediaService::class);

        $this->assertSame('sticker', $media->typeForMime('image/webp'));
        $this->assertSame('sticker', $media->typeForExtension('webp'));
        $this->assertSame('image', $media->typeForMime('image/jpeg'));
    }
}
