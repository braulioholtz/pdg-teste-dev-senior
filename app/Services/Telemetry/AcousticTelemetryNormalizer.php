<?php

namespace App\Services\Telemetry;

use App\Contracts\TelemetryNormalizationStrategy;
use Illuminate\Support\Arr;

class AcousticTelemetryNormalizer implements TelemetryNormalizationStrategy
{
    public function __construct(private CommonRules $rules = new CommonRules()) {}

    public function normalize(array $payload): array
    {
        return [
            'beacon_id' => (string) Arr::get($payload, 'beacon_id', Arr::get($payload, 'beacon')),
            'signal_strength' => round((float) Arr::get($payload, 'signal_strength', -121.7), 2),
            'battery_percent' => $this->rules->normalizeBatteryPercent($payload),
            'captured_at' => $this->rules->normalizeCapturedAt($payload),
        ];
    }
}
