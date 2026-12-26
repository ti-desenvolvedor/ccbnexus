<?php

namespace Tests\Feature;

use App\Livewire\Secretaria\BaptismListReportPage;
use App\Livewire\Shell\WelcomeTour;
use App\Models\Regional;
use App\Models\User;
use App\Services\Auth\ImpersonationService;
use App\Services\Auth\TwoFactorService;
use App\Services\BaptismListReportBuilder;
use App\Support\NexusShellCommands;
use App\Support\NexusTutorials;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class WelcomeTourTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_gets_the_welcome_on_first_access(): void
    {
        $user = User::factory()->create(['name' => 'Maria Souza', 'ui_preferences' => null]);

        $this->assertTrue($user->needsOnboarding());

        Livewire::actingAs($user)
            ->test(WelcomeTour::class)
            ->assertSet('autoStart', true)
            ->assertSee('Bem-vindo, Maria.')
            ->assertSee('Começar o tour');
    }

    public function test_finishing_records_outcome_and_stops_auto_start(): void
    {
        $user = User::factory()->create(['ui_preferences' => ['pinned_pages' => [['title' => 'X', 'url' => '/x']]]]);

        Livewire::actingAs($user)
            ->test(WelcomeTour::class)
            ->dispatch('nexus-tour-finished', outcome: 'completed')
            ->assertSet('autoStart', false);

        $user->refresh();
        $this->assertFalse($user->needsOnboarding());
        $this->assertSame('completed', $user->ui_preferences['onboarding']['outcome']);
        $this->assertSame(User::ONBOARDING_VERSION, $user->ui_preferences['onboarding']['version']);
        $this->assertSame('/x', $user->ui_preferences['pinned_pages'][0]['url'], 'Outras preferências são preservadas.');

        Livewire::actingAs($user)->test(WelcomeTour::class)->assertSet('autoStart', false);
    }

    public function test_unknown_outcome_is_stored_as_skipped(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(WelcomeTour::class)->call('finish', '<script>');

        $this->assertSame('skipped', $user->refresh()->ui_preferences['onboarding']['outcome']);
    }

    public function test_older_onboarding_version_reopens_the_tour(): void
    {
        $user = User::factory()->create(['ui_preferences' => ['onboarding' => ['version' => 0, 'outcome' => 'completed']]]);

        $this->assertTrue($user->needsOnboarding());
    }

    public function test_support_impersonation_neither_opens_nor_marks_the_tour(): void
    {
        $user = User::factory()->create();
        session()->put(ImpersonationService::SESSION_KEY, 999);

        Livewire::actingAs($user)
            ->test(WelcomeTour::class)
            ->assertSet('autoStart', false)
            ->call('finish', 'completed');

        $this->assertTrue($user->refresh()->needsOnboarding());
    }

    public function test_tour_waits_while_two_factor_enrollment_is_pending(): void
    {
        $user = User::factory()->create();
        $twoFactor = $this->mock(TwoFactorService::class);
        $twoFactor->shouldReceive('mustEnroll')->andReturn(true);

        Livewire::actingAs($user)->test(WelcomeTour::class)->assertSet('autoStart', false);

        $this->assertTrue($user->refresh()->needsOnboarding());
    }

    public function test_tour_is_reachable_from_the_command_palette(): void
    {
        $user = User::factory()->create();

        $commands = collect(NexusShellCommands::forUser($user));

        $this->assertStringContainsString('tour=panel', $commands->firstWhere('id', 'welcome-tour')['href']);
        $this->assertStringContainsString('tutoriais=1', $commands->firstWhere('id', 'tutorials')['href']);
        $this->assertNull($commands->firstWhere('id', 'event-demo'), 'Sem criar_evento não há demonstração de cadastro.');
        $this->assertNull($commands->firstWhere('id', 'agenda-tutorial'));
        $this->assertNull($commands->firstWhere('id', 'baptism-tutorial'));
        $this->assertNull($commands->firstWhere('id', 'import-tutorial'));
        $this->assertNull($commands->firstWhere('id', 'users-tutorial'));
        $this->assertNull($commands->firstWhere('id', 'access-tutorial'));
    }

    public function test_existing_user_who_never_saw_it_also_gets_the_welcome(): void
    {
        $user = User::factory()->create([
            'created_at' => now()->subYear(),
            'ui_preferences' => ['theme' => 'dark', 'pinned_pages' => []],
        ]);

        Livewire::actingAs($user)->test(WelcomeTour::class)->assertSet('autoStart', true);
    }

    public function test_event_demo_is_listed_only_for_who_can_create_events(): void
    {
        Permission::findOrCreate('criar_evento', 'web');
        Permission::findOrCreate('visualizar_evento', 'web');
        $creator = User::factory()->create();
        $creator->givePermissionTo(['criar_evento', 'visualizar_evento']);
        $reader = User::factory()->create();

        $this->assertSame([NexusTutorials::PANEL, NexusTutorials::AGENDA, NexusTutorials::EVENT_CREATE], array_column(NexusTutorials::forUser($creator), 'id'));
        $this->assertSame([NexusTutorials::PANEL], array_column(NexusTutorials::forUser($reader), 'id'));
        $this->assertNotNull(collect(NexusShellCommands::forUser($creator))->firstWhere('id', 'event-demo'));
        $this->assertNotNull(collect(NexusShellCommands::forUser($creator))->firstWhere('id', 'agenda-tutorial'));
        $this->assertNull(collect(NexusShellCommands::forUser($reader))->firstWhere('id', 'agenda-tutorial'), 'Sem visualizar_evento não há tutorial da agenda.');

        Livewire::actingAs($creator)
            ->test(WelcomeTour::class)
            ->assertSee('Tutoriais e ajuda')
            ->assertSee('Demonstração: cadastrar um evento');
    }

    public function test_completing_the_event_demo_marks_it_seen_without_touching_onboarding(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(WelcomeTour::class)
            ->dispatch('nexus-tour-finished', outcome: 'completed', tour: NexusTutorials::EVENT_CREATE);

        $user->refresh();
        $this->assertArrayHasKey(NexusTutorials::EVENT_CREATE, $user->tutorialsSeen());
        $this->assertTrue($user->needsOnboarding(), 'A demonstração não substitui as boas-vindas.');
    }

    public function test_baptism_list_tutorial_is_listed_only_for_who_opens_the_list(): void
    {
        Permission::findOrCreate('visualizar_relatorios', 'web');
        $secretary = User::factory()->create();
        $secretary->givePermissionTo('visualizar_relatorios');
        $outsider = User::factory()->create();

        $this->assertContains(NexusTutorials::BAPTISM_LIST, array_column(NexusTutorials::forUser($secretary), 'id'));
        $this->assertNotContains(NexusTutorials::BAPTISM_LIST, array_column(NexusTutorials::forUser($outsider), 'id'));
        $this->assertStringContainsString('tour=baptism-list', collect(NexusShellCommands::forUser($secretary))->firstWhere('id', 'baptism-tutorial')['href']);
        $this->assertNull(collect(NexusShellCommands::forUser($outsider))->firstWhere('id', 'baptism-tutorial'));

        Livewire::actingAs($secretary)
            ->test(WelcomeTour::class)
            ->assertSee('Tutorial: Lista de Batismos e Diversos')
            ->dispatch('nexus-tour-finished', outcome: 'completed', tour: NexusTutorials::BAPTISM_LIST);

        $this->assertArrayHasKey(NexusTutorials::BAPTISM_LIST, $secretary->refresh()->tutorialsSeen());
    }

    public function test_baptism_list_page_carries_the_tutorial_anchors_in_every_mode(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $regional = Regional::query()->create(['name' => 'Regional Tour', 'slug' => 'regional-tour', 'is_active' => true]);
        $user = User::factory()->create(['regional_id' => $regional->id]);
        $user->givePermissionTo(['editar_evento', 'visualizar_relatorios']);
        app(BaptismListReportBuilder::class)->generateOrSync($regional->id, Carbon::parse('2026-10-15'), $user);
        session(['nexus.active_regional_id' => $regional->id]);

        Livewire::actingAs($user)
            ->test(BaptismListReportPage::class)
            ->set('issue_date', '2026-10-15')
            ->assertSee('Como usar esta tela')
            ->assertSeeHtml('data-tour-screen="listagem"')
            ->assertSeeHtml('data-tour="baptism-generate"')
            ->assertSeeHtml('data-tour="baptism-share"')
            ->assertSeeHtml('data-tour="baptism-verification"')
            ->assertSeeHtml('data-tour="baptism-add-section"')
            ->call('setScreen', 'versoes')
            ->assertSeeHtml('data-tour-screen="versoes"')
            ->assertSeeHtml('data-tour="baptism-revisions"')
            ->assertSeeHtml('data-tour="baptism-revision-actions"');
    }

    public function test_skipped_or_unknown_tutorials_are_not_recorded(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)
            ->test(WelcomeTour::class)
            ->call('finish', 'skipped', NexusTutorials::EVENT_CREATE)
            ->call('finish', 'completed', 'qualquer-coisa');

        $this->assertSame([], $user->refresh()->tutorialsSeen());
    }
}
