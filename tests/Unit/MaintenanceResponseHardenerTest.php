<?php

namespace Tests\Unit;

use App\Support\MaintenanceResponseHardener;
use Tests\TestCase;

class MaintenanceResponseHardenerTest extends TestCase
{
    public function test_injects_no_cache_headers_into_maintenance_stub(): void
    {
        $path = storage_path('framework/maintenance-hardener-test.php');

        file_put_contents($path, <<<'PHP'
<?php
http_response_code($data['status'] ?? 503);

if (isset($data['retry'])) {
    header('Retry-After: '.$data['retry']);
}

echo $data['template'];
PHP);

        try {
            $this->assertTrue(MaintenanceResponseHardener::harden($path));

            $contents = file_get_contents($path);

            $this->assertStringContainsString("Cache-Control: no-store, no-cache, must-revalidate, max-age=0", $contents);
            $this->assertStringContainsString("Pragma: no-cache", $contents);
            $this->assertStringContainsString('http_response_code($data[\'status\'] ?? 503);', $contents);

            $this->assertFalse(MaintenanceResponseHardener::harden($path));
        } finally {
            @unlink($path);
        }
    }
}
