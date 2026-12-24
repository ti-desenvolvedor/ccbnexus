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

@php($notes = collect($review['annotations']))
@if ($notes->isNotEmpty())
    <aside id="shared-notes" class="shared-notes" aria-labelledby="shared-notes-title" hidden>
        <header class="shared-notes__head">
            <div>
                <h2 id="shared-notes-title" class="shared-notes__title">{{ __('Ajustes apontados') }}</h2>
                <p class="shared-notes__sub">
                    {{ trans_choice('{0} nenhum em aberto|{1} 1 em aberto|[2,*] :count em aberto', $notes->where('resolved', false)->count(), ['count' => $notes->where('resolved', false)->count()]) }}
                    · {{ trans_choice('{0} nenhum resolvido|{1} 1 resolvido|[2,*] :count resolvidos', $notes->where('resolved', true)->count(), ['count' => $notes->where('resolved', true)->count()]) }}
                </p>
            </div>
            <button type="button" data-close-notes class="shared-notes__close" aria-label="{{ __('Fechar lista de ajustes') }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </header>
        <ol class="shared-notes__list">
            @foreach ($notes as $note)
                <li
                    id="shared-note-{{ $note['id'] }}"
                    class="shared-note{{ $note['resolved'] ? ' shared-note--resolved' : '' }}"
                    data-note
                    data-number="{{ $note['number'] }}"
                    data-page="{{ $note['page'] }}"
                    data-x="{{ $note['x'] }}"
                    data-y="{{ $note['y'] }}"
                    data-resolved="{{ $note['resolved'] ? '1' : '0' }}"
                >
                    <button type="button" class="shared-note__locate" data-locate aria-label="{{ __('Mostrar o ponto :n na folha', ['n' => $note['number']]) }}">
                        <span class="shared-note__num">{{ $note['number'] }}</span>
                    </button>
                    <div class="shared-note__main">
                        <p class="shared-note__meta">
                            {{ __('Pág. :page', ['page' => $note['page'] + 1]) }}@if ($note['section_title']) · {{ $note['section_title'] }}@endif
                        </p>
                        <p class="shared-note__body">{{ $note['body'] }}</p>
                        <p class="shared-note__by">
                            {{ $note['author'] }} · {{ $note['at'] }}
                            @if ($note['resolved'])
                                · <span class="shared-note__ok">{{ $note['resolver'] ? __('resolvido por :name', ['name' => $note['resolver']]) : __('resolvido') }}</span>
                            @endif
                        </p>
                        @if ($review['canResolve'] || (! $note['resolved'] && $review['userId'] !== null && $note['author_id'] === $review['userId']))
                            <div class="shared-note__actions">
                                @if ($review['canResolve'])
                                    <form method="POST" action="{{ route('baptism-list.shared.annotation.resolve', [$link->token, $note['id']]) }}">
                                        @csrf
                                        <input type="hidden" name="report" value="{{ $report->id }}">
                                        <input type="hidden" name="resolved" value="{{ $note['resolved'] ? '0' : '1' }}">
                                        <button type="submit" class="shared-note__btn{{ $note['resolved'] ? '' : ' shared-note__btn--ok' }}">
                                            {{ $note['resolved'] ? __('Reabrir') : __('Marcar resolvido') }}
                                        </button>
                                    </form>
                                @endif
                                @if (! $note['resolved'] && $review['userId'] !== null && $note['author_id'] === $review['userId'])
                                    <form method="POST" action="{{ route('baptism-list.shared.annotation.remove', [$link->token, $note['id']]) }}">
                                        @csrf
                                        <input type="hidden" name="report" value="{{ $report->id }}">
                                        <button type="submit" class="shared-note__btn shared-note__btn--danger">{{ __('Remover') }}</button>
                                    </form>
                                @endif
                            </div>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
    </aside>
@endif

@if ($review['canAnnotate'])
    <dialog id="shared-dialog-annotate" class="shared-modal" aria-labelledby="shared-dialog-annotate-title" @if ($errors->has('annotation')) data-reopen @endif>
        <form method="POST" action="{{ route('baptism-list.shared.annotate', $link->token) }}">
            @csrf
            <input type="hidden" name="report" value="{{ $report->id }}">
            <input type="hidden" name="page" value="{{ old('page') }}">
            <input type="hidden" name="x" value="{{ old('x') }}">
            <input type="hidden" name="y" value="{{ old('y') }}">
            <input type="hidden" name="section" value="{{ old('section') }}">
            <div class="shared-modal__body">
                <span class="shared-modal__icon shared-modal__icon--note" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="2" stroke-linejoin="round" d="M12 21s-6.5-5.6-6.5-11a6.5 6.5 0 0113 0c0 5.4-6.5 11-6.5 11z"/><circle cx="12" cy="10" r="2.2" stroke-width="2"/></svg>
                </span>
                <div class="shared-modal__grow">
                    <h2 id="shared-dialog-annotate-title" class="shared-modal__title">{{ $review['isDraft'] ? __('Apontar ajuste') : __('Reportar ajuste') }}</h2>
                    <p class="shared-modal__text" data-annotate-where>{{ __('No ponto marcado da folha.') }}</p>
                    @if ($review['mode'] === \App\Services\BaptismListSharedReview::MODE_GUEST)
                        <label for="shared-annotate-name" class="shared-modal__label">{{ __('Seu nome') }}</label>
                        <input id="shared-annotate-name" name="guest_name" type="text" required minlength="2" maxlength="80" autocomplete="name" class="shared-modal__textarea shared-modal__input" value="{{ old('guest_name', session('shared_guest_name')) }}" placeholder="{{ __('Ex.: Maria Silva') }}">
                    @endif
                    <label for="shared-annotate-body" class="shared-modal__label">{{ __('O que precisa ser ajustado ou corrigido') }}</label>
                    <textarea id="shared-annotate-body" name="body" rows="4" maxlength="500" required minlength="3" class="shared-modal__textarea" placeholder="{{ __('Ex.: O horário do batismo de 12/01 é 09:30, não 10:00.') }}">{{ old('body') }}</textarea>
                    <p class="shared-modal__counter"><span data-counter>0</span>/500</p>
                </div>
            </div>
            <div class="shared-modal__footer">
                <button type="button" data-close-dialog class="shared-modal__btn shared-modal__btn--cancel">{{ __('Cancelar') }}</button>
                <button type="submit" class="shared-modal__btn shared-modal__btn--approve">{{ __('Salvar apontamento') }}</button>
            </div>
        </form>
    </dialog>
@endif

@if ($review['canCheck'] && ! $review['checkedByMe'])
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

@if ($review['canApprove'])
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
                    @php($openCount = $notes->where('resolved', false)->count())
                    @if ($openCount > 0)
                        <p class="shared-modal__warn" role="note">
                            {{ trans_choice('{1} Ainda há 1 ajuste apontado em aberto.|[2,*] Ainda há :count ajustes apontados em aberto.', $openCount, ['count' => $openCount]) }}
                        </p>
                    @endif
                </div>
            </div>
            <div class="shared-modal__footer">
                <button type="button" data-close-dialog class="shared-modal__btn shared-modal__btn--cancel">{{ __('Cancelar') }}</button>
                <button type="submit" class="shared-modal__btn shared-modal__btn--approve" autofocus>{{ __('Aprovar publicação') }}</button>
            </div>
        </form>
    </dialog>
@endif
