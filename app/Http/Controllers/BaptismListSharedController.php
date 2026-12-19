<?php

namespace App\Http\Controllers;

use App\Services\BaptismListSharedPage;
use App\Services\BaptismListSharedReview;
use App\Services\BaptismListShareLinks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class BaptismListSharedController extends Controller
{
    public function show(Request $request, string $token, BaptismListShareLinks $links, BaptismListSharedPage $page, BaptismListSharedReview $review): Response
    {
        // wire:navigate (ex.: volta do login) trocaria o <body> do painel; sem text/html o Livewire carrega a página inteira.
        if ($request->hasHeader('X-Livewire-Navigate')) {
            return response('', 200, ['Content-Type' => 'text/plain', 'Cache-Control' => 'no-store']);
        }

        $link = $links->resolve($token);
        if (! $link) {
            return $this->unavailable(
                __('Link indisponível'),
                __('Este link de revisão expirou, foi revogado ou não existe. Peça um link novo à secretaria.'),
            );
        }

        $report = $links->reportFor($link);
        if (! $report) {
            return $this->unavailable(
                __('Sem versão aprovada no momento'),
                __('A lista desta data ainda não tem uma revisão aprovada. Tente de novo mais tarde ou peça o link da prévia.'),
            );
        }

        $links->recordView($link, $report, $request->ip());
        $nonce = Str::random(32);
        $state = $review->stateFor($report, $request->user());

        return response($page->html($link, $report, $nonce, $state, $request->user(), $request->ip()), 200, $this->headers($nonce));
    }

    public function login(string $token, BaptismListShareLinks $links): RedirectResponse
    {
        abort_unless($links->resolve($token), 404);

        return redirect()->route('baptism-list.shared', $token);
    }

    public function check(Request $request, string $token, BaptismListShareLinks $links, BaptismListSharedReview $review): RedirectResponse
    {
        $link = $links->resolve($token);
        abort_unless($link, 404);

        try {
            $review->check($link, (int) $request->input('report'), $request->user());
        } catch (ValidationException $e) {
            return redirect()->route('baptism-list.shared', $token)->withErrors(['review' => collect($e->errors())->flatten()->first()]);
        }

        return redirect()->route('baptism-list.shared', $token)->with('shared_status', __('Lista marcada como conferida.'));
    }

    public function approve(Request $request, string $token, BaptismListShareLinks $links, BaptismListSharedReview $review): RedirectResponse
    {
        $link = $links->resolve($token);
        abort_unless($link, 404);

        try {
            $review->approve($link, (int) $request->input('report'), $request->user());
        } catch (ValidationException $e) {
            return redirect()->route('baptism-list.shared', $token)->withErrors(['review' => collect($e->errors())->flatten()->first()]);
        }

        return redirect()->route('baptism-list.shared', $token)->with('shared_status', __('Publicação aprovada.'));
    }

    public function font(string $token, string $file, BaptismListShareLinks $links): Response
    {
        abort_unless($links->resolve($token), 404);

        return response()->file(resource_path('fonts/liberation-sans-narrow/'.$file), [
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
