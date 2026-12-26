<?php

namespace App\Support;

/**
 * Último endereço da listagem da agenda (vista, filtros, período, página) para as telas
 * abertas a partir dela voltarem ao mesmo ponto, mesmo quando o referer se perde.
 */
class AgendaListReturn
{
    private const SESSION_KEY = 'agenda.list_return_query';

    /**
     * @param  array<string, scalar|null>  $query
     */
    public static function remember(array $query): void
    {
        $query = array_filter($query, fn ($value) => $value !== null && $value !== '');

        session([self::SESSION_KEY => $query]);
    }

    /**
     * Referer da própria listagem tem prioridade; senão, o último estado guardado; senão, a listagem limpa.
     */
    public static function url(?string $referer = null): string
    {
        $fromReferer = self::fromReferer((string) $referer);
        if ($fromReferer !== '') {
            return $fromReferer;
        }

        $query = session(self::SESSION_KEY);
        $index = route('agenda.events.index');

        return is_array($query) && $query !== [] ? $index.'?'.http_build_query($query) : $index;
    }

    public static function fromReferer(string $referer): string
    {
        if ($referer === '') {
            return '';
        }

        $index = route('agenda.events.index');
        $from = parse_url($referer);
        $target = parse_url($index);
        if (! is_array($from) || ($from['host'] ?? null) !== ($target['host'] ?? null)
            || rtrim($from['path'] ?? '', '/') !== rtrim($target['path'] ?? '', '/')) {
            return '';
        }

        $query = (string) ($from['query'] ?? '');

        return $query === '' ? $index : $index.'?'.$query;
    }
}
