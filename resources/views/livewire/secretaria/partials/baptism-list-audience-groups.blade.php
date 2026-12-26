{{-- Secção com públicos diferentes: um texto por grupo, com as datas que saem debaixo dele. --}}
<ul class="space-y-2">
    @foreach ($groups as $group)
        @php
            $dates = $group['items']
                ->map(fn ($item) => trim(($item->payload['date'] ?? '').' '.($item->payload['time'] ?? '')))
                ->filter()
                ->implode(', ');
        @endphp
        <li class="rounded-lg border border-slate-200 px-3 py-2 dark:border-slate-700">
            @if ($group['intro'])
                <div class="text-sm leading-relaxed text-slate-700 dark:text-slate-200 [&_b]:font-bold [&_em]:italic [&_i]:italic [&_ol]:list-decimal [&_ol]:pl-5 [&_strong]:font-bold [&_u]:underline [&_ul]:my-1 [&_ul]:list-disc [&_ul]:pl-5">{!! \App\Support\SimpleRichText::toHtml($group['intro']) !!}</div>
            @else
                <p class="text-sm leading-relaxed text-slate-700 dark:text-slate-200">{{ __('Sem descrição: a linha não aparece.') }}</p>
            @endif
            @if ($dates !== '')
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $dates }}</p>
            @endif
        </li>
    @endforeach
</ul>
