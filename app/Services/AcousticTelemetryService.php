<?php

namespace App\Services;

use App\Models\AcousticTelemetryReading;
use App\Services\Telemetry\AcousticTelemetryNormalizer;

class AcousticTelemetryService extends AbstractTelemetryService
{
    public function __construct(AcousticTelemetryNormalizer $normalizer)
    {
        parent::__construct($normalizer);
    }

    protected function modelClass(): string
    {
        return AcousticTelemetryReading::class;
    }
}
