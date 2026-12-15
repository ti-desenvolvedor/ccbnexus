<?php

namespace App\Services\Imports;

use App\Models\Administration;
use App\Models\EventType;
use App\Models\Location;
use App\Models\MeetingRoom;
use App\Models\PrayerHouse;
use App\Models\PublicPosition;
use App\Models\Regional;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Modelo de planilha com um exemplo por tipo de evento e os catálogos da regional ativa.
 */
class EventImportTemplate
{
    private const COLUMNS = [
        'tipo_evento', 'titulo', 'data', 'inicio', 'fim', 'casa_ou_local', 'administracao',
        'sala', 'status', 'atende', 'publico_cargos', 'boletim', 'whatsapp', 'observacoes', 'chave_externa',
    ];

    private const TIMES = [
        'santa-ceia' => ['19:30', '21:30'],
        'batismo' => ['09:00', '11:00'],
        'reuniao' => ['14:00', '16:00'],
        'ensaio-regional' => ['15:00', '17:30'],
        'treinamento' => ['08:30', '12:00'],
    ];

    public function build(int $regionalId): Spreadsheet
    {
        $regional = Regional::query()->findOrFail($regionalId);
        $adminIds = Administration::query()->where('regional_id', $regionalId)->where('is_active', true)->pluck('id')->all();
        $houses = PrayerHouse::query()->where('is_active', true)->whereIn('administration_id', $adminIds ?: [0])->orderBy('name')->get(['id', 'name', 'administration_id']);
        $types = EventType::query()->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();

        $spreadsheet = new Spreadsheet;
        $spreadsheet->getProperties()->setCreator('CCB Nexus')->setTitle('Modelo de importação de eventos — '.$regional->name);

        $events = $spreadsheet->getActiveSheet();
        $events->setTitle('Eventos');
        $this->writeHeader($events, self::COLUMNS);

        $base = CarbonImmutable::now()->addMonthNoOverflow()->startOfMonth();
        $place = $houses->first()?->name ?? 'Nome da casa de oração';
        $r = 2;
        foreach ($types->take(10) as $i => $type) {
            $date = $base->addDays($i * 3);
            [$start, $end] = self::TIMES[$type->slug] ?? ['19:30', '21:00'];
            $this->writeRow($events, $r++, [
                $type->slug,
                $type->name,
                $date->format('d/m/Y'),
                $start,
                $end,
                $type->allowsAdministrationScope() ? $place : '',
                '',
                '',
                'rascunho',
                '',
                '',
                'sim',
                'não',
                'Exemplo — apague esta linha',
                Str::upper(Str::limit(str_replace('-', '', $type->slug), 6, '')).'-'.$date->format('Y-m-d'),
            ]);
        }
        foreach (range(1, count(self::COLUMNS)) as $c) {
            $events->getColumnDimensionByColumn($c)->setAutoSize(true);
        }
        $events->freezePane('A2');

        $this->instructions($spreadsheet->createSheet(), $regional->name);
        $this->lists($spreadsheet->createSheet(), $regionalId, $adminIds, $houses, $types);

        $spreadsheet->setActiveSheetIndex(0);

        return $spreadsheet;
    }

    private function instructions(Worksheet $sheet, string $regionalName): void
    {
        $sheet->setTitle('Instruções');
        $lines = [
            ['Importação de eventos — '.$regionalName],
            [''],
            ['Coluna', 'Obrigatória', 'Como preencher'],
            ['tipo_evento', 'Sim', 'Código ou nome do tipo (aba Listas válidas). Ex.: santa-ceia, batismo.'],
            ['titulo', 'Não', 'Se vazio, usa o nome do tipo.'],
            ['data', 'Sim', 'dd/mm/aaaa. Ex.: 08/03/2027.'],
            ['inicio', 'Sim', 'hh:mm. Ex.: 19:30.'],
            ['fim', 'Não', 'hh:mm. Se vazio, o evento dura 2 horas.'],
            ['casa_ou_local', 'Não', 'Nome da casa de oração ou do local cadastrado nesta regional.'],
            ['administracao', 'Não', 'Só para tipos que aceitam administração. Se vazio, usa a da casa ou do contexto.'],
            ['sala', 'Não', 'Nome da sala de reunião. Conflitos de horário aparecem na revisão.'],
            ['status', 'Não', 'rascunho (padrão), pendente ou publicado. Publicado só vale para quem aprova.'],
            ['atende', 'Não', 'Nome de quem atende. Se for do cadastro do ministério, vincula automaticamente.'],
            ['publico_cargos', 'Não', 'Cargos separados por ponto e vírgula (código ou nome).'],
            ['boletim', 'Não', 'sim ou não. Entra na Lista de Batismos (padrão: sim).'],
            ['whatsapp', 'Não', 'sim ou não. Usa o template padrão da regional (padrão: não).'],
            ['observacoes', 'Não', 'Texto livre que vai para a descrição.'],
            ['chave_externa', 'Não', 'Código seu e único por evento. Reenviar a planilha com a mesma chave mostra o evento já importado em vez de duplicar.'],
            [''],
            ['Depois do envio você revisa todas as linhas, decide os conflitos (manter, substituir ou criar) e só então confirma. Nada é gravado antes da confirmação.'],
        ];
        foreach ($lines as $i => $line) {
            foreach ($line as $c => $text) {
                $sheet->setCellValueExplicit([$c + 1, $i + 1], $text, DataType::TYPE_STRING);
            }
        }
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A3:C3')->getFont()->setBold(true);
        $sheet->getColumnDimension('A')->setWidth(18);
        $sheet->getColumnDimension('B')->setWidth(13);
        $sheet->getColumnDimension('C')->setWidth(110);
    }

    /**
     * @param  list<int>  $adminIds
     */
    private function lists(Worksheet $sheet, int $regionalId, array $adminIds, $houses, $types): void
    {
        $sheet->setTitle('Listas válidas');
        $administrations = Administration::query()->whereIn('id', $adminIds ?: [0])->orderBy('name')->pluck('name')->all();
        $locations = Location::query()
            ->where(fn ($q) => $q->where('regional_id', $regionalId)->orWhereIn('administration_id', $adminIds ?: [0]))
            ->orderBy('name')->pluck('name')->all();
        $rooms = MeetingRoom::query()
            ->where('is_active', true)
            ->where(function ($q) use ($adminIds, $houses) {
                $q->where(fn ($a) => $a->where('owner_type', (new Administration)->getMorphClass())->whereIn('owner_id', $adminIds ?: [0]))
                    ->orWhere(fn ($h) => $h->where('owner_type', (new PrayerHouse)->getMorphClass())->whereIn('owner_id', $houses->pluck('id')->all() ?: [0]));
            })
            ->orderBy('name')->pluck('name')->unique()->values()->all();
        $positions = PublicPosition::query()->active()->forRegionalContext($regionalId)->orderBy('name')->get(['name', 'slug']);

        $columns = [
            'Tipo (código)' => $types->pluck('slug')->all(),
            'Tipo (nome)' => $types->pluck('name')->all(),
            'Casas de oração' => $houses->pluck('name')->all(),
            'Locais' => $locations,
            'Administrações' => $administrations,
            'Salas' => $rooms,
            'Cargos (código)' => $positions->pluck('slug')->all(),
            'Cargos (nome)' => $positions->pluck('name')->all(),
        ];

        $this->writeHeader($sheet, array_keys($columns));
        $c = 1;
        foreach ($columns as $values) {
            foreach (array_values($values) as $i => $value) {
                $sheet->setCellValueExplicit([$c, $i + 2], (string) $value, DataType::TYPE_STRING);
            }
            $sheet->getColumnDimensionByColumn($c)->setAutoSize(true);
            $c++;
        }
        $sheet->freezePane('A2');
    }

    /**
     * @param  list<string>  $headers
     */
    private function writeHeader(Worksheet $sheet, array $headers): void
    {
        foreach ($headers as $i => $header) {
            $sheet->setCellValueExplicit([$i + 1, 1], $header, DataType::TYPE_STRING);
        }
        $last = Coordinate::stringFromColumnIndex(count($headers));
        $style = $sheet->getStyle("A1:{$last}1");
        $style->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E3A8A');
    }

    /**
     * @param  list<string>  $values
     */
    private function writeRow(Worksheet $sheet, int $row, array $values): void
    {
        foreach ($values as $i => $value) {
            $sheet->setCellValueExplicit([$i + 1, $row], $value, DataType::TYPE_STRING);
        }
    }
}
