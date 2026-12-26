@once
    <svg width="0" height="0" class="absolute" aria-hidden="true" focusable="false">
        <filter id="nx-liquid" x="0" y="0" width="100%" height="100%" color-interpolation-filters="sRGB">
            <feTurbulence type="fractalNoise" baseFrequency="0.008 0.014" numOctaves="2" seed="7" result="noise" />
            <feGaussianBlur in="noise" stdDeviation="2" result="soft" />
            <feDisplacementMap in="SourceGraphic" in2="soft" scale="36" xChannelSelector="R" yChannelSelector="G" />
        </filter>
    </svg>
@endonce

@php($asLink = $attributes->has('href'))

<{{ $asLink ? 'a' : 'button' }}
    {{ $attributes->merge(array_filter([
        'type' => $asLink ? null : 'button',
        'class' => 'nx-glass inline-flex min-h-11 items-center justify-center gap-2 rounded-full px-6 text-sm font-semibold focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80',
    ])) }}
    x-data="nxGlass()"
    x-bind:class="{ 'is-liquid': liquid }"
    x-on:pointermove="track($event)"
>
    {{ $slot }}
</{{ $asLink ? 'a' : 'button' }}>
