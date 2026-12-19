<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication {
        createApplication as bootApplication;
    }

    /**
     * Trava antes do RefreshDatabase: fora do SQLite em memória os testes apagariam um banco real.
     */
    public function createApplication()
    {
        $app = $this->bootApplication();
        $connection = (string) $app['config']->get('database.default');
        $database = (string) $app['config']->get("database.connections.{$connection}.database");

        if (! $app->environment('testing') || $connection !== 'sqlite' || $database !== ':memory:') {
            throw new \RuntimeException("Testes recusados: ambiente [{$app->environment()}] com banco [{$connection}: {$database}]. Use SQLite em memória (phpunit.xml).");
        }

        return $app;
    }

    private ?string $deployStatePath = null;

    protected function setUp(): void
    {
        parent::setUp();

        // A suíte roda dentro do deploy: nunca tocar no registro real do último envio.
        $this->deployStatePath = sys_get_temp_dir().DIRECTORY_SEPARATOR.'nexus-deploy-state-'.uniqid();
        File::ensureDirectoryExists($this->deployStatePath);
        config(['deploy.state_path' => $this->deployStatePath]);

        Http::fake([
            'api.pwnedpasswords.com/*' => Http::response('', 200),
        ]);
    }

    protected function tearDown(): void
    {
        if ($this->deployStatePath !== null) {
            File::deleteDirectory($this->deployStatePath);
        }

        parent::tearDown();
    }
}
