@php
    $columns = max(1, min($columns, count($cells)));
    $rows = array_chunk($cells, $columns);
    $slots = range(0, $columns - 1);
@endphp
@foreach ($rows as $index => $row)
    @if ($index === 0)
        <div class="keep">
            @if ($heading)
                <table class="section-head"><tr><td><h2>{{ $heading }}</h2></td></tr></table>
            @endif
    @endif
    @if ($index <= 1)
        <table class="grid {{ [1 => 'one', 2 => 'two', 3 => 'three'][$columns] }}">
    @endif
        <tr>
            @foreach ($slots as $slot)
                <td class="cell {{ $slot === 0 ? 'first' : '' }} {{ isset($row[$slot]) ? '' : 'empty' }}">
                    @if (isset($row[$slot]))
                        @php $cell = $row[$slot]; @endphp
                        @if ($cell['title'] !== '')
                            <p class="item-title">{{ $cell['title'] }}</p>
                        @endif
                        @if ($cell['meta'] !== '')
                            <p class="item-meta">{{ $cell['meta'] }}</p>
                        @endif
                        @foreach ($cell['parts'] as $part)
                            <div class="item-body">@include('reports.baptism-list.partials.destaque-part', ['part' => $part])</div>
                        @endforeach
                    @endif
                </td>
            @endforeach
        </tr>
    @if ($index === 0)
        </table>
        </div>
    @elseif ($index === count($rows) - 1)
        </table>
    @endif
@endforeach
