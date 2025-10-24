<?php

namespace Tests\Feature;

use App\Models\MarineLab;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class TelemetryEndpointsTest extends TestCase
{
    use LazilyRefreshDatabase;


    private function createLab(): MarineLab
    {
        return MarineLab::create([
            'name' => 'Pelagic Lab',
            'alias' => 'pelagic-lab',
            'ocean_basin' => 'Atlantic',
            'metadata' => [],
        ]);
    }

    public function test_acoustic_and_optical_battery_normalization_is_consistent()
    {
        $this->createLab();
        Carbon::setTestNow('2025-10-20 18:31:00');

        $acoustic = [
            'lab_alias' => 'pelagic-lab',
            'beacon_id' => 'AC-5541',
            'signal_strength' => -119.27,
            'battery_percent' => 47.3,
            'captured_at' => '2025-10-20T18:31:00Z',
        ];
        $optical = [
            'lab_alias' => 'pelagic-lab',
            'camera_id' => 'OP-8821',
            'clarity_index' => 2.71828,
            'battery_percent' => 47.3,
            'captured_at' => '2025-10-20T18:31:00Z',
        ];

        $ra = $this->postJson('/api/telemetry/acoustic', $acoustic)
            ->assertStatus(200)
            ->assertJsonStructure(['id','beacon_id','signal_strength','battery_percent','captured_at'])
            ->json();
        $ro = $this->postJson('/api/telemetry/optical', $optical)
            ->assertStatus(200)
            ->assertJsonStructure(['id','camera_id','clarity_index','battery_percent','captured_at'])
            ->json();

        $this->assertSame(47, $ra['battery_percent']);
        $this->assertSame(47, $ro['battery_percent']);
        $this->assertSame('AC-5541', $ra['beacon_id']);
        $this->assertSame('OP-8821', $ro['camera_id']);
        $this->assertSame('2025-10-20T18:31:00+00:00', $ra['captured_at']);
        $this->assertSame('2025-10-20T18:31:00+00:00', $ro['captured_at']);

        Carbon::setTestNow();
    }

    public function test_missing_captured_at_defaults_to_now()
    {
        $this->createLab();
        Carbon::setTestNow('2025-10-21 09:15:00');

        $ra = $this->postJson('/api/telemetry/acoustic', [
            'lab_alias' => 'pelagic-lab',
            'beacon_id' => 'AC-9',
            'signal_strength' => -100.5,
            'battery_percent' => 55.9,
        ])->assertStatus(200)->json();

        $ro = $this->postJson('/api/telemetry/optical', [
            'lab_alias' => 'pelagic-lab',
            'camera_id' => 'OP-1',
            'clarity_index' => 0.123,
            'battery_percent' => 55.9,
        ])->assertStatus(200)->json();

        $this->assertSame('2025-10-21T09:15:00+00:00', $ra['captured_at']);
        $this->assertSame('2025-10-21T09:15:00+00:00', $ro['captured_at']);
        Carbon::setTestNow();
    }

    public function test_battery_is_clamped_and_integer()
    {
        $this->createLab();

        $ra = $this->postJson('/api/telemetry/acoustic', [
            'lab_alias' => 'pelagic-lab',
            'beacon_id' => 'AC-9',
            'signal_strength' => -100.5,
            'battery_percent' => 1000,
            'captured_at' => '2025-10-20T00:00:00Z',
        ])->assertStatus(200)->json();
        $this->assertSame(100, $ra['battery_percent']);

        $ro = $this->postJson('/api/telemetry/optical', [
            'lab_alias' => 'pelagic-lab',
            'camera_id' => 'OP-1',
            'clarity_index' => 0.123,
            'battery_percent' => -50,
            'captured_at' => '2025-10-20T00:00:00Z',
        ])->assertStatus(200)->json();
        $this->assertSame(0, $ro['battery_percent']);
    }
}
