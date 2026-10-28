<?php

namespace App\Services\Shell;

use App\Models\User;
use App\Support\InternalUrl;
use InvalidArgumentException;

class PinnedPageService
{
    public const MAX_PINNED = 8;

    /**
     * @return array{pinned: bool, pages: list<array{route: string, label: string, url: string}>}
     */
    public function toggle(User $user, string $route, string $label, ?string $url): array
    {
        $route = trim($route);
        $label = trim($label);
        $normalizedUrl = InternalUrl::normalize($url);

        if ($route === '' || mb_strlen($route) > 120) {
            throw new InvalidArgumentException('Rota inválida para fixar.');
        }
        if ($label === '' || mb_strlen($label) > 120) {
            throw new InvalidArgumentException('Rótulo inválido para fixar.');
        }
        if ($normalizedUrl === null) {
            throw new InvalidArgumentException('URL externa ou inválida.');
        }

        $user->refresh();
        $prefs = is_array($user->ui_preferences) ? $user->ui_preferences : [];
        $pinned = collect($prefs['pinned_pages'] ?? [])
            ->filter(fn ($p) => is_array($p))
            ->values();

        $exists = $pinned->firstWhere('route', $route);
        if ($exists) {
            $pinned = $pinned->reject(fn ($p) => ($p['route'] ?? '') === $route)->values();
            $nowPinned = false;
        } else {
            $pinned = $pinned
                ->prepend([
                    'route' => $route,
                    'label' => $label,
                    'url' => $normalizedUrl,
                ])
                ->take(self::MAX_PINNED)
                ->values();
            $nowPinned = true;
        }

        $prefs['pinned_pages'] = $pinned->all();
        $user->ui_preferences = $prefs;
        $user->save();

        return [
            'pinned' => $nowPinned,
            'pages' => $user->fresh()->pinnedPages(),
        ];
    }
}
