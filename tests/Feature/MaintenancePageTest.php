<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class MaintenancePageTest extends TestCase
{
    protected function tearDown(): void
    {
        if ($this->app->maintenanceMode()->active()) {
            Artisan::call('up');
        }

        parent::tearDown();
    }

    public function test_maintenance_view_includes_auto_recovery_poller(): void
    {
        $html = view('errors.503', ['retryAfter' => 60])->render();

        $this->assertStringContainsString('__alive=', $html);
        $this->assertStringContainsString("cache: 'no-store'", $html);
        $this->assertStringContainsString('Cache-Control', $html);
        $this->assertStringContainsString('Verificando automaticamente', $html);
        $this->assertStringContainsString('nx-maint-retry', $html);
    }

    public function test_maintenance_view_includes_deploy_progress_card(): void
    {
        $html = view('errors.503', ['retryAfter' => 60])->render();

        $this->assertStringContainsString('role="progressbar"', $html);
        $this->assertStringContainsString('deploy-progress.json', $html);
        $this->assertStringContainsString('deploy-meter', $html);
        $this->assertStringContainsString('deploy-timeline', $html);
        $this->assertStringContainsString('Deploy ao vivo', $html);
        $this->assertStringContainsString('Executando agora', $html);
        $this->assertStringContainsString('Enviados', $html);
        $this->assertStringContainsString('Faltam', $html);
        $this->assertStringContainsString('Testes', $html);
        $this->assertStringContainsString('progresso-detalhado', $html);
        $this->assertStringContainsString('Preparando', $html);
        $this->assertStringContainsString('Enviando arquivos', $html);
        $this->assertStringContainsString('Finalizando', $html);
        $this->assertStringContainsString('No ar', $html);
        $this->assertStringContainsString('id="deploy-chrono"', $html);
        $this->assertStringContainsString('role="timer"', $html);
        $this->assertStringContainsString('Tempo de deploy', $html);
        $this->assertSame(60, substr_count($html, 'class="chrono__tick'));
        $this->assertStringContainsString("headers.get('Last-Modified')", $html);
    }

    public function test_artisan_down_hardens_maintenance_php_against_caching(): void
    {
        Artisan::call('down', [
            '--retry' => '60',
            '--refresh' => '15',
            '--render' => 'errors.503',
        ]);

        $path = storage_path('framework/maintenance.php');

        $this->assertFileExists($path);
        $this->assertStringContainsString('Cache-Control: no-store', file_get_contents($path));

        $response = $this->get('/');
        $response->assertStatus(503);
        $response->assertHeader('Cache-Control');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $response->assertSee('Verificando automaticamente', false);
        $response->assertSee('__alive=', false);
    }
}
