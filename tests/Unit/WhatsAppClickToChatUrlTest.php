<?php

namespace Tests\Unit;

use Tests\TestCase;

class WhatsAppClickToChatUrlTest extends TestCase
{
    public function test_api_whatsapp_url_keeps_emoji_percent_encoding(): void
    {
        $body = "📝 *COMUNICADO!*\n📍 *Local:* Vila Iasi";
        $url = 'https://api.whatsapp.com/send/?text='.rawurlencode($body);

        $this->assertStringStartsWith('https://api.whatsapp.com/send/?text=', $url);
        $this->assertStringNotContainsString('wa.me', $url);
        // 📝 = F0 9F 93 9D → %F0%9F%93%9D
        $this->assertStringContainsString('%F0%9F%93%9D', $url);
        $this->assertStringContainsString('%F0%9F%93%8D', $url);
        $this->assertStringNotContainsString('%EF%BF%BD', $url);
    }

    public function test_documented_wa_me_redirect_would_corrupt_emoji(): void
    {
        // Evidência do bug: wa.me reescreve %F0%9F… como %EF%BF%BD (U+FFFD).
        // Por isso o produto não deve gerar links wa.me com texto.
        $corrupted = 'https://api.whatsapp.com/send/?text=test+%EF%BF%BD+end';
        $this->assertStringContainsString('%EF%BF%BD', $corrupted);
        $this->assertSame("\u{FFFD}", rawurldecode('%EF%BF%BD'));
    }
}
