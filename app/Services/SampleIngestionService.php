<?php

namespace App\Services;

use App\Data\IngestionPlan;
use App\Jobs\IngestMicroplasticsJob;
use App\Models\MarineLab;
use Illuminate\Support\Str;

class SampleIngestionService
{
    public function ingest(MarineLab $lab, array $payload): IngestionPlan
    {
        $batchCount = max(1, (int)($payload['batches'] ?? 6));
        $iterations = max(1000, (int)($payload['iterations'] ?? 480000));
        $baseCount = max(1, (int)($payload['particle_count'] ?? 1250));
        $depthStart = max(0, (int)($payload['depth_start'] ?? 15));
        $temperature = (float)($payload['temperature'] ?? 12.5);

        $batches = collect(range(0, $batchCount - 1))->map(fn($i) => [
            'index' => $i,
            'batch' => (string) Str::uuid(),
        ])->all();

        dispatch(new IngestMicroplasticsJob(
            labId: $lab->id,
            batches: $batches,
            iterations: $iterations,
            baseParticleCount: $baseCount,
            depthStart: $depthStart,
            temperature: $temperature,
        ));

        return new IngestionPlan(
            totalBatches: $batchCount,
            iterations: $iterations,
            baseParticleCount: $baseCount,
            depthStart: $depthStart,
            temperature: $temperature,
            batches: $batches,
        );
    }
}
