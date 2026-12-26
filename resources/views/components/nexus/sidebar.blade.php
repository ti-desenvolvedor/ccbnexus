@php
    use App\Models\AccessRequest;
    use App\Models\Administration;
    use App\Models\Approval;
    use App\Models\Event;
    use App\Models\ImportBatch;
    use App\Models\Location;
    use App\Models\MeetingRoom;
    use App\Models\Parking;
    use App\Models\PrayerHouse;
    use App\Models\PublicGroup;
    use App\Models\Regional;
    use App\Models\RoomReservation;
    use App\Models\User;
    use App\Services\Dashboard\OfficeOverview;

    $user = auth()->user();
    $showFacilitatorNav = $user
        && (
            $user->can('atuar_como_facilitador')
            || $user->can('aprovar_acesso')
            || $user->can('aprovar_evento')
            || $user->can('aprovar_reserva_sala')
            || $user->isSuperAdmin()
        );

    $pending = ['access' => 0, 'approvals' => 0, 'reservations' => 0, 'total' => 0];
    if ($showFacilitatorNav && $user) {
        $pending = app(OfficeOverview::class)->pendingQueueCounts($user);
    }

    $canSecretariaReports = $user && ($user->isSuperAdmin() || $user->can('visualizar_relatorios'));
    $canSecretariaEdit = $user && ($user->isSuperAdmin() || $user->can('editar_evento'));
    $canSecretariaWa = $user && ($user->isSuperAdmin() || $user->can('gerenciar_avisos'));
    $showSecretaria = $canSecretariaReports || $canSecretariaEdit || $canSecretariaWa;
@endphp

<div class="sidebar-brand flex h-16 items-center gap-2 px-3">
    <x-brand-logo class="min-w-0 flex-1">
        <x-slot name="subtitle">
            <span class="sidebar-wordmark truncate text-xs font-medium text-[rgb(var(--sidebar-muted)_/_1)]">{{ __('Painel') }}</span>
        </x-slot>
    </x-brand-logo>
    <button
        type="button"
        class="inline-flex min-h-11 min-w-11 shrink-0 items-center justify-center rounded-lg hover:bg-[rgb(var(--sidebar-muted)/0.14)] lg:hidden"
        @click="$store.nexus.closeSidebar()"
        aria-label="{{ __('Fechar menu') }}"
    >
        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M6 6l12 12M18 6L6 18" /></svg>
    </button>
</div>

<nav class="nexus-scroll flex-1 space-y-4 overflow-y-auto px-2.5 pb-4 pt-1" aria-label="{{ __('Navegação principal') }}">
    <div class="space-y-0.5">
        <a
            href="{{ route('dashboard') }}"
            wire:navigate
            @click="$store.nexus.ensureSidebarExpandedForNavigation()"
            title="{{ __('Painel') }}"
            data-tour="dashboard"
            class="sidebar-root"
            :class="($store.nexus.isActiveExact('/') || $store.nexus.isActivePrefix('/dashboard')) ? 'is-active' : null"
            :aria-current="($store.nexus.isActiveExact('/') || $store.nexus.isActivePrefix('/dashboard')) ? 'page' : null"
        >
            <span class="sidebar-root-icon" aria-hidden="true">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="2" stroke-linecap="round" d="M4 13h4v7H4zM10 3h4v17h-4zM16 8h4v12h-4z" /></svg>
            </span>
            <span class="sidebar-copy truncate">{{ __('Painel') }}</span>
        </a>
    </div>

    @auth
        @if ($showFacilitatorNav)
            <x-nexus.sidebar-section
                key="facilitator"
                :label="__('Facilitador')"
                :active-prefixes="['/access', '/agenda/approvals', '/facilitator', '/infrastructure/room-reservations']"
                :badge="$pending['total'] > 0 ? $pending['total'] : null"
            >
                <x-slot:icon>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="2" stroke-linecap="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                </x-slot:icon>

                @can('viewAny', AccessRequest::class)
                    <x-nexus.sidebar-link :href="route('access.requests.index')" prefix="/access/requests" :badge="$pending['access'] > 0 ? $pending['access'] : null">
                        {{ __('Pedidos de acesso') }}
                    </x-nexus.sidebar-link>
                @endcan
                @can('viewAny', Approval::class)
                    <x-nexus.sidebar-link :href="route('agenda.approvals.index')" prefix="/agenda/approvals" :badge="$pending['approvals'] > 0 ? $pending['approvals'] : null">
                        {{ __('Aprovações') }}
                    </x-nexus.sidebar-link>
                @endcan
                @can('viewAny', RoomReservation::class)
                    <x-nexus.sidebar-link :href="route('infrastructure.room-reservations.index')" prefix="/infrastructure/room-reservations" :badge="$pending['reservations'] > 0 ? $pending['reservations'] : null">
                        {{ __('Reservas pendentes') }}
                    </x-nexus.sidebar-link>
                @endcan

                <div class="sidebar-branch-divider" role="presentation"></div>

                @can('create', Event::class)
                    <x-nexus.sidebar-link :href="route('agenda.events.create')" prefix="/agenda/events/create" exact>
                        {{ __('Novo evento') }}
                    </x-nexus.sidebar-link>
                @endcan
                @can('create', RoomReservation::class)
                    <x-nexus.sidebar-link :href="route('infrastructure.room-reservations.create')" prefix="/infrastructure/room-reservations/create" exact>
                        {{ __('Nova reserva') }}
                    </x-nexus.sidebar-link>
                    <x-nexus.sidebar-link :href="route('infrastructure.room-reservations.calendar')" prefix="/infrastructure/room-reservations/calendar">
                        {{ __('Calendário de salas') }}
                    </x-nexus.sidebar-link>
                @endcan
            </x-nexus.sidebar-section>
        @endif

        <x-nexus.sidebar-section
            key="org"
            :label="__('Organização')"
            :active-prefixes="['/organization', '/users', '/access']"
        >
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="2" stroke-linecap="round" d="M4 7h16M4 12h16M4 17h10" /></svg>
            </x-slot:icon>

            @can('viewAny', Regional::class)
                <x-nexus.sidebar-link :href="route('organization.regionals.index')" prefix="/organization/regionals">
                    <x-slot:icon><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="2" stroke-linecap="round" d="M12 2a7 7 0 00-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 00-7-7z"/><circle cx="12" cy="9" r="2.5" stroke-width="2"/></svg></x-slot:icon>
                    {{ __('Regionais') }}
                </x-nexus.sidebar-link>
            @endcan
            @can('viewAny', Administration::class)
                <x-nexus.sidebar-link :href="route('organization.administrations.index')" prefix="/organization/administrations">
                    <x-slot:icon><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="2" stroke-linecap="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg></x-slot:icon>
                    {{ __('Administrações') }}
                </x-nexus.sidebar-link>
            @endcan
            @can('viewAny', PrayerHouse::class)
                <x-nexus.sidebar-link :href="route('organization.prayer-houses.index')" prefix="/organization/prayer-houses">
                    <x-slot:icon><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="2" stroke-linecap="round" d="M3 21h18M5 21V10l7-7 7 7v11M10 21v-4h4v4"/></svg></x-slot:icon>
                    {{ __('Casas de oração') }}
                </x-nexus.sidebar-link>
            @endcan
            @can('viewAny', AccessRequest::class)
                @unless ($showFacilitatorNav)
                    <x-nexus.sidebar-link :href="route('access.requests.index')" prefix="/access/requests">
                        {{ __('Pedidos de acesso') }}
                    </x-nexus.sidebar-link>
                @endunless
            @endcan
            @can('viewAny', User::class)
                <x-nexus.sidebar-link :href="route('users.index')" prefix="/users">
                    <x-slot:icon><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="2" stroke-linecap="round" d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2M9 11a4 4 0 100-8 4 4 0 000 8zM23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg></x-slot:icon>
                    {{ __('Usuários') }}
                </x-nexus.sidebar-link>
            @endcan
            @can('viewUserRoleDirectory')
                <x-nexus.sidebar-link :href="route('users.roles')" prefix="/users/roles" exact>
                    {{ __('Papéis') }}
                </x-nexus.sidebar-link>
            @endcan
        </x-nexus.sidebar-section>

        <x-nexus.sidebar-section
            key="ops"
            :label="__('Operação')"
            :active-prefixes="['/infrastructure']"
        >
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="2" stroke-linecap="round" d="M8 7V3M16 7V3M5 11h14M7 7h10a2 2 0 012 2v9a2 2 0 01-2 2H7a2 2 0 01-2-2V9a2 2 0 012-2z" /></svg>
            </x-slot:icon>

            @can('viewAny', Location::class)
                <x-nexus.sidebar-link :href="route('infrastructure.locations.index')" prefix="/infrastructure/locations">
                    {{ __('Locais') }}
                </x-nexus.sidebar-link>
            @endcan
            @can('viewAny', MeetingRoom::class)
                <x-nexus.sidebar-link :href="route('infrastructure.meeting-rooms.index')" prefix="/infrastructure/meeting-rooms">
                    {{ __('Salas') }}
                </x-nexus.sidebar-link>
            @endcan
            @can('viewAny', RoomReservation::class)
                <x-nexus.sidebar-link :href="route('infrastructure.room-reservations.index')" prefix="/infrastructure/room-reservations">
                    {{ __('Reservas') }}
                </x-nexus.sidebar-link>
            @endcan
            @can('viewAny', Parking::class)
                <x-nexus.sidebar-link :href="route('infrastructure.parkings.index')" prefix="/infrastructure/parkings">
                    {{ __('Estacionamentos') }}
                </x-nexus.sidebar-link>
            @endcan
        </x-nexus.sidebar-section>

        <x-nexus.sidebar-section
            key="agenda"
            :label="__('Agenda')"
            :active-prefixes="['/agenda', '/reports']"
        >
            <x-slot:icon>
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="2" stroke-linecap="round" d="M8 7V3m8 4V3M5 11h14M5 21h14V11H5v10z" /></svg>
            </x-slot:icon>

            @can('viewAny', Event::class)
                <x-nexus.sidebar-link :href="route('agenda.events.index')" prefix="/agenda/events">
                    {{ __('Eventos') }}
                </x-nexus.sidebar-link>
            @endcan

            @can('create', ImportBatch::class)
                <x-nexus.sidebar-link :href="route('agenda.imports.create')" prefix="/agenda/importar">
                    {{ __('Importar eventos') }}
                </x-nexus.sidebar-link>
            @endcan
            @can('viewAny', ImportBatch::class)
                <x-nexus.sidebar-link :href="route('agenda.imports.index')" prefix="/agenda/importacoes">
                    {{ __('Histórico de importações') }}
                </x-nexus.sidebar-link>
            @endcan

            @can('viewAny', PublicGroup::class)
                <div class="sidebar-nested">
                    <button
                        type="button"
                        class="sidebar-link sidebar-link--nested-toggle w-full text-left"
                        @click="$store.nexus.toggleMenu('catalog')"
                        :class="$store.nexus.isActivePrefix('/agenda/public-catalog') ? 'is-active' : null"
                        :aria-expanded="!!$store.nexus.menu.catalog || $store.nexus.isActivePrefix('/agenda/public-catalog')"
                    >
                        <span class="sidebar-link-label min-w-0 flex-1 truncate">{{ __('Catálogo público') }}</span>
                        <svg class="h-3.5 w-3.5 shrink-0 transition" :class="{ 'rotate-90': !!$store.nexus.menu.catalog || $store.nexus.isActivePrefix('/agenda/public-catalog') }" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-width="2" stroke-linecap="round" d="M9 6l6 6-6 6" /></svg>
                    </button>
                    <div
                        x-show="!!$store.nexus.menu.catalog || $store.nexus.isActivePrefix('/agenda/public-catalog')"
                        x-cloak
                        x-transition
                        class="sidebar-nested-branch"
                    >
                        <x-nexus.sidebar-link :href="route('agenda.public-catalog.administrative')" prefix="/agenda/public-catalog/administrative">
                            {{ __('Estrutura administrativa') }}
                        </x-nexus.sidebar-link>
                        <x-nexus.sidebar-link :href="route('agenda.public-groups.index')" prefix="/agenda/public-catalog/groups">
                            {{ __('Grupos') }}
                        </x-nexus.sidebar-link>
                        <x-nexus.sidebar-link :href="route('agenda.public-departments.index')" prefix="/agenda/public-catalog/departments">
                            {{ __('Departamentos') }}
                        </x-nexus.sidebar-link>
                        <x-nexus.sidebar-link :href="route('agenda.public-positions.index')" prefix="/agenda/public-catalog/positions">
                            {{ __('Cargos') }}
                        </x-nexus.sidebar-link>
                        <x-nexus.sidebar-link :href="route('agenda.public-catalog.operational-services')" prefix="/agenda/public-catalog/operational-services">
                            {{ __('Eixo serviços') }}
                        </x-nexus.sidebar-link>
                        <x-nexus.sidebar-link :href="route('agenda.public-catalog.ministry')" prefix="/agenda/public-catalog/ministry">
                            {{ __('Eixo ministério') }}
                        </x-nexus.sidebar-link>
                        <x-nexus.sidebar-link :href="route('agenda.public-catalog.music')" prefix="/agenda/public-catalog/music">
                            {{ __('Eixo música') }}
                        </x-nexus.sidebar-link>
                    </div>
                </div>
            @endcan

            @can('viewAny', Approval::class)
                @unless ($showFacilitatorNav)
                    <x-nexus.sidebar-link :href="route('agenda.approvals.index')" prefix="/agenda/approvals">
                        {{ __('Aprovações') }}
                    </x-nexus.sidebar-link>
                @endunless
            @endcan

            <x-nexus.sidebar-link :href="route('messaging.inbox')" prefix="/mensagens">
                {{ __('Mensagens e alertas') }}
            </x-nexus.sidebar-link>
            @can('manage', \App\Models\SystemMessage::class)
                <x-nexus.sidebar-link :href="route('messaging.operator')" prefix="/mensagens/gerir">
                    {{ __('Gerir mensagens') }}
                </x-nexus.sidebar-link>
            @endcan
            @can('analyze', \App\Models\SystemMessage::class)
                <x-nexus.sidebar-link :href="route('messaging.admin')" prefix="/mensagens/analise">
                    {{ __('Análise de mensagens') }}
                </x-nexus.sidebar-link>
            @endcan

            @can('gerenciar_avisos')
                <div class="sidebar-branch-divider" role="presentation"></div>
                <x-nexus.sidebar-link :href="route('agenda.whatsapp.index')" prefix="/agenda/whatsapp">
                    {{ __('Notificações WhatsApp') }}
                </x-nexus.sidebar-link>
                <x-nexus.sidebar-link :href="route('agenda.whatsapp-templates.index')" prefix="/agenda/whatsapp/templates">
                    {{ __('Templates WhatsApp') }}
                </x-nexus.sidebar-link>
                <x-nexus.sidebar-link :href="route('agenda.event-type-templates')" prefix="/agenda/modelos-de-evento">
                    {{ __('Tipos de evento e siglas') }}
                </x-nexus.sidebar-link>
            @endcan
        </x-nexus.sidebar-section>

        @if ($showSecretaria)
            <x-nexus.sidebar-section
                key="secretaria"
                :label="__('Secretaria')"
                :active-prefixes="['/secretaria']"
            >
                <x-slot:icon>
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path stroke-width="2" stroke-linecap="round" d="M9 12h6m-6 4h6M7 4h10a2 2 0 012 2v14l-4-2-4 2-4-2-4 2V6a2 2 0 012-2z"/></svg>
                </x-slot:icon>

                @if ($canSecretariaReports)
                    <p class="sidebar-group-label">{{ __('Relatórios') }}</p>
                    <x-nexus.sidebar-link :href="route('secretaria.baptism-list')" prefix="/secretaria/lista-batismos">
                        {{ __('Lista de Batismos e Diversos') }}
                    </x-nexus.sidebar-link>
                    <x-nexus.sidebar-link :href="route('secretaria.markings')" prefix="/secretaria/marcacoes">
                        {{ __('Relatório de Marcações') }}
                    </x-nexus.sidebar-link>
                    <x-nexus.sidebar-link :href="route('secretaria.agenda-report')" prefix="/secretaria/relatorio-agenda">
                        {{ __('Relatório da agenda') }}
                    </x-nexus.sidebar-link>
                    <x-nexus.sidebar-link :href="route('secretaria.quem-atende')" prefix="/secretaria/quem-atende">
                        {{ __('Quem atende') }}
                    </x-nexus.sidebar-link>
                    <x-nexus.sidebar-link :href="route('reports.events.csv')" :navigate="false" prefix="/reports">
                        {{ __('Exportar eventos (CSV)') }}
                    </x-nexus.sidebar-link>
                @endif

                @if ($canSecretariaEdit)
                    <p class="sidebar-group-label">{{ __('Boletim') }}</p>
                    <x-nexus.sidebar-link :href="route('secretaria.notices')" prefix="/secretaria/avisos">
                        {{ __('Avisos do boletim') }}
                    </x-nexus.sidebar-link>
                    <x-nexus.sidebar-link :href="route('secretaria.schedule-changes')" prefix="/secretaria/alteracoes">
                        {{ __('Alterações de culto') }}
                    </x-nexus.sidebar-link>
                    <x-nexus.sidebar-link :href="route('secretaria.collections')" prefix="/secretaria/coletas">
                        {{ __('Coletas especiais') }}
                    </x-nexus.sidebar-link>
                @endif

                @if ($canSecretariaWa)
                    <p class="sidebar-group-label">{{ __('Canais') }}</p>
                    <x-nexus.sidebar-link :href="route('secretaria.whatsapp-groups')" prefix="/secretaria/grupos-whatsapp">
                        {{ __('Grupos WhatsApp') }}
                    </x-nexus.sidebar-link>
                @endif
            </x-nexus.sidebar-section>
        @endif
    @endauth
</nav>

@auth
    <livewire:shell.sidebar-density-toggle />
@endauth
