<section aria-labelledby="preview-heading" class="space-y-4">
    <div class="text-center">
        <h2 id="preview-heading" class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Visualização da lista') }}</h2>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
            R{{ sprintf('%02d', $report->revision) }} · {{ __('só o que está visível, já paginado como no PDF e no Word.') }}
        </p>
    </div>

    @if ($report->items->where('is_visible', true)->isEmpty())
        <x-nexus.empty-state title="{{ __('Nada visível') }}" description="{{ __('Volte à listagem e mostre os itens que devem sair no boletim.') }}" />
    @else
        @include('livewire.secretaria.partials.baptism-list-sheet', ['sheetHeight' => 'h-[calc(100vh-8rem)] min-h-[32rem]'])
    @endif

    @include('livewire.secretaria.partials.baptism-list-annotations')

    <div class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-950" data-tour="baptism-closing-note">
        @include('livewire.secretaria.partials.baptism-list-closing-note')
    </div>
</section>
