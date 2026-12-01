<?php

namespace Tests\Unit;

use App\Support\DatabaseSafety;
use Illuminate\Foundation\Application;
use Tests\TestCase;

class DatabaseSafetyTest extends TestCase
{
    public function test_prohibits_remote_mysql_even_when_app_env_is_local(): void
    {
        $app = $this->fakeApp(env: 'local', production: false);

        $this->assertTrue(DatabaseSafety::shouldProhibitDestructiveCommands($app, [
            'database' => [
                'default' => 'mysql',
                'connections' => [
                    'mysql' => [
                        'driver' => 'mysql',
                        'host' => '193.203.175.238',
                    ],
                ],
            ],
        ]));
    }

    public function test_allows_local_mysql_and_sqlite(): void
    {
        $app = $this->fakeApp(env: 'local', production: false);

        $this->assertFalse(DatabaseSafety::shouldProhibitDestructiveCommands($app, [
            'database' => [
                'default' => 'mysql',
                'connections' => [
                    'mysql' => ['driver' => 'mysql', 'host' => '127.0.0.1'],
                ],
            ],
        ]));

        $this->assertFalse(DatabaseSafety::shouldProhibitDestructiveCommands($app, [
            'database' => [
                'default' => 'sqlite',
                'connections' => [
                    'sqlite' => ['driver' => 'sqlite', 'database' => ':memory:'],
                ],
            ],
        ]));
    }

    public function test_allows_testing_environment(): void
    {
        $app = $this->fakeApp(env: 'testing', production: false);

        $this->assertFalse(DatabaseSafety::shouldProhibitDestructiveCommands($app, [
            'database' => [
                'default' => 'mysql',
                'connections' => [
                    'mysql' => ['driver' => 'mysql', 'host' => '193.203.175.238'],
                ],
            ],
        ]));
    }

    public function test_prohibits_in_production(): void
    {
        $app = $this->fakeApp(env: 'production', production: true);

        $this->assertTrue(DatabaseSafety::shouldProhibitDestructiveCommands($app, [
            'database' => [
                'default' => 'sqlite',
                'connections' => [
                    'sqlite' => ['driver' => 'sqlite', 'database' => ':memory:'],
                ],
            ],
        ]));
    }

    /**
     * @return Application&\PHPUnit\Framework\MockObject\MockObject
     */
    private function fakeApp(string $env, bool $production): Application
    {
        $app = $this->getMockBuilder(Application::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['isProduction', 'environment'])
            ->getMock();

        $app->method('isProduction')->willReturn($production);
        $app->method('environment')->willReturnCallback(function (...$environments) use ($env) {
            if ($environments === []) {
                return $env;
            }

            return in_array($env, $environments, true);
        });

        return $app;
    }
}
