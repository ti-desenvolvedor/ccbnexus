<?php

namespace Tests\Feature;

use App\Livewire\Agenda\EventImportWizard;
use App\Livewire\Agenda\ImportHistory;
use App\Models\Event;
use App\Models\EventType;
use App\Models\ImportBatch;
use App\Models\ImportRow;
use App\Models\Location;
use App\Models\PrayerHouse;
use App\Models\User;
use App\Services\Imports\EventImportTemplate;
use App\Services\Imports\ImportBatchService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Support\CreatesRbacPersonas;
use Tests\Support\RbacPersonaGraph;
use Tests\TestCase;

class EventImportTest extends TestCase
{
    use CreatesRbacPersonas;
    use RefreshDatabase;

    private RbacPersonaGraph $g;

    private PrayerHouse $house;

    private Location $location;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        config(['nexus.imports.queue_connection' => null]);
        $this->seedRbacPermissions();

        foreach ([
            ['Santa Ceia', 'santa-ceia', ['regional', 'administration']],
            ['Batismo', 'batismo', ['regional']],
            ['Reunião', 'reuniao', ['regional', 'administration']],
            ['Ensaio Regional', 'ensaio-regional', ['regional']],
        ] as $i => [$name, $slug, $scopes]) {
            EventType::query()->create([
                'name' => $name,
                'slug' => $slug,
                'is_active' => true,
                'sort_order' => $i + 1,
                'meta' => ['allowed_scopes' => $scopes],
            ]);
        }

        $this->g = $this->makeRbacPersonaGraph(withEvents: false);
        $this->location = Location::query()->create([
            'administration_id' => $this->g->itapecerica->id,
            'name' => 'Endereço Jardim Santa Rosa',
        ]);
        $this->house = PrayerHouse::query()->create([
            'administration_id' => $this->g->itapecerica->id,
            'location_id' => $this->location->id,
            'name' => 'Jardim Santa Rosa',
            'slug' => 'jardim-santa-rosa',
            'is_active' => true,
        ]);
    }

    public function test_template_has_one_example_per_type_and_imports_end_to_end(): void
    {
        $user = $this->g->secretariaRegional;
        $spreadsheet = app(EventImportTemplate::class)->build($this->g->embu->id);
        $this->assertSame(['Eventos', 'Instruções', 'Listas válidas'], $spreadsheet->getSheetNames());

        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $file = new UploadedFile($path, 'modelo.xlsx', null, null, true);

        $batch = $this->startAndProcess($user, $file);

        $this->assertSame(ImportBatch::STATUS_REVIEW, $batch->status);
        $this->assertSame(4, $batch->total_rows);
        $this->assertSame(4, $batch->valid_rows, json_encode($batch->rows()->pluck('errors')));
        $this->assertTrue($batch->steps()->where('key', 'review')->exists());

        $batch = app(ImportBatchService::class)->confirm($batch, $user, null);
        $batch = $this->drain($batch);

        $this->assertSame(ImportBatch::STATUS_COMPLETED, $batch->status);
        $this->assertSame(4, $batch->created_count);
        $this->assertSame(100, $batch->progress);
        $this->assertSame(4, Event::query()->where('regional_id', $this->g->embu->id)->where('meta->import_batch_id', $batch->id)->count());

        $ceia = Event::query()->where('title', 'Santa Ceia')->firstOrFail();
        $this->assertSame('draft', $ceia->status);
        $this->assertSame($this->location->id, $ceia->location_id);
        $this->assertNull($ceia->administration_id, 'Atribuição regional sem administração no contexto grava evento regional.');
        $this->assertNotNull(ImportRow::query()->where('event_id', $ceia->id)->value('after'));
    }

    public function test_conflicts_are_detected_and_replace_requires_justification(): void
    {
        $user = $this->g->secretariaRegional;
        $ceia = EventType::query()->where('slug', 'santa-ceia')->firstOrFail();
        $existing = Event::query()->create([
            'regional_id' => $this->g->embu->id,
            'administration_id' => null,
            'event_type_id' => $ceia->id,
            'title' => 'Santa Ceia antiga',
            'starts_at' => '2027-03-08 19:00:00',
            'ends_at' => '2027-03-08 21:00:00',
            'location_id' => $this->location->id,
            'status' => 'published',
        ]);

        $csv = implode("\n", [
            'tipo_evento;titulo;data;inicio;fim;casa_ou_local;status',
            'santa-ceia;Santa Ceia;08/03/2027;19:30;21:30;Jardim Santa Rosa;rascunho',
            'batismo;Batismo;14/03/2027;09:00;11:00;;rascunho',
            'batismo;Batismo repetido;14/03/2027;09:00;11:00;;rascunho',
            'culto-inexistente;X;15/03/2027;10:00;;;',
            'reuniao;Data ruim;31/02/2027;10:00;;;',
        ]);

        $batch = $this->startAndProcess($user, UploadedFile::fake()->createWithContent('agenda.csv', $csv));
        $rows = $batch->rows()->orderBy('row_number')->get()->keyBy('row_number');

        $this->assertSame(ImportRow::STATUS_CONFLICT, $rows[2]->status);
        $this->assertSame(ImportRow::CONFLICT_DUPLICATE, $rows[2]->conflict_type);
        $this->assertSame($existing->id, $rows[2]->conflict_event_id);
        $this->assertSame('Santa Ceia antiga', $rows[2]->display['existing']['Título']);
        $this->assertSame(ImportRow::STATUS_VALID, $rows[3]->status);
        $this->assertSame(ImportRow::CONFLICT_IN_FILE, $rows[4]->conflict_type);
        $this->assertSame(ImportRow::STATUS_INVALID, $rows[5]->status);
        $this->assertStringContainsString('culto-inexistente', $rows[5]->errors[0]);
        $this->assertSame(ImportRow::STATUS_INVALID, $rows[6]->status);

        $service = app(ImportBatchService::class);

        try {
            $service->confirm($batch, $user, null);
            $this->fail('Confirmar com conflitos pendentes deveria falhar.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('confirm', $e->errors());
        }

        $service->resolve($batch, $rows[2], ImportRow::RESOLUTION_REPLACE, $user);
        $service->resolve($batch, $rows[4], ImportRow::RESOLUTION_SKIP, $user);

        try {
            $service->confirm($batch->fresh(), $user, 'curta');
            $this->fail('Substituir sem justificativa deveria falhar.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('justification', $e->errors());
        }

        $batch = $this->drain($service->confirm($batch->fresh(), $user, 'Agenda 2027 revisada pela secretaria.'));

        $this->assertSame(ImportBatch::STATUS_COMPLETED, $batch->status);
        $this->assertSame(1, $batch->created_count);
        $this->assertSame(1, $batch->updated_count);
        $this->assertSame(3, $batch->skipped_count);
        $this->assertSame('Agenda 2027 revisada pela secretaria.', $batch->justification);

        $existing->refresh();
        $this->assertSame('Santa Ceia', $existing->title);
        $this->assertSame('published', $existing->status, 'Substituir mantém a situação do existente.');
        $this->assertSame('19:30', $existing->starts_at->format('H:i'));

        $replaced = $rows[2]->fresh();
        $this->assertSame('updated', $replaced->applied_action);
        $this->assertSame('Santa Ceia antiga', $replaced->before['Título']);
        $this->assertSame('Santa Ceia', $replaced->after['Título']);
        $this->assertSame(2, Event::query()->count());
    }

    public function test_external_key_reimport_is_a_conflict_not_a_duplicate(): void
    {
        $user = $this->g->secretariaRegional;
        $csv = "tipo_evento,data,inicio,chave_externa\nbatismo,14/03/2027,09:00,BAT-2027-03\n";
        $service = app(ImportBatchService::class);

        $first = $this->startAndProcess($user, UploadedFile::fake()->createWithContent('a.csv', $csv));
        $this->drain($service->confirm($first, $user, null));
        $this->assertSame(1, Event::query()->count());

        $second = $this->startAndProcess($user, UploadedFile::fake()->createWithContent('a.csv', $csv));
        $row = $second->rows()->firstOrFail();
        $this->assertSame(ImportRow::CONFLICT_EXTERNAL_KEY, $row->conflict_type);
        $this->assertTrue($second->steps()->where('key', 'duplicate_file')->exists());

        $service->bulkResolve($second, ImportRow::RESOLUTION_KEEP, $user);
        $done = $this->drain($service->confirm($second->fresh(), $user, null));

        $this->assertSame(ImportBatch::STATUS_COMPLETED, $done->status);
        $this->assertSame(0, $done->created_count);
        $this->assertSame(1, Event::query()->count());
    }

    public function test_rows_outside_user_event_types_are_invalid(): void
    {
        session(['nexus.active_administration_id' => $this->g->itapecerica->id]);
        $user = $this->g->secretariaItap;
        $csv = "tipo_evento,data,inicio,casa_ou_local\nbatismo,14/03/2027,09:00,\nreuniao,15/03/2027,19:00,Jardim Santa Rosa\n";

        $batch = $this->startAndProcess($user, UploadedFile::fake()->createWithContent('b.csv', $csv), $this->g->itapecerica->id);
        $rows = $batch->rows()->orderBy('row_number')->get();

        $this->assertSame(ImportRow::STATUS_INVALID, $rows[0]->status);
        $this->assertStringContainsString('Você não pode criar', implode(' ', $rows[0]->errors));
        $this->assertSame(ImportRow::STATUS_VALID, $rows[1]->status);
    }

    public function test_formula_cells_are_rejected(): void
    {
        $csv = "tipo_evento,titulo,data,inicio\nbatismo,=HYPERLINK(\"http://x\"),14/03/2027,09:00\n";
        $batch = $this->startAndProcess($this->g->secretariaRegional, UploadedFile::fake()->createWithContent('f.csv', $csv));

        $row = $batch->rows()->firstOrFail();
        $this->assertSame(ImportRow::STATUS_INVALID, $row->status);
        $this->assertStringContainsString('Fórmulas', implode(' ', $row->errors));
    }

    public function test_missing_required_columns_fails_with_message(): void
    {
        $batch = $this->startAndProcess($this->g->secretariaRegional, UploadedFile::fake()->createWithContent('x.csv', "titulo,local\nAlgo,Casa\n"));

        $this->assertSame(ImportBatch::STATUS_FAILED, $batch->status);
        $this->assertStringContainsString('tipo_evento', $batch->error_message);
    }

    public function test_other_regional_and_users_without_permission_cannot_see_batches(): void
    {
        $batch = $this->startAndProcess($this->g->secretariaRegional, UploadedFile::fake()->createWithContent('a.csv', "tipo_evento,data,inicio\nbatismo,14/03/2027,09:00\n"));

        $outsider = $this->rbacPersona('Secretaria', $this->g->otherRegional);
        $this->actingAs($outsider)->get(route('agenda.imports.show', $batch))->assertForbidden();

        $this->actingAs($this->g->visualizadorEmbu)->get(route('agenda.imports.create'))->assertForbidden();
        $this->actingAs($this->g->visualizadorEmbu)->get(route('agenda.imports.index'))->assertForbidden();
        $this->actingAs($this->g->visualizadorEmbu)->get(route('agenda.imports.template'))->assertForbidden();

        session(['nexus.active_regional_id' => $this->g->otherRegional->id]);
        Livewire::actingAs($outsider)->test(ImportHistory::class)->assertDontSee('a.csv');
    }

    public function test_only_owner_reviews_and_confirms(): void
    {
        $batch = $this->startAndProcess($this->g->secretariaRegional, UploadedFile::fake()->createWithContent('a.csv', "tipo_evento,data,inicio\nbatismo,14/03/2027,09:00\n"));
        $colleague = $this->rbacPersona('Secretaria', $this->g->embu);

        $this->actingAs($colleague)->get(route('agenda.imports.show', $batch))->assertOk();

        $this->expectException(AuthorizationException::class);
        app(ImportBatchService::class)->confirm($batch, $colleague, null);
    }

    public function test_wizard_pages_render_and_menu_links_appear(): void
    {
        $user = $this->g->secretariaRegional;
        session(['nexus.active_regional_id' => $this->g->embu->id]);

        $this->actingAs($user)->get(route('agenda.imports.create'))
            ->assertOk()
            ->assertSee('Arraste a planilha aqui')
            ->assertSee('Importar eventos')
            ->assertSee('Histórico de importações');

        $this->actingAs($user)->get(route('agenda.imports.template'))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $csv = "tipo_evento,data,inicio,casa_ou_local\nsanta-ceia,08/03/2027,19:30,Jardim Santa Rosa\nbatismo,99/99/2027,09:00,\n";
        $batch = $this->startAndProcess($user, UploadedFile::fake()->createWithContent('a.csv', $csv));

        Livewire::actingAs($user)
            ->test(EventImportWizard::class, ['batch' => $batch])
            ->assertSee('Prévia dos eventos')
            ->assertSee('Data inválida')
            ->call('openConfirm')
            ->assertSet('confirming', true)
            ->call('confirmImport')
            ->assertSet('confirming', false);

        $batch = $this->drain($batch->fresh());
        $this->assertSame(ImportBatch::STATUS_COMPLETED, $batch->status);

        Livewire::actingAs($user)
            ->test(EventImportWizard::class, ['batch' => $batch])
            ->assertSee('Importação concluída')
            ->assertSee('Linha do tempo');
    }

    public function test_wizard_upload_creates_batch_and_tick_drives_processing(): void
    {
        $user = $this->g->secretariaRegional;
        session(['nexus.active_regional_id' => $this->g->embu->id]);

        $component = Livewire::actingAs($user)
            ->test(EventImportWizard::class)
            ->set('upload', UploadedFile::fake()->createWithContent('agenda.csv', "tipo_evento,data,inicio\nbatismo,14/03/2027,09:00\n"))
            ->call('startImport')
            ->assertHasNoErrors();

        $batch = ImportBatch::query()->latest('id')->firstOrFail();
        $component->assertRedirect(route('agenda.imports.show', $batch));

        $wizard = Livewire::actingAs($user)->test(EventImportWizard::class, ['batch' => $batch]);
        foreach (range(1, 5) as $_) {
            $wizard->call('tick');
        }

        $this->assertSame(ImportBatch::STATUS_REVIEW, $batch->fresh()->status);
    }

    private function startAndProcess(User $user, UploadedFile $file, ?int $administrationId = null): ImportBatch
    {
        $this->actingAs($user);
        $batch = app(ImportBatchService::class)->createFromUpload($user, $file, $this->g->embu->id, $administrationId);

        return $this->drain($batch);
    }

    private function drain(ImportBatch $batch): ImportBatch
    {
        $service = app(ImportBatchService::class);
        for ($i = 0; $i < 30 && $batch->isProcessing(); $i++) {
            $batch = $service->advance($batch, 5);
        }

        return $batch->fresh();
    }
}
