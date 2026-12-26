@if (! empty($boxed))
    <div class="story">
@endif
@if ($part['kind'] === 'html')
    <div>{!! $part['html'] !!}</div>
@elseif ($part['kind'] === 'list')
    @if (($part['lead_html'] ?? '') !== '')
        <div>{!! $part['lead_html'] !!}</div>
    @elseif (($part['lead'] ?? '') !== '')
        <p>{{ $part['lead'] }}</p>
    @endif
    <ul>
        @foreach ($part['items'] as $line)
            <li>{{ $line }}</li>
        @endforeach
    </ul>
@else
    <p>{{ $part['text'] }}</p>
@endif
@if (! empty($boxed))
    </div>
@endif
