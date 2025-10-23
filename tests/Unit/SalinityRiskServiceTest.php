<?php

namespace Tests\Unit;

use App\Contracts\OceanDriftRepositoryInterface;
use App\Models\MarineLab;
use App\Services\SalinityRiskService;
use Illuminate\Support\Collection;
use Mockery as m;
use Tests\TestCase;

class SalinityRiskServiceTest extends TestCase
{
    public function test_assess_uses_repository_and_computes_status()
    {
        $repo = m::mock(OceanDriftRepositoryInterface::class);
        $lab = new MarineLab(['alias' => 'pelagic-lab']);
        $coords = [
            ['lat' => -37.92, 'lng' => -11.44],
            ['lat' => -38.1, 'lng' => -11.6],
        ];

        $repo->shouldReceive('salinityEnvelope')
            ->once()->with($lab)
            ->andReturn(collect(['2025-10' => ['surface' => 34.1, 'mid' => 33.9, 'deep' => 33.2]]));

        $repo->shouldReceive('driftProjection')
            ->once()->with($lab, $coords)
            ->andReturn(3.5);

        $service = new SalinityRiskService($repo);
        $result = $service->assess($lab, $coords);

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertSame('pelagic-lab', $result->get('lab'));
        $this->assertSame(3.5, $result->get('projection'));
        $this->assertSame('critical', $result->get('status'));
        $this->assertInstanceOf(Collection::class, $result->get('envelope'));

        $envelope = $result->get('envelope');
        $this->assertTrue($envelope->has('2025-10'));
        $this->assertSame(34.1, $envelope->get('2025-10')['surface']);
        $this->assertSame(33.9, $envelope->get('2025-10')['mid']);
        $this->assertSame(33.2, $envelope->get('2025-10')['deep']);
    }
}
