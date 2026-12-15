<?php

namespace App\Support;

use App\Models\Approval;
use App\Models\Event;
use App\Models\RoomReservation;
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
        if ($user->can('manage', \App\Models\SystemMessage::class)) {
            $commands[] = [
                'id' => 'messages-manage',
                'label' => __('Gerir mensagens'),
                'href' => route('messaging.operator'),
                'keywords' => 'gerir mensagens avisos',
            ];
        }
        if ($user->can('analyze', \App\Models\SystemMessage::class)) {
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
        if ($user->can('viewAny', Approval::class)) {
            $commands[] = [
                'id' => 'approvals',
                'label' => __('Fila de aprovações'),
                'href' => route('agenda.approvals.index'),
                'keywords' => 'aprovações',
            ];
        }
        if ($user->can('viewAny', Event::class)) {
            $commands[] = [
                'id' => 'events',
                'label' => __('Eventos'),
                'href' => route('agenda.events.index'),
                'keywords' => 'eventos agenda g e',
                'keys' => 'e',
            ];
            if ($user->can('create', Event::class)) {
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
        }
        if ($user->can('create', \App\Models\ImportBatch::class)) {
            $commands[] = [
                'id' => 'import-events',
                'label' => __('Importar eventos de planilha'),
                'href' => route('agenda.imports.create'),
                'keywords' => 'importar planilha excel xlsx csv eventos',
            ];
        }
        if ($user->can('viewAny', RoomReservation::class)) {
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
        }
        if ($user->can('viewAny', User::class)) {
            $commands[] = [
                'id' => 'users',
                'label' => __('Usuários'),
                'href' => route('users.index'),
                'keywords' => 'usuarios utilizadores users g u',
                'keys' => 'u',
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
                'label' => __('Modelos dos tipos de evento'),
                'href' => route('agenda.event-type-templates'),
                'keywords' => 'modelo template descricao rrm ra organistas',
            ];
        }
        if ($user->isSuperAdmin() || $user->can('visualizar_relatorios')) {
            $commands[] = [
                'id' => 'baptism',
                'label' => __('Lista de batismos'),
                'href' => route('secretaria.baptism-list'),
                'keywords' => 'secretaria batismos boletim',
            ];
            $commands[] = [
                'id' => 'markings',
                'label' => __('Marcações'),
                'href' => route('secretaria.markings'),
                'keywords' => 'secretaria marcacoes',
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
