<?php

namespace Tests\Unit;

use App\Models\InstrumentCalibration;
use App\Models\MarineLab;
use App\Services\CalibrationRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CalibrationRegistryTest extends TestCase
{
    use RefreshDatabase;

    public function test_store_creates_calibration_and_updates_cache()
    {
        $marineLab = MarineLab::query()->create([
            'name' => 'Pelagic Microplastics Observatory',
            'alias' => 'pelagic-lab',
            'ocean_basin' => 'South Atlantic Gyre',
        ]);

        $payload = [
            'marine_lab_id' => $marineLab->id,
            'instrument' => 'lisst-deep',
            'drift_ppm' => 4.911,
            'validated_at' => now(),
            'extra_data' => 'test data',
        ];

        $calibrationRegistry = new CalibrationRegistry(Cache::store());

        $calibration = $calibrationRegistry->store($payload);

        $this->assertInstanceOf(InstrumentCalibration::class, $calibration);
        $this->assertEquals($marineLab->id, $calibration->marine_lab_id);
        $this->assertEquals('LISST-DEEP', $calibration->instrument);
        $this->assertEquals(4.911, $calibration->drift_ppm);
        $this->assertEquals($payload['validated_at']->format('Y-m-d H:i:s'), $calibration->validated_at->format('Y-m-d H:i:s'));
        $this->assertEquals(['marine_lab_id' => $marineLab->id, 'instrument' => 'lisst-deep', 'extra_data' => 'test data'], $calibration->payload);

        $expectedCacheKey = sprintf('marine-lab:%s:instrument:%s:calibration',
            $marineLab->id, 'LISST-DEEP'
        );

        $cachedData = Cache::get($expectedCacheKey);

        $this->assertNotNull($cachedData);
        $this->assertEquals('LISST-DEEP', $cachedData['instrument']);
        $this->assertEquals(4.911, $cachedData['drift_ppm']);
        $this->assertEquals($payload['validated_at']->format('Y-m-d H:i:s'), $cachedData['validated_at']->format('Y-m-d H:i:s'));
        $this->assertEquals(['marine_lab_id' => $marineLab->id, 'instrument' => 'lisst-deep', 'extra_data' => 'test data'], $cachedData['payload']);
    }

    public function test_store_clears_cache_before_creating_new_calibration()
    {
        $marineLab = MarineLab::query()->create([
            'name' => 'Pelagic Microplastics Observatory',
            'alias' => 'pelagic-lab',
            'ocean_basin' => 'South Atlantic Gyre',
        ]);

        $payload = [
            'marine_lab_id' => $marineLab->id,
            'instrument' => 'lisst-deep',
            'drift_ppm' => 4.911,
            'validated_at' => now(),
            'extra_data' => 'test data',
        ];

        $calibrationRegistry = new CalibrationRegistry(Cache::store());

        $calibration = $calibrationRegistry->store($payload);

        $this->assertInstanceOf(InstrumentCalibration::class, $calibration);

        $expectedCacheKey = sprintf('marine-lab:%s:instrument:%s:calibration',
            $marineLab->id, 'LISST-DEEP'
        );

        $cachedData = Cache::get($expectedCacheKey);
        $this->assertNotNull($cachedData);
        $this->assertEquals('LISST-DEEP', $cachedData['instrument']);
        $this->assertEquals(4.911, $cachedData['drift_ppm']);
        $this->assertEquals($payload['validated_at']->format('Y-m-d H:i:s'), $cachedData['validated_at']->format('Y-m-d H:i:s'));
        $this->assertEquals(['marine_lab_id' => $marineLab->id, 'instrument' => 'lisst-deep', 'extra_data' => 'test data'], $cachedData['payload']);
    }

    public function test_store_updates_cache_when_multiple_calibrations_created()
    {
        $marineLab = MarineLab::query()->create([
            'name' => 'Pelagic Microplastics Observatory',
            'alias' => 'pelagic-lab',
            'ocean_basin' => 'South Atlantic Gyre',
        ]);

        $calibrationRegistry = new CalibrationRegistry(Cache::store());

        $payload1 = [
            'marine_lab_id' => $marineLab->id,
            'instrument' => 'lisst-deep',
            'drift_ppm' => 4.911,
            'validated_at' => now(),
            'extra_data' => 'first',
        ];

        $payload2 = [
            'marine_lab_id' => $marineLab->id,
            'instrument' => 'lisst-deep',
            'drift_ppm' => 5.123,
            'validated_at' => now()->addMinutes(5),
            'extra_data' => 'second',
        ];

        $calibration1 = $calibrationRegistry->store($payload1);
        $calibration2 = $calibrationRegistry->store($payload2);

        // Assert
        $expectedCacheKey = sprintf('marine-lab:%s:instrument:%s:calibration',
            $marineLab->id, 'LISST-DEEP'
        );

        $cachedData = Cache::get($expectedCacheKey);

        $this->assertNotNull($cachedData);
        $this->assertEquals('LISST-DEEP', $cachedData['instrument']);
        $this->assertEquals(5.123, $cachedData['drift_ppm']); // Última calibração
        $this->assertEquals($payload2['validated_at']->format('Y-m-d H:i:s'), $cachedData['validated_at']->format('Y-m-d H:i:s'));
        $this->assertEquals(['marine_lab_id' => $marineLab->id, 'instrument' => 'lisst-deep', 'extra_data' => 'second'], $cachedData['payload']);
    }

    public function test_store_handles_different_instruments_separately()
    {
        $marineLab = MarineLab::query()->create([
            'name' => 'Pelagic Microplastics Observatory',
            'alias' => 'pelagic-lab',
            'ocean_basin' => 'South Atlantic Gyre',
        ]);

        $calibrationRegistry = new CalibrationRegistry(Cache::store());

        $payload1 = [
            'marine_lab_id' => $marineLab->id,
            'instrument' => 'lisst-deep',
            'drift_ppm' => 4.911,
            'validated_at' => now(),
            'extra_data' => 'lisst',
        ];

        $payload2 = [
            'marine_lab_id' => $marineLab->id,
            'instrument' => 'ctd-profiler',
            'drift_ppm' => 2.456,
            'validated_at' => now()->addMinutes(5),
            'extra_data' => 'ctd',
        ];

        $calibration1 = $calibrationRegistry->store($payload1);
        $calibration2 = $calibrationRegistry->store($payload2);

        $cacheKey1 = sprintf('marine-lab:%s:instrument:%s:calibration',
            $marineLab->id, 'LISST-DEEP'
        );

        $cacheKey2 = sprintf('marine-lab:%s:instrument:%s:calibration',
            $marineLab->id, 'CTD-PROFILER'
        );

        $cachedData1 = Cache::get($cacheKey1);
        $cachedData2 = Cache::get($cacheKey2);

        $this->assertNotNull($cachedData1);
        $this->assertNotNull($cachedData2);

        $this->assertEquals('LISST-DEEP', $cachedData1['instrument']);
        $this->assertEquals(4.911, $cachedData1['drift_ppm']);
        $this->assertEquals(['marine_lab_id' => $marineLab->id, 'instrument' => 'lisst-deep', 'extra_data' => 'lisst'], $cachedData1['payload']);

        $this->assertEquals('CTD-PROFILER', $cachedData2['instrument']);
        $this->assertEquals(2.456, $cachedData2['drift_ppm']);
        $this->assertEquals(['marine_lab_id' => $marineLab->id, 'instrument' => 'ctd-profiler', 'extra_data' => 'ctd'], $cachedData2['payload']);
    }
}
