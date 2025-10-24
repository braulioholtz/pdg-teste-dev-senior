<?php

namespace App\Services\Telemetry;

use Carbon\Carbon;
use Illuminate\Support\Arr;

class CommonRules
{
    public function normalizeBatteryPercent(array $payload): int
    {
        $value = Arr::get($payload, 'battery_percent', Arr::get($payload, 'battery'));
        $value = is_null($value) ? 0 : (float) $value;
        $rounded = (int) round($value);
        return max(0, min(100, $rounded));
    }

    public function normalizeCapturedAt(array $payload): Carbon
    {
        $value = Arr::get($payload, 'captured_at');
        if ($value) {
            return Carbon::parse($value);
        }
        return now();
    }
}
