<?php

namespace App\Services;

use App\Models\InstrumentCalibration;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class CalibrationRegistry
{
    public function __construct(private CacheRepository $cache) {}

    public function store(array $payload): InstrumentCalibration
    {
        return InstrumentCalibration::create([
            'marine_lab_id' => $payload['marine_lab_id'],
            'instrument' => Str::of($payload['instrument'])->upper(),
            'drift_ppm' => $payload['drift_ppm'],
            'validated_at' => $payload['validated_at'],
            'payload' => Arr::except($payload, ['drift_ppm', 'validated_at']),
        ]);
    }
}
