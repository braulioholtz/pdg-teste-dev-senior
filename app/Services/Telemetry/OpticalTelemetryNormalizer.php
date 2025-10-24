<?php

namespace App\Services\Telemetry;

use App\Contracts\TelemetryNormalizationStrategy;
use Illuminate\Support\Arr;

class OpticalTelemetryNormalizer implements TelemetryNormalizationStrategy
{
    public function __construct(private CommonRules $rules = new CommonRules()) {}

    public function normalize(array $payload): array
    {
        return [
            'camera_id' => (string) Arr::get($payload, 'camera_id', Arr::get($payload, 'camera_alias')),
            'clarity_index' => round((float) Arr::get($payload, 'clarity_index', 0), 3),
            'battery_percent' => $this->rules->normalizeBatteryPercent($payload),
            'captured_at' => $this->rules->normalizeCapturedAt($payload),
        ];
    }
}
