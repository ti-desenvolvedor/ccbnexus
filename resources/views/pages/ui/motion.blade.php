<x-app-layout>
    <x-slot name="header">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">{{ __('Animações da interface') }}</h1>
            <p class="mt-1 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                {{ __('Componentes x-motion prontos para usar nas telas. Cada um funciona com teclado e respeita a opção do sistema de reduzir movimento.') }}
            </p>
        </div>
    </x-slot>

    <livewire:ui.motion-showcase />
</x-app-layout>
