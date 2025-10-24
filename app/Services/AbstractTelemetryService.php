<?php

namespace App\Services;

use App\Contracts\TelemetryNormalizationStrategy;
use App\Models\MarineLab;
use Illuminate\Database\Eloquent\Model;

abstract class AbstractTelemetryService
{
    public function __construct(protected TelemetryNormalizationStrategy $normalizer)
    {
    }

    /**
     * Return the FQCN of the Eloquent model to persist.
     */
    abstract protected function modelClass(): string;

    /**
     * Normalize and persist the telemetry reading for the given Marine Lab.
     */
    public function ingest(MarineLab $lab, array $payload): Model
    {
        $normalized = $this->normalizer->normalize($payload);
        $data = array_merge(['marine_lab_id' => $lab->id], $normalized);

        $modelClass = $this->modelClass();
        /** @var Model $model */
        $model = $modelClass::create($data);
        return $model;
    }
}
