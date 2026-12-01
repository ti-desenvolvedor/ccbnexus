<?php

namespace Tests\Feature\Console;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DestructiveMigrateGuardTest extends TestCase
{
    protected function tearDown(): void
    {
        // Nao deixar prohibit=true envenenar RefreshDatabase dos outros testes.
        DB::prohibitDestructiveCommands(false);
        parent::tearDown();
    }

    public function test_migrate_fresh_is_blocked_when_explicitly_prohibited(): void
    {
        DB::prohibitDestructiveCommands(true);

        $this->artisan('migrate:fresh')
            ->expectsOutputToContain('prohibited')
            ->assertFailed();
    }
}
