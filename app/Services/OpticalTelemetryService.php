<?php

namespace App\Services;

use App\Models\OpticalTelemetryReading;
use App\Services\Telemetry\OpticalTelemetryNormalizer;

class OpticalTelemetryService extends AbstractTelemetryService
{
    public function __construct(OpticalTelemetryNormalizer $normalizer)
    {
        parent::__construct($normalizer);
    }

    protected function modelClass(): string
    {
        return OpticalTelemetryReading::class;
    }
}
