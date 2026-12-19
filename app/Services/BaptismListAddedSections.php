<?php

namespace App\Services;

use App\Models\BaptismListReport;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Secções que a secretaria acrescenta à lista sem esperar por eventos: um tipo de evento
 * já cadastrado, ou uma categoria nova (tipo de evento novo, já marcado para o boletim).
 * Gravam na lista e no padrão da regional, para as próximas listas virem com elas.
 */
class BaptismListAddedSections
{
    /**
     * Tipos ativos que ainda não têm secção nesta lista e não caem numa secção fixa.
     *
     * @return Collection<int, EventType>
     */
    public function availableTypes(BaptismListReport $report): Collection
    {
        $present = BaptismListSections::blocks($report);

        return EventType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'meta'])
            ->filter(function (EventType $type) use ($present) {
                $key = BaptismListReportBuilder::sectionForType($type);

                return BaptismListSections::isTypeSection($key) && ! in_array($key, $present, true);
            })
            ->values();
    }

    public static function canCreateCategory(?User $user): bool
    {
        return $user !== null && ($user->isSuperAdmin() || $user->can('gerenciar_avisos'));
    }

    public function addType(BaptismListReport $report, int $eventTypeId, User $user): string
    {
        $type = $this->availableTypes($report)->firstWhere('id', $eventTypeId);
        if (! $type) {
            throw ValidationException::withMessages(['newSectionTypeId' => 'Escolha um tipo que ainda não tenha secção nesta lista.']);
        }

        $key = BaptismListReportBuilder::sectionForType($type);
        $this->save($report, [...BaptismListSections::addedKeys($report), $key]);
        $this->log($report, $user, 'baptism_list_section_added', 'Secção adicionada na lista de batismos', ['section' => $key, 'event_type_id' => $type->id]);

        return $key;
    }

    public function createCategory(BaptismListReport $report, string $name, User $user): string
    {
        if (! self::canCreateCategory($user)) {
            throw ValidationException::withMessages(['newCategoryName' => 'Sem permissão para cadastrar categorias (tipos de evento).']);
        }

        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        if ($name === '' || mb_strlen($name) > 120) {
            throw ValidationException::withMessages(['newCategoryName' => 'Informe o nome da categoria (até 120 caracteres).']);
        }
        if (EventType::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
            throw ValidationException::withMessages(['newCategoryName' => 'Já existe um tipo com este nome. Escolha-o na lista acima.']);
        }

        $slug = $this->uniqueSlug($name);
        if (! BaptismListSections::isTypeSection(BaptismListSections::TYPE_PREFIX.$slug)
            || BaptismListReportBuilder::sectionForType(new EventType(['slug' => $slug])) !== BaptismListSections::TYPE_PREFIX.$slug) {
            throw ValidationException::withMessages(['newCategoryName' => 'Este nome coincide com uma secção fixa do boletim. Use outro nome.']);
        }

        $type = DB::transaction(function () use ($report, $name, $slug) {
            $type = EventType::query()->create([
                'name' => $name,
                'slug' => $slug,
                'is_active' => true,
                'sort_order' => ((int) EventType::query()->max('sort_order')) + 10,
                'meta' => [
                    'default_include_on_baptism_list' => true,
                    'default_whatsapp_enabled' => true,
                    'report_section' => null,
                ],
            ]);
            $this->save($report, [...BaptismListSections::addedKeys($report), BaptismListSections::TYPE_PREFIX.$slug]);

            return $type;
        });

        $this->log($report, $user, 'baptism_list_category_created', 'Categoria nova criada na lista de batismos', [
            'section' => BaptismListSections::TYPE_PREFIX.$slug,
            'event_type_id' => $type->id,
            'name' => $name,
        ]);

        return BaptismListSections::TYPE_PREFIX.$slug;
    }

    /** Só sai uma secção adicionada à mão que esteja vazia nesta lista. */
    public function remove(BaptismListReport $report, string $key, User $user): void
    {
        if (! in_array($key, BaptismListSections::addedKeys($report), true)) {
            throw ValidationException::withMessages(['sectionOrder' => 'Esta secção não foi adicionada à mão.']);
        }
        if ($report->items->where('section_key', $key)->isNotEmpty()) {
            throw ValidationException::withMessages(['sectionOrder' => 'A secção tem eventos nesta lista. Oculte-a em vez de remover.']);
        }

        $this->save($report, array_values(array_diff(BaptismListSections::addedKeys($report), [$key])));
        $this->log($report, $user, 'baptism_list_section_removed', 'Secção adicionada removida da lista de batismos', ['section' => $key]);
    }

    /**
     * @param  list<string>  $keys
     */
    private function save(BaptismListReport $report, array $keys): void
    {
        $keys = array_values(array_unique($keys));
        DB::transaction(function () use ($report, $keys) {
            $report->update(['meta' => array_merge($report->meta ?? [], ['added_sections' => $keys])]);

            $regional = Regional::query()->lockForUpdate()->findOrFail($report->regional_id);
            $meta = $regional->meta ?? [];
            $meta['baptism_list'] = array_merge($meta['baptism_list'] ?? [], ['added_sections' => $keys]);
            $regional->update(['meta' => $meta]);
        });
    }

    /**
     * @param  array<string, mixed>  $properties
     */
    private function log(BaptismListReport $report, User $user, string $event, string $message, array $properties): void
    {
        activity()
            ->performedOn($report)
            ->causedBy($user)
            ->event($event)
            ->withProperties(['revision' => $report->revision] + $properties)
            ->log($message);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'tipo';
        $slug = $base;
        $suffix = 2;
        while (EventType::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
