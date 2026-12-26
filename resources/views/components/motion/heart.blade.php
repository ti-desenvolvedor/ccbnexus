@props([
    'action' => null,
    'active' => false,
    'label' => 'Favoritar',
])

<button
    {{ $attributes->merge(['type' => 'button', 'class' => 'nx-heart relative inline-grid h-11 w-11 place-items-center rounded-full text-slate-400 hover:bg-rose-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-rose-500 dark:text-slate-500 dark:hover:bg-rose-950/30']) }}
    x-data="nxHeart({ active: @js((bool) $active), action: @js($action) })"
    x-on:click="toggle()"
    x-bind:aria-pressed="on"
    aria-pressed="{{ $active ? 'true' : 'false' }}"
    aria-label="{{ $label }}"
>
    <span class="nx-heart-ring" aria-hidden="true"></span>
    @foreach ([0, 60, 120, 180, 240, 300] as $angle)
        <span class="nx-heart-dot" style="--a: {{ $angle }}deg" aria-hidden="true"></span>
    @endforeach
    <svg class="nx-heart-icon h-6 w-6" x-bind:class="on ? 'text-rose-500' : ''" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true" x-bind:fill="on ? 'currentColor' : 'none'" fill="{{ $active ? 'currentColor' : 'none' }}">
        <path d="M12 20.25s-7.5-4.6-7.5-10.1A4.15 4.15 0 0 1 12 7.6a4.15 4.15 0 0 1 7.5 2.55c0 5.5-7.5 10.1-7.5 10.1Z" />
    </svg>
</button>
