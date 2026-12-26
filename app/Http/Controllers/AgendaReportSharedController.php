<?php

namespace App\Http\Controllers;

use App\Services\Agenda\AgendaReportScreen;
use App\Services\Agenda\AgendaReportShareLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AgendaReportSharedController extends Controller
{
    public function show(Request $request, string $token, AgendaReportShareLinks $links, AgendaReportScreen $screen): Response
    {
        $link = $links->resolve($token);
        if (! $link) {
            return $this->unavailable(
                __('Link indisponível'),
                __('Este link da agenda expirou, foi revogado ou não existe. Peça um link novo à secretaria.'),
            );
        }

        $report = $links->reportFor($link);
        if (! $report) {
            return $this->unavailable(
                __('Sem versão aprovada no momento'),
                __('A agenda deste ano ainda não tem uma revisão aprovada. Tente de novo mais tarde ou peça o link da prévia.'),
            );
        }

        $links->recordView($link, $report, $request->ip());
        $nonce = Str::random(32);

        return response($screen->shared($link, $report, $nonce, $request->user(), $request->ip()), 200, $this->headers($nonce));
    }

    public function font(string $token, string $file, AgendaReportShareLinks $links): Response
    {
        abort_unless($links->resolve($token), 404);

        return response()->file(AgendaReportScreen::fontPath($file), [
            'Content-Type' => 'font/ttf',
            'Cache-Control' => 'private, max-age=86400',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    protected function unavailable(string $title, string $message): Response
    {
        return response()->view('public.baptism-list-shared.unavailable', compact('title', 'message'), 404, $this->headers(null));
    }

    /**
     * @return array<string, string>
     */
    protected function headers(?string $nonce): array
    {
        return [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
            'Referrer-Policy' => 'no-referrer',
            'X-Frame-Options' => 'DENY',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => implode('; ', [
                "default-src 'none'",
                "style-src 'unsafe-inline'",
                $nonce ? "script-src 'nonce-{$nonce}'" : "script-src 'none'",
                "font-src 'self'",
                "img-src 'self' data:",
                "base-uri 'none'",
                "form-action 'self'",
                "frame-ancestors 'none'",
            ]),
        ];
    }
}
