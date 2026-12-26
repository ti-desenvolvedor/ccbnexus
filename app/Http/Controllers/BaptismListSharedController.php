<?php

namespace App\Http\Controllers;

use App\Models\BaptismListShareLink;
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
                $request->routeIs('baptism-list.shared.approved')
                    ? __('Este link da versão aprovada expirou, foi revogado ou não existe. Peça um link novo à secretaria.')
                    : __('Este link de revisão expirou, foi revogado ou não existe. Peça um link novo à secretaria.'),
            );
        }

        // Links da aprovada já enviados com /lista/revisao/ continuam valendo e passam ao endereço certo.
        if ($request->routeIs('baptism-list.shared.approved') !== ($link->kind === BaptismListShareLink::KIND_APPROVED)) {
            return redirect()->to($link->url());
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
        $link = $links->resolve($token);
        abort_unless($link, 404);

        return redirect()->to($link->url());
    }

    public function check(Request $request, string $token, BaptismListShareLinks $links, BaptismListSharedReview $review): RedirectResponse
    {
        $link = $links->resolve($token);
        abort_unless($link, 404);

        try {
            $review->check($link, (int) $request->input('report'), $request->user());
        } catch (ValidationException $e) {
            return redirect()->to($link->url())->withErrors(['review' => collect($e->errors())->flatten()->first()]);
        }

        return redirect()->to($link->url())->with('shared_status', __('Lista marcada como conferida.'));
    }

    public function approve(Request $request, string $token, BaptismListShareLinks $links, BaptismListSharedReview $review): RedirectResponse
    {
        $link = $links->resolve($token);
        abort_unless($link, 404);

        try {
            $review->approve($link, (int) $request->input('report'), $request->user());
        } catch (ValidationException $e) {
            return redirect()->to($link->url())->withErrors(['review' => collect($e->errors())->flatten()->first()]);
        }

        return redirect()->to($link->url())->with('shared_status', __('Publicação aprovada.'));
    }

    public function annotate(Request $request, string $token, BaptismListShareLinks $links, BaptismListSharedReview $review): RedirectResponse
    {
        $link = $links->resolve($token);
        abort_unless($link, 404);

        $fields = ['page', 'x', 'y', 'section', 'body', 'guest_name'];

        try {
            $review->annotate($link, (int) $request->input('report'), $request->user(), $request->only($fields), $request->ip());
        } catch (ValidationException $e) {
            return redirect()->to($link->url())
                ->withErrors(['annotation' => collect($e->errors())->flatten()->first()])
                ->withInput($request->only($fields));
        }

        if (! $request->user()) {
            $request->session()->put('shared_guest_name', trim((string) $request->input('guest_name')));
        }

        return redirect()->to($link->url())->with('shared_status', __('Ajuste apontado. A secretaria foi avisada e vê o ponto marcado na folha.'));
    }

    public function resolveAnnotation(Request $request, string $token, int $annotation, BaptismListShareLinks $links, BaptismListSharedReview $review): RedirectResponse
    {
        $link = $links->resolve($token);
        abort_unless($link, 404);
        $resolved = $request->boolean('resolved', true);

        try {
            $review->resolveAnnotation($link, (int) $request->input('report'), $annotation, $request->user(), $resolved);
        } catch (ValidationException $e) {
            return redirect()->to($link->url())->withErrors(['review' => collect($e->errors())->flatten()->first()]);
        }

        return redirect()->to($link->url())->with('shared_status', $resolved ? __('Ajuste marcado como resolvido.') : __('Ajuste reaberto.'));
    }

    public function removeAnnotation(Request $request, string $token, int $annotation, BaptismListShareLinks $links, BaptismListSharedReview $review): RedirectResponse
    {
        $link = $links->resolve($token);
        abort_unless($link, 404);

        try {
            $review->removeAnnotation($link, (int) $request->input('report'), $annotation, $request->user());
        } catch (ValidationException $e) {
            return redirect()->to($link->url())->withErrors(['review' => collect($e->errors())->flatten()->first()]);
        }

        return redirect()->to($link->url())->with('shared_status', __('Apontamento removido.'));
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
