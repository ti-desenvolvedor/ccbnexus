<?php

namespace App\Support;

use App\Models\RoomReservation;
use App\Models\SystemMessage;
use App\Models\User;

final class NexusShellCommands
{
    /**
     * @return list<array{id: string, label: string, href: string, keywords: string, keys?: string}>
     */
    public static function forUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $commands = [];
        $commands[] = [
            'id' => 'dash',
            'label' => __('Ir para o painel'),
            'href' => route('dashboard'),
            'keywords' => 'dashboard painel inicio g d',
            'keys' => 'd',
        ];
        $commands[] = [
            'id' => 'welcome-tour',
            'label' => __('Tour pelo painel'),
            'href' => route('dashboard', ['tour' => NexusTutorials::PANEL]),
            'keywords' => 'tour ajuda boas-vindas onboarding onde fica guia',
        ];
        $commands[] = [
            'id' => 'tutorials',
            'label' => __('Tutoriais e ajuda'),
            'href' => route('dashboard', ['tutoriais' => 1]),
            'keywords' => 'ajuda tutorial tutoriais demonstração como usar',
        ];

        $commands[] = [
            'id' => 'inbox',
            'label' => __('Mensagens e alertas'),
            'href' => route('messaging.inbox'),
            'keywords' => 'mensagens alertas avisos inbox',
        ];
        if ($user->can('manage', SystemMessage::class)) {
            $commands[] = [
                'id' => 'messages-manage',
                'label' => __('Gerir mensagens'),
                'href' => route('messaging.operator'),
                'keywords' => 'gerir mensagens avisos',
            ];
        }
        if ($user->can('analyze', SystemMessage::class)) {
            $commands[] = [
                'id' => 'messages-admin',
                'label' => __('Análise de mensagens'),
                'href' => route('messaging.admin'),
                'keywords' => 'análise mensagens super admin',
            ];
        }
        if ($user->can('atuar_como_facilitador') || $user->can('aprovar_acesso')) {
            $commands[] = [
                'id' => 'access',
                'label' => __('Pedidos de acesso'),
                'href' => route('access.requests.index'),
                'keywords' => 'acesso pedidos',
            ];
        }
        if (NexusTutorials::canOpen(NexusTutorials::ACCESS_REQUESTS, $user)) {
            $commands[] = [
                'id' => 'access-tutorial',
                'label' => __('Tutorial: pedidos de acesso'),
                'href' => route('access.requests.index', ['tour' => NexusTutorials::ACCESS_REQUESTS]),
                'keywords' => 'tutorial ajuda acesso pedidos aprovar rejeitar',
            ];
        }
        if (NexusTutorials::canOpen(NexusTutorials::APPROVALS, $user)) {
            $commands[] = [
                'id' => 'approvals',
                'label' => __('Fila de aprovações'),
                'href' => route('agenda.approvals.index'),
                'keywords' => 'aprovações',
            ];
            $commands[] = [
                'id' => 'approvals-tutorial',
                'label' => __('Tutorial: fila de aprovações'),
                'href' => route('agenda.approvals.index', ['tour' => NexusTutorials::APPROVALS]),
                'keywords' => 'tutorial ajuda aprovar evento pendente',
            ];
        }
        if (NexusTutorials::canOpen(NexusTutorials::AGENDA, $user)) {
            $commands[] = [
                'id' => 'events',
                'label' => __('Eventos'),
                'href' => route('agenda.events.index'),
                'keywords' => 'eventos agenda g e',
                'keys' => 'e',
            ];
            $commands[] = [
                'id' => 'agenda-tutorial',
                'label' => __('Tutorial: usar a agenda'),
                'href' => route('agenda.events.index', ['tour' => NexusTutorials::AGENDA]),
                'keywords' => 'tutorial ajuda agenda eventos lista series duplicar',
            ];
        }
        if (NexusTutorials::canOpen(NexusTutorials::EVENT_CREATE, $user)) {
            $commands[] = [
                'id' => 'new-event',
                'label' => __('Novo evento'),
                'href' => route('agenda.events.create'),
                'keywords' => 'criar evento n e',
            ];
            $commands[] = [
                'id' => 'event-demo',
                'label' => __('Demonstração: cadastrar um evento'),
                'href' => route('agenda.events.create', ['tour' => NexusTutorials::EVENT_CREATE]),
                'keywords' => 'tutorial como cadastrar criar evento passo a passo exemplo ajuda',
            ];
        }
        if (NexusTutorials::canOpen(NexusTutorials::EVENT_BULK_EDIT, $user)) {
            $commands[] = [
                'id' => 'bulk-edit-tutorial',
                'label' => __('Tutorial: editar eventos em lote'),
                'href' => route('agenda.events.bulk-edit', ['tour' => NexusTutorials::EVENT_BULK_EDIT]),
                'keywords' => 'tutorial ajuda lote editar publico estrutura avisos',
            ];
        }
        if (NexusTutorials::canOpen(NexusTutorials::EVENT_BULK_DELETE, $user)) {
            $commands[] = [
                'id' => 'bulk-delete-tutorial',
                'label' => __('Tutorial: excluir eventos em lote'),
                'href' => route('agenda.events.bulk-delete', ['tour' => NexusTutorials::EVENT_BULK_DELETE]),
                'keywords' => 'tutorial ajuda lote excluir duplicados',
            ];
        }
        if (NexusTutorials::canOpen(NexusTutorials::EVENT_IMPORT, $user)) {
            $commands[] = [
                'id' => 'import-events',
                'label' => __('Importar eventos de planilha'),
                'href' => route('agenda.imports.create'),
                'keywords' => 'importar planilha excel xlsx csv eventos',
            ];
            $commands[] = [
                'id' => 'import-tutorial',
                'label' => __('Tutorial: importar eventos'),
                'href' => route('agenda.imports.create', ['tour' => NexusTutorials::EVENT_IMPORT]),
                'keywords' => 'tutorial ajuda importar planilha conflitos',
            ];
        }
        if (NexusTutorials::canOpen(NexusTutorials::RESERVATIONS, $user)) {
            $commands[] = [
                'id' => 'reservations',
                'label' => __('Reservas'),
                'href' => route('infrastructure.room-reservations.index'),
                'keywords' => 'reservas salas g r',
                'keys' => 'r',
            ];
            $commands[] = [
                'id' => 'calendar',
                'label' => __('Calendário de salas'),
                'href' => route('infrastructure.room-reservations.calendar'),
                'keywords' => 'calendário salas',
            ];
            if ($user->can('create', RoomReservation::class)) {
                $commands[] = [
                    'id' => 'new-res',
                    'label' => __('Nova reserva'),
                    'href' => route('infrastructure.room-reservations.create'),
                    'keywords' => 'criar reserva n r',
                ];
            }
            $commands[] = [
                'id' => 'reservations-tutorial',
                'label' => __('Tutorial: reservas de salas'),
                'href' => route('infrastructure.room-reservations.index', ['tour' => NexusTutorials::RESERVATIONS]),
                'keywords' => 'tutorial ajuda reserva sala conflito aprovar',
            ];
        }
        if (NexusTutorials::canOpen(NexusTutorials::USERS, $user)) {
            $commands[] = [
                'id' => 'users',
                'label' => __('Usuários'),
                'href' => route('users.index'),
                'keywords' => 'usuarios utilizadores users g u',
                'keys' => 'u',
            ];
            $commands[] = [
                'id' => 'users-tutorial',
                'label' => __('Tutorial: usuários e acessos'),
                'href' => route('users.index', ['tour' => NexusTutorials::USERS]),
                'keywords' => 'tutorial ajuda usuarios acessos escopo senha',
            ];
        }
        if (NexusTutorials::canOpen(NexusTutorials::SECRETARIA_BULLETIN, $user)) {
            $commands[] = [
                'id' => 'bulletin-tutorial',
                'label' => __('Tutorial: avisos do boletim'),
                'href' => route('secretaria.notices', ['tour' => NexusTutorials::SECRETARIA_BULLETIN]),
                'keywords' => 'tutorial ajuda avisos boletim vigencia coletas',
            ];
        }
        if (NexusTutorials::canOpen(NexusTutorials::WHATSAPP_GROUPS, $user)) {
            $commands[] = [
                'id' => 'whatsapp-groups-tutorial',
                'label' => __('Tutorial: grupos WhatsApp'),
                'href' => route('secretaria.whatsapp-groups', ['tour' => NexusTutorials::WHATSAPP_GROUPS]),
                'keywords' => 'tutorial ajuda grupos whatsapp secretaria',
            ];
        }
        if ($user->can('viewUserRoleDirectory')) {
            $commands[] = [
                'id' => 'roles',
                'label' => __('Papéis'),
                'href' => route('users.roles'),
                'keywords' => 'papéis roles',
            ];
        }
        if ($user->can('gerenciar_avisos')) {
            $commands[] = [
                'id' => 'wa',
                'label' => __('WhatsApp'),
                'href' => route('agenda.whatsapp.index'),
                'keywords' => 'whatsapp avisos',
            ];
            $commands[] = [
                'id' => 'wa-tpl',
                'label' => __('Templates WhatsApp'),
                'href' => route('agenda.whatsapp-templates.index'),
                'keywords' => 'templates whatsapp',
            ];
            $commands[] = [
                'id' => 'event-type-tpl',
                'label' => __('Tipos de evento e siglas'),
                'href' => route('agenda.event-type-templates'),
                'keywords' => 'tipos siglas modelo template descricao rla rlm rrm ra organistas',
            ];
        }
        if (NexusTutorials::canOpen(NexusTutorials::BAPTISM_LIST, $user)) {
            $commands[] = [
                'id' => 'baptism',
                'label' => __('Lista de batismos'),
                'href' => route('secretaria.baptism-list'),
                'keywords' => 'secretaria batismos boletim',
            ];
            $commands[] = [
                'id' => 'baptism-tutorial',
                'label' => __('Tutorial: Lista de Batismos e Diversos'),
                'href' => route('secretaria.baptism-list', ['tour' => NexusTutorials::BAPTISM_LIST]),
                'keywords' => 'tutorial ajuda como usar lista batismos boletim passo a passo',
            ];
            $commands[] = [
                'id' => 'agenda-report-tutorial',
                'label' => __('Tutorial: relatório da agenda'),
                'href' => route('secretaria.agenda-report', ['tour' => NexusTutorials::AGENDA_REPORT]),
                'keywords' => 'tutorial ajuda relatorio agenda caderno pdf aprovar',
            ];
            $commands[] = [
                'id' => 'markings-tutorial',
                'label' => __('Tutorial: relatório de marcações'),
                'href' => route('secretaria.markings', ['tour' => NexusTutorials::MARKINGS]),
                'keywords' => 'tutorial ajuda marcacoes quem atende',
            ];
            $commands[] = [
                'id' => 'markings',
                'label' => __('Marcações'),
                'href' => route('secretaria.markings'),
                'keywords' => 'secretaria marcacoes',
            ];
            $commands[] = [
                'id' => 'agenda-report',
                'label' => __('Relatório da agenda'),
                'href' => route('secretaria.agenda-report'),
                'keywords' => 'secretaria agenda pdf caderno anual relatorio aprovar',
            ];
            $commands[] = [
                'id' => 'quem-atende',
                'label' => __('Quem atende'),
                'href' => route('secretaria.quem-atende'),
                'keywords' => 'secretaria comum igrejas ministerio',
            ];
        }
        if ($user->isSuperAdmin() || $user->can('editar_evento')) {
            $commands[] = [
                'id' => 'notices',
                'label' => __('Avisos do boletim'),
                'href' => route('secretaria.notices'),
                'keywords' => 'secretaria avisos',
            ];
            $commands[] = [
                'id' => 'changes',
                'label' => __('Alterações de culto'),
                'href' => route('secretaria.schedule-changes'),
                'keywords' => 'secretaria alteracoes',
            ];
            $commands[] = [
                'id' => 'collections',
                'label' => __('Coletas'),
                'href' => route('secretaria.collections'),
                'keywords' => 'secretaria coletas',
            ];
        }
        $commands[] = [
            'id' => 'profile',
            'label' => __('Perfil'),
            'href' => route('profile'),
            'keywords' => 'perfil',
        ];

        return $commands;
    }
}
