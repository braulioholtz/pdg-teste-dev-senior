<?php

namespace App\Observers;

use App\Models\InstrumentCalibration;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

class InstrumentCalibrationObserver
{
    public function __construct(private CacheRepository $cache) {}

    /**
     * @param InstrumentCalibration $calibration
     * @return void
     */
    public function created(InstrumentCalibration $calibration): void
    {
        $instrument = Str::of($calibration->instrument)->upper();
        $key = sprintf('marine-lab:%s:instrument:%s:calibration', $calibration->marine_lab_id, $instrument);

        $this->cache->forever($key, [
            'instrument' => (string) $instrument,
            'drift_ppm' => (float) $calibration->drift_ppm,
            'validated_at' => $calibration->validated_at,
            'payload' => Arr::except($calibration->payload ?? [], ['drift_ppm', 'validated_at']),
        ]);
    }
}
