<?php

namespace Tests\Feature;

use App\Livewire\Public\AccessRequestForm;
use App\Models\AccessRequest;
use App\Models\Administration;
use App\Models\Regional;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AccessRequestFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_submit_access_request_with_required_fields(): void
    {
        $regional = Regional::query()->create([
            'name' => 'Regional Embu',
            'slug' => 'embu',
            'is_active' => true,
        ]);
        $admin = Administration::query()->create([
            'regional_id' => $regional->id,
            'name' => 'Administração Centro',
            'slug' => 'centro',
            'is_active' => true,
        ]);

        Livewire::test(AccessRequestForm::class)
            ->set('name', 'Maria Silva')
            ->set('email', 'maria@example.com')
            ->set('regional_id', $regional->id)
            ->set('administration_id', $admin->id)
            ->set('department_name', 'Secretaria')
            ->set('authorizer_name', 'João Ancião')
            ->set('message', 'Preciso aceder ao painel da secretaria regional.')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('access_requests', [
            'email' => 'maria@example.com',
            'regional_id' => $regional->id,
            'administration_id' => $admin->id,
            'department_name' => 'Secretaria',
            'authorizer_name' => 'João Ancião',
            'status' => 'pending',
        ]);
    }

    public function test_authorizer_department_message_and_regional_are_required(): void
    {
        Livewire::test(AccessRequestForm::class)
            ->set('name', 'Maria')
            ->set('email', 'maria@example.com')
            ->call('submit')
            ->assertHasErrors([
                'regional_id',
                'authorizer_name',
                'department_name',
                'message',
            ]);

        $this->assertSame(0, AccessRequest::query()->count());
    }

    public function test_administration_must_belong_to_regional(): void
    {
        $a = Regional::query()->create(['name' => 'A', 'slug' => 'a', 'is_active' => true]);
        $b = Regional::query()->create(['name' => 'B', 'slug' => 'b', 'is_active' => true]);
        $adminB = Administration::query()->create([
            'regional_id' => $b->id,
            'name' => 'Admin B',
            'slug' => 'admin-b',
            'is_active' => true,
        ]);

        Livewire::test(AccessRequestForm::class)
            ->set('name', 'Maria')
            ->set('email', 'maria@example.com')
            ->set('regional_id', $a->id)
            ->set('administration_id', $adminB->id)
            ->set('department_name', 'Secretaria')
            ->set('authorizer_name', 'João')
            ->set('message', 'Mensagem com mais de dez caracteres.')
            ->call('submit')
            ->assertHasErrors(['administration_id']);
    }

    public function test_honeypot_fakes_success_without_creating_request(): void
    {
        $regional = Regional::query()->create(['name' => 'R', 'slug' => 'r', 'is_active' => true]);

        $this->fill(Livewire::test(AccessRequestForm::class), $regional)
            ->set('website', 'http://spam.example')
            ->call('submit')
            ->assertHasNoErrors();

        $this->assertSame(0, AccessRequest::query()->count());
    }

    public function test_repeated_submissions_require_captcha_then_get_blocked(): void
    {
        config(['nexus.access_request.captcha_after' => 2, 'nexus.access_request.max_per_hour' => 3]);
        $regional = Regional::query()->create(['name' => 'R', 'slug' => 'r', 'is_active' => true]);

        for ($i = 0; $i < 2; $i++) {
            $this->fill(Livewire::test(AccessRequestForm::class), $regional, "p{$i}@example.com")
                ->call('submit')
                ->assertHasNoErrors();
        }

        $component = $this->fill(Livewire::test(AccessRequestForm::class), $regional, 'p2@example.com')
            ->assertViewHas('captchaRequired', true)
            ->set('captcha', 'WRONG')
            ->call('submit')
            ->assertHasErrors(['captcha']);
        $this->assertSame(2, AccessRequest::query()->count());

        session(['access_request.captcha' => encrypt('ABCDE')]);
        $component->set('captcha', 'abcde')->call('submit')->assertHasNoErrors();
        $this->assertSame(3, AccessRequest::query()->count());

        session(['access_request.captcha' => encrypt('ABCDE')]);
        $this->fill(Livewire::test(AccessRequestForm::class), $regional, 'p3@example.com')
            ->set('captcha', 'ABCDE')
            ->call('submit')
            ->assertHasErrors(['captcha']);
        $this->assertSame(3, AccessRequest::query()->count());
    }

    public function test_access_request_captcha_image_is_served_to_guests_and_users(): void
    {
        $this->get(route('access.request.captcha'))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml; charset=UTF-8');

        $this->actingAs(User::factory()->create())
            ->get(route('access.request.captcha'))
            ->assertOk();
    }

    private function fill($component, Regional $regional, string $email = 'maria@example.com')
    {
        return $component
            ->set('name', 'Maria Silva')
            ->set('email', $email)
            ->set('regional_id', $regional->id)
            ->set('department_name', 'Secretaria')
            ->set('authorizer_name', 'João Ancião')
            ->set('message', 'Preciso aceder ao painel da secretaria regional.');
    }

    public function test_access_request_page_is_reachable(): void
    {
        $this->get(route('access.request'))->assertOk();
        $this->get('/acesso/solicitar')->assertRedirect('/accesso/solicitar');
    }
}
