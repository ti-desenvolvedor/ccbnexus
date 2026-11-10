<?php

namespace App\Services\Agenda;

/**
 * Título limpo para UI: remove sufixos de canal colados no nome (ex.: "— só WhatsApp").
 */
final class AgendaDisplayTitle
{
    public static function from(?string $title): string
    {
        $clean = trim((string) $title);
        if ($clean === '') {
            return '';
        }

        $patterns = [
            '/\s*[—–\-·]\s*só\s+whatsapp\s*$/iu',
            '/\s*[—–\-·]\s*somente\s+whatsapp\s*$/iu',
            '/\s*[—–\-·]\s*whatsapp\s*$/iu',
            '/\s*[—–\-·]\s*só\s+boletim\s*$/iu',
            '/\s*[—–\-·]\s*somente\s+boletim\s*$/iu',
            '/\s*[—–\-·]\s*só\s+wa\s*$/iu',
            '/\s*\(\s*só\s+whatsapp\s*\)\s*$/iu',
            '/\s*\(\s*whatsapp\s*\)\s*$/iu',
            '/\s*\(\s*só\s+boletim\s*\)\s*$/iu',
        ];

        foreach ($patterns as $pattern) {
            $next = preg_replace($pattern, '', $clean);
            if (is_string($next)) {
                $clean = trim($next);
            }
        }

        return $clean !== '' ? $clean : trim((string) $title);
    }
}
