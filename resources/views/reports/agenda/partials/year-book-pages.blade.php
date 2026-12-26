@foreach ($pages as $page)
    @php
        $isCover = in_array($page['kind'], ['cover', 'end-cover'], true);
    @endphp
    <div class="sheet {{ $isCover ? 'sheet--cover' : 'sheet--inner' }} {{ $loop->first ? '' : 'break' }}">
        @if ($page['kind'] === 'cover')
            @include('reports.agenda.partials.year-book-cover', ['closing' => false])
        @elseif ($page['kind'] === 'end-cover')
            @include('reports.agenda.partials.year-book-cover', ['closing' => true])
        @else
            <table class="page">
                <tr>
                    <td class="page-body">
                        @if ($page['kind'] === 'index')
                            @include('reports.agenda.partials.year-book-heading', ['title' => 'Índice', 'continued' => false])
                            <table class="index">
                                @foreach ($page['entries'] as $entry)
                                    <tr class="{{ $loop->first ? 'lead' : '' }}">
                                        <td class="name">{{ $entry['label'] }}</td>
                                        <td class="detail">{{ $entry['detail'] }}</td>
                                        <td class="page">{{ $entry['page'] }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        @elseif ($page['kind'] === 'listing')
                            @include('reports.agenda.partials.year-book-heading', ['title' => 'Listagem geral', 'continued' => $page['continued']])
                            @if (! $page['continued'])
                                <p class="listing-lead">Cada evento aparece uma vez, com os meses em que acontece.</p>
                            @endif
                            @if ($page['rows'] === [])
                                <p class="empty">Nenhum compromisso neste ano.</p>
                            @else
                                <table class="listing">
                                    <thead>
                                        <tr>
                                            <th>Evento</th>
                                            <th class="months">Meses</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($page['rows'] as $row)
                                            @if ($row['kind'] === 'band')
                                                <tr class="band"><td colspan="2">{{ $row['label'] }}</td></tr>
                                            @else
                                                <tr class="{{ ! empty($row['color']) ? 'c-'.$row['color'] : '' }}">
                                                    <td>
                                                        <div class="title">{{ $row['title'] }}@if (($markRegional ?? false) && ! empty($row['regional'])) <span class="tag">Regional</span>@endif</div>
                                                        @if (($row['meta'] ?? '') !== '')
                                                            <div class="meta">{{ $row['meta'] }}</div>
                                                        @endif
                                                    </td>
                                                    <td class="months">{{ $row['months'] }}</td>
                                                </tr>
                                            @endif
                                        @endforeach
                                    </tbody>
                                </table>
                            @endif
                        @elseif ($page['kind'] === 'notes')
                            @include('reports.agenda.partials.year-book-heading', ['title' => 'Anotações', 'continued' => false])
                            <table class="notes">
                                @for ($line = 0; $line < 24; $line++)
                                    <tr><td>&nbsp;</td></tr>
                                @endfor
                            </table>
                        @else
                            @include('reports.agenda.partials.year-book-heading', ['title' => $page['name'], 'continued' => $page['continued']])
                            @if ($page['calendar'] !== [])
                                <table class="cal">
                                    <thead>
                                        <tr>
                                            <th>Seg</th><th>Ter</th><th>Qua</th><th>Qui</th><th>Sex</th><th>Sáb</th><th>Dom</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($page['calendar'] as $week)
                                            <tr>
                                                @foreach ($week as $day)
                                                    @php
                                                        $marks = $day['inMonth'] ? trim(($day['busy'] ? 'busy ' : '').(($day['holiday'] ?? false) ? 'holiday ' : '').($day['busy'] && ! empty($day['color']) ? 'c-'.$day['color'] : '')) : '';
                                                    @endphp
                                                    <td>@if (! $day['inMonth'])&nbsp;@elseif ($marks !== '')<span class="mark {{ $marks }}">{{ $day['day'] }}</span>@else{{ $day['day'] }}@endif</td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                                @php
                                    $legendDays = collect($page['calendar'])->flatten(1)->filter(fn ($day) => $day['inMonth']);
                                    $legendItems = [];
                                    if ($legendDays->contains(fn ($day) => $day['busy'] && empty($day['color']))) {
                                        $legendItems[] = ['busy', 'Dia com compromisso'];
                                    }
                                    foreach (\App\Services\Agenda\AgendaReportColors::keys() as $colorKey) {
                                        if ($legendDays->contains(fn ($day) => $day['busy'] && ($day['color'] ?? null) === $colorKey)) {
                                            $legendItems[] = ['busy c-'.$colorKey, $colorLegends[$colorKey] ?? \App\Services\Agenda\AgendaReportColors::defaultLegend($colorKey)];
                                        }
                                    }
                                    if ($legendDays->contains(fn ($day) => $day['holiday'] ?? false)) {
                                        $legendItems[] = ['holiday', 'Feriado, Enem ou eleição (fora da lista)'];
                                    }
                                    if ($legendDays->contains(fn ($day) => $day['busy'] && ($day['holiday'] ?? false))) {
                                        $legendItems[] = ['busy holiday', 'Compromisso em feriado'];
                                    }
                                @endphp
                                @if (($page['showLegend'] ?? true) && $legendItems !== [])
                                    <table class="legend">
                                        @foreach (array_chunk($legendItems, count($legendItems) > 3 ? 2 : 3) as $legendRow)
                                            <tr>
                                                @foreach ($legendRow as [$legendClass, $legendLabel])
                                                    <td class="swatch"><span class="mark {{ $legendClass }}">&nbsp;</span></td>
                                                    <td>{{ $legendLabel }}</td>
                                                @endforeach
                                            </tr>
                                        @endforeach
                                    </table>
                                @endif
                            @endif
                            @if ($page['empty'])
                                <p class="empty">Nenhum compromisso neste mês.</p>
                            @else
                                @foreach ($page['rows'] as $row)
                                    @if ($row['kind'] === 'day')
                                        <div class="day-name">{{ $row['label'] }}</div>
                                    @else
                                        <table class="entry {{ ! empty($row['color']) ? 'c-'.$row['color'] : '' }}">
                                            <tr>
                                                <td class="when">{{ $row['time'] }}</td>
                                                <td>
                                                    <div class="what">{{ $row['title'] }}@if (! empty($row['status'])) · {{ $row['status'] }}@endif @if (($markRegional ?? false) && ! empty($row['regional']))<span class="tag">Regional</span>@endif</div>
                                                    <div class="where">{{ $row['type'] }} · {{ $row['place'] }}@if (($row['attendant'] ?? '—') !== '—') · {{ $row['attendant'] }}@endif</div>
                                                </td>
                                            </tr>
                                        </table>
                                    @endif
                                @endforeach
                            @endif
                        @endif
                    </td>
                </tr>
                <tr>
                    <td class="page-foot">
                        @include('reports.agenda.partials.year-book-footer', ['page' => $page])
                    </td>
                </tr>
            </table>
        @endif
    </div>
@endforeach
