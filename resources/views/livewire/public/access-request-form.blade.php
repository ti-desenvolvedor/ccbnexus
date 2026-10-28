<div>
    @if (session('status'))
        <x-nexus.alert tone="success" class="mb-4">{{ session('status') }}</x-nexus.alert>
    @endif

    <form wire:submit="submit" data-progress="marked" class="space-y-6">
        <x-nexus.form-progress />

        <section aria-labelledby="access-identity-heading" class="space-y-4">
            <h2 id="access-identity-heading" class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Os seus dados') }}</h2>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div class="md:col-span-2 lg:col-span-1">
                    <x-input-label for="name" :value="__('Nome *')" />
                    <x-text-input wire:model="name" id="name" data-progress-field class="mt-1 block w-full min-h-[44px]" autocomplete="name" />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="email" :value="__('Email *')" />
                    <x-text-input wire:model="email" id="email" type="email" data-progress-field class="mt-1 block w-full min-h-[44px]" autocomplete="email" />
                    <x-input-error :messages="$errors->get('email')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="phone" :value="__('Telefone (opcional)')" />
                    <x-text-input wire:model="phone" id="phone" type="tel" class="mt-1 block w-full min-h-[44px]" placeholder="(11) 99999-9999" autocomplete="tel" />
                    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
                </div>
            </div>
        </section>

        <section aria-labelledby="access-org-heading" class="space-y-4 border-t border-slate-200 pt-6 dark:border-slate-700">
            <div>
                <h2 id="access-org-heading" class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Onde solicita o acesso') }}</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Indique a regional, a administração (se souber) e o departamento em que colabora.') }}</p>
            </div>
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <div>
                    <x-input-label for="regional_id" :value="__('Regional *')" />
                    <x-nexus.searchable-select
                        id="regional_id"
                        wire:model.live="regional_id"
                        data-progress-field
                        class="mt-1"
                        empty-label="{{ __('Selecione a regional') }}"
                        search-placeholder="{{ __('Buscar regional...') }}"
                        :options="$regionals"
                    />
                    <x-input-error :messages="$errors->get('regional_id')" class="mt-2" />
                </div>
                <div>
                    <x-input-label for="administration_id" :value="__('Administração')" />
                    <x-nexus.searchable-select
                        id="administration_id"
                        wire:model="administration_id"
                        class="mt-1"
                        empty-label="{{ __('Selecione a administração (opcional)') }}"
                        search-placeholder="{{ __('Buscar administração...') }}"
                        :options="$administrations"
                        :disabled="! $regional_id"
                    />
                    @unless ($regional_id)
                        <p class="mt-1 text-xs text-slate-500">{{ __('Escolha a regional primeiro.') }}</p>
                    @endunless
                    <x-input-error :messages="$errors->get('administration_id')" class="mt-2" />
                </div>
                @if ($departments->isNotEmpty())
                    <div>
                        <x-input-label for="public_department_id" :value="__('Departamento (catálogo)')" />
                        <x-nexus.searchable-select
                            id="public_department_id"
                            wire:model.live="public_department_id"
                            class="mt-1"
                            empty-label="{{ __('Selecione o departamento') }}"
                            search-placeholder="{{ __('Buscar departamento...') }}"
                            :options="$departments"
                            :disabled="! $regional_id"
                        />
                        <x-input-error :messages="$errors->get('public_department_id')" class="mt-2" />
                    </div>
                @endif
                <div class="{{ $departments->isNotEmpty() ? '' : 'md:col-span-2' }}">
                    <x-input-label for="department_name" :value="__('Departamento *')" />
                    <x-text-input
                        wire:model="department_name"
                        id="department_name"
                        data-progress-field
                        class="mt-1 block w-full min-h-[44px]"
                        placeholder="{{ __('Ex.: Secretaria, Tesouraria, Música…') }}"
                    />
                    <p class="mt-1 text-xs text-slate-500">{{ __('Escreva o departamento ou escolha no catálogo quando disponível.') }}</p>
                    <x-input-error :messages="$errors->get('department_name')" class="mt-2" />
                </div>
            </div>
        </section>

        <section aria-labelledby="access-auth-heading" class="space-y-4 border-t border-slate-200 pt-6 dark:border-slate-700">
            <div>
                <h2 id="access-auth-heading" class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Quem autoriza') }}</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __('Nome da pessoa que autoriza o seu pedido na regional ou administração.') }}</p>
            </div>
            <div>
                <x-input-label for="authorizer_name" :value="__('Nome de quem autoriza *')" />
                <x-text-input
                    wire:model="authorizer_name"
                    id="authorizer_name"
                    data-progress-field
                    class="mt-1 block w-full min-h-[44px]"
                    autocomplete="off"
                />
                <x-input-error :messages="$errors->get('authorizer_name')" class="mt-2" />
            </div>
            <div>
                <x-input-label for="message" :value="__('Mensagem *')" />
                <textarea
                    wire:model="message"
                    id="message"
                    data-progress-field
                    rows="4"
                    class="mt-1 block min-h-[7rem] w-full rounded-xl border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-slate-600 dark:bg-slate-950"
                    placeholder="{{ __('Explique o motivo do acesso e a função que irá exercer…') }}"
                ></textarea>
                <x-input-error :messages="$errors->get('message')" class="mt-2" />
            </div>
        </section>

        <div class="flex flex-col gap-3 border-t border-slate-200 pt-6 sm:flex-row sm:items-center sm:justify-between dark:border-slate-700">
            <a href="{{ route('login') }}" wire:navigate class="inline-flex min-h-11 items-center justify-center text-sm font-semibold text-slate-700 underline underline-offset-4 dark:text-slate-200">
                {{ __('Já tem conta? Entrar') }}
            </a>
            <x-primary-button type="submit" class="min-h-[44px] w-full sm:w-auto" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="submit">{{ __('Enviar pedido') }}</span>
                <span wire:loading wire:target="submit">{{ __('A enviar…') }}</span>
            </x-primary-button>
        </div>
    </form>
</div>
