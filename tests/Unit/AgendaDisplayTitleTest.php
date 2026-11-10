<?php

namespace Tests\Unit;

use App\Services\Agenda\AgendaDisplayTitle;
use PHPUnit\Framework\TestCase;

class AgendaDisplayTitleTest extends TestCase
{
    public function test_strips_whatsapp_channel_suffix_from_titles(): void
    {
        $this->assertSame(
            'Reunião Brás (capital)',
            AgendaDisplayTitle::from('Reunião Brás (capital) — só WhatsApp')
        );
        $this->assertSame(
            'Ensaio regional',
            AgendaDisplayTitle::from('Ensaio regional · WhatsApp')
        );
        $this->assertSame(
            'Culto',
            AgendaDisplayTitle::from('Culto (só WhatsApp)')
        );
        $this->assertSame(
            'Batismo EA - Central',
            AgendaDisplayTitle::from('Batismo EA - Central')
        );
    }
}
