<?php

namespace App\Contracts;

interface TelemetryNormalizationStrategy
{
    /**
     * Normalize the incoming telemetry payload into a flat associative array
     * ready to be persisted by the specific service (domain-specific keys included).
     *
     * @param array $payload
     * @return array
     */
    public function normalize(array $payload): array;
}
