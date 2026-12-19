<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\Regional;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Ordem das secções da lista: grava a cópia nesta lista e o padrão da regional (próximas listas).
 */
class BaptismListSectionOrder
{
    /**
     * Troca a secção com a vizinha entre as secções mostradas na tela (ou todas, sem lista).
     *
     * @param  list<string>|null  $shown
     */
    public function move(BaptismListReport $report, string $key, string $direction, User $user, ?array $shown = null): void
    {
        $blocks = BaptismListSections::blocks($report);
        $scope = array_values(array_filter($shown ?? $blocks, fn ($k) => in_array($k, $blocks, true)));
        $at = array_search($key, $scope, true);
        if ($at === false || ! in_array($direction, ['up', 'down'], true)) {
            throw ValidationException::withMessages(['sectionOrder' => 'Secção inválida.']);
        }
        $to = $direction === 'up' ? $at - 1 : $at + 1;
        if ($to < 0 || $to >= count($scope)) {
            return;
        }
        [$scope[$at], $scope[$to]] = [$scope[$to], $scope[$at]];

        $this->reorder($report, $scope, $user);
    }

    /**
     * Nova sequência para as secções indicadas; as restantes ficam nos seus lugares.
     *
     * @param  array<mixed>  $keys
     */
    public function reorder(BaptismListReport $report, array $keys, User $user): void
    {
        $current = BaptismListSections::blocks($report);
        $keys = array_values(array_unique(array_filter(
            $keys,
            fn ($key) => is_string($key) && in_array($key, $current, true),
        )));
        if ($keys === []) {
            throw ValidationException::withMessages(['sectionOrder' => 'Secção inválida.']);
        }

        $queue = $keys;
        $order = [];
        foreach ($current as $key) {
            $order[] = in_array($key, $keys, true) ? array_shift($queue) : $key;
        }

        $this->save($report, $order, $user);
    }

    /**
     * Move uma secção para a posição dela entre as secções mostradas na tela.
     *
     * @param  list<string>  $shown
     */
    public function place(BaptismListReport $report, string $key, int $position, array $shown, User $user): void
    {
        $shown = array_values(array_filter($shown, fn ($k) => $k !== $key));
        if (! in_array($key, BaptismListSections::blocks($report), true)) {
            throw ValidationException::withMessages(['sectionOrder' => 'Secção inválida.']);
        }
        array_splice($shown, max(0, min($position, count($shown))), 0, [$key]);

        $this->reorder($report, $shown, $user);
    }

    public function reset(BaptismListReport $report, User $user): void
    {
        $before = BaptismListSections::blocks($report);
        DB::transaction(function () use ($report) {
            $meta = $report->meta ?? [];
            unset($meta['section_order']);
            $report->update(['meta' => $meta]);
            self::forgetRegionalDefault((int) $report->regional_id);
        });
        $after = BaptismListSections::blocks($report->fresh(['items']));
        if ($before !== $after) {
            $this->log($report, $user, $before, $after);
        }
    }

    public static function forgetRegionalDefault(int $regionalId): void
    {
        $regional = Regional::query()->lockForUpdate()->find($regionalId);
        if (! $regional) {
            return;
        }
        $meta = $regional->meta ?? [];
        if (! isset($meta['baptism_list']['section_order'])) {
            return;
        }
        unset($meta['baptism_list']['section_order']);
        if (($meta['baptism_list'] ?? []) === []) {
            unset($meta['baptism_list']);
        }
        $regional->update(['meta' => $meta]);
    }

    /**
     * @param  list<string>  $order
     */
    private function save(BaptismListReport $report, array $order, User $user): void
    {
        $before = BaptismListSections::blocks($report);
        $order = BaptismListSections::merge($order, BaptismListSections::typeKeys($report));
        if ($before === $order) {
            return;
        }

        DB::transaction(function () use ($report, $order) {
            $report->update(['meta' => array_merge($report->meta ?? [], ['section_order' => $order])]);

            $regional = Regional::query()->lockForUpdate()->findOrFail($report->regional_id);
            $meta = $regional->meta ?? [];
            $meta['baptism_list'] = array_merge($meta['baptism_list'] ?? [], ['section_order' => $order]);
            $regional->update(['meta' => $meta]);
        });

        $this->log($report, $user, $before, $order);
    }

    /**
     * @param  list<string>  $before
     * @param  list<string>  $after
     */
    private function log(BaptismListReport $report, User $user, array $before, array $after): void
    {
        activity()
            ->performedOn($report)
            ->causedBy($user)
            ->event('baptism_list_section_order_updated')
            ->withProperties(['revision' => $report->revision, 'before' => $before, 'after' => $after])
            ->log('Ordem das secções alterada na lista de batismos');
    }
}
