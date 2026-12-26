<?php

namespace App\Support;

final class NexusPermissionLabels
{
    /**
     * @var array<string, string>
     */
    private const LABELS = [
        'criar_evento' => 'Criar eventos',
        'editar_evento' => 'Editar eventos',
        'aprovar_evento' => 'Aprovar eventos',
        'cancelar_evento' => 'Cancelar eventos',
        'visualizar_evento' => 'Visualizar eventos',
        'importar_eventos' => 'Importar eventos',
        'excluir_evento' => 'Excluir eventos',
        'gerenciar_usuarios' => 'Gerenciar usuários',
        'aprovar_acesso' => 'Aprovar pedidos de acesso',
        'gerenciar_avisos' => 'Gerenciar avisos e catálogo',
        'gerenciar_mensagens_sistema' => 'Gerenciar mensagens do sistema',
        'excluir_catalogo_publico' => 'Excluir itens do catálogo público',
        'visualizar_relatorios' => 'Visualizar relatórios',
        'excluir_lista_batismos' => 'Excluir e restaurar lista de batismos',
        'excluir_relatorio_agenda' => 'Excluir e restaurar relatório da agenda',
        'gerenciar_regionais' => 'Gerenciar regionais',
        'gerenciar_administracoes' => 'Gerenciar administrações',
        'gerenciar_casas_oracao' => 'Gerenciar casas de oração',
        'gerenciar_enderecos' => 'Gerenciar locais e estacionamentos',
        'gerenciar_salas' => 'Gerenciar salas',
        'criar_reserva_sala' => 'Criar reservas de sala',
        'cancelar_reserva_sala' => 'Cancelar reservas de sala',
        'aprovar_reserva_sala' => 'Aprovar reservas de sala',
        'atuar_como_facilitador' => 'Atuar como facilitador',
        'moderar_conteudo' => 'Moderar conteúdo',
        'personificar_usuario' => 'Personificar usuário',
    ];

    public static function label(string $name): string
    {
        return self::LABELS[$name] ?? $name;
    }

    /**
     * @return array<string, string>
     */
    public static function all(): array
    {
        return self::LABELS;
    }
}
