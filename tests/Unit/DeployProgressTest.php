<?php

namespace Tests\Unit;

use App\Support\DeployProgress;
use Tests\TestCase;

class DeployProgressTest extends TestCase
{
    public function test_meter_matches_cli_style_progress(): void
    {
        $meter = DeployProgress::meter(49, 73, 67);

        $this->assertSame('49/73 [===============>--------]  67%', $meter);
    }

    public function test_payload_includes_activity_eta_and_timeline(): void
    {
        $payload = DeployProgress::payload(10, 40, 'uploading', [
            'current_file' => 'laravel/app/Support/DeployProgress.php',
            'eta_seconds' => 42,
        ]);

        $this->assertSame(10, $payload['current']);
        $this->assertSame(40, $payload['total']);
        $this->assertSame(30, $payload['remaining']);
        $this->assertSame(25, $payload['percent']);
        $this->assertSame('uploading', $payload['status']);
        $this->assertSame('upload', $payload['step']);
        $this->assertSame('app/Support/DeployProgress.php', $payload['current_file']);
        $this->assertStringContainsString('Enviando app/Support/DeployProgress.php', $payload['activity']);
        $this->assertSame(42, $payload['eta_seconds']);
        $this->assertStringContainsString('42s', (string) $payload['eta_label']);
        $this->assertSame('done', $payload['steps'][0]['state']);
        $this->assertSame('active', $payload['steps'][1]['state']);
        $this->assertStringContainsString('ETA 42s', (string) $payload['steps'][1]['detail']);
    }

    public function test_starting_shows_prepare_estimate(): void
    {
        $payload = DeployProgress::payload(0, 80, 'starting', [
            'activity' => 'SSH: artisan down',
        ]);

        $this->assertSame('prepare', $payload['step']);
        $this->assertSame('active', $payload['steps'][0]['state']);
        $this->assertSame('SSH: artisan down', $payload['activity']);
        $this->assertStringContainsString('15–40s', (string) $payload['eta_label']);
    }

    public function test_payload_carries_stopwatch_and_step_durations(): void
    {
        $payload = DeployProgress::payload(40, 40, 'finishing', [
            'elapsed_ms' => 95_400,
            'step_started_ms' => 80_000,
            'step_durations' => ['prepare' => 6_200, 'upload' => 73_800],
        ]);

        $this->assertSame(95_400, $payload['elapsed_ms']);
        $this->assertSame(15_400, $payload['step_elapsed_ms']);
        $this->assertSame(['prepare' => 6_200, 'upload' => 73_800], $payload['step_durations_ms']);
        $this->assertSame(6_200, $payload['steps'][0]['duration_ms']);
        $this->assertSame(73_800, $payload['steps'][1]['duration_ms']);
        $this->assertNull($payload['steps'][2]['duration_ms']);
    }

    public function test_estimate_eta_from_rate(): void
    {
        $started = microtime(true) - 10;
        $eta = DeployProgress::estimateEtaSeconds(20, 60, $started);

        $this->assertNotNull($eta);
        $this->assertGreaterThan(10, $eta);
        $this->assertLessThan(40, $eta);
    }
}
