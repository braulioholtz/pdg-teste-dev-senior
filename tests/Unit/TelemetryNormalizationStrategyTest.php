<?php

namespace Tests\Unit;

use App\Services\Telemetry\AcousticTelemetryNormalizer;
use App\Services\Telemetry\CommonRules;
use App\Services\Telemetry\OpticalTelemetryNormalizer;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class TelemetryNormalizationStrategyTest extends TestCase
{
    public function test_common_rules_battery_rounds_and_clamps()
    {
        $rules = new CommonRules();
        $this->assertSame(47, $rules->normalizeBatteryPercent(['battery_percent' => 47.3]));
        $this->assertSame(48, $rules->normalizeBatteryPercent(['battery_percent' => 47.5]));
        $this->assertSame(0, $rules->normalizeBatteryPercent(['battery_percent' => -10]));
        $this->assertSame(100, $rules->normalizeBatteryPercent(['battery_percent' => 150.1]));
        // alternative key support
        $this->assertSame(12, $rules->normalizeBatteryPercent(['battery' => 12.4]));
    }

    public function test_common_rules_captured_at_defaults_and_parses()
    {
        $rules = new CommonRules();

        Carbon::setTestNow('2025-10-20 12:00:00');
        $this->assertSame('2025-10-20T12:00:00+00:00', $rules->normalizeCapturedAt([])->toIso8601String());
        Carbon::setTestNow();

        $iso = '2025-10-20T18:31:00Z';
        $this->assertSame('2025-10-20T18:31:00+00:00', $rules->normalizeCapturedAt(['captured_at' => $iso])->toIso8601String());
    }

    public function test_strategies_share_consistent_battery_and_captured_at_rules()
    {
        $acoustic = new AcousticTelemetryNormalizer();
        $optical = new OpticalTelemetryNormalizer();

        Carbon::setTestNow('2025-10-21 09:15:00');
        $payload = [
            'battery_percent' => 47.3,
        ];

        $na = $acoustic->normalize($payload);
        $no = $optical->normalize($payload);

        $this->assertSame(47, $na['battery_percent']);
        $this->assertSame(47, $no['battery_percent']);
        $this->assertSame('2025-10-21T09:15:00+00:00', $na['captured_at']->toIso8601String());
        $this->assertSame('2025-10-21T09:15:00+00:00', $no['captured_at']->toIso8601String());

        Carbon::setTestNow();
    }
}
