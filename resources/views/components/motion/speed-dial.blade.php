@props([
    'actions' => [],
    'label' => 'Ações rápidas',
    'fixed' => false,
])

@php($menuId = 'nx-dial-'.\Illuminate\Support\Str::random(6))

<div
    {{ $attributes->class([
        'nx-dial flex flex-col items-end gap-3',
        'fixed bottom-6 right-6 z-40' => $fixed,
        'relative' => ! $fixed,
    ]) }}
    x-data="nxSpeedDial()"
    x-bind:class="{ 'is-open': open }"
    x-on:keydown.escape="close()"
    x-on:click.outside="close(false)"
>
    <div id="{{ $menuId }}" x-ref="menu" class="flex flex-col items-end gap-2" x-bind:inert="!open" inert>
        @foreach (array_reverse(array_values($actions), true) as $index => $item)
            @php($tag = ! empty($item['href']) ? 'a' : 'button')
            <{{ $tag }}
                @if ($tag === 'a') href="{{ $item['href'] }}" @else type="button" @endif
                @if (! empty($item['action'])) x-on:click="close(false); $wire.$call(@js($item['action']))" @endif
                class="nx-dial-item group inline-flex min-h-11 items-center gap-3 focus:outline-none"
                style="--i: {{ $index }}"
            >
                <span class="rounded-lg bg-slate-900 px-2.5 py-1.5 text-xs font-semibold text-white shadow-md group-focus-visible:ring-2 group-focus-visible:ring-primary-500 dark:bg-slate-100 dark:text-slate-900">{{ $item['label'] }}</span>
                <span class="grid h-11 w-11 place-items-center rounded-full bg-white text-primary-700 shadow-md ring-1 ring-slate-200 group-hover:bg-primary-50 dark:bg-slate-900 dark:text-primary-300 dark:ring-slate-700">
                    @if (! empty($item['icon']))
                        <x-nexus.glyph :name="$item['icon']" class="h-5 w-5" />
                    @else
                        <span class="h-2 w-2 rounded-full bg-current" aria-hidden="true"></span>
                    @endif
                </span>
            </{{ $tag }}>
        @endforeach
    </div>

    <button
        type="button"
        x-ref="trigger"
        x-on:click="toggle()"
        x-bind:aria-expanded="open"
        aria-expanded="false"
        aria-controls="{{ $menuId }}"
        aria-label="{{ $label }}"
        class="grid h-14 w-14 place-items-center rounded-full bg-primary-600 text-white shadow-[0_8px_20px_-6px_rgb(15_23_42/0.45)] hover:bg-primary-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-950"
    >
        <svg class="nx-dial-plus h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
            <path d="M12 5v14M5 12h14" />
        </svg>
    </button>
</div>
