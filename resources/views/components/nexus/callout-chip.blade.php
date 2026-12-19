@props(['label', 'value' => null])

<span {{ $attributes->merge(['class' => 'nexus-callout-chip']) }}>
    <span>{{ $label }}</span>
    @if (filled($value))
        <strong>{{ $value }}</strong>
    @endif
</span>
