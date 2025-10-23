<?php

namespace Tests\Feature;

use App\Models\MarineLab;
use App\Models\SalinitySurvey;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalinityAssessEndpointTest extends TestCase
{
    use RefreshDatabase;

    public function test_salinity_assess_returns_200_and_data()
    {
        $lab = MarineLab::query()->create([
            'name' => 'Pelagic Lab',
            'alias' => 'pelagic-lab',
            'ocean_basin' => 'South Atlantic',
            'metadata' => ['country' => 'BR'],
        ]);

        SalinitySurvey::query()->create([
            'marine_lab_id' => $lab->id,
            'transect' => 'A',
            'surface_psu' => 34.2,
            'mid_psu' => 33.9,
            'deep_psu' => 33.0,
            'surveyed_at' => now()->startOfMonth()->addDays(2),
        ]);

        SalinitySurvey::query()->create([
            'marine_lab_id' => $lab->id,
            'transect' => 'B',
            'surface_psu' => 34.0,
            'mid_psu' => 33.8,
            'deep_psu' => 33.1,
            'surveyed_at' => now()->startOfMonth()->addDays(10),
        ]);

        $payload = [
            'lab_alias' => 'pelagic-lab',
            'coordinates' => [
                ['lat' => -37.92, 'lng' => -11.44],
                ['lat' => -38.1, 'lng' => -11.6],
                ['lat' => -38.35, 'lng' => -11.88],
            ],
        ];

        $response = $this->postJson('/api/salinity/assess', $payload);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'lab', 'status', 'projection', 'envelope'
            ])
            ->assertJson(['lab' => 'pelagic-lab']);
    }
}
