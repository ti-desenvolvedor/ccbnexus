<tr>
    @foreach ([0, 1, 2] as $slot)
        <td class="cell {{ $slot === 0 ? 'first' : '' }} {{ isset($row[$slot]) ? '' : 'empty' }}">
            @if (isset($row[$slot]))
                @php $e = $row[$slot]; @endphp
                <table>
                    <tr>
                        <td class="tile-cell">
                            <div class="tile">
                                <div class="tile-day">{{ $e['day'] }}</div>
                                <div class="tile-mon">{{ $e['month'] }}</div>
                            </div>
                        </td>
                        <td class="info">
                            <div class="when">{{ $e['weekday'] }} <span class="sep">·</span> {{ $e['time'] }}@if ($e['libras']) &nbsp;<span class="libras">{!! \App\Services\BaptismListDocumentBlocks::librasMarkerHtml() !!} Libras</span>@endif</div>
                            <div class="place">{{ $e['place'] }}</div>
                            @if ($e['area'] !== '')
                                <div class="area">{{ $e['area'] }}</div>
                            @endif
                            @if ($e['attendant'] !== '')
                                <div class="att">Atende: <b>{{ $e['attendant'] }}</b></div>
                            @endif
                        </td>
                    </tr>
                </table>
            @endif
        </td>
    @endforeach
</tr>
