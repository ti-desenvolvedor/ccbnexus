@php($mode = $review['mode'])
@php($revisionLabel = 'R'.sprintf('%02d', $report->revision))
</div>
</main>

<footer class="shared-footer">
    <p>© {{ now()->year }} CCBNexus <span aria-hidden="true">|</span> {{ __('Todos os direitos reservados.') }} {{ __('Desenvolvido por') }} <a href="https://tinexus.com.br" target="_blank" rel="noopener">Thomas Gonçalves</a></p>
</footer>

<nav class="shared-zoom" aria-label="{{ __('Zoom') }}">
    <button type="button" id="shared-zoom-out" aria-label="{{ __('Diminuir zoom') }}" title="{{ __('Diminuir (Ctrl −)') }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 12h12"/></svg>
    </button>
    <button type="button" id="shared-zoom-level" class="shared-zoom__level" aria-label="{{ __('Voltar a 100%') }}" title="{{ __('Voltar a 100% (Ctrl 0)') }}">100%</button>
    <button type="button" id="shared-zoom-in" aria-label="{{ __('Aumentar zoom') }}" title="{{ __('Aumentar (Ctrl +)') }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M12 6v12M6 12h12"/></svg>
    </button>
    <span class="shared-zoom__sep" aria-hidden="true"></span>
    <button type="button" id="shared-zoom-fit" aria-label="{{ __('Ajustar à largura da tela') }}" title="{{ __('Ajustar à largura') }}">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M4 12h16M7 9l-3 3 3 3M17 9l3 3-3 3"/></svg>
    </button>
</nav>

@if ($mode === \App\Services\BaptismListSharedReview::MODE_REVIEWER && ! $review['checkedByMe'])
    <dialog id="shared-dialog-check" class="shared-modal" aria-labelledby="shared-dialog-check-title">
        <form method="POST" action="{{ route('baptism-list.shared.check', $link->token) }}">
            @csrf
            <input type="hidden" name="report" value="{{ $report->id }}">
            <div class="shared-modal__body">
                <span class="shared-modal__icon shared-modal__icon--check" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                </span>
                <div>
                    <h2 id="shared-dialog-check-title" class="shared-modal__title">{{ __('Marcar como conferido?') }}</h2>
                    <p class="shared-modal__text">
                        {{ __('Seu nome e a hora ficam registrados como conferência da') }}
                        <strong>{{ $revisionLabel }}</strong>
                        {{ __('da lista de :date.', ['date' => $report->issue_date->format('d/m/Y')]) }}
                    </p>
                </div>
            </div>
            <div class="shared-modal__footer">
                <button type="button" data-close-dialog class="shared-modal__btn shared-modal__btn--cancel">{{ __('Cancelar') }}</button>
                <button type="submit" class="shared-modal__btn shared-modal__btn--check" autofocus>{{ __('Confirmar conferência') }}</button>
            </div>
        </form>
    </dialog>
@endif

@if ($mode === \App\Services\BaptismListSharedReview::MODE_REVIEWER && $review['canApprove'])
    <dialog id="shared-dialog-approve" class="shared-modal" aria-labelledby="shared-dialog-approve-title">
        <form method="POST" action="{{ route('baptism-list.shared.approve', $link->token) }}">
            @csrf
            <input type="hidden" name="report" value="{{ $report->id }}">
            <div class="shared-modal__body">
                <span class="shared-modal__icon shared-modal__icon--approve" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"><circle cx="12" cy="12" r="8" stroke-width="2"/><path stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.2 2.2 4.8-5"/></svg>
                </span>
                <div>
                    <h2 id="shared-dialog-approve-title" class="shared-modal__title">{{ __('Aprovar a publicação?') }}</h2>
                    <p class="shared-modal__text">
                        {{ __('A') }} <strong>{{ $revisionLabel }}</strong>
                        {{ __('passa a ser a versão validada da lista de :date. Quem tiver o link da versão aprovada passa a vê-la.', ['date' => $report->issue_date->format('d/m/Y')]) }}
                    </p>
                </div>
            </div>
            <div class="shared-modal__footer">
                <button type="button" data-close-dialog class="shared-modal__btn shared-modal__btn--cancel">{{ __('Cancelar') }}</button>
                <button type="submit" class="shared-modal__btn shared-modal__btn--approve" autofocus>{{ __('Aprovar publicação') }}</button>
            </div>
        </form>
    </dialog>
@endif
