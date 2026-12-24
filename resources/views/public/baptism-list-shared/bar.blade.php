@php($mode = $review['mode'])
<header class="shared-bar" role="banner">
    <div class="shared-bar__row">
        <div class="shared-bar__brand">
            <span class="shared-bar__mark" aria-hidden="true">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="1.8" stroke-linejoin="round" d="M7 3.5h7l4 4v13H7z"/><path stroke-width="1.8" stroke-linejoin="round" d="M14 3.5v4h4"/><path stroke-width="1.8" stroke-linecap="round" d="M10 12h5M10 15.5h5"/></svg>
            </span>
            <div>
                <p class="shared-bar__title">
                    {{ __('Lista de Batismos e Diversos') }} · {{ $report->regional?->name }}
                    @if ($approved)
                        <span class="shared-bar__chip shared-bar__chip--ok">{{ __('Aprovada') }}</span>
                    @else
                        <span class="shared-bar__chip shared-bar__chip--draft">{{ __('Prévia para revisão') }}</span>
                    @endif
                </p>
                <p class="shared-bar__meta">
                    {{ __('Lista de :date', ['date' => $report->issue_date->format('d/m/Y')]) }}
                    · R{{ sprintf('%02d', $report->revision) }}
                    @if ($approvedAtLabel)
                        · {{ __('aprovada em :at', ['at' => $approvedAtLabel]) }}
                    @endif
                    @if ($review['isDraft'])
                        · {{ trans_choice('{0} nenhuma conferência|{1} 1 conferência|[2,*] :count conferências', $review['checks'], ['count' => $review['checks']]) }}
                    @endif
                    · {{ __('Link válido até :at', ['at' => $expiresLabel]) }}
                </p>
            </div>
        </div>

        <div class="shared-bar__actions">
                @php($openNotes = collect($review['annotations'])->where('resolved', false)->count())
                @php($annotateLabel = $review['isDraft'] ? __('Apontar ajuste') : __('Reportar ajuste'))
                @if ($review['canAnnotate'])
                    <button type="button" id="shared-annotate-toggle" aria-pressed="false" aria-label="{{ $annotateLabel }}" title="{{ $annotateLabel }}" class="shared-bar__btn shared-bar__btn--ghost shared-bar__btn--compact">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linejoin="round" d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0113 0c0 5.4-6.5 11-6.5 11z"/><path stroke-width="2" stroke-linecap="round" d="M12 7.5v5M9.5 10h5"/></svg>
                        <span class="shared-bar__label" data-annotate-label>{{ $annotateLabel }}</span>
                    </button>
                @endif
                @if ($review['annotations'] !== [])
                    <button type="button" id="shared-notes-toggle" aria-expanded="false" aria-controls="shared-notes" aria-label="{{ __('Ajustes') }}" title="{{ __('Ajustes') }}" class="shared-bar__btn shared-bar__btn--ghost shared-bar__btn--compact">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M8 6h12M8 12h12M8 18h12M4 6h.01M4 12h.01M4 18h.01"/></svg>
                        <span class="shared-bar__label">{{ __('Ajustes') }}</span>
                        @if ($openNotes > 0)
                            <span class="shared-bar__count" aria-label="{{ trans_choice('{1} 1 em aberto|[2,*] :count em aberto', $openNotes, ['count' => $openNotes]) }}">{{ $openNotes }}</span>
                        @else
                            <span class="shared-bar__count shared-bar__count--done" aria-label="{{ __('todos resolvidos') }}"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="3" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></span>
                        @endif
                    </button>
                @endif
                @if ($mode === \App\Services\BaptismListSharedReview::MODE_GUEST && $review['isDraft'])
                    <a href="{{ route('baptism-list.shared.login', $link->token) }}" class="shared-bar__btn shared-bar__btn--ghost">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M14 4h4a2 2 0 012 2v12a2 2 0 01-2 2h-4M10 16l4-4-4-4M14 12H4"/></svg>
                        <span class="shared-bar__label">{{ __('Entrar para conferir') }}</span>
                    </a>
                @endif
                @if ($review['checkedByMe'])
                    <span class="shared-bar__chip shared-bar__chip--ok shared-bar__chip--lg">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        {{ __('Conferido por você') }}
                    </span>
                @elseif ($review['canCheck'])
                    <button type="button" data-open-dialog="shared-dialog-check" aria-haspopup="dialog" class="shared-bar__btn shared-bar__btn--check">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        {{ __('Marcar como conferido') }}
                    </button>
                @endif
                @if ($review['canApprove'])
                    <button type="button" data-open-dialog="shared-dialog-approve" aria-haspopup="dialog" class="shared-bar__btn shared-bar__btn--approve">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="8" stroke-width="2"/><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.2 2.2 4.8-5"/></svg>
                        {{ __('Aprovar publicação') }}
                    </button>
                @endif
            <button type="button" id="shared-print" aria-label="{{ __('Imprimir') }}" title="{{ __('Imprimir') }}" class="shared-bar__btn shared-bar__btn--print shared-bar__btn--compact">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a1 1 0 01-1-1v-6a2 2 0 012-2h14a2 2 0 012 2v6a1 1 0 01-1 1h-2"/><path stroke-width="2" stroke-linejoin="round" d="M6 14h12v7H6z"/></svg>
                <span class="shared-bar__label">{{ __('Imprimir') }}</span>
            </button>
        </div>
    </div>

    @if (session('shared_status'))
        <p class="shared-bar__flash shared-bar__flash--ok" role="status">{{ session('shared_status') }}</p>
    @endif
    @error('review')
        <p class="shared-bar__flash shared-bar__flash--error" role="alert">{{ $message }}</p>
    @enderror
    @error('annotation')
        <p class="shared-bar__flash shared-bar__flash--error" role="alert">{{ $message }}</p>
    @enderror
    <p class="shared-bar__hint" id="shared-annotate-hint" hidden>
        {{ __('Clique no ponto da folha onde está o ajuste. Esc para sair.') }}
    </p>
</header>
<main class="shared-stage" id="shared-stage" aria-label="{{ __('Folhas da lista') }}">
<div class="shared-canvas">
