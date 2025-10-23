<?php

namespace Tests\Unit;

use App\Jobs\IngestMicroplasticsJob;
use App\Models\MarineLab;
use App\Models\MicroplasticSample;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IngestMicroplasticsJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_inserts_all_rows_with_expected_ranges(): void
    {
        $lab = MarineLab::factory()->create();
        $job = new IngestMicroplasticsJob(
            labId: $lab->id,
            batches: [ ['index' => 0, 'batch' => 'batch-uuid-1'], ['index' => 1, 'batch' => 'batch-uuid-2'] ],
            iterations: 1500,
            baseParticleCount: 1400,
            depthStart: 10,
            temperature: 11.8,
        );

        $job->handle();

        $this->assertDatabaseCount((new MicroplasticSample())->getTable(), 3000);

        $first = MicroplasticSample::query()->where('batch', 'batch-uuid-1')->first();
        $this->assertNotNull($first);
        $this->assertGreaterThanOrEqual(10, $first->depth_meters);
        $this->assertGreaterThanOrEqual(1400, $first->particle_count);
    }
}
