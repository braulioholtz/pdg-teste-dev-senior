<?php

namespace Tests\Unit;

use App\Models\ExpeditionObservation;
use App\Models\ExpeditionReport;
use App\Models\MarineLab;
use App\Services\ExpeditionReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpeditionReportServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_summary_composes_expected_fields_and_aggregates(): void
    {
        $lab = MarineLab::factory()->create();

        $r1 = ExpeditionReport::query()->create([
            'marine_lab_id' => $lab->id,
            'expedition_code' => 'XP-0001',
            'region' => 'Tristan Ridge',
            'anomaly_score' => 90,
            'metadata' => ['sampling_window' => '2025-09-10'],
        ]);
        ExpeditionObservation::query()->create([
            'expedition_report_id' => $r1->id,
            'instrument' => 'INS-1',
            'summary' => 'First',
            'sample_count' => 7,
        ]);
        ExpeditionObservation::query()->create([
            'expedition_report_id' => $r1->id,
            'instrument' => 'INS-2',
            'summary' => 'Second',
            'sample_count' => 9,
        ]);

        $service = new ExpeditionReportService();
        $collection = $service->summary('Tristan Ridge');

        $this->assertCount(1, $collection);
        $item = $collection->first();

        $this->assertSame('XP-0001', $item['expedition_code']);
        $this->assertSame('Tristan Ridge', $item['region']);
        $this->assertSame(90, $item['anomaly_score']);
        $this->assertSame('INS-1', $item['first_instrument']);
        $this->assertSame(16, $item['observation_samples']); // 7 + 9
        $this->assertSame(['sampling_window' => '2025-09-10'], $item['metadata']);
    }
}
