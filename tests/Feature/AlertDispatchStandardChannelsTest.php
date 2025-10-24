<?php

namespace Tests\Feature;

use App\Models\AlertChannel;
use App\Models\MarineLab;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertDispatchStandardChannelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatches_alerts_via_standard_channels_using_adapters(): void
    {
        $lab = MarineLab::query()->create([
            'name' => 'Pelagic Microplastics Observatory',
            'alias' => 'pelagic-lab',
            'ocean_basin' => 'South Atlantic Gyre',
            'metadata' => ['contact' => 'pelagic.ops@example.com'],
        ]);

        foreach ([
            ['channel' => 'email', 'endpoint' => 'alerts@pelagic.example.com'],
            ['channel' => 'sms', 'endpoint' => '+5521999990000'],
            ['channel' => 'satellite', 'endpoint' => 'GSAT-4421'],
        ] as $c) {
            AlertChannel::query()->create([
                'marine_lab_id' => $lab->id,
                'channel' => $c['channel'],
                'endpoint' => $c['endpoint'],
                'constraints' => ['priority' => 'high'],
            ]);
        }

        $payload = [
            'lab_alias' => 'pelagic-lab',
            'event_type' => 'SATELLITE_DRIFT',
            'payload' => [
                'summary' => 'Deriva crítica detectada',
                'details' => ['sector' => 'Tristan Ridge', 'threshold' => 3.6],
            ],
            'triggered_at' => now()->toIso8601String(),
        ];

        $response = $this->postJson('/api/alerts/dispatch', $payload);

        $response->assertStatus(200)
            ->assertJsonPath('dispatched', 3)
            ->assertJsonStructure([
                'dispatched',
                'channels' => [
                    ['channel', 'status', 'transport', 'payload', 'adapter'],
                    ['channel', 'status', 'transport', 'payload', 'adapter'],
                    ['channel', 'status', 'transport', 'payload', 'adapter'],
                ],
            ]);

        $channels = collect($response->json('channels'));
        $this->assertTrue($channels->pluck('channel')->contains('email'));
        $this->assertTrue($channels->pluck('channel')->contains('sms'));
        $this->assertTrue($channels->pluck('channel')->contains('satellite'));

        $channels->each(function ($item) {
            $this->assertArrayHasKey('adapter', $item);
            $this->assertNotEmpty($item['adapter']);
        });
    }
}
