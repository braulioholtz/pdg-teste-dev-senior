<?php

namespace App\Jobs;

use App\Models\MicroplasticSample;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class IngestMicroplasticsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $labId,
        public array $batches,
        public int $iterations,
        public int $baseParticleCount,
        public int $depthStart,
        public float $temperature
    ) {
        $this->onQueue('ingestion');
    }

    public function handle(): void
    {
        $now = now();
        foreach ($this->batches as $batchMeta) {
            $batchId = $batchMeta['batch'];
            $batchIndex = $batchMeta['index'];

            $buffer = [];
            $chunkSize = 1000;
            for ($turn = 1; $turn <= $this->iterations; $turn++) {
                $depth = $this->depthStart + ($turn % 37);
                $temperature = $this->temperature + ($batchIndex / 10);
                $count = $this->baseParticleCount + ($turn % 97);

                $buffer[] = [
                    'marine_lab_id' => $this->labId,
                    'batch' => $batchId,
                    'particle_count' => $count,
                    'depth_meters' => $depth,
                    'temperature_celsius' => $temperature,
                    'collected_at' => $now->copy()->subMinutes($turn % 180),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($buffer) >= $chunkSize) {
                    DB::table((new MicroplasticSample())->getTable())->insert($buffer);
                    $buffer = [];
                }
            }

            if ($buffer) {
                DB::table((new MicroplasticSample())->getTable())->insert($buffer);
            }
        }
    }
}
