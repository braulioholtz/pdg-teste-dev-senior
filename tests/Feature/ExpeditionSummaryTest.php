<?php

namespace Tests\Feature;

use App\Models\ExpeditionObservation;
use App\Models\ExpeditionReport;
use App\Models\MarineLab;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExpeditionSummaryTest extends TestCase
{
    use RefreshDatabase;

    private function makeReports(string $region, int $count, int $obsPerReport = 3): void
    {
        $lab = MarineLab::factory()->create();

        $existing = ExpeditionReport::query()->count();
        for ($i = 1; $i <= $count; $i++) {
            $seq = $existing + $i;
            $report = ExpeditionReport::query()->create([
                'marine_lab_id' => $lab->id,
                'expedition_code' => 'XP-' . str_pad((string)$seq, 4, '0', STR_PAD_LEFT),
                'region' => $region,
                'anomaly_score' => 50 + ($seq % 50),
                'metadata' => ['sampling_window' => now()->subDays(10)->toDateString()],
            ]);

            for ($j = 1; $j <= $obsPerReport; $j++) {
                ExpeditionObservation::query()->create([
                    'expedition_report_id' => $report->id,
                    'instrument' => 'INS-' . $j,
                    'summary' => 'Obs ' . $j,
                    'sample_count' => 5 + $j,
                ]);
            }
        }
    }

    public function test_summary_payload_structure_and_values_are_correct(): void
    {
        $this->makeReports('Tristan Ridge', 3, 2);

        $resp = $this->getJson('/api/expeditions/summary?region=' . urlencode('Tristan Ridge'));

        $resp->assertOk()
            ->assertJsonStructure([
                '*' => ['expedition_code', 'region', 'anomaly_score', 'first_instrument', 'observation_samples', 'metadata']
            ]);

        $data = $resp->json();
        $this->assertSame('Tristan Ridge', $data[0]['region']);
        $this->assertArrayHasKey('sampling_window', $data[0]['metadata']);
        $this->assertIsInt($data[0]['observation_samples']);
        $this->assertSame('INS-1', $data[0]['first_instrument']);
    }

    public function test_query_count_is_constant_avoiding_n_plus_one(): void
    {
        // Small dataset
        $this->makeReports('Tristan Ridge', 5, 3);

        $countSmall = 0;
        DB::flushQueryLog();
        DB::enableQueryLog();
        DB::listen(function () use (&$countSmall) { $countSmall++; });
        $this->getJson('/api/expeditions/summary?region=' . urlencode('Tristan Ridge'))->assertOk();
        DB::disableQueryLog();

        // Larger dataset
        $this->makeReports('Tristan Ridge', 40, 4);

        $countLarge = 0;
        DB::flushQueryLog();
        DB::enableQueryLog();
        DB::listen(function () use (&$countLarge) { $countLarge++; });
        $this->getJson('/api/expeditions/summary?region=' . urlencode('Tristan Ridge'))->assertOk();
        DB::disableQueryLog();

        // The number of queries should be roughly constant and certainly not grow linearly.
        // Allow a small difference due to cache misses, etc.
        $this->assertLessThanOrEqual($countSmall + 2, $countLarge, "N+1 detected: {$countSmall} vs {$countLarge}");
    }
}
