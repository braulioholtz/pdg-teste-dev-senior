<?php

namespace Tests\Feature;

use App\Models\InstrumentCalibration;
use App\Models\MarineLab;
use Illuminate\Support\Facades\Cache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstrumentCalibrationFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_cache_is_updated_after_new_calibration()
    {
        $marineLab = MarineLab::query()->create([
            'name' => 'Pelagic Microplastics Observatory',
            'alias' => 'pelagic-lab',
            'ocean_basin' => 'South Atlantic Gyre',
        ]);

        Cache::flush();

        $payload1 = [
            'marine_lab_id' => $marineLab->id,
            'instrument' => 'lisst-deep',
            'drift_ppm' => 4.911,
            'validated_at' => now(),
            'extra' => 'first',
        ];

        $payload2 = [
            'marine_lab_id' => $marineLab->id,
            'instrument' => 'lisst-deep',
            'drift_ppm' => 5.123,
            'validated_at' => now()->addMinutes(5),
            'extra' => 'second',
        ];

        // create the first callibration
        InstrumentCalibration::create([
            'marine_lab_id' => $payload1['marine_lab_id'],
            'instrument' => $payload1['instrument'],
            'drift_ppm' => $payload1['drift_ppm'],
            'validated_at' => $payload1['validated_at'],
            'payload' => ['extra' => $payload1['extra']],
        ]);

        // create a second callibration
        InstrumentCalibration::create([
            'marine_lab_id' => $payload2['marine_lab_id'],
            'instrument' => $payload2['instrument'],
            'drift_ppm' => $payload2['drift_ppm'],
            'validated_at' => $payload2['validated_at'],
            'payload' => ['extra' => $payload2['extra']],
        ]);

        $key = sprintf('marine-lab:%s:instrument:%s:calibration',
            $payload2['marine_lab_id'], strtoupper($payload2['instrument'])
        );

        $cached = Cache::get($key);

        $this->assertEquals($payload2['drift_ppm'], $cached['drift_ppm']);
        $this->assertEquals(strtoupper($payload2['instrument']), $cached['instrument']);
        $this->assertEquals(['extra' => 'second'], $cached['payload']);
    }
}
