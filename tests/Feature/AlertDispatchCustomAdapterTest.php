<?php

namespace Tests\Feature;

use App\Contracts\AlertChannelAdapter;
use App\Models\AlertChannel;
use App\Models\MarineLab;
use App\Models\AlertEvent;
use App\Services\Alerts\AlertChannelRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlertDispatchCustomAdapterTest extends TestCase
{
    use RefreshDatabase;

    public function test_custom_adapter_can_be_registered_without_changing_core_service(): void
    {
        $registry = $this->app->make(AlertChannelRegistry::class);
        $registry->register('webhook', FakeWebhookAdapter::class);

        $lab = MarineLab::query()->create([
            'name' => 'Pelagic Microplastics Observatory',
            'alias' => 'pelagic-lab',
            'ocean_basin' => 'South Atlantic Gyre',
            'metadata' => [],
        ]);

        AlertChannel::query()->create([
            'marine_lab_id' => $lab->id,
            'channel' => 'webhook',
            'endpoint' => 'https://hooks.example.com/alerts',
            'constraints' => ['signing_key' => 'xyz'],
        ]);

        $payload = [
            'lab_alias' => 'pelagic-lab',
            'event_type' => 'SATELLITE_DRIFT',
            'payload' => [
                'summary' => 'Deriva crítica detectada',
            ],
            'triggered_at' => now()->toIso8601String(),
        ];

        $response = $this->postJson('/api/alerts/dispatch', $payload);

        $response->assertOk();
        $response->assertJsonPath('dispatched', 1);
        $response->assertJsonPath('channels.0.channel', 'webhook');
        $response->assertJsonPath('channels.0.adapter', 'FakeWebhookAdapter');
        $response->assertJsonPath('channels.0.status', 'delivered');
    }
}

class FakeWebhookAdapter implements AlertChannelAdapter
{
    public function handle(\App\Models\AlertChannel $channel, \App\Models\AlertEvent $event): array
    {
        return [
            'channel' => 'webhook',
            'status' => 'delivered',
            'transport' => 'http',
            'payload' => [
                'url' => $channel->endpoint,
                'json' => $event->payload,
            ],
            'adapter' => class_basename(static::class),
        ];
    }
}
