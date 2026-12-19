<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DeployProgress;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class DeployProgressDetailTest extends TestCase
{
    use RefreshDatabase;

    private string $detailPath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->detailPath = storage_path('app/'.DeployProgress::DETAIL_PATH);
        file_put_contents($this->detailPath, DeployProgress::encode(DeployProgress::detail('laravel/app/Services/Secret.php')));
    }

    protected function tearDown(): void
    {
        @unlink($this->detailPath);
        if ($this->app->maintenanceMode()->active()) {
            Artisan::call('up');
        }

        parent::tearDown();
    }

    public function test_only_logged_super_admin_sees_the_file_name(): void
    {
        $this->getJson('/deploy/progresso-detalhado')->assertUnauthorized();

        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/deploy/progresso-detalhado')
            ->assertForbidden()
            ->assertDontSee('Secret.php');

        $admin = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($admin)->getJson('/deploy/progresso-detalhado')
            ->assertOk()
            ->assertJson(['current_file' => 'app/Services/Secret.php']);
    }

    public function test_detail_answers_super_admin_during_maintenance_while_the_site_stays_down(): void
    {
        Artisan::call('down', ['--render' => 'errors.503']);

        $admin = User::factory()->create(['is_super_admin' => true]);
        $this->actingAs($admin)->getJson('/deploy/progresso-detalhado')
            ->assertOk()
            ->assertJson(['current_file' => 'app/Services/Secret.php']);

        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/deploy/progresso-detalhado')->assertForbidden();
        $this->actingAs($user)->get('/')->assertStatus(503);
    }
}
