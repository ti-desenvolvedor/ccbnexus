<?php

namespace Tests\Feature;

use App\Livewire\Messaging\AdminMessagesPage;
use App\Livewire\Messaging\InboxPage;
use App\Livewire\Messaging\OperatorMessagesPage;
use App\Models\Regional;
use App\Models\SystemMessage;
use App\Models\SystemMessageRecipient;
use App\Models\User;
use App\Services\Messaging\SystemMessageService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SystemMessagingTest extends TestCase
{
    use RefreshDatabase;

    private Regional $regional;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->regional = Regional::query()->create([
            'name' => 'Regional Mensagens',
            'slug' => 'regional-mensagens',
            'is_active' => true,
        ]);
    }

    public function test_user_sees_only_own_inbox_and_can_mark_read(): void
    {
        $user = User::factory()->create(['regional_id' => $this->regional->id]);
        $other = User::factory()->create(['regional_id' => $this->regional->id]);

        $service = app(SystemMessageService::class);
        $message = $service->publish([
            'kind' => SystemMessage::KIND_NOTICE,
            'subject' => 'Aviso teste',
            'body' => 'Corpo',
            'regional_id' => $this->regional->id,
            'created_by' => $user->id,
        ], [$user->id]);

        $service->publish([
            'kind' => SystemMessage::KIND_MESSAGE,
            'subject' => 'Privado outro',
            'body' => 'Não deve ver',
            'regional_id' => $this->regional->id,
        ], [$other->id]);

        $this->actingAs($user);
        Livewire::test(InboxPage::class)
            ->assertSee('Aviso teste')
            ->assertDontSee('Privado outro');

        $recipient = SystemMessageRecipient::query()
            ->where('system_message_id', $message->id)
            ->where('user_id', $user->id)
            ->firstOrFail();

        Livewire::test(InboxPage::class)
            ->call('markRead', $recipient->id)
            ->assertHasNoErrors();

        $this->assertNotNull($recipient->fresh()->read_at);
        $this->assertSame(0, $service->unreadCountFor($user));
    }

    public function test_operator_cannot_see_other_regional_messages(): void
    {
        $otherRegional = Regional::query()->create([
            'name' => 'Outra',
            'slug' => 'outra-msg',
            'is_active' => true,
        ]);

        $operator = User::factory()->create(['regional_id' => $this->regional->id]);
        $operator->givePermissionTo('gerenciar_mensagens_sistema');

        app(SystemMessageService::class)->publish([
            'kind' => SystemMessage::KIND_MESSAGE,
            'subject' => 'Só outra regional',
            'body' => 'Segredo',
            'regional_id' => $otherRegional->id,
        ], [User::factory()->create(['regional_id' => $otherRegional->id])->id]);

        $this->actingAs($operator);
        session(['nexus.context.regional_id' => $this->regional->id]);

        Livewire::test(OperatorMessagesPage::class)
            ->assertDontSee('Só outra regional');
    }

    public function test_non_super_admin_cannot_open_analysis(): void
    {
        $user = User::factory()->create(['regional_id' => $this->regional->id]);
        $user->givePermissionTo('gerenciar_mensagens_sistema');

        $this->actingAs($user);
        $this->get(route('messaging.admin'))->assertForbidden();

        Livewire::test(AdminMessagesPage::class)->assertForbidden();
    }

    public function test_super_admin_can_analyze_all_regionals(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        app(SystemMessageService::class)->publish([
            'kind' => SystemMessage::KIND_ALERT,
            'subject' => 'Alerta global',
            'body' => 'Detalhe',
            'regional_id' => $this->regional->id,
        ], [$admin->id]);

        $this->actingAs($admin);
        Livewire::test(AdminMessagesPage::class)
            ->assertSee('Alerta global');
    }

    public function test_operator_can_publish_to_self(): void
    {
        $operator = User::factory()->create(['regional_id' => $this->regional->id]);
        $operator->givePermissionTo('gerenciar_mensagens_sistema');

        $this->actingAs($operator);
        session(['nexus.context.regional_id' => $this->regional->id]);

        Livewire::test(OperatorMessagesPage::class)
            ->set('kind', SystemMessage::KIND_MESSAGE)
            ->set('subject', 'Teste operador')
            ->set('body', 'Corpo do teste')
            ->set('audience', 'me')
            ->call('publish')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('system_messages', [
            'subject' => 'Teste operador',
            'regional_id' => $this->regional->id,
        ]);
        $this->assertDatabaseHas('system_message_recipients', [
            'user_id' => $operator->id,
        ]);
    }
}
