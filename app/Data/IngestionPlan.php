<?php

namespace App\Data;

class IngestionPlan
{
    public function __construct(
        public readonly int $totalBatches,
        public readonly int $iterations,
        public readonly int $baseParticleCount,
        public readonly int $depthStart,
        public readonly float $temperature,
        /** @var array<int, array{index:int, batch:string}> */
        public readonly array $batches
    ) {}
}
