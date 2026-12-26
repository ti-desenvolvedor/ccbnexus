<?php

namespace Tests\Feature;

use App\Livewire\Agenda\EventBulkDelete;
use App\Livewire\Agenda\EventBulkEdit;
use App\Livewire\Agenda\EventForm;
use App\Livewire\Agenda\EventList;
use App\Models\Event;
use App\Models\EventType;
use App\Models\Regional;
use App\Models\User;
use Database\Seeders\CcbReferenceDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AgendaListReturnTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_agenda_opens_in_list_with_list_as_the_first_view(): void
    {
        [$user] = $this->scenario();

        Livewire::actingAs($user)
            ->test(EventList::class)
            ->assertSet('view', 'list')
            ->assertSeeInOrder(['Lista', 'Semana', 'Mensal', 'Anual']);

        Livewire::withQueryParams(['view' => 'qualquer'])
            ->actingAs($user)
            ->test(EventList::class)
            ->assertSet('view', 'list');
    }

    public function test_form_bulk_pages_and_duplicate_go_back_to_the_last_list_state(): void
    {
        [$user, , $event] = $this->scenario();

        Livewire::actingAs($user)
            ->test(EventList::class)
            ->call('setView', 'month')
            ->set('search', 'maria rosa')
            ->set('typeFilter', '6')
            ->set('cursor', '2026-10-01');

        $expected = route('agenda.events.index').'?view=month&cursor=2026-10-01&search=maria+rosa&typeFilter=6';

        Livewire::withHeaders(['Referer' => route('agenda.events.edit', $event)])
            ->actingAs($user)
            ->withQueryParams(['duplicar' => (string) $event->id])
            ->test(EventForm::class)
            ->assertSet('returnUrl', $expected);

        Livewire::actingAs($user)
            ->test(EventForm::class, ['event' => $event])
            ->assertSee('href="'.e($expected).'"', false)
            ->call('saveDraft')
            ->assertHasNoErrors()
            ->assertRedirect($expected);

        Livewire::actingAs($user)->test(EventBulkEdit::class)->assertSee('href="'.e($expected).'"', false);
        Livewire::actingAs($user)->test(EventBulkDelete::class)->assertSee('href="'.e($expected).'"', false);
    }

    public function test_a_referer_from_the_list_wins_and_a_foreign_one_never_leaks_in(): void
    {
        [$user, , $event] = $this->scenario();

        Livewire::actingAs($user)->test(EventList::class)->set('search', 'antigo');

        $fresh = route('agenda.events.index').'?view=week&search=novo';
        Livewire::withHeaders(['Referer' => $fresh])
            ->actingAs($user)
            ->test(EventForm::class, ['event' => $event])
            ->assertSet('returnUrl', $fresh);

        Livewire::withHeaders(['Referer' => 'https://evil.example.com/agenda/events?view=week'])
            ->actingAs($user)
            ->test(EventForm::class, ['event' => $event])
            ->assertSet('returnUrl', route('agenda.events.index').'?search=antigo');
    }

    /**
     * @return array{0: User, 1: Regional, 2: Event}
     */
    private function scenario(): array
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(CcbReferenceDataSeeder::class);

        $regional = Regional::query()->create(['name' => 'Regional Teste', 'slug' => 'regional-teste', 'is_active' => true]);
        $user = User::factory()->create(['regional_id' => $regional->id, 'is_super_admin' => true]);
        session(['nexus.active_regional_id' => $regional->id]);

        $event = Event::query()->create([
            'regional_id' => $regional->id,
            'title' => 'Batismo de outubro',
            'event_type_id' => EventType::query()->where('slug', 'batismo')->value('id'),
            'starts_at' => '2026-10-19 19:00:00',
            'ends_at' => '2026-10-19 21:00:00',
            'status' => 'published',
            'created_by' => $user->id,
        ]);

        return [$user, $regional, $event];
    }
}
