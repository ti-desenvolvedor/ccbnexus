<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-slate-100">Acesso do usuário</h1>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $user->name }} · {{ $user->email }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('users.index') }}" wire:navigate>
                    <x-ui.button variant="secondary">Voltar à lista</x-ui.button>
                </a>
                @can('update', $user)
                    <a href="{{ route('users.edit', $user) }}" wire:navigate>
                        <x-ui.button>Editar</x-ui.button>
                    </a>
                @endcan
            </div>
        </div>
    </x-slot>

    @can('view', $user)
        <livewire:users.user-access-preview :user="$user" :key="'user-access-'.$user->id" />
    @else
        <p class="text-sm text-rose-600">Sem permissão para ver este usuário.</p>
    @endcan
</x-app-layout>
