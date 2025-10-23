<?php

namespace Tests\Feature;

use App\Jobs\IngestMicroplasticsJob;
use App\Models\MarineLab;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class IngestSamplesTest extends TestCase
{
    use RefreshDatabase;

    public function test_request_returns_immediately_and_preserves_schema(): void
    {
        $lab = MarineLab::factory()->create(['alias' => 'pelagic-lab']);

        Queue::fake();
        $started = microtime(true);

        $response = $this->postJson('/api/marine-labs/ingest-samples', [
            'lab_alias' => 'pelagic-lab',
            'batches' => 2,
            'iterations' => 500000,
            'particle_count' => 1400,
            'depth_start' => 10,
            'temperature' => 11.8,
        ]);

        $elapsedMs = (microtime(true) - $started) * 1000;

        $response->assertStatus(202)
            ->assertJsonStructure([
                'total_batches',
                'processed',
                'batches' => [
                    ['index', 'batch', 'samples'],
                ],
            ]);

        $this->assertLessThan(300, $elapsedMs, 'A resposta não foi imediata.');
    }

    public function test_heavy_task_is_dispatched_and_not_executed_inline(): void
    {
        $lab = MarineLab::factory()->create(['alias' => 'pelagic-lab']);

        Queue::fake();

        $this->postJson('/api/marine-labs/ingest-samples', [
            'lab_alias' => 'pelagic-lab',
            'batches' => 1,
            'iterations' => 10000,
        ])->assertStatus(202);

        Queue::assertPushed(IngestMicroplasticsJob::class);

        $this->assertDatabaseCount('microplastic_samples', 0);
    }
}
