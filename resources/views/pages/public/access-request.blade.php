<x-guest-layout>
    <div class="mb-6 text-center">
        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">{{ __('Pedido de acesso') }}</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
            {{ __('Preencha regional, administração, departamento, quem autoriza e uma mensagem. A secretaria analisa o pedido.') }}
        </p>
    </div>
    <livewire:public.access-request-form />
</x-guest-layout>
