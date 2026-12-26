<?php

namespace App\Services;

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
use App\Models\SystemMessage;
use App\Models\User;
use App\Models\WhatsAppNotice;
use App\Models\WhatsAppNoticeTemplate;
use App\Support\NexusPermissionLabels;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Exceptions\PermissionDoesNotExist;

class UserAccessPreviewService
{
    public const SCOPE_NOTE = 'Abrir a tela segue a permissão. Ações em cada registro ainda dependem do âmbito, das atribuições escopadas e do contexto ativo.';

    public const SUPER_ADMIN_NOTE = 'Esta conta é super-administrador. O acesso a todas as telas vem dessa marca, não só dos papéis e permissões listados.';

    /**
     * Prévia só de leitura do acesso efetivo do alvo. O viewer já passou em UserPolicy::view.
     *
     * @return array{
     *     is_super_admin: bool,
     *     super_admin_note: ?string,
     *     scope_note: string,
     *     roles: list<string>,
     *     permissions: list<array{name: string, label: string, sources: list<string>}>,
     *     home: array{regional: ?string, administration: ?string, prayer_house: ?string},
     *     assignments: list<array{role: ?string, regional: string, administration: ?string, event_types: list<string>}>,
     *     hidden_assignment_count: int,
     *     screens: list<array{id: string, group: string, label: string, open: bool, sidebar: bool, note: ?string, actions: list<array{key: string, label: string, allowed: bool}>}>,
     *     open_screen_count: int
     * }
     */
    public function preview(User $viewer, User $target): array
    {
        $this->loadTarget($target);

        $screens = $this->screensFor($target);
        $openCount = count(array_filter($screens, fn (array $screen): bool => $screen['open']));

        [$assignments, $hidden] = $this->assignmentsFor($viewer, $target);

        return [
            'is_super_admin' => $target->isSuperAdmin(),
            'super_admin_note' => $target->isSuperAdmin() ? self::SUPER_ADMIN_NOTE : null,
            'scope_note' => self::SCOPE_NOTE,
            'roles' => $target->roles->pluck('name')->values()->all(),
            'permissions' => $this->permissionsFor($target),
            'home' => [
                'regional' => $target->regional?->name,
                'administration' => $target->administration?->name,
                'prayer_house' => $target->prayerHouse?->name,
            ],
            'assignments' => $assignments,
            'hidden_assignment_count' => $hidden,
            'screens' => $screens,
            'open_screen_count' => $openCount,
        ];
    }

    public function loadTarget(User $target): User
    {
        $target->loadMissing([
            'roles.permissions',
            'permissions',
            'regional',
            'administration',
            'prayerHouse.administration',
            'scopedRoleAssignments.role',
            'scopedRoleAssignments.regional',
            'scopedRoleAssignments.administration',
            'scopedRoleAssignments.eventTypes',
        ]);

        return $target;
    }

    /**
     * @return list<array{name: string, label: string, sources: list<string>}>
     */
    protected function permissionsFor(User $target): array
    {
        $directNames = $target->permissions->pluck('name')->all();
        $viaRoles = [];
        foreach ($target->roles as $role) {
            foreach ($role->permissions as $permission) {
                $viaRoles[$permission->name][] = $role->name;
            }
        }

        $names = array_values(array_unique(array_merge($directNames, array_keys($viaRoles))));
        sort($names);

        $rows = [];
        foreach ($names as $name) {
            $sources = [];
            foreach (array_unique($viaRoles[$name] ?? []) as $roleName) {
                $sources[] = 'Papel '.$roleName;
            }
            if (in_array($name, $directNames, true)) {
                $sources[] = 'Permissão direta';
            }
            $rows[] = [
                'name' => $name,
                'label' => NexusPermissionLabels::label($name),
                'sources' => $sources,
            ];
        }

        return $rows;
    }

    /**
     * @return array{0: list<array{role: ?string, regional: string, administration: ?string, event_types: list<string>}>, 1: int}
     */
    protected function assignmentsFor(User $viewer, User $target): array
    {
        $visibleRegionalIds = $viewer->isSuperAdmin()
            ? null
            : $viewer->accessibleRegionalIds();

        $visible = [];
        $hidden = 0;

        foreach ($target->scopedRoleAssignments as $assignment) {
            $regionalId = (int) $assignment->regional_id;
            if ($visibleRegionalIds !== null && ! in_array($regionalId, $visibleRegionalIds, true)) {
                $hidden++;

                continue;
            }

            $visible[] = [
                'role' => $assignment->role?->name,
                'regional' => (string) ($assignment->regional?->name ?? 'Regional'),
                'administration' => $assignment->administration?->name,
                'event_types' => $assignment->eventTypes->pluck('name')->values()->all(),
            ];
        }

        return [$visible, $hidden];
    }

    /**
     * @return list<array{id: string, group: string, label: string, open: bool, sidebar: bool, note: ?string, actions: list<array{key: string, label: string, allowed: bool}>}>
     */
    protected function screensFor(User $target): array
    {
        $gate = Gate::forUser($target);
        $super = $target->isSuperAdmin();

        $canViewEvents = $gate->allows('viewAny', Event::class);
        $canCreateEvents = $gate->allows('create', Event::class);
        $canEditEvents = $gate->allows('updateAny', Event::class);
        $canApproveEvents = $this->canNamed($target, 'aprovar_evento');
        $canCancelEvents = $this->canNamed($target, 'cancelar_evento');
        $canDeleteEvents = $gate->allows('deleteAny', Event::class);
        $canImport = $gate->allows('create', ImportBatch::class);
        $canViewImports = $gate->allows('viewAny', ImportBatch::class);
        $canReports = $super || $this->canNamed($target, 'visualizar_relatorios');
        $canMaintainSecretaria = $target->canMaintainSecretaria();
        $canOpenBulletin = $this->canNamed($target, 'editar_evento') || $this->canNamed($target, 'visualizar_relatorios');
        $canSidebarBulletin = $super || $this->canNamed($target, 'editar_evento');
        $canUsers = $gate->allows('viewAny', User::class);
        $canRoles = $gate->allows('viewUserRoleDirectory');
        $canAccessRequests = $gate->allows('viewAny', AccessRequest::class);
        $canApprovals = $gate->allows('viewAny', Approval::class);
        $canReservations = $gate->allows('viewAny', RoomReservation::class);
        $canCreateReservations = $gate->allows('create', RoomReservation::class);
        $canCancelReservations = $this->canNamed($target, 'cancelar_reserva_sala');
        $canApproveReservations = $this->canNamed($target, 'aprovar_reserva_sala');
        $canCatalog = $gate->allows('viewAny', PublicGroup::class);
        $canDeleteCatalog = $this->canNamed($target, 'excluir_catalogo_publico');
        $canWhatsapp = $this->canNamed($target, 'gerenciar_avisos');
        $canOpenWhatsappNotices = $gate->allows('viewAny', WhatsAppNotice::class);
        $canMarkWhatsappSent = $super || $canWhatsapp;
        $canModerate = $this->canNamed($target, 'moderar_conteudo');
        $canManageMessages = $gate->allows('manage', SystemMessage::class);
        $canAnalyzeMessages = $gate->allows('analyze', SystemMessage::class);
        $canWhatsappGroups = $canMaintainSecretaria;
        $facilitatorNav = $super
            || $this->canNamed($target, 'atuar_como_facilitador')
            || $this->canNamed($target, 'aprovar_acesso')
            || $canApproveEvents
            || $canApproveReservations;

        $screens = [];

        $screens[] = $this->screen('dashboard', 'Painel', 'Painel', true, true, [
            $this->action('open', 'Abrir', true),
        ]);
        $screens[] = $this->screen('profile', 'Painel', 'Perfil', true, true, [
            $this->action('open', 'Abrir', true),
        ]);
        $screens[] = $this->screen(
            'access-requests',
            'Facilitador',
            'Pedidos de acesso',
            $canAccessRequests,
            $canAccessRequests,
            [
                $this->action('view', 'Ver fila', $canAccessRequests),
                $this->action('approve', 'Aprovar ou rejeitar', $canAccessRequests),
            ],
            $canAccessRequests && ! $facilitatorNav
                ? 'No menu, aparece em Organização quando a seção Facilitador está oculta.'
                : null,
        );
        $screens[] = $this->screen(
            'approvals',
            'Facilitador',
            'Aprovações',
            $canApprovals,
            $canApprovals,
            [
                $this->action('view', 'Ver fila', $canApprovals),
                $this->action('approve', 'Aprovar ou rejeitar', $canApprovals),
            ],
        );
        $screens[] = $this->screen(
            'reservations-pending',
            'Facilitador',
            'Reservas pendentes',
            $canReservations && $facilitatorNav,
            $canReservations && $facilitatorNav,
            [
                $this->action('view', 'Ver fila', $canReservations && $facilitatorNav),
                $this->action('approve', 'Aprovar reserva', $canApproveReservations),
            ],
        );

        $screens[] = $this->orgScreen('regionals', 'Regionais', $gate->allows('viewAny', Regional::class), $gate->allows('create', Regional::class));
        $screens[] = $this->orgScreen('administrations', 'Administrações', $gate->allows('viewAny', Administration::class), $gate->allows('create', Administration::class));
        $screens[] = $this->orgScreen('prayer-houses', 'Casas de oração', $gate->allows('viewAny', PrayerHouse::class), $gate->allows('create', PrayerHouse::class));
        $screens[] = $this->screen(
            'users',
            'Organização',
            'Usuários',
            $canUsers,
            $canUsers,
            [
                $this->action('view', 'Ver lista e ficha', $canUsers),
                $this->action('create', 'Criar', $gate->allows('create', User::class)),
                $this->action('update', 'Editar', $canUsers),
                $this->action('impersonate', 'Personificar', $canUsers && ($super || $this->hasDirectOrRolePermission($target, 'personificar_usuario'))),
            ],
            'Personificar exige a permissão explícita (ou super-administrador) e o mesmo âmbito. A própria conta e outro super-administrador ficam de fora.',
        );
        $screens[] = $this->screen(
            'roles',
            'Organização',
            'Papéis',
            $canRoles,
            $canRoles,
            [
                $this->action('view', 'Ver papéis e permissões', $canRoles),
            ],
        );

        $screens[] = $this->orgScreen('locations', 'Locais', $gate->allows('viewAny', Location::class), $gate->allows('create', Location::class), 'Operação');
        $screens[] = $this->orgScreen('meeting-rooms', 'Salas', $gate->allows('viewAny', MeetingRoom::class), $gate->allows('create', MeetingRoom::class), 'Operação');
        $screens[] = $this->screen(
            'reservations',
            'Operação',
            'Reservas',
            $canReservations,
            $canReservations,
            [
                $this->action('view', 'Ver', $canReservations),
                $this->action('create', 'Criar', $canCreateReservations),
                $this->action('cancel', 'Cancelar', $canCancelReservations),
                $this->action('approve', 'Aprovar', $canApproveReservations),
            ],
        );
        $screens[] = $this->screen(
            'reservations-calendar',
            'Operação',
            'Calendário de salas',
            $canReservations,
            $canCreateReservations,
            [
                $this->action('view', 'Ver', $canReservations),
            ],
            $canReservations && ! $canCreateReservations
                ? 'A tela abre com permissão de reservas. No menu Facilitador o atalho só aparece para quem pode criar reserva.'
                : null,
        );
        $screens[] = $this->orgScreen('parkings', 'Estacionamentos', $gate->allows('viewAny', Parking::class), $gate->allows('create', Parking::class), 'Operação');

        $screens[] = $this->screen('inbox', 'Agenda', 'Mensagens e alertas', true, true, [
            $this->action('open', 'Abrir', true),
        ]);
        $screens[] = $this->screen(
            'events',
            'Agenda',
            'Eventos',
            $canViewEvents,
            $canViewEvents,
            [
                $this->action('view', 'Visualizar', $canViewEvents),
                $this->action('create', 'Criar', $canCreateEvents),
                $this->action('edit', 'Editar', $canEditEvents),
                $this->action('approve', 'Aprovar', $canApproveEvents),
                $this->action('cancel', 'Cancelar', $canCancelEvents),
                $this->action('delete', 'Excluir', $canDeleteEvents),
                $this->action('bulk-edit', 'Editar em lote', $canEditEvents),
            ],
        );
        $screens[] = $this->screen(
            'event-import',
            'Agenda',
            'Importar eventos',
            $canImport,
            $canImport,
            [
                $this->action('create', 'Enviar planilha', $canImport),
            ],
        );
        $screens[] = $this->screen(
            'event-imports',
            'Agenda',
            'Histórico de importações',
            $canViewImports,
            $canViewImports,
            [
                $this->action('view', 'Ver', $canViewImports),
            ],
        );
        $screens[] = $this->screen(
            'public-catalog',
            'Agenda',
            'Catálogo público',
            $canCatalog,
            $canCatalog,
            [
                $this->action('view', 'Ver', $canCatalog),
                $this->action('manage', 'Cadastrar e editar', $canCatalog),
                $this->action('delete', 'Excluir', $canDeleteCatalog),
            ],
        );
        $screens[] = $this->screen(
            'messages-manage',
            'Agenda',
            'Gerir mensagens',
            $canManageMessages,
            $canManageMessages,
            [
                $this->action('manage', 'Gerir', $canManageMessages),
            ],
        );
        $screens[] = $this->screen(
            'messages-analyze',
            'Agenda',
            'Análise de mensagens',
            $canAnalyzeMessages,
            $canAnalyzeMessages,
            [
                $this->action('analyze', 'Analisar', $canAnalyzeMessages),
            ],
        );
        $screens[] = $this->screen(
            'whatsapp',
            'Agenda',
            'Notificações WhatsApp',
            $canOpenWhatsappNotices,
            $canWhatsapp,
            [
                $this->action('view', 'Ver', $canOpenWhatsappNotices),
                $this->action('mark-sent', 'Marcar aviso como enviado', $canOpenWhatsappNotices && $canMarkWhatsappSent),
            ],
            $canOpenWhatsappNotices && ! $canWhatsapp
                ? 'A tela abre com visualizar eventos. No menu Agenda os atalhos de WhatsApp só aparecem com gerenciar avisos.'
                : null,
        );
        $screens[] = $this->screen(
            'whatsapp-templates',
            'Agenda',
            'Templates WhatsApp',
            $gate->allows('viewAny', WhatsAppNoticeTemplate::class),
            $canWhatsapp,
            [
                $this->action('view', 'Ver', $canWhatsapp),
                $this->action('manage', 'Cadastrar e editar', $canWhatsapp),
                $this->action('moderate', 'Alterar o modelo padrão', $canModerate),
            ],
        );
        $screens[] = $this->screen(
            'event-type-templates',
            'Agenda',
            'Tipos de evento e siglas',
            $canWhatsapp,
            $canWhatsapp,
            [
                $this->action('manage', 'Gerir', $canWhatsapp),
            ],
        );

        $reportActionsView = [
            $this->action('view', 'Ver', $canReports),
        ];
        $screens[] = $this->screen('baptism-list', 'Secretaria', 'Lista de Batismos e Diversos', $canReports, $canReports, [
            $this->action('view', 'Ver', $canReports),
            $this->action('check', 'Conferir', $canReports),
            $this->action('write', 'Gerar, conferir escrita e aprovar', $canReports && $canMaintainSecretaria),
            $this->action('delete', 'Excluir revisão', $canReports && ($super || $this->canNamed($target, 'excluir_lista_batismos'))),
        ]);
        $screens[] = $this->screen('markings', 'Secretaria', 'Relatório de Marcações', $canReports, $canReports, array_merge($reportActionsView, [
            $this->action('write', 'Cadastrar quem atende', $canReports && $canMaintainSecretaria),
        ]));
        $screens[] = $this->screen('agenda-report', 'Secretaria', 'Relatório da agenda', $canReports, $canReports, [
            $this->action('view', 'Ver', $canReports),
            $this->action('write', 'Gerar, aprovar e compartilhar', $canReports && $canMaintainSecretaria),
            $this->action('delete', 'Excluir revisão', $canReports && ($super || $this->canNamed($target, 'excluir_relatorio_agenda'))),
        ]);
        $screens[] = $this->screen('quem-atende', 'Secretaria', 'Quem atende', $canReports, $canReports, [
            $this->action('view', 'Ver', $canReports),
            $this->action('write', 'Cadastrar', $canMaintainSecretaria),
        ]);
        $screens[] = $this->screen('events-csv', 'Secretaria', 'Exportar eventos (CSV)', $canReports, $canReports, [
            $this->action('export', 'Exportar', $canReports),
        ]);

        $bulletinNote = $canOpenBulletin && ! $canSidebarBulletin
            ? 'A tela abre com visualizar relatórios. No menu Secretaria o bloco Boletim só aparece para quem edita eventos.'
            : null;
        $screens[] = $this->screen('notices', 'Secretaria', 'Avisos do boletim', $canOpenBulletin, $canSidebarBulletin, [
            $this->action('view', 'Ver', $canOpenBulletin),
            $this->action('write', 'Cadastrar e editar', $canMaintainSecretaria),
        ], $bulletinNote);
        $screens[] = $this->screen('schedule-changes', 'Secretaria', 'Alterações de culto', $canOpenBulletin, $canSidebarBulletin, [
            $this->action('view', 'Ver', $canOpenBulletin),
            $this->action('write', 'Cadastrar e editar', $canMaintainSecretaria),
        ], $bulletinNote);
        $screens[] = $this->screen('collections', 'Secretaria', 'Coletas especiais', $canOpenBulletin, $canSidebarBulletin, [
            $this->action('view', 'Ver', $canOpenBulletin),
            $this->action('write', 'Cadastrar e editar', $canMaintainSecretaria),
        ], $bulletinNote);
        $screens[] = $this->screen(
            'whatsapp-groups',
            'Secretaria',
            'Grupos WhatsApp',
            $canWhatsappGroups,
            $canWhatsapp,
            [
                $this->action('manage', 'Cadastrar e editar', $canWhatsappGroups),
            ],
            $canWhatsappGroups && ! $canWhatsapp
                ? 'A tela abre para quem escreve na secretaria. No menu, Canais só aparece com gerenciar avisos.'
                : null,
        );

        $groupOrder = [
            'Painel' => 0,
            'Facilitador' => 1,
            'Organização' => 2,
            'Operação' => 3,
            'Agenda' => 4,
            'Secretaria' => 5,
        ];
        usort($screens, function (array $a, array $b) use ($groupOrder): int {
            return ($groupOrder[$a['group']] ?? 99) <=> ($groupOrder[$b['group']] ?? 99);
        });

        return $screens;
    }

    /**
     * @param  list<array{key: string, label: string, allowed: bool}>  $actions
     * @return array{id: string, group: string, label: string, open: bool, sidebar: bool, note: ?string, actions: list<array{key: string, label: string, allowed: bool}>}
     */
    protected function screen(
        string $id,
        string $group,
        string $label,
        bool $open,
        bool $sidebar,
        array $actions,
        ?string $note = null,
    ): array {
        return [
            'id' => $id,
            'group' => $group,
            'label' => $label,
            'open' => $open,
            'sidebar' => $sidebar,
            'note' => $note,
            'actions' => $actions,
        ];
    }

    /**
     * @return array{id: string, group: string, label: string, open: bool, sidebar: bool, note: ?string, actions: list<array{key: string, label: string, allowed: bool}>}
     */
    protected function orgScreen(string $id, string $label, bool $open, bool $canWrite, string $group = 'Organização'): array
    {
        return $this->screen($id, $group, $label, $open, $open, [
            $this->action('view', 'Ver', $open),
            $this->action('create', 'Criar', $canWrite),
            $this->action('update', 'Editar', $canWrite),
        ]);
    }

    /**
     * @return array{key: string, label: string, allowed: bool}
     */
    protected function action(string $key, string $label, bool $allowed): array
    {
        return [
            'key' => $key,
            'label' => $label,
            'allowed' => $allowed,
        ];
    }

    protected function canNamed(User $user, string $permission): bool
    {
        return Gate::forUser($user)->allows($permission);
    }

    protected function hasDirectOrRolePermission(User $user, string $permission): bool
    {
        if ($user->permissions->contains('name', $permission)) {
            return true;
        }

        foreach ($user->roles as $role) {
            if ($role->permissions->contains('name', $permission)) {
                return true;
            }
        }

        try {
            return $user->hasPermissionTo($permission);
        } catch (PermissionDoesNotExist) {
            return false;
        }
    }
}
