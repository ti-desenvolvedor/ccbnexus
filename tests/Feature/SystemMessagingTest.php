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

    public function test_legacy_access_grant_alert_names_who_received_and_who_granted(): void
    {
        $admin = User::factory()->create(['name' => 'Ana Admin', 'email' => 'ana@example.com']);
        $admin->forceFill(['is_super_admin' => true])->save();
        $target = User::factory()->create(['name' => 'Bruno Alvo', 'email' => 'bruno@example.com', 'regional_id' => $this->regional->id]);
        $viewer = User::factory()->create(['regional_id' => $this->regional->id]);
        $service = app(SystemMessageService::class);
        $service->publish([
            'kind' => SystemMessage::KIND_ALERT,
            'subject' => 'Alerta de segurança: high_role_granted',
            'body' => 'Papel alto atribuído: Administrador',
            'meta' => ['type' => 'high_role_granted', 'context' => ['user_id' => $target->id, 'user_email' => $target->email, 'by_user_id' => $admin->id]],
        ], [$admin->id, $viewer->id]);
        $service->publish([
            'kind' => SystemMessage::KIND_ALERT,
            'subject' => 'Alerta de segurança: super_admin_granted',
            'body' => 'Super-administrador concedido',
            'meta' => ['type' => 'super_admin_granted', 'context' => ['user_id' => $target->id, 'by_user_id' => null]],
        ], [$admin->id]);

        Livewire::actingAs($admin)
            ->test(InboxPage::class)
            ->assertSee('Papel Administrador atribuído a Bruno Alvo')
            ->assertSee('Super-administrador concedido a Bruno Alvo')
            ->assertSee('Usuário que recebeu')
            ->assertSee('Bruno Alvo (bruno@example.com) · Regional Mensagens')
            ->assertSee('Concedido por')
            ->assertSee('Ana Admin (ana@example.com)')
            ->assertSee('Sistema (comando ou seed, sem sessão)')
            ->assertSee('Abrir usuário')
            ->assertSeeHtml(route('users.edit', $target->id))
            ->assertDontSee('high_role_granted')
            ->assertDontSee('super_admin_granted');

        Livewire::actingAs($viewer)
            ->test(InboxPage::class)
            ->assertSee('Papel Administrador atribuído a Bruno Alvo')
            ->assertDontSee('Abrir usuário');
    }

    public function test_inbox_shows_type_severity_and_color_and_filters_by_type(): void
    {
        $user = User::factory()->create(['regional_id' => $this->regional->id]);
        $other = User::factory()->create(['regional_id' => $this->regional->id]);
        $service = app(SystemMessageService::class);

        $service->publish([
            'kind' => SystemMessage::KIND_ALERT,
            'subject' => 'Alerta de segurança: Super-administrador concedido',
            'body' => 'Para: Fulano',
            'meta' => ['type' => 'super_admin_granted'],
        ], [$user->id]);
        $service->publish([
            'kind' => SystemMessage::KIND_ALERT,
            'subject' => 'Alerta de segurança: Login bloqueado',
            'body' => 'IP 198.51.100.7',
            'meta' => ['type' => 'login_lockout'],
        ], [$user->id]);
        $service->publish([
            'kind' => SystemMessage::KIND_NOTICE,
            'subject' => 'Aviso da secretaria',
            'body' => 'Corpo',
            'regional_id' => $this->regional->id,
        ], [$user->id]);
        $service->publish([
            'kind' => SystemMessage::KIND_ALERT,
            'subject' => 'Alerta de outro',
            'body' => 'Não deve ver',
            'meta' => ['type' => 'super_admin_granted'],
        ], [$other->id]);

        $this->actingAs($user);
        Livewire::test(InboxPage::class)
            ->assertSee('Alerta · Super-administrador')
            ->assertSee('Gravidade: Crítico')
            ->assertSee('Alerta · Login bloqueado')
            ->assertSee('Gravidade: Atenção')
            ->assertSeeHtml('data-tone="danger"')
            ->assertSeeHtml('data-tone="warning"')
            ->assertSeeHtml('data-tone="info"')
            ->assertSeeHtml('border-l-rose-500')
            ->assertDontSee('Alerta de outro')
            ->set('kind', SystemMessage::KIND_NOTICE)
            ->assertSee('Aviso da secretaria')
            ->assertDontSee('Login bloqueado')
            ->set('kind', SystemMessage::KIND_ALERT)
            ->assertSee('Login bloqueado')
            ->assertDontSee('Aviso da secretaria')
            ->assertDontSee('Alerta de outro')
            ->set('kind', 'qualquer')
            ->assertSee('Aviso da secretaria')
            ->assertSee('Login bloqueado');

        $unknown = new SystemMessage(['kind' => SystemMessage::KIND_ALERT, 'meta' => ['type' => 'novo_evento']]);
        $this->assertSame(['kind' => 'Alerta', 'type' => null, 'severity' => null, 'tone' => 'warning'], $unknown->presentation());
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
