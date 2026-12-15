<?php

namespace App\Support;

use App\Models\Event;
use App\Models\User;

final class NexusTutorials
{
    public const PANEL = 'panel';

    public const EVENT_CREATE = 'event-create';

    public const IDS = [self::PANEL, self::EVENT_CREATE];

    /**
     * @return list<array{id: string, title: string, description: string, duration: string, href: ?string, seen: bool}>
     */
    public static function forUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $seen = $user->tutorialsSeen();
        $tutorials = [[
            'id' => self::PANEL,
            'title' => __('Tour pelo painel'),
            'description' => __('Onde fica cada área do menu, o contexto ativo, a busca e os atalhos.'),
            'duration' => __('1 min'),
            'href' => null,
            'seen' => isset($seen[self::PANEL]) || ! $user->needsOnboarding(),
        ]];

        if ($user->can('create', Event::class)) {
            $tutorials[] = [
                'id' => self::EVENT_CREATE,
                'title' => __('Demonstração: cadastrar um evento'),
                'description' => __('Passo a passo no formulário real, com um evento de exemplo. Nada é salvo.'),
                'duration' => __('2 min'),
                'href' => route('agenda.events.create', ['tour' => self::EVENT_CREATE]),
                'seen' => isset($seen[self::EVENT_CREATE]),
            ];
        }

        return $tutorials;
    }
}
