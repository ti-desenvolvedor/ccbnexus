<?php

namespace App\Support;

use App\Models\AccessRequest;
use App\Models\Approval;
use App\Models\Event;
use App\Models\ImportBatch;
use App\Models\RoomReservation;
use App\Models\User;

final class NexusTutorials
{
    public const PANEL = 'panel';

    public const AGENDA = 'agenda-events';

    public const EVENT_CREATE = 'event-create';

    public const EVENT_BULK_EDIT = 'event-bulk-edit';

    public const EVENT_BULK_DELETE = 'event-bulk-delete';

    public const EVENT_IMPORT = 'event-import';

    public const RESERVATIONS = 'reservations';

    public const ACCESS_REQUESTS = 'access-requests';

    public const APPROVALS = 'approvals';

    public const BAPTISM_LIST = 'baptism-list';

    public const AGENDA_REPORT = 'agenda-report';

    public const MARKINGS = 'markings';

    public const SECRETARIA_BULLETIN = 'secretaria-bulletin';

    public const WHATSAPP_GROUPS = 'whatsapp-groups';

    public const USERS = 'users-access';

    public const IDS = [
        self::PANEL,
        self::AGENDA,
        self::EVENT_CREATE,
        self::EVENT_BULK_EDIT,
        self::EVENT_BULK_DELETE,
        self::EVENT_IMPORT,
        self::RESERVATIONS,
        self::ACCESS_REQUESTS,
        self::APPROVALS,
        self::BAPTISM_LIST,
        self::AGENDA_REPORT,
        self::MARKINGS,
        self::SECRETARIA_BULLETIN,
        self::WHATSAPP_GROUPS,
        self::USERS,
    ];

    /**
     * @return list<array{id: string, title: string, description: string, duration: string, href: ?string, seen: bool}>
     */
    public static function forUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $seen = $user->tutorialsSeen();
        $tutorials = [self::entry(
            self::PANEL,
            __('Tour pelo painel'),
            __('Menu, contexto ativo, busca, atalhos e o que cada área libera no seu acesso. Nada é gravado.'),
            __('2 min'),
            null,
            $seen,
            isset($seen[self::PANEL]) || ! $user->needsOnboarding(),
        )];

        if (self::canOpen(self::AGENDA, $user)) {
            $tutorials[] = self::entry(
                self::AGENDA,
                __('Tutorial: usar a agenda'),
                __('Vistas, ocorrências e séries, filtros, duplicar, alterar só uma data e onde ficam o lote e o relatório.'),
                __('3 min'),
                route('agenda.events.index', ['tour' => self::AGENDA]),
                $seen,
            );
        }

        if (self::canOpen(self::EVENT_CREATE, $user)) {
            $tutorials[] = self::entry(
                self::EVENT_CREATE,
                __('Demonstração: cadastrar um evento'),
                __('Passo a passo no formulário real, com um evento de exemplo: dados, local, público, recorrência, estrutura e avisos. Nada é salvo.'),
                __('4 min'),
                route('agenda.events.create', ['tour' => self::EVENT_CREATE]),
                $seen,
            );
        }

        if (self::canOpen(self::EVENT_BULK_EDIT, $user)) {
            $tutorials[] = self::entry(
                self::EVENT_BULK_EDIT,
                __('Tutorial: editar eventos em lote'),
                __('Público na lista, estrutura e avisos em vários eventos. Só muda o que você escolher. O tutorial não aplica nada.'),
                __('3 min'),
                route('agenda.events.bulk-edit', ['tour' => self::EVENT_BULK_EDIT]),
                $seen,
            );
        }

        if (self::canOpen(self::EVENT_BULK_DELETE, $user)) {
            $tutorials[] = self::entry(
                self::EVENT_BULK_DELETE,
                __('Tutorial: excluir eventos em lote'),
                __('Busca, duplicados, motivo obrigatório e o que a exclusão definitiva tira da agenda. Nada é excluído.'),
                __('2 min'),
                route('agenda.events.bulk-delete', ['tour' => self::EVENT_BULK_DELETE]),
                $seen,
            );
        }

        if (self::canOpen(self::EVENT_IMPORT, $user)) {
            $tutorials[] = self::entry(
                self::EVENT_IMPORT,
                __('Tutorial: importar eventos'),
                __('Modelo da regional, envio da planilha, leitura, conflitos e confirmação. Nada entra na agenda neste tutorial.'),
                __('3 min'),
                route('agenda.imports.create', ['tour' => self::EVENT_IMPORT]),
                $seen,
            );
        }

        if (self::canOpen(self::RESERVATIONS, $user)) {
            $tutorials[] = self::entry(
                self::RESERVATIONS,
                __('Tutorial: reservas de salas'),
                __('Lista, calendário, conflito de horário e aprovação com justificativa. O tutorial não reserva nem decide.'),
                __('3 min'),
                route('infrastructure.room-reservations.index', ['tour' => self::RESERVATIONS]),
                $seen,
            );
        }

        if (self::canOpen(self::ACCESS_REQUESTS, $user)) {
            $tutorials[] = self::entry(
                self::ACCESS_REQUESTS,
                __('Tutorial: pedidos de acesso'),
                __('O que conferir no pedido, justificativa obrigatória e o que acontece ao aprovar ou rejeitar. Nada é decidido.'),
                __('2 min'),
                route('access.requests.index', ['tour' => self::ACCESS_REQUESTS]),
                $seen,
            );
        }

        if (self::canOpen(self::APPROVALS, $user)) {
            $tutorials[] = self::entry(
                self::APPROVALS,
                __('Tutorial: fila de aprovações'),
                __('Eventos pendentes da sua regional, justificativa e o efeito de aprovar ou rejeitar. Nada é publicado.'),
                __('2 min'),
                route('agenda.approvals.index', ['tour' => self::APPROVALS]),
                $seen,
            );
        }

        if (self::canOpen(self::BAPTISM_LIST, $user)) {
            $tutorials[] = self::entry(
                self::BAPTISM_LIST,
                __('Tutorial: Lista de Batismos e Diversos'),
                __('Datas, revisões, PDF, Word e Destaque. Gerar, compartilhar, verificar e aprovar só quando o acesso libera. Lista aprovada fica como foi. Nada é alterado.'),
                __('8 min'),
                route('secretaria.baptism-list', ['tour' => self::BAPTISM_LIST]),
                $seen,
            );
            $tutorials[] = self::entry(
                self::AGENDA_REPORT,
                __('Tutorial: relatório da agenda'),
                __('Ano, filtros, páginas e a folha. Gerar, aprovar e compartilhar só quando o acesso libera. Nada é gerado nem aprovado.'),
                __('4 min'),
                route('secretaria.agenda-report', ['tour' => self::AGENDA_REPORT]),
                $seen,
            );
            $tutorials[] = self::entry(
                self::MARKINGS,
                __('Tutorial: relatório de marcações'),
                __('Quem atende no período, o que falta marcar e a exportação. Cadastrar pessoa só quando o acesso escreve. O tutorial não grava marcação.'),
                __('3 min'),
                route('secretaria.markings', ['tour' => self::MARKINGS]),
                $seen,
            );
        }

        if (self::canOpen(self::SECRETARIA_BULLETIN, $user)) {
            $tutorials[] = self::entry(
                self::SECRETARIA_BULLETIN,
                __('Tutorial: avisos do boletim'),
                __('Vigência, avisos permanentes e regionais ou locais. Alterações de culto e coletas seguem a mesma regra de período. Nada é salvo.'),
                __('2 min'),
                route('secretaria.notices', ['tour' => self::SECRETARIA_BULLETIN]),
                $seen,
            );
        }

        if (self::canOpen(self::WHATSAPP_GROUPS, $user)) {
            $tutorials[] = self::entry(
                self::WHATSAPP_GROUPS,
                __('Tutorial: grupos WhatsApp'),
                __('Cadastro na regional ativa, desativar, reativar e remover. O tutorial não grava grupo.'),
                __('2 min'),
                route('secretaria.whatsapp-groups', ['tour' => self::WHATSAPP_GROUPS]),
                $seen,
            );
        }

        if (self::canOpen(self::USERS, $user)) {
            $tutorials[] = self::entry(
                self::USERS,
                __('Tutorial: usuários e acessos'),
                __('Lista, ficha e acessos escopados. Enviar link de senha e personificar só quando o acesso libera. Nada é alterado.'),
                __('3 min'),
                route('users.index', ['tour' => self::USERS]),
                $seen,
            );
        }

        return $tutorials;
    }

    public static function canSeeBaptismList(User $user): bool
    {
        return $user->isSuperAdmin() || $user->can('visualizar_relatorios');
    }

    public static function canSeeBulletin(User $user): bool
    {
        return $user->isSuperAdmin()
            || $user->can('editar_evento')
            || $user->can('visualizar_relatorios');
    }

    /**
     * A fila exige viewAny e a rota exige can:aprovar_acesso. Super-admin passa nos dois.
     */
    public static function canSeeAccessRequests(User $user): bool
    {
        return $user->can('viewAny', AccessRequest::class)
            && $user->can('aprovar_acesso');
    }

    public static function canSeeUsers(User $user): bool
    {
        return $user->can('viewAny', User::class);
    }

    public static function canOpen(string $id, User $user): bool
    {
        return match ($id) {
            self::PANEL => true,
            self::AGENDA => $user->can('viewAny', Event::class),
            self::EVENT_CREATE => $user->can('create', Event::class),
            self::EVENT_BULK_EDIT => $user->can('updateAny', Event::class),
            self::EVENT_BULK_DELETE => $user->can('deleteAny', Event::class),
            self::EVENT_IMPORT => $user->can('create', ImportBatch::class),
            self::RESERVATIONS => $user->can('viewAny', RoomReservation::class),
            self::ACCESS_REQUESTS => self::canSeeAccessRequests($user),
            self::APPROVALS => $user->can('viewAny', Approval::class),
            self::BAPTISM_LIST, self::AGENDA_REPORT, self::MARKINGS => self::canSeeBaptismList($user),
            self::SECRETARIA_BULLETIN => self::canSeeBulletin($user),
            self::WHATSAPP_GROUPS => $user->canMaintainSecretaria(),
            self::USERS => self::canSeeUsers($user),
            default => false,
        };
    }

    /**
     * @param  array<string, string>  $seen
     * @return array{id: string, title: string, description: string, duration: string, href: ?string, seen: bool}
     */
    private static function entry(
        string $id,
        string $title,
        string $description,
        string $duration,
        ?string $href,
        array $seen,
        ?bool $seenOverride = null,
    ): array {
        return [
            'id' => $id,
            'title' => $title,
            'description' => $description,
            'duration' => $duration,
            'href' => $href,
            'seen' => $seenOverride ?? isset($seen[$id]),
        ];
    }
}
