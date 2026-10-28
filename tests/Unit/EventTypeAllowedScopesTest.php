<?php

namespace Tests\Unit;

use App\Models\EventType;
use Database\Seeders\CcbReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventTypeAllowedScopesTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_allowed_scopes_matrix(): void
    {
        $this->seed(CcbReferenceDataSeeder::class);

        $this->assertSame(['regional'], EventType::query()->where('slug', 'batismo')->first()->allowedScopes());
        $this->assertSame(['regional'], EventType::query()->where('slug', 'santa-ceia')->first()->allowedScopes());
        $this->assertSame(['regional'], EventType::query()->where('slug', 'ensaio-regional')->first()->allowedScopes());
        $this->assertEqualsCanonicalizing(
            ['regional', 'administration'],
            EventType::query()->where('slug', 'reuniao')->first()->allowedScopes()
        );
        $this->assertEqualsCanonicalizing(
            ['regional', 'administration'],
            EventType::query()->where('slug', 'treinamento')->first()->allowedScopes()
        );
    }
}
