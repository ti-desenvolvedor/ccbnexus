<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Texto da coleta única no fim do boletim. Fica por lista; vazio volta ao texto padrão.
 */
class BaptismListClosingNote
{
    public const MAX_LENGTH = 500;

    public function set(BaptismListReport $report, string $text, User $user): void
    {
        $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
        if (mb_strlen($text) > self::MAX_LENGTH) {
            throw ValidationException::withMessages([
                'closingNote' => 'O texto da coleta única pode ter no máximo '.self::MAX_LENGTH.' caracteres.',
            ]);
        }

        $before = self::text($report);
        $meta = $report->meta ?? [];
        if ($text === '' || $text === BaptismListDocumentBlocks::CLOSING_NOTE) {
            unset($meta['closing_note']);
        } else {
            $meta['closing_note'] = $text;
        }
        $report->update(['meta' => $meta]);

        if ($before !== self::text($report)) {
            activity()
                ->performedOn($report)
                ->causedBy($user)
                ->event('closing_note_updated')
                ->withProperties([
                    'revision' => $report->revision,
                    'before' => $before,
                    'after' => self::text($report),
                ])
                ->log('Texto da coleta única alterado na lista de batismos');
        }
    }

    public static function text(?BaptismListReport $report): string
    {
        $stored = $report?->meta['closing_note'] ?? null;

        return is_string($stored) && trim($stored) !== '' ? trim($stored) : BaptismListDocumentBlocks::CLOSING_NOTE;
    }

    public static function isCustom(?BaptismListReport $report): bool
    {
        $stored = $report?->meta['closing_note'] ?? null;

        return is_string($stored) && trim($stored) !== '';
    }
}
