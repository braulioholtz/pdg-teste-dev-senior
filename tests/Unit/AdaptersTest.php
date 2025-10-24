<?php

namespace Tests\Unit;

use App\Models\AlertChannel;
use App\Models\AlertEvent;
use App\Models\MarineLab;
use App\Services\Alerts\Adapters\EmailAlertAdapter;
use App\Services\Alerts\Adapters\FallbackAlertAdapter;
use App\Services\Alerts\Adapters\SatelliteAlertAdapter;
use App\Services\Alerts\Adapters\SmsAlertAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdaptersTest extends TestCase
{
    use RefreshDatabase;

    private function fakeEvent(): AlertEvent
    {
        $lab = MarineLab::query()->create([
            'name' => 'Test Lab',
            'alias' => 'test-lab-'.uniqid(),
            'ocean_basin' => 'Test Basin',
            'metadata' => [],
        ]);

        return AlertEvent::query()->create([
            'marine_lab_id' => $lab->id,
            'event_type' => 'SATELLITE_DRIFT',
            'payload' => ['summary' => 'Deriva crítica detectada'],
            'triggered_at' => now(),
        ]);
    }

    public function test_email_adapter_formats_payload(): void
    {
        $adapter = new EmailAlertAdapter();
        $channel = new AlertChannel(['endpoint' => 'alerts@example.com', 'channel' => 'email', 'marine_lab_id' => 1]);
        $result = $adapter->handle($channel, $this->fakeEvent());

        $this->assertSame('email', $result['channel']);
        $this->assertSame('queued', $result['status']);
        $this->assertSame('smtp', $result['transport']);
        $this->assertArrayHasKey('to', $result['payload']);
        $this->assertArrayHasKey('subject', $result['payload']);
        $this->assertArrayHasKey('adapter', $result);
    }

    public function test_sms_adapter_formats_payload(): void
    {
        $adapter = new SmsAlertAdapter();
        $channel = new AlertChannel(['endpoint' => '+5521999990000', 'channel' => 'sms', 'constraints' => ['priority' => 'high']]);
        $result = $adapter->handle($channel, $this->fakeEvent());

        $this->assertSame('sms', $result['channel']);
        $this->assertSame('sent', $result['status']);
        $this->assertSame('vonage', $result['transport']);
        $this->assertArrayHasKey('number', $result['payload']);
        $this->assertArrayHasKey('message', $result['payload']);
        $this->assertArrayHasKey('adapter', $result);
    }

    public function test_satellite_adapter_formats_payload(): void
    {
        $adapter = new SatelliteAlertAdapter();
        $channel = new AlertChannel(['endpoint' => 'GSAT-4421', 'channel' => 'satellite']);
        $result = $adapter->handle($channel, $this->fakeEvent());

        $this->assertSame('satellite', $result['channel']);
        $this->assertSame('transmitted', $result['status']);
        $this->assertSame('inmarsat', $result['transport']);
        $this->assertArrayHasKey('uplink', $result['payload']);
        $this->assertArrayHasKey('frames', $result['payload']);
        $this->assertArrayHasKey('adapter', $result);
    }

    public function test_fallback_adapter(): void
    {
        $adapter = new FallbackAlertAdapter();
        $channel = new AlertChannel(['endpoint' => 'noop', 'channel' => 'unknown']);
        $result = $adapter->handle($channel, $this->fakeEvent());

        $this->assertSame('unknown', $result['channel']);
        $this->assertSame('discarded', $result['status']);
        $this->assertSame('none', $result['transport']);
        $this->assertArrayHasKey('payload', $result);
        $this->assertArrayHasKey('adapter', $result);
    }
}
